<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PresenceController extends Controller
{
    public function ping(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'section' => ['nullable', 'string', 'max:120'],
        ]);

        $section = trim((string) ($validated['section'] ?? ''));
        if ($section === '') {
            $section = (string) ($user->current_section ?: 'dashboard');
        }

        $user->forceFill([
            'current_section' => $section,
            'last_seen_at' => now(),
        ])->save();

        return response()->json(['success' => true]);
    }
}
