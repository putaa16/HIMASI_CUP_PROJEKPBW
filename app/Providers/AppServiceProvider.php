<?php

namespace App\Providers;

use App\Enums\FileVerificationStatus;
use App\Enums\UserRole;
use App\Models\PasswordResetRequest;
use App\Models\Registration;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.partials.admin-nav-links', function ($view): void {
            $user = Auth::user();
            $pendingVerifications = 0;
            $pendingResets = 0;

            if ($user) {
                if ($user->hasRole(UserRole::Admin->value, UserRole::SuperAdmin->value) && Schema::hasTable('registrations')) {
                    $pendingVerifications = Registration::where('file_status', FileVerificationStatus::Menunggu->value)->count();
                }

                if ($user->hasRole(UserRole::SuperAdmin->value) && Schema::hasTable('password_reset_requests')) {
                    $pendingResets = PasswordResetRequest::pending()->count();
                }
            }

            $view->with([
                'navPendingVerifications' => $pendingVerifications,
                'navPendingResets' => $pendingResets,
            ]);
        });
    }
}
