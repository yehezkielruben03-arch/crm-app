<x-app-layout>

    <div class="flex flex-col gap-4 mb-6 sm:flex-row sm:items-center sm:justify-between animate-in" style="animation-delay: 0.05s;">
        <div>
            <h1 class="text-xl font-bold flex items-center gap-2" style="color: var(--text-primary);">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: var(--accent-teal, #0d9488);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                </svg>
                RFQ
                <span class="ml-2 px-2 py-0.5 text-xs font-semibold rounded-full" style="background: var(--bg-secondary); color: var(--text-secondary);">{{ $rfqs->total() }}</span>
            </h1>
            <p class="mt-1 text-sm" style="color: var(--text-muted);">Kelola request quotation dari klien</p>
        </div>
        <div class="flex items-center gap-2">
            @if(auth()->user()->isAdminOrAbove())
            <a href="{{ route('rfq.create', ['type' => 'Projek']) }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white rounded-xl transition-all hover:-translate-y-0.5 hover:shadow-md"
               style="background: linear-gradient(135deg, var(--accent-emerald), #059669); box-shadow: 0 4px 12px rgba(16,185,129,0.30);">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Buat RFQ Projek
            </a>
            @endif
            @if(auth()->user()->isAdminOrAbove() || auth()->user()->hasPermission('CRUD') || auth()->user()->isSales())
            <a href="{{ route('rfq.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white rounded-xl transition-all hover:-translate-y-0.5 hover:shadow-md"
               style="background: linear-gradient(135deg, var(--accent-blue), #1d4ed8); box-shadow: 0 4px 12px rgba(37,99,235,0.30);">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Buat RFQ Baru
            </a>
            @endif
        </div>
    </div>

    @if(session('filter_preset') && session('filter_preset') !== 'this_month')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 px-4 py-3 rounded-xl border bg-white shadow-xs transition-all animate-in" style="border-color: rgba(37,99,235,0.25);">
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-blue-50 text-blue-700 border border-blue-200/60">
                <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span>Periode: {{ session('filter_label') }}</span>
            </div>

            <!-- Quick Status Filters for Date Range -->
            <div class="inline-flex p-0.5 rounded-lg bg-slate-100 border border-slate-200/60 text-xs">
                <a href="{{ route('rfq.index', request()->except(['page', 'status'])) }}"
                   class="px-2.5 py-1 rounded-md font-semibold transition-all {{ !request('status') ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    Semua Penawaran
                </a>
                <a href="{{ route('rfq.index', array_merge(request()->except('page'), ['status' => 'GOAL'])) }}"
                   class="px-2.5 py-1 rounded-md font-semibold transition-all flex items-center gap-1 {{ request('status') === 'GOAL' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-600 hover:text-emerald-700' }}">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Khusus GOAL</span>
                </a>
            </div>

            <span class="text-xs text-slate-500 font-medium">
                @if(request('status') === 'GOAL')
                    Menampilkan <strong class="text-emerald-700 font-bold">{{ $rfqs->total() }}</strong> penawaran yang berhasil <strong>GOAL</strong> pada rentang ini
                @else
                    Menampilkan <strong class="text-slate-900 font-semibold">{{ $rfqs->total() }}</strong> penawaran dibuat pada rentang ini
                @endif
            </span>
        </div>
        <a href="{{ route('rfq.index', array_merge(request()->except(['page', 'preset', 'start_date', 'end_date', 'reset_date']), ['reset_date' => 1])) }}"
           class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-medium text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200/80 rounded-lg transition-colors"
           title="Kembali ke periode default bulan ini">
            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
            <span>Hapus Filter</span>
        </a>
    </div>
    @endif

    <div class="card filter-bar p-4 mb-5">
        <form method="GET" action="{{ route('rfq.index') }}" class="flex flex-wrap gap-3 items-center">
            <div class="relative flex-1 min-w-[200px]">
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: var(--text-muted);">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Cari No. RFQ atau nama perusahaan..."
                    class="w-full pl-9 pr-4 py-2 text-sm rounded-xl outline-none transition-all"
                    style="background: var(--bg-secondary); border: 1px solid var(--border-color); color: var(--text-primary);"
                    onfocus="this.style.borderColor='var(--accent-blue)'"
                    onblur="this.style.borderColor='var(--border-color)'">
            </div>
            <x-custom-select name="status" :value="request('status')" placeholder="Semua Status" :options="[
                '' => 'Semua Status',
                'quotation' => 'Semua Quotation Aktif',
                'Pending Admin' => 'Pending Admin',
                'Pending Leader' => 'Pending Leader',
                'Approved' => 'Approved',
                'Quotation Created' => 'Quotation Created',
                'Quotation Sent' => 'Quotation Sent',
                'PO Received (Pending Admin)' => 'PO Received',
                'GOAL' => 'GOAL',
                'Cancelled' => 'Cancelled',
            ]" />
            <button type="submit"
                class="px-4 py-2 text-sm font-medium text-white rounded-xl transition-all hover:-translate-y-0.5"
                style="background: linear-gradient(135deg, var(--accent-blue), #1d4ed8);">
                Filter
            </button>
            @if(request()->hasAny(['search','status']))
            <a href="{{ route('rfq.index') }}"
               class="px-4 py-2 text-sm rounded-xl transition-colors"
               style="background: var(--bg-secondary); border: 1px solid var(--border-color); color: var(--text-secondary);">
                Reset
            </a>
            @endif
        </form>
    </div>

    <div class="card animate-in" style="animation-delay: 0.15s;">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. RFQ</th>
                        <th>Customer</th>
                        <th>Sales Marketing</th>
                        <th>Total Items</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rfqs as $rfq)
                    <tr>
                        <td>
                            <div class="flex flex-col gap-1 items-start">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <code class="text-xs px-2 py-1 rounded font-semibold"
                                        style="background: var(--bg-secondary); color: var(--text-secondary);">
                                        {{ $rfq->rfq_number }}
                                    </code>
                                    @if(!empty($rfq->quotation_number))
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-bold rounded-md bg-blue-50 text-blue-700 border border-blue-200 shadow-2xs" title="No. Quotation">
                                        {{ $rfq->quotation_number }}
                                    </span>
                                    @endif
                                    @if(!empty($rfq->admin_note))
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-bold rounded-md bg-amber-50 text-amber-800 border border-amber-300 shadow-2xs cursor-help"
                                          title="Catatan Admin: {{ \Illuminate\Support\Str::limit(\App\Helpers\RfqNoteHelper::toPlainText($rfq->admin_note), 150) }}">
                                        <svg class="w-3 h-3 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                                        </svg>
                                        <span>Note</span>
                                    </span>
                                    @endif
                                    @if(!empty($rfq->revision_notes) && $rfq->status === \App\Models\Rfq::STATUS_PENDING_ADMIN)
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-bold rounded-md bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs cursor-help"
                                          title="Catatan Revisi: {{ \Illuminate\Support\Str::limit(\App\Helpers\RfqNoteHelper::toPlainText($rfq->revision_notes), 150) }}">
                                        <svg class="w-3 h-3 text-rose-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        <span>Revisi Qty</span>
                                    </span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-400 font-normal">
                                    {{ $rfq->updated_at ? $rfq->updated_at->diffForHumans() : $rfq->created_at->diffForHumans() }}
                                </div>
                                @if($rfq->priority === 'Urgent' || $rfq->priority === 'High Priority')
                                    <span class="px-1.5 py-0.5 text-[9px] font-bold rounded" style="background: rgba(239,68,68,0.1); color: var(--accent-rose); border: 1px solid rgba(239,68,68,0.2);">{{ $rfq->priority }}</span>
                                @elseif($rfq->priority)
                                    <span class="px-1.5 py-0.5 text-[9px] font-medium rounded" style="background: rgba(148,163,184,0.1); color: var(--text-secondary); border: 1px solid rgba(148,163,184,0.2);">{{ $rfq->priority }}</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <p class="font-medium" style="color: var(--text-primary);">{{ $rfq->customer_name }}</p>
                        </td>
                        <td style="color: var(--text-secondary);">{{ $rfq->sales_name }}</td>
                        <td style="color: var(--text-secondary);">{{ $rfq->items->filter(fn($it) => empty($it->parent_id))->count() }} item</td>
                        <td>
                            @php
                                $badgeClass = match($rfq->status) {
                                    'Approved', 'Quotation Created', 'Quotation Sent', 'Converted', 'GOAL' => 'approved',
                                    'Cancelled' => 'rejected',
                                    default     => 'pending',
                                };
                            @endphp
                            <div class="flex flex-col items-start gap-1">
                                <span class="status-badge {{ $badgeClass }}">
                                    <span class="w-1.5 h-1.5 rounded-full inline-block" style="background: currentColor;"></span>
                                    {{ $rfq->status }}
                                </span>
                                <span class="text-[10px] font-medium" style="color: var(--text-muted);">
                                    {{ $rfq->getNextActionLabel() }}
                                </span>
                                @if($rfq->isNearPendingAdminExpiry())
                                    @php $remDays = $rfq->getPendingAdminRemainingDays(); @endphp
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 text-[10px] font-bold rounded-md bg-rose-50 text-rose-700 border border-rose-200"
                                          title="RFQ Pending Admin tanpa pembaruan selama {{ \App\Models\Rfq::PENDING_ADMIN_EXPIRY_DAYS }} hari akan dihapus otomatis dari antrean">
                                        <svg class="w-3 h-3 text-rose-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>{{ $remDays <= 0 ? 'Segera dihapus otomatis' : 'Hapus otomatis ' . $remDays . ' hari lagi' }}</span>
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="flex items-center gap-1">
                                <a href="{{ route('rfq.show', $rfq) }}" title="Detail"
                                    class="p-1.5 rounded-lg transition-colors"
                                    style="color: var(--text-muted);"
                                    onmouseenter="this.style.background='rgba(37,99,235,0.08)'; this.style.color='var(--accent-blue)'"
                                    onmouseleave="this.style.background=''; this.style.color='var(--text-muted)'">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </a>

                                @if((auth()->user()->isAdminOrAbove() || auth()->user()->isLeader()) && $rfq->canBePriceSubmitted() && !in_array($rfq->status, [\App\Models\Rfq::STATUS_GOAL, \App\Models\Rfq::STATUS_PO_PENDING_ADMIN, \App\Models\Rfq::STATUS_PO_PENDING_LEADER]))
                                <a href="{{ route('rfq.price_form', $rfq) }}" title="Kalkulasi / Edit HPP"
                                    class="p-1.5 rounded-lg transition-colors"
                                    style="color: var(--text-muted);"
                                    onmouseenter="this.style.background='rgba(5,150,105,0.08)'; this.style.color='#059669'"
                                    onmouseleave="this.style.background=''; this.style.color='var(--text-muted)'">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </a>
                                @endif

                                @if($rfq->canBeEdited() && (auth()->user()->isAdminOrAbove() || auth()->user()->hasPermission('CRUD') || auth()->user()->isSales()))
                                <a href="{{ route('rfq.edit', $rfq) }}" title="Edit"
                                    class="p-1.5 rounded-lg transition-colors"
                                    style="color: var(--text-muted);"
                                    onmouseenter="this.style.background='rgba(217,119,6,0.08)'; this.style.color='var(--accent-amber)'"
                                    onmouseleave="this.style.background=''; this.style.color='var(--text-muted)'">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </a>
                                @endif

                                @php
                                    $canDeleteIndexRfq = (auth()->user()->isAdminOrAbove() || auth()->user()->isLeader() || auth()->user()->hasPermission('CRUD'))
                                        ? !in_array($rfq->status, [\App\Models\Rfq::STATUS_PO_PENDING_ADMIN, \App\Models\Rfq::STATUS_PO_PENDING_LEADER, \App\Models\Rfq::STATUS_GOAL])
                                        : ($rfq->isPendingAdmin() && $rfq->sales_id === auth()->id());
                                @endphp
                                @if($canDeleteIndexRfq)
                                <form action="{{ route('rfq.destroy', $rfq) }}" method="POST" class="inline" onsubmit="return confirm('Hapus RFQ {{ $rfq->rfq_number }}? Data RFQ ini akan dihapus.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus RFQ"
                                        class="p-1.5 rounded-lg transition-colors"
                                        style="color: var(--text-muted);"
                                        onmouseenter="this.style.background='rgba(225,29,72,0.08)'; this.style.color='var(--accent-rose)'"
                                        onmouseleave="this.style.background=''; this.style.color='var(--text-muted)'">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
                                        </svg>
                                    </button>
                                </form>
                                @endif

                                @if($rfq->canPreviewQuotation(auth()->user()))
                                <a href="{{ route('rfq.preview_quotation', $rfq) }}" target="_blank" rel="noopener noreferrer"
                                    title="{{ $rfq->status === \App\Models\Rfq::STATUS_PENDING_LEADER ? 'Preview Draf Penawaran / PDF' : 'Preview Penawaran / PDF' }}"
                                    aria-label="Preview Penawaran PDF {{ $rfq->rfq_number }}"
                                    class="p-1.5 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                    style="color: var(--text-muted);"
                                    onmouseenter="this.style.background='rgba(79,70,229,0.08)'; this.style.color='#4f46e5'"
                                    onmouseleave="this.style.background=''; this.style.color='var(--text-muted)'">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-16 text-center">
                            <svg class="w-12 h-12 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="color: var(--border-color);">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                            </svg>
                            <p class="font-medium" style="color: var(--text-muted);">Belum ada RFQ</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rfqs->hasPages())
        <div class="px-6 py-4" style="border-top: 1px solid var(--border-color);">
            {{ $rfqs->links() }}
        </div>
        @endif
    </div>

</x-app-layout>
