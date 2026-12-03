<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class PromoteActiveTrainingStudentsToController extends Migration
{
    /**
     * Bring existing active waitlist/current students into the same access
     * rule used when a new student is added. Existing higher roles are left
     * unchanged.
     */
    public function up()
    {
        DB::table('users')
            ->where('permissions', 0)
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('students')
                    ->whereColumn('students.user_id', 'users.id')
                    ->where('students.status', '!=', 2);
            })
            ->update(['permissions' => 1]);
    }

    /**
     * Permissions may have been changed by staff after deployment, so this
     * data correction is intentionally not reversed automatically.
     */
    public function down()
    {
        // Intentionally left blank.
    }
}
