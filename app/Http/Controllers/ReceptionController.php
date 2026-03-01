<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\DeviceModel;
use App\Models\Repair;
use App\Support\MediaStorage;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReceptionController extends Controller
{
    public function index()
    {
        $businessId = $this->getBusinessId();
        $brands = Cache::remember('reception.brands.v1', now()->addMinutes(10), fn () => Brand::orderBy('name')->get());

        $statusCounts = Repair::query()
            ->where('business_id', $businessId)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');
        $tickets_waiting = (int) (($statusCounts['pending'] ?? 0) + ($statusCounts['diagnostic'] ?? 0) + ($statusCounts['diagnosing'] ?? 0));
        $tickets_repairing = (int) (($statusCounts['in_progress'] ?? 0) + ($statusCounts['repairing'] ?? 0) + ($statusCounts['testing'] ?? 0));
        $tickets_ready = (int) (($statusCounts['ready'] ?? 0) + ($statusCounts['delivered'] ?? 0));

        $income_today = Repair::where('business_id', $businessId)
            ->whereDate('created_at', \Carbon\Carbon::today())
            ->sum('advance_payment');

        $recent_tickets = Repair::where('business_id', $businessId)
            ->with(['brand', 'deviceModel'])
            ->orderBy('id', 'desc')
            ->take(10)
            ->get();

        return view('reception.index', compact('brands', 'tickets_waiting', 'tickets_repairing', 'tickets_ready', 'income_today', 'recent_tickets'));
    }

    public function getModels($brandId)
    {
        $models = DeviceModel::where('brand_id', $brandId)->orderBy('name')->get();
        return response()->json($models);
    }

    public function store(\App\Http\Requests\StoreRepairRequest $request, \App\Actions\Repairs\CreateRepairAction $action)
    {
        $validated = $request->validated();
        $user = Auth::user();
        $businessId = $this->getBusinessId();

        try {
            $repair = $action->execute($validated, $user, $businessId);

            $message = "Ticket {$repair->ticket_id} creado exitosamente. Codigo de seguimiento: {$repair->tracking_code}.";
            if (!empty($validated['photos']) && empty($repair->photos)) {
                $message .= ' Aviso: no se pudo subir ninguna foto al almacenamiento.';
            }

            return redirect()->route('reception.index')->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Error creating ticket: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'Ocurrió un error al crear el ticket. Intente nuevamente.');
        }
    }

    public function historyLookup(Request $request)
    {
        $imei = trim((string) $request->get('imei', ''));
        $phone = trim((string) $request->get('phone', ''));
        
        if (empty($imei) && empty($phone)) {
            return response()->json(['success' => false, 'message' => 'Criterios de búsqueda insuficientes.']);
        }

        $businessId = $this->getBusinessId();
        
        $query = Repair::where('business_id', $businessId)->with(['deviceModel']);
        
        $query->where(function($q) use ($imei, $phone) {
            if (!empty($imei)) {
                $q->orWhere('imei', $imei);
            }
            if (!empty($phone) && strtolower($phone) !== 'none') {
                $q->orWhere('customer_phone', $phone);
            }
        });

        $history = $query->orderBy('created_at', 'desc')->get();

        if ($history->isEmpty()) {
            return response()->json(['success' => false, 'has_history' => false]);
        }

        $formattedHistory = $history->map(function ($ticket) {
            return [
                'ticket_id' => $ticket->ticket_id,
                'date' => $ticket->created_at->format('d/M/Y'),
                'device' => $ticket->deviceModel->name ?? 'Desconocido',
                'fault' => $ticket->fault_description,
                'status' => $ticket->status,
                'customer_name' => $ticket->customer_name
            ];
        });

        return response()->json([
            'success' => true, 
            'has_history' => true,
            'history' => $formattedHistory
        ]);
    }

    public function lookupImei(Request $request)
    {
        $imei = trim((string) $request->get('imei', ''));

        if (!$imei) {
            return response()->json(['success' => false, 'message' => 'IMEI es requerido.'], 400);
        }

        try {
            $token = config('services.imei.key');
            $url = config('services.imei.url');

            if (!$token || !$url) {
                Log::error('IMEI service credentials are not configured.');
                return response()->json(['success' => false, 'message' => 'Servicio IMEI no configurado.'], 500);
            }

            $response = \Illuminate\Support\Facades\Http::timeout(12)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                ])->get($url, [
                    'imei' => $imei,
                ]);

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['valid']) && $data['valid'] == true && isset($data['model'])) {
                    return response()->json([
                        'success' => true,
                        'brand' => $data['model']['brand'] ?? '',
                        'model' => $data['model']['device'] . ' (' . ($data['model']['model_nb'] ?? '') . ')',
                        'clean_model' => $data['model']['device'] ?? '',
                    ]);
                }

                return response()->json(['success' => false, 'message' => 'IMEI no valido o sin datos.'], 404);
            }

            Log::warning('IMEI provider request failed.', [
                'status' => $response->status(),
                'body' => substr((string) $response->body(), 0, 300),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'El proveedor de IMEI rechazo la consulta. Revisa token/plan del servicio.',
            ], 502);
        } catch (\Exception $e) {
            Log::error('IMEI lookup failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'No se pudo consultar IMEI en este momento. Intenta nuevamente.',
            ], 500);
        }
    }

    private function getBusinessId(): int
    {
        $user = Auth::user();
        return (int) ($user->parent_id ?: $user->id);
    }


}
