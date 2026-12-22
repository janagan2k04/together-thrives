<?php
namespace Services;

use Models\Blood\DonationRecord;
use Models\Blood\ScreeningQuestion;
use Models\Blood\ScreeningResponse;

final class ScreeningService
{
    private const PERMANENT = ['age', 'weight'];

    private ScreeningQuestion $questions;
    private ScreeningResponse $responses;

    public function __construct()
    {
        $this->questions = new ScreeningQuestion();
        $this->responses = new ScreeningResponse();
    }

    public function form(?int $campaignId = null): array
    {
        return $this->questions->formFor($campaignId);
    }

    public function record(int $donorId, array $link, array $answers, ?int $campaignId = null): array
    {
        $questions = $this->questions->formFor($campaignId);
        $failed    = [];

        foreach ($questions as $question) {
            $field = ScreeningQuestion::fieldName($question);
            $given = strtolower(trim((string) ($answers[$field] ?? '')));

            if ($given !== '' && $given === strtolower((string) $question['disqualifying_answer'])) {
                $failed[] = $question;
            }
        }

        [$result, $reason] = $this->verdict($failed);

        $this->responses->create($link + [
            'donor_id'     => $donorId,
            'answers_json' => json_encode($this->answersFor($questions, $answers), JSON_UNESCAPED_UNICODE),
            'result'       => $result,
            'reason'       => $reason,
        ]);

        return ['result' => $result, 'reason' => $reason];
    }

    private function answersFor(array $questions, array $answers): array
    {
        $out = [];
        foreach ($questions as $question) {
            $out[] = [
                'id'       => (int) $question['id'],
                'question' => $question['question'],
                'answer'   => (string) ($answers[ScreeningQuestion::fieldName($question)] ?? ''),
            ];
        }
        return $out;
    }

    private function verdict(array $failed): array
    {
        if (!$failed) {
            return ['eligible', 'Cleared to donate. Bring your NIC to the venue.'];
        }

        foreach ($failed as $question) {
            foreach (self::PERMANENT as $word) {
                if (stripos($question['question'], $word) !== false) {
                    return ['ineligible', $question['question'] . ' - your answer does not meet the donation criteria.'];
                }
            }
        }

        $first = $failed[0]['question'];
        $more  = count($failed) - 1;

        return ['deferred', $more > 0
            ? $first . ' - this and ' . $more . ' other answer' . ($more === 1 ? '' : 's') . ' defer you for now.'
            : $first . ' - this answer defers you for now.'];
    }

    public function nextEligibleNote(int $donorId): ?string
    {
        $on = (new DonationRecord())->eligibleAgainOn($donorId);
        if (!$on) {
            return null;
        }

        return $on > date('Y-m-d')
            ? 'You can donate again on ' . format_date($on) . '.'
            : 'You are eligible to donate again.';
    }
}
