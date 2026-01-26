<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskListManagementTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that authenticated user can delete a list.
     */
    public function test_authenticated_user_can_delete_list(): void
    {
        $user = User::factory()->create();
        $list = TaskList::create(['name' => 'Test List', 'data' => '']);

        $response = $this->actingAs($user)->post("/list/{$list->id}/delete");

        $response->assertRedirect('/lists');
        $response->assertSessionHas('status', 'List deleted successfully!');

        $this->assertDatabaseMissing('task_lists', [
            'id' => $list->id,
        ]);
    }

    /**
     * Test that deleting a list also deletes associated tasks.
     */
    public function test_deleting_list_cascades_to_tasks(): void
    {
        $user = User::factory()->create();
        $list = TaskList::create(['name' => 'Test List', 'data' => '']);

        // Create tasks associated with this list
        $task1 = Task::create(['title' => 'Task 1', 'complete' => false, 'list' => $list->id]);
        $task2 = Task::create(['title' => 'Task 2', 'complete' => false, 'list' => $list->id]);

        $response = $this->actingAs($user)->post("/list/{$list->id}/delete");

        $response->assertRedirect('/lists');

        // Verify list is deleted
        $this->assertDatabaseMissing('task_lists', [
            'id' => $list->id,
        ]);

        // Verify tasks are deleted
        $this->assertDatabaseMissing('tasks', [
            'id' => $task1->id,
        ]);
        $this->assertDatabaseMissing('tasks', [
            'id' => $task2->id,
        ]);
    }

    /**
     * Test that unauthenticated user cannot delete a list.
     */
    public function test_unauthenticated_user_cannot_delete_list(): void
    {
        $list = TaskList::create(['name' => 'Test List', 'data' => '']);

        $response = $this->post("/list/{$list->id}/delete");

        $response->assertRedirect('/login');

        $this->assertDatabaseHas('task_lists', [
            'id' => $list->id,
        ]);
    }

    /**
     * Test that 404 is returned when deleting non-existent list.
     */
    public function test_404_when_deleting_non_existent_list(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/list/99999/delete');

        $response->assertStatus(404);
    }
}
