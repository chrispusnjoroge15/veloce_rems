<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Models\FixedAsset;
use App\Models\JournalEntry;
use App\Models\Tenant;

class RunDepreciation extends Command {
    protected $signature = 'accounting:depreciate';
    protected $description = 'Run monthly fixed asset depreciation';
    public function handle() {
        Tenant::all()->each(function ($tenant) {
            tenancy()->initialize($tenant);
            $assets = FixedAsset::where('current_value', '>', 0)->get();
            foreach ($assets as $asset) {
                $monthlyDepreciation = $asset->cost / ($asset->useful_life * 12);
                $newValue = max(0, $asset->current_value - $monthlyDepreciation);
                
                $asset->update(['current_value' => $newValue]);
                
                // Post Journal Entry
                $entry = JournalEntry::create([
                    'date' => now(), 'reference' => 'DEPR-' . $asset->ulid, 
                    'description' => 'Monthly Depreciation for ' . $asset->name
                ]);
                // Note: In a real system, you'd look up account IDs dynamically
                $entry->lines()->createMany([
                    ['account_id' => 3, 'debit' => $monthlyDepreciation, 'credit' => 0], // Expense
                    ['account_id' => 1, 'debit' => 0, 'credit' => $monthlyDepreciation]  // Asset reduction
                ]);
            }
            tenancy()->end();
        });
        $this->info('Depreciation run completed.');
    }
}
