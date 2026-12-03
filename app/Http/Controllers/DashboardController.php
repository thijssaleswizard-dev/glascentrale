<?php

namespace App\Http\Controllers;

use App\Models\AiExtraction;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\RobawsSyncLog;
use App\Models\Schedule;
use App\Models\SupplierOrder;
use App\Models\User;
use App\Support\RoleContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $projects = Project::with(['customer', 'elements', 'versions', 'supplierOrders', 'schedules', 'aiExtractions'])
            ->latest()
            ->get();

        $pipelineCounts = [
            'aanvraag_calculatie' => $projects->whereIn('status', ['aanvraag', 'calculatie', 'offerte_verstuurd'])->count(),
            'werkvoorbereiding' => $projects->whereIn('status', ['opdracht', 'werkvoorbereiding'])->count(),
            'besteld' => $projects->where('status', 'besteld')->count(),
            'planning_uitvoering' => $projects->whereIn('status', ['ingepland', 'in_uitvoering'])->count(),
            'gereed' => $projects->where('status', 'gereed')->count(),
        ];

        $openMeasurementsCount = $projects->flatMap->elements
            ->where('measurement_status', '!=', 'bestelmaat_gecontroleerd')
            ->count();

        $pendingAiCount = AiExtraction::where('status', 'te_beoordelen')->count();
        $failedSyncCount = RobawsSyncLog::where('status', 'fout')->count();
        $openOrdersCount = SupplierOrder::whereNotIn('status', ['compleet', 'gereed_voor_uitvoering'])->count();
        $todaySchedules = Schedule::with('project.customer')
            ->whereDate('planned_date', now()->toDateString())
            ->get();

        // Nulmeting & Verbeterdoelen KPI's (Sectie 10)
        $avgCalcMinutes = round((float) ($projects->whereNotNull('calculation_duration_minutes')->avg('calculation_duration_minutes') ?: 18), 1);
        $baselineMinutes = 48.0; // Oude Excel + handmatige overdracht nulmeting
        $timeSavedPct = round((($baselineMinutes - $avgCalcMinutes) / $baselineMinutes) * 100);

        $recentAudits = AuditLog::with('project')->latest()->limit(8)->get();

        $pendingInquiries = AiExtraction::where('type', 'aanvraag_uitlezen')->where('status', 'te_beoordelen')->latest()->get();
        $failedSyncLogs = RobawsSyncLog::with('project')->where('status', 'fout')->latest()->get();

        return view('dashboard', [
            'projects' => $projects,
            'pipelineCounts' => $pipelineCounts,
            'openMeasurementsCount' => $openMeasurementsCount,
            'pendingAiCount' => $pendingAiCount,
            'failedSyncCount' => $failedSyncCount,
            'openOrdersCount' => $openOrdersCount,
            'todaySchedules' => $todaySchedules,
            'avgCalcMinutes' => $avgCalcMinutes,
            'baselineMinutes' => $baselineMinutes,
            'timeSavedPct' => $timeSavedPct,
            'recentAudits' => $recentAudits,
            'pendingInquiries' => $pendingInquiries,
            'failedSyncLogs' => $failedSyncLogs,
        ]);
    }

    public function switchRole(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $user = User::findOrFail($validated['user_id']);
        RoleContext::switchTo($user);

        return back()->with('status', "Actieve rol gewisseld naar {$user->name} ({$user->roleLabel()}).");
    }
}
