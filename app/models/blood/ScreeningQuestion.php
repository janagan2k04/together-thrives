<?php
namespace Models\Blood;

use Core\Database;
use Core\Model;

class ScreeningQuestion extends Model
{
    protected string $table = 'screening_questions';
    protected array  $fillable = [
        'campaign_id', 'question', 'answer_type', 'disqualifying_answer', 'sort_order', 'is_default',
    ];

    public function formFor(?int $campaignId = null): array
    {
        $sql = 'SELECT * FROM screening_questions
                 WHERE deleted_at IS NULL AND (campaign_id IS NULL';
        $params = [];

        if ($campaignId) {
            $sql     .= ' OR campaign_id = ?';
            $params[] = $campaignId;
        }

        $sql .= ') ORDER BY (campaign_id IS NOT NULL), sort_order ASC, id ASC';

        return Database::all($sql, $params);
    }

    public const MAX_QUESTION = 255;

    public function ownFor(int $campaignId): array
    {
        return Database::all(
            'SELECT * FROM screening_questions
              WHERE campaign_id = ? AND deleted_at IS NULL
           ORDER BY sort_order ASC, id ASC',
            [$campaignId]
        );
    }

    public function addTo(int $campaignId, string $question, string $disqualifying): int
    {
        $next = (int) Database::value(
            'SELECT COALESCE(MAX(sort_order), 0) + 1 FROM screening_questions WHERE campaign_id = ?',
            [$campaignId]
        );

        Database::run(
            "INSERT INTO screening_questions (campaign_id, question, answer_type, disqualifying_answer, sort_order, is_default)
             VALUES (?, ?, 'yes_no', ?, ?, 0)",
            [$campaignId, $question, $disqualifying, $next]
        );
        return Database::insertId();
    }

    public function removeFrom(int $campaignId, int $questionId): bool
    {
        return Database::run(
            'UPDATE screening_questions SET deleted_at = NOW()
              WHERE id = ? AND campaign_id = ? AND deleted_at IS NULL',
            [$questionId, $campaignId]
        )->rowCount() > 0;
    }

    public static function fieldName(array $question): string
    {
        return 'q' . $question['id'];
    }
}
