<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Models\MenuItem;
use App\Models\WasteLog;
use Illuminate\Support\Facades\DB;

class ResetDailyInventory extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:reset-daily';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset current stock to target stock and log unsold items as waste at 10:00 PM';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting daily inventory reset and waste logging...');

        DB::transaction(function () {
            // Only items that are currently active/fresh and have stock left
            $itemsWithStock = MenuItem::whereIn('status', ['fresh', 'active'])
                ->where('current_stock', '>', 0)
                ->get();
            $date = now()->toDateString();

            foreach ($itemsWithStock as $item) {
                // 1. Calculate lost profit
                $lostProfit = $item->current_stock * $item->price;

                // 2. Create Waste Log
                WasteLog::create([
                    'store_id' => $item->store_id,
                    'menu_item_id' => $item->id,
                    'quantity_wasted' => $item->current_stock,
                    'lost_profit' => $lostProfit,
                    'date' => $date,
                ]);

                // 3. Update status to 'waste' for the ended day
                $item->update([
                    'status' => 'waste',
                    'current_stock' => 0 // Clear remaining stock
                ]);

                $this->line("Logged waste for {$item->name}: {$item->current_stock} units, ₱{$lostProfit} lost.");
            }

            // 4. Reset all items back to daily target stock and set status to 'fresh' for the new day
            MenuItem::query()->update([
                'current_stock' => DB::raw('daily_target_stock'),
                'status' => 'fresh'
            ]);
        });

        $this->info('Daily inventory reset and waste logging completed successfully.');
    }
}
