# Winnipeg FIR Academy — review notifications PR

This is a minimal PR file set. It contains only the files needed for the Academy
self-assessment review workflow; it is not a copy of the full website.

## What it adds

- Sends instructors an email and an in-site notification when a written
  self-assessment is submitted for review.
- Puts a direct link in the notification to that exact submission's grading
  page.
- Adds an explicit Claim assessment action. The first instructor to claim
  a pending assessment becomes responsible for it. The claim is protected by a
  database lock so two instructors cannot claim it at the same time.
- Posts a claim notice to the existing training Discord webhook, including the
  student, course, assessment, instructor, and direct grading link.
- Posts new pending assessments and claim updates to a separate Academy
  grading Discord webhook using Winnipeg FIR-branded embeds.
- Sends all active instructors a monthly digest of still-pending assessments on
  the first of each month at 08:00 America/Winnipeg.
- Adds claimant and notification timestamps to the submission record.

Visitor orientation remains view-only and does not generate a review
notification. Auto-graded quizzes also do not generate a review notification;
only submissions that actually need written-answer review do.

## Files to copy into the repository

Copy these files while preserving the paths shown:

~~~text
app/Console/Commands/AcademyPendingAssessments.php
app/Console/Kernel.php
app/Http/Controllers/Academy/AcademyQuizController.php
app/Models/Academy/QuizSubmission.php
app/Notifications/AcademyPendingAssessmentsDigest.php
app/Notifications/AcademyQuizSubmittedForReview.php
app/Services/AcademyInstructorDirectory.php
app/Services/DiscordTrainingWebhook.php
config/services.php
database/migrations/2026_12_31_000000_add_academy_review_workflow.php
resources/views/academy/admin/grade.blade.php
resources/views/academy/admin/submissions.blade.php
resources/views/emails/academy-pending-assessments.blade.php
resources/views/emails/academy-self-assessment-submitted.blade.php
routes/web.php
~~~

## Deployment

1. Put the files above into the current CZWG-core checkout and commit them
   on a new branch.
2. Open a pull request and let the normal Laravel checks run.
3. After merging, on the production server run:

   ~~~bash
   php artisan migrate --force
   php artisan optimize:clear
   ~~~

4. Confirm the existing DISCORD_TRAINING_WEBHOOK value is configured if
   the existing training-channel notices are wanted. Email still works
   without either Discord webhook.
5. In Discord, create a text channel named Academy Grading (or a similar
   name), create a channel webhook, and add its URL to the production .env:

   ~~~dotenv
   DISCORD_ACADEMY_GRADING_WEBHOOK=https://discord.com/api/webhooks/...
   ~~~

   The code cannot create a Discord channel itself; the webhook is the secure
   connection to the channel you create. Do not commit the webhook URL to Git.
6. Confirm the server cron invokes php artisan schedule:run every minute;
   that is what runs the monthly digest at its Winnipeg-time schedule.

The notification send is deliberately wrapped so a temporary mail-provider
failure does not prevent a student submission from being saved. Instructors
can still find pending work in the Academy grading queue.

## Verification checklist

- Submit a written self-assessment as a student.
- Confirm instructors receive the email and in-site notification.
- Open the email link, claim the assessment, and confirm the Discord notice.
- Confirm another instructor cannot claim or grade the claimed submission
  unless they have administrator permissions.
- Run php artisan academy:pending-assessments manually once to verify the
  digest and mail configuration.
