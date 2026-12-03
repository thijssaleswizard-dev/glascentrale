<?php

namespace App\Http\Controllers;

use App\Models\ExecutionLog;
use App\Models\Project;
use App\Models\Schedule;
use App\Services\AuditService;
use App\Services\RobawsSyncService;
use App\Support\RoleContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExecutionController extends Controller
{
    public function __construct(private readonly RobawsSyncService $robaws) {}

    public function index(Request $request): View
    {
        $schedules = Schedule::with(['project.customer', 'project.elements', 'project.supplierOrders', 'project.versions', 'project.executionLogs.user'])
            ->whereIn('status', ['definitief', 'in_uitvoering', 'voorlopig'])
            ->orderBy('planned_date')
            ->get();

        $selectedProjectId = $request->query('project_id');
        $activeProject = $selectedProjectId
            ? Project::with(['customer', 'elements', 'supplierOrders', 'versions', 'schedules', 'executionLogs.user'])->find($selectedProjectId)
            : ($schedules->first()?->project ?? Project::with(['customer', 'elements', 'supplierOrders', 'versions', 'schedules', 'executionLogs.user'])->whereIn('status', ['in_uitvoering', 'ingepland', 'besteld'])->first());

        return view('execution.index', [
            'schedules' => $schedules,
            'activeProject' => $activeProject,
            'allActiveProjects' => Project::with('customer')->whereNotIn('status', ['aanvraag'])->latest()->get(),
        ]);
    }

    public function storeLog(Request $request, Project $project): RedirectResponse
    {
        $validated = $request->validate([
            'log_type' => ['required', 'in:uren,materiaal,meerwerk,afwijking,foto,gereedmelding'],
            'work_date' => ['required', 'date'],
            'hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'material_description' => ['nullable', 'string', 'max:200'],
            'material_cost' => ['nullable', 'numeric', 'min:0', 'max:50000'],
            'extra_work_amount' => ['nullable', 'numeric', 'min:0', 'max:50000'],
            'description' => ['required', 'string', 'max:1000'],
            'customer_signature_name' => ['nullable', 'string', 'max:120'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('execution-photos', 'public');
        }

        $user = RoleContext::currentUser();
        $schedule = $project->schedules()->latest('planned_date')->first();

        $log = ExecutionLog::create([
            'project_id' => $project->id,
            'schedule_id' => $schedule?->id,
            'user_id' => $user->id,
            'log_type' => $validated['log_type'],
            'work_date' => $validated['work_date'],
            'hours' => $validated['hours'] ?? null,
            'material_description' => $validated['material_description'] ?? null,
            'material_cost' => $validated['material_cost'] ?? 0,
            'extra_work_amount' => $validated['extra_work_amount'] ?? 0,
            'description' => $validated['description'],
            'photo_path' => $photoPath,
            'customer_signature_name' => $validated['customer_signature_name'] ?? null,
        ]);

        if ($validated['log_type'] === 'gereedmelding') {
            $project->update(['status' => 'gereed']);
            if ($schedule) {
                $schedule->update(['status' => 'afgerond']);
            }
        } elseif (in_array($project->status, ['ingepland', 'besteld', 'werkvoorbereiding'], true)) {
            $project->update(['status' => 'in_uitvoering']);
            if ($schedule && $schedule->status === 'definitief') {
                $schedule->update(['status' => 'in_uitvoering']);
            }
        }

        $this->robaws->syncLatestHours($project->fresh(['customer', 'elements', 'versions', 'executionLogs']));

        $typeLabel = ExecutionLog::TYPES[$validated['log_type']] ?? $validated['log_type'];

        AuditService::record(
            'uitvoering_geregistreerd',
            'ExecutionLog',
            $log->id,
            "{$typeLabel} geregistreerd door {$user->name} voor {$project->calculation_number}: {$validated['description']}",
            $project->id
        );

        if ($request->input('return_to') === 'project') {
            return redirect()->route('projects.show', ['project' => $project, 'tab' => 'uitvoering'])
                ->with('status', "{$typeLabel} opgeslagen. Nacalculatie en Robaws uren zijn direct bijgewerkt.");
        }

        return redirect()->route('execution.index', ['project_id' => $project->id])
            ->with('status', "{$typeLabel} opgeslagen bij {$project->calculation_number}. Nacalculatie en Robaws zijn direct bijgewerkt.");
    }
}
