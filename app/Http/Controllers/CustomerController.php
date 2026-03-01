<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    private function getBusinessOwnerId(): int
    {
        $user = Auth::user();
        return $user->parent_id ?: $user->id;
    }

    public function index(Request $request)
    {
        $businessId = $this->getBusinessOwnerId();
        
        $query = Customer::where('business_id', $businessId);

        if ($request->filled('q')) {
            $search = '%' . $request->input('q') . '%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                  ->orWhere('phone', 'like', $search)
                  ->orWhere('email', 'like', $search);
            });
        }

        $customers = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function apiSearch(Request $request)
    {
        $businessId = $this->getBusinessOwnerId();
        $query = $request->input('q', '');

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $customers = Customer::where('business_id', $businessId)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', '%' . $query . '%')
                  ->orWhere('phone', 'like', '%' . $query . '%')
                  ->orWhere('email', 'like', '%' . $query . '%');
            })
            ->limit(10)
            ->get(['id', 'name', 'phone', 'email', 'address']);

        return response()->json($customers);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'notes' => 'nullable|string'
        ]);

        $validated['business_id'] = $this->getBusinessOwnerId();
        
        Customer::create($validated);

        return back()->with('success', 'Cliente creado correctamente.');
    }

    public function show(Customer $customer)
    {
        if ($customer->business_id !== $this->getBusinessOwnerId()) {
            abort(403);
        }

        $customer->load(['repairs' => function ($q) {
            $q->orderBy('created_at', 'desc');
        }]);

        return view('customers.show', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        if ($customer->business_id !== $this->getBusinessOwnerId()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'notes' => 'nullable|string'
        ]);

        $customer->update($validated);

        return back()->with('success', 'Cliente actualizado correctamente.');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->business_id !== $this->getBusinessOwnerId()) {
            abort(403);
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Cliente eliminado.');
    }
}
