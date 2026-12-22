<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;

final class ExamSessionQuestion
{
    public static function save(int $session, int $position, array $q): void
    {
        Database::execute(
            'INSERT INTO exam_session_questions
             (session_id,question_id,position,topic_id,topic_name,subject_name,question_text,
              option_a,option_b,option_c,option_d,correct_option,explanation)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$session,$q['id'],$position,$q['topic_id'],$q['topic_name'],$q['subject_name'],
             $q['question_text'],$q['option_a'],$q['option_b'],$q['option_c'],$q['option_d'],
             $q['correct_option'],$q['explanation']]
        );
    }
    public static function all(int $session): array
    {
        return Database::query('SELECT question_id AS id, exam_session_questions.* FROM exam_session_questions WHERE session_id=? ORDER BY position',[$session]);
    }
    public static function find(int $session, int $question): ?array
    {
        return Database::first('SELECT question_id AS id, exam_session_questions.* FROM exam_session_questions WHERE session_id=? AND question_id=?',[$session,$question]);
    }
    public static function at(int $session, int $position): ?array
    {
        return Database::first('SELECT question_id AS id, exam_session_questions.* FROM exam_session_questions WHERE session_id=? AND position=?',[$session,$position]);
    }
}
