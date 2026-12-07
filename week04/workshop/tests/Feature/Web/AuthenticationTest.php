<?php

namespace Tests\Feature\Web;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private function registrationData(): array
    {
        return [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'correct-password',
            'password_confirmation' => 'correct-password',
        ];
    }

    public function test_registration_authenticates_the_user_and_hashes_the_password_without_role_escalation(): void
    {
        $this->post('/register', $this->registrationData() + ['role' => 'admin'])
            ->assertRedirect();

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->role);
        $this->assertNotSame('correct-password', $user->password);
        $this->assertTrue(Hash::check('correct-password', $user->password));
    }

    public function test_registration_requires_name_email_and_password(): void
    {
        $this->from('/register')->post('/register', [])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_registration_rejects_invalid_email_and_short_password(): void
    {
        $this->from('/register')->post('/register', array_replace($this->registrationData(), [
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]))->assertRedirect('/register')->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_duplicate_email_and_mismatched_confirmation(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from('/register')->post('/register', array_replace($this->registrationData(), [
            'email' => 'taken@example.com',
            'password_confirmation' => 'different-password',
        ]))->assertRedirect('/register')->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_registration_requires_password_confirmation(): void
    {
        $data = $this->registrationData();
        unset($data['password_confirmation']);

        $this->from('/register')->post('/register', $data)
            ->assertRedirect('/register')->assertSessionHasErrors(['password']);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_valid_login_rotates_the_session_id(): void
    {
        $user = User::factory()->create(['password' => Hash::make('correct-password')]);
        $this->get('/login')->assertOk();
        $session = $this->app['session.store'];
        $previousId = $session->getId();

        $this->withCookie($session->getName(), $previousId)
            ->post('/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($previousId, $session->getId());
    }

    public function test_invalid_login_does_not_authenticate(): void
    {
        $user = User::factory()->create(['password' => Hash::make('correct-password')]);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Invalid email or password.']);

        $this->from('/login')->post('/login', [
            'email' => 'missing@example.com',
            'password' => 'wrong-password',
        ])->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Invalid email or password.']);

        $this->assertGuest();
    }

    public function test_logout_invalidates_the_session_and_rotates_the_csrf_token(): void
    {
        $this->actingAs(User::factory()->create())->get('/courses')->assertOk();
        $session = $this->app['session.store'];
        $previousId = $session->getId();
        $previousToken = $session->token();
        $this->assertNotEmpty($previousToken);

        $this->withCookie($session->getName(), $previousId)->post('/logout')->assertRedirect();

        $this->assertGuest();
        $this->assertNotSame($previousId, $session->getId());
        $this->assertNotEmpty($session->token());
        $this->assertNotSame($previousToken, $session->token());
    }

    public function test_guests_are_redirected_to_login_for_web_resources(): void
    {
        $course = Course::factory()->create(['user_id' => User::factory()->create()->id]);
        $student = Student::factory()->create();

        foreach (['/students', '/students/create', '/courses', '/courses/create'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->post('/students', [])->assertRedirect(route('login'));
        $this->post('/courses', [])->assertRedirect(route('login'));

        foreach (['students' => $student->id, 'courses' => $course->id] as $resource => $id) {
            $this->get("/{$resource}/{$id}")->assertRedirect(route('login'));
            $this->get("/{$resource}/{$id}/edit")->assertRedirect(route('login'));
            $this->put("/{$resource}/{$id}", [])->assertRedirect(route('login'));
            $this->delete("/{$resource}/{$id}")->assertRedirect(route('login'));
        }
    }

    public function test_navigation_shows_guest_and_authenticated_links_appropriately(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertDontSee('action="'.route('logout').'"', false)
            ->assertDontSee('href="'.route('courses.index').'"', false)
            ->assertDontSee('href="'.route('students.index').'"', false);

        $this->actingAs(User::factory()->create())->get('/courses')->assertOk()
            ->assertSee('href="'.route('courses.index').'"', false)
            ->assertSee('href="'.route('students.index').'"', false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertDontSee('href="'.route('login').'"', false)
            ->assertDontSee('href="'.route('register').'"', false);
    }
}
