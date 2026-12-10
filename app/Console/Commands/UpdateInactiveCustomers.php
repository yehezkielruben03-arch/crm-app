<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Illuminate\Console\Command;

/**
 * Otomatisasi Status Customer Inactive (aman untuk customer baru & aktif).
 *
 * Hanya menandai Inactive jika Customer Active sudah terdaftar > 12 bulan
 * DAN tidak memiliki aktivitas RFQ maupun PO sama sekali dalam 12 bulan terakhir.
 */
class UpdateInactiveCustomers extends Command
{
    protected $signature   = 'customer:update-status {--dry-run : Simulasi tanpa mengubah status customer}';
    protected $description = 'Set status customer ke Inactive jika sudah terdaftar > 12 bulan dan tidak ada aktivitas RFQ/PO selama > 12 bulan';

    public function handle(): int
    {
        $cutoff = now()->subMonths(12);
        $dryRun = (bool) $this->option('dry-run');

        // Wajib: hanya customer yang sudah terdaftar minimal 12 bulan di CRM
        // DAN tidak memiliki RFQ maupun PO dalam 12 bulan terakhir
        $query = Customer::where('status', Customer::STATUS_ACTIVE)
            ->where('created_at', '<=', $cutoff)
            ->whereDoesntHave('rfqs', function ($q) use ($cutoff) {
                $q->where('updated_at', '>=', $cutoff);
            })
            ->whereDoesntHave('purchaseOrders', function ($q) use ($cutoff) {
                $q->where('updated_at', '>=', $cutoff);
            });

        $count = $query->count();

        if ($count === 0) {
            $this->info('Tidak ada customer yang perlu diubah statusnya.');
            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->warn("[DRY-RUN] {$count} customer memenuhi syarat diubah menjadi Inactive.");
            return self::SUCCESS;
        }

        $query->update(['status' => Customer::STATUS_INACTIVE]);

        $this->info("{$count} customer telah diubah statusnya menjadi Inactive.");
        return self::SUCCESS;
    }
}