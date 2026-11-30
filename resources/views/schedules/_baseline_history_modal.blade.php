@php
    $scheduleVersionsList = $project->scheduleVersions ?? collect();
    $snapshotAssigneeIds = $scheduleVersionsList
        ->flatMap(fn ($sv) => collect($sv->snapshot ?? [])->flatMap(fn ($m) => collect($m['tasks'] ?? [])->pluck('assigned_to')))
        ->filter()
        ->unique()
        ->values();
    $snapshotUserNames = $snapshotAssigneeIds->isNotEmpty()
        ? \App\Models\User::whereIn('id', $snapshotAssigneeIds)->pluck('name', 'id')
        : collect();
@endphp

<div id="baseline-history-modal"
    onclick="if(event.target === this) this.classList.add('hidden')"
    class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-surface rounded-2xl max-w-3xl w-full border border-slate-200 shadow-2xl overflow-hidden my-8 animate-in fade-in zoom-in-95 duration-150">
        <!-- Modal Header -->
        <div class="bg-primary text-white p-5 flex items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-blue-200 bg-white/10 px-2 py-0.5 rounded border border-white/15">
                        {{ $scheduleVersionsList->count() }} Versi Tersimpan
                    </span>
                </div>
                <h3 class="text-base font-extrabold text-white mt-1">Riwayat Baseline &amp; Snapshot Jadwal</h3>
                <p class="text-[11px] text-blue-100/90 mt-0.5">
                    Snapshot otomatis tersimpan sebelum pengajuan perubahan ke PO, dan baseline aktif diperbarui setelah PO menyetujui perubahan.
                </p>
            </div>
            <button type="button" onclick="document.getElementById('baseline-history-modal').classList.add('hidden')"
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base font-bold transition shrink-0">
                &times;
            </button>
        </div>

        <!-- Modal Body -->
        <div class="p-5 sm:p-6 space-y-4 max-h-[75vh] overflow-y-auto text-xs bg-page/50">
            @forelse($scheduleVersionsList as $ver)
                @php
                    $badge = $ver->statusBadge();
                    $msSnapshot = is_array($ver->snapshot) ? $ver->snapshot : [];
                    $taskTotal = collect($msSnapshot)->sum(fn ($m) => count($m['tasks'] ?? []));
                @endphp
                <div class="bg-surface rounded-xl border {{ $ver->is_baseline ? 'border-blue-300 ring-1 ring-blue-100' : 'border-slate-200/80' }} p-4 shadow-xs space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded bg-slate-800 text-white font-black text-[10px]">
                                    v{{ $ver->version }}
                                </span>
                                <span class="px-2 py-0.5 rounded border text-[10px] {{ $badge['class'] }}">
                                    {{ $badge['text'] }}
                                </span>
                                <h4 class="font-extrabold text-sm text-logo-blue">{{ $ver->label }}</h4>
                            </div>
                            <p class="text-[11px] text-slate-500">
                                Disimpan oleh <strong class="text-text-main">{{ $ver->creator?->name ?? '-' }}</strong>
                                &bull; {{ $ver->created_at->translatedFormat('d M Y, H:i') }}
                                &bull; {{ count($msSnapshot) }} Milestone, {{ $taskTotal }} Task
                            </p>
                        </div>
                    </div>

                    @if($ver->notes)
                        <div class="p-2.5 rounded-lg bg-page border border-slate-200/70 text-[11px] text-slate-700 leading-relaxed">
                            <span class="font-semibold text-slate-500">Catatan:</span> {{ $ver->notes }}
                        </div>
                    @endif

                    @if(count($msSnapshot) > 0)
                        <details class="group border border-slate-200/80 rounded-lg bg-page/60" @if($ver->is_baseline) open @endif>
                            <summary class="px-3 py-2 cursor-pointer select-none font-bold text-[11px] text-accent hover:text-logo-blue flex items-center justify-between list-none">
                                <span>Lihat Rincian Snapshot Milestone &amp; Task ({{ count($msSnapshot) }} Milestone)</span>
                                <span class="text-[10px] text-slate-400 group-open:rotate-180 transition-transform">&#9660;</span>
                            </summary>
                            <div class="px-3 pb-3 pt-1 space-y-2.5 border-t border-slate-200/60">
                                @foreach($msSnapshot as $bm)
                                    <div class="bg-surface rounded-md border border-slate-200/80 p-2.5 space-y-1.5">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                            <strong class="text-xs text-logo-blue">{{ $bm['title'] ?? 'Milestone' }}</strong>
                                            <span class="text-[10px] text-slate-500 font-medium">
                                                {{ !empty($bm['start_date']) ? \Carbon\Carbon::parse($bm['start_date'])->translatedFormat('d M Y') : '-' }}
                                                &ndash;
                                                {{ !empty($bm['end_date']) ? \Carbon\Carbon::parse($bm['end_date'])->translatedFormat('d M Y') : '-' }}
                                                @if(isset($bm['progress']))
                                                    &bull; Progres: <strong class="text-text-main">{{ $bm['progress'] }}%</strong>
                                                @endif
                                            </span>
                                        </div>

                                        @if(!empty($bm['tasks']) && is_array($bm['tasks']))
                                            <div class="pl-3 border-l-2 border-slate-200 space-y-1 mt-1">
                                                @foreach($bm['tasks'] as $bt)
                                                    @php
                                                        $assigneeName = !empty($bt['assigned_to']) ? ($snapshotUserNames[$bt['assigned_to']] ?? 'Tim') : 'Belum Ditugaskan';
                                                        $tStatus = $bt['status'] ?? 'todo';
                                                    @endphp
                                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-[11px] py-0.5">
                                                        <div class="flex items-center gap-1.5 min-w-0">
                                                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold uppercase shrink-0
                                                                @if($tStatus === 'done') bg-emerald-100 text-emerald-800
                                                                @elseif($tStatus === 'in_progress') bg-blue-100 text-accent
                                                                @else bg-slate-100 text-slate-600 @endif">
                                                                {{ str_replace('_', ' ', $tStatus) }}
                                                            </span>
                                                            <span class="font-medium text-text-main truncate">{{ $bt['title'] ?? 'Task' }}</span>
                                                        </div>
                                                        <span class="text-[10px] text-slate-400 shrink-0">
                                                            {{ $assigneeName }}
                                                            @if(!empty($bt['start_date']) || !empty($bt['end_date']))
                                                                &bull;
                                                                {{ !empty($bt['start_date']) ? \Carbon\Carbon::parse($bt['start_date'])->translatedFormat('d M') : '-' }}
                                                                &ndash;
                                                                {{ !empty($bt['end_date']) ? \Carbon\Carbon::parse($bt['end_date'])->translatedFormat('d M Y') : '-' }}
                                                            @endif
                                                        </span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="text-[10px] text-slate-400 italic">Belum ada task pada milestone ini saat snapshot diambil.</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    @else
                        <p class="text-[11px] text-slate-400 italic">Snapshot tidak memiliki item milestone saat versi ini disimpan.</p>
                    @endif
                </div>
            @empty
                <div class="p-8 text-center bg-surface rounded-xl border border-dashed border-slate-300 text-slate-500">
                    <p class="font-bold text-xs text-text-main">Belum ada riwayat baseline atau snapshot jadwal.</p>
                    <p class="text-[11px] mt-1">Riwayat akan tercatat otomatis saat Baseline V1 dikunci, saat pengajuan perubahan jadwal ke PO, maupun saat PO menyetujui perubahan.</p>
                </div>
            @endforelse
        </div>

        <!-- Modal Footer -->
        <div class="p-4 border-t border-slate-200 bg-surface flex justify-end">
            <button type="button" onclick="document.getElementById('baseline-history-modal').classList.add('hidden')"
                class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition">
                Tutup
            </button>
        </div>
    </div>
</div>
<script>
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.getElementById('baseline-history-modal')?.classList.add('hidden');
        }
    });
</script>
