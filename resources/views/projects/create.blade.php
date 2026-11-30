@extends('layouts.app')

@section('page_title', 'Buat Proyek Baru')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="bg-surface p-8 rounded-xl border border-slate-200/80 shadow-xs">
        <div class="border-b border-slate-100 pb-4 mb-6">
            <h2 class="text-xl font-extrabold text-logo-blue">Form Pengadaan Proyek Baru (Fase 1: Bidding)</h2>
            <p class="text-xs text-slate-500 mt-1">Sebagai Product Owner, buat proyek baru, tentukan spesifikasi kebutuhan, anggaran, dan buka tender proposal untuk user/calon Project Manager.</p>
        </div>

        <form method="POST" action="{{ route('projects.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-text-main mb-1.5">Judul Proyek <span class="text-rose-500">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" required
                    class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none"
                    placeholder="Contoh: Sistem Informasi Manajemen Proyek">
            </div>

            <div>
                <label class="block text-xs font-semibold text-text-main mb-1.5">Deskripsi Singkat Proyek <span class="text-rose-500">*</span></label>
                <textarea name="description" rows="3" required
                    class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none leading-relaxed"
                    placeholder="Jelaskan latar belakang dan tujuan utama dibangunnya sistem ini...">{{ old('description') }}</textarea>
            </div>

            <div>
                <label class="block text-xs font-semibold text-text-main mb-1.5">Spesifikasi Kebutuhan & Fitur Utama (Requirements)</label>
                <textarea name="requirements" rows="4"
                    class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none font-mono text-xs leading-relaxed"
                    placeholder="- Modul Otentikasi & Autorisasi Role Pengguna&#10;- Manajemen Bidding & Approval Dokumen&#10;- Papan Penjadwalan WBS / Kanban Board">{{ old('requirements') }}</textarea>
                <p class="text-[11px] text-slate-400 mt-1">Gunakan poin per baris untuk mempermudah calon PM menyusun proposal.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-text-main mb-1.5">Batas Akhir Proyek Harus Selesai (Target Selesai) <span class="text-rose-500">*</span></label>
                    <input type="date" name="target_end_date" value="{{ old('target_end_date') }}" required
                        class="w-full px-3.5 py-2.5 rounded-md border border-slate-300 text-sm focus:border-accent focus:ring-2 focus:ring-accent/20 outline-none">
                    <p class="text-[11px] text-slate-400 mt-1">Batas waktu maksimal proyek harus diselesaikan oleh PM terpilih.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-text-main mb-1.5">Batas Waktu Pengajuan Bidding Proposal</label>
                    <input type="datetime-local" name="bidding_deadline" value="{{ old('bidding_deadline') }}"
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
                            Unggah Template Proposal Khusus (DOCX/PDF)
                            <span class="text-accent font-semibold">(Wewenang PO)</span>
                        </label>
                        <input type="file" name="proposal_template_file" accept=".pdf,.doc,.docx"
                            class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white hover:file:bg-accent-hover">
                        <p class="text-[11px] text-slate-400 mt-1">Sebagai PO, Anda dapat langsung mengunggah file panduan proposal untuk proyek ini.</p>
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Atau Pilih dari Template Tersedia:</label>
                        <select name="template_id" class="w-full px-3 py-2 rounded-md border border-slate-300 text-xs bg-white focus:border-accent outline-none">
                            <option value="">-- Pilih dari Repositori Template --</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}" {{ old('template_id') == $tpl->id ? 'selected' : '' }}>
                                    {{ $tpl->name }} ({{ $tpl->original_name }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="pt-5 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('projects.index') }}" class="px-4 py-2.5 rounded-md border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 transition">
                    Batal
                </a>

                <button type="submit" name="action" value="draft"
                    class="px-4 py-2.5 rounded-md border border-accent text-accent hover:bg-accent/10 font-bold text-xs transition">
                    Simpan Draf Saja
                </button>

                <button type="submit" name="action" value="open_bidding"
                    class="px-5 py-2.5 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition flex items-center gap-2">
                    <span>Simpan & Langsung Buka Bidding</span>
                    <span>&rarr;</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
