<?php

namespace App\Providers;

use App\Models\Project;
use App\Models\ProjectElement;
use App\Models\RobawsSyncLog;
use App\Models\Schedule;
use App\Models\SupplierOrder;
use App\Models\User;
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

            $view->with('navCounts', [
                'projects' => Schema::hasTable('projects') ? Project::where('status', '!=', 'gereed')->count() : 0,
                'orders' => Schema::hasTable('supplier_orders')
                    ? SupplierOrder::whereNotIn('status', ['compleet', 'gereed_voor_uitvoering'])->count()
                    : 0,
                'open_maten' => Schema::hasTable('project_elements')
                    ? ProjectElement::where('measurement_status', '!=', 'bestelmaat_gecontroleerd')->count()
                    : 0,
                'today_runs' => Schema::hasTable('schedules')
                    ? Schedule::whereDate('planned_date', now()->toDateString())->count()
                    : 0,
                'sync_errors' => Schema::hasTable('robaws_sync_logs')
                    ? RobawsSyncLog::where('status', 'fout')->count()
                    : 0,
            ]);

            $view->with('quickProjects', Schema::hasTable('projects')
                ? Project::with('customer')->latest('updated_at')->limit(6)->get()
                : collect());
        });
    }
}
