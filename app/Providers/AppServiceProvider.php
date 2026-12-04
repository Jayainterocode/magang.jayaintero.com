<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        /*
         * Admins handle programs, applicants, users, and site settings.
         * Editors manage public content (pages, articles, FAQ, gallery).
         * Interns only write their own articles, which an admin or editor publishes.
         */
        Gate::define('manage-recruitment', fn (User $user): bool => $user->isAdmin());
        Gate::define('manage-content', fn (User $user): bool => $user->isContentManager());

        // Complements the per-email lockout in LoginRequest: caps guesses across many accounts from one device.
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip()));
        RateLimiter::for('applications', fn (Request $request): Limit => Limit::perHour(5)->by($request->ip()));
        RateLimiter::for('status-check', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));

        /*
         * Markdown written in the admin is rendered with raw HTML stripped,
         * so the output is safe to print with {@html} in Svelte.
         */
        Str::macro('safeMarkdown', fn (?string $markdown): string => Str::markdown((string) $markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]));
    }
}
