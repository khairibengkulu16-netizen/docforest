<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Document;
use App\Models\PermissionRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class DocumentAccessTest extends SpatioTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function secretDoc(): Document
    {
        Storage::put('documents/rahasia.pdf', '%PDF-1.4 isi rahasia');

        return Document::create(['title' => 'Laporan BKSDA', 'file_path' => 'documents/rahasia.pdf', 'uploader_id' => $this->staff->id, 'status' => 'rahasia']);
    }

    // ---------- positif ----------
    public function test_staff_can_upload_a_pdf(): void
    {
        $this->actingAs($this->staff)->post(route('documents.store'), [
            'title' => 'Laporan Konflik Mei', 'status' => 'umum', 'file' => UploadedFile::fake()->create('laporan.pdf', 200, 'application/pdf'),
        ])->assertRedirect(route('documents.personal'));
        $doc = Document::where('title', 'Laporan Konflik Mei')->firstOrFail();
        Storage::assertExists($doc->file_path);
        $this->assertStringEndsWith('.pdf', $doc->file_path);
    }

    public function test_public_document_is_downloadable_by_anyone_logged_in(): void
    {
        Storage::put('documents/umum.pdf', '%PDF umum');
        $doc = Document::create(['title' => 'Umum', 'file_path' => 'documents/umum.pdf', 'uploader_id' => $this->staff->id, 'status' => 'umum']);
        $this->actingAs($this->staff2)->get(route('documents.download', $doc))->assertOk()->assertDownload('Umum.pdf');
    }

    public function test_owner_and_admin_can_open_secret_document(): void
    {
        $doc = $this->secretDoc();
        $this->actingAs($this->staff)->get(route('documents.inline', $doc))->assertOk();
        $this->actingAs($this->admin)->get(route('documents.inline', $doc))->assertOk();
        $this->actingAs($this->admin)->get(route('documents.download', $doc))->assertOk();
    }

    public function test_full_permission_flow_grants_exactly_one_download(): void
    {
        $doc = $this->secretDoc();
        $this->actingAs($this->staff2)->post(route('permission_requests.store'), ['document_id' => $doc->id])->assertSessionHas('status');
        $pr = PermissionRequest::firstOrFail();
        $this->assertTrue(AppNotification::where('user_id', $this->staff->id)->where('permission_request_id', $pr->id)->exists(), 'pengupload diberi notifikasi');

        $this->actingAs($this->staff)->post(route('permission_requests.approve', $pr))->assertSessionHas('status');
        $this->assertTrue(AppNotification::where('user_id', $this->staff2->id)->where('message', 'like', '%disetujui%')->exists(), 'peminta diberi notifikasi');

        $this->actingAs($this->staff2)->get(route('documents.download', $doc))->assertOk();
        $this->assertTrue($pr->fresh()->used);
        $this->actingAs($this->staff2)->get(route('documents.download', $doc))->assertRedirect(route('documents.show', $doc));   // kedua kali ditolak
        $this->actingAs($this->staff2)->get(route('documents.inline', $doc))->assertForbidden();
    }

    public function test_owner_can_delete_own_document_and_file(): void
    {
        $doc = $this->secretDoc();
        $this->actingAs($this->staff)->delete(route('documents.destroy', $doc))->assertRedirect();
        $this->assertModelMissing($doc);
        Storage::assertMissing('documents/rahasia.pdf');
    }

    public function test_document_list_shows_the_right_action_per_user(): void
    {
        $doc = $this->secretDoc();   // milik staff
        $this->actingAs($this->staff)->get(route('documents.index'))->assertSee(route('documents.download', $doc))->assertDontSee('Minta Akses');
        $this->actingAs($this->admin)->get(route('documents.index'))->assertSee(route('documents.download', $doc))->assertDontSee('Minta Akses');
        $this->actingAs($this->staff2)->get(route('documents.index'))->assertSee('Minta Akses')->assertDontSee(route('documents.download', $doc));
        PermissionRequest::create(['document_id' => $doc->id, 'requester_id' => $this->staff2->id, 'status' => 'pending']);
        $this->actingAs($this->staff2)->get(route('documents.index'))->assertSee('Menunggu persetujuan')->assertDontSee('Minta Akses');
    }

    public function test_secret_preview_hides_download_and_offers_request(): void
    {
        $doc = $this->secretDoc();
        $this->actingAs($this->staff2)->get(route('documents.show', $doc))->assertOk()
            ->assertDontSee(route('documents.download', $doc))->assertSee('Minta Akses');
        $this->actingAs($this->staff)->get(route('documents.show', $doc))->assertSee(route('documents.download', $doc));
    }

    public function test_admin_can_approve_request_on_an_operators_document(): void
    {
        $doc = $this->secretDoc();   // milik staff, diminta staff2, disetujui admin
        $pr = PermissionRequest::create(['document_id' => $doc->id, 'requester_id' => $this->staff2->id, 'status' => 'pending']);
        $this->actingAs($this->admin)->post(route('permission_requests.approve', $pr))->assertSessionHas('status');
        $this->assertSame('approved', $pr->fresh()->status);
        $this->assertSame($this->admin->id, $pr->fresh()->approver_id);
    }

    public function test_acting_on_a_request_marks_its_notification_read(): void
    {
        $doc = $this->secretDoc();
        $this->actingAs($this->staff2)->post(route('permission_requests.store'), ['document_id' => $doc->id]);
        $note = AppNotification::where('user_id', $this->staff->id)->firstOrFail();
        $this->assertFalse($note->is_read);
        $this->actingAs($this->staff)->post(route('permission_requests.reject', PermissionRequest::first()));
        $this->assertTrue($note->fresh()->is_read);
    }

    public function test_admin_can_edit_any_document(): void
    {
        $doc = $this->secretDoc();   // milik staff
        $this->actingAs($this->admin)->get(route('documents.edit', $doc))->assertOk()->assertSee('Anda mengedit sebagai');
        $this->actingAs($this->admin)->get(route('documents.show', $doc))->assertSee(route('documents.edit', $doc));
        $this->actingAs($this->admin)->get(route('admin.documents'))->assertSee(route('documents.edit', $doc));
        $this->actingAs($this->admin)->put(route('documents.update', $doc), ['title' => 'Judul dikoreksi admin', 'status' => 'umum'])
            ->assertRedirect(route('admin.documents'))->assertSessionHas('status');
        $doc->refresh();
        $this->assertSame('Judul dikoreksi admin', $doc->title);
        $this->assertSame('umum', $doc->status);
        $this->assertSame($this->staff->id, $doc->uploader_id, 'pemilik dokumen tidak berubah');
        // validasi tetap berlaku untuk admin
        $this->actingAs($this->admin)->put(route('documents.update', $doc), ['title' => '', 'status' => 'bebas'])->assertSessionHasErrors(['title', 'status']);
    }

    public function test_owner_edit_redirects_to_own_documents(): void
    {
        $doc = $this->secretDoc();
        $this->actingAs($this->staff)->put(route('documents.update', $doc), ['title' => 'Revisi', 'status' => 'rahasia'])->assertRedirect(route('documents.personal'));
        $this->actingAs($this->staff2)->get(route('documents.show', $doc))->assertDontSee(route('documents.edit', $doc));
    }

    // ---------- negatif ----------
    public function test_dangerous_or_oversized_uploads_are_rejected(): void
    {
        $bad = [
            UploadedFile::fake()->create('shell.php', 1, 'application/x-php'),
            UploadedFile::fake()->create('virus.exe', 1, 'application/octet-stream'),
            UploadedFile::fake()->create('besar.pdf', 11000, 'application/pdf'),   // > 10 MB
        ];
        foreach ($bad as $file) {
            $this->actingAs($this->staff)->post(route('documents.store'), ['title' => 'x', 'status' => 'umum', 'file' => $file])->assertSessionHasErrors('file');
        }
        $this->actingAs($this->staff)->post(route('documents.store'), ['status' => 'umum', 'file' => UploadedFile::fake()->create('a.pdf', 1, 'application/pdf')])->assertSessionHasErrors('title');
        $this->actingAs($this->staff)->post(route('documents.store'), ['title' => 'x', 'status' => 'publik-semua', 'file' => UploadedFile::fake()->create('a.pdf', 1, 'application/pdf')])->assertSessionHasErrors('status');
        $this->assertSame(0, Document::count());
    }

    public function test_secret_document_is_blocked_without_permission(): void
    {
        $doc = $this->secretDoc();
        $this->actingAs($this->staff2)->get(route('documents.inline', $doc))->assertForbidden();
        $this->actingAs($this->staff2)->get(route('documents.download', $doc))->assertRedirect(route('documents.show', $doc))->assertSessionHasErrors('permission');
    }

    public function test_pending_or_rejected_permission_does_not_grant_access(): void
    {
        $doc = $this->secretDoc();
        $pr = PermissionRequest::create(['document_id' => $doc->id, 'requester_id' => $this->staff2->id, 'status' => 'pending']);
        $this->actingAs($this->staff2)->get(route('documents.inline', $doc))->assertForbidden();
        $this->actingAs($this->staff)->post(route('permission_requests.reject', $pr));
        $this->assertSame('rejected', $pr->fresh()->status);
        $this->actingAs($this->staff2)->get(route('documents.inline', $doc))->assertForbidden();
    }

    public function test_only_uploader_or_admin_can_approve_and_no_self_request(): void
    {
        $doc = $this->secretDoc();
        $pr = PermissionRequest::create(['document_id' => $doc->id, 'requester_id' => $this->staff2->id, 'status' => 'pending']);
        $this->actingAs($this->staff2)->post(route('permission_requests.approve', $pr))->assertSessionHasErrors('permission');   // menyetujui diri sendiri
        $this->assertSame('pending', $pr->fresh()->status);
        $this->actingAs($this->staff)->post(route('permission_requests.store'), ['document_id' => $doc->id])->assertSessionHasErrors('permission');   // pengupload minta izin ke diri sendiri
        $this->actingAs($this->staff2)->post(route('permission_requests.store'), ['document_id' => 999999])->assertSessionHasErrors('document_id');
    }

    public function test_duplicate_pending_request_is_not_created(): void
    {
        $doc = $this->secretDoc();
        $this->actingAs($this->staff2)->post(route('permission_requests.store'), ['document_id' => $doc->id]);
        $this->actingAs($this->staff2)->post(route('permission_requests.store'), ['document_id' => $doc->id]);
        $this->assertSame(1, PermissionRequest::count());
    }

    public function test_other_staff_cannot_edit_or_delete_document(): void
    {
        $doc = $this->secretDoc();
        $this->actingAs($this->staff2)->delete(route('documents.destroy', $doc))->assertSessionHasErrors('permission');
        $this->actingAs($this->staff2)->put(route('documents.update', $doc), ['title' => 'Diubah', 'status' => 'umum'])->assertSessionHasErrors('permission');
        $this->assertSame('Laporan BKSDA', $doc->fresh()->title);
        Storage::assertExists('documents/rahasia.pdf');
    }
}
