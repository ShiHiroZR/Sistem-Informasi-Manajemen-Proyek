@extends('layouts.app')

@section('page_title', 'Inbox Notifikasi')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-surface p-6 rounded-xl border border-slate-200/80 shadow-xs">
        <div>
            <h2 class="text-base font-extrabold text-logo-blue">Pemberitahuan Sistem (In-app Notifications)</h2>
            <p class="text-xs text-slate-500 mt-0.5">Notifikasi terkait tender, pengajuan dokumen, perubahan jadwal, dan tugas Anda.</p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            @if($notifications->total() > 0)
                <form method="POST" action="{{ route('notifications.read_all') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 rounded-md border border-slate-300 hover:bg-slate-50 text-slate-700 font-bold text-xs transition">
                        Tandai Semua Dibaca
                    </button>
                </form>

                <form method="POST" action="{{ route('notifications.clear_all') }}" onsubmit="return confirm('Apakah Anda yakin ingin membersihkan/menghapus semua notifikasi?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-3 py-1.5 rounded-md bg-rose-50 border border-rose-200 hover:bg-rose-100 text-rose-700 font-bold text-xs transition flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        <span>Bersihkan Semua</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="bg-surface rounded-xl border border-slate-200/80 shadow-xs overflow-hidden divide-y divide-slate-100">
        @forelse($notifications as $notif)
            <div class="p-4 hover:bg-slate-50 transition flex items-start justify-between gap-4 {{ !$notif->is_read ? 'bg-blue-50/20' : '' }}">
                <div class="space-y-1 flex-1">
                    <div class="flex items-center gap-2">
                        @if(!$notif->is_read)
                            <span class="w-2 h-2 rounded-full bg-brand-orange shrink-0"></span>
                        @endif
                        <h4 class="text-xs font-bold text-text-main">{{ $notif->title }}</h4>
                        <span class="text-[10px] text-slate-400 shrink-0">• {{ $notif->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="text-xs text-slate-600 pl-4 leading-relaxed">{{ $notif->message }}</p>
                </div>

                <div class="shrink-0 flex items-center gap-2">
                    @if($notif->link)
                        <a href="{{ $notif->link }}" class="px-3 py-1 rounded-md border border-accent text-accent hover:bg-accent hover:text-white font-bold text-xs transition flex items-center gap-1">
                            <span>Buka</span>
                            <span>&rarr;</span>
                        </a>
                    @endif
                    @if(!$notif->is_read)
                        <form method="POST" action="{{ route('notifications.read', $notif) }}">
                            @csrf
                            <button type="submit" class="px-2 py-1 text-[11px] text-slate-500 hover:text-slate-800 font-medium rounded hover:bg-slate-100 transition">
                                Tandai dibaca
                            </button>
                        </form>
                    @endif

                    <!-- Tombol Hapus Satuan -->
                    <form method="POST" action="{{ route('notifications.destroy', $notif) }}" onsubmit="return confirm('Hapus notifikasi ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Hapus notifikasi">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <x-empty-state icon="bell" title="Inbox notifikasi kosong" description="Belum ada pemberitahuan sistem terkait tender, dokumen, atau task Anda." />
        @endforelse
    </div>

    <div>
        {{ $notifications->links() }}
    </div>
</div>
@endsection
