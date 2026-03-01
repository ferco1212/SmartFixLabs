<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class UpdateUserProfileRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    protected function prepareForValidation()
    {
        $user = $this->user();
        $canManagePublicStoreProfile = $user->isTeamOwner();
        $hasStoreSlug = Schema::hasTable('users') && Schema::hasColumn('users', 'store_slug');

        if ($canManagePublicStoreProfile && $hasStoreSlug) {
            $inputSlug = trim((string) $this->input('store_slug', ''));
            if ($inputSlug !== '') {
                $this->merge(['store_slug' => Str::slug($inputSlug)]);
            }
        }
    }

    public function rules()
    {
        $user = $this->user();
        $canManagePublicStoreProfile = $user->canManagePublicStoreProfile();

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
        ];

        if ($canManagePublicStoreProfile) {
            $rules['is_public_profile'] = 'nullable|boolean';
            $rules['public_bio'] = 'nullable|string|max:500';

            if (Schema::hasColumn('users', 'store_slug')) {
                $rules['enable_public_store'] = ['nullable', 'boolean'];
                $rules['store_slug'] = [
                    'nullable',
                    'string',
                    'min:3',
                    'max:80',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::unique('users', 'store_slug')->ignore($user->id),
                ];
            }

            if (Schema::hasColumn('users', 'store_display_name')) {
                $rules['store_display_name'] = ['nullable', 'string', 'max:120'];
            }

            if (Schema::hasColumn('users', 'profile_image_path')) {
                $rules['profile_image'] = ['nullable', 'image', 'max:4096'];
            }

            if (Schema::hasColumn('users', 'cover_image_path')) {
                $rules['cover_image'] = ['nullable', 'image', 'max:6144'];
            }

            if (Schema::hasColumn('users', 'website_url')) {
                $rules['website_url'] = ['nullable', 'url', 'max:255'];
            }

            if (Schema::hasColumn('users', 'facebook_url')) {
                $rules['facebook_url'] = ['nullable', 'url', 'max:255'];
            }

            if (Schema::hasColumn('users', 'instagram_url')) {
                $rules['instagram_url'] = ['nullable', 'url', 'max:255'];
            }

            if (Schema::hasColumn('users', 'tiktok_url')) {
                $rules['tiktok_url'] = ['nullable', 'url', 'max:255'];
            }

            if (Schema::hasColumn('users', 'youtube_url')) {
                $rules['youtube_url'] = ['nullable', 'url', 'max:255'];
            }

            if (Schema::hasColumn('users', 'contact_phone')) {
                $rules['contact_phone'] = ['nullable', 'string', 'max:40'];
            }

            if (Schema::hasColumn('users', 'whatsapp_phone')) {
                $rules['whatsapp_phone'] = ['nullable', 'string', 'max:40'];
            }

            if (Schema::hasColumn('users', 'contact_email')) {
                $rules['contact_email'] = ['nullable', 'email', 'max:255'];
            }

            if (Schema::hasColumn('users', 'business_address')) {
                $rules['business_address'] = ['nullable', 'string', 'max:255'];
            }

            if (Schema::hasColumn('users', 'business_hours')) {
                $rules['business_hours'] = ['nullable', 'string', 'max:255'];
            }

            if (Schema::hasColumn('users', 'dashboard_accent_color')) {
                $rules['dashboard_accent_color'] = ['nullable', 'regex:/^#(?:[A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/'];
                $rules['use_default_dashboard_accent'] = ['nullable', 'boolean'];
            }

            if (Schema::hasColumn('users', 'dashboard_background_path')) {
                $rules['dashboard_background'] = ['nullable', 'image', 'max:6144'];
                $rules['remove_dashboard_background'] = ['nullable', 'boolean'];
            }
        }

        return $rules;
    }
}
