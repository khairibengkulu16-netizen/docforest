@extends('layouts.app')

@section('content')
<!-- Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-900">Persetujuan Dokumen & Permintaan Akses</h1>
    <p class="text-gray-600 mt-2">Kelola persetujuan dokumen dan permintaan akses dari pengguna</p>
</div>

<!-- Statistics -->
<div class="grid grid-cols-2 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-amber-100 rounded-lg">
                <svg class="h-6 w-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4v.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <span class="text-xs font-semibold text-amber-600 bg-amber-50 px-3 py-1 rounded-full badge-pulse">Pending</span>
        </div>
        <h3 class="text-gray-600 text-sm font-medium mb-1">Menunggu Persetujuan</h3>
        <p class="text-3xl font-bold text-gray-900">{{ $pendingApprovals->count() }}</p>
    </div>

    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-emerald-100 rounded-lg">
                <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full">Disetujui</span>
        </div>
        <h3 class="text-gray-600 text-sm font-medium mb-1">Sudah Disetujui</h3>
        <p class="text-3xl font-bold text-gray-900">{{ $approvedApprovals->count() }}</p>
    </div>

    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-red-100 rounded-lg">
                <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>
            <span class="text-xs font-semibold text-red-600 bg-red-50 px-3 py-1 rounded-full">Ditolak</span>
        </div>
        <h3 class="text-gray-600 text-sm font-medium mb-1">Ditolak</h3>
        <p class="text-3xl font-bold text-gray-900">{{ $rejectedApprovals->count() }}</p>
    </div>
</div>

<!-- Tabs -->
<div x-data="{ tab: 'pending' }" class="space-y-6">
    <!-- Tab Navigation -->
    <div class="flex space-x-2 border-b border-gray-200">
        <button 
            @click="tab = 'pending'" 
            :class="tab === 'pending' ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-600 hover:text-gray-900 hover:border-gray-300'" 
            class="px-4 py-3 font-medium text-sm border-b-2 transition-colors"
        >
            <span class="flex items-center space-x-2">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4v.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Pending ({{ $pendingApprovals->count() }})</span>
            </span>
        </button>
        <button 
            @click="tab = 'approved'" 
            :class="tab === 'approved' ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-600 hover:text-gray-900 hover:border-gray-300'" 
            class="px-4 py-3 font-medium text-sm border-b-2 transition-colors"
        >
            <span class="flex items-center space-x-2">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Disetujui ({{ $approvedApprovals->count() }})</span>
            </span>
        </button>
        <button 
            @click="tab = 'rejected'" 
            :class="tab === 'rejected' ? 'border-emerald-600 text-emerald-600' : 'border-transparent text-gray-600 hover:text-gray-900 hover:border-gray-300'" 
            class="px-4 py-3 font-medium text-sm border-b-2 transition-colors"
        >
            <span class="flex items-center space-x-2">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
                <span>Ditolak ({{ $rejectedApprovals->count() }})</span>
            </span>
        </button>
    </div>

    <!-- Pending Tab -->
    <div x-show="tab === 'pending'" class="animate-fade-in space-y-4">
        @if($pendingApprovals->count() > 0)
            @foreach($pendingApprovals as $approval)
                <div class="bg-white rounded-xl border border-amber-200 overflow-hidden hover:shadow-md transition-all">
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                            <!-- Document Info -->
                            <div class="md:col-span-2">
                                <h3 class="font-bold text-gray-900 mb-2 text-lg">{{ $approval->document->title }}</h3>
                                <p class="text-sm text-gray-600 mb-3">{{ $approval->document->description ?? 'Tanpa deskripsi' }}</p>
                                <div class="flex items-center space-x-2 text-xs text-gray-500 mb-2">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <span><strong>Uploader:</strong> {{ $approval->document->uploader->name }}</span>
                                </div>
                                <div class="flex items-center space-x-2 text-xs text-gray-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                    </svg>
                                    <span><strong>Diupload:</strong> {{ $approval->document->created_at->format('d M Y H:i') }}</span>
                                </div>
                            </div>

                            <!-- Requester Info -->
                            <div>
                                <p class="text-xs text-gray-500 font-semibold mb-2">PERMINTAAN DARI</p>
                                <div class="flex items-center space-x-3 mb-4">
                                    <img class="h-10 w-10 rounded-full" src="{{ 'https://ui-avatars.com/api/?name='.urlencode($approval->requester->name).'&background=4f46e5&color=fff' }}" alt="{{ $approval->requester->name }}">
                                    <div>
                                        <p class="font-medium text-gray-900 text-sm">{{ $approval->requester->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $approval->requester->email }}</p>
                                    </div>
                                </div>
                                <p class="text-xs text-gray-500">Diminta {{ $approval->created_at->diffForHumans() }}</p>
                            </div>

                            <!-- Actions -->
                            <div class="flex flex-col justify-center space-y-3">
                                <form method="POST" action="{{ route('permission_requests.approve', $approval->id) }}">
                                    @csrf
                                    <button type="submit" class="w-full inline-flex items-center justify-center space-x-2 px-4 py-3 bg-emerald-100 text-emerald-700 hover:bg-emerald-200 rounded-lg transition-colors font-medium">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span>Setujui</span>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('permission_requests.reject', $approval->id) }}">
                                    @csrf
                                    <button type="submit" class="w-full inline-flex items-center justify-center space-x-2 px-4 py-3 bg-red-100 text-red-700 hover:bg-red-200 rounded-lg transition-colors font-medium">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                        <span>Tolak</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        @else
            <div class="text-center py-12 bg-white rounded-xl border border-gray-100">
                <svg class="mx-auto h-12 w-12 text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h3 class="text-lg font-semibold text-gray-900 mb-1">Tidak Ada Permintaan Pending</h3>
                <p class="text-gray-600">Semua permintaan akses telah diproses.</p>
            </div>
        @endif
    </div>

    <!-- Approved Tab -->
    <div x-show="tab === 'approved'" class="animate-fade-in space-y-4">
        @if($approvedApprovals->count() > 0)
            <div class="overflow-x-auto rounded-xl border border-gray-100 shadow-sm">
                <table class="w-full divide-y divide-gray-200">
                    <thead class="bg-gradient-to-r from-emerald-50 to-green-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Dokumen</th>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Diminta oleh</th>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Disetujui</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($approvedApprovals as $approval)
                            <tr class="hover:bg-emerald-50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-3">
                                        <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <p class="font-medium text-gray-900">{{ $approval->document->title }}</p>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-sm text-gray-600">{{ $approval->requester->name }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-sm text-gray-600">{{ $approval->updated_at->format('d M Y') }}</p>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-12 bg-white rounded-xl border border-gray-100">
                <p class="text-gray-600">Tidak ada permintaan yang disetujui.</p>
            </div>
        @endif
    </div>

    <!-- Rejected Tab -->
    <div x-show="tab === 'rejected'" class="animate-fade-in space-y-4">
        @if($rejectedApprovals->count() > 0)
            <div class="overflow-x-auto rounded-xl border border-gray-100 shadow-sm">
                <table class="w-full divide-y divide-gray-200">
                    <thead class="bg-gradient-to-r from-red-50 to-rose-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Dokumen</th>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Diminta oleh</th>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Ditolak</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($rejectedApprovals as $approval)
                            <tr class="hover:bg-red-50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-3">
                                        <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <p class="font-medium text-gray-900">{{ $approval->document->title }}</p>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-sm text-gray-600">{{ $approval->requester->name }}</p>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-sm text-gray-600">{{ $approval->updated_at->format('d M Y') }}</p>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-12 bg-white rounded-xl border border-gray-100">
                <p class="text-gray-600">Tidak ada permintaan yang ditolak.</p>
            </div>
        @endif
    </div>
</div>
@endsection
