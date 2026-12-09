<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PruneStalePendingAdminRfqs extends Command
{
    protected $signature = 'crm:prune-stale-rfqs
                            {--days=14 : Jumlah hari maksimal RFQ stuck di Pending Admin sebelum dihapus otomatis}
                            {--dry-run : Simulasi pembersihan tanpa mengubah database maupun mengirim notifikasi}';

    protected $description = 'Soft-delete otomatis RFQ berstatus Pending Admin yang melewati batas hari tanpa aktivitas dan kirim notifikasi ke Sales & Admin.';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subDays($days);

        $this->info('================================================================================');
        $this->info('  PEDIA CRM - PEMBERSIHAN OTOMATIS RFQ PENDING ADMIN (> ' . $days . ' HARI)');
        $this->info('================================================================================');
        $this->line('  Mode   : ' . ($dryRun ? 'DRY-RUN (Simulasi, tidak menghapus data)' : 'EKSEKUSI LIVE (Soft Delete + Notifikasi)'));
        $this->line('  Cutoff : Aktivitas terakhir <= ' . $cutoff->format('d M Y H:i:s'));
        $this->newLine();

        $staleRfqs = Rfq::query()
            ->where('status', Rfq::STATUS_PENDING_ADMIN)
            ->whereRaw('COALESCE(updated_at, created_at) <= ?', [$cutoff])
            ->whereDoesntHave('purchaseOrders')
            ->orderBy('id')
            ->get();

        if ($staleRfqs->isEmpty()) {
            $this->info("✓ Tidak ada RFQ berstatus Pending Admin yang macet lebih dari {$days} hari.");
            return self::SUCCESS;
        }

        $adminRecipients = User::query()
            ->whereIn('role', ['Admin Purchase', 'Admin', 'Super Admin'])
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 'Active');
            })
            ->get(['id', 'name']);

        $tableRows = [];
        $prunedCount = 0;
        $affectedSalesIds = [];
        $rfqIndexUrl = route('rfq.index');

        foreach ($staleRfqs as $rfq) {
            $lastActivity = $rfq->updated_at ?? $rfq->created_at;
            $ageDays = $lastActivity ? (int) floor($lastActivity->diffInDays(now())) : $days;

            if (!$dryRun) {
                DB::transaction(function () use ($rfq, $days) {
                    $autoNote = "Dihapus otomatis oleh sistem pada " . now()->format('d M Y H:i') . " (melewati batas {$days} hari di status Pending Admin tanpa pembaruan harga).";
                    $existingAdminNote = trim((string) ($rfq->admin_note ?? ''));
                    $rfq->admin_note = $existingAdminNote !== ''
                        ? $existingAdminNote . "\n" . $autoNote
                        : $autoNote;
                    $rfq->saveQuietly();

                    Quotation::where('rfq_id', $rfq->id)->delete();

                    $rfq->delete();
                });

                $notifiedUserIds = [];

                if ($rfq->sales_id && User::where('id', $rfq->sales_id)->exists()) {
                    Notification::send(
                        userId: (int) $rfq->sales_id,
                        type: 'warning',
                        title: "RFQ Dihapus Otomatis (> {$days} Hari Pending Admin)",
                        message: "RFQ {$rfq->rfq_number} ({$rfq->customer_name}) telah dihapus otomatis dari antrean karena melewati batas {$days} hari di status Pending Admin tanpa pembaruan harga.",
                        link: $rfqIndexUrl
                    );
                    $notifiedUserIds[] = (int) $rfq->sales_id;
                    $affectedSalesIds[] = (int) $rfq->sales_id;
                }

                foreach ($adminRecipients as $admin) {
                    if (in_array((int) $admin->id, $notifiedUserIds, true)) {
                        continue;
                    }
                    Notification::send(
                        userId: (int) $admin->id,
                        type: 'info',
                        title: 'Pembersihan Otomatis RFQ Pending Admin',
                        message: "RFQ {$rfq->rfq_number} ({$rfq->customer_name} - Sales: {$rfq->sales_name}) dihapus otomatis karena melewati {$days} hari di status Pending Admin.",
                        link: $rfqIndexUrl
                    );
                    $notifiedUserIds[] = (int) $admin->id;
                }

                Log::info('Auto-pruned stale Pending Admin RFQ', [
                    'rfq_id'        => $rfq->id,
                    'rfq_number'    => $rfq->rfq_number,
                    'customer_name' => $rfq->customer_name,
                    'sales_id'      => $rfq->sales_id,
                    'sales_name'    => $rfq->sales_name,
                    'last_activity' => $lastActivity?->toDateTimeString(),
                    'days_limit'    => $days,
                ]);
            }

            $prunedCount++;
            $tableRows[] = [
                $rfq->rfq_number,
                mb_substr((string) $rfq->customer_name, 0, 32),
                mb_substr((string) $rfq->sales_name, 0, 22),
                $lastActivity ? $lastActivity->format('d M Y') : '-',
                $ageDays . ' hari',
                $dryRun ? 'Akan dihapus (Soft Delete)' : '✓ Dihapus (Soft Delete)',
            ];
        }

        if (!$dryRun && $prunedCount > 0) {
            $this->clearDashboardCaches(array_unique($affectedSalesIds));
        }

        $this->table(
            ['No RFQ', 'Customer', 'Sales', 'Aktivitas Terakhir', 'Umur', 'Status'],
            $tableRows
        );

        $this->newLine();
        if ($dryRun) {
            $this->warn("RINGKASAN DRY-RUN: {$prunedCount} RFQ memenuhi syarat hapus otomatis (> {$days} hari di Pending Admin).");
        } else {
            $this->info("✓ SELESAI: {$prunedCount} RFQ berhasil di-soft-delete otomatis dan notifikasi telah dikirim ke Sales & Admin.");
        }

        return self::SUCCESS;
    }

    /**
     * Bersihkan cache dashboard untuk sales terdampak dan cache global admin.
     *
     * @param array<int, int> $salesIds
     */
    private function clearDashboardCaches(array $salesIds): void
    {
        $ym = now()->format('Y-m');
        $currFilterKey = now()->startOfMonth()->format('Ymd') . '_' . now()->endOfMonth()->format('Ymd');

        foreach ($salesIds as $salesId) {
            Cache::forget('dash:cust_stats:' . $salesId);
            Cache::forget('dash:rfq_stats:' . $salesId);
            Cache::forget('dash:quo_stats:' . $salesId);
            Cache::forget('dash:cust_health:' . $salesId);
            Cache::forget('dash:po_stats:' . $salesId);
            Cache::forget('dash:rev:' . $salesId . ':' . $ym);
            Cache::forget('dash:goal_cnt:' . $salesId . ':' . $ym);
            Cache::forget('dash:stats:' . $salesId . ':' . $ym);
            Cache::forget("dash:rev:{$salesId}:{$currFilterKey}");
            Cache::forget("dash:goal_cnt:{$salesId}:{$currFilterKey}");
            Cache::forget("dash:stats:{$salesId}:{$currFilterKey}");
            Cache::forget("dash:pipeline:{$salesId}:{$currFilterKey}");
            Cache::forget('dash:pipeline:' . $salesId);
            Cache::forget('dash:chart:' . $salesId);
            Cache::forget('dash:recent:' . $salesId);
            Cache::forget("dash:recent_goal:{$salesId}");
            Cache::forget('dash:recent_quo:' . $salesId);
        }

        Cache::forget('dash:admin:quo_global');
        Cache::forget('dash:admin:global');
        Cache::forget('dash:admin:total_rfq');
        Cache::forget('dash:admin:total_rfq_items');
        Cache::forget('dash:admin:action_queue');
        Cache::forget('dash:admin:rev:' . $ym);
        Cache::forget("dash:admin:rev:{$currFilterKey}");
        Cache::forget("dash:admin:pipeline:{$currFilterKey}");
        Cache::forget('dash:admin:pipeline');
        Cache::forget("dash:admin:goal_cnt:{$currFilterKey}");
        Cache::forget('dash:admin:chart');
    }
}
