<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TaskAuthAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/tasks')->assertRedirect(route('login'));
        $this->get('/tasks/create')->assertRedirect(route('login'));
    }

    public function test_user_can_register_and_gets_default_user_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('tasks.index'));

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->role);
    }

    public function test_user_can_login_with_remember_me_and_logout(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('tasks.index'));
        $response->assertCookie(Auth::getRecallerName());
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->getRememberToken());

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_only_sees_own_tasks_and_is_redirected_with_error_on_others_tasks(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $ownTask = $owner->tasks()->create([
            'title' => 'Owner Task',
            'description' => 'Owned by owner',
            'status' => 'pending',
        ]);

        $otherTask = $other->tasks()->create([
            'title' => 'Other Task',
            'description' => 'Owned by other',
            'status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->get('/tasks')
            ->assertOk()
            ->assertSee('Owner Task')
            ->assertDontSee('Other Task');

        $this->actingAs($owner)
            ->get("/tasks/{$otherTask->id}")
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('error');

        $this->actingAs($owner)
            ->get("/tasks/{$otherTask->id}/edit")
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('error');

        $this->actingAs($owner)
            ->put("/tasks/{$otherTask->id}", ['title' => 'Hacked', 'status' => 'pending'])
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('error');

        $this->actingAs($owner)
            ->delete("/tasks/{$otherTask->id}")
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tasks', ['id' => $otherTask->id, 'title' => 'Other Task']);
        $this->assertDatabaseHas('tasks', ['id' => $ownTask->id, 'title' => 'Owner Task']);
    }

    public function test_admin_can_view_and_manage_all_tasks(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $userTask = $user->tasks()->create([
            'title' => 'User Task',
            'description' => 'Owned by user',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get('/tasks')
            ->assertOk()
            ->assertSee('User Task');

        $this->actingAs($admin)
            ->get("/tasks/{$userTask->id}")
            ->assertOk();

        $this->actingAs($admin)
            ->get("/tasks/{$userTask->id}/edit")
            ->assertOk();

        $this->actingAs($admin)
            ->put("/tasks/{$userTask->id}", ['title' => 'Admin Updated', 'status' => 'completed'])
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('tasks', ['id' => $userTask->id, 'title' => 'Admin Updated']);

        $this->actingAs($admin)
            ->delete("/tasks/{$userTask->id}")
            ->assertRedirect(route('tasks.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tasks', ['id' => $userTask->id]);
    }
}
