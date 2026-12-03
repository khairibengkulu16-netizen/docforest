@extends('layouts.app')

@section('content')
<!-- Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-900">Manajemen Dokumen</h1>
    <p class="text-gray-600 mt-2">Kelola semua dokumen dalam sistem</p>
</div>

<!-- Statistics -->
<div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-blue-100 rounded-lg">
                <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <span class="text-xs font-semibold text-blue-600 bg-blue-50 px-3 py-1 rounded-full">Total</span>
        </div>
        <h3 class="text-gray-600 text-sm font-medium mb-1">Total Dokumen</h3>
        <p class="text-3xl font-bold text-gray-900">{{ $documents->count() }}</p>
    </div>

    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-green-100 rounded-lg">
                <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <span class="text-xs font-semibold text-green-600 bg-green-50 px-3 py-1 rounded-full">Rahasia</span>
        </div>
        <h3 class="text-gray-600 text-sm font-medium mb-1">Dokumen Rahasia</h3>
        <p class="text-3xl font-bold text-gray-900">{{ $documents->where('status', 'rahasia')->count() }}</p>
    </div>

    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-emerald-100 rounded-lg">
                <x-icon name="umum" class="h-6 w-6 text-emerald-600" />
            </div>
            <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full">Umum</span>
        </div>
        <h3 class="text-gray-600 text-sm font-medium mb-1">Dokumen Umum</h3>
        <p class="text-3xl font-bold text-gray-900">{{ $documents->where('status', 'umum')->count() }}</p>
    </div>

    <div class="bg-white rounded-xl p-6 shadow-sm border border-gray-100">
        <div class="flex items-center justify-between mb-4">
            <div class="p-3 bg-emerald-100 rounded-lg">
                <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </div>
            <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full">Uploader</span>
        </div>
        <h3 class="text-gray-600 text-sm font-medium mb-1">Total Uploader</h3>
        <p class="text-3xl font-bold text-gray-900">{{ $documents->groupBy('uploader_id')->count() }}</p>
    </div>
</div>

<!-- Documents List -->
<div class="mb-8">
    <div class="mb-4">
        <h2 class="text-xl font-bold text-gray-900 flex items-center space-x-2">
            <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span>Daftar Dokumen</span>
            <span class="text-xs font-semibold bg-blue-100 text-blue-700 px-2 py-1 rounded-full">{{ $documents->count() }}</span>
        </h2>
    </div>

    @if($documents->count() > 0)
        <div class="overflow-x-auto rounded-xl border border-gray-100 shadow-sm">
            <table class="w-full divide-y divide-gray-200">
                <thead class="bg-gradient-to-r from-blue-50 to-emerald-50">
                    <tr>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Judul Dokumen</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Uploader</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Status</th>
                        <th class="px-6 py-4 text-left text-sm font-semibold text-gray-900">Tanggal Upload</th>
                        <th class="px-6 py-4 text-right text-sm font-semibold text-gray-900">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($documents as $document)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-3">
                                    <div class="p-2 bg-blue-100 rounded-lg">
                                        <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $document->title }}</p>
                                        <p class="text-xs text-gray-500 mt-1">{{ Str::limit($document->description, 50) }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center space-x-2">
                                    <img class="h-8 w-8 rounded-full" src="{{ 'https://ui-avatars.com/api/?name='.urlencode($document->uploader->name).'&background=4f46e5&color=fff' }}" alt="{{ $document->uploader->name }}">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">{{ $document->uploader->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $document->uploader->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                @if($document->status === 'rahasia')
                                    <span class="inline-flex items-center space-x-1 px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                        <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M3.707 2.293a1 1 0 00-1.414 1.414l14 14a1 1 0 001.414-1.414l-14-14z" />
                                            <path fill-rule="evenodd" d="M2 10a8 8 0 1114.32 5.549l1.431 1.431A10 10 0 1112 2c-1.64 0-3.213.38-4.596 1.06l1.738 1.738A8.002 8.002 0 012 10z" clip-rule="evenodd" />
                                        </svg>
                                        <span>Rahasia</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center space-x-1 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                        <x-icon name="umum" class="h-3 w-3" />
                                        <span>Umum</span>
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600">
                                {{ $document->created_at->format('d M Y H:i') }}
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <a href="{{ route('documents.edit', $document) }}" class="inline-flex items-center space-x-1 px-3 py-2 rounded-lg text-sm font-medium text-emerald-600 hover:bg-emerald-50 transition-colors">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    <span>Edit</span>
                                </a>
                                <form action="{{ route('admin.documents.delete', $document) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus dokumen ini?');">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center space-x-1 px-3 py-2 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 transition-colors">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="rounded-xl border border-dashed border-gray-300 p-12 text-center">
            <svg class="h-16 w-16 text-gray-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <h3 class="text-lg font-medium text-gray-900 mb-2">Tidak ada dokumen</h3>
            <p class="text-gray-600">Belum ada dokumen yang diupload ke sistem</p>
        </div>
    @endif
</div>
@endsection
