<?php

namespace App\Http\Controllers;

use App\Models\PermissionRequest;
use App\Models\Document;
use App\Models\AppNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PermissionRequestController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'document_id' => 'required|exists:documents,id',
        ]);

        $document = Document::findOrFail($data['document_id']);
        $user = Auth::user();

        if ($user->id === $document->uploader_id) {
            return back()->withErrors(['permission' => 'Anda adalah pengupload dokumen ini.']);
        }

        // prevent duplicate pending request
        $exists = PermissionRequest::where('document_id', $document->id)
            ->where('requester_id', $user->id)
            ->where('status', 'pending')
            ->exists();

        if ($exists) {
            return back()->with('status', 'Anda sudah memiliki permintaan pending untuk dokumen ini.');
        }

        $pr = PermissionRequest::create([
            'document_id' => $document->id,
            'requester_id' => $user->id,
            'status' => 'pending',
        ]);

        // create notification to uploader
        AppNotification::create([
            'user_id' => $document->uploader_id,
            'message' => "Permintaan izin dari {$user->name} untuk dokumen: {$document->title}",
            'permission_request_id' => $pr->id,
        ]);

        return back()->with('status', 'Permintaan izin terkirim');
    }

    public function approve(PermissionRequest $request)
    {
        $user = Auth::user();
        $document = $request->document;

        if ($user->id !== $document->uploader_id && $user->role !== 'admin') {
            return back()->withErrors(['permission' => 'Anda tidak berwenang menyetujui permintaan ini.']);
        }

        $request->approver_id = $user->id;
        $request->status = 'approved';
        $request->save();
        // permintaan sudah ditindaklanjuti -> notifikasinya untuk penyetuju dianggap sudah dibaca
        AppNotification::where('permission_request_id', $request->id)->where('user_id', $user->id)->update(['is_read' => true]);

        // notify requester
        AppNotification::create([
            'user_id' => $request->requester_id,
            'message' => "Permintaan Anda untuk dokumen '{$document->title}' telah disetujui.",
            'permission_request_id' => $request->id,
        ]);

        return back()->with('status', 'Permintaan disetujui');
    }

    public function reject(PermissionRequest $request)
    {
        $user = Auth::user();
        $document = $request->document;

        if ($user->id !== $document->uploader_id && $user->role !== 'admin') {
            return back()->withErrors(['permission' => 'Anda tidak berwenang menolak permintaan ini.']);
        }

        $request->approver_id = $user->id;
        $request->status = 'rejected';
        $request->save();
        // permintaan sudah ditindaklanjuti -> notifikasinya untuk penyetuju dianggap sudah dibaca
        AppNotification::where('permission_request_id', $request->id)->where('user_id', $user->id)->update(['is_read' => true]);

        // notify requester
        AppNotification::create([
            'user_id' => $request->requester_id,
            'message' => "Permintaan Anda untuk dokumen '{$document->title}' ditolak.",
            'permission_request_id' => $request->id,
        ]);

        return back()->with('status', 'Permintaan ditolak');
    }
}
