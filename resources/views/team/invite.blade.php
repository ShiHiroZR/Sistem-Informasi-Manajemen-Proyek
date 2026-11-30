@extends('layouts.app')

@section('page_title', 'Undangan Bergabung Proyek & Kontrak Kerja')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="bg-surface rounded-xl border border-slate-200/80 p-8 shadow-xs">
        <div class="border-b border-slate-100 pb-4 mb-6">
            <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-primary/10 text-primary">
                Peran Ditugaskan: {{ $teamMember->role_in_project }}
            </span>
            <h2 class="text-xl font-black text-logo-blue mt-2">Undangan Tim Pengembang & Kontrak Kerja</h2>
            <p class="text-xs text-slate-500 mt-1">Anda diundang untuk bergabung dalam tim pengembangan proyek di bawah ini.</p>
        </div>

        <div class="space-y-4 text-xs">
            <div class="bg-page p-4 rounded-lg border border-slate-200/60 space-y-2">
                <div>
                    <span class="text-slate-400 block text-[11px]">Nama Proyek:</span>
                    <strong class="text-sm font-extrabold text-logo-blue">{{ $teamMember->project->title }}</strong>
                </div>
                <div>
                    <span class="text-slate-400 block text-[11px]">Deskripsi Proyek:</span>
                    <p class="text-text-main mt-0.5 leading-relaxed">{{ $teamMember->project->description }}</p>
                </div>
                <div class="grid grid-cols-2 gap-4 pt-2 border-t border-slate-200/80">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Project Manager:</span>
                        <strong class="text-text-main font-bold">{{ $teamMember->project->pm->name }}</strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Project Owner:</span>
                        <strong class="text-text-main font-bold">{{ $teamMember->project->po->name }}</strong>
                    </div>
                </div>
            </div>

            <!-- DOKUMEN KONTRAK KERJA -->
            <div class="p-4 rounded-lg border border-blue-200 bg-blue-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h4 class="font-bold text-xs text-logo-blue">Berkas Perjanjian Kontrak Kerja Tim</h4>
                    <p class="text-[11px] text-slate-600 mt-0.5">Silakan unduh dan pelajari hak, kewajiban, serta komitmen pengerjaan proyek:</p>
                </div>
                @if($teamMember->contract_url)
                    <a href="{{ $teamMember->contract_url }}" target="_blank" class="px-3.5 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh Berkas Kontrak</span>
                    </a>
                @endif
            </div>

            <!-- STATUS RESPON SAAT INI -->
            <div class="py-2 flex items-center justify-between">
                <span class="text-slate-500 font-semibold">Status Respons Anda Saat Ini:</span>
                <span class="px-3 py-1 text-xs font-bold rounded-md border
                    @if($teamMember->status === 'accepted') bg-emerald-50 text-emerald-700 border-emerald-300
                    @elseif($teamMember->status === 'rejected') bg-rose-50 text-rose-700 border-rose-200
                    @else bg-orange-50 text-brand-orange border-orange-200 @endif">
                    {{ $teamMember->status === 'accepted' ? 'Diterima & Kontrak Disahkan' : ($teamMember->status === 'rejected' ? 'Ditolak' : 'Menunggu Respons Anda') }}
                </span>
            </div>

            <!-- FORM TERIMA ATAU TOLAK KONTRAK -->
            @php
                $isProjectTeamFull = $teamMember->project->isTeamFull();
                $maxTeamSize = $teamMember->project->maxTeamSize();
                $acceptedTeamCount = $teamMember->project->acceptedTeamCount();
            @endphp
            @if($teamMember->status === 'invited' && Auth::id() === $teamMember->user_id)
                @if($isProjectTeamFull)
                    <div class="p-4 rounded-lg border border-rose-200 bg-rose-50 text-xs text-rose-900 space-y-2">
                        <p class="font-bold">Kuota Anggota Tim Proyek Sudah Penuh ({{ $acceptedTeamCount }}/{{ $maxTeamSize }} Orang)</p>
                        <p class="text-[11px] text-rose-800">
                            Anggota lain telah menyetujui undangan lebih dulu sehingga seluruh slot tim pada proyek ini telah terpenuhi. Anda tidak dapat lagi bergabung ke proyek ini.
                        </p>
                        <form method="POST" action="{{ route('team.respond', $teamMember) }}" class="pt-1">
                            @csrf
                            <input type="hidden" name="response" value="rejected">
                            <button type="submit" class="px-4 py-2 rounded-md bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs transition">
                                Tutup Undangan Ini
                            </button>
                        </form>
                    </div>
                @else
                    <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                        <form method="POST" action="{{ route('team.respond', $teamMember) }}" class="inline">
                            @csrf
                            <input type="hidden" name="response" value="rejected">
                            <button type="submit" onclick="return confirm('Apakah Anda yakin ingin menolak undangan bergabung ke tim proyek ini?')"
                                class="px-4 py-2.5 rounded-md border border-rose-300 text-rose-700 hover:bg-rose-50 font-bold text-xs transition">
                                ✕ Tolak Undangan
                            </button>
                        </form>

                        <form method="POST" action="{{ route('team.respond', $teamMember) }}" class="inline">
                            @csrf
                            <input type="hidden" name="response" value="accepted">
                            <button type="submit"
                                class="px-5 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-1.5">
                                <span>✓ Terima Undangan & Setujui Kontrak</span>
                                <span>&rarr;</span>
                            </button>
                        </form>
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
