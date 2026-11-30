@extends('layouts.app')

@section('page_title', 'Template Dokumen Proyek')

@section('content')
<div class="space-y-6">

    <!-- HEADER & UPLOAD FORM -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-surface p-6 rounded-xl border border-slate-200/80 shadow-xs">
        <div>
            <h2 class="text-base font-extrabold text-logo-blue">Repositori Template Dokumen Resmi</h2>
            <p class="text-xs text-slate-500 mt-0.5">Template dokumen standar untuk Proposal, Project Charter, Kontrak Kerja Tim, dan BAST. Bebas diedit di luar sistem (Word/Docs).</p>
        </div>

        @if(Auth::user()->isSuperAdmin() || Auth::user()->isPO())
            <button onclick="document.getElementById('upload-tpl-modal').classList.toggle('hidden')"
                class="px-4 py-2 rounded-md bg-accent hover:bg-accent-hover text-white font-bold text-xs shadow-xs transition shrink-0 flex items-center gap-1.5">
                <span>+ Unggah Template Baru</span>
                <span>&rarr;</span>
            </button>
        @endif
    </div>

    <!-- MODAL / FORM UNGGAH TEMPLATE BARU -->
    <div id="upload-tpl-modal" class="hidden bg-surface p-6 rounded-xl border border-blue-200 shadow-md">
        <h3 class="font-extrabold text-sm text-logo-blue mb-4">Unggah Template Dokumen Baru</h3>
        
        <form method="POST" action="{{ route('templates.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-text-main mb-1">Nama Template <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required placeholder="Contoh: Template Proposal TEFA 2026" class="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-main mb-1">Jenis Dokumen <span class="text-rose-500">*</span></label>
                    <select name="type" required class="w-full px-3 py-2 rounded-md border text-xs bg-white focus:border-accent outline-none">
                        <option value="proposal">Proposal Proyek</option>
                        <option value="charter">Project Charter</option>
                        <option value="kontrak">Kontrak Kerja Tim</option>
                        <option value="bast">Berita Acara Serah Terima (BAST)</option>
                        <option value="other">Dokumen Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-text-main mb-1">File Berkas (DOCX/PDF) <span class="text-rose-500">*</span></label>
                    <input type="file" name="file" required class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-accent file:text-white">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-text-main mb-1">Deskripsi & Petunjuk Pengisian</label>
                <input type="text" name="description" placeholder="Keterangan singkat bagi pengembang..." class="w-full px-3 py-2 rounded-md border text-xs focus:border-accent outline-none">
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="document.getElementById('upload-tpl-modal').classList.add('hidden')" class="px-3.5 py-1.5 rounded-md border text-xs text-slate-600 hover:bg-slate-50 font-bold">
                    Batal
                </button>
                <button type="submit" class="px-4 py-1.5 rounded-md bg-accent text-white font-bold text-xs hover:bg-accent-hover transition flex items-center gap-1">
                    <span>Simpan Template</span>
                    <span>&rarr;</span>
                </button>
            </div>
        </form>
    </div>

    <!-- DAFTAR TEMPLATE -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse($templates as $tpl)
            <div class="bg-surface rounded-xl border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-md uppercase tracking-wider
                            @if($tpl->type === 'proposal') bg-blue-100 text-accent
                            @elseif($tpl->type === 'charter') bg-primary/10 text-primary
                            @elseif($tpl->type === 'kontrak') bg-orange-100 text-brand-orange
                            @elseif($tpl->type === 'bast') bg-emerald-100 text-emerald-800
                            @else bg-slate-100 text-slate-700 @endif">
                            {{ $tpl->typeLabel() }}
                        </span>
                        <span class="text-[11px] text-slate-400">
                            {{ round(($tpl->file_size ?? 0) / 1024, 1) }} KB
                        </span>
                    </div>

                    <h3 class="font-extrabold text-sm text-logo-blue mb-1">{{ $tpl->name }}</h3>
                    <p class="text-xs text-slate-500 mb-4 line-clamp-2 leading-relaxed">{{ $tpl->description ?? 'Tidak ada petunjuk khusus.' }}</p>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-400 text-[11px]">Oleh: {{ $tpl->uploader ? $tpl->uploader->name : 'Sistem' }}</span>

                    <div class="flex items-center gap-2">
                        @if(Auth::user()->isSuperAdmin() || (Auth::user()->isPO() && $tpl->uploaded_by === Auth::id()))
                            <form method="POST" action="{{ route('templates.destroy', $tpl) }}" onsubmit="return confirm('Hapus template ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:text-rose-800 font-bold text-xs mr-2">
                                    Hapus
                                </button>
                            </form>
                        @endif

                        <a href="{{ route('templates.download', $tpl) }}" class="px-3 py-1.5 rounded-md border border-accent text-accent hover:bg-accent hover:text-white font-bold text-xs transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Unduh File</span>
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-2 p-12 text-center bg-surface rounded-xl border border-slate-200/80 text-slate-400 text-xs">
                Belum ada template dokumen yang diunggah.
            </div>
        @endforelse
    </div>

    <div>
        {{ $templates->links() }}
    </div>
</div>
@endsection
