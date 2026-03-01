<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\OnlineProduct;
use App\Models\Quote;
use App\Models\Repair;
use App\Models\User;
use App\Models\Scopes\TenantScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ReportController extends Controller
{
    /**
     * Reporte por negocio (team owner/super admin) o reporte personal (team worker).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $businessId = $user->parent_id ?: $user->id;

        // Team workers only get their personal operational report.
        $isTechnician = $user->isTeamWorker();
        $warrantyColumn = $this->resolveWarrantyColumn();

        // ==== 1. REPARACIONES ====
        $repairsQuery = Repair::where('business_id', $businessId);

        if ($isTechnician) {
            $repairsQuery->where(function ($query) use ($user): void {
                $query->where('technician_id', $user->id)
                    ->orWhereHas('assistingTechnicians', function ($assistantQuery) use ($user): void {
                        $assistantQuery->whereKey($user->id);
                    });
            });
        }

        $repairsStatsQuery = (clone $repairsQuery)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as count_pending")
            ->selectRaw("SUM(CASE WHEN status = 'diagnosing' THEN 1 ELSE 0 END) as count_diagnosing")
            ->selectRaw("SUM(CASE WHEN status = 'repairing' THEN 1 ELSE 0 END) as count_repairing")
            ->selectRaw("SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) as ready_count")
            ->selectRaw("SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered");

        if ($warrantyColumn !== null) {
            $wrappedWarrantyColumn = DB::getQueryGrammar()->wrap($warrantyColumn);
            $repairsStatsQuery->selectRaw("SUM(CASE WHEN {$wrappedWarrantyColumn} = 1 THEN 1 ELSE 0 END) as warranties");
        } else {
            $repairsStatsQuery->selectRaw('0 as warranties');
        }

        $repairsStats = $repairsStatsQuery->first();

        // ==== 2. FINANZAS (COTIZACIONES) ====
        $quotesQuery = Quote::where('business_id', $businessId);

        if ($isTechnician) {
            $quotesStats = collect([
                'total_approved' => 0,
                'approved_amount' => 0,
                'pending' => 0,
            ]);
        } else {
            $quotesStats = (clone $quotesQuery)->select(
                DB::raw("SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as total_approved"),
                DB::raw("SUM(CASE WHEN status = 'approved' THEN total_amount ELSE 0 END) as approved_amount"),
                DB::raw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending")
            )->first();
        }

        // ==== 3. INVENTARIO & ECOMMERCE ====
        if ($isTechnician) {
            $inventoryStats = null;
            $ecommerceStats = null;
        } else {
            $inventoryStats = InventoryItem::where('business_id', $businessId)
                ->where('is_active', true)
                ->select(
                    DB::raw('COUNT(*) as unique_items'),
                    DB::raw('SUM(stock) as total_stock'),
                    DB::raw('SUM(stock * price) as total_valorization')
                )->first();

            $ecommerceStats = OnlineProduct::where('business_id', $businessId)
                ->where('is_published', true)
                ->count();
        }

        // ==== 4. FINANZAS / CORTE DE CAJA ====
        if ($isTechnician) {
            $financeStats = null;
        } else {
            $today = now()->startOfDay();
            $paymentsToday = \App\Models\Payment::where('business_id', $businessId)
                ->where('created_at', '>=', $today)
                ->selectRaw('payment_method, SUM(amount) as total')
                ->groupBy('payment_method')
                ->get()
                ->pluck('total', 'payment_method');
                
            $financeStats = [
                'cash' => $paymentsToday->get('cash', 0),
                'card' => $paymentsToday->get('card', 0),
                'transfer' => $paymentsToday->get('transfer', 0),
                'total_day' => $paymentsToday->sum(),
            ];
        }

        $data = [
            'isTechnician' => $isTechnician,
            'repairs' => $repairsStats,
            'quotes' => $quotesStats,
            'inventory' => $inventoryStats,
            'ecommerce' => $ecommerceStats,
            'finances' => $financeStats,
        ];

        return view('reports.index', compact('data'));
    }

    /**
     * Reporte global de plataforma (solo super admin).
     */
    public function globalStats()
    {
        $user = Auth::user();

        if (!$user->isSuperAdmin() && !$user->hasRole('super_admin')) {
            abort(403, 'Zona restringida. Reservado para Global Admins de la plataforma.');
        }

        $warrantyColumn = $this->resolveWarrantyColumn();
        $platformWarranties = 0;

        if ($warrantyColumn !== null) {
            $platformWarranties = Repair::withoutGlobalScope(TenantScope::class)
                ->where($warrantyColumn, true)
                ->count();
        }

        $stats = [
            'total_tenants' => User::whereNull('parent_id')->count(),
            'total_users' => User::count(),
            'total_tickets_created' => Repair::withoutGlobalScope(TenantScope::class)->count(),
            'total_quotes_money' => Quote::where('status', 'approved')->sum('total_amount'),
            'total_inventory_items' => InventoryItem::withoutGlobalScope(TenantScope::class)->count(),
            'platform_warranties' => $platformWarranties,
        ];

        return view('reports.global', compact('stats'));
    }

    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $range = $request->get('range', '30_days');
        $scope = $request->get('scope', 'workshop'); // personal, workshop, global
        
        $query = Repair::query();
        
        // 1. Manejo de Alcance (Scope)
        if ($scope === 'global' && ($user->isSuperAdmin() || $user->hasRole('super_admin'))) {
            $query->withoutGlobalScope(TenantScope::class);
        } else {
            $businessId = $user->parent_id ?: $user->id;
            $query->where('business_id', $businessId);
            
            if ($scope === 'personal' || $user->isTeamWorker()) {
                $query->where(function ($q) use ($user): void {
                    $q->where('technician_id', $user->id)
                      ->orWhereHas('assistingTechnicians', function ($aq) use ($user): void {
                          $aq->whereKey($user->id);
                      });
                });
            }
        }

        // 2. Filtro de Tiempo
        $startDate = match ($range) {
            'today' => now()->startOfDay(),
            '15_days' => now()->subDays(15)->startOfDay(),
            '30_days' => now()->subDays(30)->startOfDay(),
            'quarter' => now()->subMonths(3)->startOfDay(),
            'year' => now()->subYear()->startOfDay(),
            default => now()->subDays(30)->startOfDay(),
        };
        
        $query->where('created_at', '>=', $startDate);
        
        $repairs = $query->with(['brand', 'deviceModel', 'technician'])->orderByDesc('created_at')->get();
        
        $stats = [
            'total' => $repairs->count(),
            'delivered' => $repairs->where('status', 'delivered')->count(),
            'ready' => $repairs->where('status', 'ready')->count(),
            'repairing' => $repairs->where('status', 'repairing')->count(),
            'diagnosing' => $repairs->where('status', 'diagnosing')->count(),
            'pending' => $repairs->where('status', 'pending')->count(),
            'total_estimated' => $repairs->sum('estimated_cost'),
            'range_label' => match($range) {
                'today' => 'Hoy',
                '15_days' => 'Últimos 15 días',
                '30_days' => 'Últimos 30 días',
                'quarter' => 'Último Trimestre',
                'year' => 'Último Año',
                default => 'Personalizado'
            },
            'scope_label' => match($scope) {
                'personal' => 'Personal (Técnico)',
                'workshop' => 'Todo el Taller',
                'global' => 'Global (Toda la plataforma)',
                default => 'Taller'
            }
        ];

        return view('reports.export_pdf', compact('repairs', 'stats', 'range', 'scope'));
    }

    private function resolveWarrantyColumn(): ?string
    {
        if (!Schema::hasTable('repairs')) {
            return null;
        }

        if (Schema::hasColumn('repairs', 'is_warranty_claim')) {
            return 'is_warranty_claim';
        }

        if (Schema::hasColumn('repairs', 'is_warranty')) {
            return 'is_warranty';
        }

        return null;
    }
}
