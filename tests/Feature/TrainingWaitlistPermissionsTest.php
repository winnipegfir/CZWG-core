<?php

namespace Tests\Feature;

use App\Models\Users\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TrainingWaitlistPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function account(int $cid, int $permissions): User
    {
        $user = new User([
            'id' => $cid,
            'fname' => 'Test',
            'lname' => 'Account',
            'email' => "test{$cid}@example.invalid",
            'permissions' => $permissions,
            'rating_id' => 2,
            'display_fname' => 'Test',
            'display_last_name' => 1,
        ]);
        $user->incrementing = false;
        $user->save();

        return $user->fresh();
    }

    private function fakeVatcanMembership(int $homeCid): void
    {
        config()->set('vatcan.api_key', null);
        config()->set('vatcan.public_roster_url', 'https://vatcan.test/division/facility/CZWG');
        config()->set('vatcan.public_roster_min_members', 1);

        Http::fake([
            'https://vatcan.test/division/facility/CZWG' => Http::response($this->rosterHtml($homeCid), 200),
        ]);
    }

    public function test_adding_guest_to_waitlist_promotes_them_to_controller(): void
    {
        $instructor = $this->account(910001, 3);
        $student = $this->account(910002, 0);
        $this->fakeVatcanMembership($student->id);

        $this->actingAs($instructor)
            ->post(route('instructor.student.add.new'), [
                'add_method' => 'student_id',
                'student_id' => $student->id,
                'entry_type' => 'New Student',
            ])
            ->assertRedirect(route('training.students.waitlist'))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, (int) $student->fresh()->permissions);
        $this->assertDatabaseHas('students', [
            'user_id' => $student->id,
            'status' => 0,
            'entry_type' => 'New Student',
        ]);
    }

    public function test_adding_existing_controller_or_higher_role_does_not_change_it(): void
    {
        $instructor = $this->account(910003, 3);
        $controller = $this->account(910004, 1);
        $this->fakeVatcanMembership($controller->id);

        $this->actingAs($instructor)->post(route('instructor.student.add.new'), [
            'add_method' => 'student_id',
            'student_id' => $controller->id,
            'entry_type' => 'New Student',
        ])->assertRedirect();

        $this->assertSame(1, (int) $controller->fresh()->permissions);
        $this->assertSame(0, (int) $controller->fresh()->studentProfile->status);
    }

    private function rosterHtml(int $homeCid): string
    {
        return <<<HTML
<!doctype html><html><body>
<h4>Home Controllers</h4>
<table><thead><tr><th>CID</th><th>Name</th><th>Rating</th></tr></thead><tbody>
<tr><td>{$homeCid}</td><td>Test Account</td><td>Student 1</td></tr>
</tbody></table>
<h4>Visiting Controllers</h4>
<table><thead><tr><th>CID</th><th>Name</th><th>Rating</th></tr></thead><tbody></tbody></table>
</body></html>
HTML;
    }
}
