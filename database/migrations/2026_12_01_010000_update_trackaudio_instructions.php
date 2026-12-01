<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $course = DB::table('academy_courses')->where('slug', 'software-setup')->first();

        if (! $course) {
            return;
        }

        $replacements = [
            'Audio for VATSIM (AFV)' => 'TrackAudio',
            'Audio for VATSIM, or AFV' => 'TrackAudio',
            'Audio for VATSIM' => 'TrackAudio',
            'AFV audio/PTT settings' => 'TrackAudio audio/PTT settings',
            'AFV shows an unexpected frequency' => 'TrackAudio shows an unexpected frequency',
            'add it in AFV' => 'add it in TrackAudio',
            'connect AFV' => 'connect TrackAudio',
            'AFV should automatically' => 'TrackAudio should automatically',
            'Open AFV Settings' => 'Open TrackAudio Settings',
            'in AFV' => 'in TrackAudio',
            'AFV Settings' => 'TrackAudio Settings',
            'AFV standalone client' => 'TrackAudio client',
            'AFV client' => 'TrackAudio client',
            'Audio for VATSIM manual' => 'TrackAudio documentation',
            'Additional reference: <a href="https://audio.vatsim.net/downloads/manual.pdf" target="_blank" rel="noopener">Audio for VATSIM manual</a>.' => 'Download TrackAudio from the <a href="https://github.com/pierr3/TrackAudio/releases" target="_blank" rel="noopener">official TrackAudio releases</a>.',
            'https://audio.vatsim.net/docs/atc/euroscope' => 'https://github.com/pierr3/TrackAudio/releases',
            'vATIS and AFV should now be installed, configured, and ready to use with EuroScope.' => 'vATIS and TrackAudio should now be installed, configured, and ready to use with EuroScope.',
            'AFV' => 'TrackAudio',
        ];

        DB::table('academy_courses')->where('id', $course->id)->update([
            'description' => 'Install and configure EuroScope, Winnipeg sector files, vATIS, TrackAudio, Discord, and TeamSpeak for controlling in the Winnipeg FIR.',
            'updated_at' => now(),
        ]);

        foreach (DB::table('academy_modules')->where('course_id', $course->id)->get() as $module) {
            if (! is_string($module->content ?? null)) {
                continue;
            }

            $content = str_replace(array_keys($replacements), array_values($replacements), $module->content);
            $description = $module->description;
            if ($module->slug === 'external-client-walkthrough') {
                $description = 'Install and configure vATIS and TrackAudio, then connect them to your controlling session.';
            }

            DB::table('academy_modules')->where('id', $module->id)->update([
                'description' => $description,
                'content' => $content,
                'updated_at' => now(),
            ]);
        }

        $moduleIds = DB::table('academy_modules')->where('course_id', $course->id)->pluck('id');
        $quizIds = DB::table('academy_quizzes')->whereIn('module_id', $moduleIds)->pluck('id');
        foreach (DB::table('academy_questions')->whereIn('quiz_id', $quizIds)->get() as $question) {
            DB::table('academy_questions')->where('id', $question->id)->update([
                'question' => str_replace(array_keys($replacements), array_values($replacements), $question->question),
                'explanation' => $question->explanation === null
                    ? null
                    : str_replace(array_keys($replacements), array_values($replacements), $question->explanation),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep the updated training content when rolling back code.
    }
};
