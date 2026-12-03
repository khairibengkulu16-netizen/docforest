@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto">
    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900">Upload Dokumen Baru</h1>
        <p class="text-gray-600 mt-2">Bagikan dan kelola dokumen Anda dengan mudah</p>
    </div>

    <!-- Form Card -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data" class="p-8 space-y-6">
            @csrf

            <!-- Judul -->
            <div>
                <label for="title" class="block text-sm font-semibold text-gray-900 mb-2">
                    Judul Dokumen <span class="text-red-500">*</span>
                </label>
                <input 
                    type="text" 
                    name="title" 
                    id="title"
                    required
                    placeholder="Masukkan judul dokumen"
                    value="{{ old('title') }}"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all @error('title') border-red-500 ring-2 ring-red-500 @enderror"
                />
                @error('title')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Deskripsi -->
            <div>
                <label for="description" class="block text-sm font-semibold text-gray-900 mb-2">
                    Deskripsi (Opsional)
                </label>
                <textarea 
                    name="description" 
                    id="description"
                    placeholder="Jelaskan isi atau tujuan dokumen ini..."
                    rows="4"
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-transparent transition-all @error('description') border-red-500 ring-2 ring-red-500 @enderror"
                >{{ old('description') }}</textarea>
                <p class="mt-1 text-xs text-gray-500">Maksimal 500 karakter</p>
                @error('description')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- File Upload -->
            <div>
                <label for="file" class="block text-sm font-semibold text-gray-900 mb-3">
                    File Dokumen <span class="text-red-500">*</span>
                </label>
                <div x-data="fileUpload()" class="relative">
                    <!-- Hidden File Input -->
                    <input 
                        type="file" 
                        name="file" 
                        id="file"
                        required
                        @change="handleFileSelect"
                        class="hidden"
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.jpg,.png,.jpeg"
                    />

                    <!-- Drag & Drop Zone -->
                    <div 
                        @click="document.getElementById('file').click()"
                        @drop="handleDrop"
                        @dragover="dragover = true"
                        @dragleave="dragover = false"
                        :class="dragover ? 'border-emerald-500 bg-emerald-50' : 'border-gray-300 bg-gray-50'"
                        class="relative px-6 py-12 border-2 border-dashed rounded-lg transition-all cursor-pointer hover:border-emerald-400 hover:bg-emerald-50"
                    >
                        <div class="text-center">
                            <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                            </svg>
                            <p class="text-sm font-medium text-gray-900">
                                Drag file ke sini atau <span class="text-emerald-600 font-semibold">klik untuk memilih</span>
                            </p>
                            <p class="text-xs text-gray-500 mt-1">
                                PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT, JPG, PNG
                            </p>
                            <p class="text-xs text-gray-500 mt-1">Maksimal ukuran file: 10MB</p>
                        </div>

                        <!-- File Preview -->
                        <template x-if="fileName">
                            <div class="mt-4 p-4 bg-white rounded-lg border border-emerald-200">
                                <div class="flex items-start space-x-3">
                                    <!-- File Icon based on type -->
                                    <div x-show="getFileIcon()" class="flex-shrink-0">
                                        <!-- PDF Icon -->
                                        <template x-if="fileType === 'pdf'">
                                            <div class="h-10 w-10 rounded-lg bg-red-100 flex items-center justify-center">
                                                <span class="text-xs font-bold text-red-700">PDF</span>
                                            </div>
                                        </template>
                                        <!-- Word Icon -->
                                        <template x-if="fileType === 'word'">
                                            <div class="h-10 w-10 rounded-lg bg-blue-100 flex items-center justify-center">
                                                <span class="text-xs font-bold text-blue-700">DOC</span>
                                            </div>
                                        </template>
                                        <!-- Excel Icon -->
                                        <template x-if="fileType === 'excel'">
                                            <div class="h-10 w-10 rounded-lg bg-emerald-100 flex items-center justify-center">
                                                <span class="text-xs font-bold text-emerald-700">XLS</span>
                                            </div>
                                        </template>
                                        <!-- PowerPoint Icon -->
                                        <template x-if="fileType === 'powerpoint'">
                                            <div class="h-10 w-10 rounded-lg bg-orange-100 flex items-center justify-center">
                                                <span class="text-xs font-bold text-orange-700">PPT</span>
                                            </div>
                                        </template>
                                        <!-- Image Icon -->
                                        <template x-if="fileType === 'image'">
                                            <div class="h-10 w-10 rounded-lg bg-emerald-100 flex items-center justify-center">
                                                <svg class="h-6 w-6 text-emerald-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                            </div>
                                        </template>
                                        <!-- Generic File Icon -->
                                        <template x-if="!fileType">
                                            <div class="h-10 w-10 rounded-lg bg-gray-100 flex items-center justify-center">
                                                <svg class="h-6 w-6 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                            </div>
                                        </template>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900 truncate" x-text="fileName"></p>
                                        <div class="flex items-center justify-between mt-1">
                                            <p class="text-xs text-gray-500" x-text="fileSize"></p>
                                            <p class="text-xs text-emerald-600 font-medium">✓ Siap diupload</p>
                                        </div>
                                    </div>
                                    <button 
                                        type="button"
                                        @click.stop="clearFile()"
                                        class="flex-shrink-0 text-gray-400 hover:text-red-600 transition-colors"
                                    >
                                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 6.707a1 1 0 010-1.414z"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                    @error('file')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Status -->
            <div>
                <label for="status" class="block text-sm font-semibold text-gray-900 mb-2">
                    Status Dokumen <span class="text-red-500">*</span>
                </label>
                <div class="grid grid-cols-2 gap-4">
                    <!-- Umum Option -->
                    <label class="relative flex cursor-pointer">
                        <input 
                            type="radio" 
                            name="status" 
                            value="umum"
                            {{ old('status', 'umum') === 'umum' ? 'checked' : '' }}
                            class="sr-only peer"
                        />
                        <div class="w-full px-4 py-4 border-2 border-gray-200 rounded-lg peer-checked:border-emerald-500 peer-checked:bg-emerald-50 transition-all flex items-start space-x-3 hover:border-gray-300">
                            <div class="pt-0.5">
                                <svg class="h-5 w-5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v2h8v-2zM2 15a4 4 0 008 0v2H0v-2z"/>
                                </svg>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-gray-900">Umum</p>
                                <p class="text-xs text-gray-600">Dapat diakses oleh semua pengguna</p>
                            </div>
                        </div>
                    </label>

                    <!-- Rahasia Option -->
                    <label class="relative flex cursor-pointer">
                        <input 
                            type="radio" 
                            name="status" 
                            value="rahasia"
                            {{ old('status') === 'rahasia' ? 'checked' : '' }}
                            class="sr-only peer"
                        />
                        <div class="w-full px-4 py-4 border-2 border-gray-200 rounded-lg peer-checked:border-red-500 peer-checked:bg-red-50 transition-all flex items-start space-x-3 hover:border-gray-300">
                            <div class="pt-0.5">
                                <svg class="h-5 w-5 text-red-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-semibold text-gray-900">Rahasia</p>
                                <p class="text-xs text-gray-600">Hanya untuk pengguna tertentu</p>
                            </div>
                        </div>
                    </label>
                </div>
                @error('status')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-between pt-6 border-t border-gray-100">
                <a href="{{ route('documents.personal') }}" class="px-6 py-3 text-gray-700 font-medium rounded-lg hover:bg-gray-100 transition-colors">
                    Batal
                </a>
                <button 
                    type="submit"
                    class="inline-flex items-center space-x-2 px-8 py-3 bg-gradient-to-r from-emerald-600 to-emerald-700 text-white rounded-lg hover:from-emerald-700 hover:to-emerald-800 transition-all shadow-md hover:shadow-lg transform hover:scale-105 font-medium"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10" />
                    </svg>
                    <span>Upload Dokumen</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Info Box -->
    <div class="mt-8 p-6 bg-blue-50 rounded-xl border border-blue-200">
        <div class="flex items-start space-x-3">
            <svg class="h-6 w-6 text-blue-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M18 5v8a2 2 0 01-2 2h-5l-5 4v-4H4a2 2 0 01-2-2V5a2 2 0 012-2h12a2 2 0 012 2z"/>
            </svg>
            <div>
                <h3 class="font-semibold text-blue-900 mb-1">Tips Keamanan</h3>
                <ul class="text-sm text-blue-800 space-y-1">
                    <li>✓ Pastikan dokumen yang diupload tidak mengandung informasi sensitif</li>
                    <li>✓ Gunakan status "Pending" jika dokumen perlu review terlebih dahulu</li>
                    <li>✓ Anda dapat mengelola akses dokumen setelah diupload</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
    function fileUpload() {
        return {
            dragover: false,
            fileName: '',
            fileSize: '',
            fileType: '',
            handleFileSelect(e) {
                const files = e.target.files;
                if (files.length > 0) {
                    const file = files[0];
                    this.fileName = file.name;
                    const sizeInMB = (file.size / (1024 * 1024)).toFixed(2);
                    this.fileSize = `${sizeInMB} MB`;
                    this.detectFileType(file.name);
                }
            },
            handleDrop(e) {
                e.preventDefault();
                this.dragover = false;
                const files = e.dataTransfer.files;
                if (files.length > 0) {
                    document.getElementById('file').files = files;
                    const file = files[0];
                    this.fileName = file.name;
                    const sizeInMB = (file.size / (1024 * 1024)).toFixed(2);
                    this.fileSize = `${sizeInMB} MB`;
                    this.detectFileType(file.name);
                }
            },
            clearFile() {
                document.getElementById('file').value = '';
                this.fileName = '';
                this.fileSize = '';
                this.fileType = '';
            },
            detectFileType(filename) {
                const ext = filename.split('.').pop().toLowerCase();
                if (ext === 'pdf') {
                    this.fileType = 'pdf';
                } else if (['doc', 'docx'].includes(ext)) {
                    this.fileType = 'word';
                } else if (['xls', 'xlsx'].includes(ext)) {
                    this.fileType = 'excel';
                } else if (['ppt', 'pptx'].includes(ext)) {
                    this.fileType = 'powerpoint';
                } else if (['jpg', 'jpeg', 'png', 'gif'].includes(ext)) {
                    this.fileType = 'image';
                } else {
                    this.fileType = '';
                }
            },
            getFileIcon() {
                return !!this.fileType;
            }
        }
    }
</script>
@endsection
