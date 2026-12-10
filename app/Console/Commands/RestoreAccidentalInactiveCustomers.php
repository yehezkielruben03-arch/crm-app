<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class RestoreAccidentalInactiveCustomers extends Command
{
    protected $signature = 'crm:restore-inactive-customers
                            {--from=2026-12-10 00:55:00 : Batas awal timestamp updated_at cron 01:00}
                            {--to=2026-12-10 01:10:00 : Batas akhir timestamp updated_at cron 01:00}
                            {--dry-run : Simulasi tanpa mengubah database}';

    protected $description = 'Pulihkan status customer Active yang salah diubah menjadi Inactive oleh cron customer:update-status pukul 01:00 WIB.';

    public function handle(): int
    {
        $from = (string) $this->option('from');
        $to = (string) $this->option('to');
        $dryRun = (bool) $this->option('dry-run');

        $this->info('================================================================================');
        $this->info('  PEDIA CRM - PEMULIHAN STATUS CUSTOMER ACTIVE (INSIDEN CRON 01:00)');
        $this->info('================================================================================');
        $this->line('  Mode   : ' . ($dryRun ? 'DRY-RUN (Simulasi)' : 'EKSEKUSI LIVE (Pulihkan ke Active)'));
        $this->line("  Rentang updated_at : {$from} s/d {$to}");
        $this->newLine();

        $query = Customer::query()
            ->where('status', Customer::STATUS_INACTIVE)
            ->whereBetween('updated_at', [$from, $to]);

        $affected = (clone $query)
            ->with('sales:id,name')
            ->get(['id', 'company_name', 'sales_id', 'status', 'created_at', 'updated_at']);

        if ($affected->isEmpty()) {
            $this->warn('Tidak ditemukan customer Inactive pada rentang waktu tersebut.');
            $clusters = Customer::query()
                ->where('status', Customer::STATUS_INACTIVE)
                ->selectRaw('SUBSTR(updated_at, 1, 16) as minute_bucket, COUNT(*) as total')
                ->groupBy('minute_bucket')
                ->orderByDesc('total')
                ->limit(5)
                ->get();
            if ($clusters->isNotEmpty()) {
                $this->line('Distribusi waktu update Inactive terbanyak di database:');
                $this->table(
                    ['Waktu updated_at (YYYY-MM-DD HH:MM)', 'Jumlah Customer'],
                    $clusters->map(fn ($r) => [$r->minute_bucket, $r->total])->all()
                );
            }
            return self::SUCCESS;
        }

        // Ringkasan per Sales
        $grouped = $affected->groupBy(fn ($c) => $c->sales?->name ?? 'Tanpa Sales / Pedia');
        $summaryRows = [];
        foreach ($grouped as $salesName => $list) {
            $summaryRows[] = [$salesName, $list->count() . ' customer'];
        }
        $summaryRows[] = ['TOTAL TERDAMPAK', $affected->count() . ' customer'];

        $this->table(['Sales Marketing', 'Jumlah Customer Dipulihkan ke Active'], $summaryRows);

        if ($dryRun) {
            $this->warn('RINGKASAN DRY-RUN: Jalankan tanpa --dry-run untuk mengembalikan semua customer di atas menjadi Active.');
            return self::SUCCESS;
        }

        $restoredCount = $query->update(['status' => Customer::STATUS_ACTIVE]);

        // Bersihkan cache dashboard untuk semua sales terdampak dan admin
        $salesIds = $affected->pluck('sales_id')->filter()->unique()->all();
        foreach ($salesIds as $salesId) {
            Cache::forget('dash:cust_stats:' . $salesId);
            Cache::forget('dash:cust_health:' . $salesId);
        }
        Cache::forget('dash:admin:global');

        $this->newLine();
        $this->info("✓ BERHASIL: {$restoredCount} customer dikembalikan ke status Active & cache dashboard telah dibersihkan.");

        return self::SUCCESS;
    }
}
