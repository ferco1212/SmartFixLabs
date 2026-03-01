<?php

namespace App\Console\Commands;

use App\Models\Brand;
use App\Models\DeviceModel;
use App\Models\InventoryItem;
use App\Models\OnlineProduct;
use App\Models\Repair;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SeedUsersTestData extends Command
{
    protected $signature = 'users:seed-test-data
        {--min-repairs=4 : Minimo de tickets por negocio}
        {--min-inventory=6 : Minimo de items de inventario por negocio}
        {--min-online=3 : Minimo de productos online por negocio}
        {--users=* : IDs o emails especificos (opcional)}
        {--include-inactive : Incluye usuarios inactivos}
        {--force : Permite ejecutar en produccion}';

    protected $description = 'Rellena tickets e inventario/catalogo online faltante para pruebas, sin duplicar innecesariamente.';

    public function handle(): int
    {
        if (app()->environment('production') && !$this->option('force')) {
            $this->error('En produccion usa --force para evitar ejecuciones accidentales.');

            return self::FAILURE;
        }

        $minRepairs = max(0, (int) $this->option('min-repairs'));
        $minInventory = max(0, (int) $this->option('min-inventory'));
        $minOnline = max(0, (int) $this->option('min-online'));

        $users = $this->resolveUsers();
        if ($users->isEmpty()) {
            $this->warn('No se encontraron usuarios para procesar.');

            return self::SUCCESS;
        }

        $groups = $users
            ->mapToGroups(function (User $user): array {
                $businessId = (int) ($user->parent_id ?: $user->id);

                return [$businessId => $user];
            })
            ->filter(fn (Collection $members, int $businessId) => $businessId > 0);

        if ($groups->isEmpty()) {
            $this->warn('No se encontraron negocios validos para procesar.');

            return self::SUCCESS;
        }

        $brand = Brand::query()->firstOrCreate(['name' => 'SmartFix Test Brand']);
        $deviceModel = DeviceModel::query()->firstOrCreate([
            'brand_id' => $brand->id,
            'name' => 'Modelo Prueba',
        ]);

        $createdRepairs = 0;
        $createdInventory = 0;
        $createdOnline = 0;

        foreach ($groups as $businessId => $members) {
            $actor = $this->resolveActor((int) $businessId, $members);
            if (!$actor) {
                $this->warn("Negocio {$businessId}: no se encontro usuario valido para created_by.");
                continue;
            }

            $technicianId = User::query()
                ->where('parent_id', (int) $businessId)
                ->where('role', User::ROLE_TECH)
                ->value('id');

            try {
                DB::transaction(function () use (
                    $businessId,
                    $actor,
                    $technicianId,
                    $brand,
                    $deviceModel,
                    $minRepairs,
                    $minInventory,
                    $minOnline,
                    &$createdRepairs,
                    &$createdInventory,
                    &$createdOnline
                ): void {
                    $repairsToCreate = max(
                        0,
                        $minRepairs - Repair::query()->where('business_id', (int) $businessId)->count()
                    );
                    for ($i = 0; $i < $repairsToCreate; $i++) {
                        Repair::query()->create([
                            'ticket_id' => $this->nextTicketId((int) $businessId),
                            'tracking_code' => Repair::generateTrackingCode(),
                            'tracking_enabled_at' => now(),
                            'customer_name' => 'Cliente Prueba ' . ($i + 1),
                            'customer_phone' => '900' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
                            'customer_email' => "cliente.prueba.{$businessId}.{$i}@example.com",
                            'brand_id' => $brand->id,
                            'device_model_id' => $deviceModel->id,
                            'imei' => null,
                            'pattern' => null,
                            'fault_description' => $this->faultTemplate($i),
                            'technician_notes' => null,
                            'photos' => [],
                            'status' => $this->statusTemplate($i),
                            'priority' => $this->priorityTemplate($i),
                            'estimated_cost' => $this->priceTemplate($i, 35, 165),
                            'advance_payment' => $this->priceTemplate($i, 5, 40),
                            'final_cost' => null,
                            'technician_id' => $technicianId,
                            'created_by' => $actor->id,
                            'business_id' => (int) $businessId,
                        ]);

                        $createdRepairs++;
                    }

                    $inventoryToCreate = max(
                        0,
                        $minInventory - InventoryItem::query()->where('business_id', (int) $businessId)->count()
                    );
                    for ($i = 0; $i < $inventoryToCreate; $i++) {
                        InventoryItem::query()->create([
                            'name' => $this->inventoryNameTemplate($i),
                            'sku' => $this->nextInventorySku((int) $businessId),
                            'category' => $this->inventoryCategoryTemplate($i),
                            'stock' => random_int(3, 25),
                            'price' => $this->priceTemplate($i, 7, 120),
                            'image_path' => null,
                            'is_active' => true,
                            'created_by' => $actor->id,
                            'business_id' => (int) $businessId,
                        ]);

                        $createdInventory++;
                    }

                    $onlineToCreate = max(
                        0,
                        $minOnline - OnlineProduct::query()->where('business_id', (int) $businessId)->count()
                    );

                    if ($onlineToCreate > 0) {
                        $this->ensureAccessoryInventory((int) $businessId, $actor->id, $onlineToCreate, $createdInventory);

                        $existingLinkedInventoryIds = OnlineProduct::query()
                            ->where('business_id', (int) $businessId)
                            ->whereNotNull('inventory_item_id')
                            ->pluck('inventory_item_id')
                            ->all();

                        $itemsForCatalog = InventoryItem::query()
                            ->where('business_id', (int) $businessId)
                            ->where('is_active', true)
                            ->where(function ($query): void {
                                $query->where('category', 'like', '%accesor%')
                                    ->orWhere('category', 'like', '%cable%')
                                    ->orWhere('category', 'like', '%cargador%')
                                    ->orWhere('name', 'like', '%accesor%')
                                    ->orWhere('name', 'like', '%cable%')
                                    ->orWhere('name', 'like', '%cargador%')
                                    ->orWhere('name', 'like', '%funda%');
                            })
                            ->whereNotIn('id', $existingLinkedInventoryIds)
                            ->orderBy('id')
                            ->limit($onlineToCreate)
                            ->get();

                        foreach ($itemsForCatalog as $item) {
                            OnlineProduct::query()->create([
                                'inventory_item_id' => $item->id,
                                'name' => $item->name,
                                'sku' => $item->sku,
                                'category' => $item->category ?: 'Accesorios',
                                'short_description' => 'Producto de prueba generado automaticamente.',
                                'stock' => (int) $item->stock,
                                'price' => (float) $item->price,
                                'image_path' => $item->image_path,
                                'is_active' => true,
                                'is_published' => true,
                                'sort_order' => 0,
                                'created_by' => $actor->id,
                                'business_id' => (int) $businessId,
                            ]);

                            $createdOnline++;
                        }
                    }
                });

                $this->line("Negocio {$businessId}: ok");
            } catch (\Throwable $e) {
                $this->warn("Negocio {$businessId}: error - {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info("Tickets creados: {$createdRepairs}");
        $this->info("Inventario creado: {$createdInventory}");
        $this->info("Catalogo online creado: {$createdOnline}");

        return self::SUCCESS;
    }

    private function resolveUsers(): Collection
    {
        $includeInactive = (bool) $this->option('include-inactive');
        $filters = collect($this->option('users'))
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->values();

        $query = User::query()
            ->whereNull('scheduled_for_deletion_at');

        if (!$includeInactive) {
            $query->where('status', 'active');
        }

        if ($filters->isNotEmpty()) {
            $ids = $filters->filter(fn (string $value) => ctype_digit($value))->map(fn (string $value) => (int) $value);
            $emails = $filters->filter(fn (string $value) => str_contains($value, '@'));

            $query->where(function ($inner) use ($ids, $emails): void {
                if ($ids->isNotEmpty()) {
                    $inner->orWhereIn('id', $ids->all());
                }

                if ($emails->isNotEmpty()) {
                    $inner->orWhereIn('email', $emails->all());
                }
            });
        }

        return $query->get(['id', 'name', 'email', 'parent_id', 'role', 'status']);
    }

    private function resolveActor(int $businessId, Collection $members): ?User
    {
        $owner = User::query()->find($businessId);
        if ($owner) {
            return $owner;
        }

        $firstMember = $members->first();
        if ($firstMember instanceof User) {
            return $firstMember;
        }

        return null;
    }

    private function ensureAccessoryInventory(int $businessId, int $createdBy, int $needed, int &$createdInventory): void
    {
        $existingAccessoryCount = InventoryItem::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->where('category', 'like', '%accesor%')
                    ->orWhere('category', 'like', '%cable%')
                    ->orWhere('category', 'like', '%cargador%')
                    ->orWhere('name', 'like', '%accesor%')
                    ->orWhere('name', 'like', '%cable%')
                    ->orWhere('name', 'like', '%cargador%')
                    ->orWhere('name', 'like', '%funda%');
            })
            ->count();

        $toCreate = max(0, $needed - $existingAccessoryCount);
        for ($i = 0; $i < $toCreate; $i++) {
            InventoryItem::query()->create([
                'name' => 'Accesorio Prueba ' . ($i + 1),
                'sku' => $this->nextInventorySku($businessId),
                'category' => 'Accesorios',
                'stock' => random_int(5, 20),
                'price' => $this->priceTemplate($i, 6, 45),
                'image_path' => null,
                'is_active' => true,
                'created_by' => $createdBy,
                'business_id' => $businessId,
            ]);

            $createdInventory++;
        }
    }

    private function nextTicketId(int $businessId): string
    {
        $datePrefix = now()->format('Ymd');
        $lastTicket = Repair::query()
            ->where('business_id', $businessId)
            ->where('ticket_id', 'like', "T-{$datePrefix}-%")
            ->orderByDesc('id')
            ->value('ticket_id');

        $sequence = ($lastTicket && strlen($lastTicket) >= 4)
            ? ((int) substr($lastTicket, -4)) + 1
            : 1;

        return 'T-' . $datePrefix . '-' . str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    private function nextInventorySku(int $businessId): string
    {
        $attempt = InventoryItem::query()->where('business_id', $businessId)->count() + 1;

        do {
            $sku = 'TEST-' . $businessId . '-' . str_pad((string) $attempt, 4, '0', STR_PAD_LEFT);
            $exists = InventoryItem::query()
                ->where('business_id', $businessId)
                ->where('sku', $sku)
                ->exists();
            $attempt++;
        } while ($exists);

        return $sku;
    }

    private function statusTemplate(int $index): string
    {
        $statuses = ['pending', 'diagnostic', 'in_progress', 'ready'];

        return $statuses[$index % count($statuses)];
    }

    private function priorityTemplate(int $index): string
    {
        $priorities = ['normal', 'high', 'low'];

        return $priorities[$index % count($priorities)];
    }

    private function faultTemplate(int $index): string
    {
        $faults = [
            'No carga correctamente.',
            'Pantalla con lineas y parpadeo.',
            'Bateria con descarga rapida.',
            'Equipo no enciende despues de golpe.',
        ];

        return $faults[$index % count($faults)];
    }

    private function inventoryNameTemplate(int $index): string
    {
        $names = [
            'Bateria de prueba',
            'Pantalla de prueba',
            'Flex de carga de prueba',
            'Cargador de prueba',
            'Cable USB-C de prueba',
            'Funda de prueba',
        ];

        return $names[$index % count($names)] . ' #' . ($index + 1);
    }

    private function inventoryCategoryTemplate(int $index): string
    {
        $categories = ['Repuestos', 'Pantallas', 'Baterias', 'Accesorios', 'Cables'];

        return $categories[$index % count($categories)];
    }

    private function priceTemplate(int $index, int $min, int $max): float
    {
        $base = $min + (($index * 13) % max(1, ($max - $min + 1)));

        return round((float) $base + 0.90, 2);
    }
}
