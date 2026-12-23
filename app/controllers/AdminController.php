<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\ErrorPage;
use App\Core\Session;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Services\ReportService;
use App\Services\UserService;

/**
 * Administration module: users, subjects, topics, exam configuration
 * and system reports (full control, admin role only).
 */
final class AdminController extends Controller
{
    /* ---------- dashboard ---------- */

    public function dashboard(): void
    {
        $this->requireRole('admin');

        $this->view('admin/dashboard', [
            'stats' => ReportService::systemStats(),
        ]);
    }

    /* ================= USERS ================= */

    public function users(?int $page): void
    {
        $this->requireRole('admin');
        $page = max(1, $page ?? 1);

        $data = User::paginate($this->input('role'), $this->input('search'), $page, PAGINATION_PER_PAGE);

        $this->view('admin/users', [
            'rows'    => $data['rows'],
            'total'   => $data['total'],
            'pages'   => $data['pages'],
            'page'    => $page,
            'role'    => $this->input('role'),
            'search'  => $this->input('search'),
            'errors'  => [],
        ]);
    }

    /** Admin creates instructor accounts (no public registration). */
    public function createinstructor(): void
    {
        $this->requireRole('admin');

        $result = UserService::createInstructor(
            (string) ($this->input('name') ?? ''),
            (string) ($this->input('id_number') ?? ''),
            (string) ($this->input('password') ?? '')
        );

        if ($result['ok']) {
            $this->flash('ok', 'Instructor account created.');
        } else {
            $this->flash('error', implode(' ', $result['errors']));
        }
        $this->redirect('admin/users');
    }

    public function deactivate(?int $id): void
    {
        $this->requireRole('admin');
        $this->setStatus($id, 'deactivated');
    }

    public function activate(?int $id): void
    {
        $this->requireRole('admin');
        $this->setStatus($id, 'active');
    }

    private function setStatus(?int $id, string $status): void
    {
        if ($id !== null && $id !== Auth::id()) {
            $user = User::find($id);
            if ($user !== null && $user['role'] !== 'admin') {
                User::updateStatus($id, $status);
                $this->flash('ok', 'Account ' . ($status === 'active' ? 'activated' : 'deactivated') . '.');
            }
        }
        $this->redirect('admin/users');
    }

    public function resetpassword(?int $id): void
    {
        $this->requireRole('admin');
        if ($id !== null) {
            $result = UserService::resetPassword($id, (string) ($this->input('password') ?? ''));
            $this->flash($result['ok'] ? 'ok' : 'error', $result['ok']
                ? 'Password reset successfully.'
                : implode(' ', $result['errors']));
        }
        $this->redirect('admin/users');
    }

    public function deleteuser(?int $id): void
    {
        $this->requireRole('admin');
        if ($id !== null && $id !== Auth::id()) {
            $user = User::find($id);
            if ($user !== null && $user['role'] !== 'admin') {
                User::updateStatus($id, 'deactivated');
                $this->flash('ok', 'Account deactivated. Academic history was retained.');
            }
        }
        $this->redirect('admin/users');
    }

    public function access(): void
    {
        $this->requireRole('admin');
        $studentSearch=mb_substr((string)$this->input('student_search'),0,100);
        $assignmentSearch=mb_substr((string)$this->input('assignment_search'),0,100);
        $perPage=15;
        $studentWhere=$studentSearch!=='' ? ' WHERE a.id_number LIKE ? OR u.name LIKE ?' : '';
        $studentParams=$studentSearch!=='' ? ['%'.$studentSearch.'%','%'.$studentSearch.'%'] : [];
        $studentFrom=" FROM approved_students a LEFT JOIN users u ON u.id_number=a.id_number AND u.role='student'";
        $studentTotal=(int)(Database::first('SELECT COUNT(*) AS c'.$studentFrom.$studentWhere,$studentParams)['c'] ?? 0);
        $studentPages=max(1,(int)ceil($studentTotal/$perPage));
        $studentPage=min($studentPages,max(1,$this->inputInt('student_page',1) ?? 1));
        $studentOffset=($studentPage-1)*$perPage;
        $approved=Database::query('SELECT a.id_number,u.name,u.status AS account_status'.$studentFrom.$studentWhere.
            ' ORDER BY a.id_number LIMIT '.$perPage.' OFFSET '.$studentOffset,$studentParams);

        $assignmentFrom=' FROM instructor_subjects a JOIN users u ON u.id=a.user_id JOIN subjects s ON s.id=a.subject_id';
        $assignmentWhere=$assignmentSearch!=='' ? ' WHERE u.name LIKE ? OR u.id_number LIKE ? OR s.name LIKE ?' : '';
        $assignmentParams=$assignmentSearch!=='' ? array_fill(0,3,'%'.$assignmentSearch.'%') : [];
        $assignmentTotal=(int)(Database::first('SELECT COUNT(*) AS c'.$assignmentFrom.$assignmentWhere,$assignmentParams)['c'] ?? 0);
        $assignmentPages=max(1,(int)ceil($assignmentTotal/$perPage));
        $assignmentPage=min($assignmentPages,max(1,$this->inputInt('assignment_page',1) ?? 1));
        $assignmentOffset=($assignmentPage-1)*$perPage;
        $assignments=Database::query('SELECT u.id AS user_id,u.name,u.id_number,u.status,s.id AS subject_id,s.name AS subject'.
            $assignmentFrom.$assignmentWhere.' ORDER BY u.name,s.name LIMIT '.$perPage.' OFFSET '.$assignmentOffset,$assignmentParams);
        $this->view('admin/access',[
            'active'=>'access','title'=>'Registration & assignments',
            'approved'=>$approved,
            'instructors'=>Database::query("SELECT id,name,id_number FROM users WHERE role='instructor' AND status='active' ORDER BY name"),
            'subjects'=>Subject::all(),
            'assignments'=>$assignments,
            'studentSearch'=>$studentSearch,'studentTotal'=>$studentTotal,'studentPage'=>$studentPage,'studentPages'=>$studentPages,
            'assignmentSearch'=>$assignmentSearch,'assignmentTotal'=>$assignmentTotal,
            'assignmentPage'=>$assignmentPage,'assignmentPages'=>$assignmentPages,
            'perPage'=>$perPage
        ]);
    }
    public function approveid(): void
    {
        $this->requireRole('admin');
        $id=(string)$this->input('id_number');
        if (strlen($id)<4 || strlen($id)>30 || !preg_match('/^[A-Za-z0-9\\/._-]+$/D',$id)) {
            $this->flash('error','Enter a valid student ID of 4–30 characters.');
        } elseif (!Database::first('SELECT id_number FROM approved_students WHERE id_number=?',[$id])) {
            Database::execute('INSERT INTO approved_students (id_number) VALUES (?)',[$id]);
            $this->flash('ok','Student ID approved.');
        } else $this->flash('error','This student ID is already approved.');
        $this->redirect('admin/access');
    }
    public function removeid(): void
    {
        $this->requireRole('admin');
        Database::execute('DELETE FROM approved_students WHERE id_number=?',[(string)$this->input('id_number')]);
        $this->flash('ok','ID removed from registration list. Existing accounts are unchanged.');
        $this->redirect('admin/access');
    }
    public function assignsubject(): void
    {
        $this->requireRole('admin');
        $uid=$this->inputInt('user_id') ?? 0; $sid=$this->inputInt('subject_id') ?? 0;
        $u=User::find($uid);
        $remove=$this->input('operation')==='remove';
        if ($u && $u['role']==='instructor' && ($remove || $u['status']==='active') && Subject::find($sid)) {
            Database::execute('DELETE FROM instructor_subjects WHERE user_id=? AND subject_id=?',[$uid,$sid]);
            if (!$remove)
                Database::execute('INSERT INTO instructor_subjects (user_id,subject_id) VALUES (?,?)',[$uid,$sid]);
            $this->flash('ok','Subject assignment updated.');
        } else $this->flash('error','Choose an active instructor and subject.');
        $this->redirect('admin/access');
    }

    /* ================= SUBJECTS ================= */

    public function subjects(): void
    {
        $this->requireRole('admin');
        $this->view('admin/subjects', ['subjects' => Subject::allWithCounts()]);
    }

    public function storesubject(): void
    {
        $this->requireRole('admin');
        $name = (string) ($this->input('name') ?? '');
        $desc = (string) ($this->input('description') ?? '');
        if (mb_strlen($name) >= 3) {
            try {
                Subject::create($name, $desc);
                $this->flash('ok', 'Subject added.');
            } catch (\Throwable) {
                $this->flash('error', 'Could not add subject (name may already exist).');
            }
        } else {
            $this->flash('error', 'Subject name is too short.');
        }
        $this->redirect('admin/subjects');
    }

    public function updatesubject(): void
    {
        $this->requireRole('admin');
        $id = $this->inputInt('id');
        if ($id !== null) {
            try {
                Subject::update($id, (string) ($this->input('name') ?? ''), (string) ($this->input('description') ?? ''));
                $this->flash('ok', 'Subject updated.');
            } catch (\Throwable) {
                $this->flash('error', 'Could not update subject (name may already exist).');
            }
        }
        $this->redirect('admin/subjects');
    }

    public function deletesubject(?int $id): void
    {
        $this->requireRole('admin');
        if ($id !== null) {
            if (Subject::hasQuestions($id)) {
                $this->flash('error', 'This subject still has questions. Delete its questions first.');
            } else {
                Subject::delete($id); // cascades topics
                $this->flash('ok', 'Subject and its topics were removed.');
            }
        }
        $this->redirect('admin/subjects');
    }

    /* ================= TOPICS ================= */

    public function topics(): void
    {
        $this->requireRole('admin');
        $this->view('admin/topics', [
            'topics'   => Topic::allWithSubject(),
            'subjects' => Subject::all(),
        ]);
    }

    public function storetopic(): void
    {
        $this->requireRole('admin');
        $subjectId = $this->inputInt('subject_id');
        $name = (string) ($this->input('name') ?? '');
        if ($subjectId !== null && mb_strlen($name) >= 2) {
            try {
                Topic::create($subjectId, $name);
                $this->flash('ok', 'Topic added.');
            } catch (\Throwable) {
                $this->flash('error', 'Could not add topic (it may already exist for this subject).');
            }
        } else {
            $this->flash('error', 'Choose a subject and enter a topic name.');
        }
        $this->redirect('admin/topics');
    }

    public function updatetopic(): void
    {
        $this->requireRole('admin');
        $id = $this->inputInt('id');
        if ($id !== null) {
            try {
                Topic::update($id, (string) ($this->input('name') ?? ''));
                $this->flash('ok', 'Topic updated.');
            } catch (\Throwable) {
                $this->flash('error', 'Could not update topic.');
            }
        }
        $this->redirect('admin/topics');
    }

    public function deletetopic(?int $id): void
    {
        $this->requireRole('admin');
        if ($id !== null) {
            if (Topic::hasQuestions($id)) {
                $this->flash('error', 'This topic still has questions. Delete its questions first.');
            } else {
                Topic::delete($id);
                $this->flash('ok', 'Topic removed.');
            }
        }
        $this->redirect('admin/topics');
    }

    /* ================= EXAM CONFIGURATION ================= */

    public function config(): void
    {
        $this->requireRole('admin');

        $this->view('admin/exam_config', [
            'config' => [
                'mock_question_count'     => $this->setting('mock_question_count', 50),
                'mock_time_limit_minutes' => $this->setting('mock_time_limit_minutes', 60),
                'practice_question_count' => $this->setting('practice_question_count', 10),
                'session_timeout_minutes' => $this->setting('session_timeout_minutes', 30),
                'readiness_target'        => $this->setting('readiness_target', 80),
            ],
            'saved' => Session::pullFlash('configSaved'),
        ]);
    }

    public function saveconfig(): void
    {
        $this->requireRole('admin');

        $keys = [
            'mock_question_count'     => [1, 200],
            'mock_time_limit_minutes' => [1, 600],
            'practice_question_count' => [1, 100],
            'session_timeout_minutes' => [1, 240],
            'readiness_target'        => [0, 100],
        ];

        foreach ($keys as $key => [$min, $max]) {
            $value = $this->inputInt($key, $min) ?? $min;
            $value = max($min, min($max, $value));
            Database::execute(
                'UPDATE settings SET setting_value = ? WHERE setting_key = ?',
                [(string) $value, $key]
            );
        }

        $this->flash('configSaved', 'Exam configuration saved.');
        $this->redirect('admin/config');
    }
}
