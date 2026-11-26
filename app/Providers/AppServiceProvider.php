<?php

namespace App\Providers;

use App\Models\AiExtraction;
use App\Models\Project;
use App\Models\ProjectElement;
use App\Models\RobawsSyncLog;
use App\Models\SupplierOrder;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Support\RoleContext;
use Carbon\Carbon;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('nl');

        View::composer('layouts.app', function (ViewContract $view): void {
            if (! Schema::hasTable('users')) {
                return;
            }

            $view->with('activeUser', RoleContext::currentUser());
            $view->with('allRoleUsers', User::orderBy('id')->get());

            $sidebarStats = [
                'projects_count' => Schema::hasTable('projects') ? Project::count() : 0,
                'open_measurements' => Schema::hasTable('project_elements')
                    ? ProjectElement::where('measurement_status', '!=', 'bestelmaat_gecontroleerd')->count()
                    : 0,
                'orders_count' => Schema::hasTable('supplier_orders') ? SupplierOrder::count() : 0,
                'planned_count' => Schema::hasTable('work_schedules') ? WorkSchedule::count() : 0,
                'pending_ai' => Schema::hasTable('ai_extractions')
                    ? AiExtraction::where('status', 'te_beoordelen')->count()
                    : 0,
                'failed_sync' => Schema::hasTable('robaws_sync_logs')
                    ? RobawsSyncLog::where('status', 'fout')->count()
                    : 0,
            ];

            $recentProjects = Schema::hasTable('projects')
                ? Project::with('customer')->orderByDesc('updated_at')->take(5)->get()
                : collect();

            $view->with('sidebarStats', $sidebarStats);
            $view->with('sidebarProjects', $recentProjects);
        });
    }
}
