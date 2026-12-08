<style>
    .layout-root,
    .main-content {
        overflow: clip !important;
    }
    .dashboard-scroll-area {
        position: relative;
    }
    .custom-scrollbar::-webkit-scrollbar {
        height: 8px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
    .rte-editor ul, .mini-rich-editor ul {
        list-style-type: disc !important;
        padding-left: 1.25rem !important;
        margin: 0.25rem 0 !important;
    }
    .rte-editor ol, .mini-rich-editor ol {
        list-style-type: decimal !important;
        padding-left: 1.25rem !important;
        margin: 0.25rem 0 !important;
    }
    .rte-editor:empty:before, .mini-rich-editor:empty:before {
        content: attr(placeholder);
        color: #94a3b8;
        pointer-events: none;
        display: block;
    }
</style>
<x-app-layout>
    <div class="space-y-6">

        {{-- Header Breadcrumb & Actions --}}
        <div class="flex flex-col gap-4 mb-6 sm:flex-row sm:items-center sm:justify-between animate-in">
            <div class="flex items-center gap-3">
                <a href="{{ route('rfq.show', $rfq) }}"
                   class="p-2.5 rounded-xl border border-slate-200 bg-white shadow-xs hover:bg-slate-50 transition-colors text-slate-500 hover:text-slate-800"
                   title="Kembali ke Detail RFQ">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-xl font-bold font-mono text-slate-900 tracking-tight">Kalkulasi HPP &amp; Penawaran: {{ $rfq->rfq_number }}</h1>
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-blue-50 text-blue-700 border border-blue-200">
                            {{ $rfq->type }}
                        </span>
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                            {{ $rfq->status }}
                        </span>
                    </div>
                    <div class="text-xs text-slate-500 mt-1 flex flex-wrap items-center gap-2">
                        <span>Customer: <strong class="text-slate-700">{{ $rfq->customer_name }}</strong></span>
                        <span class="text-slate-300">&bull;</span>
                        <span>Sales: <strong class="text-slate-700">{{ $rfq->sales_name }}</strong></span>
                        @if(($rfq->customer?->ongkir_pedia ?? 0) > 0)
                            <span class="text-slate-300">&bull;</span>
                            <span class="text-blue-600 bg-blue-50 px-2 py-0.5 rounded text-[11px] font-medium border border-blue-100 flex items-center gap-1">
                                🚚 Ongkir Default Customer: <b>Rp {{ number_format($rfq->customer->ongkir_pedia, 0, ',', '.') }}</b>
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                <button type="button" onclick="openQuotationPreview(false)" class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-slate-700 bg-white border border-slate-300 rounded-xl hover:bg-slate-50 shadow-2xs hover:shadow-xs transition active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <span>Preview Penawaran</span>
                </button>
                <span class="text-xs font-medium text-slate-500 hidden sm:inline">Total Item: <strong class="text-slate-800" id="header-total-items">{{ $rfq->items->count() }}</strong></span>
                <a href="{{ route('rfq.show', $rfq) }}" class="px-4 py-2 text-xs font-semibold text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 shadow-xs transition">
                    Batal
                </a>
            </div>
        </div>

        <form action="{{ route('rfq.submit_price', $rfq) }}" method="POST" id="price-calculation-form" novalidate onsubmit="return validatePriceFormSubmit(event)">
            @csrf
            
            {{-- Validation Error Summary Banner --}}
            @if ($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-rose-50 border-2 border-rose-300 text-rose-800 shadow-sm animate-in">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center font-bold shadow-xs flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                        <div class="flex-1">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-rose-950 mb-1">Gagal Menyimpan HPP &amp; Margin:</h4>
                            <ul class="text-xs text-rose-700 list-disc list-inside space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Autosave Restore Banner --}}
            <div id="draft-restore-banner" class="hidden mb-6 p-4 rounded-2xl bg-gradient-to-r from-blue-50 via-indigo-50/50 to-white border-2 border-blue-200 text-slate-800 shadow-sm animate-in">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3.5">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center font-bold shadow-xs flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold text-blue-950 uppercase tracking-wider">Draf Belum Disubmit Terdeteksi</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">Autosave</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-0.5" id="draft-time-text">Sistem menemukan draf tersimpan dari sesi sebelumnya di browser ini.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 self-end sm:self-center">
                        <button type="button" onclick="discardDraft()" class="px-3.5 py-2 text-xs font-semibold text-slate-600 hover:text-rose-600 bg-white hover:bg-rose-50 rounded-xl border border-slate-200 hover:border-rose-200 transition shadow-2xs cursor-pointer">
                            Abaikan &amp; Hapus Draf
                        </button>
                        <button type="button" onclick="restoreDraft()" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 active:scale-95 rounded-xl shadow-xs transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>Pulihkan Draf Sekarang</span>
                        </button>
                    </div>
                </div>
            </div>
            {{-- Alert Catatan dari Sales (jika ada) --}}
            @if($rfq->notes)
            <div class="mb-6 p-4 rounded-2xl bg-amber-50/90 border border-amber-200 text-amber-900 shadow-xs animate-in">
                <div class="flex items-center gap-2 font-bold text-sm text-amber-800 mb-1">
                    <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                    <span>Catatan dari Sales ({{ $rfq->sales_name }}):</span>
                    @if($rfq->items->count() === 0)
                        <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-700 border border-rose-200">Item belum dirinci oleh Sales</span>
                    @endif
                </div>
                <div class="text-xs text-amber-900 leading-relaxed font-medium pl-7">{!! \App\Helpers\RfqNoteHelper::renderHtml($rfq->notes) !!}</div>
            </div>
            @endif

            {{-- Alert Catatan Revisi (jika ada) --}}
            @if($rfq->revision_notes)
            <div class="mb-6 p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 shadow-xs animate-in">
                <div class="flex flex-wrap items-center gap-2 font-bold text-sm text-amber-900 mb-1">
                    <svg class="w-5 h-5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>Catatan Arahan Revisi{{ $rfq->revisionAuthor ? ' dari ' . $rfq->revisionAuthor->name . ' (' . ($rfq->revisionAuthor->crm_title ?? $rfq->revisionAuthor->role ?? 'User') . ')' : '' }}:</span>
                    @if($rfq->revision_at)
                        <span class="text-xs font-normal text-amber-700/80">&bull; {{ $rfq->revision_at->format('d M Y, H:i') }}</span>
                    @endif
                </div>
                <p class="text-xs text-amber-900 leading-relaxed font-medium pl-7">{{ $rfq->revision_notes }}</p>
            </div>
            @endif
            
            @php
                $blocks = [];
                $topLevelItems = $rfq->items->filter(fn($it) => empty($it->parent_id));
                if ($rfq->type === 'Non Projek') {
                    $blocks[] = [
                        'key' => 'non_projek',
                        'title' => 'Daftar Item Permintaan Non-Projek',
                        'items' => $topLevelItems,
                        'categoryName' => null,
                    ];
                } else {
                    foreach (['Hardware', 'Material Support', 'Jasa Pemasangan'] as $cat) {
                        $catItems = $topLevelItems->filter(function($it) use ($cat) {
                            return \App\Models\RfqItem::normalizeCategory($it->category) === $cat;
                        });
                        $blocks[] = [
                            'key' => \Illuminate\Support\Str::slug($cat, '_'),
                            'title' => 'Blok ' . $cat,
                            'items' => $catItems,
                            'categoryName' => $cat,
                        ];
                    }
                    $uncat = $topLevelItems->filter(function($it) {
                        return empty($it->category);
                    });
                    if ($uncat->count() > 0) {
                        $blocks[] = [
                            'key' => 'uncategorized',
                            'title' => 'Item Lainnya',
                            'items' => $uncat,
                            'categoryName' => null,
                        ];
                    }
                }
                $globalItemIndex = 1;
            @endphp

            @foreach($blocks as $block)
            @php 
                $categoryName = $block['categoryName'];
                $categoryItems = $block['items'];
                $blockKey = $block['key'];

                // Visual styling tematik per blok agar kontras, tegas, dan mudah dibedakan
                $theme = match($categoryName) {
                    'Hardware' => [
                        'dot' => 'bg-blue-600 ring-blue-100',
                        'border' => 'border-blue-300/90',
                        'badge' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'badge_text' => 'Kategori Utama',
                        'btn_add' => 'bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white shadow-blue-500/20',
                    ],
                    'Material Support' => [
                        'dot' => 'bg-amber-500 ring-amber-100',
                        'border' => 'border-amber-300/90',
                        'badge' => 'bg-amber-50 text-amber-800 border-amber-300',
                        'badge_text' => 'Dilebur di Penawaran',
                        'btn_add' => 'bg-amber-600 hover:bg-amber-700 active:bg-amber-800 text-white shadow-amber-500/20',
                    ],
                    'Jasa Pemasangan' => [
                        'dot' => 'bg-indigo-600 ring-indigo-100',
                        'border' => 'border-indigo-300/90',
                        'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                        'badge_text' => 'Dilebur di Penawaran',
                        'btn_add' => 'bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white shadow-indigo-500/20',
                    ],
                    default => [
                        'dot' => 'bg-slate-700 ring-slate-200',
                        'border' => 'border-slate-300',
                        'badge' => 'bg-slate-100 text-slate-700 border-slate-300',
                        'badge_text' => 'Daftar Item',
                        'btn_add' => 'bg-slate-800 hover:bg-slate-900 active:bg-black text-white shadow-slate-500/20',
                    ],
                };
            @endphp
            
            <div class="mb-10" id="block-section-{{ $blockKey }}">
                {{-- Centered Block Divider Header --}}
                <div class="relative flex items-center justify-center my-7">
                    <div class="absolute inset-0 flex items-center" aria-hidden="true">
                        <div class="w-full border-t-2 border-slate-300/80"></div>
                    </div>
                    <div class="relative inline-flex items-center gap-3 bg-white px-6 py-2.5 sm:px-8 sm:py-3 rounded-2xl border-2 {{ $theme['border'] }} shadow-md hover:shadow-lg transition-all duration-200">
                        <span class="w-3.5 h-3.5 rounded-full {{ $theme['dot'] }} ring-4 flex-shrink-0 animate-pulse"></span>
                        <h2 class="text-sm sm:text-base font-black text-slate-800 tracking-wider uppercase">
                            {{ $block['title'] }}
                        </h2>
                        @if(!empty($theme['badge_text']))
                        <span class="hidden sm:inline-flex px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase {{ $theme['badge'] }}">
                            {{ $theme['badge_text'] }}
                        </span>
                        @endif
                    </div>
                </div>

                {{-- Block Actions Toolbar --}}
                <div class="flex flex-wrap items-center justify-end gap-2.5 mb-4">
                    @if($rfq->type === 'Projek' && $categoryName === 'Material Support')
                    <div class="inline-flex items-center gap-1.5 bg-amber-50 px-3 py-1.5 rounded-xl border border-amber-300 text-xs shadow-2xs">
                        <label class="text-[11px] font-bold text-amber-900 flex items-center gap-1 cursor-pointer" for="material_package_unit" title="Satuan baris Material Support pada dokumen PDF Quotation klien">
                            <svg class="w-3.5 h-3.5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                            <span>Satuan Penawaran:</span>
                        </label>
                        <input type="text" name="material_package_unit" id="material_package_unit" list="package-units-material"
                               value="{{ old('material_package_unit', $rfq->material_package_unit ?? 'Lot') }}"
                               class="w-20 px-2 py-0.5 text-xs font-black text-center text-amber-950 bg-white border border-amber-300 rounded-lg focus:ring-1 focus:ring-amber-500 outline-none uppercase"
                               placeholder="Lot">
                        <datalist id="package-units-material">
                            <option value="Lot"></option>
                            <option value="Paket"></option>
                            <option value="Set"></option>
                            <option value="Unit"></option>
                        </datalist>
                    </div>
                    @endif

                    @if($rfq->type === 'Projek' && $categoryName === 'Jasa Pemasangan')
                    <div class="inline-flex items-center gap-1.5 bg-indigo-50 px-3 py-1.5 rounded-xl border border-indigo-200 text-xs shadow-2xs">
                        <label class="text-[11px] font-bold text-indigo-900 flex items-center gap-1 cursor-pointer" for="jasa_package_unit" title="Satuan baris Jasa Pemasangan pada dokumen PDF Quotation klien">
                            <svg class="w-3.5 h-3.5 text-indigo-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                            <span>Satuan Penawaran:</span>
                        </label>
                        <input type="text" name="jasa_package_unit" id="jasa_package_unit" list="package-units-jasa"
                               value="{{ old('jasa_package_unit', $rfq->jasa_package_unit ?? 'Lot') }}"
                               class="w-20 px-2 py-0.5 text-xs font-black text-center text-indigo-950 bg-white border border-indigo-300 rounded-lg focus:ring-1 focus:ring-indigo-500 outline-none uppercase"
                               placeholder="Lot">
                        <datalist id="package-units-jasa">
                            <option value="Lot"></option>
                            <option value="Paket"></option>
                            <option value="Projek"></option>
                            <option value="Unit"></option>
                        </datalist>
                    </div>
                    @endif

                    @if($categoryName === 'Material Support')
                    <button type="button" onclick="calculateAndApplyMiscellaneousMaterial('{{ $blockKey }}')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-amber-900 bg-amber-100 hover:bg-amber-200 active:bg-amber-300 border border-amber-300 rounded-xl transition-all shadow-2xs hover:shadow-xs active:scale-95 cursor-pointer"
                        title="Hitung otomatis 15% dari total harga jual barang material support">
                        <svg class="w-3.5 h-3.5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span>Hitung Miscelanious (15%)</span>
                    </button>
                    @endif

                    <span class="inline-flex items-center gap-1.5 text-xs bg-white text-slate-800 font-bold px-3.5 py-2 rounded-xl border border-slate-300 shadow-2xs" id="block-count-badge-{{ $blockKey }}">
                        <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        {{ $categoryItems->count() }} Item
                    </span>

                    <div class="inline-flex items-center bg-white p-1 rounded-xl border border-slate-300 shadow-2xs">
                        <input type="number" id="bulk-qty-{{ $blockKey }}" value="1" min="1" max="50" step="1"
                               class="w-14 px-2 py-1 text-xs font-black text-center text-slate-800 bg-slate-50 rounded-lg border border-slate-200 focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition mr-1.5"
                               title="Ketik jumlah item yang ingin ditambahkan (misal: 14)"
                               onkeydown="if(event.key === 'Enter'){ event.preventDefault(); addMultiplePriceItems('{{ $categoryName }}', '{{ $blockKey }}'); }">
                        <button type="button" onclick="addMultiplePriceItems('{{ $categoryName }}', '{{ $blockKey }}')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white {{ $theme['btn_add'] }} rounded-lg transition-all shadow-sm hover:shadow active:scale-95 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                            <span>+ Tambah Item</span>
                        </button>
                    </div>
                </div>

                @if($categoryName === 'Jasa Pemasangan')
                <div class="mb-5 bg-gradient-to-r from-amber-50/80 via-white to-amber-50/40 rounded-2xl border border-amber-200 p-4 lg:p-5 shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-3 pb-3 border-b border-amber-200/80">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center font-bold shadow-xs">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                            </div>
                            <div>
                                <h3 class="text-xs font-bold text-amber-950 uppercase tracking-wider">Kalkulator Teknisi (MP) &amp; Akomodasi Pedia</h3>
                                <p class="text-[11px] text-amber-800">Tentukan durasi pengerjaan dan tarif per hari, lalu terapkan otomatis untuk kalkulasi HPP internal (otomatis disembunyikan &amp; dilebur ke jasa utama di PDF penawaran klien).</p>
                            </div>
                        </div>
                        <span class="text-[11px] bg-amber-100 text-amber-800 font-semibold px-2.5 py-0.5 rounded-full border border-amber-300">
                            Internal HPP • Dilebur di PDF
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 items-end">
                        <div>
                            <label class="text-[11px] font-bold text-slate-700 mb-1 block">
                                Durasi Pengerjaan <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative rounded-xl shadow-2xs">
                                <input type="number" id="calc-mp-days" value="1" min="1" step="1"
                                       class="w-full text-xs font-bold text-center border-slate-300 rounded-xl focus:border-amber-500 focus:ring-amber-500"
                                       oninput="updateMpCalcSummary()">
                                <span class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-xs font-semibold text-slate-500">Hari</span>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[11px] font-bold text-slate-700 block">Tarif MP Pedia / Hari</label>
                                <span class="text-[10px] text-slate-500 font-normal">(bisa diedit)</span>
                            </div>
                            <div class="relative rounded-xl shadow-2xs">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rp</span>
                                <input type="text" inputmode="numeric" id="calc-mp-rate"
                                       value="{{ number_format($mpPediaRate, 0, ',', '.') }}"
                                       class="w-full pl-9 pr-3 text-xs font-bold text-slate-800 border-slate-300 rounded-xl rupiah-input focus:border-amber-500 focus:ring-amber-500"
                                       oninput="updateMpCalcSummary()">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[11px] font-bold text-slate-700 block">Akomodasi &amp; Transport / Hari</label>
                                <span class="text-[10px] text-slate-500 font-normal">(bensin, tol, makan)</span>
                            </div>
                            <div class="relative rounded-xl shadow-2xs">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rp</span>
                                <input type="text" inputmode="numeric" id="calc-transport-rate"
                                       value="207.900"
                                       class="w-full pl-9 pr-3 text-xs font-bold text-slate-800 border-slate-300 rounded-xl rupiah-input focus:border-amber-500 focus:ring-amber-500"
                                       oninput="updateMpCalcSummary()">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="text-[11px] font-bold text-slate-700 block">Mobdemob (Mobilisasi Logistik)</label>
                                <span class="text-[10px] text-slate-500 font-normal">(antar alat &amp; tim)</span>
                            </div>
                            <div class="relative rounded-xl shadow-2xs">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rp</span>
                                <input type="text" inputmode="numeric" id="calc-mobdemob-rate"
                                       value="0"
                                       class="w-full pl-9 pr-3 text-xs font-bold text-slate-800 border-slate-300 rounded-xl rupiah-input focus:border-amber-500 focus:ring-amber-500"
                                       oninput="updateMpCalcSummary()" placeholder="0">
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t border-amber-200/80 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <span class="text-slate-600">
                                MP: <strong class="text-amber-900 font-mono" id="summary-mp-total">Rp {{ number_format($mpPediaRate, 0, ',', '.') }}</strong>
                            </span>
                            <span class="text-slate-300">|</span>
                            <span class="text-slate-600">
                                Akomodasi: <strong class="text-amber-900 font-mono" id="summary-transport-total">Rp 207.900</strong>
                            </span>
                            <span class="text-slate-300">|</span>
                            <span class="text-slate-600">
                                Mobdemob: <strong class="text-amber-900 font-mono" id="summary-mobdemob-total">Rp 0</strong>
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="applyMpItemToTable('{{ $blockKey }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-amber-900 bg-amber-100 hover:bg-amber-200 border border-amber-300 rounded-xl transition shadow-2xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>+ MP Pedia</span>
                            </button>
                            <button type="button" onclick="applyTransportItemToTable('{{ $blockKey }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-amber-900 bg-amber-100 hover:bg-amber-200 border border-amber-300 rounded-xl transition shadow-2xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>+ Akomodasi</span>
                            </button>
                            <button type="button" onclick="applyMobdemobItemToTable('{{ $blockKey }}')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-amber-900 bg-amber-100 hover:bg-amber-200 border border-amber-300 rounded-xl transition shadow-2xs">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>+ Mobdemob</span>
                            </button>
                            <button type="button" onclick="applyAllLaborAndMobdemob('{{ $blockKey }}')"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-amber-600 hover:bg-amber-700 rounded-xl transition shadow-xs">
                                <span>⚡ Terapkan Semua</span>
                            </button>
                        </div>
                    </div>
                </div>
                @endif
                        
                <div class="space-y-5" id="items-container-{{ $blockKey }}">
                    <div id="empty-state-{{ $blockKey }}" class="{{ $categoryItems->count() > 0 ? 'hidden ' : '' }}bg-white rounded-2xl border border-dashed border-slate-300 p-8 text-center">
                        <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center mb-2.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                        </div>
                        <p class="text-xs font-semibold text-slate-600 mb-0.5">Belum ada item di {{ $block['title'] }}</p>
                        <p class="text-[11px] text-slate-400 mb-3">Klik tombol tambah untuk mulai mengisi rincian HPP barang pada blok ini.</p>
                        <div class="flex items-center justify-center gap-2">
                            <button type="button" onclick="addNewPriceItem('{{ $categoryName }}', '{{ $blockKey }}')"
                                class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white {{ $theme['btn_add'] }} rounded-xl transition-all shadow-sm hover:shadow active:scale-95 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                <span>Tambah Item ke {{ $block['title'] }}</span>
                            </button>
                        </div>
                    </div>

                    @foreach($categoryItems as $item)
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm hover:shadow-md transition-all duration-200 overflow-hidden item-card-row" id="card-item-{{ $item->id }}">
                        
                        {{-- Card Header --}}
                        <div class="px-6 py-3.5 bg-gradient-to-r from-slate-50 via-slate-50/50 to-white border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-blue-600 text-white font-bold text-xs flex items-center justify-center shadow-xs item-badge-num">
                                    #{{ $loop->iteration }}
                                </span>
                                <div>
                                    <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                                        <span id="display-name-{{ $item->id }}">{{ $item->product_name }}</span>
                                        @if($categoryName)
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                                {{ $categoryName }}
                                            </span>
                                        @endif
                                        @if($item->isHiddenFromQuotation())
                                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                Internal HPP (Dilebur di PDF)
                                            </span>
                                        @endif
                                    </h3>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <label class="relative inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-50 hover:bg-indigo-50 border border-slate-300 hover:border-indigo-300 rounded-xl cursor-pointer transition select-none shadow-2xs text-xs font-bold text-slate-700">
                                    <input type="checkbox" name="items[{{ $item->id }}][is_bundle]" value="1"
                                           id="toggle-bundle-{{ $item->id }}"
                                           class="sr-only peer top-0 left-0"
                                           onchange="toggleBundleMode('{{ $item->id }}')"
                                           {{ $item->isBundle() ? 'checked' : '' }}>
                                    <div class="w-7 h-3.5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[1px] after:left-[1px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-indigo-600 relative"></div>
                                    <span class="flex items-center gap-1 peer-checked:text-indigo-700">
                                        <span>🖥️</span> <span>Mode PC Rakitan</span>
                                    </span>
                                </label>
                                <div class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 shadow-2xs">
                                    Qty Target: <span class="text-blue-600 font-bold" id="badge-qty-{{ $item->id }}">{{ (float)$item->qty }}</span> <span id="badge-unit-{{ $item->id }}">{{ $item->unit ?? ($categoryName === 'Material Support' ? 'Lot' : 'Unit') }}</span>
                                </div>
                                <div class="px-3 py-1 bg-emerald-50 border border-emerald-200 rounded-lg text-xs font-bold text-emerald-800 shadow-2xs font-mono flex items-center gap-1">
                                    <span>Total:</span>
                                    <span id="badge-total-{{ $item->id }}">Rp {{ number_format((float)$item->price_after_margin * ((float)$item->qty ?: 1), 0, ',', '.') }}</span>
                                </div>
                                <button type="button" onclick="deletePriceItem('{{ $item->id }}', '{{ $blockKey }}')"
                                    class="p-1.5 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 border border-transparent hover:border-rose-200 transition"
                                    title="Hapus Item">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>

                        {{-- Card Body Reguler: 3 Clean Balanced Columns Grid --}}
                        <div id="regular-body-{{ $item->id }}" class="p-5 lg:p-6 grid grid-cols-1 lg:grid-cols-3 gap-6" style="{{ $item->isBundle() ? 'display: none;' : '' }}">
                            
                            {{-- COL 1: Info Barang & Vendor --}}
                            <div class="space-y-3 flex flex-col justify-between h-full">
                                <div class="space-y-3 flex-1 flex flex-col">
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                                        <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            1. Deskripsi &amp; Vendor
                                        </span>
                                    </div>

                                    <input type="hidden" name="items[{{ $item->id }}][category]" value="{{ $categoryName }}">

                                    <div>
                                        <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Nama Item / Produk <span class="text-rose-500">*</span></label>
                                        <input type="text" name="items[{{ $item->id }}][product_name]" value="{{ old('items.'.$item->id.'.product_name', $item->product_name) }}"
                                               class="w-full text-xs font-semibold text-slate-800 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 shadow-2xs"
                                               oninput="document.getElementById('display-name-{{ $item->id }}').innerText = this.value" required>
                                    </div>

                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <div class="flex items-center gap-1.5">
                                                <label class="text-[11px] font-semibold text-slate-600 block">Vendor / Supplier</label>
                                                <span class="text-[10px] text-slate-400 font-normal">(bisa ketik langsung)</span>
                                            </div>
                                        </div>
                                        <div class="relative">
                                            <input type="text"
                                                   name="items[{{ $item->id }}][vendor_name]"
                                                   id="vendor-input-{{ $item->id }}"
                                                   list="vendor-datalist"
                                                   value="{{ old('items.'.$item->id.'.vendor_name', $item->vendor->nama_vendor ?? '') }}"
                                                   class="vendor-input-field w-full text-xs text-slate-800 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 shadow-2xs font-medium placeholder:text-slate-400"
                                                   placeholder="Ketik langsung nama vendor / supplier...">
                                        </div>
                                    </div>

                                    {{-- Link Referensi Pembelian (INTERNAL ONLY — tidak muncul di PDF/Preview klien) --}}
                                    <div x-data="{ linkRef: '{{ addslashes(old('items.'.$item->id.'.link_referensi', $item->link_referensi ?? '')) }}' }">
                                        <label class="text-[11px] font-semibold text-slate-600 mb-1 flex items-center gap-1">
                                            <svg class="w-3 h-3 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                            Link Pembelian
                                            <span class="text-[10px] text-amber-500 font-normal">(internal)</span>
                                        </label>
                                        <div class="flex items-center gap-1">
                                            <input type="url"
                                                   name="items[{{ $item->id }}][link_referensi]"
                                                   x-model="linkRef"
                                                   value="{{ old('items.'.$item->id.'.link_referensi', $item->link_referensi ?? '') }}"
                                                   class="w-full text-xs text-slate-800 border-slate-200 rounded-xl focus:border-amber-400 focus:ring-amber-400 shadow-2xs placeholder:text-slate-400"
                                                   placeholder="https://www.tokopedia.com/...">
                                            <a x-show="linkRef && (linkRef.startsWith('http') || linkRef.includes('.'))"
                                               x-bind:href="linkRef.startsWith('http') ? linkRef : 'https://' + linkRef"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               title="Buka link di tab baru"
                                               class="flex-shrink-0 p-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-600 transition-colors"
                                               style="display:none;">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                            </a>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Qty <span class="text-rose-500">*</span></label>
                                            <input type="number" name="items[{{ $item->id }}][qty]" id="qty-{{ $item->id }}" value="{{ old('items.'.$item->id.'.qty', (int) $item->qty) }}"
                                                   class="w-full text-xs font-bold text-center border-slate-200 rounded-xl calc-trigger focus:border-blue-500 focus:ring-blue-500 shadow-2xs"
                                                   oninput="document.getElementById('badge-qty-{{ $item->id }}').innerText = this.value" required min="1">
                                        </div>
                                        <div>
                                            <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Satuan</label>
                                            <input type="text" name="items[{{ $item->id }}][unit]" value="{{ old('items.'.$item->id.'.unit', $item->unit ?? ($categoryName === 'Material Support' ? 'Lot' : 'Unit')) }}"
                                                   class="w-full text-xs text-center border-slate-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 shadow-2xs" placeholder="{{ $categoryName === 'Material Support' ? 'Lot' : 'Unit / Pcs' }}"
                                                   oninput="const bu = document.getElementById('badge-unit-{{ $item->id }}'); if(bu) bu.innerText = this.value || '{{ $categoryName === 'Material Support' ? 'Lot' : 'Unit' }}'">
                                        </div>
                                    </div>

                                    <div class="flex-1 flex flex-col mini-rich-editor-wrapper mini-rich-wrapper" id="rte-desc-{{ $item->id }}">
                                        <label class="text-[11px] font-semibold text-slate-600 mb-1 flex items-center justify-between">
                                            <span>Spesifikasi / Keterangan Item</span>
                                            <span class="inline-flex items-center gap-0.5 bg-slate-100 rounded-lg p-0.5 border border-slate-200">
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] font-bold text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="bold" title="Bold">B</button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] italic font-serif text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="italic" title="Italic">I</button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] underline text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="underline" title="Underline">U</button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] line-through text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="strikeThrough" title="Strikethrough">S</button>
                                        <div class="relative inline-flex items-center rte-color-wrapper">
                                            <button type="button" onmousedown="event.preventDefault()" class="rte-color-btn px-1.5 py-0.5 text-[11px] font-bold text-slate-700 hover:bg-white rounded transition cursor-pointer flex flex-col items-center justify-center leading-none" title="Warna Teks">
                                                <span class="font-bold">A</span>
                                                <span class="rte-color-bar w-3 h-[2px] bg-red-600 rounded-full mt-0.5"></span>
                                            </button>
                                            <div class="rte-color-palette hidden absolute z-50 top-full right-0 sm:left-0 sm:right-auto mt-1 bg-white border border-slate-200 rounded-xl shadow-lg p-2 flex items-center gap-1.5">
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-slate-900 border border-slate-300 hover:scale-110 transition cursor-pointer" data-color="#0f172a" title="Hitam (Default)"></button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-red-600 border border-red-300 hover:scale-110 transition cursor-pointer" data-color="#dc2626" title="Merah"></button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-blue-600 border border-blue-300 hover:scale-110 transition cursor-pointer" data-color="#2563eb" title="Biru"></button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-emerald-600 border border-emerald-300 hover:scale-110 transition cursor-pointer" data-color="#16a34a" title="Hijau"></button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-amber-500 border border-amber-300 hover:scale-110 transition cursor-pointer" data-color="#d97706" title="Oranye / Amber"></button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-purple-600 border border-purple-300 hover:scale-110 transition cursor-pointer" data-color="#9333ea" title="Ungu"></button>
                                                <label class="w-4 h-4 rounded-full border border-slate-300 cursor-pointer overflow-hidden relative flex items-center justify-center bg-gradient-to-tr from-rose-500 via-amber-400 to-blue-500 hover:scale-110 transition" title="Pilih Warna Custom">
                                                    <input type="color" class="rte-custom-color absolute opacity-0 w-0 h-0 pointer-events-none" value="#dc2626">
                                                </label>
                                            </div>
                                        </div>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="insertUnorderedList" title="Bullet List">&bull;</button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="insertOrderedList" title="Numbered List">1.</button>
                                            </span>
                                        </label>
                                        @php $itemSpec = old('items.'.$item->id.'.description', $item->description ?: $item->detail_item); @endphp
                                        <div contenteditable="true"
                                             class="rte-editor mini-rich-editor w-full flex-1 min-h-[130px] text-xs border border-slate-200 rounded-xl p-3 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 shadow-2xs leading-relaxed bg-white overflow-auto"
                                             placeholder="Part number, spesifikasi teknis, atau keterangan barang...">{!! \App\Helpers\RfqNoteHelper::renderHtml($itemSpec) !!}</div>
                                        <textarea name="items[{{ $item->id }}][description]" rows="5"
                                                  style="display:none;"
                                                  class="hidden"
                                                  oninput="syncBundleDescription('{{ $item->id }}', this.value, 'regular')">{{ $itemSpec }}</textarea>
                                    </div>
                                </div>
                            </div>

                            {{-- COL 2: Modal & Biaya Logistik (HPP Components) --}}
                            <div class="space-y-3 bg-slate-50/70 p-4 rounded-xl border border-slate-200/80 flex flex-col justify-between">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between border-b border-slate-200/80 pb-1.5">
                                        <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                            2. Biaya Modal Exclude PPN (HPP)
                                        </span>
                                    </div>

                                    <div>
                                        <label class="text-[11px] font-bold text-slate-700 mb-1 flex items-center justify-between">
                                            <span>HPP Dasar / Modal Satuan (Exclude PPN) <span class="text-rose-500">*</span></span>
                                            <span class="text-[10px] bg-amber-100 text-amber-800 border border-amber-200/80 px-1.5 py-0.5 rounded font-mono font-bold">Ex PPN</span>
                                        </label>
                                        <div class="relative rounded-xl shadow-2xs">
                                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rp</span>
                                            @php
                                                $oldHpp = old('items.'.$item->id.'.hpp');
                                                $valHpp = $oldHpp !== null ? $oldHpp : (($item->hpp && (float)$item->hpp > 0) ? number_format((float)$item->hpp, 0, ',', '.') : '');
                                            @endphp
                                            <input type="text" inputmode="numeric" name="items[{{ $item->id }}][hpp]" id="hpp-{{ $item->id }}" data-item-id="{{ $item->id }}"
                                                   value="{{ $valHpp }}"
                                                   class="w-full pl-9 pr-3 text-sm font-bold text-slate-800 border-slate-200 rounded-xl rupiah-input calc-trigger focus:border-indigo-500 focus:ring-indigo-500"
                                                   required placeholder="0">
                                        </div>
                                    </div>

                                    <div class="space-y-2.5">
                                        <div>
                                            <label class="text-[11px] font-semibold text-slate-600 mb-1 flex items-center justify-between">
                                                <span>Ongkir ke Pedia <span class="text-[10px] text-slate-400 font-normal">(dari Vendor)</span></span>
                                                <span class="text-[10px] bg-slate-200/80 px-1.5 py-0.5 rounded text-slate-600 font-mono">Inbound</span>
                                            </label>
                                            <div class="relative rounded-xl shadow-2xs">
                                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-medium text-slate-400">Rp</span>
                                                @php
                                                    $oldBiayaKirim = old('items.'.$item->id.'.biaya_kirim');
                                                    $valBiayaKirim = $oldBiayaKirim !== null ? $oldBiayaKirim : (($item->biaya_kirim && (float)$item->biaya_kirim > 0) ? number_format((float)$item->biaya_kirim, 0, ',', '.') : '0');
                                                @endphp
                                                <input type="text" inputmode="numeric" name="items[{{ $item->id }}][biaya_kirim]" id="biaya-kirim-{{ $item->id }}" data-item-id="{{ $item->id }}"
                                                       value="{{ $valBiayaKirim }}"
                                                       class="w-full pl-9 pr-3 text-xs font-semibold text-slate-800 border-slate-200 rounded-xl rupiah-input calc-trigger focus:border-indigo-500 focus:ring-indigo-500"
                                                       placeholder="0">
                                            </div>
                                        </div>

                                        <div>
                                            <label class="text-[11px] font-semibold text-blue-700 mb-1 flex items-center justify-between">
                                                <span>Ongkir dari Pedia <span class="text-[10px] text-blue-500 font-normal">(ke Customer)</span></span>
                                                <span class="text-[10px] bg-blue-100 px-1.5 py-0.5 rounded text-blue-700 font-mono font-medium">Outbound</span>
                                            </label>
                                            <div class="relative rounded-xl shadow-2xs">
                                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-medium text-blue-400">Rp</span>
                                                @php
                                                    $oldOngkirPedia = old('items.'.$item->id.'.ongkir_pedia');
                                                    $isAlreadyPriced = (isset($priceHistories) && $priceHistories->isNotEmpty()) || ((float)($item->price_after_margin ?? 0) > 0) || ((float)($item->hpp ?? 0) > 0);
                                                    $rawOngkirPedia = $isAlreadyPriced ? ($item->ongkir_pedia ?? 0) : (($item->ongkir_pedia && (float)$item->ongkir_pedia > 0) ? $item->ongkir_pedia : ($rfq->customer->ongkir_pedia ?? 0));
                                                    $valOngkirPedia = $oldOngkirPedia !== null ? $oldOngkirPedia : number_format((float)$rawOngkirPedia, 0, ',', '.');
                                                @endphp
                                                <input type="text" inputmode="numeric" name="items[{{ $item->id }}][ongkir_pedia]" id="ongkir-pedia-{{ $item->id }}" data-item-id="{{ $item->id }}"
                                                       value="{{ $valOngkirPedia }}"
                                                       class="w-full pl-9 pr-3 text-xs font-semibold text-blue-900 bg-blue-50/50 border-blue-200 rounded-xl rupiah-input calc-trigger focus:border-blue-500 focus:ring-blue-500">
                                            </div>
                                        </div>

                                        <div>
                                            <label class="text-[11px] font-semibold text-slate-500 mb-1 block flex items-center justify-between">
                                                <span>Fee End-User <span class="text-[10px] text-slate-400 font-normal">(Opsional)</span></span>
                                            </label>
                                            <div class="relative rounded-xl shadow-2xs">
                                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-medium text-slate-400">Rp</span>
                                                @php
                                                    $oldFeeEu = old('items.'.$item->id.'.fee_eu');
                                                    $valFeeEu = $oldFeeEu !== null ? $oldFeeEu : (($item->fee_eu && (float)$item->fee_eu > 0) ? number_format((float)$item->fee_eu, 0, ',', '.') : '0');
                                                @endphp
                                                <input type="text" inputmode="numeric" name="items[{{ $item->id }}][fee_eu]" id="fee-eu-{{ $item->id }}" data-item-id="{{ $item->id }}"
                                                       value="{{ $valFeeEu }}"
                                                       class="w-full pl-9 pr-3 text-xs font-medium text-slate-700 border-slate-200 rounded-xl rupiah-input calc-trigger focus:border-indigo-500 focus:ring-indigo-500"
                                                       placeholder="0">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Total Modal Box --}}
                                <div class="p-3 bg-blue-50/90 rounded-xl border border-blue-200/90 flex items-center justify-between mt-2">
                                    <div>
                                        <span class="text-[10px] font-bold text-blue-800 uppercase tracking-wider block">Total Modal Satuan</span>
                                        <span class="text-[10px] text-slate-500 font-normal">HPP + Ongkir + Fee</span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-sm font-bold font-mono text-blue-950">Rp <span id="total-modal-{{ $item->id }}">0</span></span>
                                    </div>
                                </div>
                            </div>

                            {{-- COL 3: Margin, Ceiling & Penawaran Klien --}}
                            <div class="space-y-3 flex flex-col justify-between">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                                        <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                            3. Margin, Ceiling &amp; Penawaran
                                        </span>
                                    </div>

                                    {{-- Margin & Profit row --}}
                                    <div class="grid grid-cols-12 gap-2">
                                        <div class="col-span-6">
                                            <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Tipe &amp; Nilai Margin</label>
                                            <div class="flex rounded-xl shadow-2xs overflow-hidden border border-slate-200 bg-white">
                                                <select name="items[{{ $item->id }}][margin_type]" id="margin-type-{{ $item->id }}" data-item-id="{{ $item->id }}"
                                                        class="text-xs font-bold text-slate-700 border-0 bg-slate-50 focus:ring-0 w-16 py-1.5 pl-2 pr-6 calc-trigger">
                                                    <option value="percentage" {{ ($item->margin_type ?? 'percentage') == 'percentage' ? 'selected' : '' }}>%</option>
                                                    <option value="nominal" {{ ($item->margin_type ?? 'percentage') == 'nominal' ? 'selected' : '' }}>Rp</option>
                                                </select>
                                                @php
                                                    $isNominalMargin = ($item->margin_type ?? 'percentage') === 'nominal';
                                                    $oldMarginVal = old('items.'.$item->id.'.margin_value');
                                                    $rawMarginVal = ($item->margin_value && (float)$item->margin_value > 0) ? $item->margin_value : (($item->margin && (float)$item->margin > 0) ? $item->margin : 12.5);
                                                    $valMargin = $oldMarginVal !== null ? $oldMarginVal : ($isNominalMargin ? number_format((float)$rawMarginVal, 0, ',', '.') : (float)$rawMarginVal);
                                                @endphp
                                                <input type="text" inputmode="numeric" name="items[{{ $item->id }}][margin_value]" id="margin-val-{{ $item->id }}" data-item-id="{{ $item->id }}"
                                                       value="{{ $valMargin }}"
                                                       class="w-full text-xs font-bold text-right border-0 border-l border-slate-200 focus:ring-0 py-1.5 pr-2.5 calc-trigger"
                                                       required placeholder="12.5">
                                            </div>
                                        </div>

                                        <div class="col-span-6">
                                            <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Untung / Unit</label>
                                            <div class="p-2 bg-emerald-50/90 border border-emerald-200/90 rounded-xl flex items-center justify-between h-[36px]">
                                                <span class="text-[10px] font-bold text-emerald-700 uppercase">Profit</span>
                                                <span class="text-xs font-bold font-mono text-emerald-800" id="margin-rp-preview-{{ $item->id }}">Rp 0</span>
                                            </div>
                                            <input type="hidden" id="margin-rp-raw-{{ $item->id }}" value="0">
                                        </div>
                                    </div>

                                    {{-- Ceiling Section --}}
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="text-[11px] font-semibold text-slate-600">Pembulatan (Ceiling)</label>
                                            <span class="text-[10px] text-slate-400">Bulatkan harga ke atas</span>
                                        </div>
                                        <div class="grid grid-cols-4 gap-1.5">
                                            <button type="button" onclick="setCeiling('{{ $item->id }}', 1)" id="btn-ceil-{{ $item->id }}-1"
                                                    class="ceil-btn-{{ $item->id }} py-1.5 text-xs font-bold rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 transition shadow-2xs text-center">1</button>
                                            <button type="button" onclick="setCeiling('{{ $item->id }}', 1000)" id="btn-ceil-{{ $item->id }}-1000"
                                                    class="ceil-btn-{{ $item->id }} py-1.5 text-xs font-bold rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 transition shadow-2xs text-center">1k</button>
                                            <button type="button" onclick="setCeiling('{{ $item->id }}', 10000)" id="btn-ceil-{{ $item->id }}-10000"
                                                    class="ceil-btn-{{ $item->id }} py-1.5 text-xs font-bold rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 transition shadow-2xs text-center">10k</button>
                                            <button type="button" onclick="setCeiling('{{ $item->id }}', 50000)" id="btn-ceil-{{ $item->id }}-50000"
                                                    class="ceil-btn-{{ $item->id }} py-1.5 text-xs font-bold rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 transition shadow-2xs text-center">50k</button>
                                        </div>
                                        <div class="relative rounded-xl shadow-2xs mt-1.5">
                                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-medium text-slate-400">Rp</span>
                                            @php
                                                $oldCeiling = old('items.'.$item->id.'.custom_ceiling');
                                                $rawCeiling = $item->custom_ceiling ?? $item->ceiling ?? 50000;
                                                $valCeiling = $oldCeiling !== null ? $oldCeiling : number_format((float)$rawCeiling, 0, ',', '.');
                                            @endphp
                                            <input type="text" inputmode="numeric" name="items[{{ $item->id }}][custom_ceiling]" id="ceiling-{{ $item->id }}" data-item-id="{{ $item->id }}"
                                                   value="{{ $valCeiling }}"
                                                   class="w-full pl-9 pr-3 py-1.5 text-xs font-semibold text-slate-800 border-slate-200 rounded-xl rupiah-input calc-trigger focus:border-blue-500 focus:ring-blue-500"
                                                   placeholder="Custom ceiling">
                                        </div>
                                    </div>
                                </div>

                                {{-- Executive Pricing Result Card --}}
                                <div class="p-4 rounded-xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 text-white shadow-md border border-slate-700 mt-2">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-400 flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                            Harga Jual Klien
                                        </span>
                                        <span class="text-[10px] bg-slate-800/90 px-2 py-0.5 rounded border border-slate-700 text-slate-300 font-mono">Per Unit</span>
                                    </div>

                                    <div class="text-2xl font-extrabold font-mono text-emerald-400 tracking-tight my-1.5 flex items-baseline gap-1">
                                        <span class="text-base text-emerald-400/80">Rp</span>
                                        <span id="final-price-{{ $item->id }}">0</span>
                                    </div>

                                    <p class="text-[10px] text-slate-400 leading-snug">
                                        Setelah margin &amp; pembulatan ceiling.
                                    </p>

                                    <div class="pt-2.5 border-t border-slate-700/80 mt-2.5 flex items-center justify-between text-xs">
                                        <div>
                                            <span class="text-slate-400 block text-[10px]">Subtotal Item:</span>
                                            <span class="font-bold font-mono text-white text-sm">Rp <span id="final-total-{{ $item->id }}">0</span></span>
                                        </div>
                                        <div class="text-right">
                                            <span class="text-slate-400 block text-[10px]">Est. Laba Item:</span>
                                            <span class="font-semibold font-mono text-emerald-300 text-xs" id="final-profit-row-{{ $item->id }}">+Rp 0</span>
                                        </div>
                                    </div>
                                </div>

                            </div>

                        </div>

                        {{-- Card Body PC Rakitan / Bundling (Identik Excel Lembar2 & Q1) --}}
                        <div id="bundle-body-{{ $item->id }}" class="p-5 lg:p-6 space-y-5 w-full max-w-full overflow-hidden" style="{{ $item->isBundle() ? 'display: block;' : 'display: none;' }}">
                            @php
                                $bundleComps = $item->relationLoaded('components') ? $item->components : $item->components()->get();
                                $firstCompDelivery = (float) ($bundleComps->first()?->biaya_kirim ?? 107100);
                            @endphp

                            <!-- Top Bar: Info Paket PC & Template Presets -->
                            <div class="bg-gradient-to-r from-indigo-50/90 via-blue-50/60 to-slate-50 p-4 rounded-2xl border border-indigo-200 shadow-2xs">
                                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-sm shadow-xs">🖥️</span>
                                        <div>
                                            <h4 class="font-extrabold text-sm text-slate-800 flex items-center gap-2">
                                                <span>Paket PC Rakitan / Item Bundling</span>
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-300">Format Excel Lembar2</span>
                                            </h4>
                                            <p class="text-[11px] text-slate-500">Kalkulasi 10 komponen otomatis di-rollup menjadi 1 baris di penawaran klien (Q1) dengan spek berbutir.</p>
                                        </div>
                                    </div>
                                    
                                    <!-- Tombol Preset Templates -->
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-[11px] font-bold text-slate-600 mr-1 flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                            Template Cepat:
                                        </span>
                                        <button type="button" onclick="applyPcTemplate('{{ $item->id }}', 'bisnis_i5')"
                                                class="px-2.5 py-1 text-xs font-bold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-300 rounded-lg transition shadow-2xs hover:shadow active:scale-95 cursor-pointer">
                                            ⚡ Bisnis i5 (Excel)
                                        </button>
                                        <button type="button" onclick="applyPcTemplate('{{ $item->id }}', 'office_i3')"
                                                class="px-2.5 py-1 text-xs font-bold bg-white hover:bg-blue-50 text-blue-700 border border-blue-300 rounded-lg transition shadow-2xs hover:shadow active:scale-95 cursor-pointer">
                                            ⚡ Office i3
                                        </button>
                                        <button type="button" onclick="applyPcTemplate('{{ $item->id }}', 'workstation_i7')"
                                                class="px-2.5 py-1 text-xs font-bold bg-white hover:bg-purple-50 text-purple-700 border border-purple-300 rounded-lg transition shadow-2xs hover:shadow active:scale-95 cursor-pointer">
                                            ⚡ Workstation i7
                                        </button>
                                        <button type="button" onclick="applyPcTemplate('{{ $item->id }}', 'mini_pc')"
                                                class="px-2.5 py-1 text-xs font-bold bg-white hover:bg-teal-50 text-teal-700 border border-teal-300 rounded-lg transition shadow-2xs hover:shadow active:scale-95 cursor-pointer">
                                            ⚡ Mini PC NUC
                                        </button>
                                        <button type="button" onclick="clearPcComponents('{{ $item->id }}')"
                                                class="px-2 py-1 text-xs font-semibold bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 rounded-lg transition shadow-2xs active:scale-95 cursor-pointer"
                                                title="Kosongkan seluruh baris komponen">
                                            🧹 Kosongkan
                                        </button>
                                    </div>
                                </div>

                                <!-- Inputs Utama Paket: Nama Paket, Qty, Satuan, Biaya Kirim Antar -->
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 pt-3 border-t border-indigo-100">
                                    <div class="md:col-span-6">
                                        <label class="text-[11px] font-bold text-slate-700 mb-1 block">
                                            Nama Paket PC (Tampil di Quotation Klien) <span class="text-rose-500">*</span>
                                        </label>
                                        <input type="text" id="bundle-product-name-{{ $item->id }}"
                                               value="{{ old('items.'.$item->id.'.product_name', $item->product_name) }}"
                                               class="w-full text-xs font-bold text-slate-800 border-indigo-200 rounded-xl focus:border-indigo-500 focus:ring-indigo-500 shadow-2xs uppercase tracking-tight bg-white"
                                               placeholder="Contoh: PC RAKITAN INTEL CORE i5-12400 | 16GB | 1TB SSD | MONITOR 24''"
                                               oninput="syncBundleItemName('{{ $item->id }}', this.value)">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="text-[11px] font-bold text-slate-700 mb-1 block">Qty Unit PC <span class="text-rose-500">*</span></label>
                                        <input type="number" id="bundle-qty-{{ $item->id }}" min="1"
                                               value="{{ old('items.'.$item->id.'.qty', (int) $item->qty ?: 1) }}"
                                               class="w-full text-xs font-bold text-center border-indigo-200 rounded-xl focus:border-indigo-500 focus:ring-indigo-500 shadow-2xs bg-white"
                                               oninput="syncBundleQty('{{ $item->id }}', this.value)">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Satuan</label>
                                        <input type="text" id="bundle-unit-{{ $item->id }}"
                                               value="{{ old('items.'.$item->id.'.unit', $item->unit ?: 'Unit') }}"
                                               class="w-full text-xs text-center border-indigo-200 rounded-xl focus:border-indigo-500 focus:ring-indigo-500 shadow-2xs bg-white"
                                               placeholder="Unit"
                                               oninput="syncBundleUnit('{{ $item->id }}', this.value)">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="text-[11px] font-semibold text-indigo-900 mb-1 flex items-center justify-between" title="Biaya bensin, toll, kurir antar ke klien (di Excel Rp 107.100). Otomatis dibebankan ke Part #1">
                                            <span>Biaya Antar Lokal</span>
                                            <span class="text-[10px] text-indigo-600 font-mono">Part #1</span>
                                        </label>
                                        <div class="relative rounded-xl shadow-2xs">
                                            <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-medium text-slate-400">Rp</span>
                                            <input type="text" inputmode="numeric" id="bundle-delivery-cost-{{ $item->id }}"
                                                   value="{{ number_format($firstCompDelivery > 0 ? $firstCompDelivery : 107100, 0, ',', '.') }}"
                                                   class="w-full pl-8 pr-2.5 py-1.5 text-xs font-bold text-slate-800 border-indigo-200 rounded-xl rupiah-input text-right focus:border-indigo-500 focus:ring-indigo-500 bg-white"
                                                   placeholder="107.100"
                                                   oninput="updateBundleDeliveryCost('{{ $item->id }}')">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tabel Komponen PC (Identik Lembar2 Excel) -->
                            <div class="overflow-x-auto rounded-xl border border-slate-200 shadow-sm bg-white custom-scrollbar">
                                <table class="min-w-[1520px] w-full text-left text-xs text-slate-700 border-collapse" id="bundle-table-{{ $item->id }}">
                                    <thead class="bg-slate-100/90 text-[11px] font-bold text-slate-700 uppercase tracking-wider border-b border-slate-200 select-none">
                                        <tr>
                                            <th class="py-2.5 px-2 text-center w-14 min-w-[55px]" title="Nomor urut & Checklist Tampil di Quotation Klien"><span>#</span><span class="block text-[9px] font-normal text-slate-400 font-sans normal-case">Tampil</span></th>
                                            <th class="py-2.5 px-2.5 w-36 min-w-[140px]">Kategori</th>
                                            <th class="py-2.5 px-3 min-w-[340px]">Nama Komponen / Spesifikasi Part <span class="text-rose-500">*</span></th>
                                            <th class="py-2.5 px-2 w-28 min-w-[105px] text-center">Qty / PC<span class="block text-[9px] font-normal text-slate-400 font-sans normal-case">Resep 1 Unit</span></th>
                                            <th class="py-2.5 px-2.5 w-40 min-w-[150px]">Vendor / Toko</th>
                                            <th class="py-2.5 px-2.5 w-40 min-w-[155px] text-right bg-amber-50/60 text-amber-900 font-extrabold whitespace-nowrap">Modal HPP (Ex PPN) <span class="text-rose-500">*</span></th>
                                            <th class="py-2.5 px-2.5 w-32 min-w-[115px] text-right">Ongkir Vendor</th>
                                            <th class="py-2.5 px-2.5 w-32 min-w-[115px] text-right">Biaya Kirim</th>
                                            <th class="py-2.5 px-1.5 w-20 min-w-[80px] text-center">Margin %</th>
                                            <th class="py-2.5 px-2 w-24 min-w-[95px] text-center">Ceiling</th>
                                            <th class="py-2.5 px-3 w-40 min-w-[150px] text-right bg-indigo-50/60 text-indigo-900 font-extrabold whitespace-nowrap">Harga Jual Part</th>
                                            <th class="py-2.5 px-1.5 text-center w-12 min-w-[48px]">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody id="bundle-components-tbody-{{ $item->id }}" class="divide-y divide-slate-100">
                                        @foreach($bundleComps as $cIdx => $comp)
                                        <tr class="comp-row-{{ $item->id }} hover:bg-slate-50/80 transition" data-comp-index="{{ $cIdx }}">
                                            <td class="py-2.5 px-2 text-center whitespace-nowrap">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <span class="text-slate-400 font-mono text-[11px] comp-idx">{{ $loop->iteration }}</span>
                                                    <input type="checkbox" name="items[{{ $item->id }}][components][{{ $cIdx }}][show_in_quotation]" value="1"
                                                           {{ (!isset($comp->show_in_quotation) || $comp->show_in_quotation) ? 'checked' : '' }}
                                                           class="rounded border-slate-300 text-indigo-600 focus:ring-0 w-3.5 h-3.5 comp-show-quo-toggle cursor-pointer"
                                                           title="Centang untuk menampilkan part ini di Quotation klien"
                                                           onchange="syncPcSpecsToDescription('{{ $item->id }}')">
                                                </div>
                                            </td>
                                            <td class="py-2.5 px-2.5">
                                                <input type="hidden" name="items[{{ $item->id }}][components][{{ $cIdx }}][id]" value="{{ $comp->id }}">
                                                <select name="items[{{ $item->id }}][components][{{ $cIdx }}][description]" class="w-full text-xs font-semibold text-slate-700 border-slate-200 rounded-lg py-1.5 px-2 focus:ring-1 focus:ring-indigo-500 bg-white">
                                                    @foreach(['Processor', 'Motherboard', 'RAM', 'Storage', 'Casing', 'Power Supply', 'Cooler', 'VGA / GPU', 'Monitor', 'Hardware', 'Software', 'Jasa', 'Lainnya'] as $catOption)
                                                        <option value="{{ $catOption }}" {{ ($comp->description === $catOption || ($catOption === 'Hardware' && $comp->description === 'Aksesoris') || str_contains(strtolower($comp->product_name), strtolower($catOption))) ? 'selected' : '' }}>{{ $catOption }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td class="py-2.5 px-3">
                                                <input type="text" name="items[{{ $item->id }}][components][{{ $cIdx }}][product_name]"
                                                       value="{{ $comp->product_name }}"
                                                       class="w-full text-xs font-semibold text-slate-800 border-slate-200 rounded-lg py-1.5 px-2.5 focus:ring-1 focus:ring-indigo-500 comp-name-input"
                                                       placeholder="Nama / spesifikasi part..." required oninput="calculateBundle('{{ $item->id }}')">
                                            </td>
                                            <td class="py-2.5 px-2 text-center">
                                                <input type="number" name="items[{{ $item->id }}][components][{{ $cIdx }}][qty]" min="0.1" step="any"
                                                       value="{{ (float) $comp->qty ?: 1 }}"
                                                       class="w-full text-xs font-bold text-center border-slate-200 rounded-lg py-1.5 px-1 comp-qty-input"
                                                       oninput="calculateBundle('{{ $item->id }}')">
                                                <input type="hidden" name="items[{{ $item->id }}][components][{{ $cIdx }}][unit]" value="{{ $comp->unit ?: 'Unit' }}">
                                                <div class="comp-procurement-badge mt-1 text-[10px] font-bold text-indigo-700 bg-indigo-50 border border-indigo-200/90 rounded px-1.5 py-0.5 whitespace-nowrap shadow-2xs" style="display: none;"></div>
                                            </td>
                                            <td class="py-2.5 px-2.5">
                                                <input type="text" name="items[{{ $item->id }}][components][{{ $cIdx }}][vendor_name]"
                                                       value="{{ $comp->vendor->nama_vendor ?? '' }}"
                                                       class="w-full text-xs text-slate-700 border-slate-200 rounded-lg py-1.5 px-2 focus:ring-1 focus:ring-indigo-500"
                                                       placeholder="Nama Vendor / Toko">
                                            </td>
                                            <td class="py-2.5 px-2.5">
                                                @php
                                                    $modalEx = (float) $comp->hpp;
                                                @endphp
                                                <div class="relative">
                                                    <input type="text" inputmode="numeric" name="items[{{ $item->id }}][components][{{ $cIdx }}][hpp]"
                                                           value="{{ number_format($modalEx, 0, ',', '.') }}"
                                                           class="w-full text-xs font-bold text-right border-slate-200 rounded-lg py-1.5 px-2 rupiah-input comp-hpp-raw focus:ring-1 focus:ring-indigo-500"
                                                           placeholder="0" required oninput="calculateBundle('{{ $item->id }}')">
                                                </div>
                                                <span class="comp-hpp-subdisplay block text-[10px] text-slate-400 font-normal text-right mt-0.5" style="{{ (float)$comp->qty > 1 ? '' : 'display:none;' }}">
                                                    @if((float)$comp->qty > 1)
                                                        @ Rp {{ number_format($modalEx, 0, ',', '.') }} &times; {{ (float)$comp->qty }} = Rp {{ number_format($modalEx * (float)$comp->qty, 0, ',', '.') }}
                                                    @endif
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-2.5">
                                                <input type="text" inputmode="numeric" name="items[{{ $item->id }}][components][{{ $cIdx }}][ongkir_pedia]"
                                                       value="{{ number_format((float)$comp->ongkir_pedia, 0, ',', '.') }}"
                                                       class="w-full text-xs text-right border-slate-200 rounded-lg py-1.5 px-2 rupiah-input comp-ongkir-input"
                                                       placeholder="0" oninput="calculateBundle('{{ $item->id }}')">
                                            </td>
                                            <td class="py-2.5 px-2.5">
                                                <input type="text" inputmode="numeric" name="items[{{ $item->id }}][components][{{ $cIdx }}][biaya_kirim]"
                                                       value="{{ number_format((float)$comp->biaya_kirim, 0, ',', '.') }}"
                                                       class="w-full text-xs text-right border-slate-200 rounded-lg py-1.5 px-2 rupiah-input comp-biaya-kirim-input"
                                                       placeholder="0" oninput="calculateBundle('{{ $item->id }}')">
                                            </td>
                                            <td class="py-2.5 px-1.5 text-center">
                                                <input type="hidden" name="items[{{ $item->id }}][components][{{ $cIdx }}][margin_type]" value="percentage">
                                                <input type="number" step="0.1" name="items[{{ $item->id }}][components][{{ $cIdx }}][margin_value]"
                                                       value="{{ (float) $comp->margin_value ?: 13 }}"
                                                       class="w-full text-xs font-bold text-center border-slate-200 rounded-lg py-1.5 px-1 comp-margin-input"
                                                       oninput="calculateBundle('{{ $item->id }}')">
                                            </td>
                                            <td class="py-2.5 px-2 text-center">
                                                <input type="text" inputmode="numeric" name="items[{{ $item->id }}][components][{{ $cIdx }}][custom_ceiling]"
                                                       value="{{ number_format((float)($comp->custom_ceiling ?: 50000), 0, ',', '.') }}"
                                                       class="w-full text-xs text-center border-slate-200 rounded-lg py-1.5 px-1 rupiah-input comp-ceiling-input"
                                                       oninput="calculateBundle('{{ $item->id }}')">
                                            </td>
                                            <td class="py-2.5 px-3 text-right bg-indigo-50/60 font-mono font-bold text-indigo-900 text-xs whitespace-nowrap">
                                                <span class="comp-selling-display">
                                                    @if((float)$comp->qty > 1)
                                                        <span>Rp {{ number_format((float)$comp->price_after_margin * (float)$comp->qty, 0, ',', '.') }}</span>
                                                        <span class="block text-[10px] text-indigo-600 font-normal">@ Rp {{ number_format((float)$comp->price_after_margin, 0, ',', '.') }} &times; {{ (float)$comp->qty }}</span>
                                                    @else
                                                        Rp {{ number_format((float)$comp->price_after_margin, 0, ',', '.') }}
                                                    @endif
                                                </span>
                                            </td>
                                            <td class="py-2.5 px-1.5 text-center">
                                                <button type="button" onclick="removePcComponentRow(this, '{{ $item->id }}')" class="p-1 text-slate-400 hover:text-rose-600 rounded transition" title="Hapus Part">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Tombol Tambah Komponen & Sinkronisasi Spek -->
                            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                <button type="button" onclick="addPcComponentRow('{{ $item->id }}')"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition shadow-2xs active:scale-95 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    <span>Tambah Baris Komponen</span>
                                </button>

                                <button type="button" onclick="syncPcSpecsToDescription('{{ $item->id }}')"
                                        id="btn-sync-specs-{{ $item->id }}"
                                        class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-emerald-800 bg-emerald-100 hover:bg-emerald-200 border border-emerald-300 rounded-xl transition shadow-2xs hover:shadow active:scale-95 cursor-pointer">
                                    <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>🔄 Sinkronkan Spek ke Deskripsi Penawaran</span>
                                </button>
                            </div>

                            <!-- Spesifikasi Teknis (Tampil di Quotation Klien / PDF Sheet Q1) -->
                            <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 mini-rich-editor-wrapper mini-rich-wrapper" id="bundle-wrapper-{{ $item->id }}">
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        Spesifikasi Teknis (Tampil di Quotation Klien / PDF Sheet Q1)
                                    </label>
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center gap-0.5 bg-white rounded-lg p-0.5 border border-slate-200">
                                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] font-bold text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="bold" title="Bold">B</button>
                                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] italic font-serif text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="italic" title="Italic">I</button>
                                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] underline text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="underline" title="Underline">U</button>
                                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] line-through text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="strikeThrough" title="Strikethrough">S</button>
                                <div class="relative inline-flex items-center rte-color-wrapper">
                                    <button type="button" onmousedown="event.preventDefault()" class="rte-color-btn px-1.5 py-0.5 text-[11px] font-bold text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer flex flex-col items-center justify-center leading-none" title="Warna Teks">
                                        <span class="font-bold">A</span>
                                        <span class="rte-color-bar w-3 h-[2px] bg-red-600 rounded-full mt-0.5"></span>
                                    </button>
                                    <div class="rte-color-palette hidden absolute z-50 top-full right-0 sm:left-0 sm:right-auto mt-1 bg-white border border-slate-200 rounded-xl shadow-lg p-2 flex items-center gap-1.5">
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-slate-900 border border-slate-300 hover:scale-110 transition cursor-pointer" data-color="#0f172a" title="Hitam (Default)"></button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-red-600 border border-red-300 hover:scale-110 transition cursor-pointer" data-color="#dc2626" title="Merah"></button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-blue-600 border border-blue-300 hover:scale-110 transition cursor-pointer" data-color="#2563eb" title="Biru"></button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-emerald-600 border border-emerald-300 hover:scale-110 transition cursor-pointer" data-color="#16a34a" title="Hijau"></button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-amber-500 border border-amber-300 hover:scale-110 transition cursor-pointer" data-color="#d97706" title="Oranye / Amber"></button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-purple-600 border border-purple-300 hover:scale-110 transition cursor-pointer" data-color="#9333ea" title="Ungu"></button>
                                        <label class="w-4 h-4 rounded-full border border-slate-300 cursor-pointer overflow-hidden relative flex items-center justify-center bg-gradient-to-tr from-rose-500 via-amber-400 to-blue-500 hover:scale-110 transition" title="Pilih Warna Custom">
                                            <input type="color" class="rte-custom-color absolute opacity-0 w-0 h-0 pointer-events-none" value="#dc2626">
                                        </label>
                                    </div>
                                </div>
                                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="insertUnorderedList" title="Bullet List">&bull;</button>
                                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="insertOrderedList" title="Numbered List">1.</button>
                                        </span>
                                        <span class="text-[11px] text-slate-500 hidden sm:inline">Bisa diedit atau ditambah catatan garansi</span>
                                    </div>
                                </div>
                                @php $bundleSpec = old('items.'.$item->id.'.description', $item->description ?: $item->detail_item); @endphp
                                <div contenteditable="true"
                                     class="rte-editor mini-rich-editor w-full min-h-[140px] text-xs font-mono border border-slate-200 rounded-xl p-3 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 shadow-2xs leading-relaxed bg-white overflow-auto"
                                     placeholder="Daftar spesifikasi komponen akan tersusun otomatis saat klik tombol 'Sinkronkan Spek'...">{!! \App\Helpers\RfqNoteHelper::renderHtml($bundleSpec) !!}</div>
                                <textarea id="bundle-description-{{ $item->id }}" rows="6"
                                          style="display:none;"
                                          class="hidden"
                                          placeholder="Daftar spesifikasi komponen akan tersusun otomatis saat klik tombol 'Sinkronkan Spek'..."
                                          oninput="syncBundleDescription('{{ $item->id }}', this.value, 'bundle')">{{ $bundleSpec }}</textarea>
                            </div>

                            <!-- Rollup Footer Summary (Persis Excel Lembar2 Baris 26) -->
                            <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 text-white shadow-md border border-slate-700 space-y-4">
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 items-center">
                                    <div>
                                        <span class="text-[10px] text-slate-400 uppercase tracking-wider block font-semibold">Total Modal / Unit (Ex PPN)</span>
                                        <span class="text-lg font-bold font-mono text-slate-200" id="bundle-rollup-modal-{{ $item->id }}">Rp 0</span>
                                        <span class="text-[10px] text-slate-400 block mt-0.5">Modal 1 Unit PC (Include Antar)</span>
                                    </div>
                                    <div>
                                        <span class="text-[10px] text-emerald-400 uppercase tracking-wider block font-bold">Harga Jual / Unit (Saler)</span>
                                        <span class="text-xl font-extrabold font-mono text-emerald-400" id="bundle-rollup-selling-{{ $item->id }}">Rp 0</span>
                                        <span class="text-[10px] text-slate-400 block mt-0.5">Rollup Ceiling 50k per part</span>
                                    </div>
                                    <div>
                                        <span class="text-[10px] text-indigo-300 uppercase tracking-wider block font-semibold">Estimasi Laba / Unit</span>
                                        <span class="text-lg font-bold font-mono text-indigo-200" id="bundle-rollup-profit-{{ $item->id }}">Rp 0</span>
                                        <span class="text-[10px] text-slate-400 block mt-0.5">Laba bersih per 1 unit PC</span>
                                    </div>

                                </div>

                                <!-- Sub-panel Subtotal Total Pesanan (Perkalian Qty PC) -->
                                <div class="pt-3.5 border-t border-slate-700/80 flex flex-wrap items-center justify-between gap-4 bg-slate-950/60 p-3.5 rounded-xl border border-indigo-900/40">
                                    <div class="flex items-center gap-3">
                                        <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-mono tracking-tight">
                                            TOTAL PESANAN (<span id="bundle-qty-label-{{ $item->id }}">{{ (float)$item->qty ?: 1 }}</span> UNIT)
                                        </span>
                                        <span class="text-xs text-slate-400 hidden sm:inline">Total nilai penawaran paket untuk dokumen klien:</span>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-4 sm:gap-6 text-right">
                                        <div>
                                            <span class="text-[10px] text-slate-400 block">Total Modal Keseluruhan:</span>
                                            <span class="text-sm font-bold font-mono text-slate-300" id="bundle-rollup-grand-modal-{{ $item->id }}">Rp 0</span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-indigo-300 block">Total Laba Bersih:</span>
                                            <span class="text-sm font-bold font-mono text-indigo-300" id="bundle-rollup-grand-profit-{{ $item->id }}">Rp 0</span>
                                        </div>

                                        <div class="pl-4 border-l border-slate-700">
                                            <span class="text-[10px] text-emerald-300 block uppercase font-bold tracking-wider">Subtotal Penjualan</span>
                                            <span class="text-xl font-black font-mono text-emerald-300" id="bundle-rollup-grand-selling-{{ $item->id }}">Rp 0</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>


                    </div>
                    @endforeach
                </div>

                @if($rfq->type === 'Projek' && in_array($categoryName, ['Material Support', 'Jasa Pemasangan']))
                @php
                    $isMat = ($blockKey === 'material_support');
                    $toggleName = $isMat ? 'enable_material_ceiling' : 'enable_jasa_ceiling';
                    $stepName = $isMat ? 'material_ceiling_step' : 'jasa_ceiling_step';
                    $customName = $isMat ? 'material_custom_total' : 'jasa_custom_total';

                    $enableCeiling = $rfq->$toggleName ?? true;
                    $ceilingStep = (float)($rfq->$stepName ?? 500000);
                    $rawCustomVal = $rfq->$customName ? (float)$rfq->$customName : null;

                    $blockItemsRawTotal = (float) $categoryItems->sum(function($it) {
                        return (float) ($it->price_after_margin ?: $it->calculatePriceAfterMargin()) * (float) ($it->qty ?: 1);
                    });
                    $blockCeilTotal = ($enableCeiling && $ceilingStep > 0 && $blockItemsRawTotal > 0)
                        ? ceil($blockItemsRawTotal / $ceilingStep) * $ceilingStep
                        : $blockItemsRawTotal;

                    // Jika customVal di database sama dengan hasil rumus otomatis (karena auto-save lama), jangan anggap manual
                    $isManualVal = ($rawCustomVal !== null && abs($rawCustomVal - $blockCeilTotal) > 0.01 && abs($rawCustomVal - $blockItemsRawTotal) > 0.01);
                    $customVal = $isManualVal ? $rawCustomVal : null;

                    $cleanTitle = trim(preg_replace('/^blok\s+/i', '', $block['title']));
                @endphp
                {{-- Box Total Blok Kuning Interaktif & User-Friendly --}}
                <div class="mt-4 p-4 sm:p-5 rounded-2xl bg-amber-50/90 border border-amber-300 shadow-2xs space-y-4" id="block-summary-box-{{ $blockKey }}">
                    {{-- Baris Header: Judul Blok & Switch Toggle Ceiling --}}
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-amber-200/80 pb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center font-bold text-base shadow-2xs flex-shrink-0">
                                ∑
                            </div>
                            <div>
                                <div class="text-xs font-bold text-amber-950 uppercase tracking-wider flex items-center gap-2">
                                    <span>TOTAL BLOK {{ strtoupper($cleanTitle) }}</span>
                                    <span id="badge-formula-{{ $blockKey }}" class="px-2 py-0.5 rounded text-[10px] font-mono font-bold {{ $enableCeiling ? 'bg-amber-200/80 text-amber-900 border border-amber-300' : 'bg-slate-200 text-slate-700 border border-slate-300' }}">
                                        {{ $enableCeiling ? '=CEILING(SUM; ' . number_format($ceilingStep, 0, ',', '.') . ')' : '=SUM (ASLI)' }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-amber-800">
                                    Seluruh item di blok ini dilebur menjadi 1 baris paket di penawaran resmi klien.
                                </div>
                            </div>
                        </div>

                        {{-- Toggle Switch & Custom Kelipatan Ceiling --}}
                        <div class="flex flex-wrap items-center gap-3 self-start sm:self-auto bg-white px-3.5 py-2 rounded-xl border border-amber-200 shadow-2xs">
                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                <input type="hidden" name="{{ $toggleName }}" value="0">
                                <input type="checkbox" 
                                       name="{{ $toggleName }}" 
                                       id="toggle-ceiling-{{ $blockKey }}" 
                                       value="1" 
                                       {{ $enableCeiling ? 'checked' : '' }}
                                       onchange="onToggleCeilingChange('{{ $blockKey }}')"
                                       class="w-4 h-4 text-amber-600 rounded focus:ring-amber-500 border-slate-300 cursor-pointer">
                                <span class="text-xs font-bold text-slate-800">Pembulatan Ceiling</span>
                            </label>

                            <div class="flex items-center gap-1.5 pl-3 border-l border-slate-200 {{ $enableCeiling ? '' : 'opacity-40 pointer-events-none' }}" id="step-container-{{ $blockKey }}">
                                <span class="text-[11px] font-semibold text-slate-600">Kelipatan:</span>
                                <div class="relative w-28">
                                    <span class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none text-[11px] font-bold text-slate-400">Rp</span>
                                    <input type="text" 
                                           name="{{ $stepName }}" 
                                           id="input-step-{{ $blockKey }}" 
                                           data-type="rupiah"
                                           value="{{ number_format($ceilingStep, 0, ',', '.') }}" 
                                           oninput="onCeilingStepInput('{{ $blockKey }}')"
                                           placeholder="500.000"
                                           class="w-full pl-7 pr-2 py-1 text-xs font-mono font-bold text-slate-800 bg-amber-50/50 border border-amber-300 rounded-lg focus:bg-white focus:ring-1 focus:ring-amber-500 text-right rupiah-input">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Baris Isi: 3 Kolom Alur Jelas (Subtotal Asli -> Selisih -> Total Penawaran Klien Editable) --}}
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                        {{-- Kolom 1: Subtotal Asli --}}
                        <div class="md:col-span-4 bg-white/80 p-3 rounded-xl border border-amber-200/90 flex flex-col justify-center">
                            <span class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Subtotal Asli Item:</span>
                            <div class="font-mono text-base font-extrabold text-slate-800 mt-0.5" id="block-raw-total-{{ $blockKey }}">Rp 0</div>
                            <span class="text-[10px] text-slate-400 mt-0.5">Penjumlahan murni item di blok ini</span>
                        </div>

                        {{-- Kolom 2: Indikator Selisih Pembulatan --}}
                        <div class="md:col-span-3 flex md:flex-col items-center justify-between md:justify-center px-2 py-1 text-center">
                            <span class="text-[10px] text-amber-800 font-semibold uppercase tracking-wider hidden md:block mb-1">Penyesuaian</span>
                            <div class="flex items-center gap-1.5">
                                <span class="text-amber-400 font-bold hidden md:inline">→</span>
                                <span id="block-delta-badge-{{ $blockKey }}" class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-amber-100 text-amber-900 border border-amber-200">
                                    +Rp 0
                                </span>
                            </div>
                            <span id="block-delta-desc-{{ $blockKey }}" class="text-[10px] text-amber-700 mt-1 hidden md:block">
                                {{ $enableCeiling ? 'Dibulatkan ke atas' : 'Sesuai harga asli' }}
                            </span>
                        </div>

                        {{-- Kolom 3: Total Penawaran Klien (Editable Input) --}}
                        <div class="md:col-span-5 bg-white p-3.5 rounded-xl border-2 border-amber-400 shadow-sm space-y-2">
                            <div class="flex items-center justify-between">
                                <label for="custom-total-{{ $blockKey }}" class="text-[11px] font-extrabold text-amber-950 uppercase tracking-wide flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                    <span>Total Penawaran Klien:</span>
                                    <span class="text-[10px] text-amber-600 font-normal lowercase">(di quotation)</span>
                                </label>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-300" id="manual-indicator-{{ $blockKey }}" style="{{ $customVal ? '' : 'display: none;' }}">
                                        ✎ Diedit Manual
                                    </span>
                                    <button type="button" 
                                            id="btn-reset-auto-{{ $blockKey }}"
                                            onclick="resetBlockToAuto('{{ $blockKey }}')"
                                            style="{{ $customVal ? '' : 'display: none;' }}"
                                            class="text-[10px] font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 active:bg-blue-200 px-2 py-0.5 rounded-md border border-blue-300 transition cursor-pointer"
                                            title="Kembalikan total blok ke kalkulasi otomatis rumus">
                                        ↺ Reset Otomatis
                                    </button>
                                </div>
                            </div>
                            
                            <input type="hidden" name="is_manual_{{ $customName }}" id="is-manual-{{ $blockKey }}" value="{{ $customVal ? '1' : '0' }}">
                            <div class="relative rounded-xl shadow-inner group">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-sm font-extrabold text-amber-600">Rp</span>
                                <input type="text" 
                                       name="{{ $customName }}" 
                                       id="custom-total-{{ $blockKey }}" 
                                       data-type="rupiah"
                                       data-block-key="{{ $blockKey }}"
                                       data-is-manual="{{ $customVal ? '1' : '0' }}"
                                       data-user-typed="0"
                                       value="{{ $customVal ? number_format($customVal, 0, ',', '.') : '' }}"
                                       placeholder="Otomatis dari rumus"
                                       oninput="onCustomTotalInput('{{ $blockKey }}')"
                                       class="w-full pl-9 pr-8 py-2 text-base font-mono font-black text-slate-900 bg-white border-2 border-amber-300 rounded-xl focus:border-blue-600 focus:ring-2 focus:ring-blue-100 text-right rupiah-input shadow-xs transition-all cursor-text">
                                <span class="absolute inset-y-0 right-0 pr-2.5 flex items-center pointer-events-none text-xs text-amber-500 group-hover:text-amber-700">
                                    ✎
                                </span>
                            </div>
                            <div class="text-[10px] text-slate-500 flex items-center justify-between">
                                <span class="italic font-medium">✎ Klik angka di atas untuk ketik nominal bebas</span>
                            </div>

                            <span id="block-ceiling-total-{{ $blockKey }}" class="hidden">Rp 0</span>

                            {{-- Tombol Setel Cepat (Preset) --}}
                            <div class="flex flex-wrap items-center justify-between pt-1.5 border-t border-slate-100 text-[10px] gap-1">
                                <span class="text-slate-500 font-semibold">Preset:</span>
                                <div class="flex items-center gap-1">
                                    <button type="button" onclick="applyCeilingPreset('{{ $blockKey }}', 'raw')" 
                                            class="px-2 py-0.5 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold transition cursor-pointer">
                                        Harga Asli
                                    </button>
                                    <button type="button" onclick="applyCeilingPreset('{{ $blockKey }}', 500000)" 
                                            class="px-2 py-0.5 rounded bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold transition cursor-pointer">
                                        500rb
                                    </button>
                                    <button type="button" onclick="applyCeilingPreset('{{ $blockKey }}', 250000)" 
                                            class="px-2 py-0.5 rounded bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold transition cursor-pointer">
                                        250rb
                                    </button>
                                    <button type="button" onclick="applyCeilingPreset('{{ $blockKey }}', 100000)" 
                                            class="px-2 py-0.5 rounded bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold transition cursor-pointer">
                                        100rb
                                    </button>
                                    <button type="button" onclick="applyCeilingPreset('{{ $blockKey }}', 50000)" 
                                            class="px-2 py-0.5 rounded bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold transition cursor-pointer">
                                        50rb
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif
            </div>
            @endforeach

            {{-- Riwayat Versi Penawaran (History Revisi) --}}
            @if(isset($priceHistories) && $priceHistories->count() > 0)
            <div class="bg-white overflow-hidden shadow-sm rounded-2xl mb-8 border border-slate-200">
                <div class="p-5 bg-slate-50 border-b border-slate-200">
                    <div class="flex items-center justify-between mb-1.5">
                        <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Riwayat Versi Penawaran (Audit Snapshot)
                        </h3>
                        <span class="text-xs bg-blue-100 text-blue-800 font-semibold px-2.5 py-0.5 rounded-full border border-blue-200">{{ $priceHistories->count() }} Versi Tersimpan</span>
                    </div>
                    <p class="text-xs text-slate-500">Rekam jejak setiap kali kalkulasi HPP atau margin disesuaikan sebelum disahkan.</p>
                </div>

                <div class="p-5 space-y-4">
                    @foreach($priceHistories as $history)
                    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-2xs">
                        <div class="flex flex-wrap justify-between items-center mb-3 pb-2 border-b border-slate-100 gap-2">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded text-xs font-bold {{ $history->approved_at ? ($history->version > 1 ? 'bg-amber-600 text-white' : 'bg-emerald-700 text-white') : 'bg-slate-700 text-white' }}">{{ $history->approved_at ? ($history->version > 1 ? 'Revisi ke-' . ($history->version - 1) . ' (Approved)' : 'Draf Awal (Approved)') : ($history->version > 1 ? 'Draf Penyesuaian ' . ($history->version - 1) . ' (Menunggu Approval)' : 'Draf Awal (Menunggu Approval)') }}</span>
                                <span class="text-xs text-slate-500 font-medium">{{ $history->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            <div class="text-xs text-slate-600">
                                Disimpan oleh: <strong class="text-slate-800">{{ $history->creator->name ?? 'Admin Purchase' }}</strong>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-xs text-left">
                                <thead class="bg-slate-50 text-slate-500 font-semibold uppercase">
                                    <tr>
                                        <th class="px-3 py-2">Nama Item</th>
                                        <th class="px-3 py-2 text-center">Qty</th>
                                        <th class="px-3 py-2 text-right">Modal Satuan (HPP)</th>
                                        <th class="px-3 py-2 text-center">Margin</th>
                                        <th class="px-3 py-2 text-right">Harga Jual / Unit</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @if(is_array($history->history_data))
                                        @foreach(collect($history->history_data)->filter(fn($h) => empty($h['parent_id'])) as $hItem)
                                        <tr>
                                            <td class="px-3 py-2 font-semibold text-slate-800">{{ $hItem['product_name'] ?? '-' }}</td>
                                            <td class="px-3 py-2 text-center text-slate-600 font-medium">{{ (int)($hItem['qty'] ?? 1) }} {{ $hItem['unit'] ?? '' }}</td>
                                            <td class="px-3 py-2 text-right text-slate-600 font-mono">Rp {{ number_format((float)($hItem['hpp'] ?? 0), 0, ',', '.') }}</td>
                                            <td class="px-3 py-2 text-center text-slate-600">
                                                {{ ($hItem['margin_type'] ?? 'percentage') === 'nominal' ? 'Rp ' . number_format((float)($hItem['margin_value'] ?? 0), 0, ',', '.') : ($hItem['margin_value'] ?? $hItem['margin'] ?? 0) . '%' }}
                                            </td>
                                            <td class="px-3 py-2 text-right font-bold font-mono text-emerald-700">Rp {{ number_format((float)($hItem['price_after_margin'] ?? 0), 0, ',', '.') }}</td>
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

            {{-- Catatan Tambahan Penawaran (Quotation Note - Teks Merah) --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs mb-6 mini-rich-editor-wrapper mini-rich-wrapper" id="rte-notes">
                <div class="flex items-center justify-between mb-2">
                    <label for="rfq-notes" class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Catatan Khusus Penawaran (Teks Merah)
                    </label>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-0.5 bg-rose-50/80 rounded-lg p-0.5 border border-rose-200">
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs font-bold text-rose-800 hover:bg-white rounded transition cursor-pointer" data-cmd="bold" title="Bold">B</button>
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs italic font-serif text-rose-800 hover:bg-white rounded transition cursor-pointer" data-cmd="italic" title="Italic">I</button>
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs underline text-rose-800 hover:bg-white rounded transition cursor-pointer" data-cmd="underline" title="Underline">U</button>
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs line-through text-rose-800 hover:bg-white rounded transition cursor-pointer" data-cmd="strikeThrough" title="Strikethrough">S</button>
                            <div class="relative inline-flex items-center rte-color-wrapper">
                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-btn px-2 py-0.5 text-xs font-bold text-rose-800 hover:bg-white rounded transition cursor-pointer flex flex-col items-center justify-center leading-none" title="Warna Teks">
                                    <span class="font-bold">A</span>
                                    <span class="rte-color-bar w-3 h-[2px] bg-red-600 rounded-full mt-0.5"></span>
                                </button>
                                <div class="rte-color-palette hidden absolute z-50 top-full right-0 sm:left-0 sm:right-auto mt-1 bg-white border border-slate-200 rounded-xl shadow-lg p-2 flex items-center gap-1.5">
                                    <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-slate-900 border border-slate-300 hover:scale-110 transition cursor-pointer" data-color="#0f172a" title="Hitam"></button>
                                    <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-red-600 border border-red-300 hover:scale-110 transition cursor-pointer" data-color="#dc2626" title="Merah"></button>
                                    <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-blue-600 border border-blue-300 hover:scale-110 transition cursor-pointer" data-color="#2563eb" title="Biru"></button>
                                    <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-emerald-600 border border-emerald-300 hover:scale-110 transition cursor-pointer" data-color="#16a34a" title="Hijau"></button>
                                    <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-amber-500 border border-amber-300 hover:scale-110 transition cursor-pointer" data-color="#d97706" title="Oranye / Amber"></button>
                                    <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-purple-600 border border-purple-300 hover:scale-110 transition cursor-pointer" data-color="#9333ea" title="Ungu"></button>
                                    <label class="w-4 h-4 rounded-full border border-slate-300 cursor-pointer overflow-hidden relative flex items-center justify-center bg-gradient-to-tr from-rose-500 via-amber-400 to-blue-500 hover:scale-110 transition" title="Pilih Warna Custom">
                                        <input type="color" class="rte-custom-color absolute opacity-0 w-0 h-0 pointer-events-none" value="#dc2626">
                                    </label>
                                </div>
                            </div>
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs text-rose-800 hover:bg-white rounded transition cursor-pointer" data-cmd="insertUnorderedList" title="Bullet List">&bull;</button>
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs text-rose-800 hover:bg-white rounded transition cursor-pointer" data-cmd="insertOrderedList" title="Numbered List">1.</button>
                        </span>
                        <span class="text-xs text-rose-600 font-semibold bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-100">Tampil warna merah di atas template tetap</span>
                    </div>
                </div>
                <div contenteditable="true"
                     class="rte-editor mini-rich-editor w-full text-xs text-rose-700 bg-rose-50/20 border border-rose-200 rounded-xl p-3 focus:outline-none focus:bg-white focus:border-rose-500 focus:ring-1 focus:ring-rose-500 transition resize-y font-medium leading-relaxed min-h-[90px] overflow-auto">{!! \App\Helpers\RfqNoteHelper::renderHtml(old('notes', $rfq->notes)) !!}</div>
                <textarea 
                    name="notes" 
                    id="rfq-notes" 
                    rows="3" 
                    style="display:none;"
                    class="hidden"
                    placeholder="Tulis catatan kustom penawaran (per baris), misal:&#10;- Unit READY LIMITED stok tidak mengikat&#10;- Weekend working time, estimate 3-4 weeks&#10;- Work at Height perform by certfied (TKBT2) personel">{{ old('notes', $rfq->notes) }}</textarea>

                <div class="mt-2.5 p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 space-y-1">
                    <div class="font-bold text-slate-700">Susunan Baris Note di Lembar Quotation (PDF & Preview):</div>
                    <div class="italic text-rose-600 font-medium pl-3">[Catatan kustom merah yang Anda tulis di atas akan tampil di sini]</div>
                    <div class="italic text-slate-800 font-medium pl-3">- Harga dapat berubah tanpa pemberitahuan <span class="text-[10px] text-slate-400 font-normal">(template tetap hitam)</span></div>
                    <div class="italic text-slate-800 font-medium pl-3">- Mohon tanyakan stok dan warna terlebih dahulu sebelum mengirim PO <span class="text-[10px] text-slate-400 font-normal">(template tetap hitam)</span></div>
                </div>
            </div>

            {{-- Catatan Admin ke Sales (Internal Only) --}}
            <div class="bg-gradient-to-br from-amber-50/80 via-white to-amber-50/30 rounded-2xl border-2 border-amber-300/80 p-5 shadow-xs mb-6 mini-rich-editor-wrapper mini-rich-wrapper" id="rte-admin-note" x-data="{
                insertSnippet(snippet) {
                    const wrapper = document.getElementById('rte-admin-note');
                    const editor = wrapper ? wrapper.querySelector('[contenteditable]') : null;
                    const ta = document.getElementById('rfq-admin-note');
                    if (!ta) return;
                    if (editor) {
                        const val = editor.innerHTML.trim();
                        editor.innerHTML = (val === '' || val === '<br>') ? snippet : val + '<br>' + snippet;
                        ta.value = editor.innerHTML;
                        editor.focus();
                    } else {
                        ta.value = ta.value.trim() ? ta.value + '\n' + snippet : snippet;
                    }
                    if (typeof triggerAutoSave === 'function') triggerAutoSave();
                }
            }">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <label for="rfq-admin-note" class="text-sm font-bold text-amber-900 flex items-center gap-2">
                        <div class="w-7 h-7 rounded-lg bg-amber-500 text-white flex items-center justify-center shadow-xs">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                            </svg>
                        </div>
                        <span>Catatan untuk Sales (Internal Notice)</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-0.5 bg-amber-100/90 rounded-lg p-0.5 border border-amber-300">
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs font-bold text-amber-900 hover:bg-white rounded transition cursor-pointer" data-cmd="bold" title="Bold">B</button>
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs italic font-serif text-amber-900 hover:bg-white rounded transition cursor-pointer" data-cmd="italic" title="Italic">I</button>
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs underline text-amber-900 hover:bg-white rounded transition cursor-pointer" data-cmd="underline" title="Underline">U</button>
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs line-through text-amber-900 hover:bg-white rounded transition cursor-pointer" data-cmd="strikeThrough" title="Strikethrough">S</button>
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs text-amber-900 hover:bg-white rounded transition cursor-pointer" data-cmd="insertUnorderedList" title="Bullet List">&bull;</button>
                            <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-2 py-0.5 text-xs text-amber-900 hover:bg-white rounded transition cursor-pointer" data-cmd="insertOrderedList" title="Numbered List">1.</button>
                        </span>
                        <span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-800 bg-amber-100/90 px-2.5 py-1 rounded-lg border border-amber-300">
                            <svg class="w-3.5 h-3.5 text-amber-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            INTERNAL ONLY — Tidak Muncul di PDF Klien
                        </span>
                    </div>
                </div>

                <p class="text-xs text-amber-800/90 mb-3 leading-relaxed">
                    Gunakan kolom ini untuk menginfokan Sales jika ada tipe barang discontinue/EOL, pergantian part supersession, info minimal lisensi, atau catatan internal lainnya. Sales dapat menyalin format ini ke WhatsApp dalam 1 klik.
                </p>

                {{-- Quick Snippet Helper Buttons --}}
                <div class="flex flex-wrap items-center gap-1.5 mb-2.5">
                    <span class="text-[11px] font-bold text-amber-900 mr-1 flex items-center gap-1">
                        <svg class="w-3 h-3 text-amber-600" fill="currentColor" viewBox="0 0 20 20"><path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/></svg>
                        Template Cepat:
                    </span>
                    <button type="button" @click="insertSnippet('· [Nama Barang] > Discontinue / EOL, diganti type [Type Baru]')"
                            class="px-2.5 py-1 text-xs font-semibold bg-white hover:bg-amber-100/80 text-amber-900 border border-amber-300 rounded-lg shadow-2xs transition active:scale-95 cursor-pointer">
                        + Discontinue / EOL
                    </button>
                    <button type="button" @click="insertSnippet('· [Nama Barang] > Spek berbeda: [Rincian perubahan]')"
                            class="px-2.5 py-1 text-xs font-semibold bg-white hover:bg-amber-100/80 text-amber-900 border border-amber-300 rounded-lg shadow-2xs transition active:scale-95 cursor-pointer">
                        + Spek Pengganti
                    </button>
                    <button type="button" @click="insertSnippet('· [Nama Barang] > Info lisensi/stok: [Rincian stok/durasi minimal]')"
                            class="px-2.5 py-1 text-xs font-semibold bg-white hover:bg-amber-100/80 text-amber-900 border border-amber-300 rounded-lg shadow-2xs transition active:scale-95 cursor-pointer">
                        + Info Lisensi/Stok
                    </button>
                    <button type="button" @click="insertSnippet('· [Nama Barang] > Harga penawaran sudah include komisi [Nominal / Rincian]')"
                            class="px-2.5 py-1 text-xs font-semibold bg-white hover:bg-amber-100/80 text-amber-900 border border-amber-300 rounded-lg shadow-2xs transition active:scale-95 cursor-pointer">
                        + Include Komisi
                    </button>
                    <button type="button" @click="insertSnippet('file sudah dimasukan ke folder sales')"
                            class="px-2.5 py-1 text-xs font-semibold bg-white hover:bg-amber-100/80 text-amber-900 border border-amber-300 rounded-lg shadow-2xs transition active:scale-95 cursor-pointer">
                        + File dimasukan ke folder sales
                    </button>
                </div>

                <div contenteditable="true"
                     class="rte-editor mini-rich-editor w-full text-xs text-slate-800 bg-white border border-amber-300 rounded-xl p-3 focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500 transition resize-y font-mono font-medium leading-relaxed min-h-[110px] overflow-auto">{!! \App\Helpers\RfqNoteHelper::renderHtml(old('admin_note', $rfq->admin_note)) !!}</div>
                <textarea 
                    name="admin_note" 
                    id="rfq-admin-note" 
                    rows="4" 
                    style="display:none;"
                    class="hidden"
                    placeholder="Tulis catatan internal untuk Sales di sini, contoh:&#10;· C9115AXI-X : Cisco Catalyst 9115AX Series > EOL, ganti type C9115AXI-F&#10;· AIR-DNA-E : Cisco Wireless DNA > tidak ada, paling pendek 3 tahun&#10;file sudah dimasukan ke folder sales">{{ old('admin_note', $rfq->admin_note) }}</textarea>

                @if($rfq->admin_note_updated_at)
                <div class="mt-2 text-[11px] text-amber-800/80 flex items-center gap-1.5 font-medium">
                    <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Terakhir diperbarui oleh <strong>{{ $rfq->adminNoteAuthor?->name ?? 'Admin' }}</strong> pada {{ $rfq->admin_note_updated_at->format('d/m/Y H:i') }}</span>
                </div>
                @endif
            </div>

            {{-- Format Pajak & Tampilan Quotation (PPN) --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs mb-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <label class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2zM10 8.5a.5.5 0 11-1 0 .5.5 0 011 0zm5 5a.5.5 0 11-1 0 .5.5 0 011 0z"/>
                        </svg>
                        Format Pajak &amp; Tampilan Quotation (PPN)
                    </label>
                    @php
                        $isAutoInclude = $rfq->isIncludeTax();
                        $currentTaxType = old('tax_type', $rfq->tax_type ?? 'auto');
                    @endphp
                    <span class="text-xs text-blue-700 font-semibold bg-blue-50 px-2.5 py-1 rounded-lg border border-blue-100">
                        Tipe Klien: {{ $rfq->customer?->customer_type ?? 'Otomatis' }} &bull; Default: {{ $isAutoInclude ? 'Include PPN' : 'Rincian PPN 11%' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <label class="flex items-start p-3.5 rounded-xl border border-slate-200 cursor-pointer transition hover:bg-slate-50 bg-slate-50/40">
                        <input type="radio" name="tax_type" value="auto" class="mt-0.5 text-blue-600 focus:ring-blue-500" {{ $currentTaxType === 'auto' ? 'checked' : '' }}>
                        <div class="ml-3">
                            <span class="block text-xs font-bold text-slate-800">Otomatis (Sesuai Klien)</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5 leading-snug">
                                Perorangan otomatis Include PPN (1 baris), PT/CV rincian PPN 11% (3 baris).
                            </span>
                        </div>
                    </label>

                    <label class="flex items-start p-3.5 rounded-xl border border-slate-200 cursor-pointer transition hover:bg-slate-50 bg-slate-50/40">
                        <input type="radio" name="tax_type" value="include" class="mt-0.5 text-blue-600 focus:ring-blue-500" {{ $currentTaxType === 'include' ? 'checked' : '' }}>
                        <div class="ml-3">
                            <span class="block text-xs font-bold text-slate-800">Include PPN (Pribadi / Perorangan)</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5 leading-snug">
                                Format 1 baris TOTAL HARGA. Baris PPN 11% disembunyikan agar harga tidak tampak besar.
                            </span>
                        </div>
                    </label>

                    <label class="flex items-start p-3.5 rounded-xl border border-slate-200 cursor-pointer transition hover:bg-slate-50 bg-slate-50/40">
                        <input type="radio" name="tax_type" value="exclude" class="mt-0.5 text-blue-600 focus:ring-blue-500" {{ $currentTaxType === 'exclude' ? 'checked' : '' }}>
                        <div class="ml-3">
                            <span class="block text-xs font-bold text-slate-800">Rincian PPN 11% (PT / CV / B2B)</span>
                            <span class="block text-[11px] text-slate-500 mt-0.5 leading-snug">
                                Format 3 baris resmi: TOTAL (DPP), PPn 11%, dan TOTAL HARGA (Grand Total).
                            </span>
                        </div>
                    </label>
                </div>
            </div>

            {{-- Ketentuan Sistem Pembayaran (Payment Terms) --}}
            @php
                $currentTermType = old('payment_term_type', $rfq->payment_term_type ?? 'tempo');
                $currentTermDays = (int) old('payment_term_days', $rfq->payment_term_days ?? 14);
                if ($currentTermDays <= 0) {
                    $currentTermDays = 14;
                }

                $selectedPreset = 'tempo_14';
                if ($currentTermType === 'cbd_b2b') {
                    $selectedPreset = 'cbd_b2b';
                } elseif ($currentTermType === 'cbd_personal') {
                    $selectedPreset = 'cbd_personal';
                } elseif ($currentTermType === 'tempo') {
                    if (in_array($currentTermDays, [7, 14, 30, 45, 60])) {
                        $selectedPreset = 'tempo_' . $currentTermDays;
                    } else {
                        $selectedPreset = 'tempo_custom';
                    }
                }
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs mb-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                    <label class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        Ketentuan Sistem Pembayaran (Payment Terms)
                    </label>
                    <span id="payment-term-badge" class="text-xs text-emerald-700 font-semibold bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-100">
                        Pilihan Aktif
                    </span>
                </div>

                <input type="hidden" name="payment_term_type" id="payment_term_type" value="{{ $currentTermType }}">

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-start">
                    <div class="md:col-span-2 space-y-3">
                        <div>
                            <label for="payment_term_preset" class="block text-xs font-bold text-slate-700 mb-1">
                                Opsi Sistem Pembayaran
                            </label>
                            <select id="payment_term_preset" class="w-full text-xs font-medium text-slate-800 bg-white border border-slate-300 rounded-xl p-2.5 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition shadow-2xs">
                                <optgroup label="Tempo Pembayaran (B2B Standard)">
                                    <option value="tempo_14" {{ $selectedPreset === 'tempo_14' ? 'selected' : '' }}>Tempo 14 Hari (Standar B2B - Default)</option>
                                    <option value="tempo_7" {{ $selectedPreset === 'tempo_7' ? 'selected' : '' }}>Tempo 7 Hari</option>
                                    <option value="tempo_30" {{ $selectedPreset === 'tempo_30' ? 'selected' : '' }}>Tempo 30 Hari</option>
                                    <option value="tempo_45" {{ $selectedPreset === 'tempo_45' ? 'selected' : '' }}>Tempo 45 Hari</option>
                                    <option value="tempo_60" {{ $selectedPreset === 'tempo_60' ? 'selected' : '' }}>Tempo 60 Hari</option>
                                    <option value="tempo_custom" {{ $selectedPreset === 'tempo_custom' ? 'selected' : '' }}>Tempo Kustom (Isi Hari Bebas)</option>
                                </optgroup>
                                <optgroup label="Cash Before Delivery (CBD)">
                                    <option value="cbd_b2b" {{ $selectedPreset === 'cbd_b2b' ? 'selected' : '' }}>Cash Before Delivery (B2B / Perusahaan - Tanpa Rekening)</option>
                                    <option value="cbd_personal" {{ $selectedPreset === 'cbd_personal' ? 'selected' : '' }}>Cash Before Delivery (Pribadi / Klien Baru - Rincian Bank Mandiri)</option>
                                </optgroup>
                            </select>
                        </div>

                        <div id="tempo-options-wrapper" class="grid grid-cols-1 md:grid-cols-2 gap-4 {{ str_starts_with($selectedPreset, 'tempo_') ? '' : 'hidden' }}">
                            <div id="custom-days-wrapper" class="{{ $selectedPreset === 'tempo_custom' ? '' : 'hidden' }}">
                                <label for="payment_term_days" class="block text-xs font-bold text-slate-700 mb-1">
                                    Masukkan Jumlah Hari Tempo
                                </label>
                                <div class="relative w-full max-w-xs">
                                    <input type="number" 
                                           name="payment_term_days" 
                                           id="payment_term_days" 
                                           value="{{ $currentTermDays }}" 
                                           min="1" 
                                           max="365" 
                                           placeholder="Contoh: 21"
                                           class="w-full text-xs font-semibold text-slate-800 bg-slate-50 border border-slate-300 rounded-xl py-2 pl-3 pr-14 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                                    <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs font-medium text-slate-500 pointer-events-none">
                                        Hari
                                    </span>
                                </div>
                                <span class="block text-[11px] text-slate-500 mt-1">
                                    Tentukan berapa hari jangka waktu tempo invoice untuk klien ini.
                                </span>
                            </div>

                            <div id="dp-percent-wrapper">
                                <label for="payment_term_dp_percent" class="block text-xs font-bold text-slate-700 mb-1">
                                    Uang Muka / DP (%) (Opsional)
                                </label>
                                <div class="relative w-full max-w-xs">
                                    <input type="number" 
                                           name="payment_term_dp_percent" 
                                           id="payment_term_dp_percent" 
                                           value="{{ old('payment_term_dp_percent', $rfq->payment_term_dp_percent ?? '') }}" 
                                           min="1" 
                                           max="99" 
                                           placeholder="Contoh: 50"
                                           class="w-full text-xs font-semibold text-slate-800 bg-slate-50 border border-slate-300 rounded-xl py-2 pl-3 pr-10 focus:bg-white focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 transition">
                                    <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs font-bold text-slate-500 pointer-events-none">
                                        %
                                    </span>
                                </div>
                                <span class="block text-[11px] text-slate-500 mt-1">
                                    Isi jika ada DP (misal 50). Kosongkan jika tempo normal tanpa uang muka.
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Box Pratinjau Teks Lembar Quotation --}}
                    <div class="bg-slate-50/80 rounded-xl border border-slate-200 p-3.5 text-xs">
                        <div class="font-bold text-slate-700 mb-2 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            Pratinjau di Quotation:
                        </div>
                        <div id="payment-term-preview-content" class="bg-white rounded-lg p-2.5 border border-slate-200/80 text-[11px] leading-relaxed">
                            {{-- Diisi secara dinamis oleh JavaScript --}}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Sticky Executive Grand Total Summary Bar --}}
            <div class="sticky bottom-4 z-20 bg-white/95 backdrop-blur-md p-4 rounded-2xl border border-slate-200/90 shadow-xl flex flex-col md:flex-row items-center justify-between gap-4 mt-6">
                <div class="flex flex-wrap items-center gap-6 divide-y md:divide-y-0 md:divide-x divide-slate-200 w-full md:w-auto">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Total Modal Seluruh Item</span>
                            <span class="text-sm font-bold font-mono text-slate-800">Rp <span id="grand-total-modal">0</span></span>
                        </div>
                    </div>

                    <div class="pt-2 md:pt-0 md:pl-6">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 block">Estimasi Total Laba Kotor</span>
                        <span class="text-sm font-bold font-mono text-emerald-600">+Rp <span id="grand-total-profit">0</span></span>
                    </div>

                    <div class="pt-2 md:pt-0 md:pl-6">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 block">Grand Total Penawaran Jual</span>
                        <span class="text-lg font-extrabold font-mono text-blue-700">Rp <span id="grand-total-sales">0</span></span>
                    </div>
                </div>

                <div class="flex items-center gap-3 w-full md:w-auto justify-end">
                    <span id="autosave-status-badge" class="hidden items-center gap-1.5 text-[11px] font-semibold text-slate-500 bg-slate-50 px-2.5 py-1.5 rounded-lg border border-slate-200">
                        <svg class="w-3.5 h-3.5 text-emerald-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Draf tersimpan di browser</span>
                    </span>
                    <button type="button" onclick="openQuotationPreview(false)" class="inline-flex items-center gap-2 px-4 py-2.5 text-xs sm:text-sm font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 rounded-xl shadow-xs transition hover:border-slate-400 active:scale-95 cursor-pointer">
                        <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Preview Penawaran</span>
                    </button>
                    <a href="{{ route('rfq.show', $rfq) }}" class="px-4 py-2.5 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-xl transition">
                        Batal
                    </a>
                    <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 text-sm font-bold text-white rounded-xl shadow-lg transition-all hover:-translate-y-0.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        @if(auth()->user()->isLeader() || auth()->user()->isSuperAdmin())
                            Simpan &amp; Sesuaikan HPP (Leader)
                        @elseif($rfq->isPendingAdmin())
                            Submit HPP ke Leader
                        @elseif($rfq->status === \App\Models\Rfq::STATUS_PENDING_LEADER)
                            Simpan &amp; Update HPP
                        @else
                            Simpan &amp; Ajukan Revisi HPP ke Leader
                        @endif
                    </button>
                </div>
            </div>

        </form>
    </div>

    {{-- Modal Pratinjau Quotation Sebelum ACC Leader --}}
    <div id="quotation-preview-modal" class="fixed inset-0 z-50 hidden overflow-hidden bg-slate-900/80 backdrop-blur-sm transition-opacity">
        <div class="flex flex-col h-full w-full max-w-7xl mx-auto p-2 sm:p-4 md:p-6">
            <div class="bg-white rounded-2xl shadow-2xl flex flex-col h-full overflow-hidden border border-slate-200">
                <div class="px-5 py-3.5 bg-slate-900 text-white flex items-center justify-between flex-shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-blue-600 text-white flex items-center justify-center font-bold">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-white flex items-center gap-2">
                                <span>Pratinjau Lembar Quotation (Draft Preview)</span>
                                <span class="text-[10px] bg-amber-500/20 text-amber-300 border border-amber-400/30 px-2 py-0.5 rounded-full font-semibold">Sebelum ACC Leader</span>
                            </h3>
                            <p class="text-[11px] text-slate-400">Cek format penempatan item, pengelompokan kategori, dan baris catatan resmi.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="openQuotationPreview(true)" class="px-3 py-1.5 text-xs font-semibold text-slate-300 hover:text-white bg-slate-800 hover:bg-slate-700 rounded-lg transition flex items-center gap-1.5 cursor-pointer" title="Buka di tab baru browser">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            <span>Tab Baru</span>
                        </button>
                        <button type="button" onclick="closeQuotationPreview()" class="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800 transition cursor-pointer" title="Tutup (Esc)">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                <div class="flex-1 bg-slate-600 relative overflow-hidden">
                    <div id="preview-loading-spinner" class="absolute inset-0 flex items-center justify-center bg-slate-800/80 z-10 text-white gap-2">
                        <svg class="animate-spin h-6 w-6 text-blue-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span class="text-sm font-semibold">Memuat pratinjau penawaran...</span>
                    </div>
                    <iframe id="quotation-preview-iframe" name="quotation_preview_iframe" class="w-full h-full border-0 bg-[#525659]" onload="hidePreviewLoading()"></iframe>
                </div>
            </div>
        </div>
    </div>

    {{-- Interactive Calculation Engine --}}
    <script>
        const mpPediaRate = Number('{{ $mpPediaRate ?? 336179 }}');
        const defaultCustomerOngkir = Number('{{ (float)($rfq->customer->ongkir_pedia ?? 0) }}');
        let tempItemSeq = 1;
        const DRAFT_KEY = 'crm_rfq_draft_{{ $rfq->id }}';
        let draftSaveTimer = null;
        let isFormDirty = false;
        let isFormSubmitting = false;

        function flushMiniRichEditors() {
            document.querySelectorAll('.mini-rich-wrapper, .mini-rich-editor-wrapper').forEach(function(wrap) {
                const ed = wrap.querySelector('.mini-rich-editor, .rte-editor, [contenteditable="true"]');
                const ta = wrap.querySelector('textarea');
                if (ed && ta) {
                    const textOnly = ed.innerText.replace(/[\s\u00a0\u200b]+/g, '').trim();
                    let val = (!textOnly && !ed.querySelector('img')) ? '' : ed.innerHTML.replace(/(?:&amp;nbsp;|&nbsp;|&#160;|&nbsp)(?![a-zA-Z0-9])/gi, ' ');
                    if (val && (val.includes('<div') || val.includes('<p'))) {
                        val = val.replace(/<(?:div|p)\b[^>]*>\s*(?:<br\s*\/?>)?\s*<\/(?:div|p)>/gi, '<br>')
                                 .replace(/^\s*<(?:div|p)\b([^>]*)>/gi, '<span$1>')
                                 .replace(/<(?:div|p)\b([^>]*)>/gi, '<br><span$1>')
                                 .replace(/<\/(?:div|p)>/gi, '</span>');
                    }
                    ta.value = val;
                }
            });
        }

        function validatePriceFormSubmit(event) {
            flushMiniRichEditors();
            const itemCards = document.querySelectorAll('.item-card-row');
            if (itemCards.length === 0) {
                alert('Mohon tambahkan minimal satu item untuk dihitung HPP & Penawarannya.');
                if (event) event.preventDefault();
                return false;
            }

            // Validasi kelengkapan nama item & integritas tiap kartu item
            for (let i = 0; i < itemCards.length; i++) {
                const card = itemCards[i];
                const cardNum = i + 1;
                const nameInput = card.querySelector('input[name*="[product_name]"]');
                const nameVal = nameInput ? nameInput.value.trim() : '';

                if (!nameVal) {
                    alert(`Item #${cardNum} belum memiliki Nama Item / Produk. Mohon lengkapi nama item atau hapus kartu tersebut jika tidak digunakan.`);
                    if (nameInput) {
                        nameInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        nameInput.focus();
                    }
                    if (event) event.preventDefault();
                    return false;
                }

                const bundleToggle = card.querySelector('input[id^="toggle-bundle-"]');
                const isBundle = bundleToggle ? bundleToggle.checked : false;
                const itemIdMatch = card.id ? card.id.replace('item-card-', '') : null;

                if (isBundle && itemIdMatch) {
                    calculateBundle(itemIdMatch);
                } else if (itemIdMatch) {
                    const hppInput = document.getElementById('hpp-' + itemIdMatch);
                    if (hppInput && !hppInput.value.trim()) {
                        hppInput.value = '0';
                    }
                }
            }

            isFormSubmitting = true;
            try {
                localStorage.removeItem(DRAFT_KEY);
            } catch (e) {}

            // Beri visual loading pada tombol submit agar user mendapat umpan balik langsung
            const submitBtn = event?.submitter || document.querySelector('#price-calculation-form button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                submitBtn.innerHTML = `
                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline-block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Menyimpan &amp; Mengirim...</span>
                `;
            }

            return true;
        }

        function updateAllCardNumbers() {
            document.querySelectorAll('[id^="items-container-"]').forEach(container => {
                let idx = 1;
                container.querySelectorAll('.item-badge-num').forEach(el => {
                    el.innerText = '#' + (idx++);
                });
            });
            const headerTotalEl = document.getElementById('header-total-items');
            if (headerTotalEl) {
                headerTotalEl.innerText = document.querySelectorAll('.item-card-row').length;
            }
        }

        function updateBlockCount(blockKey) {
            const container = document.getElementById('items-container-' + blockKey);
            if (!container) return;
            const cards = container.querySelectorAll('.item-card-row');
            const badge = document.getElementById('block-count-badge-' + blockKey);
            if (badge) {
                badge.innerText = cards.length + ' Item';
            }
            const emptyState = document.getElementById('empty-state-' + blockKey);
            if (emptyState) {
                if (cards.length === 0) {
                    emptyState.classList.remove('hidden');
                } else {
                    emptyState.classList.add('hidden');
                }
            }
        }

        function isItemFilled(card, itemId) {
            if (!card) return false;

            // Jika item dari database (bukan ID temporer new_)
            if (!String(itemId).startsWith('new_')) {
                return true;
            }

            // Periksa nama produk
            const nameInput = card.querySelector('input[name$="[product_name]"]');
            const name = nameInput ? nameInput.value.trim() : '';
            if (name && name !== 'Item Baru') {
                return true;
            }

            // Periksa modal HPP dasar
            const hppInput = document.getElementById('hpp-' + itemId);
            const hpp = hppInput ? parseRupiah(hppInput.value) : 0;
            if (hpp > 0) {
                return true;
            }

            // Periksa vendor
            const vendorInput = card.querySelector('input[name$="[vendor_name]"]') || document.getElementById('vendor-input-' + itemId);
            const vendor = vendorInput ? vendorInput.value.trim() : '';
            if (vendor) {
                return true;
            }

            // Periksa deskripsi atau keterangan
            const descInput = card.querySelector('textarea[name$="[description]"]');
            const desc = descInput ? descInput.value.trim() : '';
            if (desc) {
                return true;
            }

            // Periksa biaya kirim atau fee
            const biayaKirimInput = document.getElementById('biaya-kirim-' + itemId);
            const biayaKirim = biayaKirimInput ? parseRupiah(biayaKirimInput.value) : 0;
            if (biayaKirim > 0) {
                return true;
            }

            const feeEuInput = document.getElementById('fee-eu-' + itemId);
            const feeEu = feeEuInput ? parseRupiah(feeEuInput.value) : 0;
            if (feeEu > 0) {
                return true;
            }

            return false;
        }

        function deletePriceItem(itemId, blockKey) {
            const card = document.getElementById('card-item-' + itemId);
            if (!card) return;

            // Validasi apakah item sudah memiliki data isian
            if (isItemFilled(card, itemId)) {
                const nameInput = card.querySelector('input[name$="[product_name]"]');
                const displayNameEl = document.getElementById('display-name-' + itemId);
                const itemName = (nameInput && nameInput.value.trim()) 
                    ? nameInput.value.trim() 
                    : (displayNameEl && displayNameEl.innerText.trim() ? displayNameEl.innerText.trim() : 'item ini');

                const msg = 'Apakah Anda yakin ingin menghapus item "' + itemName + '"?\n\nData modal HPP, margin, dan kalkulasi yang sudah diisi pada item ini akan terhapus.';
                if (!confirm(msg)) {
                    return;
                }
            }

            card.remove();
            if (['material_support', 'jasa_pemasangan'].includes(blockKey)) {
                const cInput = document.getElementById('custom-total-' + blockKey);
                if (cInput && cInput.dataset.userTyped !== '1') {
                    cInput.dataset.isManual = '0';
                    const isManInput = document.getElementById('is-manual-' + blockKey);
                    if (isManInput) isManInput.value = '0';
                    const manBadge = document.getElementById('manual-indicator-' + blockKey);
                    if (manBadge) manBadge.style.display = 'none';
                    const rstBtn = document.getElementById('btn-reset-auto-' + blockKey);
                    if (rstBtn) rstBtn.style.display = 'none';
                }
            }
            updateBlockCount(blockKey);
            updateAllCardNumbers();
            updateGrandTotals();
            triggerAutoSave();
        }

        function renderBundleBodyTemplate(itemId, name, qty, unit, desc, delivery) {
            return `
            <div id="bundle-body-${itemId}" class="p-5 lg:p-6 space-y-5 w-full max-w-full overflow-hidden" style="display: none;">
                <div class="bg-gradient-to-r from-indigo-50/90 via-blue-50/60 to-slate-50 p-4 rounded-2xl border border-indigo-200 shadow-2xs">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-sm shadow-xs">🖥️</span>
                            <div>
                                <h4 class="font-extrabold text-sm text-slate-800 flex items-center gap-2">
                                    <span>Paket PC Rakitan / Item Bundling</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-300">Format Excel Lembar2</span>
                                </h4>
                                <p class="text-[11px] text-slate-500">Kalkulasi 10 komponen otomatis di-rollup menjadi 1 baris di penawaran klien (Q1) dengan spek berbutir.</p>
                            </div>
                        </div>
                        
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="text-[11px] font-bold text-slate-600 mr-1 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                Template:
                            </span>
                            <button type="button" onclick="applyPcTemplate('${itemId}', 'bisnis_i5')"
                                    class="px-2.5 py-1 text-xs font-bold bg-white hover:bg-indigo-50 text-indigo-700 border border-indigo-300 rounded-lg transition shadow-2xs hover:shadow active:scale-95 cursor-pointer">
                                ⚡ Bisnis i5 (Excel)
                            </button>
                            <button type="button" onclick="applyPcTemplate('${itemId}', 'office_i3')"
                                    class="px-2.5 py-1 text-xs font-bold bg-white hover:bg-blue-50 text-blue-700 border border-blue-300 rounded-lg transition shadow-2xs hover:shadow active:scale-95 cursor-pointer">
                                ⚡ Office i3
                            </button>
                            <button type="button" onclick="applyPcTemplate('${itemId}', 'workstation_i7')"
                                    class="px-2.5 py-1 text-xs font-bold bg-white hover:bg-purple-50 text-purple-700 border border-purple-300 rounded-lg transition shadow-2xs hover:shadow active:scale-95 cursor-pointer">
                                ⚡ Workstation i7
                            </button>
                            <button type="button" onclick="applyPcTemplate('${itemId}', 'mini_pc')"
                                    class="px-2.5 py-1 text-xs font-bold bg-white hover:bg-teal-50 text-teal-700 border border-teal-300 rounded-lg transition shadow-2xs hover:shadow active:scale-95 cursor-pointer">
                                ⚡ Mini PC NUC
                            </button>
                            <button type="button" onclick="clearPcComponents('${itemId}')"
                                    class="px-2 py-1 text-xs font-semibold bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 rounded-lg transition shadow-2xs active:scale-95 cursor-pointer"
                                    title="Kosongkan seluruh baris komponen">
                                🧹 Kosongkan
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3 pt-3 border-t border-indigo-100">
                        <div class="md:col-span-6">
                            <label class="text-[11px] font-bold text-slate-700 mb-1 block">
                                Nama Paket PC (Tampil di Quotation Klien) <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" id="bundle-product-name-${itemId}"
                                   value="${name || ''}"
                                   class="w-full text-xs font-bold text-slate-800 border-indigo-200 rounded-xl focus:border-indigo-500 focus:ring-indigo-500 shadow-2xs uppercase tracking-tight bg-white"
                                   placeholder="Contoh: PC RAKITAN INTEL CORE i5-12400 | 16GB | 1TB SSD | MONITOR 24''"
                                   oninput="syncBundleItemName('${itemId}', this.value)">
                        </div>
                        <div class="md:col-span-2">
                            <label class="text-[11px] font-bold text-slate-700 mb-1 block">Qty Unit PC <span class="text-rose-500">*</span></label>
                            <input type="number" id="bundle-qty-${itemId}" min="1"
                                   value="${qty || 1}"
                                   class="w-full text-xs font-bold text-center border-indigo-200 rounded-xl focus:border-indigo-500 focus:ring-indigo-500 shadow-2xs bg-white"
                                   oninput="syncBundleQty('${itemId}', this.value)">
                        </div>
                        <div class="md:col-span-2">
                            <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Satuan</label>
                            <input type="text" id="bundle-unit-${itemId}"
                                   value="${unit || 'Unit'}"
                                   class="w-full text-xs text-center border-indigo-200 rounded-xl focus:border-indigo-500 focus:ring-indigo-500 shadow-2xs bg-white"
                                   placeholder="Unit"
                                   oninput="syncBundleUnit('${itemId}', this.value)">
                        </div>
                        <div class="md:col-span-2">
                            <label class="text-[11px] font-semibold text-indigo-900 mb-1 flex items-center justify-between" title="Biaya bensin, toll, kurir antar ke klien (di Excel Rp 107.100). Otomatis dibebankan ke Part #1">
                                <span>Biaya Antar Lokal</span>
                                <span class="text-[10px] text-indigo-600 font-mono">Part #1</span>
                            </label>
                            <div class="relative rounded-xl shadow-2xs">
                                <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-xs font-medium text-slate-400">Rp</span>
                                <input type="text" inputmode="numeric" id="bundle-delivery-cost-${itemId}"
                                       value="${formatRupiah(delivery || 107100)}"
                                       class="w-full pl-8 pr-2.5 py-1.5 text-xs font-bold text-slate-800 border-indigo-200 rounded-xl rupiah-input text-right focus:border-indigo-500 focus:ring-indigo-500 bg-white"
                                       placeholder="107.100"
                                       oninput="updateBundleDeliveryCost('${itemId}')">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 shadow-sm bg-white custom-scrollbar">
                    <table class="min-w-[1520px] w-full text-left text-xs text-slate-700 border-collapse" id="bundle-table-${itemId}">
                        <thead class="bg-slate-100/90 text-[11px] font-bold text-slate-700 uppercase tracking-wider border-b border-slate-200 select-none">
                            <tr>
                                <th class="py-2.5 px-2 text-center w-14 min-w-[55px]" title="Nomor urut & Checklist Tampil di Quotation Klien"><span>#</span><span class="block text-[9px] font-normal text-slate-400 font-sans normal-case">Tampil</span></th>
                                <th class="py-2.5 px-2.5 w-36 min-w-[140px]">Kategori</th>
                                <th class="py-2.5 px-3 min-w-[340px]">Nama Komponen / Spesifikasi Part <span class="text-rose-500">*</span></th>
                                <th class="py-2.5 px-2 w-28 min-w-[105px] text-center">Qty / PC<span class="block text-[9px] font-normal text-slate-400 font-sans normal-case">Resep 1 Unit</span></th>
                                <th class="py-2.5 px-2.5 w-40 min-w-[150px]">Vendor / Toko</th>
                                <th class="py-2.5 px-2.5 w-40 min-w-[155px] text-right bg-amber-50/60 text-amber-900 font-extrabold whitespace-nowrap">Modal HPP (Ex PPN) <span class="text-rose-500">*</span></th>
                                <th class="py-2.5 px-2.5 w-32 min-w-[115px] text-right">Ongkir Vendor</th>
                                <th class="py-2.5 px-2.5 w-32 min-w-[115px] text-right">Biaya Kirim</th>
                                <th class="py-2.5 px-1.5 w-20 min-w-[80px] text-center">Margin %</th>
                                <th class="py-2.5 px-2 w-24 min-w-[95px] text-center">Ceiling</th>
                                <th class="py-2.5 px-3 w-40 min-w-[150px] text-right bg-indigo-50/60 text-indigo-900 font-extrabold whitespace-nowrap">Harga Jual Part</th>
                                <th class="py-2.5 px-1.5 text-center w-12 min-w-[48px]">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="bundle-components-tbody-${itemId}" class="divide-y divide-slate-100">
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <button type="button" onclick="addPcComponentRow('${itemId}')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-xl transition shadow-2xs active:scale-95 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Baris Komponen</span>
                    </button>

                    <button type="button" onclick="syncPcSpecsToDescription('${itemId}')"
                            id="btn-sync-specs-${itemId}"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-emerald-800 bg-emerald-100 hover:bg-emerald-200 border border-emerald-300 rounded-xl transition shadow-2xs hover:shadow active:scale-95 cursor-pointer">
                        <svg class="w-4 h-4 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>🔄 Sinkronkan Spek ke Deskripsi Penawaran</span>
                    </button>
                </div>

                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 mini-rich-editor-wrapper mini-rich-wrapper" id="bundle-wrapper-${itemId}">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Spesifikasi Teknis (Tampil di Quotation Klien / PDF Sheet Q1)
                        </label>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center gap-0.5 bg-white rounded-lg p-0.5 border border-slate-200">
                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] font-bold text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="bold" title="Bold">B</button>
                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] italic font-serif text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="italic" title="Italic">I</button>
                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] underline text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="underline" title="Underline">U</button>
                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] line-through text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="strikeThrough" title="Strikethrough">S</button>
                                <div class="relative inline-flex items-center rte-color-wrapper">
                                    <button type="button" onmousedown="event.preventDefault()" class="rte-color-btn px-1.5 py-0.5 text-[11px] font-bold text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer flex flex-col items-center justify-center leading-none" title="Warna Teks">
                                        <span class="font-bold">A</span>
                                        <span class="rte-color-bar w-3 h-[2px] bg-red-600 rounded-full mt-0.5"></span>
                                    </button>
                                    <div class="rte-color-palette hidden absolute z-50 top-full right-0 sm:left-0 sm:right-auto mt-1 bg-white border border-slate-200 rounded-xl shadow-lg p-2 flex items-center gap-1.5">
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-slate-900 border border-slate-300 hover:scale-110 transition cursor-pointer" data-color="#0f172a" title="Hitam (Default)"></button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-red-600 border border-red-300 hover:scale-110 transition cursor-pointer" data-color="#dc2626" title="Merah"></button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-blue-600 border border-blue-300 hover:scale-110 transition cursor-pointer" data-color="#2563eb" title="Biru"></button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-emerald-600 border border-emerald-300 hover:scale-110 transition cursor-pointer" data-color="#16a34a" title="Hijau"></button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-amber-500 border border-amber-300 hover:scale-110 transition cursor-pointer" data-color="#d97706" title="Oranye / Amber"></button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-purple-600 border border-purple-300 hover:scale-110 transition cursor-pointer" data-color="#9333ea" title="Ungu"></button>
                                        <label class="w-4 h-4 rounded-full border border-slate-300 cursor-pointer overflow-hidden relative flex items-center justify-center bg-gradient-to-tr from-rose-500 via-amber-400 to-blue-500 hover:scale-110 transition" title="Pilih Warna Custom">
                                            <input type="color" class="rte-custom-color absolute opacity-0 w-0 h-0 pointer-events-none" value="#dc2626">
                                        </label>
                                    </div>
                                </div>
                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="insertUnorderedList" title="Bullet List">&bull;</button>
                                <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] text-slate-700 hover:bg-slate-100 rounded transition cursor-pointer" data-cmd="insertOrderedList" title="Numbered List">1.</button>
                            </span>
                            <span class="text-[11px] text-slate-500 hidden sm:inline">Bisa diedit atau ditambah catatan garansi</span>
                        </div>
                    </div>
                    <div contenteditable="true"
                         class="rte-editor mini-rich-editor w-full min-h-[140px] text-xs font-mono border border-slate-200 rounded-xl p-3 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 shadow-2xs leading-relaxed bg-white overflow-auto"
                         placeholder="Daftar spesifikasi komponen akan tersusun otomatis saat klik tombol 'Sinkronkan Spek'...">${desc ? (desc.includes('<') ? desc : desc.replace(/\n/g, '<br>')) : ''}</div>
                    <textarea id="bundle-description-${itemId}" rows="6"
                              style="display:none;"
                              class="hidden"
                              placeholder="Daftar spesifikasi komponen akan tersusun otomatis saat klik tombol 'Sinkronkan Spek'..."
                              oninput="syncBundleDescription('${itemId}', this.value, 'bundle')">${desc || ''}</textarea>
                </div>

                <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 text-white shadow-md border border-slate-700 space-y-4">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 items-center">
                        <div>
                            <span class="text-[10px] text-slate-400 uppercase tracking-wider block font-semibold">Total Modal / Unit (Ex PPN)</span>
                            <span class="text-lg font-bold font-mono text-slate-200" id="bundle-rollup-modal-${itemId}">Rp 0</span>
                            <span class="text-[10px] text-slate-400 block mt-0.5">Modal 1 Unit PC (Include Antar)</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-emerald-400 uppercase tracking-wider block font-bold">Harga Jual / Unit (Saler)</span>
                            <span class="text-xl font-extrabold font-mono text-emerald-400" id="bundle-rollup-selling-${itemId}">Rp 0</span>
                            <span class="text-[10px] text-slate-400 block mt-0.5">Rollup Ceiling 50k per part</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-indigo-300 uppercase tracking-wider block font-semibold">Estimasi Laba / Unit</span>
                            <span class="text-lg font-bold font-mono text-indigo-200" id="bundle-rollup-profit-${itemId}">Rp 0</span>
                            <span class="text-[10px] text-slate-400 block mt-0.5">Laba bersih per 1 unit PC</span>
                        </div>

                    </div>

                    <!-- Sub-panel Subtotal Total Pesanan (Perkalian Qty PC) -->
                    <div class="pt-3.5 border-t border-slate-700/80 flex flex-wrap items-center justify-between gap-4 bg-slate-950/60 p-3.5 rounded-xl border border-indigo-900/40">
                        <div class="flex items-center gap-3">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-mono tracking-tight">
                                TOTAL PESANAN (<span id="bundle-qty-label-${itemId}">${qty || 1}</span> UNIT)
                            </span>
                            <span class="text-xs text-slate-400 hidden sm:inline">Total nilai penawaran paket untuk dokumen klien:</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-4 sm:gap-6 text-right">
                            <div>
                                <span class="text-[10px] text-slate-400 block">Total Modal Keseluruhan:</span>
                                <span class="text-sm font-bold font-mono text-slate-300" id="bundle-rollup-grand-modal-${itemId}">Rp 0</span>
                            </div>
                            <div>
                                <span class="text-[10px] text-indigo-300 block">Total Laba Bersih:</span>
                                <span class="text-sm font-bold font-mono text-indigo-300" id="bundle-rollup-grand-profit-${itemId}">Rp 0</span>
                            </div>

                            <div class="pl-4 border-l border-slate-700">
                                <span class="text-[10px] text-emerald-300 block uppercase font-bold tracking-wider">Subtotal Penjualan</span>
                                <span class="text-xl font-black font-mono text-emerald-300" id="bundle-rollup-grand-selling-${itemId}">Rp 0</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            `;
        }

        function addNewPriceItem(categoryName, blockKey, initialData = {}) {
            const tempId = 'new_' + Date.now() + '_' + (tempItemSeq++);
            const container = document.getElementById('items-container-' + blockKey);
            if (!container) return;

            const initName = initialData.product_name || '';
            const initVendor = initialData.vendor_name || '';
            const initLinkRef = initialData.link_referensi || '';
            const initQty = initialData.qty !== undefined ? initialData.qty : 1;
            const initUnit = initialData.unit || (categoryName === 'Material Support' ? 'Lot' : (categoryName === 'Jasa Pemasangan' ? 'Lot' : 'Unit'));
            const initDesc = initialData.description || '';
            const initHpp = initialData.hpp !== undefined ? initialData.hpp : 0;
            const initBiayaKirim = initialData.biaya_kirim !== undefined ? initialData.biaya_kirim : 0;
            const initOngkirPedia = initialData.ongkir_pedia !== undefined ? initialData.ongkir_pedia : defaultCustomerOngkir;
            const initFeeEu = initialData.fee_eu !== undefined ? initialData.fee_eu : 0;
            const initMarginType = initialData.margin_type || 'percentage';
            const initMarginValue = initialData.margin_value !== undefined ? initialData.margin_value : 12.5;
            const initCeiling = initialData.custom_ceiling !== undefined ? initialData.custom_ceiling : 50000;

            const catBadge = categoryName ? `<span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">${categoryName}</span>` : '';

            const html = `
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm hover:shadow-md transition-all duration-200 overflow-hidden item-card-row" id="card-item-${tempId}">
                <div class="px-6 py-3.5 bg-gradient-to-r from-slate-50 via-slate-50/50 to-white border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-7 h-7 rounded-lg bg-blue-600 text-white font-bold text-xs flex items-center justify-center shadow-xs item-badge-num">
                            #
                        </span>
                        <div>
                            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                                <span id="display-name-${tempId}">${initName || 'Item Baru'}</span>
                                ${catBadge}
                            </h3>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <label class="relative inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-50 hover:bg-indigo-50 border border-slate-300 hover:border-indigo-300 rounded-xl cursor-pointer transition select-none shadow-2xs text-xs font-bold text-slate-700">
                            <input type="checkbox" name="items[${tempId}][is_bundle]" value="1"
                                   id="toggle-bundle-${tempId}"
                                   class="sr-only peer top-0 left-0"
                                   onchange="toggleBundleMode('${tempId}')">
                            <div class="w-7 h-3.5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[1px] after:left-[1px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-3 after:w-3 after:transition-all peer-checked:bg-indigo-600 relative"></div>
                            <span class="flex items-center gap-1 peer-checked:text-indigo-700">
                                <span>🖥️</span> <span>Mode PC Rakitan</span>
                            </span>
                        </label>
                        <div class="px-3 py-1 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 shadow-2xs">
                            Qty Target: <span class="text-blue-600 font-bold" id="badge-qty-${tempId}">${initQty}</span> <span id="badge-unit-${tempId}">${initUnit}</span>
                        </div>
                        <div class="px-3 py-1 bg-emerald-50 border border-emerald-200 rounded-lg text-xs font-bold text-emerald-800 shadow-2xs font-mono flex items-center gap-1">
                            <span>Total:</span>
                            <span id="badge-total-${tempId}">Rp 0</span>
                        </div>
                        <button type="button" onclick="deletePriceItem('${tempId}', '${blockKey}')"
                            class="p-1.5 rounded-lg text-rose-500 hover:text-rose-700 hover:bg-rose-50 border border-transparent hover:border-rose-200 transition"
                            title="Hapus Item">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>

                <div id="regular-body-${tempId}" class="p-5 lg:p-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="space-y-3 flex flex-col justify-between h-full">
                        <div class="space-y-3 flex-1 flex flex-col">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    1. Deskripsi &amp; Vendor
                                </span>
                            </div>

                            <input type="hidden" name="items[${tempId}][category]" value="${categoryName || ''}">

                            <div>
                                <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Nama Item / Produk <span class="text-rose-500 font-bold">(wajib)</span></label>
                                <input type="text" name="items[${tempId}][product_name]" value="${initName}"
                                       class="w-full text-xs font-semibold text-slate-800 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 shadow-2xs"
                                       placeholder="Nama barang atau jasa..."
                                       oninput="document.getElementById('display-name-${tempId}').innerText = this.value || 'Item Baru'" required>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <div class="flex items-center gap-1.5">
                                        <label class="text-[11px] font-semibold text-slate-600 block">Vendor / Supplier</label>
                                        <span class="text-[10px] text-slate-400 font-normal">(bisa ketik langsung)</span>
                                    </div>
                                </div>
                                <div class="relative">
                                    <input type="text"
                                           name="items[${tempId}][vendor_name]"
                                           id="vendor-input-${tempId}"
                                           list="vendor-datalist"
                                           value="${initVendor}"
                                           class="vendor-input-field w-full text-xs text-slate-800 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 shadow-2xs font-medium placeholder:text-slate-400"
                                           placeholder="Ketik langsung nama vendor / supplier...">
                                </div>
                            </div>


                            <div>
                                <label class="text-[11px] font-semibold text-slate-600 mb-1 flex items-center gap-1">
                                    <svg class="w-3 h-3 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                    Link Pembelian
                                    <span class="text-[10px] text-amber-500 font-normal">(internal)</span>
                                </label>
                                <div class="flex items-center gap-1">
                                    <input type="url"
                                           name="items[${tempId}][link_referensi]"
                                           id="link-ref-${tempId}"
                                           value="${initLinkRef}"
                                           class="w-full text-xs text-slate-800 border-slate-200 rounded-xl focus:border-amber-400 focus:ring-amber-400 shadow-2xs placeholder:text-slate-400"
                                           placeholder="https://www.tokopedia.com/..."
                                           oninput="toggleLinkButton('${tempId}', this.value)">
                                    <a id="btn-open-link-${tempId}"
                                       href="${initLinkRef && (initLinkRef.startsWith('http://') || initLinkRef.startsWith('https://')) ? initLinkRef : (initLinkRef ? 'https://' + initLinkRef : '#')}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       title="Buka link di tab baru"
                                       class="flex-shrink-0 p-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-600 transition-colors"
                                       style="${initLinkRef && (initLinkRef.startsWith('http://') || initLinkRef.startsWith('https://') || initLinkRef.includes('.')) ? '' : 'display:none;'}">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Qty <span class="text-rose-500 font-bold">(wajib)</span></label>
                                    <input type="number" name="items[${tempId}][qty]" id="qty-${tempId}" value="${initQty}"
                                           class="w-full text-xs font-bold text-center border-slate-200 rounded-xl calc-trigger focus:border-blue-500 focus:ring-blue-500 shadow-2xs"
                                           oninput="document.getElementById('badge-qty-${tempId}').innerText = this.value" required min="1">
                                </div>
                                <div>
                                    <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Satuan</label>
                                    <input type="text" name="items[${tempId}][unit]" value="${initUnit}"
                                           class="w-full text-xs text-center border-slate-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 shadow-2xs" placeholder="Unit / Lot / Pcs"
                                           oninput="const bu = document.getElementById('badge-unit-${tempId}'); if(bu) bu.innerText = this.value || 'Unit'">
                                </div>
                            </div>

                            <div class="flex-1 flex flex-col mini-rich-editor-wrapper mini-rich-wrapper" id="rte-desc-${tempId}">
                                <label class="text-[11px] font-semibold text-slate-600 mb-1 flex items-center justify-between">
                                    <span>Spesifikasi / Keterangan Item</span>
                                    <span class="inline-flex items-center gap-0.5 bg-slate-100 rounded-lg p-0.5 border border-slate-200">
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] font-bold text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="bold" title="Bold">B</button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] italic font-serif text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="italic" title="Italic">I</button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] underline text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="underline" title="Underline">U</button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] line-through text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="strikeThrough" title="Strikethrough">S</button>
                                        <div class="relative inline-flex items-center rte-color-wrapper">
                                            <button type="button" onmousedown="event.preventDefault()" class="rte-color-btn px-1.5 py-0.5 text-[11px] font-bold text-slate-700 hover:bg-white rounded transition cursor-pointer flex flex-col items-center justify-center leading-none" title="Warna Teks">
                                                <span class="font-bold">A</span>
                                                <span class="rte-color-bar w-3 h-[2px] bg-red-600 rounded-full mt-0.5"></span>
                                            </button>
                                            <div class="rte-color-palette hidden absolute z-50 top-full right-0 sm:left-0 sm:right-auto mt-1 bg-white border border-slate-200 rounded-xl shadow-lg p-2 flex items-center gap-1.5">
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-slate-900 border border-slate-300 hover:scale-110 transition cursor-pointer" data-color="#0f172a" title="Hitam (Default)"></button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-red-600 border border-red-300 hover:scale-110 transition cursor-pointer" data-color="#dc2626" title="Merah"></button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-blue-600 border border-blue-300 hover:scale-110 transition cursor-pointer" data-color="#2563eb" title="Biru"></button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-emerald-600 border border-emerald-300 hover:scale-110 transition cursor-pointer" data-color="#16a34a" title="Hijau"></button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-amber-500 border border-amber-300 hover:scale-110 transition cursor-pointer" data-color="#d97706" title="Oranye / Amber"></button>
                                                <button type="button" onmousedown="event.preventDefault()" class="rte-color-swatch w-4 h-4 rounded-full bg-purple-600 border border-purple-300 hover:scale-110 transition cursor-pointer" data-color="#9333ea" title="Ungu"></button>
                                                <label class="w-4 h-4 rounded-full border border-slate-300 cursor-pointer overflow-hidden relative flex items-center justify-center bg-gradient-to-tr from-rose-500 via-amber-400 to-blue-500 hover:scale-110 transition" title="Pilih Warna Custom">
                                                    <input type="color" class="rte-custom-color absolute opacity-0 w-0 h-0 pointer-events-none" value="#dc2626">
                                                </label>
                                            </div>
                                        </div>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="insertUnorderedList" title="Bullet List">&bull;</button>
                                        <button type="button" onmousedown="event.preventDefault()" class="rte-btn px-1.5 py-0.5 text-[11px] text-slate-700 hover:bg-white rounded transition cursor-pointer" data-cmd="insertOrderedList" title="Numbered List">1.</button>
                                    </span>
                                </label>
                                <div contenteditable="true"
                                     class="rte-editor mini-rich-editor w-full flex-1 min-h-[130px] text-xs border border-slate-200 rounded-xl p-3 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 shadow-2xs leading-relaxed bg-white overflow-auto"
                                     placeholder="Part number, spesifikasi teknis, atau keterangan barang...">${initDesc ? (initDesc.includes('<') ? initDesc : initDesc.replace(/\n/g, '<br>')) : ''}</div>
                                <textarea name="items[${tempId}][description]" rows="5"
                                          style="display:none;"
                                          class="hidden"
                                          oninput="syncBundleDescription('${tempId}', this.value, 'regular')">${initDesc}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3 bg-slate-50/70 p-4 rounded-xl border border-slate-200/80 flex flex-col justify-between">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between border-b border-slate-200/80 pb-1.5">
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                    2. Biaya Modal Exclude PPN (HPP)
                                </span>
                            </div>

                            <div>
                                <label class="text-[11px] font-bold text-slate-700 mb-1 flex items-center justify-between">
                                    <span>HPP Dasar / Modal Satuan (Exclude PPN) <span class="text-rose-500 font-bold">(wajib)</span></span>
                                    <span class="text-[10px] bg-amber-100 text-amber-800 border border-amber-200/80 px-1.5 py-0.5 rounded font-mono font-bold">Ex PPN</span>
                                </label>
                                <div class="relative rounded-xl shadow-2xs">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-bold text-slate-400">Rp</span>
                                    <input type="text" inputmode="numeric" name="items[${tempId}][hpp]" id="hpp-${tempId}" data-item-id="${tempId}"
                                           value="${formatRupiah(initHpp)}"
                                           class="w-full pl-9 pr-3 text-sm font-bold text-slate-800 border-slate-200 rounded-xl rupiah-input calc-trigger focus:border-indigo-500 focus:ring-indigo-500"
                                           required placeholder="0">
                                </div>
                            </div>

                            <div class="space-y-2.5">
                                <div>
                                    <label class="text-[11px] font-semibold text-slate-600 mb-1 flex items-center justify-between">
                                        <span>Ongkir ke Pedia <span class="text-[10px] text-slate-400 font-normal">(dari Vendor)</span></span>
                                        <span class="text-[10px] bg-slate-200/80 px-1.5 py-0.5 rounded text-slate-600 font-mono">Inbound</span>
                                    </label>
                                    <div class="relative rounded-xl shadow-2xs">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-medium text-slate-400">Rp</span>
                                        <input type="text" inputmode="numeric" name="items[${tempId}][biaya_kirim]" id="biaya-kirim-${tempId}" data-item-id="${tempId}"
                                               value="${formatRupiah(initBiayaKirim)}"
                                               class="w-full pl-9 pr-3 text-xs font-semibold text-slate-800 border-slate-200 rounded-xl rupiah-input calc-trigger focus:border-indigo-500 focus:ring-indigo-500"
                                               placeholder="0">
                                    </div>
                                </div>

                                <div>
                                    <label class="text-[11px] font-semibold text-blue-700 mb-1 flex items-center justify-between">
                                        <span>Ongkir dari Pedia <span class="text-[10px] text-blue-500 font-normal">(ke Customer)</span></span>
                                        <span class="text-[10px] bg-blue-100 px-1.5 py-0.5 rounded text-blue-700 font-mono font-medium">Outbound</span>
                                    </label>
                                    <div class="relative rounded-xl shadow-2xs">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-medium text-blue-400">Rp</span>
                                        <input type="text" inputmode="numeric" name="items[${tempId}][ongkir_pedia]" id="ongkir-pedia-${tempId}" data-item-id="${tempId}"
                                               value="${formatRupiah(initOngkirPedia)}"
                                               class="w-full pl-9 pr-3 text-xs font-semibold text-blue-900 bg-blue-50/50 border-blue-200 rounded-xl rupiah-input calc-trigger focus:border-blue-500 focus:ring-blue-500">
                                    </div>
                                </div>

                                <div>
                                    <label class="text-[11px] font-semibold text-slate-500 mb-1 block flex items-center justify-between">
                                        <span>Fee End-User <span class="text-[10px] text-slate-400 font-normal">(Opsional)</span></span>
                                    </label>
                                    <div class="relative rounded-xl shadow-2xs">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-medium text-slate-400">Rp</span>
                                        <input type="text" inputmode="numeric" name="items[${tempId}][fee_eu]" id="fee-eu-${tempId}" data-item-id="${tempId}"
                                               value="${formatRupiah(initFeeEu)}"
                                               class="w-full pl-9 pr-3 text-xs font-medium text-slate-700 border-slate-200 rounded-xl rupiah-input calc-trigger focus:border-indigo-500 focus:ring-indigo-500"
                                               placeholder="0">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 bg-blue-50/90 rounded-xl border border-blue-200/90 flex items-center justify-between mt-2">
                            <div>
                                <span class="text-[10px] font-bold text-blue-800 uppercase tracking-wider block">Total Modal Satuan</span>
                                <span class="text-[10px] text-slate-500 font-normal">HPP + Ongkir + Fee</span>
                            </div>
                            <div class="text-right">
                                <span class="text-sm font-bold font-mono text-blue-950">Rp <span id="total-modal-${tempId}">0</span></span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3 flex flex-col justify-between">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                    3. Margin, Ceiling &amp; Penawaran
                                </span>
                            </div>

                            <div class="grid grid-cols-12 gap-2">
                                <div class="col-span-6">
                                    <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Tipe &amp; Nilai Margin</label>
                                    <div class="flex rounded-xl shadow-2xs overflow-hidden border border-slate-200 bg-white">
                                        <select name="items[${tempId}][margin_type]" id="margin-type-${tempId}" data-item-id="${tempId}"
                                                class="text-xs font-bold text-slate-700 border-0 bg-slate-50 focus:ring-0 w-16 py-1.5 pl-2 pr-6 calc-trigger">
                                            <option value="percentage" ${initMarginType === 'percentage' ? 'selected' : ''}>%</option>
                                            <option value="nominal" ${initMarginType === 'nominal' ? 'selected' : ''}>Rp</option>
                                        </select>
                                        <input type="text" inputmode="numeric" name="items[${tempId}][margin_value]" id="margin-val-${tempId}" data-item-id="${tempId}"
                                               value="${initMarginType === 'nominal' ? formatRupiah(initMarginValue) : initMarginValue}"
                                               class="w-full text-xs font-bold text-right border-0 border-l border-slate-200 focus:ring-0 py-1.5 pr-2.5 calc-trigger"
                                               required placeholder="12.5">
                                    </div>
                                </div>

                                <div class="col-span-6">
                                    <label class="text-[11px] font-semibold text-slate-600 mb-1 block">Untung / Unit</label>
                                    <div class="p-2 bg-emerald-50/90 border border-emerald-200/90 rounded-xl flex items-center justify-between h-[36px]">
                                        <span class="text-[10px] font-bold text-emerald-700 uppercase">Profit</span>
                                        <span class="text-xs font-bold font-mono text-emerald-800" id="margin-rp-preview-${tempId}">Rp 0</span>
                                    </div>
                                    <input type="hidden" id="margin-rp-raw-${tempId}" value="0">
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="text-[11px] font-semibold text-slate-600">Pembulatan (Ceiling)</label>
                                    <span class="text-[10px] text-slate-400">Bulatkan harga ke atas</span>
                                </div>
                                <div class="grid grid-cols-4 gap-1.5">
                                    <button type="button" onclick="setCeiling('${tempId}', 1)" id="btn-ceil-${tempId}-1"
                                            class="ceil-btn-${tempId} py-1.5 text-xs font-bold rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 transition shadow-2xs text-center">1</button>
                                    <button type="button" onclick="setCeiling('${tempId}', 1000)" id="btn-ceil-${tempId}-1000"
                                            class="ceil-btn-${tempId} py-1.5 text-xs font-bold rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 transition shadow-2xs text-center">1k</button>
                                    <button type="button" onclick="setCeiling('${tempId}', 10000)" id="btn-ceil-${tempId}-10000"
                                            class="ceil-btn-${tempId} py-1.5 text-xs font-bold rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 transition shadow-2xs text-center">10k</button>
                                    <button type="button" onclick="setCeiling('${tempId}', 50000)" id="btn-ceil-${tempId}-50000"
                                            class="ceil-btn-${tempId} py-1.5 text-xs font-bold rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 transition shadow-2xs text-center">50k</button>
                                </div>
                                <div class="relative rounded-xl shadow-2xs mt-1.5">
                                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-xs font-medium text-slate-400">Rp</span>
                                    <input type="text" inputmode="numeric" name="items[${tempId}][custom_ceiling]" id="ceiling-${tempId}" data-item-id="${tempId}"
                                           value="${formatRupiah(initCeiling)}"
                                           class="w-full pl-9 pr-3 py-1.5 text-xs font-semibold text-slate-800 border-slate-200 rounded-xl rupiah-input calc-trigger focus:border-blue-500 focus:ring-blue-500"
                                           placeholder="Custom ceiling">
                                </div>
                            </div>
                        </div>

                        <div class="p-4 rounded-xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 text-white shadow-md border border-slate-700 mt-2">
                            <div class="flex items-center justify-between mb-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-400 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                    Harga Jual Klien
                                </span>
                                <span class="text-[10px] bg-slate-800/90 px-2 py-0.5 rounded border border-slate-700 text-slate-300 font-mono">Per Unit</span>
                            </div>

                            <div class="text-2xl font-extrabold font-mono text-emerald-400 tracking-tight my-1.5 flex items-baseline gap-1">
                                <span class="text-base text-emerald-400/80">Rp</span>
                                <span id="final-price-${tempId}">0</span>
                            </div>

                            <p class="text-[10px] text-slate-400 leading-snug">
                                Setelah margin &amp; pembulatan ceiling.
                            </p>

                            <div class="pt-2.5 border-t border-slate-700/80 mt-2.5 flex items-center justify-between text-xs">
                                <div>
                                    <span class="text-slate-400 block text-[10px]">Subtotal Item:</span>
                                    <span class="font-bold font-mono text-white text-sm">Rp <span id="final-total-${tempId}">0</span></span>
                                </div>
                                <div class="text-right">
                                    <span class="text-slate-400 block text-[10px]">Est. Laba Item:</span>
                                    <span class="font-semibold font-mono text-emerald-300 text-xs" id="final-profit-row-${tempId}">+Rp 0</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                ${renderBundleBodyTemplate(tempId, initName, initQty, initUnit, initDesc, 107100)}
            </div>
            `;

            container.insertAdjacentHTML('beforeend', html);

            const newCard = document.getElementById('card-item-' + tempId);
            attachRupiahListeners(newCard);
            if (newCard) {
                newCard.querySelectorAll('.mini-rich-wrapper, .mini-rich-editor-wrapper').forEach(function(wrap) {
                    if (window.initMiniRichEditor) {
                        window.initMiniRichEditor(wrap);
                    }
                });
            }
            newCard.querySelectorAll('.calc-trigger').forEach(function(el) {
                el.addEventListener('input', function() {
                    calculateRow(tempId);
                });
                el.addEventListener('change', function() {
                    calculateRow(tempId);
                });
            });

            updateBlockCount(blockKey);
            updateAllCardNumbers();
            calculateRow(tempId);
            triggerAutoSave();
            return tempId;
        }

        function addMultiplePriceItems(categoryName, blockKey) {
            const qtyInput = document.getElementById('bulk-qty-' + blockKey);
            let count = parseInt(qtyInput ? qtyInput.value : 1, 10);
            if (isNaN(count) || count < 1) {
                count = 1;
            }
            if (count > 50) {
                count = 50;
            }

            for (let i = 0; i < count; i++) {
                addNewPriceItem(categoryName, blockKey);
            }

            if (qtyInput) {
                qtyInput.value = 1;
            }
        }

        function toggleLinkButton(id, val) {
            const btn = document.getElementById('btn-open-link-' + id);
            if (!btn) return;
            const trimmed = (val || '').trim();
            if (trimmed.startsWith('http://') || trimmed.startsWith('https://')) {
                btn.href = trimmed;
                btn.style.display = '';
            } else if (trimmed !== '' && (trimmed.includes('.') || trimmed.startsWith('www.'))) {
                btn.href = 'https://' + trimmed;
                btn.style.display = '';
            } else {
                btn.style.display = 'none';
            }
        }

        function updateMpCalcSummary() {
            const days = parseInt(document.getElementById('calc-mp-days')?.value) || 1;
            const mpRate = parseRupiah(document.getElementById('calc-mp-rate')?.value) || 0;
            const trRate = parseRupiah(document.getElementById('calc-transport-rate')?.value) || 0;
            const mobRate = parseRupiah(document.getElementById('calc-mobdemob-rate')?.value) || 0;

            const mpEl = document.getElementById('summary-mp-total');
            if (mpEl) mpEl.innerText = 'Rp ' + formatRupiah(days * mpRate);

            const trEl = document.getElementById('summary-transport-total');
            if (trEl) trEl.innerText = 'Rp ' + formatRupiah(days * trRate);

            const mobEl = document.getElementById('summary-mobdemob-total');
            if (mobEl) mobEl.innerText = 'Rp ' + formatRupiah(mobRate);
        }

        function applyMpItemToTable(blockKey) {
            const days = parseInt(document.getElementById('calc-mp-days')?.value) || 1;
            const rate = parseRupiah(document.getElementById('calc-mp-rate')?.value) || mpPediaRate;
            const block = document.getElementById('items-container-' + blockKey);
            if (!block) return;

            let existingItemCard = null;
            block.querySelectorAll('.item-card-row').forEach(card => {
                const nameInput = card.querySelector('input[name$="[product_name]"]');
                if (nameInput && (nameInput.value.toLowerCase().includes('mp team pedia') || nameInput.value.toLowerCase().includes('tarif mp'))) {
                    existingItemCard = card;
                }
            });

            const itemName = `MP Team Pedia @${days}day`;
            if (existingItemCard) {
                const itemId = existingItemCard.id.replace('card-item-', '');
                const nameInput = existingItemCard.querySelector('input[name$="[product_name]"]');
                if (nameInput) {
                    nameInput.value = itemName;
                    const displayName = document.getElementById('display-name-' + itemId);
                    if (displayName) displayName.innerText = itemName;
                }
                const qtyInput = document.getElementById('qty-' + itemId);
                if (qtyInput) {
                    qtyInput.value = days;
                    const badgeQty = document.getElementById('badge-qty-' + itemId);
                    if (badgeQty) badgeQty.innerText = days;
                }
                const unitInput = existingItemCard.querySelector('input[name$="[unit]"]');
                if (unitInput) {
                    unitInput.value = 'Hari';
                    const badgeUnit = document.getElementById('badge-unit-' + itemId);
                    if (badgeUnit) badgeUnit.innerText = 'Hari';
                }
                const hppInput = document.getElementById('hpp-' + itemId);
                if (hppInput) hppInput.value = formatRupiah(rate);
                const marginType = document.getElementById('margin-type-' + itemId);
                if (marginType) marginType.value = 'nominal';
                const marginVal = document.getElementById('margin-val-' + itemId);
                if (marginVal) marginVal.value = '0';
                const ceilingInput = document.getElementById('ceiling-' + itemId);
                if (ceilingInput) ceilingInput.value = '1';
                const vendorInput = document.getElementById('vendor-input-' + itemId);
                if (vendorInput) vendorInput.value = 'Mainpower Pedia';

                calculateRow(itemId);
                alert(`Item "${itemName}" berhasil diperbarui di tabel!`);
            } else {
                addNewPriceItem('Jasa Pemasangan', blockKey, {
                    product_name: itemName,
                    vendor_name: 'Mainpower Pedia',
                    qty: days,
                    unit: 'Hari',
                    description: `Tenaga teknisi internal tim Pedia (${days} hari kerja)`,
                    hpp: rate,
                    biaya_kirim: 0,
                    ongkir_pedia: 0,
                    fee_eu: 0,
                    margin_type: 'nominal',
                    margin_value: 0,
                    custom_ceiling: 1
                });
                alert(`Item "${itemName}" berhasil ditambahkan ke tabel!`);
            }
        }

        function applyTransportItemToTable(blockKey) {
            const days = parseInt(document.getElementById('calc-mp-days')?.value) || 1;
            const rate = parseRupiah(document.getElementById('calc-transport-rate')?.value) || 207900;
            const block = document.getElementById('items-container-' + blockKey);
            if (!block) return;

            let existingItemCard = null;
            block.querySelectorAll('.item-card-row').forEach(card => {
                const nameInput = card.querySelector('input[name$="[product_name]"]');
                if (nameInput && (nameInput.value.toLowerCase().includes('akomodasi') || nameInput.value.toLowerCase().includes('transport'))) {
                    existingItemCard = card;
                }
            });

            const itemName = `Akomodasi & Transport Pedia @${days}day`;
            if (existingItemCard) {
                const itemId = existingItemCard.id.replace('card-item-', '');
                const nameInput = existingItemCard.querySelector('input[name$="[product_name]"]');
                if (nameInput) {
                    nameInput.value = itemName;
                    const displayName = document.getElementById('display-name-' + itemId);
                    if (displayName) displayName.innerText = itemName;
                }
                const qtyInput = document.getElementById('qty-' + itemId);
                if (qtyInput) {
                    qtyInput.value = days;
                    const badgeQty = document.getElementById('badge-qty-' + itemId);
                    if (badgeQty) badgeQty.innerText = days;
                }
                const unitInput = existingItemCard.querySelector('input[name$="[unit]"]');
                if (unitInput) {
                    unitInput.value = 'Hari';
                    const badgeUnit = document.getElementById('badge-unit-' + itemId);
                    if (badgeUnit) badgeUnit.innerText = 'Hari';
                }
                const hppInput = document.getElementById('hpp-' + itemId);
                if (hppInput) hppInput.value = formatRupiah(rate);
                const marginType = document.getElementById('margin-type-' + itemId);
                if (marginType) marginType.value = 'nominal';
                const marginVal = document.getElementById('margin-val-' + itemId);
                if (marginVal) marginVal.value = '0';
                const ceilingInput = document.getElementById('ceiling-' + itemId);
                if (ceilingInput) ceilingInput.value = '1';
                const vendorInput = document.getElementById('vendor-input-' + itemId);
                if (vendorInput) vendorInput.value = 'Operasional Pedia';

                calculateRow(itemId);
                alert(`Item "${itemName}" berhasil diperbarui di tabel!`);
            } else {
                addNewPriceItem('Jasa Pemasangan', blockKey, {
                    product_name: itemName,
                    vendor_name: 'Operasional Pedia',
                    qty: days,
                    unit: 'Hari',
                    description: `Biaya transportasi, bensin, tol, dan konsumsi teknisi (${days} hari kerja)`,
                    hpp: rate,
                    biaya_kirim: 0,
                    ongkir_pedia: 0,
                    fee_eu: 0,
                    margin_type: 'nominal',
                    margin_value: 0,
                    custom_ceiling: 1
                });
                alert(`Item "${itemName}" berhasil ditambahkan ke tabel!`);
            }
        }

        function applyMobdemobItemToTable(blockKey) {
            const rate = parseRupiah(document.getElementById('calc-mobdemob-rate')?.value) || 0;
            const block = document.getElementById('items-container-' + blockKey);
            if (!block) return;

            if (rate <= 0) {
                alert('Silakan isi nominal biaya Mobdemob terlebih dahulu!');
                return;
            }

            let existingItemCard = null;
            block.querySelectorAll('.item-card-row').forEach(card => {
                const nameInput = card.querySelector('input[name$="[product_name]"]');
                if (nameInput && (nameInput.value.toLowerCase().includes('mobdemob') || nameInput.value.toLowerCase().includes('mobilisasi'))) {
                    existingItemCard = card;
                }
            });

            const itemName = 'Mobdemob (Mobilisasi & Demobilisasi)';
            if (existingItemCard) {
                const itemId = existingItemCard.id.replace('card-item-', '');
                const nameInput = existingItemCard.querySelector('input[name$="[product_name]"]');
                if (nameInput) {
                    nameInput.value = itemName;
                    const displayName = document.getElementById('display-name-' + itemId);
                    if (displayName) displayName.innerText = itemName;
                }
                const qtyInput = document.getElementById('qty-' + itemId);
                if (qtyInput) {
                    qtyInput.value = 1;
                    const badgeQty = document.getElementById('badge-qty-' + itemId);
                    if (badgeQty) badgeQty.innerText = 1;
                }
                const unitInput = existingItemCard.querySelector('input[name$="[unit]"]');
                if (unitInput) {
                    unitInput.value = 'Lot';
                    const badgeUnit = document.getElementById('badge-unit-' + itemId);
                    if (badgeUnit) badgeUnit.innerText = 'Lot';
                }
                const hppInput = document.getElementById('hpp-' + itemId);
                if (hppInput) hppInput.value = formatRupiah(rate);
                const marginType = document.getElementById('margin-type-' + itemId);
                if (marginType) marginType.value = 'nominal';
                const marginVal = document.getElementById('margin-val-' + itemId);
                if (marginVal) marginVal.value = '0';
                const ceilingInput = document.getElementById('ceiling-' + itemId);
                if (ceilingInput) ceilingInput.value = '1';
                const vendorInput = document.getElementById('vendor-input-' + itemId);
                if (vendorInput) vendorInput.value = 'Operasional Pedia';

                calculateRow(itemId);
                alert(`Item "${itemName}" berhasil diperbarui di tabel!`);
            } else {
                addNewPriceItem('Jasa Pemasangan', blockKey, {
                    product_name: itemName,
                    vendor_name: 'Operasional Pedia',
                    qty: 1,
                    unit: 'Lot',
                    description: 'Biaya logistik, peralatan kerja, mobilisasi teknisi ke lokasi dan pemulangan kembali (demobilisasi)',
                    hpp: rate,
                    biaya_kirim: 0,
                    ongkir_pedia: 0,
                    fee_eu: 0,
                    margin_type: 'nominal',
                    margin_value: 0,
                    custom_ceiling: 1
                });
                alert(`Item "${itemName}" berhasil ditambahkan ke tabel!`);
            }
        }

        function applyBothMpAndTransport(blockKey) {
            applyMpItemToTable(blockKey);
            applyTransportItemToTable(blockKey);
        }

        function applyAllLaborAndMobdemob(blockKey) {
            applyMpItemToTable(blockKey);
            applyTransportItemToTable(blockKey);
            const mobRate = parseRupiah(document.getElementById('calc-mobdemob-rate')?.value) || 0;
            if (mobRate > 0) {
                applyMobdemobItemToTable(blockKey);
            }
        }

        function calculateAndApplyMiscellaneousMaterial(blockKey) {
            const container = document.getElementById('items-container-' + blockKey);
            if (!container) return;

            const cards = container.querySelectorAll('.item-card-row');
            let totalMaterialSales = 0;
            let materialItemCount = 0;
            let existingMiscCard = null;

            cards.forEach(card => {
                const nameInput = card.querySelector('input[name$="[product_name]"]');
                const name = nameInput ? nameInput.value.trim().toLowerCase() : '';
                const itemId = card.id.replace('card-item-', '');

                if (name.includes('miscelanious') || name.includes('miscellaneous')) {
                    existingMiscCard = card;
                } else {
                    const finalTotalText = document.getElementById('final-total-' + itemId)?.innerText || '0';
                    const rowTotal = parseRupiah(finalTotalText);
                    totalMaterialSales += rowTotal;
                    materialItemCount++;
                }
            });

            if (materialItemCount === 0) {
                alert('Belum ada item barang material support. Tambahkan item material terlebih dahulu sebelum menghitung Miscellaneous.');
                return;
            }

            const miscAmount = Math.round(totalMaterialSales * 0.15);
            const itemName = 'Miscelanious Material';

            if (existingMiscCard) {
                const itemId = existingMiscCard.id.replace('card-item-', '');
                const nameInput = existingMiscCard.querySelector('input[name$="[product_name]"]');
                if (nameInput) {
                    nameInput.value = itemName;
                    const displayName = document.getElementById('display-name-' + itemId);
                    if (displayName) displayName.innerText = itemName;
                }
                const qtyInput = document.getElementById('qty-' + itemId);
                if (qtyInput) {
                    qtyInput.value = 1;
                    const badgeQty = document.getElementById('badge-qty-' + itemId);
                    if (badgeQty) badgeQty.innerText = 1;
                }
                const unitInput = existingMiscCard.querySelector('input[name$="[unit]"]');
                if (unitInput) {
                    unitInput.value = 'Lot';
                    const badgeUnit = document.getElementById('badge-unit-' + itemId);
                    if (badgeUnit) badgeUnit.innerText = 'Lot';
                }
                const hppInput = document.getElementById('hpp-' + itemId);
                if (hppInput) hppInput.value = formatRupiah(miscAmount);
                const marginType = document.getElementById('margin-type-' + itemId);
                if (marginType) marginType.value = 'nominal';
                const marginVal = document.getElementById('margin-val-' + itemId);
                if (marginVal) marginVal.value = '0';
                const ceilingInput = document.getElementById('ceiling-' + itemId);
                if (ceilingInput) ceilingInput.value = '1';
                const vendorInput = document.getElementById('vendor-input-' + itemId);
                if (vendorInput) vendorInput.value = 'Toko Material / Operasional';

                calculateRow(itemId);
                alert(`Miscelanious Material berhasil diupdate: Rp ${formatRupiah(miscAmount)} (15% dari total Rp ${formatRupiah(totalMaterialSales)})`);
            } else {
                addNewPriceItem('Material Support', blockKey, {
                    product_name: itemName,
                    vendor_name: 'Toko Material / Operasional',
                    qty: 1,
                    unit: 'Lot',
                    description: 'Material pendukung & habis pakai (sekrup, fischer, klem, isolasi, seal, dll)',
                    hpp: miscAmount,
                    biaya_kirim: 0,
                    ongkir_pedia: 0,
                    fee_eu: 0,
                    margin_type: 'nominal',
                    margin_value: 0,
                    custom_ceiling: 1
                });
                alert(`Miscelanious Material berhasil ditambahkan: Rp ${formatRupiah(miscAmount)} (15% dari total Rp ${formatRupiah(totalMaterialSales)})`);
            }
        }
        
        function useMpPedia(itemId) {
            const hppInput = document.getElementById('hpp-' + itemId);
            if (hppInput) {
                hppInput.value = formatRupiah(mpPediaRate);
            }
            const vInput = document.getElementById('vendor-input-' + itemId);
            if (vInput && !vInput.value) {
                vInput.value = 'Mainpower Pedia';
            }
            calculateRow(itemId);
        }

        function setCeiling(itemId, val) {
            const input = document.getElementById('ceiling-' + itemId);
            if (input) {
                input.value = formatRupiah(val);
                calculateRow(itemId);
            }
        }

        function formatRupiah(number) {
            if (isNaN(number) || number === null || number === undefined) return '0';
            return new Intl.NumberFormat('id-ID').format(Math.round(number));
        }

        function parseRupiah(val) {
            if (val === null || val === undefined || val === '') return 0;
            if (typeof val === 'number') return isNaN(val) ? 0 : val;
            const clean = String(val).replace(/[^\d]/g, '');
            const num = parseFloat(clean);
            return isNaN(num) ? 0 : num;
        }

        function parseMarginVal(val, type) {
            if (val === null || val === undefined || val === '') return 0;
            if (type === 'percentage') {
                const clean = String(val).replace(/,/g, '.').replace(/[^\d.-]/g, '');
                const num = parseFloat(clean);
                return isNaN(num) ? 0 : num;
            }
            return parseRupiah(val);
        }

        function formatRupiahInput(input) {
            if (!input) return;
            const cursor = input.selectionStart;
            const oldLength = input.value.length;
            const digits = input.value.replace(/\D/g, '');

            if (!digits) {
                input.value = '';
                return;
            }

            const formatted = new Intl.NumberFormat('id-ID').format(digits);
            input.value = formatted;

            const diff = formatted.length - oldLength;
            const newPos = Math.max(0, cursor + diff);
            try {
                input.setSelectionRange(newPos, newPos);
            } catch (e) {}
        }

        function attachRupiahListeners(container) {
            const root = container || document;

            root.querySelectorAll('.rupiah-input').forEach(function(input) {
                input.addEventListener('input', function() {
                    formatRupiahInput(this);
                });
                if (input.value && !input.value.includes('.')) {
                    formatRupiahInput(input);
                }
            });

            root.querySelectorAll('[id^="margin-val-"]').forEach(function(input) {
                const itemId = input.dataset.itemId || input.id.replace('margin-val-', '');
                const typeSelect = document.getElementById('margin-type-' + itemId);

                input.addEventListener('input', function() {
                    if (typeSelect && typeSelect.value === 'nominal') {
                        formatRupiahInput(this);
                    }
                });

                if (typeSelect) {
                    typeSelect.addEventListener('change', function() {
                        if (this.value === 'nominal') {
                            formatRupiahInput(input);
                        } else {
                            input.value = input.value.replace(/\./g, '');
                        }
                    });
                }
            });
        }

        // ─── PC Rakitan & Item Bundling Engine (Identik Excel Lembar2 & Q1) ───
        const PC_TEMPLATES = {
            bisnis_i5: {
                name: 'PC RAKITAN i5-12400 | 16GB | 1TB SSD | NO VGA | NO OS',
                delivery_cost: 107100,
                components: [
                    { category: 'Processor', name: 'Intel Core i5-12400 2.5GHz Up To 4.4GHz - Cache 18MB Socket LGA1700', hpp: 3179279, ongkir: 150000, margin: 15, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Motherboard', name: 'MSI PRO B760M-A WIFI DDR4 (LGA1700, B760, DDR4, USB3.2 Type-C, SATA3)', hpp: 2243243, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'RAM', name: 'Team Elite Plus Black DDR4 PC25600 3200MHz 16GB (2x8GB)', hpp: 1990090, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Storage', name: 'Samsung SSD 990 EVO PLUS M.2 PCIe Gen 5.0 1TB', hpp: 3945045, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Casing', name: 'Deepcool XFAN 12CM Black (Hydro Bearing)', hpp: 44144, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Cooler', name: 'Deepcool AK400 - Fan 12CM - LGA1700 Support', hpp: 355856, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Power Supply', name: 'Antec ATOM B750 - 750W 80+ Bronze', hpp: 765766, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Casing', name: 'GameMax Spark Air Black Tempered Glass M-ATX', hpp: 554054, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Monitor', name: 'MSI Pro MP2412 23.8" FHD 100Hz Monitor', hpp: 1076577, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Hardware', name: 'Vention USB Wired Full-Sized Keyboard and Mouse Combo', hpp: 134063, ongkir: 10000, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Stekno' }
                ]
            },
            mini_pc: {
                name: 'MINI PC ASUS INTEL NUC13ANH',
                delivery_cost: 107100,
                components: [
                    { category: 'Processor', name: 'MINI PC ASUS INTEL NUC13ANHH5 INTEL i5-13420H', hpp: 5990991, ongkir: 100000, margin: 15, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'ISB' },
                    { category: 'RAM', name: 'V-GeN Platinum DDR4 16GB 3200Mhz', hpp: 2241441, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'ISB' },
                    { category: 'Storage', name: 'V-GeN SSD NVMe 1TB', hpp: 2962162, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'ISB' },
                    { category: 'Software', name: 'Windows 11 Pro - OEM', hpp: 2445946, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'ISB' },
                    { category: 'Hardware', name: 'Logitech MK120 Corded Keyboard and Mouse Combo', hpp: 145946, ongkir: 10000, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'CAL' }
                ]
            },
            office_i3: {
                name: 'PC RAKITAN INTEL CORE i3-12100 | 8GB | 512GB SSD | MONITOR 22"',
                delivery_cost: 100000,
                components: [
                    { category: 'Processor', name: 'Intel Core i3-12100 Box Socket LGA1700', hpp: 1576577, ongkir: 0, margin: 15, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Tokopedia' },
                    { category: 'Motherboard', name: 'Asrock H610M-HDV/M.2 DDR4', hpp: 1036036, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Tokopedia' },
                    { category: 'RAM', name: 'Team Elite Plus 8GB DDR4 3200MHz', hpp: 288288, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Tokopedia' },
                    { category: 'Storage', name: 'Kingston NV2 500GB M.2 PCIe NVMe', hpp: 585586, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Tokopedia' },
                    { category: 'Casing', name: 'VenomRX mATX Case + PSU 450W', hpp: 405405, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Tokopedia' },
                    { category: 'Monitor', name: 'Philips 221V8L 21.5" FHD 75Hz', hpp: 945946, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Tokopedia' },
                    { category: 'Hardware', name: 'Logitech MK120 Combo Keyboard Mouse', hpp: 211712, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Tokopedia' },
                    { category: 'Jasa', name: 'Rakit + Cable Management + Testing', hpp: 150000, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Internal Pedia' }
                ]
            },
            workstation_i7: {
                name: 'PC WORKSTATION INTEL CORE i7-13700 | RTX 4060 | 32GB DDR5 | 1TB NVMe',
                delivery_cost: 150000,
                components: [
                    { category: 'Processor', name: 'Intel Core i7-13700 Box Socket LGA1700', hpp: 5225225, ongkir: 0, margin: 15, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Motherboard', name: 'MSI MAG B760 TOMAHAWK WIFI DDR5', hpp: 3243243, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'RAM', name: 'Corsair Vengeance 32GB (2x16GB) DDR5 5600MHz', hpp: 1756757, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Storage', name: 'Samsung 980 Pro 1TB M.2 PCIe Gen 4', hpp: 1666667, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'VGA / GPU', name: 'GeForce RTX 4060 8GB GDDR6', hpp: 4729730, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Power Supply', name: 'Corsair RM650e 650W 80+ Gold Modular', hpp: 1486486, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Casing', name: 'Cooler Master MasterBox TD500 Mesh V2', hpp: 1216216, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Cooler', name: 'Deepcool AK620 High Performance Air Cooler', hpp: 855856, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Monitor', name: 'Dell UltraSharp / LG 27" 2K QHD IPS', hpp: 3783784, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Enterkomputer' },
                    { category: 'Jasa', name: 'Rakit Profesional + Stress Test 24 Jam', hpp: 250000, ongkir: 0, margin: 13, ceiling: 50000, qty: 1, unit: 'Unit', vendor: 'Internal Pedia' }
                ]
            }
        };

        function resetOuterLayoutScroll() {
            const lr = document.querySelector('.layout-root');
            if (lr && (lr.scrollTop !== 0 || lr.scrollLeft !== 0)) {
                lr.scrollTop = 0;
                lr.scrollLeft = 0;
            }
            const mc = document.getElementById('mainContent');
            if (mc && (mc.scrollTop !== 0 || mc.scrollLeft !== 0)) {
                mc.scrollTop = 0;
                mc.scrollLeft = 0;
            }
            if (window.scrollY !== 0 || window.scrollX !== 0) {
                window.scrollTo(0, 0);
            }
        }

        function toggleBundleMode(itemId) {
            try {
                resetOuterLayoutScroll();
                const toggle = document.getElementById('toggle-bundle-' + itemId);
                const isChecked = toggle ? toggle.checked : false;
                const regularBody = document.getElementById('regular-body-' + itemId);
                const bundleBody = document.getElementById('bundle-body-' + itemId);

                if (isChecked) {
                    if (regularBody) regularBody.style.display = 'none';
                    if (bundleBody) bundleBody.style.display = 'block';

                    // Sync current values from regular inputs to bundle header inputs
                    const regName = document.querySelector('input[name="items[' + itemId + '][product_name]"]')?.value;
                    const regQty = document.getElementById('qty-' + itemId)?.value;
                    const regUnit = document.querySelector('input[name="items[' + itemId + '][unit]"]')?.value;
                    const regDesc = document.querySelector('textarea[name="items[' + itemId + '][description]"]')?.value;

                    const bundleNameInput = document.getElementById('bundle-product-name-' + itemId);
                    if (bundleNameInput && regName) bundleNameInput.value = regName;
                    const bundleQtyInput = document.getElementById('bundle-qty-' + itemId);
                    if (bundleQtyInput && regQty) bundleQtyInput.value = regQty;
                    const bundleUnitInput = document.getElementById('bundle-unit-' + itemId);
                    if (bundleUnitInput && regUnit) bundleUnitInput.value = regUnit;
                    const bundleDescInput = document.getElementById('bundle-description-' + itemId);
                    const bundleWrap = document.getElementById('bundle-wrapper-' + itemId);
                    if (bundleWrap && window.initMiniRichEditor) {
                        window.initMiniRichEditor(bundleWrap);
                    }
                    if (bundleDescInput && regDesc) {
                        bundleDescInput.value = regDesc;
                        if (window.updateMiniRichEditor) {
                            window.updateMiniRichEditor(bundleDescInput, regDesc, true);
                        }
                    }

                    // Cek apakah tabel sudah berisi komponen valid dengan nama produk
                    const tbody = document.getElementById('bundle-components-tbody-' + itemId);
                    const hasValidRows = tbody && Array.from(tbody.querySelectorAll('.comp-name-input')).some(el => el.value && el.value.trim().length > 0);
                    if (!hasValidRows) {
                        applyPcTemplate(itemId, 'bisnis_i5');
                    } else {
                        calculateBundle(itemId);
                    }
                } else {
                    if (confirm('Nonaktifkan Mode PC Rakitan? Komponen rincian akan diabaikan dan kembali ke perhitungan item biasa.')) {
                        if (regularBody) regularBody.style.display = 'grid';
                        if (bundleBody) bundleBody.style.display = 'none';
                        calculateRow(itemId);
                    } else {
                        if (toggle) toggle.checked = true;
                    }
                }
                resetOuterLayoutScroll();
                requestAnimationFrame(resetOuterLayoutScroll);
            } catch (err) {
                console.error('Error saat toggleBundleMode untuk item ' + itemId + ':', err);
            }
        }

        function applyPcTemplate(itemId, templateKey) {
            try {
                const template = PC_TEMPLATES[templateKey];
                if (!template) return;

                const tbody = document.getElementById('bundle-components-tbody-' + itemId);
                if (!tbody) return;

                tbody.innerHTML = '';

                // Set delivery cost
                const deliveryCostInput = document.getElementById('bundle-delivery-cost-' + itemId);
                if (deliveryCostInput) {
                    deliveryCostInput.value = formatRupiah(template.delivery_cost);
                }

                // Set package title
                const nameInput = document.getElementById('bundle-product-name-' + itemId);
                if (nameInput) {
                    nameInput.value = template.name;
                    syncBundleItemName(itemId, template.name);
                }

                template.components.forEach((comp, idx) => {
                    const delivery = (idx === 0) ? template.delivery_cost : 0;
                    addPcComponentRow(itemId, {
                        category: comp.category,
                        name: comp.name,
                        hpp: comp.hpp || 0,
                        ongkir: comp.ongkir,
                        biaya_kirim: delivery,
                        margin: comp.margin,
                        ceiling: comp.ceiling,
                        qty: comp.qty || 1,
                        unit: comp.unit || 'Unit',
                        vendor: comp.vendor || ''
                    });
                });

                calculateBundle(itemId);
                syncPcSpecsToDescription(itemId);
            } catch (err) {
                console.error('Error saat applyPcTemplate untuk item ' + itemId + ':', err);
            }
        }

        function addPcComponentRow(itemId, data = {}) {
            const tbody = document.getElementById('bundle-components-tbody-' + itemId);
            if (!tbody) return;

            const rowIdx = tbody.children.length;
            const num = rowIdx + 1;

            const cat = data.category || 'Processor';
            const name = data.name || '';
            const qty = data.qty !== undefined ? data.qty : 1;
            const unit = data.unit || 'Unit';
            const vendor = data.vendor || '';
            const hppVal = data.hpp !== undefined ? data.hpp : (data.inc_ppn !== undefined ? data.inc_ppn : 0);
            const ongkir = data.ongkir !== undefined ? data.ongkir : 0;
            const biayaKirim = data.biaya_kirim !== undefined ? data.biaya_kirim : (rowIdx === 0 ? (parseRupiah(document.getElementById('bundle-delivery-cost-' + itemId)?.value || '107100')) : 0);
            const margin = data.margin !== undefined ? data.margin : (rowIdx === 0 ? 15 : 13);
            const ceiling = data.ceiling !== undefined ? data.ceiling : 50000;
            const showInQuo = data.show_in_quotation !== undefined ? Boolean(data.show_in_quotation) : true;

            const tr = document.createElement('tr');
            tr.className = 'comp-row-' + itemId + ' hover:bg-slate-50/80 transition';
            tr.dataset.compIndex = rowIdx;

            const catOptions = ['Processor', 'Motherboard', 'RAM', 'Storage', 'Casing', 'Power Supply', 'Cooler', 'VGA / GPU', 'Monitor', 'Hardware', 'Software', 'Jasa', 'Lainnya'];
            const selectOptions = catOptions.map(c => `<option value="${c}" ${(c.toLowerCase() === cat.toLowerCase() || (c === 'Hardware' && cat.toLowerCase() === 'aksesoris')) ? 'selected' : ''}>${c}</option>`).join('');

            const compIdInput = data.id ? `<input type="hidden" name="items[${itemId}][components][${rowIdx}][id]" value="${String(data.id).replace(/"/g, '&quot;')}">` : '';

            tr.innerHTML = `
                <td class="py-2.5 px-2 text-center whitespace-nowrap">
                    <div class="flex items-center justify-center gap-1.5">
                        <span class="text-slate-400 font-mono text-[11px] comp-idx">${num}</span>
                        <input type="checkbox" name="items[${itemId}][components][${rowIdx}][show_in_quotation]" value="1"
                               ${showInQuo ? 'checked' : ''}
                               class="rounded border-slate-300 text-indigo-600 focus:ring-0 w-3.5 h-3.5 comp-show-quo-toggle cursor-pointer"
                               title="Centang untuk menampilkan part ini di Quotation klien"
                               onchange="syncPcSpecsToDescription('${itemId}')">
                    </div>
                </td>
                <td class="py-2.5 px-2.5">
                    ${compIdInput}
                    <select name="items[${itemId}][components][${rowIdx}][description]" class="w-full text-xs font-semibold text-slate-700 border-slate-200 rounded-lg py-1.5 px-2 focus:ring-1 focus:ring-indigo-500 bg-white">
                        ${selectOptions}
                    </select>
                </td>
                <td class="py-2.5 px-3">
                    <input type="text" name="items[${itemId}][components][${rowIdx}][product_name]"
                           value="${name.replace(/"/g, '&quot;')}"
                           class="w-full text-xs font-semibold text-slate-800 border-slate-200 rounded-lg py-1.5 px-2.5 focus:ring-1 focus:ring-indigo-500 comp-name-input"
                           placeholder="Nama / spesifikasi part..." required oninput="calculateBundle('${itemId}')">
                </td>
                <td class="py-2.5 px-2 text-center">
                    <input type="number" name="items[${itemId}][components][${rowIdx}][qty]" min="0.1" step="any"
                           value="${qty}"
                           class="w-full text-xs font-bold text-center border-slate-200 rounded-lg py-1.5 px-1 comp-qty-input"
                           oninput="calculateBundle('${itemId}')">
                    <input type="hidden" name="items[${itemId}][components][${rowIdx}][unit]" value="${unit}">
                    <div class="comp-procurement-badge mt-1 text-[10px] font-bold text-indigo-700 bg-indigo-50 border border-indigo-200/90 rounded px-1.5 py-0.5 whitespace-nowrap shadow-2xs" style="display: none;"></div>
                </td>
                <td class="py-2.5 px-2.5">
                    <input type="text" name="items[${itemId}][components][${rowIdx}][vendor_name]"
                           value="${vendor.replace(/"/g, '&quot;')}"
                           class="w-full text-xs text-slate-700 border-slate-200 rounded-lg py-1.5 px-2 focus:ring-1 focus:ring-indigo-500"
                           placeholder="Nama Vendor / Toko">
                </td>
                <td class="py-2.5 px-2.5">
                    <div class="relative">
                        <input type="text" inputmode="numeric" name="items[${itemId}][components][${rowIdx}][hpp]"
                               value="${formatRupiah(hppVal)}"
                               class="w-full text-xs font-bold text-right border-slate-200 rounded-lg py-1.5 px-2 rupiah-input comp-hpp-raw focus:ring-1 focus:ring-indigo-500"
                               placeholder="0" required oninput="calculateBundle('${itemId}')">
                    </div>
                    <span class="comp-hpp-subdisplay block text-[10px] text-slate-400 font-normal text-right mt-0.5" style="${qty > 1 ? '' : 'display:none;'}">
                        ${qty > 1 ? `@ Rp ${formatRupiah(hppVal)} &times; ${qty} = Rp ${formatRupiah(hppVal * qty)}` : ''}
                    </span>
                </td>
                <td class="py-2.5 px-2.5">
                    <input type="text" inputmode="numeric" name="items[${itemId}][components][${rowIdx}][ongkir_pedia]"
                           value="${formatRupiah(ongkir)}"
                           class="w-full text-xs text-right border-slate-200 rounded-lg py-1.5 px-2 rupiah-input comp-ongkir-input"
                           placeholder="0" oninput="calculateBundle('${itemId}')">
                </td>
                <td class="py-2.5 px-2.5">
                    <input type="text" inputmode="numeric" name="items[${itemId}][components][${rowIdx}][biaya_kirim]"
                           value="${formatRupiah(biayaKirim)}"
                           class="w-full text-xs text-right border-slate-200 rounded-lg py-1.5 px-2 rupiah-input comp-biaya-kirim-input"
                           placeholder="0" oninput="calculateBundle('${itemId}')">
                </td>
                <td class="py-2.5 px-1.5 text-center">
                    <input type="hidden" name="items[${itemId}][components][${rowIdx}][margin_type]" value="percentage">
                    <input type="number" step="0.1" name="items[${itemId}][components][${rowIdx}][margin_value]"
                           value="${margin}"
                           class="w-full text-xs font-bold text-center border-slate-200 rounded-lg py-1.5 px-1 comp-margin-input"
                           oninput="calculateBundle('${itemId}')">
                </td>
                <td class="py-2.5 px-2 text-center">
                    <input type="text" inputmode="numeric" name="items[${itemId}][components][${rowIdx}][custom_ceiling]"
                           value="${formatRupiah(ceiling)}"
                           class="w-full text-xs text-center border-slate-200 rounded-lg py-1.5 px-1 rupiah-input comp-ceiling-input"
                           oninput="calculateBundle('${itemId}')">
                </td>
                <td class="py-2.5 px-3 text-right bg-indigo-50/60 font-mono font-bold text-indigo-900 text-xs whitespace-nowrap">
                    <span class="comp-selling-display">Rp 0</span>
                </td>
                <td class="py-2.5 px-1.5 text-center">
                    <button type="button" onclick="removePcComponentRow(this, '${itemId}')" class="p-1 text-slate-400 hover:text-rose-600 rounded transition" title="Hapus Part">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </button>
                </td>
            `;

            tbody.appendChild(tr);
            attachRupiahListeners(tr);
            calculateBundle(itemId);
        }

        function removePcComponentRow(btn, itemId) {
            const tr = btn.closest('tr');
            if (tr) {
                tr.remove();
                const tbody = document.getElementById('bundle-components-tbody-' + itemId);
                if (tbody) {
                    tbody.querySelectorAll('tr').forEach((row, i) => {
                        const idxCell = row.querySelector('.comp-idx');
                        if (idxCell) idxCell.innerText = i + 1;
                    });
                }
                calculateBundle(itemId);
            }
        }

        function clearPcComponents(itemId) {
            if (confirm('Yakin ingin mengosongkan seluruh komponen PC?')) {
                const tbody = document.getElementById('bundle-components-tbody-' + itemId);
                if (tbody) tbody.innerHTML = '';
                calculateBundle(itemId);
            }
        }


        function updateBundleDeliveryCost(itemId) {
            const deliveryVal = parseRupiah(document.getElementById('bundle-delivery-cost-' + itemId)?.value || '0');
            const tbody = document.getElementById('bundle-components-tbody-' + itemId);
            if (tbody && tbody.children.length > 0) {
                const firstRow = tbody.children[0];
                const biayaInput = firstRow.querySelector('.comp-biaya-kirim-input');
                if (biayaInput) {
                    biayaInput.value = formatRupiah(deliveryVal);
                }
            }
            calculateBundle(itemId);
        }

        function calculateBundle(itemId) {
            try {
                const tbody = document.getElementById('bundle-components-tbody-' + itemId);
                if (!tbody) return;

                const parentQty = parseFloat(document.getElementById('bundle-qty-' + itemId)?.value || document.getElementById('qty-' + itemId)?.value || '1') || 1;

                let totalCost = 0;
                let totalSelling = 0;

                const rows = tbody.querySelectorAll('tr');
                rows.forEach((row, idx) => {
                    const hppRaw = parseRupiah(row.querySelector('.comp-hpp-raw')?.value || '0');
                    const ongkir = parseRupiah(row.querySelector('.comp-ongkir-input')?.value || '0');
                    const biayaKirim = parseRupiah(row.querySelector('.comp-biaya-kirim-input')?.value || '0');
                    const baseCost = hppRaw + ongkir + biayaKirim;

                    const marginPct = parseFloat(row.querySelector('.comp-margin-input')?.value || '0') || 0;
                    const ceiling = parseRupiah(row.querySelector('.comp-ceiling-input')?.value || '50000') || 1;
                    const qty = parseFloat(row.querySelector('.comp-qty-input')?.value || '1') || 1;

                    // Formula identik Excel: CEILING((BaseCost) * (1 + Margin/100), Ceiling)
                    const priceBeforeCeil = baseCost * (1 + marginPct / 100);
                    const sellingUnit = Math.ceil(priceBeforeCeil / ceiling) * ceiling;
                    const partSellingTotal = sellingUnit * qty;
                    const partModalTotal = baseCost * qty;

                    // Visual Helper: Kebutuhan Belanja Pengadaan Riil jika Qty PC > 1

                    const procureBadge = row.querySelector('.comp-procurement-badge');

                    if (procureBadge) {

                        if (parentQty > 1) {

                            const totalProcure = qty * parentQty;

                            procureBadge.innerHTML = `<span class="text-indigo-900 font-extrabold">📦 ${totalProcure} Pcs</span><span class="block text-[9px] text-indigo-600 font-normal">(${qty} &times; ${parentQty} PC)</span>`;

                            procureBadge.style.display = 'block';

                        } else {

                            procureBadge.style.display = 'none';

                            procureBadge.innerHTML = '';

                        }

                    }



                    // Transparansi Lapisan 1: Update display baris komponen jika Qty > 1
                    const compSellingDisp = row.querySelector('.comp-selling-display');
                    if (compSellingDisp) {
                        if (qty > 1) {
                            compSellingDisp.innerHTML = `<span>Rp ${formatRupiah(partSellingTotal)}</span><span class="block text-[10px] text-indigo-600 font-normal">@ Rp ${formatRupiah(sellingUnit)} &times; ${qty}</span>`;
                        } else {
                            compSellingDisp.innerText = 'Rp ' + formatRupiah(sellingUnit);
                        }
                    }

                    const compHppSubDisp = row.querySelector('.comp-hpp-subdisplay');
                    if (compHppSubDisp) {
                        if (qty > 1) {
                            const pureHppTotal = hppRaw * qty;
                            compHppSubDisp.style.display = 'block';
                            compHppSubDisp.innerHTML = `@ Rp ${formatRupiah(hppRaw)} &times; ${qty} = Rp ${formatRupiah(pureHppTotal)}`;
                        } else {
                            compHppSubDisp.style.display = 'none';
                            compHppSubDisp.innerHTML = '';
                        }
                    }

                    totalCost += baseCost * qty;
                    totalSelling += sellingUnit * qty;
                });

                const totalProfit = totalSelling - totalCost;

                // Transparansi Lapisan 2: Rollup Footer (Per 1 Unit PC)
                const modalEl = document.getElementById('bundle-rollup-modal-' + itemId);
                if (modalEl) modalEl.innerText = 'Rp ' + formatRupiah(totalCost);

                const sellEl = document.getElementById('bundle-rollup-selling-' + itemId);
                if (sellEl) sellEl.innerText = 'Rp ' + formatRupiah(totalSelling);

                const profitEl = document.getElementById('bundle-rollup-profit-' + itemId);
                if (profitEl) profitEl.innerText = 'Rp ' + formatRupiah(totalProfit);



                // Transparansi Lapisan 2 (Subtotal Pesanan Paket PC x Qty Unit PC)
                const grandBundleModal = totalCost * parentQty;
                const grandBundleSelling = totalSelling * parentQty;
                const grandBundleProfit = totalProfit * parentQty;

                const qtyLabelEl = document.getElementById('bundle-qty-label-' + itemId);
                if (qtyLabelEl) qtyLabelEl.innerText = parentQty;

                const grandModalEl = document.getElementById('bundle-rollup-grand-modal-' + itemId);
                if (grandModalEl) grandModalEl.innerText = 'Rp ' + formatRupiah(grandBundleModal);

                const grandSellEl = document.getElementById('bundle-rollup-grand-selling-' + itemId);
                if (grandSellEl) grandSellEl.innerText = 'Rp ' + formatRupiah(grandBundleSelling);

                const grandProfitEl = document.getElementById('bundle-rollup-grand-profit-' + itemId);
                if (grandProfitEl) grandProfitEl.innerText = '+Rp ' + formatRupiah(grandBundleProfit);



                // Transparansi Lapisan 3: Header Card Badge Total
                const badgeTotalEl = document.getElementById('badge-total-' + itemId);
                if (badgeTotalEl) badgeTotalEl.innerText = 'Rp ' + formatRupiah(grandBundleSelling);

                const badgeQtyEl = document.getElementById('badge-qty-' + itemId);
                if (badgeQtyEl) badgeQtyEl.innerText = parentQty;

                // Sync with parent regular fields for form submit & grand totals
                const parentHppInput = document.getElementById('hpp-' + itemId);
                if (parentHppInput) parentHppInput.value = formatRupiah(totalCost);

                const parentPriceEl = document.getElementById('final-price-' + itemId);
                if (parentPriceEl) parentPriceEl.innerText = formatRupiah(totalSelling);

                const finalTotalEl = document.getElementById('final-total-' + itemId);
                if (finalTotalEl) finalTotalEl.innerText = formatRupiah(grandBundleSelling);

                const finalProfitEl = document.getElementById('final-profit-row-' + itemId);
                if (finalProfitEl) finalProfitEl.innerText = '+Rp ' + formatRupiah(grandBundleProfit);

                const cardEl = document.getElementById('card-item-' + itemId);
                const parentBlock = cardEl?.closest('#items-container-material_support, #items-container-jasa_pemasangan');
                if (parentBlock) {
                    const blkKey = parentBlock.id === 'items-container-material_support' ? 'material_support' : 'jasa_pemasangan';
                    const cInput = document.getElementById('custom-total-' + blkKey);
                    if (cInput && cInput.dataset.userTyped !== '1') {
                        cInput.dataset.isManual = '0';
                        const isManInput = document.getElementById('is-manual-' + blkKey);
                        if (isManInput) isManInput.value = '0';
                        const manBadge = document.getElementById('manual-indicator-' + blkKey);
                        if (manBadge) manBadge.style.display = 'none';
                        const rstBtn = document.getElementById('btn-reset-auto-' + blkKey);
                        if (rstBtn) rstBtn.style.display = 'none';
                    }
                }

                updateGrandTotals();
            } catch (err) {
                console.error('Error saat calculateBundle untuk item ' + itemId + ':', err);
            }
        }

        function syncPcSpecsToDescription(itemId) {
            const tbody = document.getElementById('bundle-components-tbody-' + itemId);
            if (!tbody) return;

            const lines = [];
            tbody.querySelectorAll('tr').forEach(row => {
                const isShow = row.querySelector('.comp-show-quo-toggle') ? row.querySelector('.comp-show-quo-toggle').checked : true;
                if (!isShow) return; // Lewati part yang tidak dicentang

                const name = row.querySelector('.comp-name-input')?.value?.trim();
                const cat = row.querySelector('select')?.value?.trim();
                const qty = parseFloat(row.querySelector('.comp-qty-input')?.value || '1') || 1;
                if (name) {
                    const qtyPrefix = qty > 1 ? `(${qty}x) ` : '';
                    const catPrefix = cat ? `${cat}: ` : '';
                    lines.push(`- ${catPrefix}${qtyPrefix}${name}`);
                }
            });

            const specText = lines.join('\n');
            const descArea = document.getElementById('bundle-description-' + itemId);
            if (descArea) {
                descArea.value = specText;
                syncBundleDescription(itemId, specText);
            }

            const btn = document.getElementById('btn-sync-specs-' + itemId);
            if (btn) {
                const oldHtml = btn.innerHTML;
                btn.innerHTML = `<span>✅ Spek Berhasil Disinkronkan!</span>`;
                btn.classList.add('bg-emerald-600', 'text-white');
                setTimeout(() => {
                    btn.innerHTML = oldHtml;
                    btn.classList.remove('bg-emerald-600', 'text-white');
                }, 2000);
            }
        }

        function syncBundleItemName(itemId, val) {
            const regInput = document.querySelector('input[name="items[' + itemId + '][product_name]"]');
            if (regInput) regInput.value = val;
            const disp = document.getElementById('display-name-' + itemId);
            if (disp) disp.innerText = val || 'PC Rakitan';
        }

        function syncBundleQty(itemId, val) {
            const regQty = document.getElementById('qty-' + itemId);
            if (regQty) regQty.value = val;
            const badge = document.getElementById('badge-qty-' + itemId);
            if (badge) badge.innerText = val;
            calculateBundle(itemId);
        }

        function syncBundleUnit(itemId, val) {
            const regUnit = document.querySelector('input[name="items[' + itemId + '][unit]"]');
            if (regUnit) regUnit.value = val;
            const badge = document.getElementById('badge-unit-' + itemId);
            if (badge) badge.innerText = val;
        }

        
        // ─── Mini Rich-Text Formatting Engine ────────────────────────────────
        window.initMiniRichEditor = function(wrapper) {
            if (!wrapper || wrapper.dataset.miniRichInit === 'true') return;
            wrapper.dataset.miniRichInit = 'true';

            const editor = wrapper.querySelector('.mini-rich-editor, .rte-editor, [contenteditable="true"]');
            const textarea = wrapper.querySelector('textarea');
            if (!editor || !textarea) return;

            if (!editor.innerHTML.trim() && textarea.value) {
                const raw = textarea.value;
                if (raw.includes('<') && /<\s*(?:b|strong|i|em|u|s|strike|ul|ol|li|p|br|span|font)\b/i.test(raw)) {
                    editor.innerHTML = raw;
                } else {
                    editor.innerHTML = raw.replace(/\n/g, '<br>');
                }
            }

            const syncToTextarea = () => {
                const textOnly = editor.innerText.replace(/[\s\u00a0\u200b]+/g, '').trim();
                if (!textOnly && !editor.querySelector('img')) {
                    textarea.value = '';
                } else {
                    let val = editor.innerHTML.replace(/(?:&amp;nbsp;|&nbsp;|&#160;|&nbsp)(?![a-zA-Z0-9])/gi, ' ');
                    if (val && (val.includes('<div') || val.includes('<p'))) {
                        val = val.replace(/<(?:div|p)\b[^>]*>\s*(?:<br\s*\/?>)?\s*<\/(?:div|p)>/gi, '<br>')
                                 .replace(/^\s*<(?:div|p)\b([^>]*)>/gi, '<span$1>')
                                 .replace(/<(?:div|p)\b([^>]*)>/gi, '<br><span$1>')
                                 .replace(/<\/(?:div|p)>/gi, '</span>');
                    }
                    val = val.replace(/(?:<br\s*\/?>[\s\u00a0]*){3,}/gi, '<br><br>');
                    textarea.value = val;
                }
                textarea.dispatchEvent(new Event('input', { bubbles: true }));
                textarea.dispatchEvent(new Event('change', { bubbles: true }));
                if (typeof triggerAutoSave === 'function') {
                    triggerAutoSave();
                }
            };

            editor.addEventListener('input', syncToTextarea);
            editor.addEventListener('keyup', syncToTextarea);
            editor.addEventListener('blur', syncToTextarea);
            editor.addEventListener('paste', () => {
                setTimeout(() => {
                    if (editor.innerHTML.includes('&nbsp')) {
                        editor.innerHTML = editor.innerHTML.replace(/(?:&amp;nbsp;|&nbsp;|&#160;|&nbsp)(?![a-zA-Z0-9])/gi, ' ');
                    }
                    syncToTextarea();
                }, 0);
            });

            wrapper.querySelectorAll('.rte-btn, button[data-cmd]').forEach(btn => {
                if (btn.classList.contains('rte-color-btn')) return;
                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault(); // Preserve contenteditable selection
                });
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    const cmd = btn.getAttribute('data-cmd');
                    if (cmd) {
                        editor.focus();
                        try {
                            document.execCommand('styleWithCSS', false, false);
                        } catch (_) {}
                        document.execCommand(cmd, false, null);
                        syncToTextarea();
                    }
                });
            });

            // Text color picker integration
            const colorBtn = wrapper.querySelector('.rte-color-btn');
            const colorPalette = wrapper.querySelector('.rte-color-palette');
            const colorBar = wrapper.querySelector('.rte-color-bar');

            if (colorBtn && colorPalette) {
                colorBtn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                });
                colorBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    document.querySelectorAll('.rte-color-palette').forEach(p => {
                        if (p !== colorPalette) p.classList.add('hidden');
                    });
                    colorPalette.classList.toggle('hidden');
                });

                colorPalette.querySelectorAll('.rte-color-swatch').forEach(swatch => {
                    swatch.addEventListener('mousedown', (e) => {
                        e.preventDefault();
                    });
                    swatch.addEventListener('click', (e) => {
                        e.preventDefault();
                        const color = swatch.getAttribute('data-color');
                        editor.focus();
                        try {
                            document.execCommand('styleWithCSS', false, false);
                        } catch (_) {}
                        document.execCommand('foreColor', false, color);
                        if (colorBar) colorBar.style.backgroundColor = color;
                        colorPalette.classList.add('hidden');
                        syncToTextarea();
                    });
                });

                const customInput = colorPalette.querySelector('.rte-custom-color');
                if (customInput) {
                    customInput.addEventListener('input', (e) => {
                        const color = e.target.value;
                        editor.focus();
                        try {
                            document.execCommand('styleWithCSS', false, false);
                        } catch (_) {}
                        document.execCommand('foreColor', false, color);
                        if (colorBar) colorBar.style.backgroundColor = color;
                        syncToTextarea();
                    });
                    customInput.addEventListener('change', () => {
                        colorPalette.classList.add('hidden');
                    });
                }
            }
        };

        if (!window._rteGlobalClickAttached) {
            window._rteGlobalClickAttached = true;
            document.addEventListener('click', (e) => {
                if (!e.target.closest('.rte-color-wrapper')) {
                    document.querySelectorAll('.rte-color-palette').forEach(p => p.classList.add('hidden'));
                }
            });
        }

        function initMiniRichEditor(wrapper) {
            window.initMiniRichEditor(wrapper);
        }

        let isUpdatingMiniRich = false;
        window.updateMiniRichEditor = function(wrapperOrEl, value, silent = false) {
            if (!wrapperOrEl || isUpdatingMiniRich) return;
            isUpdatingMiniRich = true;
            try {
                let wrapper = null;
                let textarea = null;
                let editor = null;

                if (typeof wrapperOrEl === 'string') {
                    wrapper = document.getElementById(wrapperOrEl);
                } else if (wrapperOrEl.tagName === 'TEXTAREA') {
                    textarea = wrapperOrEl;
                    wrapper = textarea.closest('.mini-rich-wrapper, .mini-rich-editor-wrapper') || textarea.parentElement;
                } else {
                    wrapper = wrapperOrEl;
                }

                if (wrapper) {
                    editor = wrapper.querySelector('.mini-rich-editor, .rte-editor, [contenteditable="true"]');
                    if (!textarea) textarea = wrapper.querySelector('textarea');
                }

                const cleanVal = value !== undefined && value !== null ? value : '';
                if (textarea && textarea.value !== cleanVal) {
                    textarea.value = cleanVal;
                    if (!silent) {
                        textarea.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                }
                if (editor && editor !== document.activeElement) {
                    if (cleanVal.includes('<') && /<\s*(?:b|strong|i|em|u|s|strike|ul|ol|li|p|br|span|font)\b/i.test(cleanVal)) {
                        editor.innerHTML = cleanVal;
                    } else {
                        editor.innerHTML = cleanVal ? cleanVal.replace(/\n/g, '<br>') : '';
                    }
                }
                if (typeof triggerAutoSave === 'function') triggerAutoSave();
            } finally {
                isUpdatingMiniRich = false;
            }
        };

        function updateMiniRichEditor(wrapperOrEl, value, silent = false) {
            window.updateMiniRichEditor(wrapperOrEl, value, silent);
        }

        function syncBundleDescription(itemId, val, source) {
            const cleanVal = val !== undefined && val !== null ? val : '';
            const regDesc = document.querySelector('textarea[name="items[' + itemId + '][description]"]');
            const bundleDesc = document.getElementById('bundle-description-' + itemId);

            if (source === 'bundle') {
                if (regDesc) window.updateMiniRichEditor(regDesc, cleanVal, true);
            } else if (source === 'regular') {
                if (bundleDesc) window.updateMiniRichEditor(bundleDesc, cleanVal, true);
            } else {
                if (regDesc) window.updateMiniRichEditor(regDesc, cleanVal, true);
                if (bundleDesc) window.updateMiniRichEditor(bundleDesc, cleanVal, true);
            }

            if (typeof triggerAutoSave === 'function') {
                triggerAutoSave();
            }
        }

        function calculateRow(itemId) {
            const toggleBundle = document.getElementById('toggle-bundle-' + itemId);
            if (toggleBundle && toggleBundle.checked) {
                calculateBundle(itemId);
                return;
            }
            const hpp = parseRupiah(document.getElementById('hpp-' + itemId)?.value);
            const ongkirPedia = parseRupiah(document.getElementById('ongkir-pedia-' + itemId)?.value);
            const biayaKirim = parseRupiah(document.getElementById('biaya-kirim-' + itemId)?.value);
            const feeEu = parseRupiah(document.getElementById('fee-eu-' + itemId)?.value);
            
            const marginType = document.getElementById('margin-type-' + itemId)?.value || 'percentage';
            const marginVal = parseMarginVal(document.getElementById('margin-val-' + itemId)?.value, marginType);
            const ceiling = parseRupiah(document.getElementById('ceiling-' + itemId)?.value) || 1;
            const qty = parseFloat(document.getElementById('qty-' + itemId)?.value) || 1;

            const baseModal = hpp + ongkirPedia + biayaKirim + feeEu;
            const totalModalEl = document.getElementById('total-modal-' + itemId);
            if (totalModalEl) totalModalEl.innerText = formatRupiah(baseModal);

            let priceWithMargin = baseModal;
            let profitRp = 0;
            let isMinApplied = false;
            
            if (marginType === 'nominal') {
                priceWithMargin = baseModal + marginVal;
                profitRp = marginVal;
            } else {
                profitRp = baseModal * (marginVal / 100);
                if (baseModal > 0 && profitRp < 50000) {
                    profitRp = 50000;
                    isMinApplied = true;
                }
                priceWithMargin = baseModal + profitRp;
            }

            const marginPreviewEl = document.getElementById('margin-rp-preview-' + itemId);
            if (marginPreviewEl) {
                marginPreviewEl.innerText = '+Rp ' + formatRupiah(profitRp) + (isMinApplied ? ' (Min. 50k)' : '');
            }

            const finalCeiling = ceiling > 0 ? ceiling : 1;
            const finalPriceUnit = Math.ceil(priceWithMargin / finalCeiling) * finalCeiling;
            const finalTotal = finalPriceUnit * qty;
            const rowProfit = (finalPriceUnit - baseModal) * qty;

            const finalPriceEl = document.getElementById('final-price-' + itemId);
            if (finalPriceEl) finalPriceEl.innerText = formatRupiah(finalPriceUnit);

            const finalTotalEl = document.getElementById('final-total-' + itemId);
            if (finalTotalEl) finalTotalEl.innerText = formatRupiah(finalTotal);

            const finalProfitRowEl = document.getElementById('final-profit-row-' + itemId);
            if (finalProfitRowEl) finalProfitRowEl.innerText = '+Rp ' + formatRupiah(rowProfit);

            const buttons = document.querySelectorAll('.ceil-btn-' + itemId);
            buttons.forEach(btn => {
                btn.classList.remove('bg-blue-600', 'text-white', 'border-blue-600', 'shadow-sm');
                btn.classList.add('bg-white', 'text-slate-700', 'border-slate-200');
            });
            const activeBtn = document.getElementById('btn-ceil-' + itemId + '-' + ceiling);
            if (activeBtn) {
                activeBtn.classList.remove('bg-white', 'text-slate-700', 'border-slate-200');
                activeBtn.classList.add('bg-blue-600', 'text-white', 'border-blue-600', 'shadow-sm');
            }

            const cardEl = document.getElementById('card-item-' + itemId);
            const parentBlock = cardEl?.closest('#items-container-material_support, #items-container-jasa_pemasangan');
            if (parentBlock) {
                const blkKey = parentBlock.id === 'items-container-material_support' ? 'material_support' : 'jasa_pemasangan';
                const cInput = document.getElementById('custom-total-' + blkKey);
                if (cInput && cInput.dataset.userTyped !== '1') {
                    cInput.dataset.isManual = '0';
                    const isManInput = document.getElementById('is-manual-' + blkKey);
                    if (isManInput) isManInput.value = '0';
                    const manBadge = document.getElementById('manual-indicator-' + blkKey);
                    if (manBadge) manBadge.style.display = 'none';
                    const rstBtn = document.getElementById('btn-reset-auto-' + blkKey);
                    if (rstBtn) rstBtn.style.display = 'none';
                }
            }

            updateGrandTotals();
        }

        function onToggleCeilingChange(blockKey) {
            const toggle = document.getElementById('toggle-ceiling-' + blockKey);
            const isChecked = toggle ? toggle.checked : true;
            const customInput = document.getElementById('custom-total-' + blockKey);
            const manualBadge = document.getElementById('manual-indicator-' + blockKey);
            const badgeFormula = document.getElementById('badge-formula-' + blockKey);
            const deltaDesc = document.getElementById('block-delta-desc-' + blockKey);
            const stepContainer = document.getElementById('step-container-' + blockKey);
            const stepInput = document.getElementById('input-step-' + blockKey);
            const step = parseRupiah(stepInput?.value || '500000');

            if (stepContainer) {
                if (isChecked) {
                    stepContainer.classList.remove('opacity-40', 'pointer-events-none');
                } else {
                    stepContainer.classList.add('opacity-40', 'pointer-events-none');
                }
            }

            if (customInput) {
                customInput.dataset.isManual = '0';
                customInput.dataset.userTyped = '0';
            }
            const isManToggle = document.getElementById('is-manual-' + blockKey);
            if (isManToggle) isManToggle.value = '0';
            if (manualBadge) manualBadge.style.display = 'none';
            const rstBtnToggle = document.getElementById('btn-reset-auto-' + blockKey);
            if (rstBtnToggle) rstBtnToggle.style.display = 'none';

            if (badgeFormula) {
                if (isChecked) {
                    badgeFormula.className = 'px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-200/80 text-amber-900 border border-amber-300';
                    badgeFormula.innerText = '=CEILING(SUM; ' + formatRupiah(step > 0 ? step : 1) + ')';
                } else {
                    badgeFormula.className = 'px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-200 text-slate-700 border border-slate-300';
                    badgeFormula.innerText = '=SUM (ASLI)';
                }
            }

            if (deltaDesc) {
                deltaDesc.innerText = isChecked ? 'Dibulatkan ke atas' : 'Sesuai harga asli';
            }

            updateGrandTotals();
        }

        function onCeilingStepInput(blockKey) {
            const stepInput = document.getElementById('input-step-' + blockKey);
            const step = parseRupiah(stepInput?.value || '500000');
            const badgeFormula = document.getElementById('badge-formula-' + blockKey);
            const customInput = document.getElementById('custom-total-' + blockKey);
            const manualBadge = document.getElementById('manual-indicator-' + blockKey);

            if (customInput) {
                customInput.dataset.isManual = '0';
                customInput.dataset.userTyped = '0';
            }
            const isManStep = document.getElementById('is-manual-' + blockKey);
            if (isManStep) isManStep.value = '0';
            if (manualBadge) manualBadge.style.display = 'none';
            const rstBtnStep = document.getElementById('btn-reset-auto-' + blockKey);
            if (rstBtnStep) rstBtnStep.style.display = 'none';

            if (badgeFormula) {
                badgeFormula.innerText = '=CEILING(SUM; ' + formatRupiah(step > 0 ? step : 1) + ')';
            }

            updateGrandTotals();
        }

        function onCustomTotalInput(blockKey) {
            const customInput = document.getElementById('custom-total-' + blockKey);
            const manualBadge = document.getElementById('manual-indicator-' + blockKey);
            const resetBtn = document.getElementById('btn-reset-auto-' + blockKey);
            const isManInput = document.getElementById('is-manual-' + blockKey);
            const val = parseRupiah(customInput?.value || '0');

            if (val > 0) {
                if (customInput) {
                    customInput.dataset.isManual = '1';
                    customInput.dataset.userTyped = '1';
                }
                if (isManInput) isManInput.value = '1';
                if (manualBadge) manualBadge.style.display = 'inline-block';
                if (resetBtn) resetBtn.style.display = 'inline-block';
            } else {
                if (customInput) {
                    customInput.dataset.isManual = '0';
                    customInput.dataset.userTyped = '0';
                }
                if (isManInput) isManInput.value = '0';
                if (manualBadge) manualBadge.style.display = 'none';
                if (resetBtn) resetBtn.style.display = 'none';
            }

            updateGrandTotals();
        }

        function resetBlockToAuto(blockKey) {
            const customInput = document.getElementById('custom-total-' + blockKey);
            const manualBadge = document.getElementById('manual-indicator-' + blockKey);
            const resetBtn = document.getElementById('btn-reset-auto-' + blockKey);
            const isManInput = document.getElementById('is-manual-' + blockKey);

            if (customInput) {
                customInput.dataset.isManual = '0';
                customInput.dataset.userTyped = '0';
            }
            if (isManInput) isManInput.value = '0';
            if (manualBadge) manualBadge.style.display = 'none';
            if (resetBtn) resetBtn.style.display = 'none';

            updateGrandTotals();
        }

        function applyCeilingPreset(blockKey, typeOrStep) {
            const toggle = document.getElementById('toggle-ceiling-' + blockKey);
            const stepContainer = document.getElementById('step-container-' + blockKey);
            const stepInput = document.getElementById('input-step-' + blockKey);
            const customInput = document.getElementById('custom-total-' + blockKey);
            const manualBadge = document.getElementById('manual-indicator-' + blockKey);
            const resetBtn = document.getElementById('btn-reset-auto-' + blockKey);
            const isManInput = document.getElementById('is-manual-' + blockKey);
            const badgeFormula = document.getElementById('badge-formula-' + blockKey);
            const deltaDesc = document.getElementById('block-delta-desc-' + blockKey);

            if (customInput) {
                customInput.dataset.isManual = '0';
                customInput.dataset.userTyped = '0';
            }
            if (isManInput) isManInput.value = '0';
            if (manualBadge) manualBadge.style.display = 'none';
            if (resetBtn) resetBtn.style.display = 'none';

            if (typeOrStep === 'raw') {
                if (toggle) toggle.checked = false;
                if (stepContainer) stepContainer.classList.add('opacity-40', 'pointer-events-none');
                if (badgeFormula) {
                    badgeFormula.className = 'px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-200 text-slate-700 border border-slate-300';
                    badgeFormula.innerText = '=SUM (ASLI)';
                }
                if (deltaDesc) deltaDesc.innerText = 'Sesuai harga asli';
            } else {
                const step = parseInt(typeOrStep, 10) || 500000;
                if (stepInput) stepInput.value = formatRupiah(step);
                if (stepContainer) stepContainer.classList.remove('opacity-40', 'pointer-events-none');
                if (toggle) toggle.checked = true;
                if (badgeFormula) {
                    badgeFormula.className = 'px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-200/80 text-amber-900 border border-amber-300';
                    badgeFormula.innerText = '=CEILING(SUM; ' + formatRupiah(step) + ')';
                }
                if (deltaDesc) deltaDesc.innerText = 'Dibulatkan ke atas';
            }

            updateGrandTotals();
        }

        const isProjectRfq = {{ $rfq->type === 'Projek' ? 'true' : 'false' }};

        function updateGrandTotals() {
            let grandModal = 0;
            let grandSales = 0;

            document.querySelectorAll('input[id^="hpp-"]').forEach(el => {
                const itemId = el.dataset.itemId || el.id.replace('hpp-', '');
                const qty = parseFloat(document.getElementById('qty-' + itemId)?.value) || 1;

                const hpp = parseRupiah(el.value);
                const ongkirPedia = parseRupiah(document.getElementById('ongkir-pedia-' + itemId)?.value);
                const biayaKirim = parseRupiah(document.getElementById('biaya-kirim-' + itemId)?.value);
                const feeEu = parseRupiah(document.getElementById('fee-eu-' + itemId)?.value);
                const baseModal = (hpp + ongkirPedia + biayaKirim + feeEu) * qty;
                grandModal += baseModal;
            });

            if (isProjectRfq) {
                let hwSales = 0;
                let matRawSales = 0;
                let jasaRawSales = 0;

                const matContainer = document.getElementById('items-container-material_support');
                if (matContainer) {
                    matContainer.querySelectorAll('.item-card-row').forEach(card => {
                        const itemId = card.id.replace('card-item-', '');
                        matRawSales += parseRupiah(document.getElementById('final-total-' + itemId)?.innerText || '0');
                    });
                }

                const jasaContainer = document.getElementById('items-container-jasa_pemasangan');
                if (jasaContainer) {
                    jasaContainer.querySelectorAll('.item-card-row').forEach(card => {
                        const itemId = card.id.replace('card-item-', '');
                        jasaRawSales += parseRupiah(document.getElementById('final-total-' + itemId)?.innerText || '0');
                    });
                }

                const hwContainer = document.getElementById('items-container-hardware');
                if (hwContainer) {
                    hwContainer.querySelectorAll('.item-card-row').forEach(card => {
                        const itemId = card.id.replace('card-item-', '');
                        hwSales += parseRupiah(document.getElementById('final-total-' + itemId)?.innerText || '0');
                    });
                }

                // Evaluasi blok Material Support
                const matCustomInput = document.getElementById('custom-total-material_support');
                const matToggle = document.getElementById('toggle-ceiling-material_support');
                const matStepInput = document.getElementById('input-step-material_support');
                const isMatManual = matCustomInput?.dataset.isManual === '1';
                const isManMatHidden = document.getElementById('is-manual-material_support');
                let matFinalSales = 0;

                if (isMatManual && matCustomInput && parseRupiah(matCustomInput.value) > 0) {
                    matFinalSales = parseRupiah(matCustomInput.value);
                    if (isManMatHidden) isManMatHidden.value = '1';
                } else {
                    const isMatCeil = matToggle ? matToggle.checked : true;
                    const matStep = parseRupiah(matStepInput?.value) || 500000;
                    matFinalSales = isMatCeil ? (matRawSales > 0 ? (Math.ceil(matRawSales / matStep) * matStep) : 0) : matRawSales;
                    if (matCustomInput && document.activeElement !== matCustomInput) {
                        matCustomInput.value = matFinalSales > 0 ? formatRupiah(matFinalSales) : '';
                    }
                    if (isManMatHidden) isManMatHidden.value = '0';
                }

                const rawMatEl = document.getElementById('block-raw-total-material_support');
                if (rawMatEl) rawMatEl.innerText = 'Rp ' + formatRupiah(matRawSales);
                const ceilMatEl = document.getElementById('block-ceiling-total-material_support');
                if (ceilMatEl) ceilMatEl.innerText = 'Rp ' + formatRupiah(matFinalSales);
                const deltaMatBadge = document.getElementById('block-delta-badge-material_support');
                if (deltaMatBadge) {
                    const delta = Math.round(matFinalSales - matRawSales);
                    deltaMatBadge.innerText = (delta >= 0 ? '+Rp ' : '-Rp ') + formatRupiah(Math.abs(delta));
                    deltaMatBadge.className = delta > 0 
                        ? 'px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-amber-100 text-amber-900 border border-amber-200'
                        : 'px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200';
                }

                // Evaluasi blok Jasa Pemasangan
                const jasaCustomInput = document.getElementById('custom-total-jasa_pemasangan');
                const jasaToggle = document.getElementById('toggle-ceiling-jasa_pemasangan');
                const jasaStepInput = document.getElementById('input-step-jasa_pemasangan');
                const isJasaManual = jasaCustomInput?.dataset.isManual === '1';
                const isManJasaHidden = document.getElementById('is-manual-jasa_pemasangan');
                let jasaFinalSales = 0;

                if (isJasaManual && jasaCustomInput && parseRupiah(jasaCustomInput.value) > 0) {
                    jasaFinalSales = parseRupiah(jasaCustomInput.value);
                    if (isManJasaHidden) isManJasaHidden.value = '1';
                } else {
                    const isJasaCeil = jasaToggle ? jasaToggle.checked : true;
                    const jasaStep = parseRupiah(jasaStepInput?.value) || 500000;
                    jasaFinalSales = isJasaCeil ? (jasaRawSales > 0 ? (Math.ceil(jasaRawSales / jasaStep) * jasaStep) : 0) : jasaRawSales;
                    if (jasaCustomInput && document.activeElement !== jasaCustomInput) {
                        jasaCustomInput.value = jasaFinalSales > 0 ? formatRupiah(jasaFinalSales) : '';
                    }
                    if (isManJasaHidden) isManJasaHidden.value = '0';
                }

                const rawJasaEl = document.getElementById('block-raw-total-jasa_pemasangan');
                if (rawJasaEl) rawJasaEl.innerText = 'Rp ' + formatRupiah(jasaRawSales);
                const ceilJasaEl = document.getElementById('block-ceiling-total-jasa_pemasangan');
                if (ceilJasaEl) ceilJasaEl.innerText = 'Rp ' + formatRupiah(jasaFinalSales);
                const deltaJasaBadge = document.getElementById('block-delta-badge-jasa_pemasangan');
                if (deltaJasaBadge) {
                    const delta = Math.round(jasaFinalSales - jasaRawSales);
                    deltaJasaBadge.innerText = (delta >= 0 ? '+Rp ' : '-Rp ') + formatRupiah(Math.abs(delta));
                    deltaJasaBadge.className = delta > 0 
                        ? 'px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-amber-100 text-amber-900 border border-amber-200'
                        : 'px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200';
                }

                grandSales = hwSales + matFinalSales + jasaFinalSales;
            } else {
                document.querySelectorAll('input[id^="hpp-"]').forEach(el => {
                    const itemId = el.dataset.itemId || el.id.replace('hpp-', '');
                    const finalTotalText = document.getElementById('final-total-' + itemId)?.innerText || '0';
                    grandSales += parseRupiah(finalTotalText);
                });
            }

            const grandProfit = grandSales - grandModal;

            const gmEl = document.getElementById('grand-total-modal');
            if (gmEl) gmEl.innerText = formatRupiah(grandModal);

            const gpEl = document.getElementById('grand-total-profit');
            if (gpEl) gpEl.innerText = formatRupiah(grandProfit);

            const gsEl = document.getElementById('grand-total-sales');
            if (gsEl) gsEl.innerText = formatRupiah(grandSales);
        }

        function updatePaymentTermUI() {
            const presetSelect = document.getElementById('payment_term_preset');
            const typeInput = document.getElementById('payment_term_type');
            const daysInput = document.getElementById('payment_term_days');
            const dpInput = document.getElementById('payment_term_dp_percent');
            const customDaysWrapper = document.getElementById('custom-days-wrapper');
            const tempoOptionsWrapper = document.getElementById('tempo-options-wrapper');
            const previewEl = document.getElementById('payment-term-preview-content');
            const badgeEl = document.getElementById('payment-term-badge');

            if (!presetSelect || !typeInput || !previewEl) return;

            const val = presetSelect.value;
            const dpVal = dpInput && dpInput.value ? parseInt(dpInput.value, 10) : 0;

            if (val.startsWith('tempo_')) {
                typeInput.value = 'tempo';
                if (tempoOptionsWrapper) tempoOptionsWrapper.classList.remove('hidden');
                let days = 14;
                if (val === 'tempo_custom') {
                    if (customDaysWrapper) customDaysWrapper.classList.remove('hidden');
                    days = parseInt(daysInput ? daysInput.value : 14, 10);
                    if (isNaN(days) || days <= 0) days = 14;
                } else {
                    if (customDaysWrapper) customDaysWrapper.classList.add('hidden');
                    days = parseInt(val.replace('tempo_', ''), 10) || 14;
                    if (daysInput) daysInput.value = days;
                }

                let badgeText = 'Tempo ' + days + ' Hari';
                let formattedText = `Sistem pembayaran ${days} hari setelah invoice diterima`;
                let formattedJp = `お支払い条件は、請求書受領後${days}日以内となります。`;

                if (dpVal > 0 && dpVal < 100) {
                    badgeText = `DP ${dpVal}% + Tempo ${days} Hari`;
                    formattedText = `Sistem pembayaran DP ${dpVal}% sisanya ${days} Hari setelah barang diterima`;
                    formattedJp = `お支払い条件は、前受金（DP）${dpVal}％、残金は納品後${days}日以内となります。`;
                }

                if (badgeEl) badgeEl.innerText = badgeText;

                previewEl.innerHTML = `
                    <div class="space-y-1.5 text-slate-800">
                        <div>
                            <div class="font-bold text-slate-900">✓ ${formattedText}</div>
                            <div class="text-[10px] text-slate-500 italic">${formattedJp}</div>
                        </div>
                        <div class="pt-1 border-t border-slate-100">
                            <div>✓ Dengan menandatangani penawaran ini, pihak Pemesan menyetujui...</div>
                            <div class="text-[10px] text-slate-500 italic">本見積書にご署名いただくことで、発注内容および条件に同意されたものといたします。</div>
                        </div>
                    </div>
                `;
            } else if (val === 'cbd_b2b') {
                typeInput.value = 'cbd_b2b';
                if (tempoOptionsWrapper) tempoOptionsWrapper.classList.add('hidden');
                if (customDaysWrapper) customDaysWrapper.classList.add('hidden');
                if (badgeEl) badgeEl.innerText = 'Cash Before Delivery (B2B)';

                previewEl.innerHTML = `
                    <div class="space-y-1.5 text-slate-800">
                        <div>
                            <div class="font-bold italic text-slate-900">※ Sistem pembayaran Cash Before Delivery</div>
                            <div class="text-[10px] text-slate-500 italic">支払条件：前払い（納品前）</div>
                        </div>
                        <div class="pt-1 border-t border-slate-100">
                            <div>※ Dengan menandatangani penawaran ini, pihak Pemesan menyetujui...</div>
                            <div class="text-[10px] text-slate-500 italic">本見積書にご署名いただくことで、発注内容および条件に同意されたものといたします。</div>
                        </div>
                    </div>
                `;
            } else if (val === 'cbd_personal') {
                typeInput.value = 'cbd_personal';
                if (tempoOptionsWrapper) tempoOptionsWrapper.classList.add('hidden');
                if (customDaysWrapper) customDaysWrapper.classList.add('hidden');
                if (badgeEl) badgeEl.innerText = 'Cash Before Delivery (Pribadi + Mandiri)';

                previewEl.innerHTML = `
                    <div class="space-y-1.5">
                        <div class="text-rose-700 italic font-medium space-y-0.5 leading-snug">
                            <div>✓ Sistem pembayaran Cash Before Delivery</div>
                            <div class="text-[10px] pl-2 font-mono">Nama Bank   : BANK MANDIRI</div>
                            <div class="text-[10px] pl-2 font-mono">Cabang      : KEMANG PRATAMA BEKASI</div>
                            <div class="text-[10px] pl-2 font-mono">Nama Akun   : PEDIA TEKNOLOGI INDONESIA</div>
                            <div class="text-[10px] pl-2 font-mono">No. Akun    : 1670024241514 (IDR)</div>
                        </div>
                        <div class="pt-1 border-t border-slate-100 text-slate-800 italic text-[11px]">
                            <div>✓ Dengan menandatangani penawaran ini, pihak Pemesan menyetujui...</div>
                            <div class="text-[10px] text-slate-600 not-italic">本見積書へのご署名をもって、本見積内容および諸条件にご同意いただいたものとみなします。なお、ご署名後のキャンセルはお受けできませんので、ご了承ください。</div>
                        </div>
                    </div>
                `;
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const lr = document.querySelector('.layout-root');
            if (lr) {
                lr.addEventListener('scroll', resetOuterLayoutScroll, { passive: true });
            }
            const mc = document.getElementById('mainContent');
            if (mc) {
                mc.addEventListener('scroll', resetOuterLayoutScroll, { passive: true });
            }
            window.addEventListener('scroll', resetOuterLayoutScroll, { passive: true });

            attachRupiahListeners(document);

            const presetSelect = document.getElementById('payment_term_preset');
            if (presetSelect) {
                presetSelect.addEventListener('change', updatePaymentTermUI);
            }
            const daysInput = document.getElementById('payment_term_days');
            if (daysInput) {
                daysInput.addEventListener('input', function() {
                    const presetSelect = document.getElementById('payment_term_preset');
                    if (presetSelect && presetSelect.value === 'tempo_custom') {
                        updatePaymentTermUI();
                    }
                });
            }
            const dpInput = document.getElementById('payment_term_dp_percent');
            if (dpInput) {
                dpInput.addEventListener('input', function() {
                    updatePaymentTermUI();
                });
            }
            updatePaymentTermUI();

            document.querySelectorAll('input[id^="hpp-"]').forEach(function(el) {
                const itemId = el.dataset.itemId || el.id.replace('hpp-', '');
                calculateRow(itemId);
            });

            document.querySelectorAll('input[id^="toggle-bundle-"]:checked').forEach(function(el) {
                const itemId = el.id.replace('toggle-bundle-', '');
                calculateBundle(itemId);
            });

            document.querySelectorAll('.calc-trigger').forEach(function(el) {
                el.addEventListener('input', function() {
                    const itemId = this.dataset.itemId || this.id.split('-').pop();
                    calculateRow(itemId);
                });
                el.addEventListener('change', function() {
                    const itemId = this.dataset.itemId || this.id.split('-').pop();
                    calculateRow(itemId);
                });
            });

            // Autosave Event Binding & Draft Detection
            const formEl = document.getElementById('price-calculation-form');
            if (formEl) {
                formEl.addEventListener('input', triggerAutoSave);
                formEl.addEventListener('change', triggerAutoSave);
            }

            window.addEventListener('beforeunload', function(e) {
                if (isFormDirty && !isFormSubmitting) {
                    e.preventDefault();
                    e.returnValue = '';
                    return '';
                }
            });

            checkExistingDraft();
            document.querySelectorAll('.mini-rich-editor-wrapper, .mini-rich-wrapper').forEach(function(wrap) {
                if (window.initMiniRichEditor) window.initMiniRichEditor(wrap);
            });
        });

        // ─── Autosave LocalStorage & Tab Protection Functions ────────────────
        function saveDraftToStorage() {
            try {
                flushMiniRichEditors();

                const form = document.getElementById('price-calculation-form');
                if (!form) return;

                const cards = document.querySelectorAll('.item-card-row');
                if (cards.length === 0) return;

                const itemsData = [];
                cards.forEach(card => {
                    const cardId = card.id ? card.id.replace('card-item-', '') : '';
                    if (!cardId) return;

                    const isNew = cardId.startsWith('new_');
                    const container = card.closest('[id^="items-container-"]');
                    const blockKey = container ? container.id.replace('items-container-', '') : '';

                    const categoryInput = card.querySelector('[name="items[' + cardId + '][category]"]');
                    const categoryName = categoryInput ? categoryInput.value : '';

                    const getVal = function(name) {
                        const el = card.querySelector('[name="items[' + cardId + '][' + name + ']"]');
                        return el ? el.value : '';
                    };

                    const bundleToggle = document.getElementById('toggle-bundle-' + cardId);
                    const isBundle = bundleToggle ? Boolean(bundleToggle.checked) : false;
                    const bundleDeliveryEl = document.getElementById('bundle-delivery-cost-' + cardId);
                    const bundleComponents = [];
                    if (isBundle) {
                        const tbody = document.getElementById('bundle-components-tbody-' + cardId);
                        if (tbody) {
                            tbody.querySelectorAll('tr').forEach(function(row) {
                                const idEl = row.querySelector('input[name$="[id]"]');
                                const showEl = row.querySelector('.comp-show-quo-toggle');
                                const catEl = row.querySelector('select[name$="[description]"]');
                                const nameEl = row.querySelector('.comp-name-input');
                                const qtyEl = row.querySelector('.comp-qty-input');
                                const unitEl = row.querySelector('input[name$="[unit]"]');
                                const vendorEl = row.querySelector('input[name$="[vendor_name]"]');
                                const hppEl = row.querySelector('.comp-hpp-raw');
                                const ongkirEl = row.querySelector('.comp-ongkir-input');
                                const biayaEl = row.querySelector('.comp-biaya-kirim-input');
                                const marginEl = row.querySelector('.comp-margin-input');
                                const ceilingEl = row.querySelector('.comp-ceiling-input');
                                bundleComponents.push({
                                    id: idEl ? idEl.value : '',
                                    show_in_quotation: showEl ? Boolean(showEl.checked) : true,
                                    category: catEl ? catEl.value : 'Processor',
                                    name: nameEl ? nameEl.value : '',
                                    qty: qtyEl ? (parseFloat(qtyEl.value) || 1) : 1,
                                    unit: unitEl ? unitEl.value : 'Unit',
                                    vendor: vendorEl ? vendorEl.value : '',
                                    hpp: hppEl ? parseRupiah(hppEl.value) : 0,
                                    ongkir: ongkirEl ? parseRupiah(ongkirEl.value) : 0,
                                    biaya_kirim: biayaEl ? parseRupiah(biayaEl.value) : 0,
                                    margin: marginEl ? (parseFloat(marginEl.value) || 13) : 13,
                                    ceiling: ceilingEl ? parseRupiah(ceilingEl.value) : 50000
                                });
                            });
                        }
                    }

                    itemsData.push({
                        id: cardId,
                        isNew: isNew,
                        blockKey: blockKey,
                        categoryName: categoryName,
                        is_bundle: isBundle,
                        bundle_delivery_cost: bundleDeliveryEl ? bundleDeliveryEl.value : '',
                        components: bundleComponents,
                        product_name: getVal('product_name'),
                        vendor_name: getVal('vendor_name'),
                        qty: getVal('qty'),
                        unit: getVal('unit'),
                        description: getVal('description'),
                        hpp: getVal('hpp'),
                        biaya_kirim: getVal('biaya_kirim'),
                        ongkir_pedia: getVal('ongkir_pedia'),
                        fee_eu: getVal('fee_eu'),
                        margin_type: getVal('margin_type'),
                        margin_value: getVal('margin_value'),
                        custom_ceiling: getVal('custom_ceiling')
                    });
                });

                const notesEl = document.getElementById('rfq-notes');
                const adminNoteEl = document.getElementById('rfq-admin-note');
                const taxTypeChecked = document.querySelector('input[name="tax_type"]:checked');
                const jasaUnitEl = document.getElementById('jasa_package_unit');
                const matUnitEl = document.getElementById('material_package_unit');

                const now = new Date();
                const timeStr = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

                const draftPayload = {
                    rfqId: '{{ $rfq->id }}',
                    timestamp: Date.now(),
                    timeStr: timeStr,
                    itemCount: itemsData.length,
                    notes: notesEl ? notesEl.value : '',
                    admin_note: adminNoteEl ? adminNoteEl.value : '',
                    tax_type: taxTypeChecked ? taxTypeChecked.value : '',
                    payment_term_type: document.getElementById('payment_term_type') ? document.getElementById('payment_term_type').value : '',
                    payment_term_days: document.getElementById('payment_term_days') ? document.getElementById('payment_term_days').value : '',
                    payment_term_dp_percent: document.getElementById('payment_term_dp_percent') ? document.getElementById('payment_term_dp_percent').value : '',
                    payment_term_preset: document.getElementById('payment_term_preset') ? document.getElementById('payment_term_preset').value : '',
                    jasa_package_unit: jasaUnitEl ? jasaUnitEl.value : '',
                    material_package_unit: matUnitEl ? matUnitEl.value : '',
                    items: itemsData
                };

                localStorage.setItem(DRAFT_KEY, JSON.stringify(draftPayload));
                isFormDirty = true;

                const badge = document.getElementById('autosave-status-badge');
                if (badge) {
                    badge.classList.remove('hidden');
                    badge.classList.add('inline-flex');
                    badge.innerHTML = '<svg class="w-3.5 h-3.5 text-emerald-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><span class="truncate">Draf tersimpan (' + timeStr + ')</span>';
                }
            } catch (e) {
                console.warn('Gagal menyimpan draf autosave:', e);
            }
        }

        function triggerAutoSave() {
            isFormDirty = true;
            if (draftSaveTimer) clearTimeout(draftSaveTimer);
            draftSaveTimer = setTimeout(saveDraftToStorage, 800);
        }

        function checkExistingDraft() {
            try {
                const raw = localStorage.getItem(DRAFT_KEY);
                if (!raw) return;
                const draft = JSON.parse(raw);
                if (!draft || !draft.timestamp || !draft.items || draft.items.length === 0) return;

                // Batas kadaluarsa draf 7 hari (604800000 milidetik)
                if (Date.now() - draft.timestamp > 604800000) {
                    localStorage.removeItem(DRAFT_KEY);
                    return;
                }

                const banner = document.getElementById('draft-restore-banner');
                const textEl = document.getElementById('draft-time-text');
                if (banner && textEl) {
                    const count = draft.itemCount || draft.items.length;
                    textEl.innerText = 'Tersimpan pada ' + (draft.timeStr || 'sesi sebelumnya') + ' (' + count + ' item ditemukan)';
                    banner.classList.remove('hidden');
                }
            } catch (e) {
                console.warn('Error membaca draf:', e);
            }
        }

        function restoreDraft() {
            try {
                const raw = localStorage.getItem(DRAFT_KEY);
                if (!raw) return;
                const draft = JSON.parse(raw);
                if (!draft || !draft.items) return;

                if (draft.notes !== undefined) {
                    const notesEl = document.getElementById('rfq-notes');
                    if (notesEl) {
                        notesEl.value = draft.notes;
                        if (window.updateMiniRichEditor) window.updateMiniRichEditor(notesEl, draft.notes);
                    }
                }
                if (draft.admin_note !== undefined) {
                    const adminNoteEl = document.getElementById('rfq-admin-note');
                    if (adminNoteEl) {
                        adminNoteEl.value = draft.admin_note;
                        if (window.updateMiniRichEditor) window.updateMiniRichEditor(adminNoteEl, draft.admin_note);
                    }
                }
                if (draft.tax_type) {
                    const radio = document.querySelector('input[name="tax_type"][value="' + draft.tax_type + '"]');
                    if (radio) radio.checked = true;
                }
                if (draft.jasa_package_unit) {
                    const jUnit = document.getElementById('jasa_package_unit');
                    if (jUnit) jUnit.value = draft.jasa_package_unit;
                }
                if (draft.material_package_unit) {
                    const mUnit = document.getElementById('material_package_unit');
                    if (mUnit) mUnit.value = draft.material_package_unit;
                }
                if (draft.payment_term_dp_percent !== undefined) {
                    const dpEl = document.getElementById('payment_term_dp_percent');
                    if (dpEl) dpEl.value = draft.payment_term_dp_percent;
                }
                if (draft.payment_term_preset) {
                    const pPreset = document.getElementById('payment_term_preset');
                    if (pPreset) {
                        pPreset.value = draft.payment_term_preset;
                        updatePaymentTermUI();
                    }
                }

                const activeDraftIds = new Set(draft.items.map(function(it) { return String(it.id); }));
                document.querySelectorAll('.item-card-row').forEach(function(card) {
                    const cardId = card.id ? card.id.replace('card-item-', '') : '';
                    if (cardId && !cardId.startsWith('new_') && !activeDraftIds.has(cardId)) {
                        const container = card.closest('[id^="items-container-"]');
                        const blockKey = container ? container.id.replace('items-container-', '') : '';
                        deletePriceItem(cardId, blockKey);
                    }
                });

                draft.items.forEach(function(itemData) {
                    if (!itemData) return;

                    let card = document.getElementById('card-item-' + itemData.id);

                    let targetId = itemData.id;

                    if (!card && itemData.isNew) {
                        const newTempId = addNewPriceItem(itemData.categoryName, itemData.blockKey, {
                            product_name: itemData.product_name,
                            vendor_name: itemData.vendor_name,
                            qty: itemData.qty,
                            unit: itemData.unit,
                            description: itemData.description,
                            hpp: itemData.hpp,
                            biaya_kirim: itemData.biaya_kirim,
                            ongkir_pedia: itemData.ongkir_pedia,
                            fee_eu: itemData.fee_eu,
                            margin_type: itemData.margin_type,
                            margin_value: itemData.margin_value,
                            custom_ceiling: itemData.custom_ceiling
                        });
                        targetId = newTempId;
                        card = document.getElementById('card-item-' + newTempId);
                    } else if (card) {
                        const setVal = function(name, val) {
                            const el = card.querySelector('[name="items[' + itemData.id + '][' + name + ']"]');
                            if (el && val !== undefined) el.value = val;
                        };

                        setVal('product_name', itemData.product_name);
                        setVal('vendor_name', itemData.vendor_name);
                        setVal('qty', itemData.qty);
                        setVal('unit', itemData.unit);
                        setVal('description', itemData.description);
                        const descEl = card.querySelector('[name="items[' + itemData.id + '][description]"]');
                        if (descEl && window.updateMiniRichEditor) window.updateMiniRichEditor(descEl, itemData.description);
                        const bDescEl = document.getElementById('bundle-description-' + itemData.id);
                        if (bDescEl && window.updateMiniRichEditor) window.updateMiniRichEditor(bDescEl, itemData.description);
                        setVal('hpp', itemData.hpp);
                        setVal('biaya_kirim', itemData.biaya_kirim);
                        setVal('ongkir_pedia', itemData.ongkir_pedia);
                        setVal('fee_eu', itemData.fee_eu);
                        setVal('margin_type', itemData.margin_type);
                        setVal('margin_value', itemData.margin_value);
                        setVal('custom_ceiling', itemData.custom_ceiling);

                        const displayNameEl = document.getElementById('display-name-' + itemData.id);
                        if (displayNameEl && itemData.product_name) displayNameEl.innerText = itemData.product_name;

                        const badgeQtyEl = document.getElementById('badge-qty-' + itemData.id);
                        if (badgeQtyEl && itemData.qty) badgeQtyEl.innerText = itemData.qty;

                        const badgeUnitEl = document.getElementById('badge-unit-' + itemData.id);
                        if (badgeUnitEl && itemData.unit) badgeUnitEl.innerText = itemData.unit;
                    }

                    if (card) {
                        const toggleEl = document.getElementById('toggle-bundle-' + targetId);
                        const regularBody = document.getElementById('regular-body-' + targetId);
                        const bundleBody = document.getElementById('bundle-body-' + targetId);
                        const isBundleActive = itemData.is_bundle !== undefined
                            ? Boolean(itemData.is_bundle)
                            : (toggleEl ? Boolean(toggleEl.checked) : false);

                        if (isBundleActive) {
                            if (toggleEl) toggleEl.checked = true;
                            if (regularBody) regularBody.style.display = 'none';
                            if (bundleBody) bundleBody.style.display = 'block';

                            const bNameEl = document.getElementById('bundle-product-name-' + targetId);
                            if (bNameEl && itemData.product_name !== undefined) bNameEl.value = itemData.product_name;
                            const bQtyEl = document.getElementById('bundle-qty-' + targetId);
                            if (bQtyEl && itemData.qty !== undefined) bQtyEl.value = itemData.qty;
                            const bUnitEl = document.getElementById('bundle-unit-' + targetId);
                            if (bUnitEl && itemData.unit !== undefined) bUnitEl.value = itemData.unit;
                            const bDelivEl = document.getElementById('bundle-delivery-cost-' + targetId);
                            if (bDelivEl && itemData.bundle_delivery_cost) bDelivEl.value = itemData.bundle_delivery_cost;

                            if (Array.isArray(itemData.components) && itemData.components.length > 0) {
                                const tbody = document.getElementById('bundle-components-tbody-' + targetId);
                                if (tbody) {
                                    tbody.innerHTML = '';
                                    itemData.components.forEach(function(comp) {
                                        addPcComponentRow(targetId, comp);
                                    });
                                }
                            }
                            calculateBundle(targetId);
                        } else {
                            calculateRow(targetId);
                        }
                    }
                });

                updateAllCardNumbers();
                document.querySelectorAll('[id^="items-container-"]').forEach(function(container) {
                    const blockKey = container.id.replace('items-container-', '');
                    updateBlockCount(blockKey);
                });
                updateGrandTotals();

                const banner = document.getElementById('draft-restore-banner');
                if (banner) banner.remove();

                const badge = document.getElementById('autosave-status-badge');
                if (badge) {
                    badge.classList.remove('hidden');
                    badge.classList.add('inline-flex');
                    badge.innerHTML = '<svg class="w-3.5 h-3.5 text-emerald-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg><span>Draf berhasil dipulihkan!</span>';
                }

                isFormDirty = true;
            } catch (e) {
                console.error('Gagal memulihkan draf:', e);
                alert('Terjadi kendala saat memulihkan draf.');
            }
        }

        function discardDraft() {
            localStorage.removeItem(DRAFT_KEY);
            const banner = document.getElementById('draft-restore-banner');
            if (banner) banner.remove();
        }

        // ─── Inline Vendor Addition (Blueprint 3.1) ──────────────────────────
        let activeItemForVendor = null;

        function openInlineVendorModal(itemId, categoryName) {
            activeItemForVendor = itemId;
            const modal = document.getElementById('inline-vendor-modal');
            const errDiv = document.getElementById('inline-vendor-error');
            if (errDiv) {
                errDiv.classList.add('hidden');
                errDiv.innerText = '';
            }
            document.getElementById('inline-vendor-form').reset();

            // Set default category based on current block
            const selectKat = document.getElementById('inline_vendor_kategori');
            if (selectKat) {
                if (categoryName === 'Jasa Pemasangan') {
                    selectKat.value = 'Jasa & Subcon';
                } else if (categoryName === 'Material Support') {
                    selectKat.value = 'General Trading & Office';
                } else {
                    selectKat.value = 'Hardware & IT';
                }
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            setTimeout(() => {
                document.getElementById('inline_vendor_name').focus();
            }, 60);
        }

        function closeInlineVendorModal() {
            const modal = document.getElementById('inline-vendor-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.getElementById('inline-vendor-form').reset();
            activeItemForVendor = null;
        }

        async function submitInlineVendor(event) {
            event.preventDefault();
            const btn = document.getElementById('btn-save-inline-vendor');
            const errDiv = document.getElementById('inline-vendor-error');
            const originalText = btn.innerHTML;

            const payload = {
                nama_vendor: document.getElementById('inline_vendor_name').value.trim(),
                kategori: document.getElementById('inline_vendor_kategori').value,
                pic: document.getElementById('inline_vendor_pic').value.trim(),
                kontak: document.getElementById('inline_vendor_kontak').value.trim(),
                alamat: document.getElementById('inline_vendor_alamat').value.trim(),
                status: 'Active'
            };

            if (!payload.nama_vendor) {
                errDiv.classList.remove('hidden');
                errDiv.innerText = 'Nama vendor wajib diisi!';
                return;
            }

            btn.disabled = true;
            btn.innerHTML = `
                <svg class="animate-spin w-4 h-4 text-white inline-block mr-1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg> Menyimpan...
            `;

            try {
                const response = await fetch('{{ route("vendors.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await response.json();

                if (response.ok && (data.success || data.vendor)) {
                    const newVendor = data.vendor;
                    
                    // Update typed vendor input on active item
                    if (activeItemForVendor) {
                        const targetInput = document.getElementById('vendor-input-' + activeItemForVendor);
                        if (targetInput) {
                            targetInput.value = newVendor.nama_vendor;
                        }
                    }

                    // Append to datalist so it appears in suggestions
                    const dl = document.getElementById('vendor-datalist');
                    if (dl) {
                        const opt = document.createElement('option');
                        opt.value = newVendor.nama_vendor;
                        opt.textContent = newVendor.kategori || 'General';
                        dl.appendChild(opt);
                    }

                    closeInlineVendorModal();

                    // Toast notification
                    const toast = document.createElement('div');
                    toast.className = 'fixed bottom-20 right-6 z-50 bg-emerald-600 text-white text-xs font-semibold px-4 py-3 rounded-xl shadow-xl flex items-center gap-2 animate-in';
                    toast.innerHTML = `
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Vendor <strong>${newVendor.nama_vendor}</strong> berhasil ditambahkan dan dipilih!</span>
                    `;
                    document.body.appendChild(toast);
                    setTimeout(() => {
                        toast.classList.add('opacity-0', 'transition-opacity', 'duration-300');
                        setTimeout(() => toast.remove(), 300);
                    }, 3500);
                } else {
                    errDiv.classList.remove('hidden');
                    errDiv.innerText = data.message || 'Gagal menyimpan vendor.';
                }
            } catch (err) {
                console.error(err);
                errDiv.classList.remove('hidden');
                errDiv.innerText = 'Terjadi kesalahan jaringan atau server saat menyimpan vendor.';
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }

        function openQuotationPreview(openInNewTab = false) {
            const form = document.getElementById('price-calculation-form');
            if (!form) return;

            const itemCards = document.querySelectorAll('.item-card-row');
            if (itemCards.length === 0) {
                alert('Mohon tambahkan minimal satu item untuk melihat pratinjau penawaran.');
                return;
            }

            // Pastikan seluruh rich text editor menulis nilai terbarunya ke textarea sebelum submit preview
            flushMiniRichEditors();

            const originalAction = form.action;
            const originalTarget = form.target;
            const previewUrl = '{{ route('rfq.preview_draft', $rfq) }}';

            if (openInNewTab) {
                form.action = previewUrl;
                form.target = '_blank';
                form.submit();
                form.action = originalAction;
                form.target = originalTarget;
            } else {
                const modal = document.getElementById('quotation-preview-modal');
                const spinner = document.getElementById('preview-loading-spinner');
                if (modal) {
                    modal.classList.remove('hidden');
                    document.body.classList.add('overflow-hidden');
                }
                if (spinner) {
                    spinner.classList.remove('hidden');
                }

                form.action = previewUrl;
                form.target = 'quotation_preview_iframe';
                form.submit();
                form.action = originalAction;
                form.target = originalTarget;
            }
        }

        function closeQuotationPreview() {
            const modal = document.getElementById('quotation-preview-modal');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }

        function hidePreviewLoading() {
            const spinner = document.getElementById('preview-loading-spinner');
            if (spinner) {
                spinner.classList.add('hidden');
            }
        }

        window.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeQuotationPreview();
            }
        });
    </script>

    {{-- Modal Tambah Vendor Instan (Blueprint 3.1) --}}
    <div id="inline-vendor-modal" class="fixed inset-0 z-50 bg-black/50 hidden items-center justify-center p-4 backdrop-blur-xs">
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 animate-in">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-sm">Tambah Vendor Baru (Inline)</h3>
                        <p class="text-[11px] text-slate-500">Tersimpan ke database &amp; langsung terpilih</p>
                    </div>
                </div>
                <button type="button" onclick="closeInlineVendorModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form id="inline-vendor-form" onsubmit="submitInlineVendor(event)" class="space-y-3.5 text-xs">
                <div>
                    <label class="block font-semibold mb-1 text-slate-700">Nama Perusahaan / Toko Vendor <span class="text-rose-500">*</span></label>
                    <input type="text" id="inline_vendor_name" required placeholder="Contoh: PT. Sumber Solusi IT / Toko Medusa"
                           class="w-full text-xs font-semibold text-slate-800 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 shadow-2xs">
                </div>

                <div>
                    <label class="block font-semibold mb-1 text-slate-700">Kategori Vendor <span class="text-rose-500">*</span></label>
                    <select id="inline_vendor_kategori" required class="w-full text-xs text-slate-700 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 shadow-2xs">
                        @foreach(\App\Models\Vendor::categories() as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold mb-1 text-slate-700">Nama PIC / Kontak</label>
                        <input type="text" id="inline_vendor_pic" placeholder="Contoh: Pak Fahmi"
                               class="w-full text-xs text-slate-800 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 shadow-2xs">
                    </div>
                    <div>
                        <label class="block font-semibold mb-1 text-slate-700">No. HP / Telp</label>
                        <input type="text" id="inline_vendor_kontak" placeholder="0812xxxxxxxx"
                               class="w-full text-xs text-slate-800 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 shadow-2xs">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold mb-1 text-slate-700">Alamat / Lokasi (Opsional)</label>
                    <textarea id="inline_vendor_alamat" rows="2" placeholder="Mangga Dua Mall / Glodok / Harco..."
                              class="w-full text-xs text-slate-800 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-blue-500 shadow-2xs resize-none"></textarea>
                </div>

                <div id="inline-vendor-error" class="hidden p-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs"></div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="closeInlineVendorModal()" class="px-4 py-2 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 font-semibold transition">
                        Batal
                    </button>
                    <button type="submit" id="btn-save-inline-vendor" class="px-5 py-2 rounded-xl text-white bg-blue-600 hover:bg-blue-700 font-bold shadow-md shadow-blue-500/20 transition flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Simpan &amp; Pilih</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <datalist id="vendor-datalist">
        @foreach($vendors as $v)
            <option value="{{ $v->nama_vendor }}">{{ $v->kategori }}</option>
        @endforeach
    </datalist>
</x-app-layout>
