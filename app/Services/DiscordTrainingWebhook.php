<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DiscordTrainingWebhook
{
    protected ?string $url;
    protected ?string $academyGradingUrl;

    public function __construct()
    {
        $this->url = config('services.discord.training_webhook');
        $this->academyGradingUrl = config('services.discord.academy_grading_webhook');
    }

    public function waitlistAdded(string $studentName, int $studentCid, string $entryType, string $addedBy): void
    {
        $typeLabel = match($entryType) {
            'New Student'  => 'Home Student',
            'New Visitor'  => 'Visiting Controller',
            'New Transfer' => 'Transfer Controller',
            default        => $entryType,
        };

        $this->send([
            'embeds' => [[
                'title'       => 'Student Added to Waitlist',
                'description' => "**{$studentName}** ({$studentCid}) was added to the waitlist.",
                'color'       => 0xf59e0b,
                'fields'      => [
                    ['name' => 'Type',     'value' => $typeLabel,  'inline' => true],
                    ['name' => 'Added by', 'value' => $addedBy,    'inline' => true],
                ],
                'timestamp'   => now()->toIso8601String(),
            ]],
        ]);
    }

    public function studentLinked(string $studentName, int $studentCid, string $instructorName, string $linkedBy): void
    {
        $this->send([
            'embeds' => [[
                'title'       => 'Student Linked to Instructor',
                'description' => "**{$studentName}** ({$studentCid}) was linked to **{$instructorName}**.",
                'color'       => 0x22c55e,
                'fields'      => [
                    ['name' => 'Instructor', 'value' => $instructorName, 'inline' => true],
                    ['name' => 'Linked by',  'value' => $linkedBy,       'inline' => true],
                ],
                'timestamp'   => now()->toIso8601String(),
            ]],
        ]);
    }

    public function studentUnlinked(string $studentName, int $studentCid, string $removedBy): void
    {
        $this->send([
            'embeds' => [[
                'title'       => 'Student Unlinked',
                'description' => "**{$studentName}** ({$studentCid}) was unlinked locally from their instructor and returned to the waitlist. Training history was preserved.",
                'color'       => 0xef4444,
                'fields'      => [
                    ['name' => 'Unlinked by', 'value' => $removedBy, 'inline' => true],
                ],
                'timestamp'   => now()->toIso8601String(),
            ]],
        ]);
    }

    public function academyAssessmentClaimed(
        string $studentName,
        string $courseTitle,
        string $assessmentTitle,
        string $instructorName,
        string $gradingUrl
    ): void {
        $payload = [
            'embeds' => [[
                'author'      => [
                    'name'     => 'The Winnipeg FIR',
                    'icon_url' => 'https://winnipegfir.ca/storage/files/uploads/1667525192.png',
                ],
                'title'       => 'Academy Grading — Assessment Claimed',
                'description' => "**{$instructorName}** claimed **{$studentName}**'s self-assessment for review.",
                'url'         => $gradingUrl,
                'color'       => 0x0a3550,
                'fields'      => [
                    ['name' => 'Course',     'value' => $courseTitle,     'inline' => true],
                    ['name' => 'Assessment', 'value' => $assessmentTitle, 'inline' => true],
                    ['name' => 'Open grading page', 'value' => "[Review submission]({$gradingUrl})"],
                ],
                'footer'      => ['text' => 'Winnipeg FIR Academy · Instructor grading'],
                'timestamp'   => now()->toIso8601String(),
            ]],
        ];

        $this->send($payload);
        if ($this->academyGradingUrl !== $this->url) {
            $this->sendTo($this->academyGradingUrl, $payload);
        }
    }

    public function academyAssessmentSubmittedForReview(
        string $studentName,
        string $courseTitle,
        string $assessmentTitle,
        string $gradingUrl,
        string $submittedAt
    ): void {
        $this->sendTo($this->academyGradingUrl, [
            'embeds' => [[
                'author'      => [
                    'name'     => 'The Winnipeg FIR',
                    'icon_url' => 'https://winnipegfir.ca/storage/files/uploads/1667525192.png',
                ],
                'title'       => 'Academy Grading — Assessment Ready',
                'description' => "**{$studentName}** completed a self-assessment and it is ready for instructor review.",
                'url'         => $gradingUrl,
                'color'       => 0xd4a72c,
                'fields'      => [
                    ['name' => 'Course',     'value' => $courseTitle,     'inline' => true],
                    ['name' => 'Assessment', 'value' => $assessmentTitle, 'inline' => true],
                    ['name' => 'Submitted',  'value' => $submittedAt,    'inline' => true],
                    ['name' => 'Open grading page', 'value' => "[Review and claim submission]({$gradingUrl})"],
                ],
                'footer'      => ['text' => 'Winnipeg FIR Academy · Instructor grading'],
                'timestamp'   => now()->toIso8601String(),
            ]],
        ]);
    }

    protected function send(array $payload): void
    {
        $this->sendTo($this->url, $payload);
    }

    protected function sendTo(?string $url, array $payload): void
    {
        if (!$url) {
            return;
        }

        try {
            Http::post($url, $payload);
        } catch (\Exception $e) {
            // fire and forget
        }
    }
}
