<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwalkan pembersihan log dan notifikasi lama (default > 6 bulan) setiap hari
use Illuminate\Support\Facades\Schedule;
Schedule::command('db:prune-logs')->dailyAt('00:00')->withoutOverlapping();

// Dinonaktifkan sementara agar tidak mengubah status database customer Sales tanpa persetujuan manual.
// Jalankan manual via: php artisan customer:update-status --dry-run
// Schedule::command('customer:update-status')->dailyAt('01:00')->withoutOverlapping();

// Gap #11 — Kirim reminder follow-up ke Sales setiap hari kerja jam 08:00 pagi
// Hanya Senin-Jumat agar Sales tidak terganggu di akhir pekan
Schedule::command('customer:send-followup-reminders')->weekdays()->dailyAt('08:00')->withoutOverlapping();

// Otomasi Backup Harian Database & Storage Uploads (Pukul 02:00 WIB, retensi 14 hari)
Schedule::command('crm:backup --retention=14')->dailyAt('02:00')->withoutOverlapping();

// Pembersihan otomatis RFQ Pending Admin yang macet > 14 hari tanpa aktivitas (Pukul 01:30 WIB setiap hari)
Schedule::command('crm:prune-stale-rfqs --days=14')->dailyAt('01:30')->withoutOverlapping();

