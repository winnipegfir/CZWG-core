<?php

namespace App\Notifications;

use App\Models\Academy\QuizSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AcademyQuizSubmittedForReview extends Notification
{
    use Queueable;

    public function __construct(protected QuizSubmission $submission)
    {
    }

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $submission = $this->submission;
        $course = $submission->quiz->module->course;

        return (new MailMessage)
            ->subject('Academy self-assessment ready for review')
            ->view('emails.academy-self-assessment-submitted', [
                'instructor' => $notifiable,
                'student' => $submission->user,
                'course' => $course,
                'assessment' => $submission->quiz,
                'submission' => $submission,
                'gradingUrl' => route('academy.grading.show', $submission),
            ]);
    }

    public function toArray($notifiable): array
    {
        $submission = $this->submission;
        $course = $submission->quiz->module->course;
        $student = $submission->user ? $submission->user->fullName('FL') : 'Student';

        return [
            'title' => 'Academy self-assessment ready for review',
            'body' => $student.' completed the '.$course->title.' self-assessment.',
            'url' => route('academy.grading.show', $submission),
            'icon' => 'fa-clipboard-check',
        ];
    }
}
