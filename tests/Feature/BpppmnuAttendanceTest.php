<?php

namespace Tests\Feature;

use App\Models\BpppmnuEvent;
use App\Models\BpppmnuEventAttendance;
use App\Models\User;
use App\Services\BpppmnuAttendanceService;
use App\Services\BpppmnuReportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BpppmnuAttendanceTest extends TestCase
{
    private User $member;

    private User $admin;

    private BpppmnuEvent $event;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array', 'session.driver' => 'array']);
        DB::purge('sqlite');
        $this->withoutMiddleware(\App\Http\Middleware\UpdateLastSeen::class);
        $this->travelTo(\Carbon\Carbon::parse('2026-09-11 09:00:00', 'Asia/Jakarta'));
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('app_name');
            $table->string('app_version');
        });
        DB::table('app_settings')->insert(['app_name' => 'NUIST', 'app_version' => 'test']);
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            foreach (['name', 'email', 'password', 'role', 'nuist_id', 'ketugasan', 'no_hp', 'alamat', 'avatar', 'jabatan'] as $field) {
                $table->string($field)->nullable();
            }
            $table->boolean('is_active')->default(true);
            $table->boolean('password_changed')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_09_11_000001_create_bpppmnu_event_tables.php'))->up();
        (require database_path('migrations/2026_09_11_000003_add_bpppmnu_member_flag_to_users_table.php'))->up();
        (require database_path('migrations/2026_09_11_000004_add_bpppmnu_fields_to_users_table.php'))->up();
        (require database_path('migrations/2026_09_11_000005_create_bpppmnu_members_table.php'))->up();
        (require database_path('migrations/2026_09_11_000007_add_location_validation_to_bpppmnu_events.php'))->up();
        (require database_path('migrations/2026_10_10_000001_add_public_attendance_to_bpppmnu_events.php'))->up();
        (require database_path('migrations/2026_10_10_000002_create_bpppmnu_event_guest_invitations.php'))->up();
        (require database_path('migrations/2026_10_11_000001_add_single_use_fields_to_bpppmnu_event_qr_tokens.php'))->up();
        (require database_path('migrations/2026_12_19_000001_create_bpppmnu_event_sessions.php'))->up();
        $this->member = $this->user('pengurus_bpppmnu');
        DB::table('bpppmnu_members')->insert([
            'user_id' => $this->member->id,
            'jabatan' => 'Pengurus',
            'instansi_asal' => 'Yayasan',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->admin = $this->user('admin_yayasan');
        $this->event = BpppmnuEvent::create([
            'name' => 'Rapat BPPPMNU', 'type' => 'Rapat', 'description' => 'Evaluasi program', 'organizer' => 'Yayasan',
            'person_in_charge' => 'Ketua', 'location_name' => 'Aula', 'start_at' => now(), 'end_at' => now()->addHours(2),
            'attendance_open_at' => now()->subHour(), 'attendance_close_at' => now()->addHours(3),
            'status' => 'published', 'created_by' => $this->admin->id,
        ]);
        $this->event->invitations()->create(['user_id' => $this->member->id]);
        $this->token = app(BpppmnuAttendanceService::class)->issue($this->event);
    }

    protected function tearDown(): void
    {
        $this->travelBack();
        parent::tearDown();
    }

    private function user(string $role): User
    {
        return User::create(['name' => 'User '.$role, 'email' => uniqid().'@example.test', 'role' => $role, 'password' => Hash::make('Password1!'), 'is_active' => true]);
    }

    private function scan(?string $token = null)
    {
        return $this->actingAs($this->member)->postJson('/mobile/bpppmnu/kegiatan/'.$this->event->id.'/scan', ['qr_token' => $token ?? $this->token]);
    }

    private function finish(): void
    {
        $this->travelTo(now()->addHours(4));
    }

    public function test_mobile_login_and_redirect(): void
    {
        $this->post('/mobile/login', ['email' => $this->member->email, 'password' => 'Password1!'])->assertRedirect('/mobile/bpppmnu/presensi');
        $this->assertAuthenticatedAs($this->member);
    }

    public function test_desktop_login_and_attendance_route(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->post('/login', ['email' => $this->member->email, 'password' => 'Password1!'])
            ->assertRedirect('/bpppmnu/presensi');

        $this->assertAuthenticatedAs($this->member);
        $this->getJson('/bpppmnu/presensi')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->event->id);
    }

    public function test_alias_domain_login_and_redirect(): void
    {
        $this->post('https://presensi.nuist.id/mobile/login', ['email' => $this->member->email, 'password' => 'Password1!'])->assertRedirect('/mobile/bpppmnu/presensi');
    }

    public function test_teacher_login_is_unchanged(): void
    {
        $teacher = $this->user('tenaga_pendidik');
        $this->post('/mobile/login', ['email' => $teacher->email, 'password' => 'Password1!'])->assertRedirect('/mobile/dashboard');
    }

    public function test_desktop_role_can_login_from_mobile_page(): void
    {
        $superAdmin = $this->user('super_admin');

        $this->post('/mobile/login', ['email' => $superAdmin->email, 'password' => 'Password1!'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($superAdmin);
    }

    public function test_api_login_and_safe_payload(): void
    {
        $this->postJson('/api/mobile/login', ['identifier' => $this->member->email, 'password' => 'Password1!', 'login_as' => 'pengurus_bpppmnu'])
            ->assertOk()->assertJsonPath('mobile_route', '/mobile/bpppmnu/presensi')->assertJsonMissingPath('user.password')->assertJsonStructure(['token']);
    }

    public function test_roles_cannot_access_module_without_permission(): void
    {
        foreach (['tenaga_pendidik', 'pengurus', 'admin', 'siswa', 'dps'] as $role) {
            $user = $this->user($role);
            $this->actingAs($user)->getJson('/mobile/bpppmnu/presensi')->assertForbidden();
            $this->getJson('/admin-yayasan/bpppmnu/kegiatan')->assertForbidden();
        }
        $this->actingAs($this->user('super_admin'))->getJson('/admin-yayasan/bpppmnu/kegiatan')->assertOk();
        $this->actingAs($this->admin)->getJson('/mobile/bpppmnu/presensi')->assertForbidden();
    }

    public function test_new_role_cannot_access_old_pengurus_or_teacher_endpoints(): void
    {
        $this->actingAs($this->member)->getJson('/mobile/pengurus/dashboard')->assertForbidden();
        $this->getJson('/api/mobile/app/teacher/profile')->assertForbidden();
        $this->getJson('/api/mobile/app/pengurus/dashboard')->assertForbidden();
        $this->getJson('/admin-yayasan/bpppmnu/kegiatan')->assertForbidden();
    }

    public function test_only_invited_published_events_are_visible_and_idor_is_blocked(): void
    {
        $other = $this->event->replicate();
        $other->name = 'Rahasia';
        $other->save();
        $draft = $this->event->replicate();
        $draft->status = 'draft';
        $draft->save();
        $draft->invitations()->create(['user_id' => $this->member->id]);
        $this->actingAs($this->member)->getJson('/mobile/bpppmnu/presensi')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $this->event->id);
        $this->getJson('/mobile/bpppmnu/kegiatan/'.$other->id)->assertNotFound();
        $this->getJson('/mobile/bpppmnu/kegiatan/'.$draft->id)->assertNotFound();
    }

    public function test_presensi_page_displays_logged_in_members_barcode(): void
    {
        $this->member->update(['nuist_id' => 'BPP-000123']);

        $this->actingAs($this->member)
            ->get('/mobile/bpppmnu/presensi')
            ->assertOk()
            ->assertSee('Barcode Saya')
            ->assertSee('Tunjukkan kepada penjaga presensi')
            ->assertSee('ID NUIST: BPP-000123')
            ->assertDontSee('Penjaga dapat memindai kode ini')
            ->assertSee(route('mobile.bpppmnu.barcode'));

        $this->get('/mobile/bpppmnu/barcode')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('<svg', false);
    }

    public function test_presensi_page_explains_when_member_has_no_nuist_id(): void
    {
        $this->member->update(['nuist_id' => null]);

        $this->actingAs($this->member)
            ->get('/mobile/bpppmnu/presensi')
            ->assertOk()
            ->assertSee('Barcode belum tersedia')
            ->assertDontSee('<img class="bpp-member-code-image"', false);
    }

    public function test_uninvited_scan_is_rejected(): void
    {
        $this->member = $this->user('pengurus_bpppmnu');
        $this->scan()->assertUnprocessable()->assertJsonPath('message', 'Anda tidak terdaftar sebagai peserta kegiatan ini.');
    }

    public function test_valid_qr_uses_server_time_and_is_idempotent(): void
    {
        $this->scan()->assertOk()->assertJsonPath('duplicate', false);
        $this->scan()->assertOk()->assertJsonPath('duplicate', true)->assertJsonPath('message', 'Anda sudah melakukan presensi pada kegiatan ini.');
        $this->assertDatabaseCount('bpppmnu_event_attendances', 1);
        $this->assertSame(now()->format('Y-m-d H:i:s'), BpppmnuEventAttendance::first()->attended_at->format('Y-m-d H:i:s'));
    }

    public function test_invalid_qr_is_rejected(): void
    {
        $this->scan(str_repeat('a', 64))->assertUnprocessable()->assertJsonPath('message', BpppmnuAttendanceService::INVALID_QR);
    }

    public function test_revoked_qr_is_rejected(): void
    {
        $this->event->qrTokens()->update(['revoked_at' => now()]);
        $this->scan()->assertUnprocessable()->assertJsonPath('message', BpppmnuAttendanceService::INVALID_QR);
    }

    public function test_expired_qr_is_rejected(): void
    {
        $this->event->qrTokens()->update(['expires_at' => now()->subSecond()]);
        $this->scan()->assertUnprocessable()->assertJsonPath('message', BpppmnuAttendanceService::INVALID_QR);
    }

    public function test_before_open_is_rejected(): void
    {
        $this->travelTo(now()->subHours(2));
        $this->scan()->assertUnprocessable()->assertJsonPath('message', 'Presensi kegiatan belum dibuka.');
    }

    public function test_after_close_is_rejected(): void
    {
        $this->event->qrTokens()->update(['expires_at' => now()->addDays(2)]);
        $this->finish();
        $this->scan()->assertUnprocessable()->assertJsonPath('message', 'Waktu presensi kegiatan telah berakhir.');
    }

    public function test_cancelled_event_cannot_be_scanned(): void
    {
        $this->event->update(['status' => 'cancelled']);
        $this->scan()->assertUnprocessable()->assertJsonPath('message', 'Kegiatan telah dibatalkan.');
    }

    public function test_upcoming_and_open_events_are_not_absences(): void
    {
        $this->actingAs($this->member)->getJson('/mobile/bpppmnu/riwayat-presensi')->assertJsonCount(0, 'data');
        $this->travelTo(now()->addHours(2)->addMinute());
        $this->getJson('/mobile/bpppmnu/riwayat-presensi')->assertJsonCount(0, 'data');
        $this->assertSame('Belum Presensi', app(BpppmnuReportService::class)->recap($this->event)['rows'][0]->status);
    }

    public function test_finished_invitation_without_attendance_appears_as_absent(): void
    {
        $this->finish();
        $this->actingAs($this->member)->getJson('/mobile/bpppmnu/riwayat-presensi?status=tidak_hadir')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.attended_at', null);
        $this->assertSame('Tidak Hadir', app(BpppmnuReportService::class)->recap($this->event)['rows'][0]->status);
    }

    public function test_missing_attendance_becomes_absent_immediately_after_attendance_closes(): void
    {
        $this->event->update([
            'attendance_close_at' => now()->subMinute(),
            'end_at' => now()->addHour(),
        ]);

        $this->actingAs($this->member)
            ->getJson('/mobile/bpppmnu/riwayat-presensi')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'tidak_hadir');

        $this->get('/mobile/bpppmnu/riwayat-presensi')
            ->assertOk()
            ->assertSee('Tidak Hadir');

        $this->get('/mobile/bpppmnu/kegiatan/'.$this->event->id)
            ->assertOk()
            ->assertSee('Tidak Hadir')
            ->assertDontSee('Belum Hadir');

        $this->getJson('/mobile/bpppmnu/kegiatan/'.$this->event->id.'/recap')
            ->assertOk()
            ->assertJsonPath('remaining_label', 'Tidak hadir')
            ->assertJsonPath('rows.0.status', 'Tidak Hadir');

        $this->assertSame('Tidak Hadir', app(BpppmnuReportService::class)->recap($this->event)['rows'][0]->status);
    }

    public function test_finished_attended_event_and_history_filters(): void
    {
        $this->scan()->assertOk();
        $this->finish();
        $this->getJson('/mobile/bpppmnu/riwayat-presensi?status=hadir&month=9&year=2026')->assertJsonCount(1, 'data');
        foreach (['status=tidak_hadir', 'month=8', 'year=2025'] as $filter) {
            $this->getJson('/mobile/bpppmnu/riwayat-presensi?'.$filter)->assertJsonCount(0, 'data');
        }
        $this->getJson('/mobile/bpppmnu/riwayat-presensi?month=13')->assertUnprocessable();
        $this->assertSame('Hadir', app(BpppmnuReportService::class)->recap($this->event)['rows'][0]->status);
    }

    public function test_cancelled_events_are_not_absences(): void
    {
        $this->event->update(['status' => 'cancelled']);
        $this->finish();
        $this->actingAs($this->member)->getJson('/mobile/bpppmnu/riwayat-presensi')->assertJsonCount(0, 'data');
    }

    public function test_password_change_checks_old_password_and_confirmation(): void
    {
        $this->actingAs($this->member)->postJson('/mobile/bpppmnu/profil/password', ['current_password' => 'wrong', 'password' => 'NewPassword2!', 'password_confirmation' => 'NewPassword2!'])->assertUnprocessable();
        $this->postJson('/mobile/bpppmnu/profil/password', ['current_password' => 'Password1!', 'password' => 'NewPassword2!', 'password_confirmation' => 'NewPassword2!'])->assertOk();
        $this->assertTrue(Hash::check('NewPassword2!', $this->member->fresh()->password));
    }

    public function test_recap_is_based_on_invitations(): void
    {
        $second = $this->user('pengurus_bpppmnu');
        $this->event->invitations()->create(['user_id' => $second->id]);
        $this->scan();
        $recap = app(BpppmnuReportService::class)->recap($this->event);
        $this->assertSame(2, $recap['total']);
        $this->assertSame(1, $recap['present']);
        $this->assertSame(1, $recap['remaining']);
        $this->assertEquals(50, $recap['percentage']);
    }

    public function test_admin_detail_exposes_live_recap_updates(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin-yayasan/agenda/'.$this->event->id)
            ->assertOk()
            ->assertSee('Pembaruan otomatis aktif')
            ->assertSee('rekap-status');

        $this->scan()->assertOk();

        $this->actingAs($this->admin)
            ->getJson('/admin-yayasan/agenda/'.$this->event->id.'/rekap-status')
            ->assertOk()
            ->assertJsonPath('metrics.registered_present', 1)
            ->assertJsonPath('metrics.remaining', 0)
            ->assertJsonPath('rows.0.name', $this->member->name)
            ->assertJsonPath('rows.0.status', 'Hadir');
    }

    public function test_database_unique_constraints_enforce_integrity(): void
    {
        $this->scan();
        $this->expectException(\Illuminate\Database\QueryException::class);
        $this->event->attendances()->create(['user_id' => $this->member->id, 'attended_at' => now(), 'method' => 'qr']);
    }

    public function test_invitation_unique_constraint(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);
        $this->event->invitations()->create(['user_id' => $this->member->id]);
    }

    public function test_admin_can_open_edit_page_but_cannot_cancel_recorded_attendance(): void
    {
        $this->actingAs($this->admin)->get('/admin-yayasan/bpppmnu/kegiatan/'.$this->event->id.'/edit')->assertOk();
        $this->scan();
        $this->actingAs($this->admin)->postJson('/admin-yayasan/bpppmnu/kegiatan/'.$this->event->id.'/cancel')->assertUnprocessable();
        $this->assertSame('published', $this->event->fresh()->status);
    }

    public function test_admin_can_delete_agenda_and_all_of_its_attendance_data(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bpppmnu/invitations/to-delete.pdf', 'attachment');
        $this->event->update(['attachment' => 'bpppmnu/invitations/to-delete.pdf']);
        $this->scan()->assertOk();

        $guest = $this->event->guestInvitations()->create(['name' => 'Tamu Terhapus']);
        $this->event->guestAttendances()->create([
            'guest_invitation_id' => $guest->id,
            'guest_name' => $guest->name,
            'attended_at' => now(),
            'confirmation_code' => 'DELETE-TEST',
            'request_fingerprint' => hash('sha256', 'delete-test'),
        ]);

        $this->actingAs($this->admin)
            ->get('/admin-yayasan/agenda')
            ->assertOk()
            ->assertSee(route('admin.agenda.destroy', $this->event), false)
            ->assertSee('Seluruh undangan, QR, dan data presensi agenda ini juga akan dihapus', false);

        $this->delete('/admin-yayasan/agenda/'.$this->event->id)
            ->assertRedirect(route('admin.agenda.index'))
            ->assertSessionHas('success', 'Agenda berhasil dihapus.');

        $this->assertDatabaseMissing('bpppmnu_events', ['id' => $this->event->id]);
        $this->assertDatabaseCount('bpppmnu_event_attendances', 0);
        $this->assertDatabaseCount('bpppmnu_event_guest_attendances', 0);
        $this->assertDatabaseCount('bpppmnu_event_invitations', 0);
        $this->assertDatabaseCount('bpppmnu_event_guest_invitations', 0);
        $this->assertDatabaseCount('bpppmnu_event_qr_tokens', 0);
        Storage::disk('local')->assertMissing('bpppmnu/invitations/to-delete.pdf');
    }

    public function test_disabled_account_cannot_scan(): void
    {
        $this->member->update(['is_active' => false]);
        $this->scan()->assertForbidden();
    }

    public function test_api_bearer_access(): void
    {
        $token = $this->member->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/mobile/app/bpppmnu/presensi')->assertOk();
    }

    public function test_private_attachment_requires_invitation(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bpppmnu/invitations/test.pdf', 'test');
        $this->event->update(['attachment' => 'bpppmnu/invitations/test.pdf']);
        $this->actingAs($this->member)->get('/mobile/bpppmnu/kegiatan/'.$this->event->id.'/attachment')->assertDownload();
        $this->actingAs($this->user('pengurus_bpppmnu'))->get('/mobile/bpppmnu/kegiatan/'.$this->event->id.'/attachment')->assertNotFound();
    }

    public function test_issued_tokens_are_hashed_and_rotated(): void
    {
        $next = app(BpppmnuAttendanceService::class)->issue($this->event);
        $this->assertDatabaseHas('bpppmnu_event_qr_tokens', ['token_hash' => hash('sha256', $next)]);
        $this->assertDatabaseMissing('bpppmnu_event_qr_tokens', ['token_hash' => $next]);
        $this->scan()->assertUnprocessable();
        $this->scan($next)->assertOk();
    }

    public function test_all_mobile_pages_render_with_three_menu_items(): void
    {
        foreach (['presensi', 'riwayat-presensi', 'profil', 'kegiatan/'.$this->event->id] as $path) {
            $response = $this->actingAs($this->member)->get('/mobile/bpppmnu/'.$path)->assertOk()->assertSee('Riwayat Presensi')->assertSee('BPPPMNU');
            $doc = new \DOMDocument;
            @$doc->loadHTML($response->getContent());
            $this->assertSame(3, (new \DOMXPath($doc))->query('//nav[@aria-label="Menu utama"]//a')->length);
        }
    }

    public function test_admin_pages_and_qr_render_and_export_downloads(): void
    {
        $this->actingAs($this->admin);
        foreach (['kegiatan', 'pengurus', 'kegiatan/create', 'kegiatan/'.$this->event->id] as $path) {
            $this->get('/admin-yayasan/bpppmnu/'.$path)->assertOk();
        }
        $this->post('/admin-yayasan/bpppmnu/kegiatan/'.$this->event->id.'/qr')->assertOk()->assertSee('<svg', false);
        $this->get('/admin-yayasan/bpppmnu/kegiatan/'.$this->event->id.'/export')->assertDownload();
    }

    private function agendaData(): array
    {
        return ['name' => 'Agenda Baru', 'type' => 'Rapat', 'description' => 'Deskripsi lengkap', 'organizer' => 'Yayasan', 'location_name' => 'Aula',
            'start_at' => now()->addDay()->format('Y-m-d H:i:s'), 'end_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
            'attendance_open_at' => now()->addDay()->subHour()->format('Y-m-d H:i:s'), 'attendance_close_at' => now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),
            'invitees' => [$this->member->id]];
    }

    public function test_admin_creates_updates_publishes_and_cancels_draft(): void
    {
        $this->actingAs($this->admin)->post('/admin-yayasan/bpppmnu/kegiatan', $this->agendaData())->assertRedirect();
        $event = BpppmnuEvent::where('name', 'Agenda Baru')->firstOrFail();
        $this->assertSame('draft', $event->status);
        $this->assertEquals([$this->member->id], $event->invitations()->pluck('user_id')->all());
        $data = $this->agendaData();
        $data['name'] = 'Revisi';
        $this->put('/admin-yayasan/bpppmnu/kegiatan/'.$event->id, $data)->assertRedirect();
        $this->assertSame('Revisi', $event->fresh()->name);
        $this->post('/admin-yayasan/bpppmnu/kegiatan/'.$event->id.'/publish')->assertRedirect();
        $this->assertSame('published', $event->fresh()->status);
        $this->post('/admin-yayasan/bpppmnu/kegiatan/'.$event->id.'/cancel')->assertRedirect();
        $this->assertSame('cancelled', $event->fresh()->status);
    }

    public function test_admin_can_publish_guest_only_agenda_without_invitations(): void
    {
        $data = $this->agendaData();
        $data['name'] = 'Agenda Umum';
        $data['attendance_access_mode'] = 'guest';
        $data['public_name_verification'] = 'none';
        $data['guest_invitees'] = [['name' => 'Tamu Agenda', 'organization' => 'Umum', 'phone' => '08123456789']];
        unset($data['invitees']);

        $this->actingAs($this->admin)->post('/admin-yayasan/bpppmnu/kegiatan', $data)->assertRedirect();
        $event = BpppmnuEvent::where('name', 'Agenda Umum')->firstOrFail();
        $this->assertSame(0, $event->invitations()->count());
        $this->assertSame(1, $event->guestInvitations()->count());
        $this->post('/admin-yayasan/bpppmnu/kegiatan/'.$event->id.'/publish')->assertRedirect();
        $this->assertSame('published', $event->fresh()->status);
    }

    public function test_adding_guest_automatically_enables_hybrid_mode_and_persists_guest(): void
    {
        $data = $this->agendaData();
        $data['name'] = 'Agenda Dengan Tamu Tambahan';
        $data['attendance_access_mode'] = 'registered';
        $data['public_name_verification'] = 'none';
        $data['guest_invitees'] = [[
            'name' => 'Tamu Tambahan',
            'organization' => 'Instansi Tamu',
            'phone' => '081299999999',
        ]];

        $this->actingAs($this->admin)->post('/admin-yayasan/agenda', $data)->assertRedirect();
        $event = BpppmnuEvent::where('name', 'Agenda Dengan Tamu Tambahan')->firstOrFail();

        $this->assertSame('hybrid', $event->attendance_access_mode);
        $this->assertDatabaseHas('bpppmnu_event_guest_invitations', [
            'event_id' => $event->id,
            'name' => 'Tamu Tambahan',
            'organization' => 'Instansi Tamu',
        ]);
    }

    public function test_agenda_can_be_saved_with_manual_guests_without_registered_users(): void
    {
        $data = $this->agendaData();
        $data['name'] = 'Agenda Tamu Tanpa User';
        $data['attendance_access_mode'] = 'registered';
        $data['guest_invitees'] = [['name' => 'Tamu Manual', 'organization' => 'Masyarakat']];
        unset($data['invitees']);

        $this->actingAs($this->admin)->post('/admin-yayasan/agenda', $data)->assertRedirect();

        $event = BpppmnuEvent::where('name', 'Agenda Tamu Tanpa User')->firstOrFail();
        $this->assertSame('guest', $event->attendance_access_mode);
        $this->assertSame(0, $event->invitations()->count());
        $this->assertSame(1, $event->guestInvitations()->count());
    }

    public function test_agenda_still_requires_at_least_one_registered_user_or_guest(): void
    {
        $data = $this->agendaData();
        unset($data['invitees']);

        $this->actingAs($this->admin)->post('/admin-yayasan/agenda', $data)
            ->assertSessionHasErrors('invitees');
    }

    public function test_admin_can_download_template_and_import_multiple_guest_invitations(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin-yayasan/agenda/template-import-tamu')
            ->assertOk()
            ->assertDownload('template-import-tamu-agenda.xlsx');

        $bytes = \Maatwebsite\Excel\Facades\Excel::raw(
            new \App\Exports\BpppmnuGuestInvitationTemplateExport,
            \Maatwebsite\Excel\Excel::XLSX
        );
        $data = $this->agendaData();
        $data['name'] = 'Agenda Import Tamu';
        $data['attendance_access_mode'] = 'registered';
        $data['guest_import'] = UploadedFile::fake()->createWithContent('daftar-tamu.xlsx', $bytes);
        unset($data['invitees']);

        $this->post('/admin-yayasan/agenda', $data)->assertRedirect();

        $event = BpppmnuEvent::where('name', 'Agenda Import Tamu')->firstOrFail();
        $this->assertSame('guest', $event->attendance_access_mode);
        $this->assertSame(2, $event->guestInvitations()->count());
        $this->assertDatabaseHas('bpppmnu_event_guest_invitations', [
            'event_id' => $event->id,
            'name' => 'Ahmad Fauzi',
            'organization' => 'MI Contoh',
        ]);
        $this->assertDatabaseHas('bpppmnu_event_guest_invitations', [
            'event_id' => $event->id,
            'name' => 'Siti Aminah',
            'organization' => 'Fatayat NU',
        ]);

        $this->get('/admin-yayasan/agenda/'.$event->id)
            ->assertOk()
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Siti Aminah')
            ->assertSee('Belum Presensi');
    }

    public function test_admin_can_invite_any_active_user_and_rejects_unsafe_files(): void
    {
        $data = $this->agendaData();
        $data['name'] = 'Agenda Lintas Peran';
        $data['invitees'] = [$this->admin->id];
        $this->actingAs($this->admin)->post('/admin-yayasan/agenda', $data)->assertRedirect();
        $event = BpppmnuEvent::where('name', 'Agenda Lintas Peran')->firstOrFail();
        $this->assertDatabaseHas('bpppmnu_event_invitations', ['event_id' => $event->id, 'user_id' => $this->admin->id]);

        $data = $this->agendaData();
        $data['attachment'] = UploadedFile::fake()->create('script.php', 1, 'application/x-php');
        $this->postJson('/admin-yayasan/bpppmnu/kegiatan', $data)->assertUnprocessable();
    }

    public function test_published_agenda_can_be_updated_and_preserves_invitations(): void
    {
        $data = $this->agendaData();
        $data['name'] = 'Agenda Terbit Diperbarui';
        $this->actingAs($this->admin)->put('/admin-yayasan/bpppmnu/kegiatan/'.$this->event->id, $data)->assertRedirect();
        $this->assertSame('Agenda Terbit Diperbarui', $this->event->fresh()->name);
        $this->assertSame(1, $this->event->invitations()->count());
    }

    public function test_admin_provisions_member_and_cannot_change_other_role(): void
    {
        $data = ['name' => 'Pengurus Baru', 'email' => 'new@example.test', 'is_active' => 1, 'password' => 'NewPassword1!', 'password_confirmation' => 'NewPassword1!', 'role' => 'super_admin'];
        $this->actingAs($this->admin)->post('/admin-yayasan/bpppmnu/pengurus', $data)->assertRedirect();
        $member = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertSame('pengurus_bpppmnu', $member->role);
        $this->assertTrue(Hash::check('NewPassword1!', $member->password));
        $this->putJson('/admin-yayasan/bpppmnu/pengurus/'.$this->admin->id, $data)->assertNotFound();
    }

    public function test_guests_are_redirected_to_mobile_login(): void
    {
        $this->get('/mobile/bpppmnu/presensi')->assertRedirect('/mobile/login');
        $this->getJson('/api/mobile/app/bpppmnu/presensi')->assertUnauthorized();
    }

    public function test_bearer_account_cannot_access_unscoped_legacy_dashboard(): void
    {
        $token = $this->member->createToken('test')->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/mobile/dashboard')->assertForbidden();
    }

    public function test_alias_domain_can_render_presensi_and_logout(): void
    {
        $this->actingAs($this->member)->get('https://presensi.nuist.id/mobile/bpppmnu/presensi')->assertOk();
        $this->post('https://presensi.nuist.id/mobile/bpppmnu/logout')->assertRedirect('/mobile/login');
        $this->assertGuest();
    }

    public function test_web_scan_keeps_csrf_protection(): void
    {
        $this->app['env'] = 'local';
        $this->scan()->assertStatus(419);
        $csrf = str_repeat('s', 40);
        $this->actingAs($this->member)->withSession(['_token' => $csrf])
            ->postJson('/mobile/bpppmnu/kegiatan/'.$this->event->id.'/scan', ['qr_token' => $this->token], ['X-CSRF-TOKEN' => $csrf])->assertOk();
    }

    public function test_public_qr_page_searches_and_records_registered_participant_without_login(): void
    {
        $nonce = str_repeat('n', 48);
        $nonceKey = 'bpppmnu_public_nonce_'.hash('sha256', $this->token);

        $this->get('/hadir/'.$this->token)
            ->assertOk()
            ->assertSee('Cari nama Anda')
            ->assertSee($this->event->name);

        $this->getJson('/hadir/'.$this->token.'/peserta?q=User')
            ->assertOk()
            ->assertJsonPath('data.0.name', $this->member->name)
            ->assertJsonMissingPath('data.0.phone');

        $this->withSession([$nonceKey => $nonce])->post('/hadir/'.$this->token.'/konfirmasi', [
            'participant_type' => 'registered',
            'invitation_id' => $this->event->invitations()->first()->id,
            'nonce' => $nonce,
        ])->assertRedirectContains('/hadir/'.$this->token.'/sukses/');

        $this->assertDatabaseHas('bpppmnu_event_attendances', [
            'event_id' => $this->event->id,
            'user_id' => $this->member->id,
            'method' => 'public_qr_registered',
        ]);
    }

    public function test_public_qr_accepts_guest_only_when_event_allows_it(): void
    {
        $this->event->update(['attendance_access_mode' => 'hybrid']);
        $guestInvitation = $this->event->guestInvitations()->create(['name' => 'Peserta Tamu', 'organization' => 'MI Contoh']);
        $nonce = str_repeat('g', 48);
        $nonceKey = 'bpppmnu_public_nonce_'.hash('sha256', $this->token);

        $this->get('/hadir/'.$this->token)->assertOk();
        $this->getJson('/hadir/'.$this->token.'/peserta?q=Peserta')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'guest')
            ->assertJsonPath('data.0.name', 'Peserta Tamu');

        $this->withSession([$nonceKey => $nonce])->post('/hadir/'.$this->token.'/konfirmasi', [
            'participant_type' => 'guest',
            'guest_invitation_id' => $guestInvitation->id,
            'nonce' => $nonce,
        ])->assertRedirectContains('/hadir/'.$this->token.'/sukses/');

        $this->assertDatabaseHas('bpppmnu_event_guest_attendances', [
            'event_id' => $this->event->id,
            'guest_name' => 'Peserta Tamu',
        ]);
        $this->assertSame(1, app(BpppmnuReportService::class)->recap($this->event)['guests']);
    }

    public function test_public_guest_cannot_type_an_unregistered_name(): void
    {
        $this->event->update(['attendance_access_mode' => 'hybrid']);
        $nonce = str_repeat('u', 48);
        $nonceKey = 'bpppmnu_public_nonce_'.hash('sha256', $this->token);

        $this->get('/hadir/'.$this->token)->assertOk();
        $this->withSession([$nonceKey => $nonce])->post('/hadir/'.$this->token.'/konfirmasi', [
            'participant_type' => 'guest',
            'guest_name' => 'Nama Bebas',
            'nonce' => $nonce,
        ])->assertSessionHasErrors('guest_invitation_id');

        $this->assertDatabaseCount('bpppmnu_event_guest_attendances', 0);
    }

    public function test_public_qr_rejects_invalid_nonce_and_revoked_token(): void
    {
        $this->get('/hadir/'.$this->token)->assertOk();
        $this->post('/hadir/'.$this->token.'/konfirmasi', [
            'participant_type' => 'registered',
            'invitation_id' => $this->event->invitations()->first()->id,
            'nonce' => str_repeat('x', 48),
        ])->assertSessionHasErrors('attendance');

        $this->event->qrTokens()->update(['revoked_at' => now()]);
        $this->get('/hadir/'.$this->token)->assertNotFound();
    }

    public function test_public_qr_is_claimed_once_and_creates_a_successor(): void
    {
        $originalId = $this->event->qrTokens()->sole()->id;

        $this->get('/hadir/'.$this->token)->assertOk();

        $this->assertNotNull($this->event->qrTokens()->findOrFail($originalId)->claimed_at);
        $this->assertSame(2, $this->event->qrTokens()->count());
        $this->assertSame(1, $this->event->qrTokens()->whereNull('claimed_at')->whereNull('revoked_at')->count());

        $this->app['session']->flush();
        $this->get('/hadir/'.$this->token)->assertNotFound();
    }

    public function test_public_qr_claim_is_limited_to_ten_minutes(): void
    {
        $claimKey = 'bpppmnu_public_claim_'.hash('sha256', $this->token);

        $this->get('/hadir/'.$this->token)->assertOk();

        $this->assertSame(now()->addMinutes(10)->timestamp, session($claimKey)['expires_at']);
        $this->travelTo(now()->addMinutes(10)->addSecond());
        $this->getJson('/hadir/'.$this->token.'/peserta?q=User')->assertNotFound();
    }

    public function test_admin_qr_status_returns_the_automatically_rotated_qr(): void
    {
        $oldUrl = route('public.bpppmnu.show', ['token' => $this->token]);
        $this->get('/hadir/'.$this->token)->assertOk();

        $response = $this->actingAs($this->admin)
            ->getJson('/admin-yayasan/agenda/'.$this->event->id.'/qr-status')
            ->assertOk()
            ->assertJsonStructure(['version', 'url', 'svg']);

        $this->assertNotSame($oldUrl, $response->json('url'));
        $this->assertStringContainsString('<svg', $response->json('svg'));
    }

    public function test_export_preserves_ids_and_prevents_spreadsheet_formulas(): void
    {
        $rows = collect([(object) ['name' => '=1+1', 'nuist_id' => '000123', 'jabatan' => 'Ketua', 'status' => 'Hadir', 'attended_at' => '2026-09-11 09:00:00']]);
        $bytes = \Maatwebsite\Excel\Facades\Excel::raw(new \App\Exports\BpppmnuAttendanceExport($rows), \Maatwebsite\Excel\Excel::XLSX);
        $file = tempnam(sys_get_temp_dir(), 'bpp-export');
        try {
            file_put_contents($file, $bytes);
            $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($file)->getActiveSheet();
            $this->assertSame('000123', $sheet->getCell('C2')->getValue());
            $this->assertSame('s', $sheet->getCell('A2')->getDataType());
        } finally {
            unlink($file);
        }
    }

    private function makeSessions(): array
    {
        $first = $this->event->sessions()->create(['title' => 'Sesi 1', 'start_at' => now(), 'end_at' => now()->addHour(), 'attendance_open_at' => now()->subHour(), 'attendance_close_at' => now()->addMinutes(30)]);
        $second = $this->event->sessions()->create(['title' => 'Sesi 2', 'start_at' => now()->addHours(2), 'end_at' => now()->addHours(3), 'attendance_open_at' => now()->addHours(2), 'attendance_close_at' => now()->addHours(3)]);

        return [$first, $second];
    }

    public function test_event_with_sessions_records_one_attendance_per_session(): void
    {
        [$first, $second] = $this->makeSessions();
        $service = app(BpppmnuAttendanceService::class);
        $invitation = $this->event->invitations()->first();

        $result = $service->recordPublicRegistered($invitation, $this->event, $this->token);
        $this->assertFalse($result['duplicate']);
        $this->assertSame($first->id, $result['attendance']->session_id);
        $this->assertTrue($service->recordPublicRegistered($invitation, $this->event, $this->token)['duplicate']);

        $this->travelTo(now()->addHours(2)->addMinute());
        $again = $service->recordPublicRegistered($invitation, $this->event, $this->token);
        $this->assertFalse($again['duplicate']);
        $this->assertSame($second->id, $again['attendance']->session_id);
        $this->assertSame(2, $this->event->attendances()->count());
    }

    public function test_session_window_is_enforced_between_sessions(): void
    {
        $this->makeSessions();
        $service = app(BpppmnuAttendanceService::class);
        $invitation = $this->event->invitations()->first();

        // Sesi 1 sudah ditutup dan sesi 2 belum dibuka, meski jendela event masih terbuka.
        $this->travelTo(now()->addHour());
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $service->recordPublicRegistered($invitation, $this->event, $this->token);
    }

    public function test_closed_session_cannot_be_chosen_explicitly(): void
    {
        [$first, $second] = $this->makeSessions();
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(BpppmnuAttendanceService::class)->recordPublicRegistered($this->event->invitations()->first(), $this->event, $this->token, null, null, $second->id);
    }

    public function test_overlapping_open_sessions_require_a_choice(): void
    {
        [$first] = $this->makeSessions();
        $other = $this->event->sessions()->create(['title' => 'Sesi Paralel', 'start_at' => now(), 'end_at' => now()->addHour(), 'attendance_open_at' => now()->subMinutes(10), 'attendance_close_at' => now()->addHour()]);
        $service = app(BpppmnuAttendanceService::class);
        $invitation = $this->event->invitations()->first();

        try {
            $service->recordPublicRegistered($invitation, $this->event, $this->token);
            $this->fail('Presensi tanpa memilih sesi seharusnya ditolak.');
        } catch (\Illuminate\Validation\ValidationException) {
        }
        $result = $service->recordPublicRegistered($invitation, $this->event, $this->token, null, null, $other->id);
        $this->assertSame($other->id, $result['attendance']->session_id);
    }

    public function test_recap_is_scoped_per_session(): void
    {
        [$first, $second] = $this->makeSessions();
        app(BpppmnuAttendanceService::class)->recordPublicRegistered($this->event->invitations()->first(), $this->event, $this->token);
        $reports = app(BpppmnuReportService::class);

        $this->assertSame(1, $reports->recap($this->event, $first)['present']);
        $this->assertSame(0, $reports->recap($this->event, $second)['present']);
    }

    public function test_event_without_sessions_keeps_single_window_behaviour(): void
    {
        $result = app(BpppmnuAttendanceService::class)->recordPublicRegistered($this->event->invitations()->first(), $this->event, $this->token);
        $this->assertNull($result['attendance']->session_id);
        $this->assertTrue(app(BpppmnuAttendanceService::class)->recordPublicRegistered($this->event->invitations()->first(), $this->event, $this->token)['duplicate']);
    }

    public function test_session_attendance_is_linked_to_its_own_session(): void
    {
        [$first, $second] = $this->makeSessions();
        app(BpppmnuAttendanceService::class)->recordPublicRegistered($this->event->invitations()->first(), $this->event, $this->token);
        $this->assertTrue($first->attendances()->exists());
        $this->assertFalse($second->attendances()->exists());
    }
}
