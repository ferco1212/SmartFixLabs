<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Support\MediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryController extends Controller
{
    public function index()
    {
        if (!$this->supportsInventoryModule()) {
            return view('inventory.index', ['items' => collect()])
                ->with('error', 'El modulo de inventario no esta listo en base de datos. Ejecuta migraciones en el entorno actual.');
        }

        try {
            $itemsQuery = InventoryItem::query()
                ->where('business_id', $this->getBusinessId());

            if (Schema::hasColumn('inventory_items', 'created_at')) {
                $itemsQuery->orderByDesc('created_at');
            } else {
                $itemsQuery->orderByDesc('id');
            }

            $items = $itemsQuery->get();
        } catch (\Throwable $e) {
            report($e);

            return view('inventory.index', ['items' => collect()])
                ->with('error', 'No se pudo cargar inventario por un error de datos. Revisa migraciones y columnas del modulo.');
        }

        return view('inventory.index', compact('items'));
    }

    public function store(Request $request): RedirectResponse
    {
        if (!$this->supportsInventoryModule()) {
            return back()->with('error', 'Inventario no disponible: falta estructura en base de datos para este modulo.');
        }

        $businessId = $this->getBusinessId();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('inventory_items', 'sku')
                    ->where(fn ($query) => $query->where('business_id', $businessId)),
            ],
            'category' => ['required', 'string', 'max:100'],
            'stock' => ['required', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = MediaStorage::storeUploadedFile(
                $request->file('image'),
                MediaStorage::inventoryItemsDirectory($businessId)
            );

            if (!$imagePath) {
                return back()
                    ->withInput()
                    ->with('error', 'No se pudo guardar la imagen del item. Verifica configuracion de almacenamiento.');
            }
        }

        try {
            InventoryItem::create([
                'name' => $validated['name'],
                'sku' => $validated['sku'] ?: $this->generateSku($businessId),
                'category' => $validated['category'],
                'stock' => (int) $validated['stock'],
                'price' => (float) $validated['price'],
                'image_path' => $imagePath,
                'is_active' => true,
                'created_by' => Auth::id(),
                'business_id' => $businessId,
            ]);
        } catch (\Throwable $e) {
            if ($imagePath) {
                MediaStorage::deleteIfExists($imagePath);
            }

            report($e);

            return back()
                ->withInput()
                ->with('error', 'No se pudo crear el item. No se aplicaron cambios.');
        }

        return back()->with('success', 'Item de inventario creado correctamente.');
    }

    public function update(Request $request, InventoryItem $item): RedirectResponse
    {
        if (!$this->supportsInventoryModule()) {
            return back()->with('error', 'Inventario no disponible: falta estructura en base de datos para este modulo.');
        }

        \Illuminate\Support\Facades\Gate::authorize('update', $item);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'required',
                'string',
                'max:80',
                Rule::unique('inventory_items', 'sku')
                    ->ignore($item->id)
                    ->where(fn ($query) => $query->where('business_id', $this->getBusinessId())),
            ],
            'category' => ['required', 'string', 'max:100'],
            'stock' => ['required', 'integer', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $imagePath = $item->image_path;
        $newUploadedImagePath = null;
        $oldImageToDeleteAfterCommit = null;
        if ($request->hasFile('image')) {
            $newImagePath = MediaStorage::storeUploadedFile(
                $request->file('image'),
                MediaStorage::inventoryItemsDirectory((int) $item->business_id)
            );

            if (!$newImagePath) {
                return back()
                    ->withInput()
                    ->with('error', 'No se pudo actualizar la imagen del item. Se mantuvo la imagen anterior.');
            }

            $newUploadedImagePath = $newImagePath;
            $imagePath = $newImagePath;

            if (!empty($item->image_path) && $item->image_path !== $newImagePath) {
                $oldImageToDeleteAfterCommit = $item->image_path;
            }
        }

        try {
            $item->update([
                'name' => $validated['name'],
                'sku' => $validated['sku'],
                'category' => $validated['category'],
                'stock' => (int) $validated['stock'],
                'price' => (float) $validated['price'],
                'image_path' => $imagePath,
                'is_active' => $request->boolean('is_active'),
            ]);
        } catch (\Throwable $e) {
            if ($newUploadedImagePath) {
                MediaStorage::deleteIfExists($newUploadedImagePath);
            }

            report($e);

            return back()
                ->withInput()
                ->with('error', 'No se pudo actualizar el item. No se aplicaron cambios.');
        }

        if ($oldImageToDeleteAfterCommit) {
            MediaStorage::deleteIfExists($oldImageToDeleteAfterCommit);
        }

        return back()->with('success', 'Item de inventario actualizado correctamente.');
    }

    public function destroy(InventoryItem $item): RedirectResponse
    {
        if (!$this->supportsInventoryModule()) {
            return back()->with('error', 'Inventario no disponible: falta estructura en base de datos para este modulo.');
        }

        \Illuminate\Support\Facades\Gate::authorize('delete', $item);

        MediaStorage::deleteIfExists($item->image_path);
        $item->delete();

        return back()->with('success', 'Item de inventario eliminado correctamente.');
    }

    public function export(): StreamedResponse
    {
        if (!$this->supportsInventoryModule()) {
            $filename = 'inventario-no-disponible-' . now()->format('Ymd-His') . '.csv';

            return response()->streamDownload(function (): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Mensaje']);
                fputcsv($handle, ['Modulo de inventario no disponible. Ejecuta migraciones en este entorno.']);
                fclose($handle);
            }, $filename, [
                'Content-Type' => 'text/csv',
            ]);
        }

        $items = InventoryItem::query()
            ->where('business_id', $this->getBusinessId())
            ->orderBy('name')
            ->get();

        $filename = 'inventario-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($items): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Nombre', 'SKU', 'Categoria', 'Stock', 'Precio', 'Estado']);

            foreach ($items as $item) {
                fputcsv($handle, [
                    $item->name,
                    $item->sku,
                    $item->category,
                    $item->stock,
                    number_format((float) $item->price, 2, '.', ''),
                    $item->is_active ? 'Activo' : 'Inactivo',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    private function generateSku(int $businessId): string
    {
        do {
            $sku = 'INV-' . strtoupper(substr(md5((string) microtime(true)), 0, 8));
        } while (
            InventoryItem::query()
                ->where('business_id', $businessId)
                ->where('sku', $sku)
                ->exists()
        );

        return $sku;
    }



    private function getBusinessId(): int
    {
        $user = Auth::user();

        return (int) ($user->parent_id ?: $user->id);
    }

    private function supportsInventoryModule(): bool
    {
        return Schema::hasTable('inventory_items')
            && Schema::hasColumn('inventory_items', 'business_id')
            && Schema::hasColumn('inventory_items', 'name')
            && Schema::hasColumn('inventory_items', 'sku')
            && Schema::hasColumn('inventory_items', 'category')
            && Schema::hasColumn('inventory_items', 'stock')
            && Schema::hasColumn('inventory_items', 'price')
            && Schema::hasColumn('inventory_items', 'is_active');
    }

    public function apiSearch(Request $request)
    {
        if (!$this->supportsInventoryModule()) {
            return response()->json([]);
        }

        $query = $request->get('q', '');
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $businessId = $this->getBusinessId();

        try {
            $items = InventoryItem::where('business_id', $businessId)
                ->where('is_active', true)
                ->where(function ($q) use ($query) {
                    $q->where('name', 'LIKE', "%{$query}%")
                      ->orWhere('category', 'LIKE', "%{$query}%")
                      ->orWhere('sku', 'LIKE', "%{$query}%");
                })
                ->limit(10)
                ->get(['id', 'name', 'price', 'sku', 'stock', 'category']);

            return response()->json($items);
        } catch (\Throwable $e) {
            return response()->json([]);
        }
    }
}
