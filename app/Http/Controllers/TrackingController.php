<?php

namespace App\Http\Controllers;

use App\Models\Repair;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TrackingController extends Controller
{
    public function index()
    {
        return view('tracking.index');
    }

    public function search(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tracking_code' => ['required', 'string', 'max:20'],
        ]);

        $trackingCode = $this->normalizeTrackingCode((string) $validated['tracking_code']);

        return redirect()->route('tracking.show', ['trackingCode' => $trackingCode]);
    }

    public function show(string $trackingCode)
    {
        $normalized = $this->normalizeTrackingCode($trackingCode);
        $repair = $this->findRepairByTrackingCode($normalized);

        if (!$repair) {
            return redirect()
                ->route('tracking.index')
                ->withErrors(['tracking_code' => 'No encontramos un ticket con ese codigo.'])
                ->withInput(['tracking_code' => $normalized]);
        }

        if (!$this->requiresPhoneVerification((string) $repair->customer_phone)) {
            return view('tracking.show', [
                'repair' => $repair,
            ]);
        }

        return view('tracking.verify', [
            'trackingCode' => (string) $repair->tracking_code,
        ]);
    }

    public function verify(Request $request, string $trackingCode)
    {
        $normalized = $this->normalizeTrackingCode($trackingCode);
        $repair = $this->findRepairByTrackingCode($normalized);

        if (!$repair) {
            return redirect()
                ->route('tracking.index')
                ->withErrors(['tracking_code' => 'No encontramos un ticket con ese codigo.'])
                ->withInput(['tracking_code' => $normalized]);
        }

        if (!$this->requiresPhoneVerification((string) $repair->customer_phone)) {
            return view('tracking.show', [
                'repair' => $repair,
            ]);
        }

        $validated = $request->validate([
            'phone_last4' => ['required', 'digits:4'],
        ]);

        $last4 = $validated['phone_last4'];

        if (!$this->phoneLast4Matches((string) $repair->customer_phone, $last4)) {
            return back()
                ->withErrors(['phone_last4' => 'No pudimos validar los datos del ticket.'])
                ->withInput();
        }

        return view('tracking.show', [
            'repair' => $repair,
        ]);
    }

    private function phoneLast4Matches(string $customerPhone, string $last4): bool
    {
        $digits = preg_replace('/\D+/', '', $customerPhone) ?? '';

        if (!$this->requiresPhoneVerification($customerPhone)) {
            return false;
        }

        return substr($digits, -4) === $last4;
    }

    private function findRepairByTrackingCode(string $trackingCode): ?Repair
    {
        return Repair::query()
            ->with([
                'brand:id,name', 
                'deviceModel:id,name',
                'business:id,name,store_display_name,contact_phone,whatsapp_phone',
                'activityLogs' => function ($query) {
                    $query->orderBy('created_at', 'desc');
                }
            ])
            ->where(function ($query) use ($trackingCode) {
                $query->where('tracking_code', $trackingCode)
                      ->orWhere('ticket_id', $trackingCode);
            })
            ->first();
    }

    private function normalizeTrackingCode(string $trackingCode): string
    {
        $raw = Str::upper(trim($trackingCode));
        $compact = preg_replace('/[^A-Z0-9]/', '', $raw) ?? '';

        if (Str::startsWith($compact, 'SF') && strlen($compact) === 10) {
            return 'SF-' . substr($compact, 2, 4) . '-' . substr($compact, 6, 4);
        }

        if (strlen($compact) === 8) {
            return 'SF-' . substr($compact, 0, 4) . '-' . substr($compact, 4, 4);
        }

        if (Str::startsWith($compact, 'T') && strlen($compact) === 13) {
            return 'T-' . substr($compact, 1, 8) . '-' . substr($compact, 9, 4);
        }

        return $raw;
    }

    private function requiresPhoneVerification(string $customerPhone): bool
    {
        $digits = preg_replace('/\D+/', '', $customerPhone) ?? '';

        return strlen($digits) >= 4;
    }
}
