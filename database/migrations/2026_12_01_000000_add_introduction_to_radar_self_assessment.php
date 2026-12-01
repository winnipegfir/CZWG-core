<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'introduction-to-aviation' => 1,
            'introduction-to-air-traffic-services' => 2,
            'software-setup' => 3,
            'clearance-delivery' => 4,
            'ground' => 5,
            'tower' => 6,
            'advanced-tower' => 7,
            'introduction-to-radar' => 8,
            'departure' => 9,
            'arrival' => 10,
            'terminal' => 11,
            'center' => 12,
        ] as $slug => $sortOrder) {
            DB::table('academy_courses')->where('slug', $slug)->update([
                'sort_order' => $sortOrder,
                'updated_at' => now(),
            ]);
        }

        // The ATIS example is shipped with the site. Keeping the player on a
        // local public asset avoids a Google Drive permission prompt for
        // students who are not signed into the editor's Google account.
        $atisCourseId = DB::table('academy_courses')
            ->where('slug', 'introduction-to-air-traffic-services')
            ->value('id');

        if ($atisCourseId) {
            DB::table('academy_modules')
                ->where('course_id', $atisCourseId)
                ->where('slug', 'the-atis')
                ->update([
                    'audio_url' => 'academy-assets/audio/introduction-to-air-traffic-services/the-atis/cywg-atis.mp3',
                    'updated_at' => now(),
                ]);
        }

        $course = DB::table('academy_courses')
            ->where('slug', 'introduction-to-radar')
            ->first();

        if (! $course) {
            return;
        }

        // Keep the published learning path deterministic after older local seeds
        // or manual editor changes.
        $assessment = DB::table('academy_modules')
            ->where('course_id', $course->id)
            ->whereIn('slug', ['final-self-assessment', 'final-knowledge-check', 'self-assessment'])
            ->orderBy('id')
            ->first();

        if (! $assessment) {
            $assessmentId = DB::table('academy_modules')->insertGetId([
                'course_id' => $course->id,
                'title' => 'Self Assessment',
                'slug' => 'final-self-assessment',
                'description' => 'Complete this assessment after reviewing every Introduction to Radar module.',
                'google_slides_url' => null,
                'slide_count' => 0,
                'slide_asset_path' => null,
                'audio_url' => null,
                'sort_order' => 5,
                'published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $assessmentId = $assessment->id;
            DB::table('academy_modules')->where('id', $assessmentId)->update([
                'title' => 'Self Assessment',
                'slug' => 'final-self-assessment',
                'description' => 'Complete this assessment after reviewing every Introduction to Radar module.',
                'sort_order' => 5,
                'published' => true,
                'updated_at' => now(),
            ]);
        }

        $quiz = DB::table('academy_quizzes')->where('module_id', $assessmentId)->first();

        if (! $quiz) {
            $quizId = DB::table('academy_quizzes')->insertGetId([
                'module_id' => $assessmentId,
                'title' => 'Introduction to Radar Self Assessment',
                'passing_score' => 80,
                'published' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $quizId = $quiz->id;
            DB::table('academy_quizzes')->where('id', $quizId)->update([
                'title' => 'Introduction to Radar Self Assessment',
                'passing_score' => 80,
                'published' => true,
                'updated_at' => now(),
            ]);
        }

        // Do not overwrite an assessment that already has student submissions.
        // Instructors can edit submitted-course questions from the Academy Editor.
        if (DB::table('academy_quiz_submissions')->where('quiz_id', $quizId)->exists()) {
            return;
        }

        DB::table('academy_questions')->where('quiz_id', $quizId)->delete();

        $questions = [
            $this->mc('What information does a correlated radar tag normally connect to the target?', [
                'A known flight plan or callsign', 'Only the aircraft paint scheme', 'A weather report', 'A runway inspection',
            ], 0, 'Correlation links the transponder target with known flight-plan or callsign information.'),
            $this->mc('What does a coasting target indicate?', [
                'The target has no current radar update', 'The aircraft has landed', 'The pilot has cancelled IFR', 'The target is automatically identified',
            ], 0, 'Coasting means current radar information is not being received; the controller must not rely on stale information.'),
            $this->mc('What does Primary Surveillance Radar identify by itself?', [
                'The target position, direction, and speed, but not the aircraft identity', 'The pilot name and route', 'The aircraft registration only', 'The assigned approach',
            ], 0, 'PSR detects reflected energy and does not identify who the aircraft is.'),
            $this->mc('Which is an approved way to establish radar identification?', [
                'Observing an expected departure target after takeoff', 'Assuming the nearest tag is correct', 'Reading the aircraft type from the flight plan only', 'Waiting for the aircraft to land',
            ], 0, 'Identification can be established by observing an expected departure, a reported position, an IDENT, a unique code, or an accepted handoff.'),
            $this->mc('What are the three primary radar-control tools introduced in the course?', [
                'Altitude, heading/routing, and speed', 'Runway, gate, and baggage', 'Weather, NOTAMs, and ATIS', 'Squawk, callsign, and aircraft type',
            ], 0, 'Radar controllers combine vertical, lateral, and speed control to organize traffic and maintain separation.'),
            $this->mc('When should a controller use “when ready” for a descent?', [
                'When the descent is discretionary and does not need to happen immediately', 'Whenever separation is already lost', 'Only after an aircraft lands', 'Only for VFR aircraft',
            ], 0, 'A discretionary descent allows the pilot to choose the start point; it should not be used when an immediate descent is required.'),
            $this->mc('What is the Canadian speed limit commonly taught below 10,000 feet ASL?', [
                '250 KIAS maximum', '180 KIAS maximum everywhere', '350 KIAS maximum', 'There is no limit',
            ], 0, 'The course teaches a commonly applied maximum of 250 KIAS below 10,000 feet ASL.'),
            $this->mc('What is the main difference between speed control and a vector?', [
                'Speed changes spacing gradually; a vector changes the aircraft’s path and can create spacing faster', 'They are identical', 'A vector changes altitude only', 'Speed control is used only after handoff',
            ], 0, 'Speed is gradual; vectors change track miles and are useful for immediate or larger spacing problems.'),
            $this->mc('What is the normal vertical separation standard taught for RVSM-capable aircraft from FL290 through FL410?', [
                '1,000 feet', '500 feet', '2,000 feet in every case', '3,000 feet',
            ], 0, 'RVSM permits 1,000 feet between appropriately capable aircraft in the specified high-level band.'),
            $this->mc('What does a Minimum Vectoring Altitude protect?', [
                'The lowest altitude at which an IFR aircraft may normally be radar vectored in an area', 'The aircraft’s assigned squawk', 'The runway occupancy time', 'The controller’s frequency',
            ], 0, 'MVA areas account for terrain and obstacles and must be respected during radar vectoring.'),
            $this->written('Explain why radar identification is required before providing radar service and describe two valid identification methods.', [
                'The controller must associate the radar target with the correct aircraft before issuing radar instructions.',
                'One valid method is described, such as observing an expected departure or matching a reported position.',
                'A second valid method is described, such as observing IDENT, matching a unique code, or accepting a handoff.',
                'The answer recognizes that correlation alone is not a substitute for approved identification.',
            ], 'Award credit for both the safety purpose and two operationally valid methods.'),
            $this->written('Two aircraft are converging and are currently separated by the minimum. Describe how you would respond as a radar controller.', [
                'Recognize that the minimum is not a planning target and that closure rate matters.',
                'Choose an early control technique such as a purposeful vector, altitude change, route change, or speed control.',
                'Confirm the instruction respects airspace, terrain/MVA, and other traffic.',
                'Continue monitoring until the required separation is stable and increasing.',
            ], 'A strong answer acts early and explains why the selected control technique solves the geometry.'),
        ];

        foreach ($questions as $index => $question) {
            $questionId = DB::table('academy_questions')->insertGetId([
                'quiz_id' => $quizId,
                'question' => $question['question'],
                'type' => $question['type'],
                'points' => $question['points'],
                'explanation' => $question['explanation'],
                'rubric' => $question['rubric'] ?? null,
                'sort_order' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($question['answers'] ?? [] as $answerIndex => $answer) {
                DB::table('academy_answers')->insert([
                    'question_id' => $questionId,
                    'answer' => $answer,
                    'is_correct' => $answerIndex === $question['correct'],
                    'sort_order' => $answerIndex + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function mc(string $question, array $answers, int $correct, string $explanation): array
    {
        return compact('question', 'answers', 'correct', 'explanation') + [
            'type' => 'multiple_choice',
            'points' => 1,
        ];
    }

    private function written(string $question, array $rubric, string $explanation): array
    {
        return [
            'question' => $question,
            'type' => 'written',
            'points' => 4,
            'rubric' => implode("\n", array_map(fn ($item) => '• '.$item, $rubric)),
            'explanation' => $explanation,
        ];
    }

    public function down(): void
    {
        // Keep course content and student records on rollback.
    }
};
