<?php

namespace App\Console\Commands;

use App\Models\RfqItem;
use App\Models\RfqPriceHistory;
use App\Models\Vendor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RestoreBundleComponentsCommand extends Command
{
    protected $signature = 'crm:restore-bundle-components
                            {--dry-run : Simulasi pemulihan tanpa mengubah database}
                            {--rfq= : Filter berdasarkan nomor RFQ tertentu (opsional)}';

    protected $description = 'Pulihkan baris komponen PC Rakitan / Bundling yang hilang dari snapshot rfq_price_histories terbaru secara aman dan idempoten.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $rfqFilter = trim((string) ($this->option('rfq') ?? ''));

        $this->info('================================================================================');
        $this->info('  PEDIA CRM - PEMULIHAN KOMPONEN PC RAKITAN / BUNDLING DARI AUDIT HISTORY');
        $this->info('================================================================================');
        $this->line('  Mode : ' . ($dryRun ? 'DRY-RUN (Simulasi, tidak menulis ke database)' : 'EKSEKUSI LIVE (Memulihkan ke database)'));
        if ($rfqFilter !== '') {
            $this->line('  Filter RFQ : ' . $rfqFilter);
        }
        $this->newLine();

        $query = RfqItem::query()
            ->where('is_bundle', true)
            ->whereNull('parent_id')
            ->doesntHave('components')
            ->with(['rfq' => fn ($q) => $q->withTrashed()]);

        if ($rfqFilter !== '') {
            $query->whereHas('rfq', function ($q) use ($rfqFilter) {
                $q->withTrashed()->where('rfq_number', 'like', '%' . $rfqFilter . '%');
            });
        }

        $orphanParents = $query->orderBy('id')->get();

        if ($orphanParents->isEmpty()) {
            $this->info('✓ Tidak ditemukan item bundling / PC Rakitan yang kehilangan komponen. Semua data sudah utuh!');
            return self::SUCCESS;
        }

        $validVendorIds = Vendor::query()->pluck('id')->flip()->all();

        $tableRows = [];
        $totalParentsRestored = 0;
        $totalComponentsRestored = 0;
        $totalUnrecoverable = 0;

        foreach ($orphanParents as $parent) {
            $histories = RfqPriceHistory::query()
                ->where('rfq_id', $parent->rfq_id)
                ->orderByDesc('version')
                ->get();

            $matchedHistory = null;
            $matchedComponents = collect();

            foreach ($histories as $history) {
                $rows = collect($history->history_data ?? [])
                    ->filter(fn ($row) => is_array($row) && (int) ($row['parent_id'] ?? 0) === (int) $parent->id)
                    ->values();

                if ($rows->isNotEmpty()) {
                    $matchedHistory = $history;
                    $matchedComponents = $rows;
                    break;
                }
            }

            $rfqNumber = $parent->rfq?->rfq_number ?? ('RFQ#' . $parent->rfq_id);
            $rfqStatus = $parent->rfq?->status ?? '-';

            if (!$matchedHistory || $matchedComponents->isEmpty()) {
                $totalUnrecoverable++;
                $tableRows[] = [
                    $rfqNumber,
                    $rfqStatus,
                    '#' . $parent->id . ' ' . mb_substr((string) $parent->product_name, 0, 36),
                    '-',
                    '0',
                    'Tidak ada snapshot',
                ];
                continue;
            }

            if (!$dryRun) {
                DB::transaction(function () use ($parent, $matchedComponents, $validVendorIds) {
                    // Re-check inside transaction to stay strictly idempotent
                    if ($parent->components()->exists()) {
                        return;
                    }

                    foreach ($matchedComponents as $c) {
                        $vendorId = !empty($c['vendor_id']) && isset($validVendorIds[(int) $c['vendor_id']])
                            ? (int) $c['vendor_id']
                            : null;

                        $comp = new RfqItem([
                            'rfq_id'             => $parent->rfq_id,
                            'parent_id'          => $parent->id,
                            'is_bundle'          => false,
                            'show_in_quotation'  => array_key_exists('show_in_quotation', $c) ? (bool) $c['show_in_quotation'] : true,
                            'category'           => $c['category'] ?? $parent->category,
                            'product_name'       => (string) ($c['product_name'] ?? ''),
                            'qty'                => (float) ($c['qty'] ?? 1),
                            'unit'               => $c['unit'] ?? 'Unit',
                            'detail_item'        => $c['detail_item'] ?? ($c['description'] ?? null),
                            'description'        => $c['description'] ?? ($c['detail_item'] ?? null),
                            'hpp'                => (float) ($c['hpp'] ?? 0),
                            'ongkir_pedia'       => (float) ($c['ongkir_pedia'] ?? 0),
                            'ongkir_pelanggan'   => (float) ($c['ongkir_pelanggan'] ?? 0),
                            'biaya_kirim'        => (float) ($c['biaya_kirim'] ?? 0),
                            'fee_eu'             => (float) ($c['fee_eu'] ?? 0),
                            'margin_type'        => $c['margin_type'] ?? 'percentage',
                            'margin_value'       => (float) ($c['margin_value'] ?? ($c['margin'] ?? 13)),
                            'margin'             => (float) ($c['margin'] ?? ($c['margin_value'] ?? 13)),
                            'custom_ceiling'     => (float) ($c['custom_ceiling'] ?? ($c['ceiling'] ?? 50000)),
                            'ceiling'            => (int) (($c['ceiling'] ?? 0) > 0 ? $c['ceiling'] : (($c['custom_ceiling'] ?? 0) > 0 ? $c['custom_ceiling'] : 50000)),
                            'validity_days'      => (int) ($c['validity_days'] ?? ($parent->validity_days ?: 3)),
                            'price_after_margin' => (float) ($c['price_after_margin'] ?? 0),
                            'vendor_id'          => $vendorId,
                            'link_referensi'     => $c['link_referensi'] ?? null,
                        ]);

                        if ((float) $comp->price_after_margin <= 0 && ((float) $comp->hpp > 0 || (float) $comp->ongkir_pedia > 0 || (float) $comp->biaya_kirim > 0)) {
                            $comp->price_after_margin = $comp->calculatePriceAfterMargin();
                        }

                        $comp->save();
                    }
                });
            }

            $totalParentsRestored++;
            $totalComponentsRestored += $matchedComponents->count();

            $tableRows[] = [
                $rfqNumber,
                $rfqStatus,
                '#' . $parent->id . ' ' . mb_substr((string) $parent->product_name, 0, 36),
                'v' . $matchedHistory->version,
                (string) $matchedComponents->count(),
                $dryRun ? 'Siap dipulihkan' : '✓ Dipulihkan',
            ];
        }

        $this->table(
            ['No RFQ', 'Status', 'Item Induk Bundling', 'Sumber History', 'Jml Part', 'Hasil'],
            $tableRows
        );

        $this->newLine();
        if ($dryRun) {
            $this->warn("RINGKASAN DRY-RUN: {$totalParentsRestored} item bundling ({$totalComponentsRestored} baris komponen) siap dipulihkan. {$totalUnrecoverable} tanpa snapshot.");
            $this->line('Jalankan tanpa --dry-run untuk mengeksekusi pemulihan.');
        } else {
            $this->info("✓ SELESAI: {$totalParentsRestored} item bundling ({$totalComponentsRestored} baris komponen) berhasil dipulihkan!");
            if ($totalUnrecoverable > 0) {
                $this->warn("  Catatan: {$totalUnrecoverable} item tidak memiliki snapshot history sebelumnya.");
            }
        }

        return self::SUCCESS;
    }
}
