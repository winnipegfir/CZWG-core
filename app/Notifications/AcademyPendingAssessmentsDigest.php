<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AcademyPendingAssessmentsDigest extends Notification
{
    use Queueable;

    public function __construct(protected $submissions)
    {
    }

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Academy assessments awaiting review')
            ->view('emails.academy-pending-assessments', [
                'instructor' => $notifiable,
                'submissions' => $this->submissions,
            ]);
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => 'Academy assessments awaiting review',
            'body' => $this->submissions->count().' self-assessment(s) still need instructor review.',
            'url' => route('academy.grading.index'),
            'icon' => 'fa-clipboard-list',
        ];
    }
}
