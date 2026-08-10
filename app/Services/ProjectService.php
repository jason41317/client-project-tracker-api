<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ProjectService
{
    public function getAll(array $filters = []): LengthAwarePaginator
    {
        $query = Project::query();

        $query->when(
            $filters['search'] ?? null,
            function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query
                        ->where('client_name', 'like', "%{$search}%")
                        ->orWhere('project_name', 'like', "%{$search}%");
                });
            }
        );

        $query->when(
            $filters['status'] ?? null,
            fn ($query, string $status) =>
                $query->where('status', $status)
        );

        $query->when(
            $filters['priority'] ?? null,
            fn ($query, string $priority) =>
                $query->where('priority', $priority)
        );

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        $query->orderBy($sort, $direction);

        return $query->paginate(
            $filters['per_page'] ?? 15
        );
    }

    public function getById(Project $project): Project
    {
        return $project;
    }

    public function create(array $data): Project
    {
        return Project::create($data);
    }

    public function update(Project $project, array $data): Project
    {
        $project->update($data);

        return $project->fresh();
    }

    public function delete(Project $project): void
    {
        $project->delete();
    }
}