<?php
// Isolated SQLite service regression checks. No existing database is modified.
declare(strict_types=1);
$tmp=tempnam(sys_get_temp_dir(),'smu_test_');
putenv('SMU_DB_DRIVER=sqlite');
putenv('SMU_SQLITE_PATH='.$tmp);
define('BASE_PATH',dirname(__DIR__));
$configFile=BASE_PATH.'/app/config/config.php';
require is_file($configFile) ? $configFile : BASE_PATH.'/app/config/config.example.php';
spl_autoload_register(function(string $c): void {
    $parts=explode('\\',$c);
    $map=['Core'=>'core','Models'=>'models','Services'=>'services','Controllers'=>'controllers'];
    if (count($parts)!==3 || $parts[0]!=='App' || !isset($map[$parts[1]])) return;
    $file=BASE_PATH.'/app/'.$map[$parts[1]].'/'.$parts[2].'.php';
    if (is_file($file)) require $file;
});
use App\Core\Database;
use App\Services\QuestionBankService;
use App\Services\TrackerService;
use App\Services\ScoreService;
use App\Services\UserService;
function check(bool $ok,string $message): void { if (!$ok) throw new RuntimeException($message); echo "PASS $message\n"; }
try {
    $db=Database::connection();
    $db->exec(file_get_contents(__DIR__.'/local_test/schema-sqlite.sql'));
    $seed=file_get_contents(BASE_PATH.'/database/seed_questions.sql');
    $seed=preg_replace('/^USE\s+\w+;\s*$/mi','',$seed);
    $db->exec(preg_replace('/^--.*$/m','',$seed));
    $user=(int)Database::first("SELECT id FROM users WHERE role='student' LIMIT 1")['id'];
    $topic=(int)Database::first('SELECT topic_id FROM questions GROUP BY topic_id ORDER BY COUNT(*) DESC LIMIT 1')['topic_id'];
    $subject=(int)Database::first('SELECT subject_id FROM topics WHERE id=?',[$topic])['subject_id'];
    $other=(int)Database::first('SELECT id FROM subjects WHERE id<>? LIMIT 1',[$subject])['id'];
    $filtered=\App\Models\Question::paginate($subject,$topic,null,1,10);
    check($filtered['total']>0 && count($filtered['rows'])>0,'Filter by matching subject and topic');
    check(\App\Models\Question::paginate($other,$topic,null,1,10)['total']===0,'Reject mismatched subject and topic in query');
    $qs=QuestionBankService::practiceSet($topic,2);
    $id=TrackerService::startSession($user,'practice',null,$topic,$qs,null);
    $q=$qs[0];
    check(!TrackerService::recordAnswer($id,999999,'A')['ok'],'Reject question outside session');
    check(TrackerService::recordAnswer($id,(int)$q['id'],$q['correct_option'])['ok'],'Record selected practice answer');
    $r=TrackerService::submit($id,'practice');
    check($r['total']===count($qs) && $r['correct']===1 && $r['score']===round(100/count($qs),2),'Score only selected questions');
    $mock=QuestionBankService::mockSet(3);
    $id=TrackerService::startSession($user,'mock',null,null,$mock,1);
    check(TrackerService::saveMockAnswer($id,(int)$mock[0]['id'],$mock[0]['correct_option']),'Save mock answer');
    check(!TrackerService::saveMockAnswer($id,999999,'A'),'Reject foreign mock question');
    Database::execute("UPDATE exam_sessions SET started_at='2000-01-01 00:00:00' WHERE id=?",[$id]);
    check(!TrackerService::saveMockAnswer($id,(int)$mock[0]['id'],'A'),'Reject late answer');
    TrackerService::finalizeExpired($user);
    $row=Database::first('SELECT status,correct_count FROM exam_sessions WHERE id=?',[$id]);
    check($row['status']==='expired' && (int)$row['correct_count']===1,'Finalize saved answers on expiry');
    check(UserService::validateRegistration('Test User','UNAPPROVED-ID','Password123','Password123')!==[],'Reject unapproved student ID');
    check(ScoreService::readinessForUser(0)===0,'Zero-attempt readiness');
    Database::execute("UPDATE exam_sessions SET score_percent=60,submitted_at='2001-01-01 00:00:00' WHERE user_id=?",[$user]);
    Database::execute("UPDATE exam_sessions SET score_percent=80,submitted_at='2002-01-01 00:00:00' WHERE id=?",[$id]);
    check(ScoreService::trendForUser($user)===20,'Trend uses latest minus previous');
} finally {
    $db=null;
    @unlink($tmp);
}
