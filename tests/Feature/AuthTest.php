<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\User;

class AuthTest extends SpatioTestCase
{
    // ---------- positif ----------
    public function test_approved_user_can_log_in_and_lands_on_dashboard(): void
    {
        $this->post(route('login'), ['email' => 'linia@x.id', 'password' => 'rahasia123'])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($this->staff);
    }

    public function test_unapproved_admin_can_still_log_in(): void
    {
        $this->admin->update(['approved' => false]);
        $this->post(route('login'), ['email' => 'admin@x.id', 'password' => 'rahasia123'])->assertRedirect(route('home'));
        $this->assertAuthenticated();
    }

    public function test_register_creates_unapproved_staff_and_notifies_admins(): void
    {
        $this->post(route('register'), ['name' => 'Budi', 'email' => 'budi@x.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'terms' => 'on'])
            ->assertRedirect(route('login'))->assertSessionHas('status');
        $u = User::where('email', 'budi@x.id')->firstOrFail();
        $this->assertSame('staff', $u->role);
        $this->assertFalse($u->approved);
        $this->assertTrue(AppNotification::where('user_id', $this->admin->id)->where('message', 'like', '%budi@x.id%')->exists());
    }

    public function test_logout_ends_session(): void
    {
        $this->actingAs($this->staff)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // ---------- negatif ----------
    public function test_wrong_password_is_rejected(): void
    {
        $this->post(route('login'), ['email' => 'linia@x.id', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_unknown_email_and_invalid_input_are_rejected(): void
    {
        $this->post(route('login'), ['email' => 'tidakada@x.id', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => 'bukan-email', 'password' => ''])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_unapproved_staff_cannot_log_in(): void
    {
        $this->staff->update(['approved' => false]);
        $this->post(route('login'), ['email' => 'linia@x.id', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_attempts(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post(route('login'), ['email' => 'linia@x.id', 'password' => 'salah'.$i])->assertStatus(302);
        }
        $this->post(route('login'), ['email' => 'linia@x.id', 'password' => 'rahasia123'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_register_validation_failures(): void
    {
        $ok = ['name' => 'Budi', 'email' => 'budi@x.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];
        $this->post(route('register'), ['email' => 'linia@x.id'] + $ok)->assertSessionHasErrors('email');            // email sudah dipakai
        $this->post(route('register'), ['password_confirmation' => 'beda123'] + $ok)->assertSessionHasErrors('password');
        $this->post(route('register'), ['password' => '123', 'password_confirmation' => '123'] + $ok)->assertSessionHasErrors('password');
        $this->post(route('register'), ['name' => ''] + $ok)->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('users', ['email' => 'budi@x.id']);
    }

    public function test_guest_is_redirected_from_every_protected_page(): void
    {
        foreach (['home', 'risk.map', 'risk.analytics', 'risk.prediction', 'incidents.index', 'incidents.create', 'risk.reports',
            'documents.index', 'admin.users', 'notifications.index', 'profile.edit'] as $r) {
            $this->get(route($r))->assertRedirect(route('login'));
        }
        $this->getJson(route('search.suggest', ['q' => 'lampung']))->assertUnauthorized();
        $this->post(route('incidents.store'), $this->incidentData())->assertRedirect(route('login'));
    }
}
