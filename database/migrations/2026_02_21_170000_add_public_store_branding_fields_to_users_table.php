<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            if (!Schema::hasColumn('users', 'store_display_name')) {
                $table->string('store_display_name', 120)->nullable()->after('store_slug');
            }

            if (!Schema::hasColumn('users', 'profile_image_path')) {
                $table->string('profile_image_path', 500)->nullable()->after('store_display_name');
            }

            if (!Schema::hasColumn('users', 'cover_image_path')) {
                $table->string('cover_image_path', 500)->nullable()->after('profile_image_path');
            }

            if (!Schema::hasColumn('users', 'website_url')) {
                $table->string('website_url', 255)->nullable()->after('cover_image_path');
            }

            if (!Schema::hasColumn('users', 'facebook_url')) {
                $table->string('facebook_url', 255)->nullable()->after('website_url');
            }

            if (!Schema::hasColumn('users', 'instagram_url')) {
                $table->string('instagram_url', 255)->nullable()->after('facebook_url');
            }

            if (!Schema::hasColumn('users', 'tiktok_url')) {
                $table->string('tiktok_url', 255)->nullable()->after('instagram_url');
            }

            if (!Schema::hasColumn('users', 'youtube_url')) {
                $table->string('youtube_url', 255)->nullable()->after('tiktok_url');
            }

            if (!Schema::hasColumn('users', 'contact_phone')) {
                $table->string('contact_phone', 40)->nullable()->after('youtube_url');
            }

            if (!Schema::hasColumn('users', 'whatsapp_phone')) {
                $table->string('whatsapp_phone', 40)->nullable()->after('contact_phone');
            }

            if (!Schema::hasColumn('users', 'contact_email')) {
                $table->string('contact_email', 255)->nullable()->after('whatsapp_phone');
            }

            if (!Schema::hasColumn('users', 'business_address')) {
                $table->string('business_address', 255)->nullable()->after('contact_email');
            }

            if (!Schema::hasColumn('users', 'business_hours')) {
                $table->string('business_hours', 255)->nullable()->after('business_address');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $columns = [
                'store_display_name',
                'profile_image_path',
                'cover_image_path',
                'website_url',
                'facebook_url',
                'instagram_url',
                'tiktok_url',
                'youtube_url',
                'contact_phone',
                'whatsapp_phone',
                'contact_email',
                'business_address',
                'business_hours',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

