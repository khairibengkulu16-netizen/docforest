@extends('layouts.app')

@section('content')
<!-- Header -->
<div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between">
    <div>
        <h1 class="text-3xl font-bold text-gray-900">Notifikasi</h1>
        <p class="text-gray-600 mt-1">Pantau semua aktivitas dan permintaan akses dokumen Anda</p>
    </div>
    @if($notes->where('is_read', false)->count() > 0)
        <form method="POST" action="{{ route('notifications.mark_all_read') }}" class="mt-4 md:mt-0">
            @csrf
            <button type="submit" class="inline-flex items-center space-x-2 px-4 py-2 text-sm font-medium text-emerald-600 hover:text-emerald-700 hover:bg-emerald-50 rounded-lg transition-colors">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Tandai Semua Sudah Dibaca</span>
            </button>
        </form>
    @endif
</div>

<!-- Filters & Stats -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-lg p-4 border border-gray-100 shadow-sm">
        <p class="text-gray-600 text-sm font-medium">Total Notifikasi</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ $notes->count() }}</p>
    </div>
    <div class="bg-white rounded-lg p-4 border border-gray-100 shadow-sm">
        <p class="text-gray-600 text-sm font-medium">Belum Dibaca</p>
        <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $notes->where('is_read', false)->count() }}</p>
    </div>
    <div class="bg-white rounded-lg p-4 border border-gray-100 shadow-sm">
        <p class="text-gray-600 text-sm font-medium">Pending Approval</p>
        <p class="text-2xl font-bold text-amber-600 mt-1">{{ $notes->whereNotNull('permission_request_id')->filter(fn($n) => $n->permissionRequest?->status === 'pending' && $n->permissionRequest?->document?->uploader_id === auth()->id())->unique('permission_request_id')->count() }}</p>
    </div>
</div>

@if($notes->count() > 0)
    <!-- Notifications List -->
    <div class="space-y-4">
        @foreach($notes->sortByDesc('created_at') as $notification)
            @php 
                $pr = $notification->permissionRequest;
                $canAct = auth()->user() && (auth()->user()->role === 'admin' || auth()->id() === ($pr->document->uploader_id ?? null));
            @endphp

            <div :class="!{{ $notification->is_read ? 'true' : 'false' }} && 'bg-emerald-50 border-emerald-200'" class="bg-white border border-gray-100 rounded-xl p-6 hover:shadow-md transition-all {{ !$notification->is_read ? 'ring-1 ring-emerald-200' : '' }}">
                <div class="flex items-start space-x-4">
                    <!-- Icon -->
                    <div class="flex-shrink-0">
                        @if($pr && $pr->status === 'pending')
                            <div class="p-3 bg-amber-100 rounded-lg">
                                <svg class="h-6 w-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4v.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        @elseif($pr && $pr->status === 'approved')
                            <div class="p-3 bg-emerald-100 rounded-lg">
                                <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        @elseif($pr && $pr->status === 'rejected')
                            <div class="p-3 bg-red-100 rounded-lg">
                                <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l-2-2m0 0l-2-2m2 2l2-2m-2 2l-2 2m2-2l2 2" />
                                </svg>
                            </div>
                        @else
                            <div class="p-3 bg-blue-100 rounded-lg">
                                <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                            </div>
                        @endif
                    </div>

                    <!-- Content -->
                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-900">
                                    {{ $notification->message }}
                                </p>
                                @if($pr)
                                    <p class="text-sm text-gray-600 mt-1">
                                        Dokumen: <span class="font-semibold text-emerald-600">{{ $pr->document->title }}</span>
                                    </p>
                                    <p class="text-sm text-gray-600">
                                        Diminta oleh: <span class="font-medium">{{ $pr->requester->name }}</span>
                                    </p>
                                @endif
                                <p class="text-xs text-gray-500 mt-2">
                                    {{ $notification->created_at->diffForHumans() }}
                                </p>
                            </div>
                            <!-- Status Badge -->
                            <div class="ml-4 flex-shrink-0">
                                @if($pr)
                                    @if($pr->status === 'pending')
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-amber-100 text-amber-700 badge-pulse">
                                            Menunggu
                                        </span>
                                    @elseif($pr->status === 'approved')
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-emerald-100 text-emerald-700">
                                            Disetujui
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-700">
                                            Ditolak
                                        </span>
                                    @endif
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-700">
                                        Informasi
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Actions (for pending permission requests) -->
                        @if($pr && $pr->status === 'pending' && $canAct)
                            <div class="mt-4 flex items-center space-x-3">
                                <form method="POST" action="{{ route('permission_requests.approve', $pr->id) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center space-x-1 px-4 py-2 bg-emerald-100 text-emerald-700 hover:bg-emerald-200 rounded-lg transition-colors text-sm font-medium">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Setujui</span>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('permission_requests.reject', $pr->id) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center space-x-1 px-4 py-2 bg-red-100 text-red-700 hover:bg-red-200 rounded-lg transition-colors text-sm font-medium">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                        <span>Tolak</span>
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>

                    <!-- Mark as read button -->
                    @if(!$notification->is_read)
                        <button 
                            x-data="{ marking: false }"
                            @click="marking = true; fetch('{{ route('notifications.mark_read', $notification->id) }}', {method: 'POST', headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json'}}).then(r => { marking = false; if (r.ok) location.reload(); })"
                            class="flex-shrink-0 text-gray-400 hover:text-emerald-600 transition-colors"
                            title="Tandai sebagai sudah dibaca"
                        >
                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/>
                            </svg>
                        </button>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
@else
    <!-- Empty State -->
    <div class="text-center py-16 bg-white rounded-xl border border-gray-100">
        <svg class="mx-auto h-16 w-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        <h3 class="text-lg font-semibold text-gray-900 mb-2">Tidak Ada Notifikasi</h3>
        <p class="text-gray-600 mb-6">Semua notifikasi Anda sudah selesai dibaca atau belum ada aktivitas.</p>
        <a href="{{ route('home') }}" class="inline-flex items-center space-x-2 px-6 py-3 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors font-medium">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-3m0 0l7-4 7 4M5 9v10a1 1 0 001 1h12a1 1 0 001-1V9m-9 16l-7-4m0 0V5m7 4l7-4" />
            </svg>
            <span>Kembali ke Beranda</span>
        </a>
    </div>
@endif
@endsection
