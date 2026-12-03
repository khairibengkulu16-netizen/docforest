<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminAndAccountTest extends SpatioTestCase
{
    // ---------- admin: positif ----------
    public function test_admin_approves_pending_user_who_can_then_log_in(): void
    {
        $budi = User::create(['name' => 'Budi', 'email' => 'budi@x.id', 'password' => 'rahasia123', 'role' => 'staff', 'approved' => false]);
        $this->actingAs($this->admin)->post(route('admin.users.approve', $budi))->assertSessionHas('status');
        $this->assertTrue($budi->fresh()->approved);
        auth()->logout();
        $this->post(route('login'), ['email' => 'budi@x.id', 'password' => 'rahasia123'])->assertRedirect(route('home'));
    }

    public function test_user_management_counts_include_admins(): void
    {
        User::create(['name' => 'Budi', 'email' => 'budi@x.id', 'password' => 'rahasia123', 'role' => 'staff', 'approved' => false]);
        $html = $this->actingAs($this->admin)->get(route('admin.users'))->assertOk()->getContent();
        // <h3>Label</h3> <p>angka</p> -> ambil isi <p> pertama setelah label
        $num = fn ($label) => (int) preg_replace('/\D/', '', strip_tags(explode('</p>', explode($label.'</h3>', $html)[1])[0]));
        $this->assertSame(4, $num('Total User'));       // 1 admin + 2 staff aktif + 1 menunggu
        $this->assertSame(1, $num('Administrator'));
    }

    public function test_pending_approval_count_follows_request_status_not_read_flag(): void
    {
        \Storage::fake('local');
        $doc = \App\Models\Document::create(['title' => 'R', 'file_path' => 'documents/r.pdf', 'uploader_id' => $this->admin->id, 'status' => 'rahasia']);
        $pr = \App\Models\PermissionRequest::create(['document_id' => $doc->id, 'requester_id' => $this->staff->id, 'status' => 'pending']);
        AppNotification::create(['user_id' => $this->admin->id, 'message' => 'Permintaan izin', 'permission_request_id' => $pr->id, 'is_read' => true]);
        $html = $this->actingAs($this->admin)->get(route('notifications.index'))->getContent();
        $this->assertSame('1', trim(strip_tags(explode('</p>', explode('Pending Approval', $html)[1])[1])), 'sudah dibaca tapi masih menunggu = tetap dihitung');
        $pr->update(['status' => 'approved']);
        $html = $this->actingAs($this->admin)->get(route('notifications.index'))->getContent();
        $this->assertSame('0', trim(strip_tags(explode('</p>', explode('Pending Approval', $html)[1])[1])));
    }

    public function test_admin_can_delete_staff(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.delete', $this->staff2))->assertSessionHas('status');
        $this->assertModelMissing($this->staff2);
    }

    // ---------- admin: negatif ----------
    public function test_staff_cannot_use_any_admin_action(): void
    {
        $this->actingAs($this->staff)->get(route('admin.users'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('admin.approvals'))->assertForbidden();
        $this->actingAs($this->staff)->get(route('admin.documents'))->assertForbidden();
        $this->actingAs($this->staff)->post(route('admin.users.approve', $this->staff2))->assertForbidden();
        $this->actingAs($this->staff)->post(route('admin.users.delete', $this->staff2))->assertForbidden();
        $this->assertModelExists($this->staff2);
    }

    public function test_admin_cannot_delete_admin_accounts_including_self(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.delete', $this->admin))->assertSessionHasErrors('permission');
        $other = User::create(['name' => 'Admin 2', 'email' => 'admin2@x.id', 'password' => 'rahasia123', 'role' => 'admin', 'approved' => true]);
        $this->actingAs($this->admin)->post(route('admin.users.delete', $other))->assertSessionHasErrors('permission');
        $this->assertModelExists($this->admin);
        $this->assertModelExists($other);
    }

    // ---------- tanpa data model (perintah artisan belum pernah dijalankan di test ini) ----------
    public function test_risk_pages_render_empty_states_before_any_model_exists(): void
    {
        foreach (['home', 'risk.map', 'risk.analytics', 'risk.prediction', 'risk.reports'] as $r) {
            $this->actingAs($this->admin)->get(route($r))->assertOk();
        }
        $this->actingAs($this->admin)->get(route('risk.prediction'))->assertSee('Belum ada hasil prediksi')->assertSee('Belum ada model');
        $this->actingAs($this->admin)->getJson(route('risk.prediction.status'))->assertOk()->assertJsonStructure(['state']);
    }

    // ---------- notifikasi ----------
    public function test_user_can_mark_own_notifications_read(): void
    {
        $mine = AppNotification::create(['user_id' => $this->staff->id, 'message' => 'Tes']);
        $theirs = AppNotification::create(['user_id' => $this->staff2->id, 'message' => 'Milik orang lain']);
        $this->actingAs($this->staff)->postJson(route('notifications.mark_read', $mine))->assertOk()->assertJson(['success' => true]);
        $this->assertTrue($mine->fresh()->is_read);

        $this->actingAs($this->staff)->post(route('notifications.mark_all_read'));
        $this->assertFalse($theirs->fresh()->is_read, 'tandai-semua tidak menyentuh notifikasi user lain');
    }

    public function test_user_cannot_mark_someone_elses_notification(): void
    {
        $theirs = AppNotification::create(['user_id' => $this->staff2->id, 'message' => 'Milik orang lain']);
        $this->actingAs($this->staff)->postJson(route('notifications.mark_read', $theirs))->assertForbidden();
        $this->assertFalse($theirs->fresh()->is_read);
    }

    // ---------- profil ----------
    public function test_profile_update_name_and_password(): void
    {
        $this->actingAs($this->staff)->put(route('profile.update'), ['name' => 'Linia Nur Aini', 'password' => 'sandiBaru99', 'password_confirmation' => 'sandiBaru99'])
            ->assertRedirect(route('profile.edit'));
        $u = $this->staff->fresh();
        $this->assertSame('Linia Nur Aini', $u->name);
        $this->assertTrue(Hash::check('sandiBaru99', $u->password));
    }

    public function test_profile_update_without_password_keeps_old_password(): void
    {
        $this->actingAs($this->staff)->put(route('profile.update'), ['name' => 'Linia'])->assertRedirect();
        $this->assertTrue(Hash::check('rahasia123', $this->staff->fresh()->password));
    }

    public function test_profile_validation_failures(): void
    {
        $this->actingAs($this->staff)->put(route('profile.update'), ['name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($this->staff)->put(route('profile.update'), ['name' => 'X', 'password' => 'sandiBaru99', 'password_confirmation' => 'beda'])->assertSessionHasErrors('password');
        $this->actingAs($this->staff)->put(route('profile.update'), ['name' => 'X', 'password' => '12', 'password_confirmation' => '12'])->assertSessionHasErrors('password');
        $this->actingAs($this->staff)->put(route('profile.update'), ['name' => 'X', 'role' => 'admin', 'email' => 'hack@x.id']);   // mass assignment
        $u = $this->staff->fresh();
        $this->assertSame('staff', $u->role);
        $this->assertSame('linia@x.id', $u->email);
    }
}
