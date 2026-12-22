<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Database;
use App\Models\Subject;
use App\Services\ReportService;
use App\Services\TrackerService;

/**
 * Reporting & Analytics — instructor-facing aggregated dashboards.
 * Instructors see class-level statistics only (never raw answers of
 * other students) per the access-control matrix.
 */
final class ReportingController extends Controller
{
    /* ---------- performance dashboard ---------- */

    public function dashboard(): void
    {
        $this->requireRole('instructor');
        TrackerService::finalizeExpired();

        $this->view('instructor/dashboard', [
            'kpis'       => ReportService::classKpis(),
            'bySubject'  => ReportService::classAvgBySubject(),
            'weakTopics' => ReportService::weakestTopics(3, 10),
            'trend'      => ReportService::weeklyTrend(),
        ]);
    }

    /* ---------- per-student performance ---------- */

    public function students(): void
    {
        $this->requireRole('instructor');
        TrackerService::finalizeExpired();

        $total = (int) (Database::first("SELECT COUNT(*) AS c FROM users WHERE role='student'")['c'] ?? 0);
        $pages = max(1, (int) ceil($total / 50));
        $page = min($pages, max(1, $this->inputInt('page', 1) ?? 1));
        $rows = ReportService::studentPerformance(50, ($page - 1) * 50);
        $weak = ReportService::weakestSubjectPerStudent(array_column($rows, 'id'));

        $this->view('instructor/students', [
            'rows' => $rows,
            'weak' => $weak,
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    /* ---------- weak topics detail ---------- */

    public function topics(): void
    {
        $this->requireRole('instructor');
        TrackerService::finalizeExpired();

        $this->view('instructor/topics', [
            'weakTopics' => ReportService::weakestTopics(3, 20),
        ]);
    }

    /* ---------- question review (read-only) ---------- */

    public function questions(): void
    {
        $this->requireRole('instructor');

        $uid=Auth::id();
        $subjects=Database::query('SELECT s.id,s.name FROM subjects s JOIN instructor_subjects a ON a.subject_id=s.id WHERE a.user_id=? ORDER BY s.name',[$uid]);
        $subjectId=$this->inputInt('subject');
        $filter=$subjectId !== null ? ' AND t.subject_id=?' : '';
        $params=$subjectId !== null ? [$uid,$subjectId] : [$uid];
        $total=(int)(Database::first('SELECT COUNT(*) AS c FROM questions q
            JOIN topics t ON t.id=q.topic_id
            JOIN instructor_subjects a ON a.subject_id=t.subject_id WHERE a.user_id=?'.$filter, $params)['c'] ?? 0);
        $pages=max(1,(int)ceil($total/50));
        $page=min($pages,max(1,$this->inputInt('page',1) ?? 1));
        $offset=($page-1)*50;
        $rows=Database::query('SELECT q.*, t.name AS topic, s.name AS subject FROM questions q
            JOIN topics t ON t.id=q.topic_id JOIN subjects s ON s.id=t.subject_id
            JOIN instructor_subjects a ON a.subject_id=s.id WHERE a.user_id=?'.$filter.'
            ORDER BY q.is_validated ASC,q.id DESC LIMIT 50 OFFSET '.$offset, $params);
        $this->view('instructor/questions',compact('subjects','subjectId','rows','page','pages'));

    }

    public function review(): void
    {
        $this->requireRole('instructor');
        $id=$this->inputInt('question_id') ?? 0;
        $decision=$this->input('decision');
        $note=(string)$this->input('note');
        $allowed=Database::first('SELECT q.id FROM questions q JOIN topics t ON t.id=q.topic_id
            JOIN instructor_subjects a ON a.subject_id=t.subject_id WHERE q.id=? AND a.user_id=?',[$id,Auth::id()]);
        if (!$allowed || !in_array($decision,['approve','reject'],true) || strlen($note)>2000) {
            \App\Core\ErrorPage::show(403);
            return;
        }
        $db=Database::connection(); $db->beginTransaction();
        try {
            Database::execute('UPDATE questions SET is_validated=? WHERE id=?',[$decision==='approve' ? 1 : 0,$id]);
            Database::execute('INSERT INTO question_reviews (question_id,reviewer_id,decision,note) VALUES (?,?,?,?)',
                [$id,Auth::id(),$decision,$note]);
            $db->commit();
        } catch (\Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
        $this->flash('ok','Review saved.');
        $this->redirect('reporting/questions');
    }

    /* ---------- CSV export (low-bandwidth reporting) ---------- */

    public function export(): void
    {
        $this->requireRole('instructor');
        TrackerService::finalizeExpired();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=class-performance.csv');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Student', 'ID Number', 'Attempts', 'Average %', 'Weakest Subject', 'Last Attempt'], ',', '"', '');

        $offset=0;
        do {
          $batch=ReportService::studentPerformance(500,$offset);
          $weak=ReportService::weakestSubjectPerStudent(array_column($batch, 'id'));
          foreach ($batch as $r) {
            $fields=[
                $r['name'], $r['id_number'], $r['attempts'], $r['avg_score'],
                $weak[(int)$r['id']] ?? '', $r['last_attempt'],
            ];
            // Prevent spreadsheet applications from interpreting text as formulas.
            $fields=array_map(static function ($value): string {
                $text=(string)($value ?? '');
                return preg_match('/^[\s]*[=+@\-\t\r]/u',$text) ? "'".$text : $text;
            },$fields);
            fputcsv($out,$fields,',','"','');
          }
          $offset+=count($batch);
        } while (count($batch) === 500);
        fclose($out);
        exit;
    }
}
