<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\OnlineProduct;
use App\Models\Quote;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class EcommerceController extends Controller
{
    public function index()
    {
        if (!$this->supportsEcommerceModule()) {
            return view('ecommerce.index', [
                'products' => collect(),
                'inventoryItems' => collect(),
                'ordersToday' => 0,
                'salesToday' => 0,
            ])->with('error', 'El modulo de catalogo online no esta listo en base de datos. Ejecuta migraciones en el entorno actual.');
        }

        $businessId = $this->getBusinessId();

        try {
            $productsQuery = OnlineProduct::query()
                ->where('business_id', $businessId)
                ->with('inventoryItem:id,name');

            if (Schema::hasColumn('online_products', 'sort_order')) {
                $productsQuery->orderBy('sort_order');
            }

            $products = $productsQuery
                ->orderBy('name')
                ->get();

            $inventoryItems = InventoryItem::query()
                ->where('business_id', $businessId)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'stock']);

            $quotesSupported = Schema::hasTable('quotes')
                && Schema::hasColumn('quotes', 'business_id')
                && Schema::hasColumn('quotes', 'device')
                && Schema::hasColumn('quotes', 'total_amount')
                && Schema::hasColumn('quotes', 'created_at');

            if ($quotesSupported) {
                $ordersToday = Quote::query()
                    ->where('business_id', $businessId)
                    ->where('device', 'Ecommerce / Mostrador')
                    ->whereDate('created_at', now()->toDateString())
                    ->count();

                $salesToday = Quote::query()
                    ->where('business_id', $businessId)
                    ->where('device', 'Ecommerce / Mostrador')
                    ->whereDate('created_at', now()->toDateString())
                    ->sum('total_amount');
            } else {
                $ordersToday = 0;
                $salesToday = 0;
            }

            return view('ecommerce.index', compact('products', 'inventoryItems', 'ordersToday', 'salesToday'));
        } catch (\Throwable $e) {
            report($e);

            return view('ecommerce.index', [
                'products' => collect(),
                'inventoryItems' => collect(),
                'ordersToday' => 0,
                'salesToday' => 0,
            ])->with('error', 'No se pudo cargar ecommerce por un error de datos. Revisa migraciones y columnas del modulo.');
        }
    }

    public function store(Request $request): RedirectResponse
    {
        if (!$this->supportsEcommerceModule()) {
            return back()->with('error', 'Catalogo online no disponible: falta estructura en base de datos para este modulo.');
        }

        $businessId = $this->getBusinessId();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('online_products', 'sku')
                    ->where(fn ($query) => $query->where('business_id', $businessId)),
            ],
            'category' => ['required', 'string', 'max:100'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'stock' => ['required', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'inventory_item_id' => ['nullable', 'integer', 'exists:inventory_items,id'],
            'is_active' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $inventoryItemId = $this->resolveInventoryItemId($validated['inventory_item_id'] ?? null, $businessId);

        $imagePath = $this->resolveImagePathFromInventoryItem($inventoryItemId, $businessId);
        $uploadedImageFromRequest = false;
        if ($request->hasFile('image')) {
            $imagePath = MediaStorage::storeUploadedFile(
                $request->file('image'),
                MediaStorage::catalogProductsDirectory($businessId)
            );

            if (!$imagePath) {
                return back()
                    ->withInput()
                    ->with('error', 'No se pudo guardar la imagen del producto online. Verifica configuracion de almacenamiento.');
            }

            $uploadedImageFromRequest = true;
        }

        try {
            OnlineProduct::create([
                'inventory_item_id' => $inventoryItemId,
                'name' => $validated['name'],
                'sku' => $validated['sku'] ?: null,
                'category' => $validated['category'],
                'short_description' => $validated['short_description'] ?? null,
                'stock' => (int) $validated['stock'],
                'price' => (float) $validated['price'],
                'image_path' => $imagePath,
                'is_active' => $request->boolean('is_active', true),
                'is_published' => $request->boolean('is_published', true),
                'sort_order' => 0,
                'created_by' => Auth::id(),
                'business_id' => $businessId,
            ]);
        } catch (\Throwable $e) {
            if ($uploadedImageFromRequest && $imagePath) {
                MediaStorage::deleteIfExists($imagePath);
            }

            report($e);

            return back()
                ->withInput()
                ->with('error', 'No se pudo crear el producto online. No se aplicaron cambios.');
        }

        $this->flushPublicStoreCache();

        return back()->with('success', 'Producto online creado correctamente.');
    }

    public function update(Request $request, OnlineProduct $onlineProduct): RedirectResponse
    {
        if (!$this->supportsEcommerceModule()) {
            return back()->with('error', 'Catalogo online no disponible: falta estructura en base de datos para este modulo.');
        }

        $this->authorizeOnlineProduct($onlineProduct);
        $businessId = $this->getBusinessId();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('online_products', 'sku')
                    ->ignore($onlineProduct->id)
                    ->where(fn ($query) => $query->where('business_id', $businessId)),
            ],
            'category' => ['required', 'string', 'max:100'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'stock' => ['required', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'inventory_item_id' => ['nullable', 'integer', 'exists:inventory_items,id'],
            'is_active' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $inventoryItemId = $this->resolveInventoryItemId($validated['inventory_item_id'] ?? null, $businessId);

        $imagePath = $onlineProduct->image_path;
        $newUploadedImagePath = null;
        $oldImageToDeleteAfterCommit = null;
        if ($request->hasFile('image')) {
            $newImagePath = MediaStorage::storeUploadedFile(
                $request->file('image'),
                MediaStorage::catalogProductsDirectory($businessId)
            );

            if (!$newImagePath) {
                return back()
                    ->withInput()
                    ->with('error', 'No se pudo actualizar la imagen del producto online. Se mantuvo la imagen anterior.');
            }

            $newUploadedImagePath = $newImagePath;
            $imagePath = $newImagePath;

            if (!empty($onlineProduct->image_path) && $onlineProduct->image_path !== $newImagePath) {
                $oldImageToDeleteAfterCommit = $onlineProduct->image_path;
            }
        } elseif (empty($imagePath)) {
            $imagePath = $this->resolveImagePathFromInventoryItem($inventoryItemId, $businessId);
        }

        try {
            $onlineProduct->update([
                'inventory_item_id' => $inventoryItemId,
                'name' => $validated['name'],
                'sku' => $validated['sku'] ?: null,
                'category' => $validated['category'],
                'short_description' => $validated['short_description'] ?? null,
                'stock' => (int) $validated['stock'],
                'price' => (float) $validated['price'],
                'image_path' => $imagePath,
                'is_active' => $request->boolean('is_active'),
                'is_published' => $request->boolean('is_published'),
            ]);
        } catch (\Throwable $e) {
            if ($newUploadedImagePath) {
                MediaStorage::deleteIfExists($newUploadedImagePath);
            }

            report($e);

            return back()
                ->withInput()
                ->with('error', 'No se pudo actualizar el producto online. No se aplicaron cambios.');
        }

        if ($oldImageToDeleteAfterCommit) {
            MediaStorage::deleteIfExists($oldImageToDeleteAfterCommit);
        }

        $this->flushPublicStoreCache();

        return back()->with('success', 'Producto online actualizado correctamente.');
    }

    public function destroy(OnlineProduct $onlineProduct): RedirectResponse
    {
        if (!$this->supportsEcommerceModule()) {
            return back()->with('error', 'Catalogo online no disponible: falta estructura en base de datos para este modulo.');
        }

        $this->authorizeOnlineProduct($onlineProduct);

        MediaStorage::deleteIfExists($onlineProduct->image_path);
        $onlineProduct->delete();

        $this->flushPublicStoreCache();

        return back()->with('success', 'Producto online eliminado correctamente.');
    }

    public function sync(): RedirectResponse
    {
        if (!$this->supportsEcommerceModule()) {
            return back()->with('error', 'Catalogo online no disponible: falta estructura en base de datos para este modulo.');
        }

        $businessId = $this->getBusinessId();

        $keywords = ['accesor', 'cargador', 'charger', 'funda', 'case', 'cable', 'audifono', 'protector', 'adaptador', 'power bank'];

        $items = InventoryItem::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->where(function ($query) use ($keywords): void {
                foreach ($keywords as $keyword) {
                    $query->orWhere('category', 'like', '%' . $keyword . '%')
                        ->orWhere('name', 'like', '%' . $keyword . '%');
                }
            })
            ->get();

        if ($items->isEmpty()) {
            return back()->with('error', 'No se encontraron items de inventario tipo accesorios para sincronizar.');
        }

        foreach ($items as $item) {
            OnlineProduct::query()->updateOrCreate(
                [
                    'business_id' => $businessId,
                    'inventory_item_id' => $item->id,
                ],
                [
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'category' => $item->category,
                    'stock' => $item->stock,
                    'price' => $item->price,
                    'image_path' => $item->image_path,
                    'is_active' => (bool) $item->is_active,
                    'is_published' => true,
                    'sort_order' => 0,
                    'created_by' => Auth::id(),
                ]
            );
        }

        $this->flushPublicStoreCache();

        return back()->with('success', 'Catalogo online sincronizado desde inventario (categoria accesorios).');
    }

    public function checkout(Request $request): RedirectResponse
    {
        if (!$this->supportsEcommerceModule()) {
            return back()->with('error', 'Catalogo online no disponible: falta estructura en base de datos para este modulo.');
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:online_products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ]);

        $businessId = $this->getBusinessId();

        try {
            DB::transaction(function () use ($validated, $businessId): void {
                $items = [];
                $total = 0.0;

                foreach ($validated['items'] as $inputItem) {
                    $product = OnlineProduct::query()
                        ->where('id', $inputItem['product_id'])
                        ->where('business_id', $businessId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $qty = (int) $inputItem['qty'];

                    if ($product->stock < $qty) {
                        throw new \RuntimeException("Stock insuficiente para {$product->name} en catalogo online.");
                    }

                    if ($product->inventory_item_id) {
                        $inventoryItem = InventoryItem::query()
                            ->where('id', $product->inventory_item_id)
                            ->where('business_id', $businessId)
                            ->lockForUpdate()
                            ->first();

                        if (!$inventoryItem || $inventoryItem->stock < $qty) {
                            throw new \RuntimeException("Stock insuficiente en inventario para {$product->name}.");
                        }

                        $inventoryItem->decrement('stock', $qty);
                    }

                    $price = (float) $product->price;
                    $subtotal = round($qty * $price, 2);

                    $items[] = [
                        'description' => $product->name,
                        'qty' => $qty,
                        'price' => $price,
                        'subtotal' => $subtotal,
                    ];

                    $total += $subtotal;
                    $product->decrement('stock', $qty);
                }

                Quote::create([
                    'quote_number' => $this->generateSaleNumber($businessId),
                    'customer_name' => 'Venta Mostrador',
                    'device' => 'Ecommerce / Mostrador',
                    'fault_description' => 'Venta directa desde modulo ecommerce.',
                    'total_amount' => round($total, 2),
                    'status' => 'approved',
                    'items' => $items,
                    'created_by' => Auth::id(),
                    'business_id' => $businessId,
                ]);
            });

            return back()->with('success', 'Venta registrada y stock actualizado.');
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Error al procesar la venta. Revisa stock y vuelve a intentar.');
        }
    }

    private function resolveInventoryItemId(?int $inventoryItemId, int $businessId): ?int
    {
        if ($inventoryItemId === null) {
            return null;
        }

        $exists = InventoryItem::query()
            ->where('id', $inventoryItemId)
            ->where('business_id', $businessId)
            ->exists();

        if (!$exists) {
            abort(422, 'Item de inventario no valido para este negocio.');
        }

        return $inventoryItemId;
    }

    private function resolveImagePathFromInventoryItem(?int $inventoryItemId, int $businessId): ?string
    {
        if ($inventoryItemId === null) {
            return null;
        }

        $imagePath = InventoryItem::query()
            ->where('id', $inventoryItemId)
            ->where('business_id', $businessId)
            ->value('image_path');

        if (!is_string($imagePath) || trim($imagePath) === '') {
            return null;
        }

        return MediaStorage::normalizePath($imagePath) ?? $imagePath;
    }

    private function authorizeOnlineProduct(OnlineProduct $onlineProduct): void
    {
        if ((int) $onlineProduct->business_id !== $this->getBusinessId()) {
            abort(403, 'No autorizado para este producto online.');
        }
    }

    private function getBusinessId(): int
    {
        $user = Auth::user();

        return (int) ($user->parent_id ?: $user->id);
    }

    private function generateSaleNumber(int $businessId): string
    {
        $prefix = 'SALE-' . $businessId . '-' . now()->format('Ymd');

        $last = Quote::query()
            ->where('quote_number', 'like', $prefix . '-%')
            ->latest('id')
            ->first();

        $next = $last ? ((int) substr($last->quote_number, -4)) + 1 : 1;

        return $prefix . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    private function supportsEcommerceModule(): bool
    {
        return Schema::hasTable('online_products')
            && Schema::hasTable('inventory_items')
            && Schema::hasColumn('online_products', 'business_id')
            && Schema::hasColumn('online_products', 'name')
            && Schema::hasColumn('online_products', 'category')
            && Schema::hasColumn('online_products', 'stock')
            && Schema::hasColumn('online_products', 'price')
            && Schema::hasColumn('online_products', 'is_active')
            && Schema::hasColumn('online_products', 'is_published')
            && Schema::hasColumn('inventory_items', 'business_id')
            && Schema::hasColumn('inventory_items', 'name')
            && Schema::hasColumn('inventory_items', 'stock');
    }

    private function flushPublicStoreCache(): void
    {
        Cache::forget('landing.public_stores.v1');
    }

}
