@extends('layouts.app')

@section('page_title', 'Audit Log Sistem')

@section('content')
<div class="space-y-6">
    <div class="bg-surface p-6 rounded-xl border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-extrabold text-logo-blue">Rekam Jejak & Audit Log Sistem</h2>
            <p class="text-xs text-slate-500 mt-0.5">Mencatat riwayat login, pengajuan dokumen, perubahan jadwal/dana, dan persetujuan.</p>
        </div>

        <form method="GET" action="{{ route('audit_logs.index') }}" class="flex items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari aksi log..." class="px-3 py-1.5 rounded-md border text-xs focus:border-accent outline-none">
            <button type="submit" class="px-3.5 py-1.5 bg-logo-blue hover:bg-logo-blue-hover text-white rounded-md text-xs font-bold transition">Cari</button>
        </form>
    </div>

    <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-page border-b border-slate-200 text-slate-600 uppercase font-extrabold text-[11px]">
                    <tr>
                        <th class="p-3.5">Waktu</th>
                        <th class="p-3.5">Pengguna</th>
                        <th class="p-3.5">Aksi / Aktivitas</th>
                        <th class="p-3.5">Model Terkait</th>
                        <th class="p-3.5">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="p-3.5 text-slate-400 whitespace-nowrap">
                                {{ $log->created_at->translatedFormat('d M Y, H:i:s') }}
                            </td>
                            <td class="p-3.5 font-bold text-text-main">
                                {{ $log->user ? $log->user->name : 'Sistem Otomatis' }}
                            </td>
                            <td class="p-3.5 text-slate-700 leading-relaxed">
                                {{ $log->action }}
                            </td>
                            <td class="p-3.5 font-mono text-[11px] text-slate-500">
                                {{ class_basename($log->model_type ?? '-') }} #{{ $log->model_id ?? '-' }}
                            </td>
                            <td class="p-3.5 text-slate-400 font-mono text-[11px]">
                                {{ $log->ip_address ?? '127.0.0.1' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-slate-400">Tidak ada log aktivitas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
