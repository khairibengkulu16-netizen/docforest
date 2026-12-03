<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Document;
use App\Models\PermissionRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    protected function ensureAdmin()
    {
        $user = Auth::user();
        if (!$user || $user->role !== 'admin') {
            abort(403, 'Unauthorized');
        }
    }

    public function users()
    {
        $this->ensureAdmin();
        $pending = User::where('role', 'staff')->where('approved', false)->get();
        $approved = User::where('role', 'staff')->where('approved', true)->get();
        $adminCount = User::where('role', 'admin')->count();
        return view('admin.users', compact('pending', 'approved', 'adminCount'));
    }

    public function approveUser(User $user)
    {
        $this->ensureAdmin();
        $user->approved = true;
        $user->save();
        return back()->with('status', 'User disetujui');
    }

    public function deleteUser(User $user)
    {
        $this->ensureAdmin();

        // only allow deleting staff accounts
        if ($user->role !== 'staff') {
            return back()->withErrors(['permission' => 'Hanya akun staff yang dapat dihapus oleh admin.']);
        }

        // prevent admin from deleting themselves
        if ($user->id === Auth::id()) {
            return back()->withErrors(['permission' => 'Anda tidak dapat menghapus akun Anda sendiri.']);
        }

        $user->delete();
        return back()->with('status', 'Akun staff berhasil dihapus');
    }

    public function documents()
    {
        $this->ensureAdmin();
        $documents = Document::with('uploader')->latest()->get();
        return view('admin.documents', compact('documents'));
    }

    /**
     * Show permission / approval requests for admin.
     */
    public function approvals()
    {
        $this->ensureAdmin();

        $pending = PermissionRequest::where('status', 'pending')
            ->with(['document.uploader', 'requester'])
            ->latest()
            ->get();

        $approved = PermissionRequest::where('status', 'approved')
            ->with(['document.uploader', 'requester'])
            ->latest()
            ->get();

        $rejected = PermissionRequest::where('status', 'rejected')
            ->with(['document.uploader', 'requester'])
            ->latest()
            ->get();

        return view('admin.approvals', [
            'pendingApprovals' => $pending,
            'approvedApprovals' => $approved,
            'rejectedApprovals' => $rejected,
        ]);
    }

    public function deleteDocument(Document $document)
    {
        $this->ensureAdmin();
        // delete file
        if ($document->file_path && Storage::exists($document->file_path)) {
            Storage::delete($document->file_path);
        }
        $document->delete();
        return back()->with('status', 'Dokumen dihapus');
    }
}
