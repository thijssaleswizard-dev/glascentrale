<?php

namespace App\Providers;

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
        });
    }
}
