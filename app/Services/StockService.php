<?php

namespace App\Services;

use App\Models\StockItem;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockService
{
    /** Receive stock (positive change). */
    public function receive(StockItem $item, float $qty, ?float $unitCost = null, ?string $reference = null, ?string $note = null, ?int $userId = null): StockMovement
    {
        return $this->record($item, 'receipt', abs($qty), $unitCost, $reference, $note, $userId);
    }

    /** Issue stock manually (negative change). */
    public function issue(StockItem $item, float $qty, ?string $reference = null, ?string $note = null, ?int $userId = null): StockMovement
    {
        return $this->record($item, 'issue', -1 * abs($qty), null, $reference, $note, $userId);
    }

    /** Manual adjustment (any sign). */
    public function adjust(StockItem $item, float $delta, ?string $note = null, ?int $userId = null): StockMovement
    {
        return $this->record($item, 'adjustment', $delta, null, null, $note, $userId);
    }

    /** Consume against a related model (typically PrintingJob/Material) — negative change with link. */
    public function consume(StockItem $item, float $qty, ?Model $related = null, ?string $note = null, ?int $userId = null): StockMovement
    {
        return $this->record($item, 'consumption', -1 * abs($qty), null, null, $note, $userId, $related);
    }

    private function record(
        StockItem $item, string $type, float $delta,
        ?float $unitCost, ?string $reference, ?string $note, ?int $userId,
        ?Model $related = null
    ): StockMovement {
        return DB::transaction(function () use ($item, $type, $delta, $unitCost, $reference, $note, $userId, $related) {
            // Lock the row to keep on_hand consistent under concurrent writes.
            $locked = StockItem::whereKey($item->id)->lockForUpdate()->first();
            $newOnHand = round((float) $locked->on_hand + (float) $delta, 3);
            $patch = ['on_hand' => $newOnHand];
            // Clear low-stock alert flag once stock recovers above threshold.
            if ($locked->low_stock_alerted_on && (float) $locked->reorder_threshold > 0
                && $newOnHand > (float) $locked->reorder_threshold) {
                $patch['low_stock_alerted_on'] = null;
            }
            $locked->forceFill($patch)->save();

            return StockMovement::create([
                'stock_item_id' => $item->id,
                'user_id'       => $userId,
                'related_type'  => $related ? $related::class : null,
                'related_id'    => $related?->getKey(),
                'type'          => $type,
                'quantity'      => $delta,
                'balance_after' => $newOnHand,
                'unit_cost'     => $unitCost ?? $item->cost_price,
                'reference'     => $reference,
                'note'          => $note,
                'occurred_at'   => Carbon::now(),
            ]);
        });
    }
}
