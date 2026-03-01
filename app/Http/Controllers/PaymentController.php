<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Repair;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    /**
     * Store a newly created payment in storage.
     */
    public function store(Request $request, Repair $repair)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|in:cash,card,transfer',
            'payment_type' => 'required|string|in:advance,partial,final',
            'reference_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $businessId = $request->user()->business_id ?? $request->user()->id;

        // Ensure the repair belongs to the user's business
        if ($repair->business_id !== $businessId) {
            abort(403, 'No autorizado.');
        }

        DB::transaction(function () use ($request, $repair, $businessId) {
            Payment::create([
                'business_id' => $businessId,
                'repair_id' => $repair->id,
                'created_by' => $request->user()->id,
                'amount' => $request->amount,
                'payment_method' => $request->payment_method,
                'payment_type' => $request->payment_type,
                'reference_number' => $request->reference_number,
                'notes' => $request->notes,
            ]);

            // Optional: If this is a final payment and covers the whole cost,
            // we could auto-update the status to 'delivered' or similar, but
            // for now, let's keep it just as a financial record. 
            // In the future, this is where we'd add logic to check if they've paid in full.
        });

        return back()->with('success', 'Pago registrado exitosamente.');
    }

    /**
     * Remove the specified payment from storage.
     */
    public function destroy(Payment $payment)
    {
        $user = Auth::user();
        $businessId = $user->business_id ?? $user->id;

        // Ensure the payment belongs to the current business
        if ($payment->business_id !== $businessId) {
            abort(403, 'No autorizado.');
        }

        // Ideally, only admins or managers should delete payments. 
        // For now, we'll allow it but log it or just restrict to owner.
        if (!$user->hasRole('admin') && !$user->hasRole('manager') && $user->id !== $businessId) {
             abort(403, 'Solo administradores pueden eliminar pagos.');
        }

        $payment->delete();

        return back()->with('success', 'Pago eliminado (revertido) exitosamente.');
    }
}
