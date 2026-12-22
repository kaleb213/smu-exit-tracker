<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Database;
use App\Models\ExamSession;
use App\Models\ExamSessionQuestion;
use App\Models\Question;

final class TrackerService
{
    public static function startSession(int $userId, string $mode, ?int $subjectId, ?int $topicId, array $questions, ?int $timeLimit): int
    {
        if (!$questions || !in_array($mode,['practice','mock'],true)) throw new \InvalidArgumentException('Invalid exam');
        $db=Database::connection();
        $db->beginTransaction();
        try {
            $id=ExamSession::create($userId,$mode,$subjectId,$topicId,count($questions),$timeLimit);
            foreach ($questions as $position=>$q) {
                $full=Question::find((int)$q['id']);
                if (!$full || !$full['is_validated']) throw new \RuntimeException('Question is no longer available');
                ExamSessionQuestion::save($id,$position,$full);
            }
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        $_SESSION['exam_positions'][$id]=0;
        return $id;
    }
    public static function currentQuestion(int $id): ?array
    {
        $pos=(int)($_SESSION['exam_positions'][$id] ?? 0);
        $q=ExamSessionQuestion::at($id,$pos);
        if ($q) unset($q['correct_option'],$q['explanation']);
        return $q;
    }
    public static function recordAnswer(int $id,int $qid,?string $selected): array
    {
        $s=ExamSession::find($id);
        if (!$s || $s['status']!=='in_progress' || $s['mode']!=='practice'
            || !in_array($selected,['A','B','C','D'],true)) return ['ok'=>false];
        $q=ExamSessionQuestion::at($id,(int)($_SESSION['exam_positions'][$id] ?? 0));
        if (!$q || (int)$q['id']!==$qid) return ['ok'=>false,'error'=>'Question is no longer current.'];
        $correct=$selected===$q['correct_option'];
        ExamSession::addAnswer($id,$qid,$selected,$correct);
        $_SESSION['exam_positions'][$id]=(int)$q['position']+1;
        return ['ok'=>true,'correct'=>$correct,'correctOption'=>$q['correct_option'],'explanation'=>$q['explanation']];
    }
    public static function skipCurrent(int $id): void
    {
        $s=ExamSession::find($id);
        if (!$s || $s['status']!=='in_progress' || $s['mode']!=='practice') return;
        $q=ExamSessionQuestion::at($id,(int)($_SESSION['exam_positions'][$id] ?? 0));
        if (!$q) return;
        ExamSession::addAnswer($id,(int)$q['id'],null,false);
        $_SESSION['exam_positions'][$id]=(int)$q['position']+1;
    }
    public static function deadlinePassed(int $id): bool
    {
        $s=ExamSession::find($id);
        if (!$s || $s['time_limit_minutes']===null) return false;
        $start=new \DateTimeImmutable($s['started_at'],new \DateTimeZone('UTC'));
        return time() >= $start->getTimestamp()+(int)$s['time_limit_minutes']*60;
    }
    public static function saveMockAnswer(int $id,int $qid,string $selected): bool
    {
        if (!in_array($selected,['A','B','C','D'],true)) return false;
        $db=Database::connection(); $db->beginTransaction();
        try {
            self::lockSession($id);
            $s=ExamSession::find($id);
            $q=ExamSessionQuestion::find($id,$qid);
            if (!$s || !$q || $s['mode']!=='mock' || $s['status']!=='in_progress' || self::deadlinePassed($id)) {
                $db->rollBack(); return false;
            }
            ExamSession::addAnswer($id,$qid,$selected,$selected===$q['correct_option']);
            $db->commit(); return true;
        } catch (\Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
    }
    private static function lockSession(int $id): void
    {
        Database::first('SELECT id FROM exam_sessions WHERE id=?'.(DB_DRIVER==='mysql' ? ' FOR UPDATE' : ''),[$id]);
    }
    public static function finalizeExpired(?int $userId=null): void
    {
        $sql="SELECT id FROM exam_sessions WHERE mode='mock' AND status='in_progress'";
        $params=[];
        if ($userId!==null) { $sql.=' AND user_id=?'; $params[]=$userId; }
        foreach (Database::query($sql,$params) as $r) {
            $id=(int)$r['id'];
            if (self::deadlinePassed($id) && ExamSessionQuestion::at($id,0)) self::submit($id,'mock');
        }
    }
    public static function submit(int $id,string $mode): array
    {
        $db=Database::connection();
        $db->beginTransaction();
        try {
            self::lockSession($id);
            $s=ExamSession::find($id);
            if (!$s || $s['mode']!==$mode) throw new \InvalidArgumentException('Invalid session');
            if ($s['status']!=='in_progress') {
                $db->commit();
                return ['total'=>(int)$s['total_questions'],'correct'=>(int)$s['correct_count'],'score'=>(float)$s['score_percent']];
            }
            $questions=ExamSessionQuestion::all($id);
            if (!$questions) throw new \RuntimeException('This older session has no saved question selection. Start a new session.');
            foreach ($questions as $q) {
                $exists=Database::first('SELECT id FROM session_answers WHERE session_id=? AND question_id=?',[$id,$q['id']]);
                if (!$exists) ExamSession::addAnswer($id,(int)$q['id'],null,false);
            }
            $result=ExamSession::complete($id,$mode==='mock' && self::deadlinePassed($id));
            $db->commit();
            unset($_SESSION['exam_positions'][$id]);
            return $result;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }
}
