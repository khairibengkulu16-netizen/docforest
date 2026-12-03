@extends('layouts.app')

@section('content')
<!-- Header Section -->
<div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between">
    <div>
        <h1 class="text-3xl font-bold text-gray-900">Dokumen Instansi</h1>
        <p class="text-gray-600 mt-1">Lihat dan kelola semua dokumen dari instansi</p>
    </div>
</div>

<!-- Stats Bar -->
<div class="mb-6 grid grid-cols-2 sm:grid-cols-4 gap-4">
    <div class="bg-white rounded-lg p-4 border border-gray-100 shadow-sm">
        <p class="text-gray-600 text-sm font-medium">Total Dokumen</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ $documents->count() }}</p>
    </div>
    <div class="bg-white rounded-lg p-4 border border-gray-100 shadow-sm">
        <p class="text-gray-600 text-sm font-medium">Dokumen Umum</p>
        <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $documents->where('status', 'umum')->count() }}</p>
    </div>
    <div class="bg-white rounded-lg p-4 border border-gray-100 shadow-sm">
        <p class="text-gray-600 text-sm font-medium">Unggahan Saya</p>
        <p class="text-2xl font-bold text-amber-600 mt-1">{{ $documents->where('uploader_id', auth()->id())->count() }}</p>
    </div>
    <div class="bg-white rounded-lg p-4 border border-gray-100 shadow-sm">
        <p class="text-gray-600 text-sm font-medium">Dokumen Rahasia</p>
        <p class="text-2xl font-bold text-red-600 mt-1">{{ $documents->where('status', 'rahasia')->count() }}</p>
    </div>
</div>

@if($documents->count() > 0)
    <!-- Documents Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($documents as $doc)
            <div class="group bg-white rounded-lg border border-gray-100 shadow-sm hover:shadow-md transition-all duration-300 overflow-hidden">
                <!-- Document Header with Status Badge -->
                <div class="relative h-32 bg-gradient-to-br from-emerald-50 to-emerald-50 border-b border-gray-100 p-4 flex items-end">
                    <div class="flex-1">
                        <h3 class="text-lg font-bold text-gray-900 line-clamp-2">{{ $doc->title }}</h3>
                    </div>
                    <!-- Status Badge -->
                    <div class="ml-2">
                        @if($doc->status === 'umum')
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                                <svg class="h-3 w-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/>
                                </svg>
                                Publik
                            </span>
                        @elseif($doc->status === 'terbatas')
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                <svg class="h-3 w-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z"/>
                                </svg>
                                Terbatas
                            </span>
                        @else
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                <svg class="h-3 w-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z"/>
                                </svg>
                                Rahasia
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Document Info -->
                <div class="p-4">
                    <!-- Uploader Info -->
                    <div class="flex items-center space-x-3 mb-4 pb-4 border-b border-gray-100">
                        <div class="h-10 w-10 rounded-full bg-gradient-to-br from-emerald-500 to-emerald-600 flex items-center justify-center text-white font-bold text-sm">
                            {{ substr($doc->uploader->name ?? 'N', 0, 1) }}
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-gray-900">{{ $doc->uploader->name ?? 'Unknown' }}</p>
                            <p class="text-xs text-gray-500">{{ $doc->created_at->diffForHumans() }}</p>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center space-x-2">
                        <a href="{{ route('documents.show', $doc) }}" class="flex-1 inline-flex items-center justify-center px-4 py-2 bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 transition-colors text-sm font-medium">
                            <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            Lihat
                        </a>

                        @php
                            // umum, milik sendiri, admin, atau punya izin disetujui yang belum dipakai -> boleh unduh
                            $myReq = $doc->permissionRequests->where('requester_id', auth()->id())->sortByDesc('id');
                            $canDownload = $doc->status !== 'rahasia' || auth()->id() === $doc->uploader_id || auth()->user()->role === 'admin'
                                || $myReq->where('status', 'approved')->where('used', false)->isNotEmpty();
                            $pending = $myReq->where('status', 'pending')->isNotEmpty();
                            $usedBefore = $myReq->where('status', 'approved')->where('used', true)->isNotEmpty();
                        @endphp
                        @if(!$canDownload && $pending)
                            <span class="flex-1 inline-flex items-center justify-center px-4 py-2 rounded-lg text-sm font-medium bg-amber-50 text-amber-700 cursor-default" title="Permintaan akses sedang menunggu persetujuan pengunggah">Menunggu persetujuan</span>
                        @elseif(!$canDownload)
                            <form method="POST" action="{{ route('permission_requests.store') }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="document_id" value="{{ $doc->id }}" />
                                <button type="submit" class="w-full inline-flex items-center justify-center px-4 py-2 bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 transition-colors text-sm font-medium">
                                    <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                    {{ $usedBefore ? 'Minta Lagi' : 'Minta Akses' }}
                                </button>
                            </form>
                        @else
                            <a href="{{ route('documents.download', $doc) }}" class="flex-1 inline-flex items-center justify-center px-4 py-2 bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 transition-colors text-sm font-medium">
                                <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                </svg>
                                Unduh
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@else
    <!-- Empty State -->
    <div class="bg-white rounded-lg border border-dashed border-gray-300 p-12 text-center">
        <svg class="h-16 w-16 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        <h3 class="text-lg font-semibold text-gray-900 mb-2">Tidak Ada Dokumen</h3>
        <p class="text-gray-600">Belum ada dokumen instansi yang tersedia saat ini.</p>
    </div>
@endif
@endsection
