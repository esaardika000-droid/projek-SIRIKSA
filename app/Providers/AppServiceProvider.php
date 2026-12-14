<?php

namespace App\Providers;

use App\Models\BeritaKeamanan;
use App\Models\KomentarBeritaKeamanan;
use App\Models\Laporan;
use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use App\Observers\AuditLogObserver;
use Illuminate\Support\Facades\Gate;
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
        Laporan::observe(AuditLogObserver::class);
        PemantauanPetugasSatpolPp::observe(AuditLogObserver::class);
        PetugasSatpolPp::observe(AuditLogObserver::class);
        BeritaKeamanan::observe(AuditLogObserver::class);
        KomentarBeritaKeamanan::observe(AuditLogObserver::class);

        Gate::define('manage-users', fn (User $user): bool => $user->role === User::ROLE_ADMIN);
        Gate::define(
            'access-admin',
            fn (User $user): bool => in_array($user->role, User::STAFF_ROLES, true),
        );
        Gate::define(
            'access-petugas',
            fn (User $user): bool => $user->role === User::ROLE_PETUGAS
                && $user->petugasSatpolPp !== null
                && $user->petugasSatpolPp->status_tugas !== 'nonaktif',
        );
        Gate::define('access-public', fn (User $user): bool => $user->role === User::ROLE_WARGA);
    }
}
