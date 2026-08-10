<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectIndexRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $projectService
    ) {}

    public function index(ProjectIndexRequest $request)
    {
        return ProjectResource::collection(
            $this->projectService->getAll($request->validated())
        );
    }

    public function store(StoreProjectRequest $request)
    {
        $project = $this->projectService->create(
            $request->validated()
        );

        return (new ProjectResource($project))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Project $project)
    {
        return new ProjectResource(
            $this->projectService->getById($project)
        );
    }

    public function update(
        UpdateProjectRequest $request,
        Project $project
    ) {
        $project = $this->projectService->update(
            $project,
            $request->validated()
        );

        return new ProjectResource($project);
    }

    public function destroy(Project $project)
    {
        $this->projectService->delete($project);

        return response()->noContent();
    }
}
