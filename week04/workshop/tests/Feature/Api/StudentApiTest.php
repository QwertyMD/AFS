<?php

namespace Tests\Feature\Api;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_it_lists_students(): void
    {
        Student::factory()->count(3)->create();

        $this->getJson('/api/students')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['id', 'name', 'email', 'phone', 'address', 'date_of_birth', 'age']]]);
    }

    public function test_it_creates_a_student_with_201(): void
    {
        $payload = [
            'name' => 'Ram Kumar',
            'email' => 'ram@example.com',
            'phone' => '9800000000',
            'address' => 'Biratnagar',
            'date_of_birth' => '2004-05-10',
        ];

        $this->postJson('/api/students', $payload)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Ram Kumar')
            ->assertJsonPath('data.date_of_birth', '2004-05-10');

        $this->assertDatabaseHas('students', ['email' => 'ram@example.com']);
    }

    public function test_it_rejects_an_invalid_student_with_422(): void
    {
        $this->postJson('/api/students', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'phone']);
    }

    public function test_it_rejects_a_duplicate_email_with_422(): void
    {
        Student::factory()->create(['email' => 'taken@example.com']);

        $this->postJson('/api/students', [
            'name' => 'Other',
            'email' => 'taken@example.com',
            'phone' => '9800000001',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    public function test_it_shows_a_student(): void
    {
        $student = Student::factory()->create();

        $this->getJson("/api/students/{$student->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $student->id);
    }

    public function test_it_returns_404_for_a_missing_student(): void
    {
        $this->getJson('/api/students/999')->assertNotFound();
    }

    public function test_it_updates_a_student_keeping_the_same_email(): void
    {
        $student = Student::factory()->create();

        $this->putJson("/api/students/{$student->id}", [
            'name' => 'Updated Name',
            'email' => $student->email,
            'phone' => $student->phone,
        ])->assertOk()->assertJsonPath('data.name', 'Updated Name');
    }

    public function test_it_deletes_a_student_with_204(): void
    {
        $student = Student::factory()->create();

        $this->deleteJson("/api/students/{$student->id}")->assertNoContent();

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }
}
