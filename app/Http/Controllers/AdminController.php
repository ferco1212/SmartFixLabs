<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\License;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.licenses');
    }

    public function licenses()
    {
        // Check if user is super admin
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }

        $licenses = License::with('creator', 'redeemer')->orderBy('created_at', 'desc')->get();
        return view('admin.licenses.index', compact('licenses'));
    }

    public function storeLicense(Request $request)
    {
        // Check if user is super admin
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'type' => 'required|in:demo,solo,team_biz',
            'duration_months' => 'required', // Input name remains same for now but mapped to logic
            'price' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
        ]);

        $durationDays = 0;
        
        if ($request->type === 'demo') {
            $durationDays = 7; // Fixed 7 days for demo
        } else {
             // Convert selected months to days (approx 30)
             $durationDays = $request->duration_months * 30;
        }

        $license = License::create([
            'key' => strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4)),
            'type' => $request->type,
            'duration_days' => $durationDays,
            'price' => $request->price,
            'discount' => $request->discount ?? 0,
            'status' => 'active',
            'generated_by' => Auth::id(),
        ]);

        return back()->with('success', 'Licencia generada: ' . $license->key);
    }

    public function toggleLicenseStatus($id)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }

        $license = License::findOrFail($id);
        
        // Cannot toggle expired or redeemed licenses if logic dictates, but user asked for suspend/block
        // Assuming we can suspend even if active/redeemed
        if ($license->status === 'suspended') {
            $license->status = $license->redeemed_at ? 'redeemed' : 'active';
            $msg = 'Licencia reactivada.';
        } else {
            $license->status = 'suspended';
            $msg = 'Licencia suspendida.';
        }
        
        $license->save();
        return back()->with('success', $msg);
    }

    public function renewLicense(Request $request, $id)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'months' => 'required|integer|min:1',
        ]);

        $license = License::findOrFail($id);
        
        // Add months converted to days
        $license->duration_days += ($request->months * 30);
        
        // If it was expired, set back to redeemed/active?
        // Logic: if expired, we might need to update status.
        if ($license->status === 'expired') {
             $license->status = $license->redeemed_at ? 'redeemed' : 'active';
        }
        
        $license->save();
        
        return back()->with('success', "Licencia renovada por {$request->months} meses adicionales.");
    }

    public function destroyLicense($id)
    {
        if (!auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }

        $license = License::findOrFail($id);
        $license->delete();
        
        return back()->with('success', 'Licencia eliminada.');
    }
}
