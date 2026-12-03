@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto py-8">
    <!-- Document Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">{{ $document->title }}</h1>
                <p class="text-gray-600 mt-2">{{ $document->description ?? 'Tanpa deskripsi' }}</p>
            </div>
            <a href="{{ route('documents.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200">← Kembali</a>
        </div>
        
        <!-- Actions -->
        <div class="flex items-center space-x-3">
            @if($allowed ?? false)
            <a href="{{ route('documents.download', $document) }}" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700">
                ⬇️ Download
            </a>
            @endif
            @if(auth()->user() && (auth()->id() === $document->uploader_id || auth()->user()->role === 'admin'))
                <a href="{{ route('documents.edit', $document) }}" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                    ✏️ Edit
                </a>
            @endif
        </div>
    </div>

    <!-- Preview Area -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        @if($allowed ?? false)
            @php
                $ext = pathinfo($document->file_path, PATHINFO_EXTENSION);
                $isSupportedPreview = in_array(strtolower($ext), ['pdf', 'png', 'jpg', 'jpeg', 'gif']);
            @endphp
            
            @if(($fileExists ?? false) && $isSupportedPreview)
                <!-- Inline Preview (PDF/Image) - SUPPORTED -->
                <div style="width:100%;height:600px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;">
                    <iframe 
                        src="{{ route('documents.inline', $document) }}" 
                        style="width:100%;height:100%;border:0;" 
                        allowfullscreen>
                    </iframe>
                </div>
            @else
                <!-- Fallback: Show File Info + Download Option -->
                <div style="display:flex;align-items:center;justify-content:center;width:100%;height:400px;background:#f9fafb;flex-direction:column;color:#6b7280;">
                    <svg style="width:4rem;height:4rem;margin-bottom:1rem;color:#d1d5db;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <p class="text-lg font-medium text-gray-900">{{ ucfirst($ext ?? 'Dokumen') }}</p>
                    <p class="text-sm text-gray-500 mt-2">
                        @if(!($fileExists ?? false))
                            File: {{ basename($document->file_path) }}
                        @else
                            Tipe file: <span class="font-mono bg-gray-100 px-2 py-1 rounded">{{ strtoupper($ext) }}</span>
                        @endif
                    </p>
                    <p class="text-sm text-gray-500 mt-4">Preview inline tidak tersedia untuk tipe file ini</p>
                    <a href="{{ route('documents.download', $document) }}" class="mt-6 px-6 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 font-medium">
                        ⬇️ Download File
                    </a>
                </div>
            @endif
        @else
            <!-- Permission Denied -->
            @php $pending = $document->permissionRequests()->where('requester_id', auth()->id())->where('status', 'pending')->exists(); @endphp
            <div class="flex flex-col items-center justify-center text-center gap-2 min-h-[360px] px-6">
                <span class="w-14 h-14 rounded-2xl flex items-center justify-center bg-[#e5484d]/12 border border-[#e5484d]/30 text-[#ff8f86]"><x-ui.icon name="lock" class="w-7 h-7" /></span>
                <p class="text-lg font-semibold mt-2">Dokumen rahasia</p>
                <p class="text-sm muted max-w-md">Anda belum memiliki izin untuk membuka dokumen ini. Izin diberikan oleh pengunggah atau admin dan berlaku untuk satu kali unduh.</p>
                @if($pending)
                    <span class="chip mt-3 !text-[#f6d77a] !border-[#f2c94c]/30"><x-ui.icon name="calendar" class="w-3.5 h-3.5" />Permintaan akses sedang menunggu persetujuan</span>
                @else
                    <form method="POST" action="{{ route('permission_requests.store') }}" class="mt-3">@csrf
                        <input type="hidden" name="document_id" value="{{ $document->id }}">
                        <button class="btn-green"><x-ui.icon name="lock" class="w-4 h-4" />Minta Akses</button>
                    </form>
                @endif
                <a href="{{ route('documents.index') }}" class="text-sm green hover:underline mt-3">← Kembali ke daftar dokumen</a>
            </div>
        @endif
    </div>

    <!-- Document Info -->
    <div class="mt-8 grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg p-4 border border-gray-200">
            <p class="text-sm text-gray-600">Status</p>
            <p class="text-lg font-semibold text-gray-900 mt-1">{{ ucfirst($document->status) }}</p>
        </div>
        <div class="bg-white rounded-lg p-4 border border-gray-200">
            <p class="text-sm text-gray-600">Tipe File</p>
            <p class="text-lg font-semibold text-gray-900 mt-1">{{ strtoupper(pathinfo($document->file_path, PATHINFO_EXTENSION) ?? 'N/A') }}</p>
        </div>
        <div class="bg-white rounded-lg p-4 border border-gray-200">
            <p class="text-sm text-gray-600">Diupload</p>
            <p class="text-lg font-semibold text-gray-900 mt-1">{{ $document->created_at->format('d M Y') }}</p>
        </div>
        <div class="bg-white rounded-lg p-4 border border-gray-200">
            <p class="text-sm text-gray-600">Pengupload</p>
            <p class="text-lg font-semibold text-gray-900 mt-1">{{ $document->uploader->name ?? 'Unknown' }}</p>
        </div>
    </div>
</div>
@endsection
