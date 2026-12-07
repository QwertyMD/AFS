<?php

namespace Tests\Feature\Api;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_guests_receive_401_for_all_course_and_student_endpoints(): void
    {
        $course = Course::factory()->create(['user_id' => User::factory()->create()->id]);
        $student = Student::factory()->create();

        foreach (['courses' => $course->id, 'students' => $student->id] as $resource => $id) {
            $this->getJson("/api/{$resource}")->assertUnauthorized();
            $this->postJson("/api/{$resource}", [])->assertUnauthorized();
            $this->getJson("/api/{$resource}/{$id}")->assertUnauthorized();
            $this->putJson("/api/{$resource}/{$id}", [])->assertUnauthorized();
            $this->patchJson("/api/{$resource}/{$id}", [])->assertUnauthorized();
            $this->deleteJson("/api/{$resource}/{$id}")->assertUnauthorized();
        }
    }

    public function test_token_authenticated_users_only_list_and_manage_their_own_courses(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $own = Course::factory()->create(['user_id' => $owner->id, 'name' => 'API own course']);
        $foreign = Course::factory()->create(['user_id' => $other->id, 'name' => 'API foreign course']);
        $this->withToken($owner->createToken('test')->plainTextToken);

        $this->getJson('/api/courses')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id);
        $this->getJson("/api/courses/{$own->id}")->assertOk()->assertJsonPath('data.id', $own->id);
        $this->getJson("/api/courses/{$foreign->id}")->assertForbidden();
        $this->putJson("/api/courses/{$foreign->id}", $this->courseData('Tampered'))->assertForbidden();
        $this->patchJson("/api/courses/{$foreign->id}", $this->courseData('Tampered'))->assertForbidden();
        $this->deleteJson("/api/courses/{$foreign->id}")->assertForbidden();
        $this->assertDatabaseHas('courses', ['id' => $foreign->id, 'user_id' => $other->id, 'name' => $foreign->name]);

        $this->putJson("/api/courses/{$own->id}", $this->courseData('API updated') + ['user_id' => $other->id])
            ->assertOk()->assertJsonPath('data.name', 'API updated');
        $this->assertDatabaseHas('courses', ['id' => $own->id, 'user_id' => $owner->id, 'name' => 'API updated']);
        $this->deleteJson("/api/courses/{$own->id}")->assertNoContent();
        $this->assertDatabaseMissing('courses', ['id' => $own->id]);
    }

    public function test_api_course_creation_ignores_a_forged_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->withToken($owner->createToken('test')->plainTextToken)
            ->postJson('/api/courses', $this->courseData('API created') + ['user_id' => $other->id])
            ->assertCreated()->assertJsonPath('data.name', 'API created');

        $this->assertDatabaseHas('courses', ['name' => 'API created', 'user_id' => $owner->id]);
        $this->assertDatabaseMissing('courses', ['name' => 'API created', 'user_id' => $other->id]);
    }

    public function test_admin_can_access_and_manage_other_users_courses_via_api(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $course = Course::factory()->create(['user_id' => $owner->id]);
        $this->withToken($admin->createToken('test')->plainTextToken);

        $this->getJson('/api/courses')->assertOk()->assertJsonFragment(['id' => $course->id]);
        $this->postJson('/api/courses', $this->courseData('Admin API created'))
            ->assertCreated()->assertJsonPath('data.name', 'Admin API created');
        $this->assertDatabaseHas('courses', ['name' => 'Admin API created', 'user_id' => $admin->id]);
        $this->getJson("/api/courses/{$course->id}")->assertOk()->assertJsonPath('data.id', $course->id);
        $this->putJson("/api/courses/{$course->id}", $this->courseData('Admin API updated'))
            ->assertOk()->assertJsonPath('data.name', 'Admin API updated');
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'user_id' => $owner->id, 'name' => 'Admin API updated']);
        $this->deleteJson("/api/courses/{$course->id}")->assertNoContent();
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_students_are_shared_between_token_authenticated_users(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $student = Student::factory()->create();

        // A fresh guard prevents the first authenticated identity being cached for the next request.
        foreach ([$first, $second] as $user) {
            $this->app['auth']->forgetGuards();
            $this->withToken($user->createToken('test')->plainTextToken)
                ->getJson('/api/students')->assertOk()->assertJsonFragment(['id' => $student->id]);
            $this->getJson("/api/students/{$student->id}")->assertOk()->assertJsonPath('data.id', $student->id);
        }
    }
}
