<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuotesController extends Controller
{
    public function index()
    {
        $quotes = Quote::query()
            ->where('business_id', $this->getBusinessId())
            ->latest()
            ->take(20)
            ->get();

        return view('quotes.index', compact('quotes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'device' => ['required', 'string', 'max:255'],
            'fault_description' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.qty' => ['nullable', 'integer', 'min:1'],
            'action' => ['required', 'in:draft,pending'],
        ]);

        $items = collect($validated['items'])
            ->map(function (array $item): array {
                $qty = (int) ($item['qty'] ?? 1);
                $price = (float) $item['price'];

                return [
                    'description' => trim($item['description']),
                    'qty' => max(1, $qty),
                    'price' => round($price, 2),
                    'subtotal' => round(max(1, $qty) * $price, 2),
                ];
            })
            ->values();

        $total = (float) $items->sum('subtotal');

        $businessId = $this->getBusinessId();
        $maxAttempts = 5;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                Quote::create([
                    'quote_number' => $this->generateQuoteNumber($businessId),
                    'customer_name' => $validated['customer_name'],
                    'device' => $validated['device'],
                    'fault_description' => $validated['fault_description'] ?? null,
                    'total_amount' => round($total, 2),
                    'status' => $validated['action'],
                    'items' => $items->all(),
                    'created_by' => Auth::id(),
                    'business_id' => $businessId,
                ]);

                break;
            } catch (QueryException $e) {
                if ($attempt >= $maxAttempts || !$this->isDuplicateKeyException($e)) {
                    throw $e;
                }

                usleep(100000);
            }
        }

        $statusLabel = $validated['action'] === 'draft' ? 'borrador' : 'pendiente';

        return redirect()->route('quotes.index')->with('success', "Cotizacion creada como {$statusLabel}.");
    }

    public function updateStatus(Request $request, Quote $quote): RedirectResponse
    {
        $this->authorizeQuote($quote);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,approved,rejected,draft'],
        ]);

        $quote->update([
            'status' => $validated['status'],
        ]);

        return back()->with('success', 'Estado de la cotizacion actualizado.');
    }

    public function destroy(Quote $quote): RedirectResponse
    {
        $this->authorizeQuote($quote);

        $quote->delete();

        return back()->with('success', 'Cotizacion eliminada correctamente.');
    }

    public function pdf(Quote $quote)
    {
        $this->authorizeQuote($quote);
        $quote->load('business');

        return view('quotes.pdf', compact('quote'));
    }

    private function authorizeQuote(Quote $quote): void
    {
        if ((int) $quote->business_id !== $this->getBusinessId()) {
            abort(403, 'No autorizado para esta cotizacion.');
        }
    }

    private function getBusinessId(): int
    {
        $user = Auth::user();

        return (int) ($user->parent_id ?: $user->id);
    }

    private function generateQuoteNumber(int $businessId): string
    {
        $prefix = 'QT-' . $businessId . '-' . now()->format('Ymd');

        $last = Quote::query()
            ->where('quote_number', 'like', $prefix . '-%')
            ->latest('id')
            ->first();

        $next = $last ? ((int) substr($last->quote_number, -4)) + 1 : 1;

        return $prefix . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function isDuplicateKeyException(QueryException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'duplicate')
            || str_contains($message, 'unique')
            || str_contains($message, 'sqlstate[23000]');
    }
}
