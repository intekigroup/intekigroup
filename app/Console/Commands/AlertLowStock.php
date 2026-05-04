<?php

namespace App\Console\Commands;

use App\Models\StockItem;
use App\Models\User;
use App\Scopes\BrandScope;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class AlertLowStock extends Command
{
    protected $signature = 'stock:alert-low
                            {--dry-run : Report what would happen without sending}';

    protected $description = 'Notify users with stock.view when stock items hit or drop below their reorder threshold';

    public function handle(NotificationService $notif): int
    {
        $today = Carbon::today();
        $dry   = (bool) $this->option('dry-run');

        $items = StockItem::query()
            ->where('is_active', true)
            ->where('reorder_threshold', '>', 0)
            ->whereColumn('on_hand', '<=', 'reorder_threshold')
            ->where(function ($q) use ($today) {
                $q->whereNull('low_stock_alerted_on')
                  ->orWhereDate('low_stock_alerted_on', '<', $today->toDateString());
            })
            ->with('brand:id,name')
            ->get();

        if ($items->isEmpty()) {
            $this->info('No low-stock items need alerting today.');
            return self::SUCCESS;
        }

        // Pre-compute audience per brand_id (super-roles always included).
        $audiences = [];
        $sentTotal = 0;

        foreach ($items as $item) {
            $brandId = $item->brand_id;
            if (! isset($audiences[$brandId ?? 0])) {
                $audiences[$brandId ?? 0] = $this->audienceFor($brandId);
            }
            $users = $audiences[$brandId ?? 0];

            $title = "Low stock: {$item->name}";
            $body  = sprintf('%s on hand: %s %s (threshold %s). Brand: %s',
                $item->sku ? '[' . $item->sku . ']' : '',
                rtrim(rtrim(number_format((float) $item->on_hand, 3), '0'), '.'),
                $item->unit,
                rtrim(rtrim(number_format((float) $item->reorder_threshold, 3), '0'), '.'),
                $item->brand?->name ?? '—',
            );
            $link = route('stock.show', $item);

            $this->line(($dry ? '[dry-run] ' : '') . "→ {$item->name} · brand=" . ($item->brand?->name ?? '—') . " · users=" . $users->count());

            if ($dry) continue;

            foreach ($users as $u) {
                $notif->push($u, 'stock.low', $title, $body, $link, $item);
                $sentTotal++;
            }

            $item->forceFill(['low_stock_alerted_on' => $today->toDateString()])->save();
        }

        $this->info(($dry ? '[dry-run] ' : '') . "Done. Items={$items->count()} notifications={$sentTotal}");
        return self::SUCCESS;
    }

    /**
     * Users who should hear about low stock for the given brand.
     * Super-roles always included; brand members included when brand_id is set.
     */
    private function audienceFor(?int $brandId)
    {
        $q = User::query()->permission('stock.view');

        if ($brandId) {
            $q->where(function ($w) use ($brandId) {
                $w->whereHas('brands', fn ($b) => $b->where('brands.id', $brandId))
                  ->orWhereHas('roles', fn ($r) => $r->whereIn('name', BrandScope::SUPER_ROLES));
            });
        } else {
            // Un-branded item → only super-roles (data-scope safety).
            $q->whereHas('roles', fn ($r) => $r->whereIn('name', BrandScope::SUPER_ROLES));
        }

        return $q->get(['id', 'name', 'email']);
    }
}
