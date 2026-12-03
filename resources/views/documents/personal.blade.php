@extends('layouts.app')

@section('content')
<!-- Header Section -->
<div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between">
    <div>
        <h1 class="text-3xl font-bold text-gray-900">Dokumen Pribadi</h1>
        <p class="text-gray-600 mt-1">Kelola dan lihat semua dokumen yang Anda upload</p>
    </div>
    <a href="{{ route('documents.create') }}" class="mt-4 md:mt-0 inline-flex items-center space-x-2 px-6 py-3 bg-gradient-to-r from-emerald-600 to-emerald-700 text-white rounded-lg hover:from-emerald-700 hover:to-emerald-800 transition-all shadow-md hover:shadow-lg transform hover:scale-105">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        <span class="font-medium">Upload Dokumen Baru</span>
    </a>
</div>

<!-- Stats Bar -->
<div class="mb-6 grid grid-cols-2 sm:grid-cols-3 gap-4">
    <div class="bg-white rounded-lg p-4 border border-gray-100 shadow-sm">
        <p class="text-gray-600 text-sm font-medium">Total Dokumen</p>
        <p class="text-2xl font-bold text-gray-900 mt-1">{{ $documents->count() }}</p>
    </div>
    <div class="bg-white rounded-lg p-4 border border-gray-100 shadow-sm">
        <p class="text-gray-600 text-sm font-medium">Dokumen Umum</p>
        <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $documents->where('status', 'umum')->count() }}</p>
    </div>
    <div class="bg-white rounded-lg p-4 border border-gray-100 shadow-sm">
        <p class="text-gray-600 text-sm font-medium">Dokumen Rahasia</p>
        <p class="text-2xl font-bold text-amber-600 mt-1">{{ $documents->where('status', 'rahasia')->count() }}</p>
    </div>
</div>

@if($documents->count() > 0)
    <!-- Documents Grid / List Toggle -->
    <div x-data="{ viewMode: 'grid' }" class="space-y-6">
        <!-- View Mode Toggle -->
        <div class="flex justify-between items-center">
            <div class="flex items-center space-x-2">
                <button @click="viewMode = 'grid'" :class="viewMode === 'grid' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-700'" class="p-2 rounded-lg transition-colors">
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M3 4a1 1 0 011-1h12a1 1 0 011 1v2a1 1 0 01-1 1H4a1 1 0 01-1-1V4z"/>
                        <path d="M3 10a1 1 0 011-1h12a1 1 0 011 1v6a1 1 0 01-1 1H4a1 1 0 01-1-1v-6z"/>
                    </svg>
                </button>
                <button @click="viewMode = 'list'" :class="viewMode === 'list' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-700'" class="p-2 rounded-lg transition-colors">
                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z"/>
                    </svg>
                </button>
            </div>
            <div class="text-sm text-gray-600">
                Menampilkan <span class="font-bold">{{ $documents->count() }}</span> dokumen
            </div>
        </div>

        <!-- Grid View -->
        <div x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 animate-fade-in">
            @foreach($documents as $doc)
                <div class="bg-white rounded-xl border border-gray-100 overflow-visible hover:shadow-lg transition-all hover:border-emerald-200 group">
                    <!-- Document Header -->
                    <div class="p-5 border-b border-gray-100 bg-gradient-to-r from-emerald-50 to-emerald-50">
                        <div class="flex items-start justify-between mb-2">
                            <div class="flex items-center space-x-2">
                                <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="text-xs font-semibold px-2 py-1 rounded-full" :class="'{{ $doc->status }}' === 'active' ? 'bg-emerald-100 text-emerald-700' : '{{ $doc->status }}' === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-700'">
                                    {{ ucfirst($doc->status) }}
                                </span>
                            </div>
                        </div>
                        <h3 class="font-bold text-gray-900 truncate group-hover:text-emerald-600 transition-colors" title="{{ $doc->title }}">{{ $doc->title }}</h3>
                    </div>

                    <!-- Document Info -->
                    <div class="p-5 space-y-3">
                        <p class="text-sm text-gray-600 line-clamp-2">{{ $doc->description ?? 'Tanpa deskripsi' }}</p>
                        
                        <div class="space-y-2 text-xs text-gray-500">
                            <div class="flex items-center justify-between">
                                <span class="font-medium">Diupload:</span>
                                <span>{{ $doc->created_at->format('d M Y') }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="font-medium">File:</span>
                                <span class="text-emerald-600 font-semibold">{{ pathinfo($doc->file_path, PATHINFO_EXTENSION) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="px-5 py-3 bg-gray-50 border-t border-gray-100 flex items-center space-x-2">
                        <a href="{{ route('documents.show', $doc) }}" class="flex-1 text-center py-2 px-3 bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 transition-colors text-sm font-medium">
                            Lihat
                        </a>
                        <a href="{{ route('documents.edit', $doc) }}" class="flex-1 text-center py-2 px-3 bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 transition-colors text-sm font-medium">
                            Edit
                        </a>
                        <a href="{{ route('documents.download', $doc) }}" class="flex-1 text-center py-2 px-3 bg-emerald-50 text-emerald-700 rounded-lg hover:bg-emerald-100 transition-colors text-sm font-medium">
                            Unduh
                        </a>
                        <div x-data="{ open: false }" class="relative">
                            <button type="button" @click="open = !open" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors js-dropdown-toggle">
                                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z"/>
                                </svg>
                            </button>
                            <div x-cloak x-show="open" @click.away="open = false" class="absolute right-0 mt-1 w-32 bg-white rounded-lg shadow-lg ring-1 ring-gray-200 py-1 z-50 animate-fade-in js-dropdown-menu" style="display:none;">
                                <form method="POST" action="{{ route('documents.destroy', $doc) }}" onsubmit="return confirm('Hapus dokumen {{ $doc->title }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                        🗑️ Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- List View -->
        <div x-show="viewMode === 'list'" class="animate-fade-in">
            <div class="overflow-x-auto rounded-xl border border-gray-100 shadow-sm">
                <table class="w-full divide-y divide-gray-200">
                    <thead class="bg-gradient-to-r from-emerald-50 to-emerald-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Nama Dokumen</th>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Tanggal</th>
                            <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Status</th>
                            <th class="px-6 py-4 text-right text-sm font-semibold text-gray-900">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($documents as $doc)
                            <tr class="hover:bg-emerald-50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center space-x-3">
                                        <svg class="h-5 w-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <div>
                                            <p class="font-medium text-gray-900">{{ $doc->title }}</p>
                                            <p class="text-xs text-gray-500">{{ pathinfo($doc->file_path, PATHINFO_EXTENSION) }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    {{ $doc->created_at->format('d M Y \p\u\k\u\l H:i') }}
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-xs font-semibold px-3 py-1 rounded-full" :class="'{{ $doc->status }}' === 'active' ? 'bg-emerald-100 text-emerald-700' : '{{ $doc->status }}' === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-700'">
                                        {{ ucfirst($doc->status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <div class="flex justify-end items-center space-x-2">
                                        <a href="{{ route('documents.show', $doc) }}" class="inline-flex items-center px-3 py-1 text-xs font-medium text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors">
                                            Lihat
                                        </a>
                                        <a href="{{ route('documents.edit', $doc) }}" class="inline-flex items-center px-3 py-1 text-xs font-medium text-blue-600 hover:bg-blue-50 rounded-lg transition-colors">
                                            Edit
                                        </a>
                                        <a href="{{ route('documents.download', $doc) }}" class="inline-flex items-center px-3 py-1 text-xs font-medium text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors">
                                            Unduh
                                        </a>
                                        <div x-data="{ open: false }" class="relative">
                                            <button type="button" @click="open = !open" class="inline-flex items-center px-2 py-1 text-xs font-medium text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors js-dropdown-toggle">
                                                ⋮
                                            </button>
                                            <div x-cloak x-show="open" @click.away="open = false" class="absolute right-0 mt-1 w-32 bg-white rounded-lg shadow-lg ring-1 ring-gray-200 py-1 z-50 animate-fade-in js-dropdown-menu" style="display:none;">
                                                <form method="POST" action="{{ route('documents.destroy', $doc) }}" onsubmit="return confirm('Hapus dokumen {{ $doc->title }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                                        🗑️ Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@else
    <!-- Empty State -->
    <div class="text-center py-16 bg-white rounded-xl border border-gray-100">
        <svg class="mx-auto h-16 w-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
        </svg>
        <h3 class="text-lg font-semibold text-gray-900 mb-2">Belum Ada Dokumen</h3>
        <p class="text-gray-600 mb-6">Mulai dengan mengupload dokumen Anda yang pertama.</p>
        <a href="{{ route('documents.create') }}" class="inline-flex items-center space-x-2 px-6 py-3 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition-colors font-medium">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Upload Dokumen Pertama</span>
        </a>
    </div>
@endif
@endsection
