<?php

namespace App\Models;

use App\Helpers\RfqNoteHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Rfq extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'rfq_number', 'customer_id', 'customer_name', 'customer_code',
        'sales_id', 'sales_name', 'rfq_date', 'status', 'notes',
        'need_date', 'customer_contact_id', 'type', 'priority', 'revision_notes',
        'po_file_path', 'tax_type', 'payment_term_type', 'payment_term_days', 'payment_term_dp_percent',
        'material_package_unit', 'jasa_package_unit',
        'enable_material_ceiling', 'material_ceiling_step', 'material_custom_total',
        'enable_jasa_ceiling', 'jasa_ceiling_step', 'jasa_custom_total',
        'admin_note', 'admin_note_updated_at', 'admin_note_by',
        'po_rejection_note', 'po_rejected_at', 'po_rejected_by',
        'revision_by', 'revision_at',
    ];

    protected $casts = [
        'rfq_date' => 'date',
        'need_date' => 'date',
        'payment_term_days' => 'integer',
        'payment_term_dp_percent' => 'integer',
        'enable_material_ceiling' => 'boolean',
        'material_ceiling_step' => 'decimal:2',
        'material_custom_total' => 'decimal:2',
        'enable_jasa_ceiling' => 'boolean',
        'jasa_ceiling_step' => 'decimal:2',
        'jasa_custom_total' => 'decimal:2',
        'admin_note_updated_at' => 'datetime',
        'po_rejected_at' => 'datetime',
        'revision_at' => 'datetime',
    ];

    public const STATUS_PENDING_ADMIN = 'Pending Admin';
    public const STATUS_PENDING_LEADER = 'Pending Leader';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_QUOTATION_CREATED = 'Quotation Created';
    public const STATUS_QUOTATION_SENT = 'Quotation Sent';
    public const STATUS_CANCELLED = 'Cancelled';
    
    // Alur PO & GOAL
    public const STATUS_PO_PENDING_ADMIN = 'PO Received (Pending Admin)';
    public const STATUS_PO_PENDING_LEADER = 'PO Received (Pending Leader)';
    public const STATUS_GOAL = 'GOAL';

    // Tingkat Urgensi / Priority
    public const PRIORITY_NORMAL = 'Normal';
    public const PRIORITY_URGENT = 'Urgent';
    public const PRIORITY_HIGH = 'High Priority';

    // Batas otomatis pembersihan RFQ Pending Admin yang macet tanpa pembaruan harga
    public const PENDING_ADMIN_EXPIRY_DAYS = 14;
    public const PENDING_ADMIN_WARNING_THRESHOLD_DAYS = 3;

    // Format Pajak Penawaran (Tax Type)
    public const TAX_AUTO = 'auto';
    public const TAX_INCLUDE = 'include';
    public const TAX_EXCLUDE = 'exclude';

    // Ketentuan Sistem Pembayaran (Payment Terms)
    public const PAYMENT_TERM_TEMPO = 'tempo';
    public const PAYMENT_TERM_CBD_B2B = 'cbd_b2b';
    public const PAYMENT_TERM_CBD_PERSONAL = 'cbd_personal';

    public function getPaymentTermType(): string
    {
        return $this->payment_term_type ?: self::PAYMENT_TERM_TEMPO;
    }

    public function getPaymentTermDays(): int
    {
        return (int) ($this->payment_term_days ?: 14);
    }

    public function getPaymentTermDpPercent(): ?int
    {
        return (!empty($this->payment_term_dp_percent) && (int)$this->payment_term_dp_percent > 0)
            ? (int) $this->payment_term_dp_percent
            : null;
    }

    public function hasPaymentTermDp(): bool
    {
        return $this->getPaymentTermDpPercent() !== null;
    }

    public function getPaymentTermFormattedText(): string
    {
        if ($this->isPaymentTermCbdPersonal() || $this->isPaymentTermCbdB2b()) {
            return 'Sistem pembayaran Cash Before Delivery';
        }

        $days = $this->getPaymentTermDays();
        if ($this->hasPaymentTermDp()) {
            return "Sistem pembayaran DP {$this->getPaymentTermDpPercent()}% sisanya {$days} Hari setelah barang diterima";
        }

        return "Sistem pembayaran {$days} hari setelah invoice diterima";
    }

    public function getPaymentTermFormattedJapaneseText(): string
    {
        if ($this->isPaymentTermCbdPersonal()) {
            return '';
        }
        if ($this->isPaymentTermCbdB2b()) {
            return '支払条件：前払い（納品前）';
        }

        $days = $this->getPaymentTermDays();
        if ($this->hasPaymentTermDp()) {
            return "お支払い条件は、前受金（DP）{$this->getPaymentTermDpPercent()}％、残金は納品後{$days}日以内となります。";
        }

        return "お支払い条件は、請求書受領後{$days}日以内となります。";
    }

    public function isPaymentTermTempo(): bool
    {
        return $this->getPaymentTermType() === self::PAYMENT_TERM_TEMPO;
    }

    public function isPaymentTermCbdB2b(): bool
    {
        return $this->getPaymentTermType() === self::PAYMENT_TERM_CBD_B2B;
    }

    public function isPaymentTermCbdPersonal(): bool
    {
        return $this->getPaymentTermType() === self::PAYMENT_TERM_CBD_PERSONAL;
    }

    public function isIncludeTax(): bool
    {
        if ($this->tax_type === self::TAX_INCLUDE) {
            return true;
        }

        if ($this->tax_type === self::TAX_EXCLUDE) {
            return false;
        }

        // Auto-detect berdasarkan tipe customer
        $type = null;
        if ($this->relationLoaded('customer')) {
            $type = $this->customer?->customer_type;
        } elseif (!empty($this->customer_id)) {
            $type = $this->customer?->customer_type;
        }

        if (!empty($type)) {
            return strcasecmp($type, 'Perorangan') === 0 || strcasecmp($type, 'Pribadi') === 0;
        }

        // Fallback: deteksi dari nama customer
        $raw = trim($this->customer_name ?? '');
        if (preg_match('/\s*,\s*(Perorangan|Pribadi)$/i', $raw) || preg_match('/\b(Perorangan|Pribadi)\b/i', $raw)) {
            return true;
        }

        return false;
    }

    public function isPendingAdmin(): bool
    {
        return $this->status === self::STATUS_PENDING_ADMIN;
    }

    public function getPendingAdminAutoDeleteAt(?int $expiryDays = null): ?\Carbon\Carbon
    {
        if (!$this->isPendingAdmin()) {
            return null;
        }

        $reference = $this->updated_at ?? $this->created_at;
        if (!$reference) {
            return null;
        }

        $days = $expiryDays ?? self::PENDING_ADMIN_EXPIRY_DAYS;

        return \Carbon\Carbon::parse($reference)->addDays($days);
    }

    public function getPendingAdminRemainingDays(?int $expiryDays = null): ?int
    {
        $expiryAt = $this->getPendingAdminAutoDeleteAt($expiryDays);
        if (!$expiryAt) {
            return null;
        }

        $secondsRemaining = now()->diffInSeconds($expiryAt, false);
        if ($secondsRemaining <= 0) {
            return 0;
        }

        return (int) ceil($secondsRemaining / 86400);
    }

    public function isNearPendingAdminExpiry(?int $expiryDays = null, ?int $warningThreshold = null): bool
    {
        $remaining = $this->getPendingAdminRemainingDays($expiryDays);
        if ($remaining === null) {
            return false;
        }

        $threshold = $warningThreshold ?? self::PENDING_ADMIN_WARNING_THRESHOLD_DAYS;

        return $remaining <= $threshold;
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        $allowed = match ($this->status) {
            self::STATUS_PENDING_ADMIN => [
                self::STATUS_PENDING_LEADER,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_PENDING_LEADER => [
                self::STATUS_APPROVED,
                self::STATUS_PENDING_ADMIN,
                self::STATUS_PENDING_LEADER,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_APPROVED => [
                self::STATUS_PENDING_LEADER,
                self::STATUS_APPROVED,
                self::STATUS_QUOTATION_CREATED,
                self::STATUS_QUOTATION_SENT,
                self::STATUS_GOAL,
                self::STATUS_PENDING_ADMIN,
                self::STATUS_PO_PENDING_ADMIN,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_QUOTATION_CREATED => [
                self::STATUS_PENDING_LEADER,
                self::STATUS_APPROVED,
                self::STATUS_QUOTATION_CREATED,
                self::STATUS_QUOTATION_SENT,
                self::STATUS_GOAL,
                self::STATUS_PENDING_ADMIN,
                self::STATUS_PO_PENDING_ADMIN,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_QUOTATION_SENT => [
                self::STATUS_PENDING_LEADER,
                self::STATUS_APPROVED,
                self::STATUS_QUOTATION_SENT,
                self::STATUS_GOAL,
                self::STATUS_PENDING_ADMIN,
                self::STATUS_PO_PENDING_ADMIN,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_PO_PENDING_ADMIN => [
                self::STATUS_PO_PENDING_LEADER,
                self::STATUS_QUOTATION_SENT,
                self::STATUS_QUOTATION_CREATED,
                self::STATUS_APPROVED,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_PO_PENDING_LEADER => [
                self::STATUS_GOAL,
                self::STATUS_QUOTATION_SENT,
                self::STATUS_QUOTATION_CREATED,
                self::STATUS_APPROVED,
                self::STATUS_CANCELLED,
            ],
            self::STATUS_GOAL => [
                self::STATUS_QUOTATION_SENT,
            ],
            default => [],
        };

        return in_array($targetStatus, $allowed, true);
    }

    public function canBePriceSubmitted(): bool
    {
        return in_array($this->status, [
            self::STATUS_PENDING_ADMIN,
            self::STATUS_PENDING_LEADER,
            self::STATUS_APPROVED,
            self::STATUS_QUOTATION_CREATED,
            self::STATUS_QUOTATION_SENT,
        ], true);
    }

    public function getNextActionLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_ADMIN => 'Menunggu Admin Purchase mengisi harga',
            self::STATUS_PENDING_LEADER => 'Menunggu approval Leader',
            self::STATUS_APPROVED => 'Siap membuat quotation',
            self::STATUS_QUOTATION_CREATED => 'Quotation sudah dibuat',
            self::STATUS_QUOTATION_SENT => 'Quotation terkirim ke klien',
            self::STATUS_PO_PENDING_ADMIN => 'Menunggu verifikasi PO Admin',
            self::STATUS_PO_PENDING_LEADER => 'Menunggu approval GOAL Leader',
            self::STATUS_GOAL => 'Sudah menjadi GOAL',
            self::STATUS_CANCELLED => 'RFQ Dibatalkan / Ditolak',
            default => 'Tahap sedang diproses',
        };
    }

    public function getWorkflowProgressPercent(): int
    {
        return match ($this->status) {
            self::STATUS_PENDING_ADMIN => 20,
            self::STATUS_PENDING_LEADER => 40,
            self::STATUS_APPROVED => 60,
            self::STATUS_QUOTATION_CREATED => 70,
            self::STATUS_QUOTATION_SENT => 75,
            self::STATUS_PO_PENDING_ADMIN => 80,
            self::STATUS_PO_PENDING_LEADER => 90,
            self::STATUS_GOAL => 100,
            self::STATUS_CANCELLED => 0,
            default => 0,
        };
    }

    public function getWorkflowStageLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING_ADMIN => 'Tahap 1 - Persiapan harga',
            self::STATUS_PENDING_LEADER => 'Tahap 2 - Menunggu leader',
            self::STATUS_APPROVED => 'Tahap 3 - RFQ disetujui',
            self::STATUS_QUOTATION_CREATED => 'Tahap 4 - Quotation dibuat',
            self::STATUS_QUOTATION_SENT => 'Tahap 4 - Penawaran terkirim',
            self::STATUS_PO_PENDING_ADMIN => 'Tahap 5 - Menunggu verifikasi PO',
            self::STATUS_PO_PENDING_LEADER => 'Tahap 6 - Menunggu GOAL',
            self::STATUS_GOAL => 'Tahap 7 - GOAL selesai',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => 'Tahap belum jelas',
        };
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    public function canBeEdited(): bool
    {
        return $this->isPendingAdmin();
    }

    /**
     * Determine whether the given user is allowed to open the quotation web/PDF preview
     * directly without an explicit archived history snapshot.
     */
    public function canPreviewQuotation(?User $user): bool
    {
        if (!$user || (!$user->isAdminOrAbove() && (int) $this->sales_id !== (int) $user->id)) {
            return false;
        }

        if ($this->status === self::STATUS_PENDING_LEADER) {
            return $user->isAdminOrAbove() || $user->isLeader();
        }

        return in_array($this->status, [
            self::STATUS_APPROVED,
            self::STATUS_QUOTATION_CREATED,
            self::STATUS_QUOTATION_SENT,
            self::STATUS_PO_PENDING_ADMIN,
            self::STATUS_PO_PENDING_LEADER,
            self::STATUS_GOAL,
        ], true);
    }

    /**
     * Determine whether the user is allowed to reject a GOAL RFQ back to revision.
     */
    public function canRejectGoal(?User $user): bool
    {
        return $user !== null
            && ($user->isAdminOrAbove() || $user->isLeader())
            && $this->status === self::STATUS_GOAL;
    }

    public function getNormalizedPoFilePath(): ?string
    {
        if (empty($this->po_file_path)) {
            return null;
        }

        return str_starts_with($this->po_file_path, 'public/')
            ? substr($this->po_file_path, 7)
            : $this->po_file_path;
    }

    public function hasStoredPoFile(): bool
    {
        $path = $this->getNormalizedPoFilePath();

        return $path !== null && Storage::disk('public')->exists($path);
    }

    public function deleteStoredPoFile(): void
    {
        $path = $this->getNormalizedPoFilePath();
        if ($path !== null && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    public function items(): HasMany
    {
        return $this->hasMany(RfqItem::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(RfqPriceHistory::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function customerContact(): BelongsTo
    {
        return $this->belongsTo(CustomerContact::class);
    }

    public function sales(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_id')->withTrashed();
    }

    public function adminNoteAuthor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_note_by')->withTrashed();
    }

    public function poRejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'po_rejected_by')->withTrashed();
    }

    public function revisionAuthor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revision_by')->withTrashed();
    }

    public function getWhatsAppFormattedNote(): string
    {
        $customerName = null;
        if ($this->relationLoaded('customer') || static::$resolver !== null) {
            $customerName = $this->customer?->company_name ?? $this->customer?->name;
        }
        $customer = $customerName ?: ($this->customer_name ?? '-');
        $type = $this->type ?: 'Hardware';
        $note = trim(RfqNoteHelper::toWhatsApp($this->admin_note));

        $lines = [];
        $lines[] = "{$customer}, {$type}";
        $lines[] = "note:";
        if (!empty($note)) {
            $lines[] = $note;
        }
        if (!str_contains(strtolower($note), 'file sudah dimasukan ke folder sales')) {
            $lines[] = "file sudah dimasukan ke folder sales";
        }

        return implode("\n", $lines);
    }

    public static function generateRfqNumber(): string
    {
        $now = now();
        $ymd = $now->format('ymd'); // YYMMDD
        $year = $now->format('Y');

        // Cari urutan penawaran terakhir di tahun ini termasuk yang sudah dihapus (soft delete)
        // agar urutan tahunan untuk audit tetap konsisten dan tidak bentrok dengan unique constraint.
        $last = self::withTrashed()
            ->whereYear('created_at', $year)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first(['id', 'rfq_number']);

        // Reset urutan per tahun
        $next = 1;
        if ($last && !empty($last->rfq_number)) {
            if (preg_match('/-(\d+)$/', $last->rfq_number, $matches)) {
                $next = (int) $matches[1] + 1;
            } else {
                $next = max(1, (int) substr($last->rfq_number, -4) + 1);
            }
        }

        // Pastikan nomor belum terpakai (termasuk soft-deleted & commit concurrent terbaru)
        $candidate = $ymd . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        while (self::withTrashed()->where('rfq_number', $candidate)->lockForUpdate()->exists()) {
            $next++;
            $candidate = $ymd . '-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    public static function isDuplicateRfqNumberException(\Throwable $e): bool
    {
        if (!($e instanceof \Illuminate\Database\QueryException)) {
            return false;
        }

        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        $message = $e->getMessage();

        // MySQL Deadlock (1213)
        if ($driverCode === 1213) {
            return true;
        }

        // MySQL Duplicate Entry (1062) pada rfq_number
        if ($driverCode === 1062 && (str_contains($message, 'rfqs_rfq_number_unique') || str_contains($message, 'rfq_number'))) {
            return true;
        }

        // SQLite UNIQUE constraint failed pada rfqs.rfq_number
        if (str_contains($message, 'UNIQUE constraint failed: rfqs.rfq_number')) {
            return true;
        }

        return false;
    }

    public static function runWithUniqueNumberRetry(callable $callback, int $maxAttempts = 3): mixed
    {
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                return \Illuminate\Support\Facades\DB::transaction($callback);
            } catch (\Throwable $e) {
                if ($attempt < $maxAttempts && self::isDuplicateRfqNumberException($e)) {
                    continue;
                }

                throw $e;
            }
        }
    }

    public function getGrandTotalAttribute(): float
    {
        if ($this->type === 'Projek') {
            return (float) $this->customer_quotation_items->sum('row_total');
        }

        return (float) $this->items->filter(fn($item) => empty($item->parent_id))->sum(function($item) {
            return (float) ($item->qty * $item->price_after_margin);
        });
    }

    public function getDealTotalAttribute(): float
    {
        $po = $this->relationLoaded('purchaseOrders')
            ? ($this->purchaseOrders->firstWhere('status', PurchaseOrder::STATUS_GOAL) ?? $this->purchaseOrders->first())
            : $this->purchaseOrders()->latest('id')->first();

        if ($po && (in_array($po->status, [PurchaseOrder::STATUS_GOAL, 'Goal', 'goal', 'Approved', 'approved']) || $this->status === self::STATUS_GOAL)) {
            return (float) $po->effective_dpp;
        }

        return $this->grand_total;
    }

    public function getQuotationNumberAttribute(): string
    {
        $date = $this->rfq_date ? \Carbon\Carbon::parse($this->rfq_date) : ($this->created_at ?? now());
        $seq = '0001';
        if ($this->rfq_number && preg_match('/(\d+)$/', $this->rfq_number, $matches)) {
            $seq = str_pad($matches[1], 4, '0', STR_PAD_LEFT);
        } else {
            $seq = str_pad((string) ($this->id ?? 1), 4, '0', STR_PAD_LEFT);
        }

        $romanMonths = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI',
            7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'
        ];
        $romanMonth = $romanMonths[(int) $date->format('n')] ?? $date->format('m');
        $year = $date->format('Y');

        return 'Q' . $seq . '/PTI/' . $romanMonth . '/' . $year;
    }

    public function getResolvedCustomerAddressAttribute(): string
    {
        if ($this->customer) {
            return $this->customer->full_address;
        }

        return '';
    }

    public function setCustomerNameAttribute($value): void
    {
        $this->attributes['customer_name'] = Customer::formatTitleCase($value);
    }

    public function setNotesAttribute($value): void
    {
        $this->attributes['notes'] = RfqNoteHelper::sanitize($value);
    }

    public function setAdminNoteAttribute($value): void
    {
        $this->attributes['admin_note'] = RfqNoteHelper::sanitize($value);
    }

    public function getResolvedPicNameAttribute(): string
    {
        $name = $this->customerContact?->name;
        if (empty($name) && $this->customer) {
            $name = $this->customer->resolved_pic_name;
        }

        $clean = preg_replace('/^(up[\.\:\s]+)/i', '', trim($name ?? ''));
        return Customer::formatTitleCase($clean) ?: 'Bpk/Ibu';
    }

    public function getResolvedCustomerPhoneAttribute(): ?string
    {
        $raw = $this->customer?->phone 
            ?: ($this->customer?->office_phone 
            ?: ($this->customerContact?->office_phone 
            ?: ($this->customerContact?->phone 
            ?: ($this->customer?->primaryContact()?->phone 
            ?: ($this->customer?->primaryContact()?->office_phone 
            ?: ($this->customer?->cp_phone ?? null))))));

        if (!$raw) {
            return null;
        }

        $clean = preg_replace('/^(telp?[\.\:\s]+)/i', '', trim($raw));
        return !empty($clean) ? $clean : null;
    }

    public function getResolvedCompanyNameAttribute(): string
    {
        if ($this->customer) {
            return $this->customer->formal_company_name;
        }

        $raw = trim($this->customer_name ?? '');
        if ($raw === '') {
            return 'Pelanggan';
        }

        $detectedType = null;
        if (preg_match('/^PT\.?\s+/i', $raw) || preg_match('/\s*,\s*PT\.?$/i', $raw)) {
            $detectedType = 'PT';
        } elseif (preg_match('/^CV\.?\s+/i', $raw) || preg_match('/\s*,\s*CV\.?$/i', $raw)) {
            $detectedType = 'CV';
        } elseif (preg_match('/\s*,\s*Perorangan$/i', $raw)) {
            $detectedType = 'Perorangan';
        } elseif (preg_match('/\s*,\s*Pemerintah$/i', $raw)) {
            $detectedType = 'Pemerintah';
        }

        $clean = preg_replace('/^(PT\.?|CV\.?)\s+/i', '', $raw);
        $clean = preg_replace('/\s*,\s*(PT\.?|CV\.?|Perorangan|Pemerintah)$/i', '', $clean);
        $clean = Customer::formatTitleCase($clean) ?? 'Pelanggan';

        if ($detectedType === 'PT' || $detectedType === 'CV') {
            return $clean . ', ' . $detectedType;
        }

        return $clean;
    }

    public function calculateValidUntilDate($baseDate = null): \Carbon\Carbon
    {
        if ($baseDate) {
            $base = \Carbon\Carbon::parse($baseDate);
        } else {
            $raw = $this->rfq_date ?: ($this->created_at ?: now());
            $base = \Carbon\Carbon::parse($raw);
        }

        $days = (int) ($this->items->max('validity_days') ?: 3);
        if ($days <= 0 || $days === 7) {
            $days = 3;
        }

        return $base->copy()->addWeekdays($days);
    }

    public function getFormattedValidUntil($baseDate = null): string
    {
        return $this->calculateValidUntilDate($baseDate)->format('d M Y');
    }

    public function getValidUntilDateAttribute(): \Carbon\Carbon
    {
        return $this->calculateValidUntilDate();
    }

    public function getFormattedValidUntilAttribute(): string
    {
        return $this->valid_until_date->format('d M Y');
    }

    public function getCustomNotesAttribute(): array
    {
        return \App\Helpers\RfqNoteHelper::extractCustomNotes($this->notes);
    }

    // Koleksi item untuk dokumen resmi Quotation PDF dan Preview
    // Mengikuti format resmi penawaran:
    // Urutan 1: Seluruh item Hardware terurut di baris-baris teratas
    // Urutan 2: Seluruh item Material Support dirangkum menjadi 1 baris di tengah bertajuk Material Support
    // Urutan 3: Seluruh item Jasa Pemasangan, Mobdemob, MP, dan Akomodasi dirangkum 1 baris di paling bawah bertajuk Installation & Accommodation
    // Baris Note otomatis berada di baris terakhir tepat di bawah rincian pekerjaan jasa
    public function getCustomerQuotationItemsAttribute(): \Illuminate\Support\Collection
    {
        return $this->formatCustomerQuotationItems($this->items);
    }

    /**
     * Format koleksi RfqItem menjadi koleksi item resmi Quotation (PDF & Web Preview).
     * Mendukung item live dari database maupun model yang direkonstruksi dari snapshot JSON.
     *
     * @param \Illuminate\Support\Collection|array $itemsCollection
     * @return \Illuminate\Support\Collection
     */
    public function formatCustomerQuotationItems($itemsCollection): \Illuminate\Support\Collection
    {
        $items = $itemsCollection instanceof \Illuminate\Support\Collection ? $itemsCollection : collect($itemsCollection);
        if ($items->isEmpty()) {
            return collect();
        }

        $mapItem = function ($it, $extraTotal = 0) {
            $isBundle = $it->isBundle();
            $comps = $isBundle ? ($it->relationLoaded('components') ? $it->components : $it->components()->get()) : collect();

            if ($isBundle && $comps->isNotEmpty()) {
                $compSellingTotal = (float) $comps->sum(function ($c) {
                    $cPrice = (float) $c->price_after_margin;
                    $cQty = (float) ($c->qty ?: 1);
                    return $cPrice * $cQty;
                });
                $unitPrice = $compSellingTotal;

                // Filter hanya komponen yang dicentang tampil di penawaran klien
                $visibleComps = $comps->filter(function ($c) {
                    return $c->show_in_quotation !== false && $c->show_in_quotation !== 0 && $c->show_in_quotation !== '0';
                });

                $compList = $visibleComps->map(function ($c) {
                    $cQty = (int) $c->qty;
                    $prefix = $cQty > 1 ? "({$cQty}x) " : "";
                    return "- " . $prefix . $c->product_name;
                })->implode("\n");

                // Jika user sudah menulis deskripsi custom di textarea, hormati teks user sepenuhnya
                if (!empty(trim($it->description ?? ''))) {
                    $desc = trim($it->description);
                } else {
                    $desc = $compList;
                }
            } else {
                $unitPrice = (float) $it->price_after_margin;
                $desc = $it->description ?: $it->detail_item;
            }

            $qty = (float) $it->qty;
            $rowTotal = ($unitPrice * $qty) + $extraTotal;
            if ($extraTotal > 0 && $qty > 0) {
                $unitPrice = $rowTotal / $qty;
            }

            return (object) [
                'id' => $it->id,
                'qty' => $qty,
                'unit' => ucwords(strtolower(trim($it->unit ?: 'Unit'))),
                'product_name' => $it->product_name,
                'description' => $desc,
                'detail_item' => $it->detail_item,
                'unit_price' => $unitPrice,
                'row_total' => $rowTotal,
                'category' => $it->category,
                'is_absorbed' => $extraTotal > 0,
                'is_bundle' => $isBundle,
            ];
        };

        // Filter komponen anak dalam paket rakitan
        $nonComponents = $items->filter(fn($item) => !$item->isComponent());

        // Alur untuk RFQ tipe Projek:
        if ($this->type === 'Projek') {
            $hardwareItems = [];
            $materialItems = [];
            $jasaItems = [];

            foreach ($nonComponents as $item) {
                $normCat = RfqItem::normalizeCategory($item->category);
                $name = strtolower(trim($item->product_name ?? ''));

                if ($normCat === RfqItem::CATEGORY_HARDWARE) {
                    $hardwareItems[] = $item;
                } elseif ($normCat === RfqItem::CATEGORY_MATERIAL) {
                    $materialItems[] = $item;
                } elseif ($normCat === RfqItem::CATEGORY_JASA) {
                    $jasaItems[] = $item;
                } elseif ($item->isInternalLaborOrAccommodation()
                    || str_contains($name, 'installation')
                    || str_contains($name, 'instalasi')
                    || str_contains($name, 'jasa')
                    || str_contains($name, 'akomodasi')
                    || str_contains($name, 'mobdemob')
                    || str_contains($name, 'setting operasional')
                    || str_contains($name, 'testing & commissioning')) {
                    $jasaItems[] = $item;
                } elseif ($item->isMiscellaneousMaterial()
                    || str_contains($name, 'material')
                    || str_contains($name, 'cable')
                    || str_contains($name, 'kabel')
                    || str_contains($name, 'consumable')
                    || str_contains($name, 'roset')
                    || str_contains($name, 'panel')
                    || str_contains($name, 'pipa')
                    || str_contains($name, 'patch cord')
                    || str_contains($name, 'connector')) {
                    $materialItems[] = $item;
                } else {
                    $hardwareItems[] = $item;
                }
            }

            $output = [];

            // 1. HARDWARE ROWS: Tampilkan setiap item hardware terurut di atas
            foreach ($hardwareItems as $hw) {
                $output[] = $mapItem($hw, 0);
            }

            // 2. MATERIAL SUPPORT ROW: Rangkum seluruh item material menjadi 1 baris
            if (!empty($materialItems)) {
                $materialTotal = 0.0;
                $partNames = [];
                $customMaterialDesc = null;

                $hasMisc = false;
                foreach ($materialItems as $mat) {
                    $matRowTotal = (float) $mat->price_after_margin * (float) ($mat->qty ?: 1);
                    $materialTotal += $matRowTotal;
                    if ($mat->isMiscellaneousMaterial()) {
                        $hasMisc = true;
                        continue;
                    }
                    $pName = trim($mat->product_name ?? '');
                    if (!empty($pName) && strcasecmp($pName, 'Material Support') !== 0) {
                        $partNames[] = $pName;
                    }
                    $sDesc = trim($mat->description ?: $mat->detail_item ?: '');
                    if (!empty($sDesc) && empty($customMaterialDesc) && !str_contains(strtolower($sDesc), 'material pendukung & habis')) {
                        $customMaterialDesc = $sDesc;
                    }
                }

                if ($hasMisc) {
                    $consumableIdx = null;
                    foreach ($partNames as $idx => $p) {
                        if (stripos($p, 'consumable') !== false) {
                            $consumableIdx = $idx;
                            break;
                        }
                    }
                    if ($consumableIdx !== null) {
                        $partNames[$consumableIdx] = 'Consumable and Miscelanious Material';
                    } elseif (!in_array('Consumable and Miscelanious Material', $partNames)) {
                        $partNames[] = 'Consumable and Miscelanious Material';
                    }
                }

                if (count($partNames) > 1) {
                    $materialDesc = implode(', ', $partNames);
                } elseif (count($partNames) === 1) {
                    $materialDesc = $customMaterialDesc ?: $partNames[0];
                } else {
                    $materialDesc = $customMaterialDesc ?: 'Material pendukung instalasi dan aksesoris perkabelan.';
                }

                // Kalkulasi akhir Material Support: Mendukung input custom manual atau toggle ceiling
                $customMatTotal = $this->material_custom_total !== null ? (float) $this->material_custom_total : null;
                if ($customMatTotal !== null && $customMatTotal > 0) {
                    $materialTotal = $customMatTotal;
                } else {
                    $enableMatCeil = $this->enable_material_ceiling ?? true;
                    if ($enableMatCeil && $materialTotal > 0) {
                        $matStep = (float) ($this->material_ceiling_step ?? 500000);
                        if ($matStep > 0) {
                            $materialTotal = ceil($materialTotal / $matStep) * $matStep;
                        }
                    }
                }

                $customMaterialUnit = !empty($this->material_package_unit) ? trim($this->material_package_unit) : null;
                if (!empty($customMaterialUnit)) {
                    $materialUnit = $customMaterialUnit;
                } else {
                    $materialUnit = 'Lot';
                    foreach ($materialItems as $mat) {
                        $u = trim($mat->unit ?? '');
                        if (!empty($u) && strcasecmp($u, 'unit') !== 0) {
                            $materialUnit = $u;
                            break;
                        }
                    }
                    if (count($materialItems) === 1 && !empty(trim($materialItems[0]->unit ?? ''))) {
                        $materialUnit = trim($materialItems[0]->unit);
                    }
                }

                $output[] = (object) [
                    'id' => 'bundled-material',
                    'qty' => 1,
                    'unit' => $materialUnit,
                    'product_name' => 'Material Support',
                    'description' => $materialDesc,
                    'detail_item' => null,
                    'unit_price' => $materialTotal,
                    'row_total' => $materialTotal,
                    'category' => RfqItem::CATEGORY_MATERIAL,
                    'is_absorbed' => count($materialItems) > 1,
                    'is_bundle' => false,
                ];
            }

            // 3. JASA PEMASANGAN & AKOMODASI ROW: Rangkum seluruh jasa & mobdemob menjadi 1 baris di paling bawah
            if (!empty($jasaItems)) {
                $jasaTotal = 0.0;
                $collectedDescs = [];

                foreach ($jasaItems as $js) {
                    $jsRowTotal = (float) $js->price_after_margin * (float) ($js->qty ?: 1);
                    $jasaTotal += $jsRowTotal;

                    if (!$js->isInternalLaborOrAccommodation()) {
                        $sDesc = trim($js->description ?: $js->detail_item ?: '');
                        if (!empty($sDesc) && !in_array($sDesc, $collectedDescs)) {
                            $collectedDescs[] = $sDesc;
                        }
                    }
                }

                if (count($jasaItems) > 1) {
                    $jasaTitle = 'Installation & Accommodation';
                } else {
                    $singleJs = $jasaItems[0] ?? null;
                    $jasaTitle = (!$singleJs?->isInternalLaborOrAccommodation() && !empty($singleJs?->product_name))
                        ? trim($singleJs->product_name)
                        : 'Installation & Accommodation';
                }

                $desc = !empty($collectedDescs) 
                    ? implode("\n", $collectedDescs) 
                    : 'Jasa instalasi perangkat, penarikan kabel, konfigurasi sistem, dan pengetesan fungsi operasional.';

                // Kalkulasi akhir Jasa Pemasangan: Mendukung input custom manual atau toggle ceiling
                $customJasaTotal = $this->jasa_custom_total !== null ? (float) $this->jasa_custom_total : null;
                if ($customJasaTotal !== null && $customJasaTotal > 0) {
                    $jasaTotal = $customJasaTotal;
                } else {
                    $enableJasaCeil = $this->enable_jasa_ceiling ?? true;
                    if ($enableJasaCeil && $jasaTotal > 0) {
                        $jasaStep = (float) ($this->jasa_ceiling_step ?? 500000);
                        if ($jasaStep > 0) {
                            $jasaTotal = ceil($jasaTotal / $jasaStep) * $jasaStep;
                        }
                    }
                }

                $customJasaUnit = !empty($this->jasa_package_unit) ? trim($this->jasa_package_unit) : null;
                if (!empty($customJasaUnit)) {
                    $jasaUnit = $customJasaUnit;
                } else {
                    $jasaUnit = 'Lot';
                    // Cari dari item non-internal teknisi (jangan pernah bocorkan 'Hari'/'Jam' dari teknisi internal)
                    foreach ($jasaItems as $js) {
                        if (!$js->isInternalLaborOrAccommodation() && !empty(trim($js->unit ?? ''))) {
                            $u = trim($js->unit);
                            if (!in_array(strtolower($u), ['hari', 'day', 'jam', 'hour', 'mandays', 'man-days', 'unit'])) {
                                $jasaUnit = $u;
                                break;
                            }
                        }
                    }
                    if (count($jasaItems) === 1 && !empty(trim($jasaItems[0]->unit ?? '')) && !in_array(strtolower(trim($jasaItems[0]->unit)), ['hari', 'day', 'jam', 'hour', 'mandays', 'man-days'])) {
                        $jasaUnit = trim($jasaItems[0]->unit);
                    }
                }

                $output[] = (object) [
                    'id' => 'bundled-jasa',
                    'qty' => 1,
                    'unit' => $jasaUnit,
                    'product_name' => $jasaTitle,
                    'description' => $desc,
                    'detail_item' => null,
                    'unit_price' => $jasaTotal,
                    'row_total' => $jasaTotal,
                    'category' => RfqItem::CATEGORY_JASA,
                    'is_absorbed' => count($jasaItems) > 1,
                    'is_bundle' => false,
                ];
            }

            return collect($output);
        }

        // Alur untuk RFQ tipe Non Projek:
        // Urutkan kategori secara konsisten: Hardware -> Material Support -> Jasa Pemasangan.
        // Item internal diserap ke item penampung agar penawaran rapi.
        $visibleHardware = [];
        $visibleMaterial = [];
        $visibleJasa = [];
        $internalLaborTotal = 0.0;
        $internalMiscTotal = 0.0;

        foreach ($nonComponents as $item) {
            if ($item->isInternalLaborOrAccommodation()) {
                $unitPrice = (float) $item->price_after_margin;
                $rowTotal = $unitPrice * (float) $item->qty;
                $internalLaborTotal += $rowTotal;
            } elseif ($item->isMiscellaneousMaterial()) {
                $unitPrice = (float) $item->price_after_margin;
                $rowTotal = $unitPrice * (float) $item->qty;
                $internalMiscTotal += $rowTotal;
            } else {
                $normCat = RfqItem::normalizeCategory($item->category);
                $name = strtolower(trim($item->product_name ?? ''));

                if ($normCat === RfqItem::CATEGORY_JASA || str_contains($name, 'jasa') || str_contains($name, 'instalasi')) {
                    $visibleJasa[] = $item;
                } elseif ($normCat === RfqItem::CATEGORY_MATERIAL || str_contains($name, 'material') || str_contains($name, 'kabel')) {
                    $visibleMaterial[] = $item;
                } else {
                    $visibleHardware[] = $item;
                }
            }
        }

        $orderedVisible = array_merge($visibleHardware, $visibleMaterial, $visibleJasa);

        if (empty($orderedVisible)) {
            return collect();
        }

        $extraMap = array_fill(0, count($orderedVisible), 0.0);

        if ($internalMiscTotal > 0) {
            $matIdx = null;
            foreach ($orderedVisible as $idx => $it) {
                $normCat = RfqItem::normalizeCategory($it->category);
                if ($normCat === RfqItem::CATEGORY_MATERIAL) {
                    $matIdx = $idx;
                    break;
                }
            }
            if ($matIdx !== null) {
                $extraMap[$matIdx] += $internalMiscTotal;
            } else {
                $extraMap[0] += $internalMiscTotal;
            }
        }

        if ($internalLaborTotal > 0) {
            $jasaIdx = null;
            foreach ($orderedVisible as $idx => $it) {
                $normCat = RfqItem::normalizeCategory($it->category);
                if ($normCat === RfqItem::CATEGORY_JASA) {
                    $jasaIdx = $idx;
                    break;
                }
            }
            if ($jasaIdx !== null) {
                $extraMap[$jasaIdx] += $internalLaborTotal;
            } else {
                $extraMap[0] += $internalLaborTotal;
            }
        }

        $result = [];
        foreach ($orderedVisible as $idx => $it) {
            $extra = $extraMap[$idx] ?? 0.0;
            $result[] = $mapItem($it, $extra);
        }

        return collect($result);
    }

    /**
     * Rekonstruksi customer_quotation_items dari snapshot history_data
     *
     * @param array $historyData
     * @return \Illuminate\Support\Collection
     */
    public function getCustomerQuotationItemsFromSnapshot(array $historyData): \Illuminate\Support\Collection
    {
        if (empty($historyData)) {
            return collect();
        }

        $items = collect($historyData)->map(function ($itemArr) {
            $item = new \App\Models\RfqItem();
            $item->forceFill((array) $itemArr);
            // Cegah query lazy-load tidak disengaja ke tabel vendors
            $item->setRelation('vendor', null);
            return $item;
        });

        // Hubungkan komponen bundle anak ke parent
        $parents = $items->filter(fn($i) => empty($i->parent_id));
        foreach ($parents as $parent) {
            $components = $items->filter(fn($i) => !empty($i->parent_id) && (string)$i->parent_id === (string)$parent->id)->values();
            $parent->setRelation('components', $components);
        }

        return $this->formatCustomerQuotationItems($items);
    }
}
