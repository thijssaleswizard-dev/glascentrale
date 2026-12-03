<?php

namespace App\Http\Controllers;

use App\Models\EmployeeLeave;
use App\Models\FleetResource;
use App\Models\Project;
use App\Models\Schedule;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PlanningService;
use App\Support\RoleContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanningController extends Controller
{
    public function __construct(private readonly PlanningService $planning) {}

    public function index(Request $request): View
    {
        $schedules = Schedule::with(['project.customer', 'project.supplierOrders', 'planner'])
            ->orderBy('planned_date')
            ->get();

        $projects = Project::with(['customer', 'supplierOrders', 'elements', 'versions', 'schedules'])
            ->whereNotIn('status', ['aanvraag', 'gereed'])
            ->latest()
            ->get();

        $monteurs = User::with('leaves')->where('role', 'monteur')->orderBy('name')->get();
        $resources = FleetResource::where('is_active', true)->orderBy('type')->orderBy('code')->get();
        $leaves = EmployeeLeave::with('user')->orderBy('start_date')->get();

        $usersMap = $monteurs->keyBy('id');
        $resourcesMap = $resources->keyBy('id');

        return view('planning.index', [
            'schedules' => $schedules,
            'projects' => $projects,
            'monteurs' => $monteurs,
            'resources' => $resources,
            'leaves' => $leaves,
            'usersMap' => $usersMap,
            'resourcesMap' => $resourcesMap,
            'selectedProjectId' => $request->query('project_id'),
        ]);
    }

    public function checkConflicts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'planned_date' => ['required', 'date'],
            'crew_user_ids' => ['required', 'array', 'min:1'],
            'resource_ids' => ['nullable', 'array'],
            'status' => ['required', 'in:voorlopig,definitief'],
        ]);

        $project = Project::findOrFail($validated['project_id']);

        $result = $this->planning->evaluateSchedule(
            $project,
            $validated['planned_date'],
            array_map('intval', $validated['crew_user_ids']),
            array_map('intval', $validated['resource_ids'] ?? []),
            $validated['status']
        );

        return response()->json($result);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'planned_date' => ['required', 'date'],
            'start_time' => ['required', 'string', 'max:8'],
            'end_time' => ['required', 'string', 'max:8'],
            'estimated_hours' => ['required', 'numeric', 'min:0.5', 'max:40'],
            'crew_user_ids' => ['required', 'array', 'min:1'],
            'resource_ids' => ['nullable', 'array'],
            'status' => ['required', 'in:voorlopig,definitief'],
            'notes' => ['nullable', 'string'],
        ]);

        $project = Project::with('supplierOrders')->findOrFail($validated['project_id']);
        $crewIds = array_map('intval', $validated['crew_user_ids']);
        $resourceIds = array_map('intval', $validated['resource_ids'] ?? []);

        $eval = $this->planning->evaluateSchedule(
            $project,
            $validated['planned_date'],
            $crewIds,
            $resourceIds,
            $validated['status']
        );

        if (! $eval['can_save_definitive']) {
            $firstConflict = collect($eval['conflicts'])->pluck('message')->implode(' | ');

            return back()
                ->withInput()
                ->withErrors(['planning' => $firstConflict])
                ->with('planning_alternatives', $eval['alternatives']);
        }

        $schedule = Schedule::create([
            'project_id' => $project->id,
            'planned_date' => $validated['planned_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'estimated_hours' => $validated['estimated_hours'],
            'travel_minutes' => max(15, (int) round($project->distance_km * 1.2)),
            'status' => $validated['status'],
            'crew_user_ids' => $crewIds,
            'resource_ids' => $resourceIds,
            'material_ready_checked' => $eval['material_ready'],
            'notes' => $validated['notes'] ?? null,
            'planned_by' => RoleContext::currentUser()->id,
        ]);

        if ($validated['status'] === 'definitief' && in_array($project->status, ['opdracht', 'werkvoorbereiding', 'besteld'], true)) {
            $project->update(['status' => 'ingepland']);
        }

        AuditService::record(
            'planning_aangemaakt',
            'Schedule',
            $schedule->id,
            "Project {$project->calculation_number} ingepland op {$schedule->planned_date->format('d-m-Y')} (status: {$schedule->statusMeta()['label']}).",
            $project->id
        );

        if ($request->input('return_to') === 'project') {
            return redirect()->route('projects.show', ['project' => $project, 'tab' => 'planning'])
                ->with('status', "Planning voor {$project->calculation_number} op {$schedule->planned_date->format('d-m-Y')} ({$schedule->statusMeta()['label']}) vastgelegd.");
        }

        return redirect()->route('planning.index')
            ->with('status', "Planning voor {$project->calculation_number} op {$schedule->planned_date->format('d-m-Y')} opgeslagen.");
    }

    public function promoteDefinitive(Schedule $schedule): RedirectResponse
    {
        $project = $schedule->project()->with('supplierOrders')->firstOrFail();

        $eval = $this->planning->evaluateSchedule(
            $project,
            $schedule->planned_date->toDateString(),
            $schedule->crew_user_ids ?? [],
            $schedule->resource_ids ?? [],
            'definitief',
            $schedule->id
        );

        if (! $eval['can_save_definitive']) {
            return back()
                ->withErrors(['planning' => collect($eval['conflicts'])->pluck('message')->implode(' | ')])
                ->with('planning_alternatives', $eval['alternatives']);
        }

        $schedule->update([
            'status' => 'definitief',
            'material_ready_checked' => true,
        ]);

        $project->update(['status' => 'ingepland']);

        AuditService::record(
            'planning_definitief',
            'Schedule',
            $schedule->id,
            "Voorlopige planning voor {$project->calculation_number} definitief vrijgegeven (materiaal compleet & geen conflicten).",
            $project->id
        );

        return back()->with('status', "Planning voor {$project->calculation_number} is nu definitief!");
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:100'],
        ]);

        EmployeeLeave::create($validated);

        return back()->with('status', 'Verlof/afwezigheid geregistreerd en direct meegenomen in conflictdetectie.');
    }
}
