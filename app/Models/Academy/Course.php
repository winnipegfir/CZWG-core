<?php

namespace App\Models\Academy;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $table = 'academy_courses';

    protected $fillable = ['title', 'slug', 'description', 'thumbnail', 'icon', 'sort_order', 'published', 'default_enrollment', 'visitor_only', 'created_by', 'updated_by'];

    protected $casts = ['published' => 'boolean', 'default_enrollment' => 'boolean', 'visitor_only' => 'boolean'];

    public function modules()
    {
        return $this->hasMany(Module::class)->orderBy('sort_order')->orderBy('id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function progressFor(int $userId): array
    {
        $moduleIds = $this->modules()->where('published', true)->pluck('id');
        $viewed = ModuleProgress::where('user_id', $userId)->whereIn('module_id', $moduleIds)->count();

        $submissions = QuizSubmission::with('quiz')
            ->where('user_id', $userId)
            ->whereHas('quiz.module', fn ($query) => $query->where('course_id', $this->id))
            ->get();

        // Visitor Orientation is view-only: viewing every published module completes it.
        // All other courses require a graded passing self-assessment.
        $complete = $this->visitor_only
            ? ($moduleIds->isNotEmpty() && $viewed >= $moduleIds->count())
            : $submissions->contains(fn ($submission) => $submission->passed());
        $reviewPending = ! $this->visitor_only
            && ! $complete
            && $submissions->contains(fn ($submission) => $submission->status === 'pending_review');

        return [
            'status' => $complete ? 'complete' : (($viewed > 0 || $submissions->isNotEmpty()) ? 'in_progress' : 'not_started'),
            'review_pending' => $reviewPending,
            'viewed' => $viewed,
            'total' => $moduleIds->count(),
        ];
    }
}
