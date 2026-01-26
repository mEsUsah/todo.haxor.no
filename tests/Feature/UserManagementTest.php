<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that admin can view users index page.
     */
    public function test_admin_can_view_users_page(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);

        $response = $this->actingAs($admin)->get('/users');

        $response->assertStatus(200);
        $response->assertViewIs('sections.users.index');
    }

    /**
     * Test that non-admin cannot view users page.
     */
    public function test_non_admin_cannot_view_users_page(): void
    {
        $user = User::factory()->create(['privilege_id' => 0]);

        $response = $this->actingAs($user)->get('/users');

        $response->assertStatus(403);
    }

    /**
     * Test that admin can view edit user page.
     */
    public function test_admin_can_view_edit_user_page(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);
        $user = User::factory()->create(['privilege_id' => 0]);

        $response = $this->actingAs($admin)->get("/user/{$user->id}/edit");

        $response->assertStatus(200);
        $response->assertViewIs('sections.users.edit');
        $response->assertViewHas('user', $user);
    }

    /**
     * Test that non-admin cannot view edit user page.
     */
    public function test_non_admin_cannot_view_edit_user_page(): void
    {
        $normalUser = User::factory()->create(['privilege_id' => 0]);
        $targetUser = User::factory()->create(['privilege_id' => 0]);

        $response = $this->actingAs($normalUser)->get("/user/{$targetUser->id}/edit");

        $response->assertStatus(403);
    }

    /**
     * Test that admin can update user name and email.
     */
    public function test_admin_can_update_user_name_and_email(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'privilege_id' => 0,
        ]);

        $response = $this->actingAs($admin)->post("/user/{$user->id}", [
            'name' => 'New Name',
            'email' => 'new@example.com',
            'privilege_id' => 0,
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertRedirect('/users');
        $response->assertSessionHas('status', 'User updated successfully!');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'New Name',
            'email' => 'new@example.com',
        ]);
    }

    /**
     * Test that admin can update user privilege level.
     */
    public function test_admin_can_update_user_privilege_level(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);
        $user = User::factory()->create(['privilege_id' => 0]);

        $response = $this->actingAs($admin)->post("/user/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'privilege_id' => 2,
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertRedirect('/users');

        $user->refresh();
        $this->assertEquals(2, $user->privilege_id);
    }

    /**
     * Test that admin can update user password.
     */
    public function test_admin_can_update_user_password(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);
        $user = User::factory()->create([
            'password' => Hash::make('oldpassword'),
            'privilege_id' => 0,
        ]);

        $response = $this->actingAs($admin)->post("/user/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'privilege_id' => 0,
            'password' => 'newpassword',
            'password_confirmation' => 'newpassword',
        ]);

        $response->assertRedirect('/users');

        $user->refresh();
        $this->assertTrue(Hash::check('newpassword', $user->password));
    }

    /**
     * Test that password is not changed when left blank.
     */
    public function test_password_not_changed_when_left_blank(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);
        $originalPassword = Hash::make('originalpassword');
        $user = User::factory()->create([
            'password' => $originalPassword,
            'privilege_id' => 0,
        ]);

        $response = $this->actingAs($admin)->post("/user/{$user->id}", [
            'name' => 'Updated Name',
            'email' => $user->email,
            'privilege_id' => 0,
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertRedirect('/users');

        $user->refresh();
        $this->assertEquals($originalPassword, $user->password);
    }

    /**
     * Test that non-admin cannot update users.
     */
    public function test_non_admin_cannot_update_users(): void
    {
        $normalUser = User::factory()->create(['privilege_id' => 0]);
        $targetUser = User::factory()->create([
            'name' => 'Original Name',
            'privilege_id' => 0,
        ]);

        $response = $this->actingAs($normalUser)->post("/user/{$targetUser->id}", [
            'name' => 'Hacked Name',
            'email' => $targetUser->email,
            'privilege_id' => 2,
        ]);

        $response->assertStatus(403);

        $targetUser->refresh();
        $this->assertEquals('Original Name', $targetUser->name);
    }

    /**
     * Test email validation requires unique email.
     */
    public function test_email_must_be_unique_when_updating(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);
        $existingUser = User::factory()->create(['email' => 'existing@example.com']);
        $user = User::factory()->create(['email' => 'user@example.com', 'privilege_id' => 0]);

        $response = $this->actingAs($admin)->post("/user/{$user->id}", [
            'name' => $user->name,
            'email' => 'existing@example.com',
            'privilege_id' => 0,
        ]);

        $response->assertSessionHasErrors('email');
    }

    /**
     * Test that user can keep their own email when updating.
     */
    public function test_user_can_keep_their_own_email_when_updating(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'user@example.com',
            'privilege_id' => 0,
        ]);

        $response = $this->actingAs($admin)->post("/user/{$user->id}", [
            'name' => 'New Name',
            'email' => 'user@example.com', // Same email
            'privilege_id' => 0,
        ]);

        $response->assertRedirect('/users');
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'New Name',
            'email' => 'user@example.com',
        ]);
    }

    /**
     * Test password confirmation is required.
     */
    public function test_password_confirmation_is_required(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);
        $user = User::factory()->create(['privilege_id' => 0]);

        $response = $this->actingAs($admin)->post("/user/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'privilege_id' => 0,
            'password' => 'newpassword',
            'password_confirmation' => 'wrongconfirmation',
        ]);

        $response->assertSessionHasErrors('password');
    }

    /**
     * Test that required fields are validated.
     */
    public function test_required_fields_are_validated(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);
        $user = User::factory()->create(['privilege_id' => 0]);

        $response = $this->actingAs($admin)->post("/user/{$user->id}", [
            'name' => '',
            'email' => '',
            'privilege_id' => '',
        ]);

        $response->assertSessionHasErrors(['name', 'email', 'privilege_id']);
    }

    /**
     * Test that privilege_id must be within valid range.
     */
    public function test_privilege_id_must_be_valid(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);
        $user = User::factory()->create(['privilege_id' => 0]);

        $response = $this->actingAs($admin)->post("/user/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'privilege_id' => 999,
        ]);

        $response->assertSessionHasErrors('privilege_id');
    }

    /**
     * Test that 404 is returned for non-existent user.
     */
    public function test_404_for_non_existent_user(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);

        $response = $this->actingAs($admin)->get('/user/99999/edit');

        $response->assertStatus(404);
    }

    /**
     * Test that admin can create new user.
     */
    public function test_admin_can_create_new_user(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);

        $response = $this->actingAs($admin)->post('/user', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/users');

        $this->assertDatabaseHas('users', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'privilege_id' => 0,
        ]);
    }

    /**
     * Test that non-admin cannot create users.
     */
    public function test_non_admin_cannot_create_users(): void
    {
        $user = User::factory()->create(['privilege_id' => 0]);

        $response = $this->actingAs($user)->post('/user', [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test that admin can delete a user.
     */
    public function test_admin_can_delete_user(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);
        $user = User::factory()->create(['privilege_id' => 0]);

        $response = $this->actingAs($admin)->post("/user/{$user->id}/delete");

        $response->assertRedirect('/users');
        $response->assertSessionHas('status', 'User deleted successfully!');

        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);
    }

    /**
     * Test that non-admin cannot delete users.
     */
    public function test_non_admin_cannot_delete_users(): void
    {
        $normalUser = User::factory()->create(['privilege_id' => 0]);
        $targetUser = User::factory()->create(['privilege_id' => 0]);

        $response = $this->actingAs($normalUser)->post("/user/{$targetUser->id}/delete");

        $response->assertStatus(403);

        $this->assertDatabaseHas('users', [
            'id' => $targetUser->id,
        ]);
    }

    /**
     * Test that 404 is returned when deleting non-existent user.
     */
    public function test_404_when_deleting_non_existent_user(): void
    {
        $admin = User::factory()->create(['privilege_id' => 2]);

        $response = $this->actingAs($admin)->post('/user/99999/delete');

        $response->assertStatus(404);
    }
}
