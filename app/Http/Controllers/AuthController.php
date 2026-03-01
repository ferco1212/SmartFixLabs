<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $remember = $request->boolean('remember');

        if (!Auth::attempt($credentials, $remember)) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario o contrasena incorrectos',
            ], 401);
        }

        $user = Auth::user();

        if ($user->status !== 'active') {
            Auth::logout();

            return response()->json([
                'success' => false,
                'message' => 'Cuenta suspendida o inactiva.',
            ], 403);
        }

        $currentSessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->count();

        if ($currentSessions >= $user->max_sessions) {
            $oldestSession = DB::table('sessions')
                ->where('user_id', $user->id)
                ->orderBy('last_activity', 'asc')
                ->first();

            if ($oldestSession) {
                DB::table('sessions')
                    ->where('id', $oldestSession->id)
                    ->delete();
            }
        }

        $request->session()->regenerate();

        return response()->json([
            'success' => true,
            'role' => $user->role,
            'name' => $user->name,
            'redirect' => route('dashboard'),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function showRegisterForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'license_key' => 'nullable|string|exists:licenses,key',
        ]);

        $result = DB::transaction(function () use ($request) {
            $role = User::ROLE_DEMO;
            $licenseType = 'demo';
            $licenseExpiresAt = now()->addDays(7);
            $license = null;

            if ($request->filled('license_key')) {
                $license = License::where('key', $request->license_key)
                    ->lockForUpdate()
                    ->first();

                if (!$license || $license->status !== 'active' || $license->redeemed_at) {
                    throw ValidationException::withMessages([
                        'license_key' => 'Licencia invalida, expirada o ya utilizada.',
                    ]);
                }

                if ($license->type === 'solo') {
                    $role = User::ROLE_INDIVIDUAL;
                    $licenseType = 'solo';
                } elseif ($license->type === 'team_biz') {
                    $role = User::ROLE_BUSINESS;
                    $licenseType = 'team_biz';
                }

                $licenseExpiresAt = now()->addDays((int) $license->duration_days);
            }

            $recoveryKey = User::generateRecoveryKey();

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $role,
                'license_type' => $licenseType,
                'status' => 'active',
                'recovery_key' => Hash::make($recoveryKey),
                'recovery_key_expires_at' => now()->addDays(30),
                'license_expires_at' => $licenseExpiresAt,
            ]);

            $this->syncSpatieRole($user, $role);

            if ($license) {
                $license->update([
                    'status' => 'redeemed',
                    'redeemed_by' => $user->id,
                    'redeemed_at' => now(),
                ]);
            }

            return [
                'user' => $user,
                'recovery_key' => $recoveryKey,
            ];
        });

        Auth::login($result['user']);

        return redirect()->route('dashboard')->with('recovery_key', $result['recovery_key']);
    }

    public function showForgotPasswordForm()
    {
        return view('auth.forgot-password');
    }

    public function recoverWithKey(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'recovery_key' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::where('email', $request->email)
            ->first();

        if (!$user || !$this->matchesRecoveryKey($user, $request->recovery_key)) {
            return back()->withErrors(['recovery_key' => 'La clave de recuperacion es incorrecta.']);
        }

        if ($user->recovery_key_expires_at && $user->recovery_key_expires_at->isPast()) {
            return back()->withErrors(['recovery_key' => 'La clave de recuperacion ha expirado.']);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return redirect()->route('login')->with('success', 'Contrasena restablecida correctamente. Inicia sesion.');
    }

    private function syncSpatieRole(User $user, string $role): void
    {
        $spatieRole = match ($role) {
            User::ROLE_SUPER_ADMIN => 'super_admin',
            User::ROLE_BUSINESS => 'team_owner',
            User::ROLE_TECH => 'team_worker',
            User::ROLE_INDIVIDUAL => 'individual',
            default => 'demo',
        };

        $user->syncRoles([$spatieRole]);
    }

    private function matchesRecoveryKey(User $user, string $plainKey): bool
    {
        $stored = (string) $user->recovery_key;
        if ($stored === '') {
            return false;
        }

        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2')) {
            return Hash::check($plainKey, $stored);
        }

        // Backward compatibility for legacy plaintext keys not yet migrated.
        return hash_equals($stored, $plainKey);
    }
}
