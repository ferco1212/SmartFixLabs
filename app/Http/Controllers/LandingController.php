<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class LandingController extends Controller
{
    /**
     * Include legacy values while older environments finish role normalization.
     */
    private const PUBLIC_LISTING_ROLES = [
        User::ROLE_BUSINESS,
        User::ROLE_INDIVIDUAL,
        User::ROLE_TECH,
        'admin',
        'technician',
    ];

    public function index()
    {
        $publicStores = collect();
        $schema = $this->publicSchemaCapabilities();
        $hasScheduledDeletionColumn = $schema['has_scheduled_deletion_column'];

        if (!$schema['can_show_public_profiles']) {
            return view('welcome', [
                'publicProfiles' => collect(),
                'publicStores' => $publicStores,
            ]);
        }

        $publicProfiles = Cache::remember('landing.public_profiles.v1', now()->addMinutes(2), function () use ($hasScheduledDeletionColumn) {
            $publicProfilesQuery = User::query()
                ->where('is_public_profile', true)
                ->where('status', 'active')
                ->whereIn('role', self::PUBLIC_LISTING_ROLES)
                ->orderByDesc('updated_at')
                ->orderByDesc('id');

            if ($hasScheduledDeletionColumn) {
                $publicProfilesQuery->whereNull('scheduled_for_deletion_at');
            }

            return $publicProfilesQuery
                ->limit(12)
                ->get();
        });

        if ($schema['can_show_public_stores']) {
            $publicStores = Cache::remember('landing.public_stores.v1', now()->addMinutes(2), function () use ($hasScheduledDeletionColumn) {
                $publicStoresQuery = User::query()
                    ->where('is_public_profile', true)
                    ->where('status', 'active')
                    ->whereNotNull('store_slug')
                    ->whereIn('role', self::PUBLIC_LISTING_ROLES)
                    ->withCount('publicProducts')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id');

                if ($hasScheduledDeletionColumn) {
                    $publicStoresQuery->whereNull('scheduled_for_deletion_at');
                }

                return $publicStoresQuery
                    ->limit(3)
                    ->get();
            });
        }

        return view('welcome', compact('publicProfiles', 'publicStores'));
    }

    public function sitemap(): Response
    {
        $now = now()->toDateString();

        $urls = [
            ['loc' => url('/'), 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => route('login'), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => route('register'), 'changefreq' => 'weekly', 'priority' => '0.7'],
            ['loc' => route('tracking.index'), 'changefreq' => 'daily', 'priority' => '0.8'],
        ];

        $schema = $this->publicSchemaCapabilities();

        if ($schema['can_show_public_profiles']) {
            $profilesQuery = User::query()
                ->where('is_public_profile', true)
                ->where('status', 'active')
                ->select(['id'])
                ->latest('id');

            if ($schema['has_scheduled_deletion_column']) {
                $profilesQuery->whereNull('scheduled_for_deletion_at');
            }

            $profiles = $profilesQuery
                ->limit(200)
                ->get();

            foreach ($profiles as $profile) {
                $urls[] = [
                    'loc' => route('profile.public', ['user' => $profile->id]),
                    'changefreq' => 'weekly',
                    'priority' => '0.6',
                ];
            }
        }

        $lines = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];

        foreach ($urls as $entry) {
            $loc = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $changefreq = htmlspecialchars($entry['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $priority = htmlspecialchars($entry['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

            $lines[] = '  <url>';
            $lines[] = "    <loc>{$loc}</loc>";
            $lines[] = "    <lastmod>{$now}</lastmod>";
            $lines[] = "    <changefreq>{$changefreq}</changefreq>";
            $lines[] = "    <priority>{$priority}</priority>";
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';
        $xml = implode("\n", $lines);

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function showPublicProfile(User $user)
    {
        abort_unless(
            $user->is_public_profile
                && $user->status === 'active'
                && $user->scheduled_for_deletion_at === null,
            404
        );

        return view('profile.public', compact('user'));
    }

    private function publicSchemaCapabilities(): array
    {
        // En producción (Azure SQL), las consultas dinámicas a information_schema 
        // a través de Schema::hasTable y Schema::hasColumn elevan masivamente el TTFB.
        // Asumimos que el esquema actual en producción tiene estas capacidades completas.
        return [
            'has_scheduled_deletion_column' => true,
            'can_show_public_profiles' => true,
            'can_show_public_stores' => true,
        ];
    }
}
