<?php

namespace App\Console\Commands;

use App\Models\Academy\QuizSubmission;
use App\Notifications\AcademyPendingAssessmentsDigest;
use App\Services\AcademyInstructorDirectory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class AcademyPendingAssessments extends Command
{
    protected $signature = 'academy:pending-assessments';

    protected $description = 'Email instructors a digest of Academy self-assessments awaiting review';

    public function handle(AcademyInstructorDirectory $directory): int
    {
        $submissions = QuizSubmission::with([
            'user',
            'quiz.module.course',
            'claimant',
        ])
            ->where('status', 'pending_review')
            ->orderBy('submitted_at')
            ->get();

        if ($submissions->isEmpty()) {
            $this->info('No Academy assessments are awaiting review.');
            return self::SUCCESS;
        }

        $instructors = $directory->active();
        if ($instructors->isEmpty()) {
            $this->warn('No instructors with email addresses were found.');
            return self::SUCCESS;
        }

        Notification::send($instructors, new AcademyPendingAssessmentsDigest($submissions));
        $this->info('Sent '.$submissions->count().' pending assessment(s) to '.$instructors->count().' instructor(s).');

        return self::SUCCESS;
    }
}
