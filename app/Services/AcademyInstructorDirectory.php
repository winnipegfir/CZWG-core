<?php

namespace App\Services;

use App\Models\Users\User;
use Illuminate\Database\Eloquent\Collection;

class AcademyInstructorDirectory
{
    /**
     * Return instructors and administrators who can grade Academy submissions.
     *
     * This deliberately mirrors User::isTrainingInstructor() so the email list
     * does not depend on one particular staff role being set.
     */
    public function active(): Collection
    {
        return User::query()
            ->where(function ($query) {
                $query->where('permissions', 3)
                    ->orWhere('permissions', '>=', 5)
                    ->orWhereHas('instructorProfile')
                    ->orWhereHas('teacherProfile', function ($teacher) {
                        $teacher->where('is_instructor', true);
                    });
            })
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('lname')
            ->orderBy('fname')
            ->get();
    }
}
