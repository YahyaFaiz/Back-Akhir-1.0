<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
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
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);

        Fortify::authenticateUsing(function (Request $request): ?User {
            $usernameField = Fortify::username();
            $username = (string) $request->input($usernameField);

            if (config('fortify.lowercase_usernames')) {
                $username = Str::lower($username);
            }

            $user = User::where($usernameField, $username)->first();

            if ($user && Hash::check((string) $request->input('password'), $user->password)) {
                if (! $user->is_active) {
                    throw ValidationException::withMessages([
                        $usernameField => ['Akun Anda telah dinonaktifkan. Silakan hubungi administrator.'],
                    ]);
                }

                if ($intended = $this->resolveSafeRedirectUrl($request, $request->input('redirect'))) {
                    redirect()->setIntendedUrl($intended);
                }

                return $user;
            }

            return null;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(function (Request $request) {
            if ($intended = $this->resolveSafeRedirectUrl($request, $request->query('redirect'))) {
                redirect()->setIntendedUrl($intended);
            }

            return view('pages::auth.login');
        });
        Fortify::verifyEmailView(fn () => view('pages::auth.verify-email'));
        Fortify::twoFactorChallengeView(fn () => view('pages::auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('pages::auth.confirm-password'));
        Fortify::registerView(fn () => view('pages::auth.register'));
        Fortify::resetPasswordView(fn () => view('pages::auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('pages::auth.forgot-password'));
    }

    /**
     * Validate and resolve an internal redirect URL to prevent Open Redirect attacks.
     */
    private function resolveSafeRedirectUrl(Request $request, mixed $redirect): ?string
    {
        if (! is_string($redirect)) {
            return null;
        }

        $redirect = trim($redirect);
        if ($redirect === '' || str_contains($redirect, '\\') || preg_match('/[\x00-\x1f\x7f]/', $redirect)) {
            return null;
        }

        if (str_starts_with($redirect, '/')) {
            if (str_starts_with($redirect, '//')) {
                return null;
            }

            $parsed = parse_url($redirect);
            if ($parsed === false || isset($parsed['scheme']) || isset($parsed['host'])) {
                return null;
            }

            $path = $parsed['path'] ?? '/';
            $query = isset($parsed['query']) ? '?'.$parsed['query'] : '';
        } else {
            $parsed = parse_url($redirect);
            if ($parsed === false || ! isset($parsed['scheme'], $parsed['host'])) {
                return null;
            }

            $scheme = strtolower($parsed['scheme']);
            if (! in_array($scheme, ['http', 'https'], true)) {
                return null;
            }

            if (strtolower($parsed['host']) !== strtolower($request->getHost())) {
                return null;
            }

            if (isset($parsed['port']) && (int) $parsed['port'] !== (int) $request->getPort()) {
                return null;
            }

            $path = $parsed['path'] ?? '/';
            $query = isset($parsed['query']) ? '?'.$parsed['query'] : '';
        }

        $normalizedPath = '/'.ltrim($path, '/');
        if (str_starts_with($normalizedPath, '//')) {
            return null;
        }

        $disallowedPrefixes = [
            '/login',
            '/register',
            '/logout',
            '/forgot-password',
            '/reset-password',
            '/two-factor-challenge',
        ];

        foreach ($disallowedPrefixes as $prefix) {
            if ($normalizedPath === $prefix || str_starts_with($normalizedPath, $prefix.'/')) {
                return null;
            }
        }

        return url($normalizedPath.$query);
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}
