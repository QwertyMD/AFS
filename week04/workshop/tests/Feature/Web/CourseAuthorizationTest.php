<?php

namespace Tests\Feature\Web;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function courseData(string $name): array
    {
        return [
            'name' => $name,
            'description' => 'Course description',
            'duration' => 12,
            'fee' => 100,
            'difficulty' => 'Medium',
            'is_active' => true,
        ];
    }

    public function test_users_only_see_their_own_courses_in_the_list(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $own = Course::factory()->create(['user_id' => $user->id, 'name' => 'Own unique course']);
        $foreign = Course::factory()->create(['user_id' => $other->id, 'name' => 'Foreign unique course']);

        $this->actingAs($user)->get('/courses')->assertOk()
            ->assertSee($own->name)->assertDontSee($foreign->name);
        $this->actingAs($other)->get('/courses')->assertOk()
            ->assertSee($foreign->name)->assertDontSee($own->name);
    }

    public function test_users_cannot_show_edit_update_or_delete_another_users_course(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $course = Course::factory()->create(['user_id' => $owner->id]);
        $this->actingAs($attacker);

        $this->get("/courses/{$course->id}")->assertForbidden();
        $this->get("/courses/{$course->id}/edit")->assertForbidden();
        $this->put("/courses/{$course->id}", $this->courseData('Tampered'))->assertForbidden();
        $this->delete("/courses/{$course->id}")->assertForbidden();

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'user_id' => $owner->id,
            'name' => $course->name,
        ]);
    }

    public function test_owner_can_perform_crud_and_cannot_spoof_ownership(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner);

        $this->get('/courses/create')->assertOk();
        $this->post('/courses', $this->courseData('Owner created') + ['user_id' => $other->id])
            ->assertRedirect(route('courses.index'));
        $course = Course::where('name', 'Owner created')->firstOrFail();
        $this->assertSame($owner->id, $course->user_id);

        $this->get("/courses/{$course->id}")->assertOk()->assertSee('Owner created');
        $this->get("/courses/{$course->id}/edit")->assertOk();
        $this->put("/courses/{$course->id}", $this->courseData('Owner updated') + ['user_id' => $other->id])
            ->assertRedirect(route('courses.show', $course));
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'user_id' => $owner->id, 'name' => 'Owner updated']);

        $this->delete("/courses/{$course->id}")->assertRedirect(route('courses.index'));
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_admin_can_list_and_manage_courses_owned_by_other_users(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = $this->admin();
        $first = Course::factory()->create(['user_id' => $owner->id, 'name' => 'First foreign course']);
        $second = Course::factory()->create(['user_id' => $other->id, 'name' => 'Second foreign course']);
        $this->actingAs($admin);

        $this->get('/courses')->assertOk()->assertSee($first->name)->assertSee($second->name);
        $this->get('/courses/create')->assertOk();
        $this->post('/courses', $this->courseData('Admin created'))->assertRedirect(route('courses.index'));
        $this->assertDatabaseHas('courses', ['name' => 'Admin created', 'user_id' => $admin->id]);
        $this->get("/courses/{$first->id}")->assertOk();
        $this->get("/courses/{$first->id}/edit")->assertOk();
        $this->put("/courses/{$first->id}", $this->courseData('Admin updated'))
            ->assertRedirect(route('courses.show', $first));
        $this->assertDatabaseHas('courses', ['id' => $first->id, 'user_id' => $owner->id, 'name' => 'Admin updated']);
        $this->delete("/courses/{$first->id}")->assertRedirect(route('courses.index'));
        $this->assertDatabaseMissing('courses', ['id' => $first->id]);
        $this->assertDatabaseHas('courses', ['id' => $second->id]);
    }

    public function test_students_remain_shared_between_authenticated_users(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $student = Student::factory()->create(['name' => 'Shared Student']);

        foreach ([$first, $second] as $user) {
            $this->actingAs($user)->get('/students')->assertOk()->assertSee($student->name);
            $this->get("/students/{$student->id}")->assertOk()->assertSee($student->name);
        }
    }
}
