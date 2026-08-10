<?php

use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function authenticatedUser(): User
{
    return User::factory()->create();
}

it('requires authentication to access projects', function () {
    $this->getJson('/api/v1/projects')
        ->assertUnauthorized();
});

it('can list projects', function () {
    $user = authenticatedUser();

    Project::factory()->count(3)->create();

    $this->actingAs($user)
        ->getJson('/api/v1/projects')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('requires client name and project name', function () {
    $user = authenticatedUser();

    $this->actingAs($user)
        ->postJson('/api/v1/projects', [
            'status' => 'planning',
            'priority' => 'high',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'client_name',
            'project_name',
        ]);
});

it('rejects an invalid status', function () {
    $user = authenticatedUser();

    $payload = [
        'client_name' => 'Acme Corporation',
        'project_name' => 'Website Redesign',
        'status' => 'invalid_status',
        'priority' => 'high',
    ];

    $this->actingAs($user)
        ->postJson('/api/v1/projects', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'status',
        ]);
});

it('rejects an invalid priority', function () {
    $user = authenticatedUser();

    $payload = [
        'client_name' => 'Acme Corporation',
        'project_name' => 'Website Redesign',
        'status' => 'planning',
        'priority' => 'urgent',
    ];

    $this->actingAs($user)
        ->postJson('/api/v1/projects', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'priority',
        ]);
});

it('rejects a due date earlier than the start date', function () {
    $user = authenticatedUser();

    $payload = [
        'client_name' => 'Acme Corporation',
        'project_name' => 'Website Redesign',
        'status' => 'planning',
        'priority' => 'high',
        'start_date' => '2026-08-20',
        'due_date' => '2026-08-10',
    ];

    $this->actingAs($user)
        ->postJson('/api/v1/projects', $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'due_date',
        ]);
});

it('can retrieve a single project', function () {
    $user = authenticatedUser();

    $project = Project::factory()->create();

    $this->actingAs($user)
        ->getJson("/api/v1/projects/{$project->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $project->id);
});

it('returns 404 when project does not exist', function () {
    $user = authenticatedUser();

    $this->actingAs($user)
        ->getJson('/api/v1/projects/999999')
        ->assertNotFound();
});

it('can update a project', function () {
    $user = authenticatedUser();

    $project = Project::factory()->create([
        'status' => ProjectStatus::PLANNING,
    ]);

    $payload = [
        'client_name' => 'Updated Client',
        'project_name' => 'Updated Project',
        'description' => 'Updated description',
        'status' => ProjectStatus::IN_PROGRESS->value,
        'priority' => ProjectPriority::HIGH->value,
        'start_date' => '2026-08-10',
        'due_date' => '2026-09-30',
    ];

    $this->actingAs($user)
        ->putJson("/api/v1/projects/{$project->id}", $payload)
        ->assertOk()
        ->assertJsonPath(
            'data.projectName',
            'Updated Project'
        );

    $this->assertDatabaseHas('projects', [
        'id' => $project->id,
        'project_name' => 'Updated Project',
        'status' => ProjectStatus::IN_PROGRESS->value,
    ]);
});

it('can delete a project', function () {
    $user = authenticatedUser();

    $project = Project::factory()->create();

    $this->actingAs($user)
        ->deleteJson("/api/v1/projects/{$project->id}")
        ->assertNoContent();

    $this->assertSoftDeleted('projects', [
        'id' => $project->id,
    ]);
});

it('can search projects', function () {
    $user = authenticatedUser();

    Project::factory()->create([
        'client_name' => 'Acme Corporation',
        'project_name' => 'Website Redesign',
    ]);

    Project::factory()->create([
        'client_name' => 'Other Company',
        'project_name' => 'Mobile App',
    ]);

    $this->actingAs($user)
        ->getJson('/api/v1/projects?search=Acme')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath(
            'data.0.clientName',
            'Acme Corporation'
        );
});

it('can filter projects by status', function () {
    $user = authenticatedUser();

    Project::factory()->create([
        'status' => ProjectStatus::PLANNING,
    ]);

    Project::factory()->create([
        'status' => ProjectStatus::COMPLETED,
    ]);

    $this->actingAs($user)
        ->getJson('/api/v1/projects?status=planning')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('can filter projects by priority', function () {
    $user = authenticatedUser();

    Project::factory()->create([
        'priority' => ProjectPriority::HIGH,
    ]);

    Project::factory()->create([
        'priority' => ProjectPriority::LOW,
    ]);

    $this->actingAs($user)
        ->getJson('/api/v1/projects?priority=high')
        ->assertOk()
        ->assertJsonCount(1, 'data');
});

it('can sort projects by due date', function () {
    $user = authenticatedUser();

    $later = Project::factory()->create([
        'due_date' => '2026-09-30',
    ]);

    $earlier = Project::factory()->create([
        'due_date' => '2026-08-30',
    ]);

    $response = $this->actingAs($user)
        ->getJson('/api/v1/projects?sort=due_date&direction=asc')
        ->assertOk();

    $response->assertJsonPath('data.0.id', $earlier->id);
    $response->assertJsonPath('data.1.id', $later->id);
});