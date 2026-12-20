<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Support\CurrentCabinet::class);
        $this->app->singleton(\App\Messaging\Gateway::class, fn () => config('services.whatsapp.driver') === 'cloud'
            ? new \App\Messaging\WhatsAppCloudGateway(config('services.whatsapp'))
            : new \App\Messaging\LogGateway);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Limites de débit de l'API publique des sites : compteurs séparés par usage et par adresse IP.
        \Illuminate\Support\Facades\RateLimiter::for('public-read', fn ($r) => \Illuminate\Cache\RateLimiting\Limit::perMinute(120)->by('pr:'.$r->ip()));
        \Illuminate\Support\Facades\RateLimiter::for('public-write', fn ($r) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinutes(10, 5)->by('pw:'.$r->ip().':'.$r->path()),
            \Illuminate\Cache\RateLimiting\Limit::perDay(60)->by('pwd:'.$r->ip()),
        ]);
        // Code de réservation : chaque envoi est payant, d'où des limites serrées par numéro et par visiteur.
        \Illuminate\Support\Facades\RateLimiter::for('phone-code', fn ($r) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(1)->by('otp:'.\App\Support\Phone::local((string) $r->input('phone'))),
            \Illuminate\Cache\RateLimiting\Limit::perDay(5)->by('otpd:'.\App\Support\Phone::local((string) $r->input('phone'))),
            \Illuminate\Cache\RateLimiting\Limit::perDay(40)->by('otpi:'.$r->ip()),
        ]);
        // Limites des routes d'authentification, chacune avec son propre compteur. Un cabinet partage souvent
        // une seule IP : la limite principale porte sur le compte visé, la limite par IP reste large.
        $limit = \Illuminate\Cache\RateLimiting\Limit::class;
        \Illuminate\Support\Facades\RateLimiter::for('login', fn ($r) => [
            $limit::perMinute(5)->by('login:'.mb_strtolower((string) $r->input('email')).'|'.$r->ip()),
            $limit::perMinute(40)->by('login-ip:'.$r->ip()),
        ]);
        \Illuminate\Support\Facades\RateLimiter::for('two-factor', fn ($r) => $limit::perMinute(5)->by('2fa:'.(($r->hasSession() ? $r->session()->get('login.id') : null) ?? $r->ip())));
        \Illuminate\Support\Facades\RateLimiter::for('password-email', fn ($r) => [
            $limit::perMinute(2)->by('pwd:'.mb_strtolower((string) $r->input('email'))),
            $limit::perMinute(20)->by('pwd-ip:'.$r->ip()),
        ]);
        \Illuminate\Support\Facades\RateLimiter::for('token', fn ($r) => [
            $limit::perMinute(10)->by('tok:'.$r->ip().':'.$r->path()),
            $limit::perMinute(60)->by('tok-ip:'.$r->ip()),
        ]);
        \Illuminate\Support\Facades\RateLimiter::for('admin', fn ($r) => $limit::perMinute(120)->by('admin:'.$r->user()?->id));
    }
}
