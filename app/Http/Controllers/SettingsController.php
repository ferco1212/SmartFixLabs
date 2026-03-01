<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $hasStoreSlug = Schema::hasTable('users') && Schema::hasColumn('users', 'store_slug');
        $hasPublicStoreBranding = Schema::hasTable('users')
            && Schema::hasColumn('users', 'store_display_name')
            && Schema::hasColumn('users', 'profile_image_path')
            && Schema::hasColumn('users', 'cover_image_path');
        $hasPublicStoreContact = Schema::hasTable('users')
            && Schema::hasColumn('users', 'website_url')
            && Schema::hasColumn('users', 'facebook_url')
            && Schema::hasColumn('users', 'instagram_url')
            && Schema::hasColumn('users', 'tiktok_url')
            && Schema::hasColumn('users', 'youtube_url')
            && Schema::hasColumn('users', 'contact_phone')
            && Schema::hasColumn('users', 'whatsapp_phone')
            && Schema::hasColumn('users', 'contact_email')
            && Schema::hasColumn('users', 'business_address')
            && Schema::hasColumn('users', 'business_hours');
        $hasDashboardTheme = Schema::hasTable('users')
            && Schema::hasColumn('users', 'dashboard_accent_color')
            && Schema::hasColumn('users', 'dashboard_background_path');
        $canManagePublicStoreProfile = $this->canManagePublicStoreProfile($user);

        return view('settings.index', compact('user', 'hasStoreSlug', 'hasPublicStoreBranding', 'hasPublicStoreContact', 'hasDashboardTheme', 'canManagePublicStoreProfile'));
    }

    public function license()
    {
        return view('settings.license');
    }

    public function users(Request $request, \App\Services\TeamMetricsService $metricsService)
    {
        $this->authorizeUserManagement();

        $authUser = Auth::user();
        $isSuperAdminView = $authUser->isSuperAdmin();
        $isGlobalView = $isSuperAdminView && $request->query('global') === '1';
        $businessOwnerId = $this->getBusinessOwnerId();

        $usersQuery = \App\Models\User::query()
            ->withCount(['sessions' => function ($query) {
                $query->where('last_activity', '>=', now()->subMinutes(config('session.lifetime'))->timestamp);
            }])
            ->orderBy('name');

        if ($isGlobalView) {
            // SuperAdmin Global View: load EVERYONE (all Workshops, Solo, Workers) 
            $usersQuery->with('parent:id,name');
        } else {
            // Team View (SuperAdmin or Taller): load only THEIR workers
            $usersQuery->where('parent_id', $businessOwnerId);
        }

        $users = $usersQuery->get();
        $workerIds = $users->pluck('id')->map(fn ($id) => (int) $id)->all();

        // Team metrics will be calculated based on the returned subset of users.
        $metrics = $metricsService->getTeamMetrics($workerIds, $isGlobalView, $businessOwnerId);
        $users = $metricsService->attachMetricsToUsers($users, $metrics);
        $teamMetrics = $metricsService->buildTeamMetricsSummary($users);

        return view('settings.users', compact('users', 'teamMetrics', 'isSuperAdminView', 'isGlobalView'));
    }

    public function storeUser(Request $request)
    {
        $this->authorizeUserManagement();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6',
        ]);

        $count = \App\Models\User::where('parent_id', $this->getBusinessOwnerId())->count();
        if ($count >= 10) {
            return back()->with('error', 'Limite de usuarios alcanzado.');
        }

        $createdUser = \App\Models\User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => \Illuminate\Support\Facades\Hash::make($request->password),
            'role' => 'tech',
            'license_type' => 'team_member',
            'parent_id' => $this->getBusinessOwnerId(),
            'status' => 'active',
            'max_sessions' => 3,
        ]);

        $createdUser->syncRoles(['team_worker']);

        return back()->with('success', 'Empleado creado correctamente.');
    }

    public function destroyUser($id)
    {
        $this->authorizeUserManagement();

        $user = \App\Models\User::where('id', $id)
            ->where('parent_id', $this->getBusinessOwnerId())
            ->firstOrFail();

        if ($this->userHasRelatedRecords($user->id)) {
            $user->update([
                'scheduled_for_deletion_at' => now()->addDays(7),
                // Keep login available during grace period; middleware enforces read-only.
                'status' => 'active',
            ]);

            DB::table('sessions')->where('user_id', $user->id)->delete();

            return back()->with(
                'success',
                'Empleado programado para eliminacion en 7 dias calendario. Durante ese periodo tendra acceso de solo lectura.'
            );
        }

        $user->delete();

        return back()->with('success', 'Empleado eliminado.');
    }

    public function toggleUserStatus($id)
    {
        $this->authorizeUserManagement();

        $user = \App\Models\User::where('id', $id)
            ->where('parent_id', $this->getBusinessOwnerId())
            ->firstOrFail();

        $user->status = $user->status === 'active' ? 'suspended' : 'active';
        $user->save();

        if ($user->status === 'suspended') {
            \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $message = $user->status === 'active' ? 'Acceso reactivado.' : 'Acceso suspendido temporalmente.';

        return back()->with('success', $message);
    }

    public function resetUserPassword(Request $request, $id)
    {
        $this->authorizeUserManagement();

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $authUser = Auth::user();

        if ($authUser->isSuperAdmin()) {
            $user = \App\Models\User::where('id', $id)
                ->whereNotNull('parent_id')
                ->firstOrFail();
        } else {
            $user = \App\Models\User::where('id', $id)
                ->where('parent_id', $this->getBusinessOwnerId())
                ->firstOrFail();
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        DB::table('sessions')->where('user_id', $user->id)->delete();

        return back()->with('success', 'Contrasena restablecida y sesiones cerradas para ese trabajador.');
    }

    public function claimLicense(Request $request)
    {
        $request->validate([
            'license_key' => 'required|string|exists:licenses,key',
        ]);

        $user = Auth::user();

        if (DB::getDriverName() === 'mysql') {
            try {
                DB::select('CALL sp_claim_license(?, ?)', [$request->license_key, $user->id]);

                $license = License::where('key', $request->license_key)->firstOrFail();
                $this->applyRoleByLicenseType($user, $license->type);
            } catch (QueryException $e) {
                if (str_contains(strtolower($e->getMessage()), 'licencia invalida')) {
                    throw ValidationException::withMessages([
                        'license_key' => 'Esta licencia ya ha sido utilizada o no es valida.',
                    ]);
                }

                if ($this->shouldFallbackToAppTransaction($e)) {
                    $this->claimLicenseWithAppTransaction($request->license_key, $user);
                } else {
                    throw $e;
                }
            } catch (ValidationException $e) {
                throw $e;
            } catch (\Throwable $e) {
                if ($this->shouldFallbackToAppTransaction($e)) {
                    $this->claimLicenseWithAppTransaction($request->license_key, $user);
                } else {
                    throw $e;
                }
            } 
        } else {
            $this->claimLicenseWithAppTransaction($request->license_key, $user);
        }

        return back()->with('success', 'Licencia canjeada con exito. Tu plan ha sido actualizado.');
    }

    private function authorizeUserManagement(): void
    {
        $user = Auth::user();

        // Must be Super Admin or Workshop (Talle/Business) to manage users
        if (!$user->isSuperAdmin() && !$user->isTalle()) {
            abort(403, 'Acesso restringido. Las cuentas individuales no pueden administrar subcuentas.');
        }
    }

    public function updateProfile(\App\Http\Requests\UpdateUserProfileRequest $request, \App\Actions\Settings\UpdateUserProfileAction $action)
    {
        $user = Auth::user();
        $validated = $request->validated();

        try {
            $action->execute($user, $validated, $request->all(), $request->allFiles());
            return back()->with('success', 'Perfil actualizado correctamente.');
        } catch (\Exception $e) {
            report($e);
            return back()->withInput()->withErrors(['profile_update' => $e->getMessage()]);
        }
    }

    private function getBusinessOwnerId(): int
    {
        $user = Auth::user();
        return $user->parent_id ?: $user->id;
    }

    private function applyRoleByLicenseType(User $user, string $licenseType, $expiresAt = null): void
    {
        $role = User::ROLE_DEMO;
        $maxSessions = 1;

        if ($licenseType === 'solo') {
            $role = User::ROLE_INDIVIDUAL;
            $maxSessions = 2;
        } elseif ($licenseType === 'team_biz') {
            $role = User::ROLE_BUSINESS;
            $maxSessions = 5;
        } elseif ($licenseType === 'super_admin') {
            $role = User::ROLE_SUPER_ADMIN;
            $maxSessions = 10;
        }

        $payload = [
            'role' => $role,
            'license_type' => $licenseType,
            'max_sessions' => $maxSessions,
        ];

        if ($expiresAt !== null) {
            $payload['license_expires_at'] = $expiresAt;
        }

        $user->update($payload);
        $this->syncSpatieRole($user, $role);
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

    private function claimLicenseWithAppTransaction(string $licenseKey, User $user): void
    {
        DB::transaction(function () use ($licenseKey, $user) {
            $license = License::where('key', $licenseKey)
                ->lockForUpdate()
                ->first();

            if (!$license || $license->status !== 'active' || $license->redeemed_at) {
                throw ValidationException::withMessages([
                    'license_key' => 'Esta licencia ya ha sido utilizada o no es valida.',
                ]);
            }

            $redeemedAt = now();

            $this->applyRoleByLicenseType($user, $license->type, $redeemedAt->copy()->addDays((int) $license->duration_days));

            $license->update([
                'status' => 'redeemed',
                'redeemed_by' => $user->id,
                'redeemed_at' => $redeemedAt,
            ]);
        });
    }

    private function shouldFallbackToAppTransaction(\Throwable $e): bool
    {
        $message = strtolower($e->getMessage());

        $patterns = [
            'procedure',
            'does not exist',
            'execute command denied',
            'permission denied',
            'access denied',
            'not allowed',
            'sqlstate[42000]',
            'sqlstate[hy000]',
        ];

        foreach ($patterns as $pattern) {
            if (str_contains($message, $pattern)) {
                return true;
            }
        }

        return false;
    }

    private function userHasRelatedRecords(int $userId): bool
    {
        $checks = [
            ['table' => 'repairs', 'column' => 'created_by'],
            ['table' => 'repairs', 'column' => 'technician_id'],
            ['table' => 'quotes', 'column' => 'created_by'],
            ['table' => 'inventory_items', 'column' => 'created_by'],
            ['table' => 'online_products', 'column' => 'created_by'],
            ['table' => 'products', 'column' => 'created_by'],
        ];

        foreach ($checks as $check) {
            if (!Schema::hasTable($check['table']) || !Schema::hasColumn($check['table'], $check['column'])) {
                continue;
            }

            if (DB::table($check['table'])->where($check['column'], $userId)->exists()) {
                return true;
            }
        }

        return false;
    }

    private function buildUniqueStoreSlug(string $baseSlug, int $ignoreUserId): string
    {
        $cleanSlug = Str::of($baseSlug)->lower()->slug('-')->value();
        if ($cleanSlug === '') {
            $cleanSlug = 'tienda-' . $ignoreUserId;
        }

        $candidate = $cleanSlug;
        $suffix = 1;

        while (
            User::query()
                ->where('id', '!=', $ignoreUserId)
                ->where('store_slug', $candidate)
                ->exists()
        ) {
            $candidate = $cleanSlug . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function canManagePublicStoreProfile(User $user): bool
    {
        return $user->canManagePublicStoreProfile();
    }
}
