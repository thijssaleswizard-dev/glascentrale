<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\RobawsSyncLog;
use App\Services\RobawsSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RobawsController extends Controller
{
    public function __construct(private readonly RobawsSyncService $robaws) {}

    public function index(): View
    {
        return view('robaws.index', [
            'matrix' => $this->robaws->dataOwnershipMatrix(),
            'logs' => RobawsSyncLog::with('project.customer')->latest()->get(),
            'projects' => Project::with('customer')->latest()->get(),
        ]);
    }

    public function sync(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'entity_type' => ['required', 'in:offerte,project,inkoop,uren'],
            'simulate_failure' => ['nullable', 'boolean'],
        ]);

        $project = Project::findOrFail($validated['project_id']);
        $simulateFailure = (bool) ($validated['simulate_failure'] ?? false);

        $log = $this->robaws->syncProjectEntity($project, $validated['entity_type'], $simulateFailure);

        if ($log->status === 'fout') {
            return back()->withErrors(['robaws' => "Synchronisatie mislukt (gesimuleerde storing): {$log->error_message}"]);
        }

        return back()->with('status', "Robaws {$validated['entity_type']} gesynchroniseerd ({$log->robaws_reference}). Idempotency-sleutel beschermt tegen dubbele records.");
    }

    public function retry(RobawsSyncLog $log): RedirectResponse
    {
        $retried = $this->robaws->retryLog($log);

        return back()->with('status', "Herverwerking geslaagd! Record gesynchroniseerd onder {$retried->robaws_reference} (poging #{$retried->attempts}, 0 dubbele records).");
    }
}
