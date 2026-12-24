<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sign in with Google (OAuth 2.0 authorization code flow, no extra package).
 *
 * Account linking: a verified Google email matching an existing Soirra
 * account links Google to that account instead of creating a duplicate.
 * New Google users get an attendee account with a random password they
 * can later reset via forgot-password.
 *
 * Env: GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI
 * (see docs/GOOGLE-AUTH.md). Button hides itself until configured.
 */
class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        abort_unless($this->configured(), 404);

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless($this->configured(), 404);

        $expectedState=(string)$request->session()->pull('google_oauth_state'); $givenState=(string)$request->string('state');
        if ($request->string('error')->isNotEmpty() || $expectedState==='' || $givenState==='' || ! hash_equals($expectedState,$givenState)) {
            return to_route('login')->with('error', 'Google sign-in was cancelled or could not be verified. Please try again.');
        }

        try {
            $token = Http::asForm()->timeout(20)->post('https://oauth2.googleapis.com/token', [
                'code' => (string) $request->string('code'),
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ])->throw()->json();

            $profile = Http::withToken($token['access_token'] ?? '')
                ->timeout(20)
                ->get('https://openidconnect.googleapis.com/v1/userinfo')
                ->throw()->json();
        } catch (Throwable $exception) {
            Log::warning('Google sign-in failed.', ['error' => $exception->getMessage()]);

            return to_route('login')->with('error', 'Google sign-in failed. Please try again or use email and password.');
        }

        $email = Str::lower(trim((string) ($profile['email'] ?? '')));
        $googleId = (string) ($profile['sub'] ?? '');

        if ($email === '' || $googleId === '' || ($profile['email_verified'] ?? false) !== true) {
            return to_route('login')->with('error', 'Your Google email is not verified, so we cannot sign you in with it.');
        }

        $user = User::query()->where('google_id', $googleId)->first()
            ?? User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user) {
            if ($user->google_id && $user->google_id !== $googleId) { return to_route('login')->with('error','This email is already linked to a different Google account.'); }
            $wasUnverified=$user->email_verified_at===null;
            // Link Google to the existing account (same verified email).
            $user->forceFill([
                'google_id' => $googleId,
                'avatar' => $profile['picture'] ?? $user->avatar,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'password' => $wasUnverified ? Hash::make(Str::random(48)) : $user->password,
                'remember_token' => $wasUnverified ? Str::random(60) : $user->remember_token,
            ])->save();
        } else {
            $user = User::create([
                'name' => (string) ($profile['name'] ?? Str::before($email, '@')),
                'email' => $email,
                'password' => Hash::make(Str::random(48)),
            ]);
            $user->forceFill([
                'google_id' => $googleId,
                'avatar' => $profile['picture'] ?? null,
                'email_verified_at' => now(),
                'role' => User::ROLE_ATTENDEE,
            ])->save();
        }

        $user->promoteOwnerIfVerified();

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('status', 'Welcome to Soirra, '.Str::before($user->name, ' ').'.');
    }

    public static function configured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    private function redirectUri(): string
    {
        return (string) (config('services.google.redirect_uri')
            ?: route('auth.google.callback'));
    }
}
