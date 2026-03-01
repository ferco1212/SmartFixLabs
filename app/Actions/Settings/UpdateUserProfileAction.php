<?php

namespace App\Actions\Settings;

use App\Models\User;
use App\Support\MediaStorage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;

class UpdateUserProfileAction
{
    public function execute(User $user, array $validated, array $requestData, array $files): void
    {
        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        $canManagePublicStoreProfile = $user->canManagePublicStoreProfile();

        if ($canManagePublicStoreProfile) {
            $payload['is_public_profile'] = !empty($requestData['is_public_profile']);
            $payload['public_bio'] = $validated['public_bio'] ?? null;
        }

        if (!empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        if ($canManagePublicStoreProfile) {
            if (!empty($requestData['enable_public_store'])) {
                $inputSlug = $validated['store_slug'] ?? null;
                $baseSlug = $inputSlug ?: ($user->store_slug ?: Str::slug($validated['name']));
                if ($baseSlug === '') {
                    $baseSlug = 'tienda-' . $user->id;
                }

                $payload['store_slug'] = $this->buildUniqueStoreSlug($baseSlug, $user->id);
            } else {
                $payload['store_slug'] = null;
            }

            $fields = [
                'store_display_name', 'website_url', 'facebook_url', 'instagram_url', 
                'tiktok_url', 'youtube_url', 'contact_phone', 'whatsapp_phone', 
                'contact_email', 'business_address', 'business_hours'
            ];

            foreach ($fields as $field) {
                if (array_key_exists($field, $validated)) {
                    $payload[$field] = $validated[$field];
                }
            }
        }

        if (!empty($requestData['use_default_dashboard_accent'])) {
            $payload['dashboard_accent_color'] = null;
        } elseif (array_key_exists('dashboard_accent_color', $validated)) {
            $payload['dashboard_accent_color'] = $validated['dashboard_accent_color'];
        }

        // Removed $businessId calculation, we store images under the current user's ID for independent profiles
        $newlyUploadedPaths = [];
        $pathsToDeleteAfterCommit = [];

        $rollbackUploadedFiles = function () use (&$newlyUploadedPaths): void {
            foreach (array_unique($newlyUploadedPaths) as $path) {
                MediaStorage::deleteIfExists($path);
            }
        };

        if ($canManagePublicStoreProfile) {
            if (isset($files['profile_image'])) {
                $newProfilePath = MediaStorage::storeUploadedFile(
                    $files['profile_image'],
                    MediaStorage::businessDirectory($user->id, 'profile', 'avatar')
                );
                if (!$newProfilePath) {
                    throw new \Exception('No se pudo guardar la foto de perfil. Revisa configuracion de almacenamiento y vuelve a intentar.');
                }
                $newlyUploadedPaths[] = $newProfilePath;
                $payload['profile_image_path'] = $newProfilePath;

                if (!empty($user->profile_image_path) && $user->profile_image_path !== $newProfilePath) {
                    $pathsToDeleteAfterCommit[] = $user->profile_image_path;
                }
            }

            if (isset($files['cover_image'])) {
                $newCoverPath = MediaStorage::storeUploadedFile(
                    $files['cover_image'],
                    MediaStorage::businessDirectory($user->id, 'profile', 'cover')
                );
                if (!$newCoverPath) {
                    $rollbackUploadedFiles();
                    throw new \Exception('No se pudo guardar la portada. Revisa configuracion de almacenamiento y vuelve a intentar.');
                }
                $newlyUploadedPaths[] = $newCoverPath;
                $payload['cover_image_path'] = $newCoverPath;

                if (!empty($user->cover_image_path) && $user->cover_image_path !== $newCoverPath) {
                    $pathsToDeleteAfterCommit[] = $user->cover_image_path;
                }
            }
        }

        if (!empty($requestData['remove_dashboard_background'])) {
            $payload['dashboard_background_path'] = null;
            if (!empty($user->dashboard_background_path)) {
                $pathsToDeleteAfterCommit[] = $user->dashboard_background_path;
            }
        } elseif (isset($files['dashboard_background'])) {
            $newDashboardBackgroundPath = MediaStorage::storeUploadedFile(
                $files['dashboard_background'],
                MediaStorage::businessDirectory($user->id, 'profile', 'dashboard')
            );
            if (!$newDashboardBackgroundPath) {
                $rollbackUploadedFiles();
                throw new \Exception('No se pudo guardar el fondo del dashboard. Revisa configuracion de almacenamiento y vuelve a intentar.');
            }
            $newlyUploadedPaths[] = $newDashboardBackgroundPath;
            $payload['dashboard_background_path'] = $newDashboardBackgroundPath;

            if (!empty($user->dashboard_background_path) && $user->dashboard_background_path !== $newDashboardBackgroundPath) {
                $pathsToDeleteAfterCommit[] = $user->dashboard_background_path;
            }
        }

        try {
            DB::transaction(function () use ($user, $payload): void {
                $user->update($payload);
            });
        } catch (\Throwable $e) {
            $rollbackUploadedFiles();
            throw $e;
        }

        foreach (array_unique($pathsToDeleteAfterCommit) as $pathToDelete) {
            MediaStorage::deleteIfExists($pathToDelete);
        }

        Cache::forget('landing.public_profiles.v1');
        Cache::forget('landing.public_stores.v1');
        Cache::forget('landing.public_schema_capabilities.v1');
        Cache::forget('store.supports_public_store.v1');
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
}
