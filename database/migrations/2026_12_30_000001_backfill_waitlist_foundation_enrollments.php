<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $slugs = [
            'introduction-to-air-traffic-services',
            'introduction-to-aviation',
            'software-setup',
            'clearance-delivery',
            'ground',
        ];

        $courseIds = DB::table('academy_courses')->whereIn('slug', $slugs)->pluck('id');
        if ($courseIds->isEmpty()) {
            return;
        }

        $userIds = DB::table('students')
            ->where('status', '!=', 2)
            ->whereNull('instructor_id')
            ->whereIn('user_id', DB::table('users')->select('id'))
            ->pluck('user_id');
        if ($userIds->isEmpty()) {
            return;
        }

        $now = now();
        DB::transaction(function () use ($userIds, $courseIds, $now) {
            foreach ($userIds as $userId) {
                foreach ($courseIds as $courseId) {
                    $enrollment = DB::table('academy_enrollments')
                        ->where('user_id', $userId)->where('course_id', $courseId)->first();

                    if (! $enrollment) {
                        DB::table('academy_enrollments')->insert([
                            'user_id' => $userId, 'course_id' => $courseId,
                            'source' => 'waitlist', 'active' => true,
                            'assigned_by' => null, 'assigned_at' => $now,
                            'completed_at' => null, 'created_at' => $now, 'updated_at' => $now,
                        ]);
                    } elseif (! $enrollment->active) {
                        DB::table('academy_enrollments')
                            ->where('user_id', $userId)->where('course_id', $courseId)
                            ->update([
                                'source' => 'waitlist', 'active' => true,
                                'assigned_by' => null, 'assigned_at' => $now, 'updated_at' => $now,
                            ]);
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Keep these records on rollback so completed training is not removed.
    }
};
