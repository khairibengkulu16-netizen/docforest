<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\PermissionRequest;
use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class DocumentController extends Controller
{
    public function index()
    {
        $documents = Document::with(['uploader', 'permissionRequests'])->latest()->get();
        return view('documents.index', compact('documents'));
    }

    public function personal()
    {
        $documents = Document::where('uploader_id', Auth::id())->latest()->get();
        return view('documents.personal', compact('documents'));
    }

    public function create()
    {
        return view('documents.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'file' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,png,jpg,jpeg|max:10240',
            'status' => 'required|in:umum,rahasia',
        ]);

        try {
            $file = $request->file('file');

            // generate unique filename to avoid collisions and preserve extension
            $ext = $file->getClientOriginalExtension();
            $filename = uniqid('doc_') . '_' . time() . ($ext ? '.' . $ext : '');
            $path = $file->storeAs('documents', $filename);

            Log::info('File upload attempt', ['filename' => $filename, 'path' => $path, 'original' => $file->getClientOriginalName()]);

            // Check both Storage facade AND physical filesystem
            $full_path = Storage::path($path);
            $storage_exists = Storage::exists($path);
            $file_exists = file_exists($full_path);

            Log::info('File verification', ['path' => $path, 'full_path' => $full_path, 'storage_exists' => $storage_exists, 'file_exists' => $file_exists]);

            if (!$file_exists || !$storage_exists) {
                Log::error('Failed to store uploaded file', ['path' => $path, 'full_path' => $full_path, 'storage_exists' => $storage_exists, 'file_exists' => $file_exists]);
                return back()->withErrors(['file' => 'Gagal menyimpan file di server. Silakan coba lagi.']);
            }

            $doc = Document::create([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'file_path' => $path,
                'uploader_id' => Auth::id(),
                'status' => $data['status'],
            ]);

            Log::info('Document created', ['document_id' => $doc->id, 'file_path' => $doc->file_path]);

            return redirect()->route('documents.personal')->with('status', 'Dokumen berhasil diupload');
        } catch (\Exception $e) {
            Log::error('Upload exception', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return back()->withErrors(['file' => 'Terjadi kesalahan saat mengupload file. Silakan coba lagi.']);
        }
    }

    public function show(Document $document)
    {
        $user = Auth::user();

        // Determine whether the user is allowed to access document
        $allowed = true;
        if ($document->status === 'rahasia') {
            if (!$user) {
                $allowed = false;
            } elseif ($user->role === 'admin' || $user->id === $document->uploader_id) {
                $allowed = true;
            } else {
                // Check for approved permission request
                $pr = PermissionRequest::where('document_id', $document->id)
                    ->where('requester_id', $user->id)
                    ->where('status', 'approved')
                    ->where('used', false)
                    ->first();
                $allowed = (bool) $pr;
            }
        }

        // Check whether the file exists
        $fileExists = false;
        try {
            $full = Storage::path($document->file_path);
            $fileExists = file_exists($full) && is_file($full);
            Log::info('Document show check', ['doc_id' => $document->id, 'path' => $document->file_path, 'fileExists' => $fileExists]);
        } catch (\Exception $e) {
            Log::warning('File check failed in show()', ['path' => $document->file_path, 'error' => $e->getMessage()]);
        }

        return view('documents.preview', compact('document', 'allowed', 'fileExists'));
    }

    /**
     * Serve a file inline for embedding in an iframe (PDFs/images).
     * Returns blank response if file doesn't exist (view handles display).
     */
    public function inline(Document $document)
    {
        $user = Auth::user();
        $path = $document->file_path;
        $full = Storage::path($path);
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        
        // Log access attempt
        Log::info('Inline preview requested', ['doc_id' => $document->id, 'user_id' => $user?->id, 'file' => basename($path)]);
        
        // Check authorization for private documents
        if ($document->status === 'rahasia') {
            if (!$user) {
                Log::warning('Unauthorized inline access (not logged in)', ['doc_id' => $document->id]);
                return response('', 403);
            }
            if (!($user->role === 'admin' || $user->id === $document->uploader_id)) {
                $pr = PermissionRequest::where('document_id', $document->id)
                    ->where('requester_id', $user->id)
                    ->where('status', 'approved')
                    ->where('used', false)
                    ->first();
                if (!$pr) {
                    Log::warning('Unauthorized inline access (no permission)', ['doc_id' => $document->id, 'user_id' => $user->id]);
                    return response('', 403);
                }
            }
        }
        
        // Check if file exists
        if (!file_exists($full) || !is_file($full)) {
            Log::warning('Inline file not found', ['path' => $path, 'full' => $full, 'doc_id' => $document->id]);
            // Return blank response instead of 404
            return response('', 200)->header('Content-Type', 'text/plain');
        }

        try {
            // Only serve PDFs and images inline
            if ($ext === 'pdf') {
                Log::info('Serving PDF inline', ['doc_id' => $document->id, 'file' => basename($path)]);
                return response()->file($full, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . $document->title . '.pdf"',
                ]);
            }
            
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif'])) {
                $mime = mime_content_type($full) ?: 'image/jpeg';
                Log::info('Serving image inline', ['doc_id' => $document->id, 'file' => basename($path), 'mime' => $mime]);
                return response()->file($full, [
                    'Content-Type' => $mime,
                    'Content-Disposition' => 'inline; filename="' . $document->title . '.' . $ext . '"',
                ]);
            }

            // For other file types, return blank
            Log::info('File type not supported for inline preview', ['doc_id' => $document->id, 'ext' => $ext]);
            return response('', 200)->header('Content-Type', 'text/plain');
        } catch (\Exception $e) {
            Log::error('Preview error', ['path' => $path, 'full' => $full, 'doc_id' => $document->id, 'error' => $e->getMessage()]);
            // Return blank response instead of error
            return response('', 200)->header('Content-Type', 'text/plain');
        }
    }

    protected function checkDownloadAllowed(Document $document, $user)
    {
        if (!$user) return false;
        if ($user->role === 'admin') return true;
        if ($user->id === $document->uploader_id) return true;

        // check approved permission_request
        $pr = PermissionRequest::where('document_id', $document->id)
            ->where('requester_id', $user->id)
            ->where('status', 'approved')
            ->where('used', false)
            ->first();

        return (bool) $pr;
    }

    public function download(Document $document)
    {
        $user = Auth::user();

        $path = $document->file_path;
        // try to serve using Storage::download first, but be defensive and try alternative paths if needed
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $downloadName = $document->title . ($extension ? '.' . $extension : '');

        // authorization checks for private documents
        if ($document->status === 'rahasia') {
            if (! $user) {
                return redirect()->route('login');
            }
            if (! ($user->role === 'admin' || $user->id === $document->uploader_id)) {
                $pr = PermissionRequest::where('document_id', $document->id)
                    ->where('requester_id', $user->id)
                    ->where('status', 'approved')
                    ->where('used', false)
                    ->first();
                if (! $pr) {
                    return redirect()->route('documents.show', $document)->withErrors(['permission' => 'Anda belum memiliki izin untuk mengunduh dokumen ini. Silakan minta perizinan.']);
                }
                // mark one-time permission as used
                $pr->used = true;
                $pr->save();
            }
        }

        // attempt to download via Storage facade (preferred)
        try {
            if (Storage::exists($path)) {
                return Storage::download($path, $downloadName);
            }
        } catch (\Exception $e) {
            Log::warning('Storage::download failed', ['path' => $path, 'error' => $e->getMessage(), 'document_id' => $document->id]);
        }

        // fallback: check common filesystem locations
        $candidates = [
            Storage::path($path),
            storage_path('app/' . $path),
            storage_path('app/public/' . $path),
            public_path('storage/' . $path),
        ];

        foreach ($candidates as $candidate) {
            if (file_exists($candidate)) {
                return response()->download($candidate, $downloadName);
            }
        }

        Log::warning('Requested file missing for download (all checks failed)', ['path' => $path, 'document_id' => $document->id]);
        return redirect()->back()->with('error', 'File dokumen tidak ditemukan di server. Silakan hubungi administrator atau upload ulang dokumen.');
    }

    public function edit(Document $document)
    {
        $user = Auth::user();
        
        // pengunggah atau admin boleh mengedit
        if ($user->id !== $document->uploader_id && $user->role !== 'admin') {
            return back()->withErrors(['permission' => 'Anda hanya dapat mengedit dokumen yang Anda upload.']);
        }

        return view('documents.edit', compact('document'));
    }

    public function update(Request $request, Document $document)
    {
        $user = Auth::user();
        
        // pengunggah atau admin boleh menyimpan perubahan
        if ($user->id !== $document->uploader_id && $user->role !== 'admin') {
            return back()->withErrors(['permission' => 'Anda hanya dapat mengedit dokumen yang Anda upload.']);
        }

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'required|in:umum,rahasia',
        ]);

        $document->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $data['status']
        ]);

        // admin yang mengedit dokumen orang lain kembali ke daftar admin; pengunggah ke Dokumen Saya
        $to = $user->id === $document->uploader_id ? route('documents.personal') : route('admin.documents');

        return redirect($to)->with('status', 'Dokumen berhasil diperbarui');
    }

    /**
     * Delete a document (uploader or admin).
     */
    public function destroy(Document $document)
    {
        $user = Auth::user();

        // only uploader or admin can delete
        if ($user->role !== 'admin' && $user->id !== $document->uploader_id) {
            return back()->withErrors(['permission' => 'Anda tidak berwenang menghapus dokumen ini.']);
        }

        // delete file if exists
        if ($document->file_path && Storage::exists($document->file_path)) {
            Storage::delete($document->file_path);
        }

        $document->delete();

        // decide where to redirect: prefer the previous page (referer) when possible
        $previous = request()->headers->get('referer') ?? url()->previous();

        // if the user came from the personal documents page, send them back there
        if (str_contains($previous, route('documents.personal'))) {
            return redirect()->route('documents.personal')->with('status', 'Dokumen dihapus');
        }

        // if admin and came from admin documents page, go back there
        if ($user->role === 'admin' && str_contains($previous, route('admin.documents'))) {
            return redirect()->route('admin.documents')->with('status', 'Dokumen dihapus');
        }

        // fallback: admin -> admin.documents, staff -> documents.personal
        if ($user->role === 'admin') {
            return redirect()->route('admin.documents')->with('status', 'Dokumen dihapus');
        }

        return redirect()->route('documents.personal')->with('status', 'Dokumen dihapus');
    }
}
