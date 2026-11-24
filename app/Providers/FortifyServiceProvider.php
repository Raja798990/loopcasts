<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // Our own Blade pages, in the same design as the rest of the site (no separate front-end build).
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::registerView(fn () => view('auth.register'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));

        Fortify::authenticateUsing(fn (Request $request) => $this->authenticate(
            Str::lower(trim((string) $request->input('email'))),
            (string) $request->input('password'),
        ));

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }

    /**
     * Normal bcrypt check first. Customers from the old site only have an unsalted MD5 hash:
     * if that matches, the password is saved as bcrypt right away and the MD5 hash is removed,
     * so it is only ever used once per customer.
     */
    private function authenticate(string $email, string $password): ?User
    {
        $user = User::where('email', $email)->first();

        if ($user === null || $password === '') {
            return null;
        }

        if ($user->password !== null && Hash::check($password, $user->password)) {
            return $user;
        }

        if ($user->legacy_md5 !== null && hash_equals($user->legacy_md5, md5($password))) {
            $user->forceFill(['password' => $password, 'legacy_md5' => null])->save();

            return $user;
        }

        return null;
    }
}
