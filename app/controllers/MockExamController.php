<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Auth;
use App\Core\Controller;
use App\Models\ExamSession;
use App\Models\ExamSessionQuestion;
use App\Services\QuestionBankService;
use App\Services\TrackerService;

final class MockExamController extends Controller
{
    public function index(): void
    {
        $this->requireRole('student');
        $this->view('student/mock_setup',['count'=>$this->setting('mock_question_count',50),
            'minutes'=>$this->setting('mock_time_limit_minutes',60)]);
    }
    public function start(): void
    {
        $this->requireRole('student');
        $count=$this->setting('mock_question_count',50);
        $minutes=$this->setting('mock_time_limit_minutes',60);
        $questions=QuestionBankService::mockSet($count);
        if (!$questions) {
            $this->flash('error','The question bank is empty.');
            $this->redirect('mock/index');
        }
        $id=TrackerService::startSession(Auth::id(),'mock',null,null,$questions,$minutes);
        $this->view('student/mock_run',['sessionId'=>$id,'questions'=>ExamSessionQuestion::all($id),
            'minutes'=>$minutes,'deadlineSec'=>$minutes*60]);
    }
    public function answer(): void
    {
        $this->requireRole('student');
        $id=$this->inputInt('session') ?? 0;
        if (!ExamSession::belongsToUser($id,Auth::id())) $this->json(['ok'=>false],403);
        $ok=TrackerService::saveMockAnswer($id,$this->inputInt('question') ?? 0,(string)$this->input('selected'));
        $this->json(['ok'=>$ok],$ok ? 200 : 409);
    }
    public function submit(): void
    {
        $this->requireRole('student');
        $id=$this->inputInt('session') ?? 0;
        $s=ExamSession::find($id);
        if (!$s || (int)$s['user_id']!==Auth::id() || $s['mode']!=='mock') $this->redirect('mock/index');
        if ($s['status']==='in_progress') {
            // Accept final form values only while the server deadline has not passed.
            $answers=$_POST['answers'] ?? [];
            if (is_array($answers) && !TrackerService::deadlinePassed($id)) {
                foreach ($answers as $qid=>$selected) {
                    if (ctype_digit((string)$qid) && is_string($selected))
                        TrackerService::saveMockAnswer($id,(int)$qid,$selected);
                }
            }
            TrackerService::submit($id,'mock');
        }
        $this->redirect('progress/results/'.$id);
    }
}
