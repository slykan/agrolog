<?php

namespace App\Providers;

use App\Models\User;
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
        // u klijentovom gospodarstvu savjetnik nikad nije admin (aktivni korisnik je tada vlasnik gospodarstva)
        Gate::define('admin', fn (User $user) => ! request()->attributes->has('savjetnik') && $user->isAdmin());

        // dnevnik aktivnosti za admina (/admin/aktivnosti)
        \App\Support\Dnevnik::slusajModele();
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, fn ($e) => \App\Support\Dnevnik::zabiljezi('prijava', 'Prijava', $e->remember ? 'Prijava (zapamti me)' : 'Prijava', ['user_id' => $e->user->id, 'url' => null]));
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Registered::class, fn ($e) => \App\Support\Dnevnik::zabiljezi('registracija', 'Registracija', 'Novi korisnik: ' . $e->user->email, ['user_id' => $e->user->id, 'url' => null]));
    }
}
