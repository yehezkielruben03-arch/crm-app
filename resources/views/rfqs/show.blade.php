<x-app-layout>

    <style>
        /* ════════════════════════════════════════════════════════
           RFQ Detail — Item Grid
           Satu blueprint CSS Grid yang sama persis untuk header
           dan semua baris data → garis kolom sejajar dari atas
           ke bawah, tidak ada teks yang bertabrakan.
           ════════════════════════════════════════════════════════ */
        .rfq-grid { display: grid; width: 100%; min-width: 0; }

        /* Layout kolom data rfq: 
           Kolom 1: No (#) 36px
           Kolom 2: Nama & Deskripsi (fleksibel)
           Kolom 3: Qty & Satuan gabung (75px)
           Kolom 4: HPP & Estimasi Jual (fleksibel proporsional)
        */
        .rfq-grid--admin .rfq-grid__row { 
            grid-template-columns: 36px minmax(130px, 1.8fr) 75px minmax(180px, 1.4fr); 
        }
        .rfq-grid--sales-price .rfq-grid__row { 
            grid-template-columns: 36px minmax(140px, 1.8fr) 75px minmax(140px, 1.1fr); 
        }
        .rfq-grid--sales .rfq-grid__row { 
            grid-template-columns: 36px minmax(140px, 2fr) 85px; 
        }

        @media (max-width: 640px) {
            .rfq-grid--admin .rfq-grid__row,
            .rfq-grid--sales-price .rfq-grid__row {
                grid-template-columns: 28px minmax(110px, 1.4fr) 60px minmax(140px, 1.4fr);
            }
            .rfq-grid__cell {
                padding: 10px 8px;
            }
        }

        .rfq-grid__row {
            display: grid;
            align-items: start;                 /* rata atas: Qty/Satuan/status sejajar dengan Nama Produk */
            transition: background-color 0.15s ease;
        }
        .rfq-grid__row--zebra { background: #f8fafc; }
        .rfq-grid__row:hover { background: rgba(37,99,235,0.04); }

        .rfq-grid__cell {
            padding: 12px 14px;
            font-size: 0.8125rem;
            color: var(--text-secondary);
            border-bottom: 1px solid #e2e8f0;
            min-width: 0;
        }

        /* Header */
        .rfq-grid__row--head { background: #f8fafc; }
        .rfq-grid__row--head .rfq-grid__cell {
            padding: 12px 16px;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--text-muted);
        }

        /* Nomor urut & Qty */
        .rfq-grid__num { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; color: var(--text-muted); }

        /* Item Descriptions — bertumpuk vertikal: Nama bold di atas, spesifikasi muted di bawah */
        .rfq-grid__desc-block {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        .rfq-grid__name { font-weight: 600; color: var(--text-primary); white-space: pre-wrap; }

        /* Satuan */
        .rfq-grid__unit {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 6px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 0.75rem;
            color: var(--text-muted);
        }

        /* Deskripsi — anti jebol ke kolom sebelah */
        .rfq-grid__detail {
            font-size: 0.75rem;
            line-height: 1.5;
            color: var(--text-muted);
            white-space: pre-wrap;
            word-break: break-word;
            overflow-wrap: break-word;
        }
        .rfq-grid__desc {
            word-break: break-word;
            overflow-wrap: break-word;
            max-width: 100%;
            font-size: 0.75rem;
            line-height: 1.5;
            color: var(--text-muted);
            white-space: pre-wrap;
        }

        /* Kolom status admin — status di paling ujung kanan */
        .rfq-grid__status { justify-self: end; text-align: right; }
        .rfq-grid__hpp { display: block; font-size: 0.625rem; line-height: 1.5; color: var(--text-muted); }
        .rfq-grid__hpp-line b { font-weight: 600; color: var(--text-secondary); }
        .rte-editor ul, .mini-rich-editor ul, .rfq-rich-text ul {
            list-style-type: disc !important;
            padding-left: 1.25rem !important;
            margin: 0.25rem 0 !important;
        }
        .rte-editor ol, .mini-rich-editor ol, .rfq-rich-text ol {
            list-style-type: decimal !important;
            padding-left: 1.25rem !important;
            margin: 0.25rem 0 !important;
        }
        .rfq-grid__hpp-line--jual, .rfq-grid__hpp-line--jual b { color: var(--accent-blue); }
        .rfq-grid__badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            white-space: nowrap;
            font-size: 0.625rem;
            font-style: italic;
            padding: 2px 8px;
            border-radius: 9999px;
            background: rgba(234,179,8,0.08);
            color: #ca8a04;
            border: 1px solid rgba(234,179,8,0.20);
        }

        /* Pembatas sub-kategori — soft gray membentang penuh ke samping */
        .rfq-grid__group {
            background: #f1f5f9;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
        }
        .rfq-grid__group .rfq-grid__cell { grid-column: 1 / -1; }
        .rfq-grid__group .rfq-grid__group-label {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--text-secondary);
        }
        .rfq-grid__group-count { font-weight: 500; text-transform: none; letter-spacing: 0; color: var(--text-muted); }

        /* Footer total */
        .rfq-grid__foot { background: #f8fafc; }
        .rfq-grid__foot .rfq-grid__cell {
            grid-column: 1 / -1;
            text-align: right;
            font-size: 0.8125rem;
            font-weight: 600;
            color: var(--text-secondary);
            border-top: 2px solid #e2e8f0;
            border-bottom: none;
        }
        .rfq-grid__foot-total { font-weight: 700; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; color: var(--accent-blue); }

        /* Empty state */
        .rfq-grid__empty .rfq-grid__cell {
            grid-column: 1 / -1;
            text-align: center;
            padding: 40px 24px;
            color: var(--text-muted);
        }
    </style>

    {{-- Header --}}
    <div class="flex flex-col gap-4 mb-6 sm:flex-row sm:items-start sm:justify-between animate-in" style="animation-delay: 0.05s;">
        <div class="flex items-center gap-3">
            <a href="{{ route('rfq.index') }}"
               class="p-2 rounded-lg transition-colors"
               style="color: var(--text-muted);"
               onmouseenter="this.style.background='#f8fafc'"
               onmouseleave="this.style.background=''">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-bold font-mono" style="color: var(--text-primary);">{{ $rfq->rfq_number }}</h1>
                    @if($rfq->priority === 'Urgent' || $rfq->priority === 'High Priority')
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full" style="background: rgba(239,68,68,0.1); color: var(--accent-rose); border: 1px solid rgba(239,68,68,0.2);">{{ $rfq->priority }}</span>
                    @elseif($rfq->priority)
                        <span class="px-2 py-0.5 text-[10px] font-medium rounded-full" style="background: rgba(148,163,184,0.1); color: var(--text-secondary); border: 1px solid rgba(148,163,184,0.2);">{{ $rfq->priority }}</span>
                    @endif
                </div>
                <p class="text-sm mt-0.5" style="color: var(--text-muted);">{{ $rfq->customer_name }}</p>
            </div>
        </div>

        <div class="flex gap-2">
            @if($rfq->canBeEdited() && (auth()->user()->hasPermission('CRUD') || auth()->user()->isSales()))
                <a href="{{ route('rfq.edit', $rfq) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white rounded-xl transition-all hover:-translate-y-0.5"
                   style="background: linear-gradient(135deg, var(--accent-blue), #1d4ed8); box-shadow: 0 4px 12px rgba(37,99,235,0.30);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Edit RFQ
                </a>
            @endif

            @if((auth()->user()->isAdminOrAbove() || auth()->user()->isLeader()) && !in_array($rfq->status, [\App\Models\Rfq::STATUS_GOAL, \App\Models\Rfq::STATUS_PO_PENDING_ADMIN, \App\Models\Rfq::STATUS_PO_PENDING_LEADER]))
                <a href="{{ route('rfq.price_form', $rfq) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white rounded-xl transition-all hover:-translate-y-0.5"
                   style="background: linear-gradient(135deg, #059669, #0d9488); box-shadow: 0 4px 12px rgba(5,150,105,0.30);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    {{ $rfq->isPendingAdmin() ? 'Input HPP / Kalkulasi Harga' : 'Edit HPP / Sesuaikan Harga' }}
                </a>
            @endif

            @if(config('app.enable_crm_chat', env('ENABLE_CRM_CHAT', false)))
                <div x-data="{ openShareChatModal: false }" class="inline">
                    <button type="button" @click="openShareChatModal = true"
                        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-xl transition border border-indigo-200 cursor-pointer shadow-xs"
                        title="Kirim pemberitahuan RFQ ke saluran Chat Sales">
                        <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                        </svg>
                        Kirim ke Chat
                    </button>

                    <!-- Modal Kirim Catatan ke Chat Sales -->
                    <div x-show="openShareChatModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
                        <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden text-left" @click.away="openShareChatModal = false">
                            <div class="p-4 bg-indigo-900 text-white flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-indigo-700 flex items-center justify-center text-white">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-xs font-bold uppercase tracking-wider">Bagikan ke Saluran Chat Tim</h3>
                                        <p class="text-[11px] text-indigo-200">Saluran Sales: <strong>{{ $rfq->sales?->name ?? $rfq->sales_name }}</strong></p>
                                    </div>
                                </div>
                                <button type="button" @click="openShareChatModal = false" class="text-indigo-300 hover:text-white text-lg">&times;</button>
                            </div>

                            <form action="{{ route('chat.share_rfq', $rfq) }}" method="POST" class="p-5 space-y-4">
                                @csrf
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                                    <div class="flex items-center justify-between">
                                        <span class="font-bold text-slate-800">{{ $rfq->rfq_number }}</span>
                                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-md bg-white border border-slate-200 text-indigo-700">{{ $rfq->status }}</span>
                                    </div>
                                    <p class="text-slate-600 truncate">{{ $rfq->customer_name }}</p>
                                    @if($rfq->grand_total)
                                        <p class="text-[11px] text-slate-500">Nilai: <strong class="text-slate-900">Rp {{ number_format($rfq->grand_total, 0, ',', '.') }}</strong></p>
                                    @endif
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Pesan / Catatan untuk Tim Sales:</label>
                                    <textarea name="notes" rows="3"
                                        class="w-full text-xs p-3 bg-slate-50 border border-slate-300 rounded-xl focus:border-indigo-500 focus:bg-white focus:outline-none transition leading-relaxed"
                                        placeholder="Tulis pesan atau instruksi untuk sales...">Penawaran {{ $rfq->rfq_number }} ({{ $rfq->customer_name }}) sudah di-ACC Leader dan siap dikirim ke klien.</textarea>
                                    <p class="text-[10px] text-slate-400 mt-1">Kartu penawaran ini akan langsung muncul di saluran koordinasi Sales {{ $rfq->sales?->name ?? $rfq->sales_name }} beserta link download PDF & detail RFQ.</p>
                                </div>

                                <div class="pt-2 border-t border-slate-100 flex items-center justify-end gap-2">
                                    <button type="button" @click="openShareChatModal = false" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                                        Batal
                                    </button>
                                    <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-xl transition shadow-xs flex items-center gap-1.5 cursor-pointer">
                                        <span>Kirim ke Chat</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                                        </svg>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            @php
                $canDeleteShowRfq = (auth()->user()->isAdminOrAbove() || auth()->user()->isLeader() || auth()->user()->hasPermission('CRUD'))
                    ? !in_array($rfq->status, [\App\Models\Rfq::STATUS_GOAL, \App\Models\Rfq::STATUS_PO_PENDING_ADMIN, \App\Models\Rfq::STATUS_PO_PENDING_LEADER])
                    : ($rfq->isPendingAdmin() && $rfq->sales_id === auth()->id());
            @endphp
            @if($canDeleteShowRfq)
                <form action="{{ route('rfq.destroy', $rfq) }}" method="POST" class="inline" onsubmit="return confirm('Hapus RFQ {{ $rfq->rfq_number }}? Data ini akan dihapus dari transaksi berjalan.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-xl transition border border-rose-200 cursor-pointer"
                        title="Hapus RFQ">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Hapus RFQ
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        {{-- Kiri: Detail Utama & Items --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- Info RFQ --}}
            <div class="card p-6 animate-in" style="animation-delay: 0.1s;">
                <h2 class="text-sm font-semibold mb-4 pb-3" style="color: var(--text-secondary); border-bottom: 1px solid #e2e8f0;">
                    Informasi RFQ
                </h2>
                <dl class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs mb-0.5" style="color: var(--text-muted);">Customer</dt>
                        <dd class="text-sm font-semibold" style="color: var(--text-primary);">{{ $rfq->customer_name }}</dd>
                        @if($rfq->customer_code)
                        <code class="text-[10px] px-1.5 py-0.5 rounded mt-0.5 inline-block" style="background: rgba(37,99,235,0.06); color: var(--accent-blue);">{{ $rfq->customer_code }}</code>
                        @endif
                    </div>
                    <div>
                        <dt class="text-xs mb-0.5" style="color: var(--text-muted);">Sales Marketing</dt>
                        <dd class="text-sm font-medium" style="color: var(--text-secondary);">{{ $rfq->sales_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs mb-0.5" style="color: var(--text-muted);">Tanggal RFQ</dt>
                        <dd class="text-sm" style="color: var(--text-secondary);">{{ $rfq->rfq_date?->format('d M Y') ?? '-' }}</dd>
                    </div>
                </dl>

                @if($rfq->notes)
                <div class="mt-4 pt-4" style="border-top: 1px solid #e2e8f0;">
                    <dt class="text-xs mb-1" style="color: var(--text-muted);">Catatan</dt>
                    <dd class="text-sm" style="color: var(--text-secondary);">{!! \App\Helpers\RfqNoteHelper::renderHtml($rfq->notes) !!}</dd>
                </div>
                @endif

                @if($rfq->revision_notes && $rfq->status !== \App\Models\Rfq::STATUS_CANCELLED)
                <div class="mt-4 p-4 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 shadow-sm animate-in">
                    <div class="flex flex-wrap items-center gap-2 font-bold text-sm text-amber-900 mb-1">
                        <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Catatan Revisi{{ $rfq->revisionAuthor ? ' dari ' . $rfq->revisionAuthor->name . ' (' . ($rfq->revisionAuthor->crm_title ?? $rfq->revisionAuthor->role ?? 'User') . ')' : '' }}:</span>
                        @if($rfq->revision_at)
                            <span class="text-xs font-normal text-amber-700/80">&bull; {{ $rfq->revision_at->format('d M Y, H:i') }}</span>
                        @endif
                    </div>
                    <p class="text-xs text-amber-800 leading-relaxed font-medium pl-7">{{ $rfq->revision_notes }}</p>
                </div>
                @endif

                @if($rfq->status === \App\Models\Rfq::STATUS_CANCELLED)
                <div class="mt-4 p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 shadow-sm animate-in">
                    <div class="flex flex-wrap items-center gap-2 font-bold text-sm text-rose-900 mb-1">
                        <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>RFQ Ditolak / Dibatalkan{{ $rfq->revisionAuthor ? ' oleh ' . $rfq->revisionAuthor->name . ' (' . ($rfq->revisionAuthor->crm_title ?? $rfq->revisionAuthor->role ?? 'Leader') . ')' : '' }}:</span>
                        @if($rfq->revision_at)
                            <span class="text-xs font-normal text-rose-700/80">&bull; {{ $rfq->revision_at->format('d M Y, H:i') }}</span>
                        @endif
                    </div>
                    <p class="text-xs text-rose-800 leading-relaxed font-medium pl-7">{{ $rfq->revision_notes ?: 'RFQ ini telah resmi ditolak dan dibatalkan.' }}</p>
                </div>
                @endif
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 mt-4 pt-4" style="border-top: 1px solid #e2e8f0;">
                    <div>
                        <dt class="text-xs mb-0.5" style="color: var(--text-muted);">Tipe RFQ</dt>
                        <dd class="text-sm font-medium" style="color: var(--text-secondary);">{{ $rfq->type ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs mb-0.5" style="color: var(--text-muted);">Tgl. Dibutuhkan</dt>
                        <dd class="text-sm" style="color: var(--text-secondary);">{{ $rfq->need_date?->format('d M Y') ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs mb-0.5" style="color: var(--text-muted);">PIC Tujuan</dt>
                        <dd class="text-sm" style="color: var(--text-secondary);">{{ $rfq->customerContact?->name ?? '-' }} ({{ $rfq->customerContact?->position ?? '-' }})</dd>
                    </div>
                </div>
            </div>

            {{-- Catatan Admin ke Sales (Internal Notice) --}}
            <div x-data="{
                openAdminNoteModal: false,
                copiedToast: false,
                noteText: {{ json_encode($rfq->admin_note ?? '') }},
                customerName: {{ json_encode($rfq->customer?->company_name ?? $rfq->customer?->name ?? $rfq->customer_name ?? '-') }},
                rfqType: {{ json_encode($rfq->type ?: 'Hardware') }},
                get waText() {
                    let lines = [];
                    lines.push(this.customerName + ', ' + this.rfqType);
                    lines.push('note:');
                    let convertedNote = typeof htmlToWhatsApp === 'function' ? htmlToWhatsApp(this.noteText || '') : (typeof window !== 'undefined' && typeof window.htmlToWhatsApp === 'function' ? window.htmlToWhatsApp(this.noteText || '') : (this.noteText || ''));
                    if (convertedNote && convertedNote.trim()) {
                        lines.push(convertedNote.trim());
                    }
                    if (!convertedNote.toLowerCase().includes('file sudah dimasukan ke folder sales')) {
                        lines.push('file sudah dimasukan ke folder sales');
                    }
                    return lines.join('\n');
                },
                copyWhatsApp() {
                    const text = this.waText;
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(text).then(() => {
                            this.showToast();
                        }).catch(() => {
                            this.fallbackCopy(text);
                        });
                    } else {
                        this.fallbackCopy(text);
                    }
                },
                fallbackCopy(text) {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.focus();
                    ta.select();
                    try {
                        document.execCommand('copy');
                        this.showToast();
                    } catch (e) {
                        alert('Gagal menyalin format WhatsApp.');
                    }
                    document.body.removeChild(ta);
                },
                showToast() {
                    this.copiedToast = true;
                    setTimeout(() => { this.copiedToast = false; }, 2500);
                },
                insertSnippet(snippet) {
                    const ta = document.getElementById('admin-note-modal-textarea');
                    const editor = this.$refs.modalEditor;
                    const val = (this.noteText || '').trim();
                    this.noteText = val === '' ? snippet : val + '\n' + snippet;
                    if (editor) {
                        editor.innerHTML = this.noteText.includes('<') ? this.noteText : this.noteText.replace(/\n/g, '<br>');
                    }
                    if (ta) ta.value = this.noteText;
                    this.$nextTick(() => { if (editor) editor.focus(); else if (ta) ta.focus(); });
                }
            }">

                @if(!empty($rfq->admin_note))
                {{-- Prominent Card: Catatan Ada --}}
                <div class="card p-5 border-2 border-amber-300/80 bg-gradient-to-br from-amber-50/70 via-white to-amber-50/20 shadow-xs animate-in">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-amber-200/80">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center font-bold shadow-xs flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                                </svg>
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-bold text-slate-900 tracking-tight">Catatan Admin ke Sales</h3>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-800 bg-amber-100 px-2 py-0.5 rounded-full border border-amber-300">
                                        <svg class="w-3 h-3 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                        Internal Notice
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5 flex flex-wrap items-center gap-1.5">
                                    <span>Ditulis oleh <strong class="text-slate-700">{{ $rfq->adminNoteAuthor?->name ?? 'Admin' }}</strong></span>
                                    @if($rfq->admin_note_updated_at)
                                        <span class="text-slate-300">&bull;</span>
                                        <span>{{ $rfq->admin_note_updated_at->format('d M Y, H:i') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Action Buttons --}}
                        <div class="flex items-center gap-2 self-start sm:self-center">
                            {{-- Salin Format WA Button --}}
                            <button type="button" 
                                    @click="copyWhatsApp()" 
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-800 bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 rounded-xl transition shadow-2xs hover:shadow-xs active:scale-95 cursor-pointer"
                                    title="Salin teks lengkap siap kirim ke WhatsApp Sales/Klien">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"/>
                                </svg>
                                <span>Salin Format WA</span>
                            </button>

                            {{-- Edit Button (Admin & Leader Only) --}}
                            @if(auth()->user()->isAdminOrAbove() || auth()->user()->isLeader())
                            <button type="button" 
                                    @click="openAdminNoteModal = true; $nextTick(() => { if ($refs.modalEditor) $refs.modalEditor.innerHTML = (noteText && (noteText.includes('<') ? noteText : noteText.replace(/\n/g, '<br>'))) || ''; })" 
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl transition shadow-2xs active:scale-95 cursor-pointer"
                                    title="Edit atau tambahkan catatan internal ini langsung tanpa mengubah harga HPP">
                                <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                </svg>
                                <span>Edit Catatan</span>
                            </button>
                            @endif
                        </div>
                    </div>

                    {{-- Isi Catatan --}}
                    <div class="mt-3 p-3.5 rounded-xl bg-white border border-amber-200 text-xs text-slate-800 leading-relaxed shadow-2xs">
                        {!! \App\Helpers\RfqNoteHelper::renderHtml($rfq->admin_note) !!}
                    </div>
                </div>
                @elseif(auth()->user()->isAdminOrAbove() || auth()->user()->isLeader())
                {{-- Prompt Card untuk Admin/Leader jika belum ada note --}}
                <div class="p-4 rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 hover:bg-slate-50 transition flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-slate-200 text-slate-600 flex items-center justify-center font-bold flex-shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-800 block">Catatan untuk Sales (Internal Notice)</span>
                            <span class="text-[11px] text-slate-500">Belum ada catatan pergantian spek / discontinue untuk Sales.</span>
                        </div>
                    </div>
                    <button type="button" 
                            @click="openAdminNoteModal = true; $nextTick(() => { if ($refs.modalEditor) $refs.modalEditor.innerHTML = (noteText && (noteText.includes('<') ? noteText : noteText.replace(/\n/g, '<br>'))) || ''; })"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 rounded-xl transition shadow-2xs active:scale-95 cursor-pointer flex-shrink-0">
                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>+ Tambah Catatan</span>
                    </button>
                </div>
                @endif

                {{-- Floating Clipboard Toast --}}
                <div x-show="copiedToast" 
                     x-cloak
                     x-transition:enter="transition ease-out duration-300"
                     x-transition:enter-start="opacity-0 transform translate-y-2"
                     x-transition:enter-end="opacity-100 transform translate-y-0"
                     x-transition:leave="transition ease-in duration-200"
                     x-transition:leave-start="opacity-100 transform translate-y-0"
                     x-transition:leave-end="opacity-0 transform translate-y-2"
                     class="fixed bottom-6 right-6 z-50 flex items-center gap-2.5 px-4 py-3 rounded-xl bg-slate-900 text-white text-xs font-semibold shadow-2xl border border-slate-700">
                    <span class="w-5 h-5 rounded-full bg-emerald-500 text-slate-950 flex items-center justify-center font-bold text-xs">✓</span>
                    <span>Format WhatsApp berhasil disalin ke clipboard!</span>
                </div>

                {{-- Modal Edit Catatan Admin ke Sales --}}
                @if(auth()->user()->isAdminOrAbove() || auth()->user()->isLeader())
                <div x-show="openAdminNoteModal" 
                     x-cloak 
                     class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
                     @keydown.escape.window="openAdminNoteModal = false">
                    <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden" 
                         @click.away="openAdminNoteModal = false">
                        
                        {{-- Modal Header --}}
                        <div class="px-6 py-4 bg-slate-900 text-white flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-amber-500 text-white flex items-center justify-center font-bold">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-white flex items-center gap-2">
                                        <span>Edit Catatan untuk Sales</span>
                                        <span class="text-[10px] bg-amber-400/20 text-amber-300 border border-amber-400/40 px-2 py-0.5 rounded-full font-semibold">Internal Only</span>
                                    </h3>
                                    <p class="text-[11px] text-slate-400">{{ $rfq->rfq_number }} &bull; {{ $rfq->customer_name }}</p>
                                </div>
                            </div>
                            <button type="button" 
                                    @click="openAdminNoteModal = false" 
                                    class="text-slate-400 hover:text-white p-1 rounded-lg hover:bg-slate-800 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        {{-- Modal Form --}}
                        <form action="{{ route('rfq.update_admin_note', $rfq) }}" method="POST" class="p-6 space-y-4">
                            @csrf
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Catatan ini hanya terlihat oleh Sales dan Admin di CRM, dan <strong>tidak akan dicetak</strong> pada PDF penawaran klien. Perubahan catatan dapat disimpan langsung tanpa menghitung ulang HPP.
                            </p>

                            {{-- Quick Snippet Helper Buttons --}}
                            <div>
                                <span class="text-[11px] font-bold text-slate-600 mb-1.5 block">Sisipkan Template Cepat:</span>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" 
                                            @click="insertSnippet('· [Nama Barang] > Discontinue / EOL, diganti type [Type Baru]')"
                                            class="px-2.5 py-1 text-xs font-semibold bg-slate-50 hover:bg-amber-50 text-slate-700 hover:text-amber-900 border border-slate-200 hover:border-amber-300 rounded-lg shadow-2xs transition active:scale-95 cursor-pointer">
                                        + Discontinue / EOL
                                    </button>
                                    <button type="button" 
                                            @click="insertSnippet('· [Nama Barang] > Spek berbeda: [Rincian perubahan]')"
                                            class="px-2.5 py-1 text-xs font-semibold bg-slate-50 hover:bg-amber-50 text-slate-700 hover:text-amber-900 border border-slate-200 hover:border-amber-300 rounded-lg shadow-2xs transition active:scale-95 cursor-pointer">
                                        + Spek Pengganti
                                    </button>
                                    <button type="button" 
                                            @click="insertSnippet('· [Nama Barang] > Info lisensi/stok: [Rincian stok/durasi minimal]')"
                                            class="px-2.5 py-1 text-xs font-semibold bg-slate-50 hover:bg-amber-50 text-slate-700 hover:text-amber-900 border border-slate-200 hover:border-amber-300 rounded-lg shadow-2xs transition active:scale-95 cursor-pointer">
                                        + Info Lisensi/Stok
                                    </button>
                                    <button type="button" 
                                            @click="insertSnippet('· [Nama Barang] > Harga penawaran sudah include komisi [Nominal / Rincian]')"
                                            class="px-2.5 py-1 text-xs font-semibold bg-slate-50 hover:bg-amber-50 text-slate-700 hover:text-amber-900 border border-slate-200 hover:border-amber-300 rounded-lg shadow-2xs transition active:scale-95 cursor-pointer">
                                        + Include Komisi
                                    </button>
                                    <button type="button" 
                                            @click="insertSnippet('file sudah dimasukan ke folder sales')"
                                            class="px-2.5 py-1 text-xs font-semibold bg-slate-50 hover:bg-amber-50 text-slate-700 hover:text-amber-900 border border-slate-200 hover:border-amber-300 rounded-lg shadow-2xs transition active:scale-95 cursor-pointer">
                                        + File dimasukan ke folder sales
                                    </button>
                                </div>
                            </div>

                            {{-- Textarea with Mini Toolbar & Contenteditable --}}
                            <div class="mini-rich-editor-wrapper mini-rich-wrapper" id="modal-rte-admin-note">
                                <label for="admin-note-modal-textarea" class="text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                                    <span>Isi Catatan Internal:</span>
                                    <span class="inline-flex items-center gap-0.5 bg-slate-100 rounded-lg p-0.5 border border-slate-200">
                                        <button type="button" onmousedown="event.preventDefault()" onclick="document.execCommand('bold', false, null); $refs.modalEditor.dispatchEvent(new Event('input'))" class="rte-btn px-2 py-0.5 text-xs font-bold text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="bold" title="Bold">B</button>
                                        <button type="button" onmousedown="event.preventDefault()" onclick="document.execCommand('italic', false, null); $refs.modalEditor.dispatchEvent(new Event('input'))" class="rte-btn px-2 py-0.5 text-xs italic font-serif text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="italic" title="Italic">I</button>
                                        <button type="button" onmousedown="event.preventDefault()" onclick="document.execCommand('underline', false, null); $refs.modalEditor.dispatchEvent(new Event('input'))" class="rte-btn px-2 py-0.5 text-xs underline text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="underline" title="Underline">U</button>
                                        <button type="button" onmousedown="event.preventDefault()" onclick="document.execCommand('strikeThrough', false, null); $refs.modalEditor.dispatchEvent(new Event('input'))" class="rte-btn px-2 py-0.5 text-xs line-through text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="strikeThrough" title="Strikethrough">S</button>
                                        <div class="relative inline-flex items-center" x-data="{ openColor: false, activeColor: '#dc2626' }">
                                            <button type="button" 
                                                    onmousedown="event.preventDefault()" 
                                                    @click="openColor = !openColor" 
                                                    class="rte-btn px-2 py-0.5 text-xs font-bold text-slate-700 hover:bg-white rounded transition cursor-pointer flex flex-col items-center justify-center leading-none" 
                                                    title="Warna Teks">
                                                <span class="font-bold">A</span>
                                                <span class="w-3 h-[2px] rounded-full mt-0.5" :style="{ backgroundColor: activeColor }"></span>
                                            </button>
                                            <div x-show="openColor" 
                                                 @click.outside="openColor = false" 
                                                 x-cloak
                                                 class="absolute z-50 top-full right-0 sm:left-0 sm:right-auto mt-1 bg-white border border-slate-200 rounded-xl shadow-lg p-2 flex items-center gap-1.5">
                                                <button type="button" onmousedown="event.preventDefault()" @click="activeColor = '#0f172a'; $refs.modalEditor.focus(); document.execCommand('styleWithCSS', false, true); document.execCommand('foreColor', false, '#0f172a'); $refs.modalEditor.dispatchEvent(new Event('input')); openColor = false" class="w-4 h-4 rounded-full bg-slate-900 border border-slate-300 hover:scale-110 transition cursor-pointer" title="Hitam (Default)"></button>
                                                <button type="button" onmousedown="event.preventDefault()" @click="activeColor = '#dc2626'; $refs.modalEditor.focus(); document.execCommand('styleWithCSS', false, true); document.execCommand('foreColor', false, '#dc2626'); $refs.modalEditor.dispatchEvent(new Event('input')); openColor = false" class="w-4 h-4 rounded-full bg-red-600 border border-red-300 hover:scale-110 transition cursor-pointer" title="Merah"></button>
                                                <button type="button" onmousedown="event.preventDefault()" @click="activeColor = '#2563eb'; $refs.modalEditor.focus(); document.execCommand('styleWithCSS', false, true); document.execCommand('foreColor', false, '#2563eb'); $refs.modalEditor.dispatchEvent(new Event('input')); openColor = false" class="w-4 h-4 rounded-full bg-blue-600 border border-blue-300 hover:scale-110 transition cursor-pointer" title="Biru"></button>
                                                <button type="button" onmousedown="event.preventDefault()" @click="activeColor = '#16a34a'; $refs.modalEditor.focus(); document.execCommand('styleWithCSS', false, true); document.execCommand('foreColor', false, '#16a34a'); $refs.modalEditor.dispatchEvent(new Event('input')); openColor = false" class="w-4 h-4 rounded-full bg-emerald-600 border border-emerald-300 hover:scale-110 transition cursor-pointer" title="Hijau"></button>
                                                <button type="button" onmousedown="event.preventDefault()" @click="activeColor = '#d97706'; $refs.modalEditor.focus(); document.execCommand('styleWithCSS', false, true); document.execCommand('foreColor', false, '#d97706'); $refs.modalEditor.dispatchEvent(new Event('input')); openColor = false" class="w-4 h-4 rounded-full bg-amber-500 border border-amber-300 hover:scale-110 transition cursor-pointer" title="Oranye / Amber"></button>
                                                <button type="button" onmousedown="event.preventDefault()" @click="activeColor = '#9333ea'; $refs.modalEditor.focus(); document.execCommand('styleWithCSS', false, true); document.execCommand('foreColor', false, '#9333ea'); $refs.modalEditor.dispatchEvent(new Event('input')); openColor = false" class="w-4 h-4 rounded-full bg-purple-600 border border-purple-300 hover:scale-110 transition cursor-pointer" title="Ungu"></button>
                                                <label class="w-4 h-4 rounded-full border border-slate-300 cursor-pointer overflow-hidden relative flex items-center justify-center bg-gradient-to-tr from-rose-500 via-amber-400 to-blue-500 hover:scale-110 transition" title="Pilih Warna Custom">
                                                    <input type="color" @input="activeColor = $el.value; $refs.modalEditor.focus(); document.execCommand('styleWithCSS', false, true); document.execCommand('foreColor', false, $el.value); $refs.modalEditor.dispatchEvent(new Event('input'))" @change="openColor = false" class="absolute opacity-0 w-0 h-0 pointer-events-none" value="#dc2626">
                                                </label>
                                            </div>
                                        </div>
                                        <button type="button" onmousedown="event.preventDefault()" onclick="document.execCommand('insertUnorderedList', false, null); $refs.modalEditor.dispatchEvent(new Event('input'))" class="rte-btn px-2 py-0.5 text-xs text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="insertUnorderedList" title="Bullet List">&bull;</button>
                                        <button type="button" onmousedown="event.preventDefault()" onclick="document.execCommand('insertOrderedList', false, null); $refs.modalEditor.dispatchEvent(new Event('input'))" class="rte-btn px-2 py-0.5 text-xs text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="insertOrderedList" title="Numbered List">1.</button>
                                    </span>
                                </label>
                                <div contenteditable="true"
                                     x-ref="modalEditor"
                                     @input="noteText = $el.innerHTML; document.getElementById('admin-note-modal-textarea').value = noteText"
                                     class="rte-editor mini-rich-editor w-full text-xs font-mono text-slate-800 bg-white border border-slate-300 rounded-xl p-3 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition resize-y leading-relaxed min-h-[120px] overflow-auto">{!! \App\Helpers\RfqNoteHelper::renderHtml($rfq->admin_note) !!}</div>
                                <textarea name="admin_note" 
                                          id="admin-note-modal-textarea" 
                                          x-model="noteText"
                                          rows="5" 
                                          style="display:none;"
                                          class="hidden"
                                          placeholder="Tulis catatan per butir...">{{ $rfq->admin_note }}</textarea>
                            </div>

                            {{-- Live WA Preview Box --}}
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                                <div class="font-bold text-slate-600 mb-1 flex items-center justify-between">
                                    <span>Pratinjau Format WhatsApp Siap Salin:</span>
                                    <span class="text-[10px] text-emerald-600 font-semibold font-sans">Preview Otomatis</span>
                                </div>
                                <div class="bg-white p-2.5 rounded-lg border border-slate-200 font-mono text-[11px] text-slate-700 whitespace-pre-line leading-relaxed"
                                     x-text="waText"></div>
                            </div>

                            {{-- Modal Footer --}}
                            <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-slate-200">
                                <button type="button" 
                                        @click="openAdminNoteModal = false" 
                                        class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition cursor-pointer">
                                    Batal
                                </button>
                                <button type="submit" 
                                        class="inline-flex items-center gap-1.5 px-5 py-2 text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 active:scale-95 rounded-xl shadow-xs transition cursor-pointer">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Simpan Catatan</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                @endif
            </div>

            {{-- Item RFQ --}}
            <div class="card p-0 overflow-hidden animate-in" style="animation-delay: 0.15s;">
                @php
                    $topLevelItems = $rfq->items->filter(fn($it) => empty($it->parent_id));
                @endphp
                <div class="flex items-center justify-between px-6 py-4" style="border-bottom: 1px solid #e2e8f0;">
                    <div>
                        <h2 class="text-sm font-semibold" style="color: var(--text-secondary);">Detail Item</h2>
                        <p class="text-xs mt-0.5" style="color: var(--text-muted);">{{ $topLevelItems->count() }} item &mdash; {{ $rfq->type }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        @if((auth()->user()->isAdminOrAbove() || auth()->user()->isLeader()) && !in_array($rfq->status, [\App\Models\Rfq::STATUS_GOAL, \App\Models\Rfq::STATUS_PO_PENDING_ADMIN, \App\Models\Rfq::STATUS_PO_PENDING_LEADER]))
                        <a href="{{ route('rfq.price_form', $rfq) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white rounded-lg transition-all hover:opacity-90"
                           style="background: linear-gradient(135deg, #059669, #0d9488); box-shadow: 0 2px 6px rgba(5,150,105,0.25);">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Edit HPP
                        </a>
                        @endif
                        <span class="text-xs font-semibold px-3 py-1 rounded-full" style="background: rgba(37,99,235,0.08); color: var(--accent-blue); border: 1px solid rgba(37,99,235,0.15);">
                            {{ $topLevelItems->count() }} Item
                        </span>
                    </div>
                </div>

                @php
                    $isPriceVisibleToSales = in_array($rfq->status, [\App\Models\Rfq::STATUS_APPROVED, 'Quotation Created', 'Quotation Sent', \App\Models\Rfq::STATUS_PO_PENDING_ADMIN, \App\Models\Rfq::STATUS_PO_PENDING_LEADER, 'GOAL']);
                    $gridClass = auth()->user()->isAdminOrAbove() ? 'rfq-grid--admin' : ($isPriceVisibleToSales ? 'rfq-grid--sales-price' : 'rfq-grid--sales');
                @endphp
                <div class="overflow-x-auto">
                    <div class="rfq-grid {{ $gridClass }}">

                        {{-- HEADER — blueprint grid yang sama persis dengan baris data --}}
                        <div class="rfq-grid__row rfq-grid__row--head">
                            <span class="rfq-grid__cell text-center">#</span>
                            <span class="rfq-grid__cell">Item Descriptions</span>
                            <span class="rfq-grid__cell text-center">Qty / Satuan</span>
                            @if(auth()->user()->isAdminOrAbove())
                            <span class="rfq-grid__cell text-right">Kalkulasi HPP &amp; Jual</span>
                            @elseif($isPriceVisibleToSales)
                            <span class="rfq-grid__cell text-right">Harga Penawaran</span>
                            @endif
                        </div>

                        @if($rfq->type === 'Projek')
                            @php $rowNum = 1; @endphp
                            @forelse(\App\Models\RfqItem::groupProjects($rfq->items) as $group)
                                {{-- Pembatas sub-kategori soft gray (membentang penuh, romawi statis) --}}
                                <div class="rfq-grid__row rfq-grid__group">
                                    <span class="rfq-grid__cell rfq-grid__group-label">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M3 4a1 1 0 011-1h4a1 1 0 010 2H6.414l2.293 2.293a1 1 0 01-1.414 1.414L5 6.414V8a1 1 0 01-2 0V4zm9 1a1 1 0 010-2h4a1 1 0 011 1v4a1 1 0 01-2 0V6.414l-2.293 2.293a1 1 0 11-1.414-1.414L13.586 5H12zm-9 7a1 1 0 012 0v1.586l2.293-2.293a1 1 0 011.414 1.414L6.414 15H8a1 1 0 010 2H4a1 1 0 01-1-1v-4zm13-1a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 010-2h1.586l-2.293-2.293a1 1 0 011.414-1.414L17 13.586V12a1 1 0 011-1z" clip-rule="evenodd"/></svg>
                                        {{ $group['label'] }}
                                        <span class="rfq-grid__group-count">({{ $group['items']->count() }} item)</span>
                                    </span>
                                </div>
                                @foreach($group['items'] as $item)
                                <div class="rfq-grid__row {{ $loop->even ? 'rfq-grid__row--zebra' : '' }}">
                                    <span class="rfq-grid__cell rfq-grid__num text-center">{{ $rowNum++ }}</span>
                                    <span class="rfq-grid__cell rfq-grid__desc-block">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="rfq-grid__name font-semibold text-slate-800">{{ $item->product_name }}</span>
                                            @if($item->isBundle())
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                    🖥️ PC Rakitan / Bundling
                                                </span>
                                            @endif
                                            @if($item->isHiddenFromQuotation())
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                    Internal HPP (Dilebur di Penawaran)
                                                </span>
                                            @endif
                                        </div>
                                        @php $itemSpec = $item->description ?: $item->detail_item; @endphp
                                        @if(\App\Helpers\RfqNoteHelper::hasVisibleContent($itemSpec))<span class="rfq-grid__desc text-xs text-slate-500">{!! \App\Helpers\RfqNoteHelper::renderHtml($itemSpec) !!}</span>@endif
                                        @if($item->isBundle() && (auth()->user()->isAdminOrAbove() || auth()->user()->isLeader()) && $item->components->isNotEmpty())
                                            <div x-data="{ open: false }" class="mt-2">
                                                <button type="button" @click="open = !open" class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50/80 hover:bg-indigo-100 px-2.5 py-1 rounded-lg border border-indigo-200 transition cursor-pointer">
                                                    <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                                    <span x-text="open ? 'Tutup Rincian Komponen PC' : 'Lihat Rincian Komponen PC ({{ $item->components->count() }} Part)'"></span>
                                                </button>
                                                <div x-show="open" x-cloak class="mt-2 p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs">
                                                    <div class="font-bold text-slate-700 mb-2 flex items-center justify-between">
                                                        <span>Breakdown Part (Lembar2 Excel)</span>
                                                        <span class="text-indigo-600 font-mono font-bold">Total Saler: Rp {{ number_format($item->bundle_selling_price, 0, ',', '.') }}</span>
                                                    </div>
                                                    <div class="overflow-x-auto">
                                                        <table class="w-full text-left border-collapse text-[11px]">
                                                            <thead>
                                                                <tr class="border-b border-slate-200 text-slate-500 font-bold">
                                                                    <th class="py-1 px-1.5 w-6">#</th>
                                                                    <th class="py-1 px-1.5">Komponen</th>
                                                                    <th class="py-1 px-1.5 text-center w-10">Qty</th>
                                                                    <th class="py-1 px-1.5 w-24">Vendor</th>
                                                                    <th class="py-1 px-1.5 text-right w-24">Modal Ex PPN</th>
                                                                    <th class="py-1 px-1.5 text-right w-20">Ongkir/Antar</th>
                                                                    <th class="py-1 px-1.5 text-center w-16">Margin</th>
                                                                    <th class="py-1 px-1.5 text-right w-24 text-indigo-900 font-bold">Harga Jual</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody class="divide-y divide-slate-100">
                                                                @foreach($item->components as $c)
                                                                <tr class="hover:bg-white">
                                                                    <td class="py-1 px-1.5 text-slate-400 font-mono">{{ $loop->iteration }}</td>
                                                                    <td class="py-1 px-1.5 font-medium text-slate-800">
                                                                        {{ $c->product_name }}
                                                                        @if(!empty($c->link_referensi))
                                                                            <a href="{{ $c->link_referensi }}" target="_blank" class="text-indigo-500 hover:underline ml-1" title="Link Toko">🔗</a>
                                                                        @endif
                                                                    </td>
                                                                    <td class="py-1 px-1.5 text-center font-bold">{{ (int)$c->qty }}</td>
                                                                    <td class="py-1 px-1.5 text-slate-600">{{ $c->vendor->nama_vendor ?? '-' }}</td>
                                                                    <td class="py-1 px-1.5 text-right font-mono">Rp {{ number_format($c->hpp, 0, ',', '.') }}</td>
                                                                    <td class="py-1 px-1.5 text-right font-mono">Rp {{ number_format($c->biaya_kirim + $c->ongkir_pedia, 0, ',', '.') }}</td>
                                                                    <td class="py-1 px-1.5 text-center font-bold text-slate-600">{{ rtrim(rtrim(number_format((float) ($c->margin_value ?: $c->margin), 1, '.', ''), '0'), '.') }}%</td>
                                                                    <td class="py-1 px-1.5 text-right font-mono font-bold text-indigo-700">Rp {{ number_format($c->price_after_margin, 0, ',', '.') }}</td>
                                                                </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                    @php
                                                        $bundleLaba = $item->bundle_selling_price - $item->bundle_total_cost;
                                                    @endphp
                                                    <div class="mt-2 pt-2 border-t border-slate-200 flex flex-wrap items-center justify-between text-[11px] text-slate-600">
                                                        <span>Total Modal: <strong class="text-slate-800 font-mono">Rp {{ number_format($item->bundle_total_cost, 0, ',', '.') }}</strong></span>
                                                        <span>Estimasi Laba: <strong class="text-emerald-700 font-mono">Rp {{ number_format($bundleLaba, 0, ',', '.') }}</strong></span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endif
                                    </span>
                                    <span class="rfq-grid__cell text-center">
                                        <span class="font-bold text-slate-800 text-sm block leading-none">{{ number_format($item->qty, 0, ',', '.') }}</span>
                                        <span class="rfq-grid__unit text-[10px] mt-1 inline-block">{{ $item->unit ?? '-' }}</span>
                                    </span>
                                    @if(auth()->user()->isAdminOrAbove())
                                    <span class="rfq-grid__cell rfq-grid__status">
                                        @if($item->price_after_margin > 0)
                                            <div class="flex flex-col gap-1 text-right text-xs">
                                                <div class="flex flex-wrap items-center justify-end gap-1.5 text-[11px] text-slate-500">
                                                    @if($item->vendor)
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold border border-indigo-100 text-[10px]">
                                                            {{ $item->vendor->nama_vendor }}
                                                        </span>
                                                    @elseif($item->category === 'Jasa Pemasangan')
                                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 font-semibold border border-sky-100 text-[10px]">
                                                            Mainpower Pedia
                                                        </span>
                                                    @endif
                                                    <span>HPP: <strong class="text-slate-700 font-mono">Rp {{ number_format($item->hpp, 0, ',', '.') }}</strong></span>
                                                </div>
                                                
                                                <div class="text-[10px] text-slate-400">
                                                    @if($item->isBundle() && $item->components->isNotEmpty())
                                                        @php
                                                            $bCost = (float) $item->bundle_total_cost;
                                                            $bSell = (float) $item->bundle_selling_price;
                                                            $bPct  = $bCost > 0 ? round((($bSell - $bCost) / $bCost) * 100, 1) : 0;
                                                        @endphp
                                                        Margin Paket: <strong class="text-slate-600">{{ rtrim(rtrim(number_format($bPct, 1, '.', ''), '0'), '.') }}%</strong> (Rp {{ number_format($bSell - $bCost, 0, ',', '.') }})
                                                    @else
                                                        @if($item->biaya_kirim > 0 || $item->ongkir_pedia > 0)
                                                            Ongkir: Rp {{ number_format($item->biaya_kirim + $item->ongkir_pedia, 0, ',', '.') }} •
                                                        @endif
                                                        Margin: <strong class="text-slate-600">{{ ($item->margin_type ?? 'percentage') === 'nominal' ? 'Rp ' . number_format($item->margin_value ?: $item->margin, 0, ',', '.') : rtrim(rtrim(number_format((float) ($item->margin_value ?: $item->margin), 2, '.', ''), '0'), '.') . '%' }}</strong>
                                                    @endif
                                                </div>

                                                <div class="pt-0.5 border-t border-slate-100">
                                                    <div class="text-xs font-bold text-blue-600 font-mono">
                                                        Rp {{ number_format($item->price_after_margin, 0, ',', '.') }} <span class="text-[10px] font-normal text-slate-400">/unit</span>
                                                    </div>
                                                    @if($item->qty > 1)
                                                        <div class="text-[11px] font-bold text-emerald-600 font-mono">
                                                            Subtotal: Rp {{ number_format($item->price_after_margin * $item->qty, 0, ',', '.') }}
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @else
                                            <span class="rfq-grid__badge">
                                                <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/></svg>
                                                Belum diinput
                                            </span>
                                        @endif
                                    </span>
                                    @elseif($isPriceVisibleToSales)
                                    <span class="rfq-grid__cell rfq-grid__status text-right">
                                        @if($item->price_after_margin > 0)
                                            <div class="flex flex-col gap-0.5 text-right">
                                                <div class="text-xs font-bold text-blue-600 font-mono">
                                                    Rp {{ number_format($item->price_after_margin, 0, ',', '.') }} <span class="text-[10px] font-normal text-slate-400">/{{ $item->unit ?? 'unit' }}</span>
                                                </div>
                                                @if($item->qty > 1)
                                                    <div class="text-[11px] font-bold text-emerald-600 font-mono">
                                                        Subtotal: Rp {{ number_format($item->price_after_margin * $item->qty, 0, ',', '.') }}
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400 italic font-normal">Belum dihitung</span>
                                        @endif
                                    </span>
                                    @endif
                                </div>
                                @endforeach
                            @empty
                                <div class="rfq-grid__row rfq-grid__empty">
                                    <span class="rfq-grid__cell">Belum ada item</span>
                                </div>
                            @endforelse
                        @else
                            @forelse($rfq->items->filter(fn($it) => empty($it->parent_id)) as $item)
                            <div class="rfq-grid__row {{ $loop->even ? 'rfq-grid__row--zebra' : '' }}">
                                <span class="rfq-grid__cell rfq-grid__num text-center">{{ $loop->iteration }}</span>
                                <span class="rfq-grid__cell rfq-grid__desc-block">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="rfq-grid__name font-semibold text-slate-800">{{ $item->product_name }}</span>
                                        @if($item->isBundle())
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                                🖥️ PC Rakitan / Bundling
                                            </span>
                                        @endif
                                        @if($item->isHiddenFromQuotation())
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                Internal HPP (Dilebur di Penawaran)
                                            </span>
                                        @endif
                                    </div>
                                    @php $itemSpec = $item->description ?: $item->detail_item; @endphp
                                    @if(\App\Helpers\RfqNoteHelper::hasVisibleContent($itemSpec))<span class="rfq-grid__desc text-xs text-slate-500">{!! \App\Helpers\RfqNoteHelper::renderHtml($itemSpec) !!}</span>@endif
                                    @if($item->isBundle() && (auth()->user()->isAdminOrAbove() || auth()->user()->isLeader()) && $item->components->isNotEmpty())
                                        <div x-data="{ open: false }" class="mt-2">
                                            <button type="button" @click="open = !open" class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50/80 hover:bg-indigo-100 px-2.5 py-1 rounded-lg border border-indigo-200 transition cursor-pointer">
                                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                                <span x-text="open ? 'Tutup Rincian Komponen PC' : 'Lihat Rincian Komponen PC ({{ $item->components->count() }} Part)'"></span>
                                            </button>
                                            <div x-show="open" x-cloak class="mt-2 p-3 bg-slate-50 rounded-xl border border-slate-200 text-xs">
                                                <div class="font-bold text-slate-700 mb-2 flex items-center justify-between">
                                                    <span>Breakdown Part (Lembar2 Excel)</span>
                                                    <span class="text-indigo-600 font-mono font-bold">Total Saler: Rp {{ number_format($item->bundle_selling_price, 0, ',', '.') }}</span>
                                                </div>
                                                <div class="overflow-x-auto">
                                                    <table class="w-full text-left border-collapse text-[11px]">
                                                        <thead>
                                                            <tr class="border-b border-slate-200 text-slate-500 font-bold">
                                                                <th class="py-1 px-1.5 w-6">#</th>
                                                                <th class="py-1 px-1.5">Komponen</th>
                                                                <th class="py-1 px-1.5 text-center w-10">Qty</th>
                                                                <th class="py-1 px-1.5 w-24">Vendor</th>
                                                                <th class="py-1 px-1.5 text-right w-24">Modal Ex PPN</th>
                                                                <th class="py-1 px-1.5 text-right w-20">Ongkir/Antar</th>
                                                                <th class="py-1 px-1.5 text-center w-16">Margin</th>
                                                                <th class="py-1 px-1.5 text-right w-24 text-indigo-900 font-bold">Harga Jual</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody class="divide-y divide-slate-100">
                                                            @foreach($item->components as $c)
                                                            <tr class="hover:bg-white">
                                                                <td class="py-1 px-1.5 text-slate-400 font-mono">{{ $loop->iteration }}</td>
                                                                <td class="py-1 px-1.5 font-medium text-slate-800">
                                                                    {{ $c->product_name }}
                                                                    @if(!empty($c->link_referensi))
                                                                        <a href="{{ $c->link_referensi }}" target="_blank" class="text-indigo-500 hover:underline ml-1" title="Link Toko">🔗</a>
                                                                    @endif
                                                                </td>
                                                                <td class="py-1 px-1.5 text-center font-bold">{{ (int)$c->qty }}</td>
                                                                <td class="py-1 px-1.5 text-slate-600">{{ $c->vendor->nama_vendor ?? '-' }}</td>
                                                                <td class="py-1 px-1.5 text-right font-mono">Rp {{ number_format($c->hpp, 0, ',', '.') }}</td>
                                                                <td class="py-1 px-1.5 text-right font-mono">Rp {{ number_format($c->biaya_kirim + $c->ongkir_pedia, 0, ',', '.') }}</td>
                                                                <td class="py-1 px-1.5 text-center font-bold text-slate-600">{{ rtrim(rtrim(number_format((float) ($c->margin_value ?: $c->margin), 1, '.', ''), '0'), '.') }}%</td>
                                                                <td class="py-1 px-1.5 text-right font-mono font-bold text-indigo-700">Rp {{ number_format($c->price_after_margin, 0, ',', '.') }}</td>
                                                            </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                                @php
                                                    $bundleLaba = $item->bundle_selling_price - $item->bundle_total_cost;
                                                @endphp
                                                <div class="mt-2 pt-2 border-t border-slate-200 flex flex-wrap items-center justify-between text-[11px] text-slate-600">
                                                    <span>Total Modal: <strong class="text-slate-800 font-mono">Rp {{ number_format($item->bundle_total_cost, 0, ',', '.') }}</strong></span>
                                                    <span>Estimasi Laba: <strong class="text-emerald-700 font-mono">Rp {{ number_format($bundleLaba, 0, ',', '.') }}</strong></span>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </span>
                                <span class="rfq-grid__cell text-center">
                                    <span class="font-bold text-slate-800 text-sm block leading-none">{{ number_format($item->qty, 0, ',', '.') }}</span>
                                    <span class="rfq-grid__unit text-[10px] mt-1 inline-block">{{ $item->unit ?? '-' }}</span>
                                </span>
                                @if(auth()->user()->isAdminOrAbove())
                                <span class="rfq-grid__cell rfq-grid__status">
                                    @if($item->price_after_margin > 0)
                                        <div class="flex flex-col gap-1 text-right text-xs">
                                            <div class="flex flex-wrap items-center justify-end gap-1.5 text-[11px] text-slate-500">
                                                @if($item->vendor)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold border border-indigo-100 text-[10px]">
                                                        {{ $item->vendor->nama_vendor }}
                                                    </span>
                                                @elseif($item->category === 'Jasa Pemasangan')
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 font-semibold border border-sky-100 text-[10px]">
                                                        Mainpower Pedia
                                                    </span>
                                                @endif
                                                <span>HPP: <strong class="text-slate-700 font-mono">Rp {{ number_format($item->hpp, 0, ',', '.') }}</strong></span>
                                            </div>
                                            
                                            <div class="text-[10px] text-slate-400">
                                                @if($item->isBundle() && $item->components->isNotEmpty())
                                                    @php
                                                        $bCost = (float) $item->bundle_total_cost;
                                                        $bSell = (float) $item->bundle_selling_price;
                                                        $bPct  = $bCost > 0 ? round((($bSell - $bCost) / $bCost) * 100, 1) : 0;
                                                    @endphp
                                                    Margin Paket: <strong class="text-slate-600">{{ rtrim(rtrim(number_format($bPct, 1, '.', ''), '0'), '.') }}%</strong> (Rp {{ number_format($bSell - $bCost, 0, ',', '.') }})
                                                @else
                                                    @if($item->biaya_kirim > 0 || $item->ongkir_pedia > 0)
                                                        Ongkir: Rp {{ number_format($item->biaya_kirim + $item->ongkir_pedia, 0, ',', '.') }} •
                                                    @endif
                                                    Margin: <strong class="text-slate-600">{{ ($item->margin_type ?? 'percentage') === 'nominal' ? 'Rp ' . number_format($item->margin_value ?: $item->margin, 0, ',', '.') : rtrim(rtrim(number_format((float) ($item->margin_value ?: $item->margin), 2, '.', ''), '0'), '.') . '%' }}</strong>
                                                @endif
                                            </div>

                                            <div class="pt-0.5 border-t border-slate-100">
                                                <div class="text-xs font-bold text-blue-600 font-mono">
                                                    Rp {{ number_format($item->price_after_margin, 0, ',', '.') }} <span class="text-[10px] font-normal text-slate-400">/{{ $item->unit ?? 'unit' }}</span>
                                                </div>
                                                @if($item->qty > 1)
                                                    <div class="text-[11px] font-bold text-emerald-600 font-mono">
                                                        Subtotal: Rp {{ number_format($item->price_after_margin * $item->qty, 0, ',', '.') }}
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <span class="rfq-grid__badge">
                                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"/></svg>
                                            Belum diinput
                                        </span>
                                    @endif
                                </span>
                                @elseif($isPriceVisibleToSales)
                                <span class="rfq-grid__cell rfq-grid__status text-right">
                                    @if($item->price_after_margin > 0)
                                        <div class="flex flex-col gap-0.5 text-right">
                                            <div class="text-xs font-bold text-blue-600 font-mono">
                                                Rp {{ number_format($item->price_after_margin, 0, ',', '.') }} <span class="text-[10px] font-normal text-slate-400">/{{ $item->unit ?? 'unit' }}</span>
                                            </div>
                                            @if($item->qty > 1)
                                                <div class="text-[11px] font-bold text-emerald-600 font-mono">
                                                    Subtotal: Rp {{ number_format($item->price_after_margin * $item->qty, 0, ',', '.') }}
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400 italic font-normal">Belum dihitung</span>
                                    @endif
                                </span>
                                @endif
                            </div>
                            @empty
                            <div class="rfq-grid__row rfq-grid__empty">
                                <span class="rfq-grid__cell">Belum ada item</span>
                            </div>
                            @endforelse
                        @endif

                        {{-- Footer total --}}
                        @if((auth()->user()->isAdminOrAbove() || $isPriceVisibleToSales) && $rfq->grand_total > 0)
                        <div class="rfq-grid__row rfq-grid__foot">
                            <span class="rfq-grid__cell">
                                Total Harga Penawaran
                                <span class="rfq-grid__foot-total">Rp {{ number_format($rfq->grand_total, 0, ',', '.') }}</span>
                            </span>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Keterangan Versi HPP & Riwayat Revisi --}}
                @if(auth()->user()->isAdminOrAbove() && isset($priceHistories) && $priceHistories->count() > 0)
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-200" x-data="{ showHistory: false }">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            @if(isset($revisionCount) && $revisionCount > 0)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    Keterangan HPP: Revisi ke-{{ $revisionCount }} (Approved)
                                </span>
                                <span class="text-xs text-slate-500">
                                    Disetujui: <strong class="text-slate-700">{{ $revisionDate ?? ($latestHistory?->created_at?->format('d M Y, H:i') . ' WIB') }}</strong>
                                </span>
                            @elseif(!empty($isApproved))
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    Keterangan HPP: Draf Awal (Approved)
                                </span>
                                <span class="text-xs text-slate-500">
                                    Disetujui: <strong class="text-slate-700">{{ $revisionDate ?? ($latestHistory?->created_at?->format('d M Y, H:i') . ' WIB') }}</strong>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-slate-200 text-slate-700">
                                    Keterangan HPP: Draf Awal (Versi {{ $latestHistory?->version ?? 1 }})
                                </span>
                                <span class="text-xs text-slate-500">
                                    Dihitung: <strong class="text-slate-700">{{ $latestHistory?->created_at?->format('d M Y, H:i') }} WIB</strong>
                                    @if($latestHistory?->creator)
                                        oleh <strong class="text-slate-700">{{ $latestHistory->creator->name }}</strong>
                                    @endif
                                </span>
                            @endif
                        </div>

                        <button type="button" @click="showHistory = !showHistory" 
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-100 shadow-2xs transition">
                            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span x-text="showHistory ? 'Tutup Riwayat Revisi' : 'Lihat History Revisi ({{ $priceHistories->count() }} Versi)'"></span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-180': showHistory }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    </div>

                    {{-- Panel Riwayat History --}}
                    <div x-show="showHistory" x-collapse x-cloak class="mt-4 pt-4 border-t border-slate-200 space-y-4">
                        <p class="text-xs text-slate-500 mb-2">Audit trail rekam jejak setiap kali HPP atau margin disesuaikan:</p>
                        @foreach($priceHistories as $history)
                        @php
                            $approvedOrder = $priceHistories->where('version', '<=', $history->version)->whereNotNull('approved_at')->count();
                        @endphp
                        <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-2xs">
                            <div class="flex flex-wrap justify-between items-center mb-2.5 pb-2 border-b border-slate-100 gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold {{ $history->approved_at ? ($approvedOrder > 1 ? 'bg-amber-600 text-white' : 'bg-emerald-700 text-white') : 'bg-slate-700 text-white' }}">
                                        @if($history->approved_at)
                                            {{ $approvedOrder > 1 ? 'Revisi ke-' . ($approvedOrder - 1) . ' (Approved)' : 'Draf Awal (Approved)' }}
                                        @else
                                            Draf Penyesuaian (Versi {{ $history->version }}) - Menunggu Approval
                                        @endif
                                    </span>
                                    <span class="text-xs text-slate-500 font-medium">{{ $history->created_at ? $history->created_at->format('d M Y, H:i') : '' }} WIB</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="text-xs text-slate-600">
                                        Disimpan oleh: <strong class="text-slate-800">{{ $history->creator->name ?? 'Admin Purchase' }}</strong>
                                    </div>
                                    @if($history->approved_at)
                                    <div class="flex items-center gap-1.5">
                                        <a href="{{ route('rfq.preview_quotation', ['rfq' => $rfq, 'history_id' => $history->id]) }}" target="_blank"
                                           class="inline-flex items-center gap-1 px-2 py-1 rounded text-[11px] font-semibold border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 shadow-2xs transition"
                                           title="Web Preview Versi Ini">
                                            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            Preview
                                        </a>
                                        <a href="{{ route('rfq.download_quotation', ['rfq' => $rfq, 'history_id' => $history->id], false) }}" download onclick="return downloadQuotationPdf(event, this)"
                                           class="inline-flex items-center gap-1 px-2 py-1 rounded text-[11px] font-semibold border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 shadow-2xs transition"
                                           title="Download PDF Versi Ini">
                                            <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            <span>PDF</span>
                                        </a>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-xs text-left">
                                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase text-[10px]">
                                        <tr>
                                            <th class="px-2.5 py-1.5">Nama Item</th>
                                            <th class="px-2.5 py-1.5 text-center">Qty</th>
                                            <th class="px-2.5 py-1.5 text-right">Modal Satuan (HPP)</th>
                                            <th class="px-2.5 py-1.5 text-center">Margin</th>
                                            <th class="px-2.5 py-1.5 text-right">Harga Jual / Unit</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-[11px]">
                                        @if(is_array($history->history_data))
                                            @foreach(collect($history->history_data)->filter(fn($h) => empty($h['parent_id'])) as $hItem)
                                            @php
                                                $hHpp = (float)($hItem['hpp'] ?? 0);
                                                $hPrice = (float)($hItem['price_after_margin'] ?? 0);
                                                $hMarginVal = (float)($hItem['margin_value'] ?? 0);
                                                if ($hMarginVal == 0 && isset($hItem['margin']) && (float)$hItem['margin'] > 0) {
                                                    $hMarginVal = (float)$hItem['margin'];
                                                }
                                            @endphp
                                            <tr>
                                                <td class="px-2.5 py-1.5 font-medium text-slate-800">{{ $hItem['product_name'] ?? '-' }}</td>
                                                <td class="px-2.5 py-1.5 text-center text-slate-600">{{ (int)($hItem['qty'] ?? 1) }} {{ $hItem['unit'] ?? '' }}</td>
                                                <td class="px-2.5 py-1.5 text-right font-mono text-slate-600">
                                                    @if($hHpp > 0)
                                                        Rp {{ number_format($hHpp, 0, ',', '.') }}
                                                    @else
                                                        <span class="text-[10px] text-slate-400 italic">Belum diisi</span>
                                                    @endif
                                                </td>
                                                <td class="px-2.5 py-1.5 text-center text-slate-600">
                                                    @if($hHpp > 0 || $hPrice > 0)
                                                        {{ ($hItem['margin_type'] ?? 'percentage') === 'nominal' ? 'Rp ' . number_format($hMarginVal, 0, ',', '.') : $hMarginVal . '%' }}
                                                    @else
                                                        <span class="text-[10px] text-slate-400 italic">-</span>
                                                    @endif
                                                </td>
                                                <td class="px-2.5 py-1.5 text-right font-bold font-mono">
                                                    @if($hPrice > 0)
                                                        <span class="text-emerald-700">Rp {{ number_format($hPrice, 0, ',', '.') }}</span>
                                                    @else
                                                        <span class="text-[10px] text-slate-400 italic font-normal">Belum dihitung</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>


        {{-- Kanan: Summary --}}
        <div class="space-y-5">
            <div class="card p-6 animate-in" style="animation-delay: 0.2s;">
                <h2 class="text-sm font-semibold mb-4 pb-3" style="color: var(--text-secondary); border-bottom: 1px solid #e2e8f0;">
                    Ringkasan & Status
                </h2>
                <div class="space-y-3">
                    @php
                        $badgeClass = match($rfq->status) {
                            'Approved', 'Quotation Created', 'Quotation Sent' => 'approved',
                            'Cancelled' => 'rejected',
                            default     => 'pending',
                        };
                    @endphp
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-sm" style="color: var(--text-muted);">Status</span>
                        <span class="status-badge {{ $badgeClass }}">
                            <span class="w-1.5 h-1.5 rounded-full inline-block" style="background: currentColor;"></span>
                            {{ $rfq->status }}
                        </span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span style="color: var(--text-muted);">Total Item</span>
                        <span style="color: var(--text-secondary);">{{ $topLevelItems->count() }} Produk</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span style="color: var(--text-muted);">Total Kuantitas</span>
                        <span style="color: var(--text-secondary);">{{ number_format($topLevelItems->sum('qty'), 0, ',', '.') }} Unit</span>
                    </div>
                    @if(isset($priceHistories) && $priceHistories->count() > 0)
                    <div class="flex justify-between text-sm items-center">
                        <span style="color: var(--text-muted);">Versi Penawaran</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold {{ (isset($revisionCount) && $revisionCount > 0) ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-slate-100 text-slate-700' }}">
                            {{ (isset($revisionCount) && $revisionCount > 0) ? 'Revisi ' . $revisionCount : (!empty($isApproved) ? 'Draf Awal' : 'Draf (Menunggu Approval)') }}
                        </span>
                    </div>
                    @endif
                    <div class="pt-3" style="border-top: 1px solid #e2e8f0;">
                        @if(auth()->user()->isAdminOrAbove() || in_array($rfq->status, [\App\Models\Rfq::STATUS_APPROVED, 'Quotation Created', 'GOAL', 'Quotation Sent']))
                        <div class="flex justify-between text-sm mb-1">
                            <span style="color: var(--text-muted);">Estimasi Harga Jual</span>
                            <span class="font-bold" style="color: var(--text-primary);">
                                Rp {{ number_format($rfq->grand_total, 0, ',', '.') }}
                            </span>
                        </div>
                        @endif
                        <div class="mt-3 rounded-lg border px-3 py-2" style="border-color: #e2e8f0; background: rgba(37,99,235,0.04);">
                            <p class="text-[10px] uppercase tracking-wide mb-1" style="color: var(--text-muted);">Apa yang terjadi selanjutnya?</p>
                            <p class="text-sm font-medium" style="color: var(--text-primary);">{{ $rfq->getNextActionLabel() }}</p>
                        </div>
                        @if($rfq->isNearPendingAdminExpiry())
                            @php
                                $remDays = $rfq->getPendingAdminRemainingDays();
                                $expiryAt = $rfq->getPendingAdminAutoDeleteAt();
                            @endphp
                            <div class="mt-3 rounded-lg border px-3 py-2.5 bg-rose-50 border-rose-200">
                                <div class="flex items-center gap-1.5 text-xs font-bold text-rose-700">
                                    <svg class="w-4 h-4 flex-shrink-0 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    @if($remDays <= 0)
                                        <span>Melewati batas {{ \App\Models\Rfq::PENDING_ADMIN_EXPIRY_DAYS }} hari — segera dihapus otomatis</span>
                                    @else
                                        <span>Akan terhapus otomatis dalam {{ $remDays }} hari</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-rose-700/90 mt-1 leading-relaxed">
                                    RFQ berstatus Pending Admin tanpa pembaruan selama {{ \App\Models\Rfq::PENDING_ADMIN_EXPIRY_DAYS }} hari
                                    @if($expiryAt)(batas: {{ $expiryAt->format('d M Y') }})@endif
                                    akan dibersihkan otomatis dari antrean. Isi HPP atau perbarui RFQ untuk mempertahankan.
                                </p>
                            </div>
                        @endif
                        <div class="mt-3 rounded-lg border px-3 py-2" style="border-color: #e2e8f0; background: rgba(16,185,129,0.04);">
                            <div class="flex items-center justify-between text-[10px] uppercase tracking-wide" style="color: var(--text-muted);">
                                <span>Progress workflow</span>
                                <span>{{ $rfq->getWorkflowProgressPercent() }}%</span>
                            </div>
                            <div class="mt-2 h-2 rounded-full" style="background: rgba(148,163,184,0.25);">
                                @php
                                    $progressPercent = $rfq->getWorkflowProgressPercent();
                                @endphp
                                <div class="h-2 rounded-full bg-gradient-to-r from-emerald-600 to-teal-600" data-width="{{ $progressPercent }}"></div>
                            </div>
                            <p class="mt-2 text-sm font-medium" style="color: var(--text-primary);">{{ $rfq->getWorkflowStageLabel() }}</p>
                        </div>
                        @if(auth()->user()->isAdminOrAbove() || in_array($rfq->status, [\App\Models\Rfq::STATUS_APPROVED, 'Quotation Created', 'GOAL', 'Quotation Sent']))
                        <p class="text-[10px] mt-2" style="color: var(--text-muted);">* Total keseluruhan setelah dibulatkan</p>
                        @endif
                    </div>
                </div>
            </div>

            @if($rfq->isPendingAdmin())
            <div class="flex flex-col gap-2">
                @if(auth()->user()->isAdminOrAbove())
                <a href="{{ route('rfq.price_form', $rfq) }}"
                   class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:-translate-y-0.5"
                   style="background: linear-gradient(135deg, #059669, #0d9488); box-shadow: 0 4px 14px rgba(5,150,105,0.35);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                    Isi Harga Modal & Margin
                </a>
                @endif
                @if(auth()->user()->isAdminOrAbove() || auth()->user()->isLeader())
                <button type="button" onclick="openRejectModal('{{ $rfq->id }}', '{{ $rfq->rfq_number }}', true)"
                    class="w-full flex items-center justify-center gap-2 px-4 py-2 text-xs font-semibold rounded-xl transition-colors hover:bg-rose-100"
                    style="background: rgba(225,29,72,0.08); color: var(--accent-rose); border: 1px solid rgba(225,29,72,0.2);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Batalkan / Tolak RFQ
                </button>
                @endif
            </div>
            @endif

            @if($rfq->status === \App\Models\Rfq::STATUS_PENDING_LEADER)
            <div class="flex flex-col gap-2">
                @if(auth()->user()->isAdminOrAbove() || auth()->user()->isLeader())
                <a href="{{ route('rfq.price_form', $rfq) }}" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:-translate-y-0.5"
                    style="background: linear-gradient(135deg, #0284c7, #0369a1); box-shadow: 0 4px 14px rgba(2,132,199,0.35);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    Edit / Sesuaikan HPP
                </a>

                <div class="flex gap-2 w-full my-1">
                    <a href="{{ route('rfq.preview_quotation', $rfq) }}" target="_blank"
                       class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border border-blue-300 bg-blue-50 text-blue-700 hover:bg-blue-100 transition shadow-2xs"
                       title="Lihat Pratinjau Dokumen Penawaran Baru">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <span>Preview Penawaran</span>
                    </a>
                    <a href="{{ route('rfq.download_quotation', $rfq, false) }}" download onclick="return downloadQuotationPdf(event, this)"
                       class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 transition shadow-2xs"
                       title="Download PDF Draf Penawaran Baru">
                        <svg class="w-4 h-4 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>PDF Penawaran</span>
                    </a>
                </div>
                @endif

                @if(auth()->user()->isLeader() || auth()->user()->isSuperAdmin())
                <form action="{{ route('rfq.approve', $rfq) }}" method="POST" onsubmit="if(!confirm('Approve HPP untuk RFQ {{ $rfq->rfq_number }}? Status akan menjadi Approved.')) return false; const btn = this.querySelector('button[type=submit]'); btn.disabled = true; btn.style.opacity = '0.7'; btn.innerText = 'Memproses...'; return true;">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:-translate-y-0.5"
                        style="background: linear-gradient(135deg, #059669, #0d9488); box-shadow: 0 4px 14px rgba(5,150,105,0.35);">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                        Approve HPP
                    </button>
                </form>
                <button type="button" onclick="openRejectModal('{{ $rfq->id }}', '{{ $rfq->rfq_number }}')" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium rounded-xl transition-colors"
                    style="background: rgba(225,29,72,0.1); color: var(--accent-rose); border: 1px solid rgba(225,29,72,0.2);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Reject / Minta Revisi
                </button>
                @endif
            </div>
            @endif

            @if(in_array($rfq->status, [\App\Models\Rfq::STATUS_APPROVED, 'Quotation Created', 'Quotation Sent', \App\Models\Rfq::STATUS_PO_PENDING_ADMIN, \App\Models\Rfq::STATUS_PO_PENDING_LEADER, 'GOAL']))
            <div class="flex gap-2 w-full">
                <a href="{{ route('rfq.preview_quotation', $rfq) }}" target="_blank"
                   class="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:-translate-y-0.5"
                   style="background: linear-gradient(135deg, #3b82f6, #2563eb); box-shadow: 0 4px 14px rgba(59,130,246,0.35);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    Web Preview
                </a>
                
                <a href="{{ route('rfq.download_quotation', $rfq, false) }}" download onclick="return downloadQuotationPdf(event, this)"
                   class="flex-1 flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:-translate-y-0.5"
                   style="background: linear-gradient(135deg, #f59e0b, #d97706); box-shadow: 0 4px 14px rgba(245,158,11,0.35);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Download PDF</span>
                </a>
            </div>
            @endif

            {{-- Arsip Dokumen Penawaran Multi-Versi --}}
            @if(isset($approvedVersions) && count($approvedVersions) > 0)
            <div class="p-4 rounded-xl border mt-4 shadow-sm w-full" style="border-color: #e2e8f0; background: #ffffff;">
                <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <h3 class="text-sm font-bold text-slate-800">Arsip Dokumen Penawaran (PDF)</h3>
                    </div>
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                        {{ count($approvedVersions) }} Versi
                    </span>
                </div>
                <p class="text-xs text-slate-500 mb-3">Unduh atau pratinjau dokumen penawaran resmi dari setiap versi yang disetujui:</p>

                <div class="space-y-2">
                    @foreach($approvedVersions as $ver)
                    @php
                        $verObj = is_array($ver) ? (object)$ver : $ver;
                    @endphp
                    <div class="p-2.5 rounded-lg border {{ $verObj->is_latest ? 'border-blue-200 bg-blue-50/40' : 'border-slate-200 bg-slate-50/50' }} hover:border-slate-300 transition">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-xs font-bold text-slate-800">{{ $verObj->label }}</span>
                                @if($verObj->is_latest)
                                    <span class="text-[10px] font-bold px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-800 border border-emerald-300">Terkini</span>
                                @endif
                            </div>
                            <span class="text-[11px] text-slate-500 whitespace-nowrap">{{ $verObj->date }}</span>
                        </div>
                        <div class="flex items-center gap-2 pt-1 border-t border-slate-200/60">
                            <a href="{{ route('rfq.preview_quotation', ['rfq' => $rfq, 'history_id' => $verObj->id]) }}" target="_blank"
                               class="flex-1 inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 shadow-2xs transition"
                               title="Web Preview {{ $verObj->label }}">
                                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                <span>Preview</span>
                            </a>
                            <a href="{{ route('rfq.download_quotation', ['rfq' => $rfq, 'history_id' => $verObj->id], false) }}" download onclick="return downloadQuotationPdf(event, this)"
                               class="flex-1 inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-white rounded-lg transition shadow-2xs {{ $verObj->is_latest ? 'bg-amber-600 hover:bg-amber-700' : 'bg-slate-700 hover:bg-slate-800' }}"
                               title="Download PDF {{ $verObj->label }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <span>PDF</span>
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            @if($rfq->po_rejection_note)
            <div class="p-3.5 rounded-xl border border-rose-200 bg-rose-50 text-rose-900 w-full shadow-sm">
                <div class="flex items-start gap-2.5">
                    <svg class="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div class="flex-1 text-xs">
                        <div class="font-bold text-rose-800 mb-1 flex items-center justify-between gap-2">
                            <span>PO / Status GOAL Ditolak oleh {{ $rfq->poRejectedBy?->role_display_name ?? ($rfq->poRejectedBy?->role ?? 'Admin / Leader') }} {{ $rfq->poRejectedBy?->name ? '('.$rfq->poRejectedBy->name.')' : '' }}</span>
                            @if($rfq->po_rejected_at)
                            <span class="font-normal text-[11px] text-rose-600">{{ $rfq->po_rejected_at->format('d/m/Y H:i') }}</span>
                            @endif
                        </div>
                        <div class="p-2 bg-white/90 rounded-lg border border-rose-200 text-rose-950 font-medium whitespace-pre-line mb-1.5 shadow-sm">
                            "{{ $rfq->po_rejection_note }}"
                        </div>
                        <p class="text-rose-700">Silakan periksa catatan di atas. Lakukan penyesuaian data/QTY/harga (oleh Admin/Leader lewat Edit HPP atau Sales lewat Revisi QTY) lalu ajukan atau unggah kembali bukti PO.</p>
                    </div>
                </div>
            </div>
            @endif

            @if(in_array($rfq->status, [\App\Models\Rfq::STATUS_APPROVED, 'Quotation Created', 'Quotation Sent']) && (auth()->user()->isAdminOrAbove() || auth()->user()->isLeader()))
            <a href="{{ route('rfq.price_form', $rfq) }}"
               class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:-translate-y-0.5"
               style="background: linear-gradient(135deg, #0284c7, #0369a1); box-shadow: 0 4px 14px rgba(2,132,199,0.30);">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
                Edit HPP / Revisi Penawaran
            </a>
            @endif

            @if(in_array($rfq->status, [\App\Models\Rfq::STATUS_APPROVED, 'Quotation Created']))
            <form action="{{ route('rfq.mark_quotation_sent', $rfq) }}" method="POST" class="w-full">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:-translate-y-0.5"
                        style="background: linear-gradient(135deg, #10b981, #059669); box-shadow: 0 4px 14px rgba(16,185,129,0.35);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                    </svg>
                    Mark Quotation Sent to Client
                </button>
            </form>
            @elseif($rfq->status === \App\Models\Rfq::STATUS_QUOTATION_SENT)
            <div class="w-full flex items-center justify-center gap-2 px-4 py-2 text-xs font-semibold rounded-xl"
                 style="background: rgba(16,185,129,0.1); color: #059669; border: 1px solid rgba(16,185,129,0.25);">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                Quotation Sent to Client
            </div>
            @endif

            @if(in_array($rfq->status, [\App\Models\Rfq::STATUS_APPROVED, 'Quotation Created', 'Quotation Sent']) && (auth()->user()->isSales() || auth()->user()->isAdminOrAbove() || auth()->user()->hasPermission('CRUD')))
            <a href="{{ route('rfq.edit_qty', $rfq) }}"
               class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium rounded-xl transition-colors"
               style="background: var(--bg-secondary); border: 1px solid var(--border-color); color: var(--text-primary);">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                </svg>
                Revisi QTY
            </a>

            <div class="p-4 rounded-xl border mt-4" style="border-color: #e2e8f0; background: #ffffff;">
                <h3 class="text-sm font-semibold mb-2" style="color: var(--text-primary);">Upload PO Customer (Menjadi GOAL)</h3>
                <p class="text-xs mb-3" style="color: var(--text-muted);">Jika klien setuju, silakan upload bukti PO di sini untuk diproses menjadi GOAL.</p>

                @if($rfq->hasStoredPoFile())
                <div class="mb-3 p-3 rounded-xl border border-emerald-200 bg-emerald-50/70">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="text-xs font-semibold text-emerald-900">File PO Lama Masih Tersimpan</span>
                        <a href="{{ route('rfq.view_po', $rfq) }}" target="_blank" class="text-[11px] font-semibold text-emerald-700 underline hover:text-emerald-900">
                            Lihat File PO
                        </a>
                    </div>
                    <p class="text-[11px] text-emerald-800 mb-2.5">Jika data RFQ sudah direvisi dan file PO ini sudah sesuai, langsung ajukan verifikasi ulang tanpa upload ulang:</p>
                    <form action="{{ route('rfq.upload_po', $rfq) }}" method="POST"
                          onsubmit="const btn = this.querySelector('button[type=submit]'); btn.disabled = true; btn.style.opacity = '0.7'; btn.innerText = 'Mengajukan...'; return true;">
                        @csrf
                        <input type="hidden" name="use_existing_po" value="1">
                        <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl transition shadow-xs cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Gunakan File PO Tersimpan &amp; Ajukan Verifikasi
                        </button>
                    </form>
                </div>
                <p class="text-[11px] font-medium mb-2" style="color: var(--text-muted);">Atau upload file PO baru (menggantikan file lama):</p>
                @endif

                <form action="{{ route('rfq.upload_po', $rfq) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="file" name="po_file" required accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs mb-3 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 border rounded-xl" style="border-color: var(--border-color);">
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:-translate-y-0.5"
                        style="background: linear-gradient(135deg, #2563eb, #1d4ed8); box-shadow: 0 4px 14px rgba(37,99,235,0.35);">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                        </svg>
                        Upload PO
                    </button>
                </form>
            </div>
            @endif
            
            @if($rfq->status === \App\Models\Rfq::STATUS_PO_PENDING_ADMIN && auth()->user()->isAdminOrAbove())
            <div class="p-4 rounded-xl border mt-4" style="border-color: #e2e8f0; background: #ffffff;">
                <h3 class="text-sm font-semibold mb-2" style="color: var(--text-primary);">Verifikasi PO dari Sales Marketing</h3>
                <p class="text-xs mb-3" style="color: var(--text-muted);">Sales Marketing telah menyesuaikan QTY dan mengunggah bukti PO dari customer. Silakan cek bukti PO dan pastikan QTY sesuai.</p>
                <div class="flex flex-col gap-2">
                    <form action="{{ route('rfq.verify_po', $rfq) }}" method="POST" onsubmit="const btn = this.querySelector('button[type=submit]'); btn.disabled = true; btn.style.opacity = '0.7'; btn.innerText = 'Memproses...'; return true;">
                        @csrf
                        <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:-translate-y-0.5"
                            style="background: linear-gradient(135deg, #059669, #047857); box-shadow: 0 4px 14px rgba(5,150,105,0.35);">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Verifikasi & Teruskan ke Leader
                        </button>
                    </form>
                    <button type="button" onclick="openRejectPoModal('{{ $rfq->id }}', '{{ $rfq->rfq_number }}')"
                        class="w-full flex items-center justify-center gap-2 px-4 py-2 text-xs font-semibold rounded-xl transition-colors hover:bg-rose-100"
                        style="background: rgba(225,29,72,0.1); color: var(--accent-rose); border: 1px solid rgba(225,29,72,0.25);">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Tolak PO & Minta Sales Upload Ulang
                    </button>
                </div>
            </div>
            @endif

            @if($rfq->status === \App\Models\Rfq::STATUS_PO_PENDING_LEADER && (auth()->user()->isLeader() || auth()->user()->isSuperAdmin()))
            <div class="p-4 rounded-xl border mt-4" style="border-color: #e2e8f0; background: #ffffff;">
                <h3 class="text-sm font-semibold mb-2" style="color: var(--text-primary);">Persetujuan Akhir (GOAL)</h3>
                <p class="text-xs mb-3" style="color: var(--text-muted);">Admin Purchase telah memverifikasi PO ini. Setujui untuk menandai sebagai GOAL.</p>
                <div class="flex flex-col gap-2">
                    <form action="{{ route('rfq.approve_goal', $rfq) }}" method="POST" onsubmit="if(!confirm('Setujui RFQ {{ $rfq->rfq_number }} sebagai GOAL? PO resmi akan diterbitkan ke Admin Purchase.')) return false; const btn = this.querySelector('button[type=submit]'); btn.disabled = true; btn.style.opacity = '0.7'; btn.innerText = 'Memproses GOAL...'; return true;">
                        @csrf
                        <button type="submit" class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-semibold text-white rounded-xl transition-all hover:-translate-y-0.5"
                            style="background: linear-gradient(135deg, #2563eb, #1d4ed8); box-shadow: 0 4px 14px rgba(37,99,235,0.35);">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Approve Menjadi GOAL
                        </button>
                    </form>
                    <button type="button" onclick="openRejectPoModal('{{ $rfq->id }}', '{{ $rfq->rfq_number }}')"
                        class="w-full flex items-center justify-center gap-2 px-4 py-2 text-xs font-semibold rounded-xl transition-colors hover:bg-rose-100"
                        style="background: rgba(225,29,72,0.1); color: var(--accent-rose); border: 1px solid rgba(225,29,72,0.25);">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Tolak PO & Minta Revisi Harga / Upload Ulang
                    </button>
                </div>
            </div>
            @endif

            @if($rfq->canRejectGoal(auth()->user()))
            <div class="p-4 rounded-xl border border-rose-200 bg-rose-50/70 mt-4">
                <h3 class="text-sm font-semibold mb-1.5 text-rose-900">Koreksi Data Setelah GOAL</h3>
                <p class="text-xs mb-3 text-rose-700 leading-relaxed">
                    Ditemukan kesalahan data antara PO customer dan RFQ (misalnya perbedaan QTY atau harga)? Reject status GOAL agar Admin maupun Leader dapat merevisi data RFQ.
                </p>
                <button type="button" onclick="openRejectPoModal('{{ $rfq->id }}', '{{ $rfq->rfq_number }}', 'goal')"
                    class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition-all shadow-sm cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                    Reject GOAL &amp; Revisi Data
                </button>
            </div>
            @endif

            @if(!$rfq->isCancelled() && !empty($rfq->po_file_path))
            <div class="mt-4 flex flex-col gap-2">
                <a href="{{ route('rfq.view_po', $rfq) }}" target="_blank"
                   class="w-full flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium rounded-xl transition-colors"
                   style="background: rgba(16,185,129,0.1); color: var(--accent-emerald); border: 1px solid rgba(16,185,129,0.2);">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                    </svg>
                    Lihat Bukti PO Customer
                </a>

                @if($rfq->status === \App\Models\Rfq::STATUS_PO_PENDING_ADMIN && (auth()->user()->isAdminOrAbove() || $rfq->sales_id === auth()->id()))
                <form action="{{ route('rfq.cancel_po', $rfq) }}" method="POST"
                      onsubmit="return confirm('Apakah Anda yakin ingin membatalkan bukti PO ini? File bukti PO akan dihapus dan Anda dapat mengunggah kembali file PO yang benar.');">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold rounded-xl transition-colors hover:bg-rose-100"
                            style="background: #fff1f2; color: #e11d48; border: 1px dashed #f43f5e;"
                            title="Batalkan bukti PO yang salah dan upload ulang">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Batalkan / Ganti Bukti PO
                    </button>
                </form>
                @endif
            </div>
            @endif
        </div>
    </div>

    <!-- MODAL REJECT RFQ -->
    <div id="rejectModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 hidden">
        <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl border border-gray-100 animate-in">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    Tindak Lanjut / Penolakan RFQ
                </h3>
                <button type="button" onclick="closeRejectModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <p class="text-xs text-gray-600 mb-3" id="rejectModalSubtitle">Pilih tindakan untuk RFQ ini:</p>
            <form id="rejectForm" method="POST" action="" onsubmit="const btn = this.querySelector('button[type=submit]'); btn.disabled = true; btn.style.opacity = '0.7'; btn.innerText = 'Memproses...'; return true;">
                @csrf
                <!-- Pilihan Tipe Penolakan -->
                <div id="rejectActionRadioContainer" class="space-y-2 mb-4">
                    <label class="flex items-start gap-3 p-3 rounded-xl border border-amber-200 bg-amber-50/60 hover:bg-amber-50 cursor-pointer transition">
                        <input type="radio" name="action_type" value="revision" checked class="mt-0.5 text-amber-600 focus:ring-amber-500" onchange="updateRejectModalUI('revision')">
                        <div>
                            <span class="block text-xs font-bold text-amber-900">Kembalikan ke Admin (Minta Revisi HPP)</span>
                            <span class="block text-[11px] text-amber-700/90 leading-tight mt-0.5">RFQ tetap aktif. Admin Purchase akan diminta menghitung ulang harga/margin.</span>
                        </div>
                    </label>
                    <label class="flex items-start gap-3 p-3 rounded-xl border border-rose-200 bg-rose-50/60 hover:bg-rose-50 cursor-pointer transition">
                        <input type="radio" name="action_type" value="cancel" class="mt-0.5 text-rose-600 focus:ring-rose-500" onchange="updateRejectModalUI('cancel')">
                        <div>
                            <span class="block text-xs font-bold text-rose-900">Tolak & Batalkan RFQ (Reject Final)</span>
                            <span class="block text-[11px] text-rose-700/90 leading-tight mt-0.5">Status menjadi Cancelled. RFQ gugur dan tidak diproses lebih lanjut.</span>
                        </div>
                    </label>
                </div>
                <div class="mb-4">
                    <label for="modalRevisionNotes" id="labelRejectNotes" class="block text-xs font-semibold text-gray-700 mb-1">Catatan Revisi untuk Admin Purchase:</label>
                    <textarea id="modalRevisionNotes" name="revision_notes" rows="3" required class="w-full text-sm border-gray-300 rounded-xl focus:ring-rose-500 focus:border-rose-500" placeholder="Contoh: Margin item hardware terlalu tipis, tolong nego vendor turun 5%"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeRejectModal()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-xl transition">Batal</button>
                    <button type="submit" id="btnSubmitReject" class="px-4 py-2 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 rounded-xl transition shadow-sm">Kirim Revisi ke Admin</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL REJECT PO / REJECT GOAL -->
    <div id="rejectPoModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 hidden">
        <div class="bg-white rounded-2xl p-6 w-full max-w-md shadow-2xl border border-gray-100 animate-in">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-base font-bold text-gray-900 flex items-center gap-2">
                    <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span id="rejectPoModalTitle">Tolak Bukti PO Customer</span>
                </h3>
                <button type="button" onclick="closeRejectPoModal()" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <p class="text-xs text-gray-600 mb-4" id="rejectPoModalSubtitle">Masukkan alasan penolakan PO untuk Sales Marketing:</p>
            <form id="rejectPoForm" method="POST" action="" onsubmit="const btn = this.querySelector('button[type=submit]'); btn.disabled = true; btn.style.opacity = '0.7'; btn.innerText = 'Mengirim...'; return true;">
                @csrf
                <div class="mb-4">
                    <label for="modalPoRejectionReason" class="block text-xs font-semibold text-gray-700 mb-1">Alasan Penolakan / Catatan Revisi:</label>
                    <textarea id="modalPoRejectionReason" name="rejection_reason" rows="4" required minlength="3" class="w-full text-sm border-gray-300 rounded-xl focus:ring-rose-500 focus:border-rose-500" placeholder="Contoh: Nomor PO tidak cocok dengan nama PT customer, mohon upload ulang PO yang sesuai..."></textarea>
                </div>
                <div id="rejectGoalRemovePoContainer" class="mb-4 hidden p-3 rounded-xl bg-amber-50 border border-amber-200">
                    <label class="flex items-start gap-2.5 cursor-pointer text-xs text-amber-900">
                        <input type="checkbox" id="modalGoalRemovePoFile" name="remove_po_file" value="1" class="mt-0.5 rounded border-amber-400 text-rose-600 focus:ring-rose-500">
                        <span>
                            <strong class="block">Sekalian hapus file bukti PO lama</strong>
                            <span class="text-[11px] text-amber-800">Centang hanya jika file PO yang terupload salah. Biarkan kosong jika file PO sudah benar agar tetap tersimpan sebagai acuan &amp; bisa dipakai ulang.</span>
                        </span>
                    </label>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeRejectPoModal()" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 rounded-xl transition">Batal</button>
                    <button type="submit" id="btnSubmitRejectPo" class="px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition shadow-sm">Tolak &amp; Minta Upload Ulang</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openRejectPoModal(rfqId, rfqNumber, mode = 'po') {
            const modal = document.getElementById('rejectPoModal');
            const form = document.getElementById('rejectPoForm');
            const title = document.getElementById('rejectPoModalTitle');
            const subtitle = document.getElementById('rejectPoModalSubtitle');
            const textarea = document.getElementById('modalPoRejectionReason');
            const removeContainer = document.getElementById('rejectGoalRemovePoContainer');
            const removeCheckbox = document.getElementById('modalGoalRemovePoFile');
            const submitBtn = document.getElementById('btnSubmitRejectPo');

            if (mode === 'goal') {
                form.action = '/rfqs/' + rfqId + '/reject-goal';
                title.textContent = 'Reject Status GOAL (Revisi Data)';
                subtitle.textContent = 'Masukkan alasan penolakan status GOAL untuk RFQ ' + rfqNumber + ' agar Admin/Leader dapat mengedit ulang penawaran:';
                textarea.placeholder = 'Contoh: Pada PO customer tercatat QTY 2 unit, sedangkan di RFQ masih 1 unit...';
                submitBtn.textContent = 'Reject GOAL & Revisi Data';
                if (removeContainer) removeContainer.classList.remove('hidden');
                if (removeCheckbox) {
                    removeCheckbox.disabled = false;
                    removeCheckbox.checked = false;
                }
            } else {
                form.action = '/rfqs/' + rfqId + '/reject-po';
                title.textContent = 'Tolak Bukti PO Customer';
                subtitle.textContent = 'Masukkan alasan penolakan bukti PO untuk Sales terkait RFQ ' + rfqNumber + ':';
                textarea.placeholder = 'Contoh: Nomor PO tidak cocok dengan nama PT customer, mohon upload ulang PO yang sesuai...';
                submitBtn.textContent = 'Tolak & Minta Upload Ulang';
                if (removeContainer) removeContainer.classList.add('hidden');
                if (removeCheckbox) {
                    removeCheckbox.checked = false;
                    removeCheckbox.disabled = true;
                }
            }

            textarea.value = '';
            modal.classList.remove('hidden');
            setTimeout(() => textarea.focus(), 100);
        }

        function closeRejectPoModal() {
            document.getElementById('rejectPoModal').classList.add('hidden');
        }

        // Close on backdrop click
        document.getElementById('rejectPoModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeRejectPoModal();
        });
        function openRejectModal(rfqId, rfqNumber, isCancelOnly = false) {
            const modal = document.getElementById('rejectModal');
            const form = document.getElementById('rejectForm');
            const subtitle = document.getElementById('rejectModalSubtitle');
            const textarea = document.getElementById('modalRevisionNotes');
            const radioContainer = document.getElementById('rejectActionRadioContainer');

            form.action = '/rfqs/' + rfqId + '/reject';
            subtitle.textContent = isCancelOnly ? 'Batalkan / Tolak RFQ ' + rfqNumber + ':' : 'Pilih tindakan untuk RFQ ' + rfqNumber + ':';
            textarea.value = '';

            if (isCancelOnly) {
                if (radioContainer) radioContainer.classList.add('hidden');
                const cancelRadio = document.querySelector('input[name="action_type"][value="cancel"]');
                if (cancelRadio) cancelRadio.checked = true;
                updateRejectModalUI('cancel');
            } else {
                if (radioContainer) radioContainer.classList.remove('hidden');
                const defaultRadio = document.querySelector('input[name="action_type"][value="revision"]');
                if (defaultRadio) {
                    defaultRadio.checked = true;
                    updateRejectModalUI('revision');
                }
            }

            modal.classList.remove('hidden');
            setTimeout(() => textarea.focus(), 100);
        }

        function updateRejectModalUI(actionType) {
            const label = document.getElementById('labelRejectNotes');
            const btn = document.getElementById('btnSubmitReject');
            const textarea = document.getElementById('modalRevisionNotes');

            if (actionType === 'cancel') {
                if (label) label.textContent = 'Alasan Penolakan / Pembatalan RFQ (Wajib diisi):';
                if (textarea) textarea.placeholder = 'Contoh: Proyek tidak feasible / barang diskontinu / klien membatalkan penawaran...';
                if (btn) {
                    btn.textContent = 'Tolak & Batalkan RFQ';
                    btn.className = 'px-4 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-xl transition shadow-sm';
                }
            } else {
                if (label) label.textContent = 'Catatan Revisi untuk Admin Purchase:';
                if (textarea) textarea.placeholder = 'Contoh: Margin item hardware terlalu tipis, tolong nego vendor turun 5%';
                if (btn) {
                    btn.textContent = 'Kirim Revisi ke Admin';
                    btn.className = 'px-4 py-2 text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 rounded-xl transition shadow-sm';
                }
            }
        }

        function closeRejectModal() {
            document.getElementById('rejectModal').classList.add('hidden');
        }

        // Close on backdrop click
        document.getElementById('rejectModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeRejectModal();
        });

        async function downloadQuotationPdf(e, el) {
            e.preventDefault();
            const url = el.getAttribute('href');
            const labelSpan = el.querySelector('span');
            const origText = labelSpan ? labelSpan.textContent : '';
            if (labelSpan) labelSpan.textContent = 'Mengunduh...';
            el.style.pointerEvents = 'none';
            el.style.opacity = '0.75';
            try {
                const res = await fetch(url, { credentials: 'same-origin' });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const disp = res.headers.get('Content-Disposition') || '';
                let filename = '{{ $rfq->rfq_number }}_Penawaran.pdf';
                const match = disp.match(/filename\*?=(?:UTF-8'')?["']?([^"';\n]+)["']?/i);
                if (match && match[1]) filename = decodeURIComponent(match[1]);
                const blob = await res.blob();
                const blobUrl = window.URL.createObjectURL(new Blob([blob], { type: 'application/pdf' }));
                const a = document.createElement('a');
                a.style.display = 'none';
                a.href = blobUrl;
                a.download = filename;
                document.body.appendChild(a);
                a.click();
                setTimeout(() => {
                    window.URL.revokeObjectURL(blobUrl);
                    a.remove();
                }, 60000);
            } catch (err) {
                window.location.href = url;
            } finally {
                if (labelSpan) labelSpan.textContent = origText;
                el.style.pointerEvents = '';
                el.style.opacity = '';
            }
            return false;
        }
        function htmlToWhatsApp(html) {
            if (!html || typeof html !== 'string') return '';
            let raw = html.trim();
            if (!raw) return '';

            // Formatting tags mapping:
            // Bold: <b>, <strong> -> *text*
            // Italic: <i>, <em> -> _text_
            // Strikethrough: <s>, <del>, <strike> -> ~text~
            // Underline: <u> -> unwrap
            // Lists: <ul><li> -> • text, <ol><li> -> 1. text

            // Normalize newlines and non-breaking spaces
            let normalized = raw.replace(/\r\n|\r/g, '\n').replace(/&nbsp;/g, ' ');
            normalized = normalized.replace(/<br\s*\/?>/gi, '\n');

            const parser = new DOMParser();
            const doc = parser.parseFromString('<div>' + normalized + '</div>', 'text/html');
            const root = doc.body.firstElementChild || doc.body;

            function formatDelimiter(delim, inner) {
                if (!inner || !inner.trim()) return inner;
                const match = inner.match(/^(\s*)([\s\S]*?)(\s*)$/);
                if (match) {
                    const prefix = match[1];
                    const core = match[2];
                    const suffix = match[3];
                    if (!core) return inner;
                    return prefix + delim + core + delim + suffix;
                }
                return delim + inner.trim() + delim;
            }

            function walk(node) {
                let out = '';
                node.childNodes.forEach(child => {
                    if (child.nodeType === Node.TEXT_NODE) {
                        out += child.textContent;
                    } else if (child.nodeType === Node.ELEMENT_NODE) {
                        const tag = child.nodeName.toLowerCase();
                        switch (tag) {
                            case 'b':
                            case 'strong':
                                out += formatDelimiter('*', walk(child));
                                break;
                            case 'i':
                            case 'em':
                                out += formatDelimiter('_', walk(child));
                                break;
                            case 's':
                            case 'strike':
                            case 'del':
                                out += formatDelimiter('~', walk(child));
                                break;
                            case 'u':
                                out += walk(child);
                                break;
                            case 'p':
                            case 'div': {
                                const inner = walk(child);
                                const trimmed = inner.trim();
                                if (trimmed !== '') {
                                    if (out !== '' && !out.endsWith('\n')) out += '\n';
                                    out += trimmed + '\n';
                                } else if (out !== '' && !out.endsWith('\n\n')) {
                                    out += '\n';
                                }
                                break;
                            }
                            case 'li': {
                                const inner = walk(child);
                                const trimmed = inner.trim();
                                if (trimmed !== '') {
                                    const parentTag = child.parentElement ? child.parentElement.nodeName.toLowerCase() : '';
                                    if (parentTag === 'ul' || parentTag === 'ol') {
                                        out += trimmed;
                                    } else {
                                        if (out !== '' && !out.endsWith('\n')) out += '\n';
                                        out += '• ' + trimmed + '\n';
                                    }
                                }
                                break;
                            }
                            case 'ul': {
                                if (out !== '' && !out.endsWith('\n')) out += '\n';
                                child.childNodes.forEach(li => {
                                    if (li.nodeType === Node.ELEMENT_NODE && li.nodeName.toLowerCase() === 'li') {
                                        const liText = walk(li).trim();
                                        if (liText !== '') {
                                            out += '• ' + liText + '\n';
                                        }
                                    }
                                });
                                break;
                            }
                            case 'ol': {
                                if (out !== '' && !out.endsWith('\n')) out += '\n';
                                let idx = 1;
                                child.childNodes.forEach(li => {
                                    if (li.nodeType === Node.ELEMENT_NODE && li.nodeName.toLowerCase() === 'li') {
                                        const liText = walk(li).trim();
                                        if (liText !== '') {
                                            out += idx + '. ' + liText + '\n';
                                            idx++;
                                        }
                                    }
                                });
                                break;
                            }
                            default:
                                out += walk(child);
                                break;
                        }
                    }
                });
                return out;
            }

            let result = walk(root);
            result = result.replace(/\u00A0/g, ' ');
            result = result.replace(/[^\S\r\n]+\n/g, '\n');
            result = result.replace(/[^\S\r\n]{2,}/g, ' ');
            result = result.replace(/\n{3,}/g, '\n\n');
            return result.trim();
        }
        window.htmlToWhatsApp = htmlToWhatsApp;

</script>

</x-app-layout>
