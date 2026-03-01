<?php

namespace App\Services;

use App\Models\Repair;
use App\Models\InventoryItem;
use Illuminate\Support\Facades\DB;

class RepairInventoryService
{
    private RepairLogService $logService;

    public function __construct(RepairLogService $logService)
    {
        $this->logService = $logService;
    }

    /**
     * Attempts to add a part to a repair ticket, decrementing stock.
     * Returns true if successful, false if stock is insufficient.
     */
    public function addPart(Repair $repair, int $inventoryItemId, int $quantity, int $businessId): bool
    {
        $item = InventoryItem::where('business_id', $businessId)->findOrFail($inventoryItemId);

        if ($item->stock < $quantity) {
            return false;
        }

        DB::transaction(function () use ($repair, $item, $quantity): void {
            $existing = $repair->parts()->where('inventory_item_id', $item->id)->first();

            if ($existing) {
                $newQuantity = $existing->pivot->quantity + $quantity;
                $repair->parts()->updateExistingPivot($item->id, ['quantity' => $newQuantity]);
            } else {
                $repair->parts()->attach($item->id, [
                    'quantity' => $quantity,
                    'unit_cost_at_time' => 0,
                    'unit_price_at_time' => $item->price,
                ]);
            }

            $item->decrement('stock', $quantity);
        });

        $this->logService->log(
            $repair,
            'part_added',
            'Repuesto agregado al ticket',
            [
                'inventory_item_id' => (int) $item->id,
                'quantity' => (int) $quantity,
            ]
        );

        return true;
    }

    /**
     * Removes a part from a repair ticket and restores stock.
     */
    public function removePart(Repair $repair, InventoryItem $inventoryItem): void
    {
        DB::transaction(function () use ($repair, $inventoryItem): void {
            $existing = $repair->parts()->where('inventory_item_id', $inventoryItem->id)->first();

            if ($existing) {
                $inventoryItem->increment('stock', $existing->pivot->quantity);
                $repair->parts()->detach($inventoryItem->id);
            }
        });

        $this->logService->log(
            $repair,
            'part_removed',
            'Repuesto removido del ticket',
            [
                'inventory_item_id' => (int) $inventoryItem->id,
            ]
        );
    }
}
