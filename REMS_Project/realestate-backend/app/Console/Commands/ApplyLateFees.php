<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Models\Invoice;
use App\Models\Tenant;

class ApplyLateFees extends Command {
    protected $signature = 'accounting:late-fees';
    protected $description = 'Apply late fees to overdue invoices';
    public function handle() {
        Tenant::all()->each(function ($tenant) {
            tenancy()->initialize($tenant);
            $overdue = Invoice::where('status', '!=', 'paid')->where('due_date', '<', now()->subDays(5))->get();
            foreach ($overdue as $invoice) {
                // 5% late fee logic
                $fee = $invoice->amount_due * 0.05; 
                $invoice->increment('amount_due', $fee);
                $invoice->update(['status' => 'overdue']);
            }
            tenancy()->end();
        });
        $this->info('Late fees applied successfully.');
    }
}
