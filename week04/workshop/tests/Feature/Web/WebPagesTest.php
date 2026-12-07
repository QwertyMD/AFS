<?php

namespace Tests\Feature\Web;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_the_student_list_page_shows_students(): void
    {
        $student = Student::factory()->create();

        $this->get('/students')->assertOk()->assertSee($student->name);
    }

    public function test_the_course_list_page_shows_courses(): void
    {
        $course = Course::factory()->create(['user_id' => $this->user->id]);

        $this->get('/courses')->assertOk()->assertSee($course->name);
    }

    public function test_a_student_can_still_be_created_from_the_web(): void
    {
        $this->post('/students', [
            'name' => 'Web Student',
            'email' => 'web@example.com',
            'phone' => '9800000002',
        ])->assertRedirect(route('students.index'));

        $this->assertDatabaseHas('students', ['email' => 'web@example.com']);
    }
}
