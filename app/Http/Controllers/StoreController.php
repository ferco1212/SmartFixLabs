<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class StoreController extends Controller
{
    /**
     * Keep legacy role values for backward compatibility.
     */
    private const PUBLIC_LISTING_ROLES = [
        User::ROLE_BUSINESS,
        User::ROLE_INDIVIDUAL,
        User::ROLE_TECH,
        'admin',
        'technician',
    ];

    /**
     * Show public store catalog for one workshop.
     */
    public function show($slug)
    {
        abort_unless($this->supportsPublicStore(), 404);

        $query = User::where('store_slug', $slug)
            ->where('is_public_profile', true)
            ->where('status', 'active')
            ->whereIn('role', self::PUBLIC_LISTING_ROLES);

        if ($this->hasScheduledDeletionColumn()) {
            $query->whereNull('scheduled_for_deletion_at');
        }

        $store = $query->firstOrFail();

        $products = $store->publicProducts()->paginate(12);

        return view('store.show', compact('store', 'products'));
    }

    /**
     * Show marketplace index of workshops with public store.
     */
    public function index()
    {
        if (!$this->supportsPublicStore()) {
            $stores = new LengthAwarePaginator(
                items: [],
                total: 0,
                perPage: 12,
                currentPage: 1,
                options: ['path' => request()->url(), 'query' => request()->query()]
            );

            return view('store.index', compact('stores'));
        }

        $storesQuery = User::whereNotNull('store_slug')
            ->where('is_public_profile', true)
            ->where('status', 'active')
            ->whereIn('role', self::PUBLIC_LISTING_ROLES)
            ->withCount('publicProducts')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if ($this->hasScheduledDeletionColumn()) {
            $storesQuery->whereNull('scheduled_for_deletion_at');
        }

        $stores = $storesQuery->paginate(12);

        return view('store.index', compact('stores'));
    }

    private function supportsPublicStore(): bool
    {
        return Cache::remember('store.supports_public_store.v1', now()->addMinutes(5), function (): bool {
            return Schema::hasTable('users')
                && Schema::hasColumn('users', 'store_slug')
                && Schema::hasColumn('users', 'is_public_profile')
                && Schema::hasColumn('users', 'status')
                && Schema::hasColumn('users', 'role')
                && Schema::hasTable('online_products')
                && Schema::hasColumn('online_products', 'business_id')
                && Schema::hasColumn('online_products', 'is_published')
                && Schema::hasColumn('online_products', 'is_active');
        });
    }

    private function hasScheduledDeletionColumn(): bool
    {
        return Schema::hasTable('users') && Schema::hasColumn('users', 'scheduled_for_deletion_at');
    }
}

