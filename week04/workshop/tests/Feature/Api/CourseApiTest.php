<?php

namespace Tests\Feature\Api;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_it_lists_courses(): void
    {
        Course::factory()->count(2)->create(['user_id' => $this->user->id]);

        $this->getJson('/api/courses')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'description', 'duration', 'fee', 'difficulty', 'is_active']]]);
    }

    public function test_it_creates_a_course_with_201(): void
    {
        $payload = [
            'name' => 'Advanced Full Stack Development',
            'description' => 'Laravel and REST APIs',
            'duration' => 12,
            'fee' => 1500,
            'difficulty' => 'Hard',
            'is_active' => true,
        ];

        $this->postJson('/api/courses', $payload)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Advanced Full Stack Development')
            ->assertJsonPath('data.difficulty', 'Hard');

        $this->assertDatabaseHas('courses', ['name' => 'Advanced Full Stack Development']);
    }

    public function test_it_rejects_an_invalid_course_with_422(): void
    {
        $this->postJson('/api/courses', ['difficulty' => 'Extreme'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'duration', 'fee', 'difficulty']);
    }

    public function test_it_shows_a_course(): void
    {
        $course = Course::factory()->create(['user_id' => $this->user->id]);

        $this->getJson("/api/courses/{$course->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $course->id);
    }

    public function test_it_returns_404_for_a_missing_course(): void
    {
        $this->getJson('/api/courses/999')->assertNotFound();
    }

    public function test_it_updates_a_course(): void
    {
        $course = Course::factory()->create(['user_id' => $this->user->id]);

        $this->putJson("/api/courses/{$course->id}", [
            'name' => 'Renamed Course',
            'description' => $course->description,
            'duration' => $course->duration,
            'fee' => $course->fee,
            'difficulty' => $course->difficulty,
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Renamed Course')
            ->assertJsonPath('data.is_active', false);
    }

    public function test_it_deletes_a_course_with_204(): void
    {
        $course = Course::factory()->create(['user_id' => $this->user->id]);

        $this->deleteJson("/api/courses/{$course->id}")->assertNoContent();

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }
}
