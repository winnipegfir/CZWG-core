<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Replace private editor/embed URLs for the newer Academy decks with
     * Google Slides' public Publish-to-web embed URLs.
     *
     * This only changes the presentation URL on the affected modules. Course
     * assignments, progress, quizzes, permissions, and older decks are not
     * modified.
     */
    public function up(): void
    {
        $decks = [
            'departure' => [
                'introduction-to-departure-control' => 'https://docs.google.com/presentation/d/e/2PACX-1vSmS2eaNqpmtI9FmhugMUHlxPiy-HBwD5eJV6rqlNmmcq0pa6-8bJtHmK7-_Z-Fo9scAqd760hwE8pW/pubembed?start=false&loop=false&delayms=3000',
                'sids-and-departure-procedures' => 'https://docs.google.com/presentation/d/e/2PACX-1vQvp015C1WCUtweu6-9c6qx3bavSGZFiqsRqFIsnM6-nvqXOGL5a8zuKdPzoEWqRXgQfS7Cm1xKcKbp/pubembed?start=false&loop=false&delayms=3000',
                'departure-separation-and-sequencing' => 'https://docs.google.com/presentation/d/e/2PACX-1vQ2VHeMA2HnmoTKQjAq2c8NzRhounR6K1o78xo_Budr0dm_JBhts8G4ng1FiAx0KjIKSLR5Z7bcgJek/pubembed?start=false&loop=false&delayms=3000',
                'non-towered-and-special-departures' => 'https://docs.google.com/presentation/d/e/2PACX-1vQL06FrH-0dKkG0BmYyetNL-vcLx1TD6pC1PTtcRX9WaR2FEzLazJJ4l0hKb9rxIK8sUqU29cp2InNK/pubembed?start=false&loop=false&delayms=3000',
            ],
            'arrival' => [
                'introduction-to-arrival-control' => 'https://docs.google.com/presentation/d/e/2PACX-1vR8xi7K2EM04QYXPCw2q2ZeZVQ631Fih6mXDxpdOts0fYsMFIM84Kv5hveDJZwh7dqsF3h4kNaRul5V/pubembed?start=false&loop=false&delayms=3000',
                'stars-and-descent-management' => 'https://docs.google.com/presentation/d/e/2PACX-1vRxTvV8kQz8MENJtGLsR8WUAkK3fjb6K8Idnj4l2dAHJia1JFBY6Ptp7DSdVNhrZC9p5J5DeqVp7aEP/pubembed?start=false&loop=false&delayms=3000',
                'arrival-sequencing-and-spacing' => 'https://docs.google.com/presentation/d/e/2PACX-1vSOGxuwLYJmxybOjRHR5hjw5M3MlEUdrRF4PgKO5pvNmLQgS7BdN61M66n6GuMB8dUTRwreun4AxcZK/pubembed?start=false&loop=false&delayms=3000',
                'approaches-and-radar-vectoring' => 'https://docs.google.com/presentation/d/e/2PACX-1vRYdmaYXvyH5BYEjpr94TTq7AWxYc4a1yzdfGKNSZu4FAXBZMoDGEUZWGuo89WZNy0jT8k0G9on3gpF/pubembed?start=false&loop=false&delayms=3000',
                'non-towered-and-special-arrivals' => 'https://docs.google.com/presentation/d/e/2PACX-1vQRNLQIuR1PSmFJm3f909F-NSmDQ6bBVQOgvO0ALxUZL89-gVJufQN9gecMTzlhh1Hr4cEJIFyYcy_j/pubembed?start=false&loop=false&delayms=3000',
            ],
            'terminal' => [
                'terminal-operations' => 'https://docs.google.com/presentation/d/e/2PACX-1vQJHcZYN98GpeaO3h4VLSYQeqGzsKlAsc5It0dHd5cuMVmqpvylvhWRNN6FkPnF0mXBs_633uDEPA1b/pubembed?start=false&loop=false&delayms=3000',
            ],
            'center' => [
                'winnipeg-centre-airspace-and-operations' => 'https://docs.google.com/presentation/d/e/2PACX-1vQG4XiLXpXEmGQKkTvs7HXZ8rAo-GBuajGa27OmZ8SP61AmTQ2rfJISMxgnk1_hpedXPMO-8K7O1O5w/pubembed?start=false&loop=false&delayms=3000',
                'centre-ifr-departures-and-clearances' => 'https://docs.google.com/presentation/d/e/2PACX-1vSkH72i8U4LMa00oRPHJ-qBENcudxHFpm1yCiELh4lmUxo7L3rUmLDdE0G7RSPzoRWfrAkjapAE9cHF/pubembed?start=false&loop=false&delayms=3000',
                'enroute-and-airport-operations' => 'https://docs.google.com/presentation/d/e/2PACX-1vTUgjnZxo84N8V_OvOpth_7oW5Uqxz004A3OnrDlbfj1Ef2FJ6EEOmhh5c_hd7oA1e_F3eq7E1sfQFh/pubembed?start=false&loop=false&delayms=3000',
                'top-down-and-sector-management' => 'https://docs.google.com/presentation/d/e/2PACX-1vTXAkEnymyJF-HbspWUxEXzy3v1heb0volhiQ_07ZPhaVGuudVQw9tTSY_pbIxbQKwIy7slMqEhCv7I/pubembed?start=false&loop=false&delayms=3000',
            ],
        ];

        foreach ($decks as $courseSlug => $modules) {
            $courseId = DB::table('academy_courses')->where('slug', $courseSlug)->value('id');
            if (! $courseId) {
                continue;
            }

            foreach ($modules as $moduleSlug => $url) {
                DB::table('academy_modules')
                    ->where('course_id', $courseId)
                    ->where('slug', $moduleSlug)
                    ->update([
                        'google_slides_url' => $url,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Do not restore private editor URLs; administrators may have changed
        // presentation links after deployment.
    }
};
