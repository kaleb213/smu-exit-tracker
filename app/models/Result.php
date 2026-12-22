<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

/**
 * Result model — read-side of exam_sessions ("results table" of the
 * design document): scores, answer review and feedback data.
 */
final class Result extends Model
{
    /** Detailed answer review of one attempt (results & feedback page). */
    public static function answerReview(int $sessionId, int $limit = 50): array
    {
        return Database::query(
            'SELECT q.id, COALESCE(x.question_text,q.question_text) AS question_text,
                    COALESCE(x.option_a,q.option_a) AS option_a, COALESCE(x.option_b,q.option_b) AS option_b,
                    COALESCE(x.option_c,q.option_c) AS option_c, COALESCE(x.option_d,q.option_d) AS option_d,
                    COALESCE(x.correct_option,q.correct_option) AS correct_option,
                    COALESCE(x.explanation,q.explanation) AS explanation,
                    COALESCE(x.topic_name,t.name) AS topic, sa.selected_option, sa.is_correct
             FROM session_answers sa
             JOIN questions q ON sa.question_id = q.id
             JOIN topics t ON q.topic_id = t.id
             LEFT JOIN exam_session_questions x ON x.session_id=sa.session_id AND x.question_id=sa.question_id
             WHERE sa.session_id = ?
             ORDER BY COALESCE(x.position,sa.id)
             LIMIT ' . max(1, $limit),
            [$sessionId]
        );
    }

    /** Strengths & weaknesses of one attempt, grouped by topic. */
    public static function topicBreakdown(int $sessionId): array
    {
        return Database::query(
            'SELECT MAX(COALESCE(x.topic_name, t.name)) AS topic,
                    MAX(COALESCE(x.subject_name, s.name)) AS subject,
                    COUNT(*) AS answered,
                    SUM(sa.is_correct = 1) AS correct,
                    ROUND(SUM(sa.is_correct = 1) / COUNT(*) * 100) AS accuracy
             FROM session_answers sa
             LEFT JOIN exam_session_questions x ON x.session_id = sa.session_id AND x.question_id = sa.question_id
             LEFT JOIN questions q ON sa.question_id = q.id
             LEFT JOIN topics t ON q.topic_id = t.id
             LEFT JOIN subjects s ON t.subject_id = s.id
             WHERE sa.session_id = ?
             GROUP BY COALESCE(x.topic_id, t.id)
             ORDER BY accuracy ASC',
            [$sessionId]
        );
    }
}
