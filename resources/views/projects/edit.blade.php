@extends('layouts.app')

@section('page_title', 'Edit Draf Proyek: ' . $project->title)

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="bg-surface p-8 rounded-xl border border-slate-200/80 shadow-xs">
        <div class="border-b border-slate-100 pb-4 mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 text-[11px] font-bold rounded-md bg-slate-100 text-slate-700 border border-slate-200">
                        Status: Draf Proyek
                    </span>
                    <span class="text-xs text-slate-400">ID #{{ $project->id }}</span>
                </div>
                <h2 class="text-xl font-extrabold text-logo-blue">Edit Draf Proyek (Fase 1: Bidding)</h2>
                <p class="text-xs text-slate-500 mt-1">Perbarui rincian kebutuhan, anggaran, durasi, atau template proposal sebelum proyek dibuka untuk umum.</p>
            </div>
            <a href="{{ route('projects.show', $project) }}" class="text-xs font-bold text-accent hover:underline shrink-0">
                &larr; Kembali ke Detail
            </a>
        </div>

        <form method="POST" action="{{ route('projects.update', $project) }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-text-main mb-1.5">Judul Proyek <span class="text-rose-500">*</span></label>
                <input type="text" name="title" value="{{ old('title', $project->title) }}" required
                    class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none"
                    placeholder="Contoh: Sistem Informasi Manajemen Proyek">
            </div>

            <div>
                <label class="block text-xs font-semibold text-text-main mb-1.5">Deskripsi Singkat Proyek <span class="text-rose-500">*</span></label>
                <textarea name="description" rows="3" required
                    class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none leading-relaxed"
                    placeholder="Jelaskan latar belakang dan tujuan utama dibangunnya sistem ini...">{{ old('description', $project->description) }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-text-main mb-1.5">Spesifikasi Kebutuhan & Fitur Utama (Requirements)</label>
                <textarea name="requirements" rows="4"
                    class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none font-mono text-xs leading-relaxed"
                    placeholder="- Modul Otentikasi & Autorisasi Role Pengguna&#10;- Manajemen Bidding & Approval Dokumen&#10;- Papan Penjadwalan WBS / Kanban Board">{{ old('requirements', $project->requirements) }}</textarea>
                <p class="text-[11px] text-slate-400 mt-1">Gunakan poin per baris untuk mempermudah calon PM menyusun proposal.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-text-main mb-1.5">Batas Akhir Proyek Harus Selesai (Target Selesai) <span class="text-rose-500">*</span></label>
                    <input type="date" name="target_end_date" value="{{ old('target_end_date', $project->target_end_date?->format('Y-m-d')) }}" required
                        class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none">
                    <p class="text-[11px] text-slate-400 mt-1">Batas waktu maksimal proyek harus diselesaikan oleh PM terpilih.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text-main mb-1.5">Batas Waktu Pengajuan Bidding Proposal</label>
                    <input type="datetime-local" name="bidding_deadline"
                        value="{{ old('bidding_deadline', $project->bidding_deadline?->format('Y-m-d\TH:i')) }}"
                        class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none">
                    <p class="text-[11px] text-slate-400 mt-1">Batas akhir calon PM dapat mengunggah berkas proposal penawaran.</p>
                </div>
            </div>

            <div class="p-3.5 bg-blue-50/70 border border-blue-200 rounded-lg text-xs text-blue-900 flex items-start gap-2.5">
                <span class="text-base">💡</span>
                <div>
                    <span class="font-bold">Penawaran Anggaran & Durasi Ditentukan Saat Bidding:</span>
                    <p class="text-[11px] text-blue-800 mt-0.5 leading-relaxed">
                        PO tidak perlu menetapkan anggaran dan estimasi durasi hari di awal. Calon Project Manager akan mengajukan usulan anggaran, waktu pengerjaan, dan milestone yang disesuaikan dengan kebutuhan proyek.
                    </p>
                </div>
            </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-text-main mb-1.5">
                            Unggah Template Proposal Baru (DOCX/PDF)
                            <span class="text-accent font-semibold">(Opsional)</span>
                        </label>
                        <input type="file" name="proposal_template_file" accept=".pdf,.doc,.docx"
                            class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white hover:file:bg-accent-hover">
                        @if($project->template)
                            <p class="text-[11px] text-emerald-600 mt-1 font-medium">
                                ✓ Template saat ini: <strong>{{ $project->template->name }}</strong> ({{ $project->template->original_name }})
                            </p>
                        @else
                            <p class="text-[11px] text-slate-400 mt-1">Belum ada template proposal yang dilampirkan.</p>
                        @endif
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Atau Pilih dari Repositori Template:</label>
                        <select name="template_id" class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white focus:border-accent outline-none">
                            <option value="">-- Tetap Gunakan Template Saat Ini / Tidak Ada --</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}" {{ old('template_id', $project->template_id) == $tpl->id ? 'selected' : '' }}>
                                    {{ $tpl->name }} ({{ $tpl->original_name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-slate-100 flex items-center justify-between">
                <div>
                    <!-- Tombol Hapus Draft -->
                    <button type="button"
                        onclick="if(confirm('Hapus draf proyek ini secara permanen?')) { document.getElementById('delete-draft-form').submit(); }"
                        class="px-4 py-2.5 rounded-md bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 font-bold text-xs transition flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Hapus Draf</span>
                    </button>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('projects.show', $project) }}" class="px-4 py-2.5 rounded-md border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 transition">
                        Batal
                    </a>

                    <button type="submit" name="action" value="draft"
                        class="px-4 py-2.5 rounded-md border border-accent text-accent hover:bg-accent/10 font-bold text-xs transition">
                        Simpan Draf Saja
                    </button>

                    <button type="submit" name="action" value="open_bidding"
                        class="px-5 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-2">
                        <span>Simpan & Buka Bidding</span>
                        <span>&rarr;</span>
                    </button>
                </div>
            </div>
        </form>

        <form id="delete-draft-form" method="POST" action="{{ route('projects.destroy', $project) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>
@endsection
