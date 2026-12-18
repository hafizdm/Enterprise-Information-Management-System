<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use App\Models\Employee;

class ProjectController extends Controller
{
    public const ALLOWED_PER_PAGE = [10, 25, 50, 100];
    public const DEFAULT_PER_PAGE = 10;

    /**
     * Display a listing of projects.
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', self::DEFAULT_PER_PAGE);
        if (!in_array($perPage, self::ALLOWED_PER_PAGE, true)) {
            $perPage = self::DEFAULT_PER_PAGE;
        }

        $query = Project::with('approvalEmployee')->latest();
        $projects = (clone $query)
            ->paginate($perPage)
            ->withQueryString();

        if ($projects->lastPage() > 0 && $projects->currentPage() > $projects->lastPage()) {
            $projects = (clone $query)
                ->paginate($perPage, ['*'], 'page', $projects->lastPage())
                ->withQueryString();
        }

        $allowedPerPage = self::ALLOWED_PER_PAGE;

        return view('master.projects.index', compact('projects', 'perPage', 'allowedPerPage'));
    }

    /**
     * Show the form for creating a new project.
     */
    public function create()
    {
        $employees = Employee::orderBy('full_name')->get();

        return view('master.projects.create', compact('employees'));
    }

    /**
     * Store a newly created project.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'cost_center' => 'required|string|max:255',
            'approval_employee_id' => 'required|exists:employees,id',
        ]);

        Project::create($validated);

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project berhasil ditambahkan.');
    }

    /**
     * Display the specified project.
     */
    public function show(Project $project)
    {
        return view('master.projects.show', compact('project'));
    }

    /**
     * Show the form for editing the specified project.
     */
    public function edit(Project $project)
    {
        $employees = Employee::orderBy('full_name')->get();

        return view('master.projects.edit', compact('project', 'employees'));
    }

    /**
     * Update the specified project.
     */
    public function update(Request $request, Project $project)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'location' => 'required|string|max:255',
            'cost_center' => 'required|string|max:255',
            'approval_employee_id' => 'required|exists:employees,id',
        ]);

        $project->update($validated);

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project berhasil diperbarui.');
    }

    /**
     * Remove the specified project.
     */
    public function destroy(Project $project)
    {
        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', 'Project berhasil dihapus.');
    }
}