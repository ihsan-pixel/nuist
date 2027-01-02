<?php

namespace Tests\Feature;

use App\Models\SmartEvent;
use App\Models\SmartEventCategory;
use App\Models\SmartEventParticipant;
use App\Models\User;
use App\Models\SmartEventMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SmartEventFoundationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\UpdateLastSeen::class);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('app_settings', function (Blueprint $table) { $table->id(); $table->string('app_name')->default('NUIST'); $table->string('app_version')->default('test'); $table->timestamps(); });
        DB::table('app_settings')->insert(['app_name' => 'NUIST', 'app_version' => 'test']);
        // Dibaca oleh sidebar layout utama NUIST.
        Schema::create('ppdb_settings', function (Blueprint $table) { $table->id(); $table->unsignedBigInteger('sekolah_id')->nullable(); $table->integer('tahun')->nullable(); $table->string('slug')->nullable(); });
        Schema::create('madrasahs', function (Blueprint $table) { $table->id(); $table->string('name')->nullable(); });
        Schema::create('users', function (Blueprint $table) { $table->id(); $table->string('name'); $table->string('email')->unique(); $table->string('password'); $table->string('role')->nullable(); $table->string('nuist_id')->nullable(); $table->boolean('is_active')->default(true); $table->timestamps(); });
        (require database_path('migrations/2026_12_05_000001_create_smart_event_foundation_tables.php'))->up();
        (require database_path('migrations/2026_12_05_000002_allow_smart_event_card_replacements.php'))->up();
        (require database_path('migrations/2026_12_05_000003_create_smart_event_registrations.php'))->up();
        (require database_path('migrations/2026_12_05_000004_create_smart_event_import_reports.php'))->up();
        (require database_path('migrations/2026_12_05_000005_create_smart_event_welcome_tables.php'))->up();
        (require database_path('migrations/2026_12_05_000006_harden_smart_event_welcome_claims.php'))->up();
        (require database_path('migrations/2026_12_05_000007_add_welcome_privacy_and_display_audio_fields.php'))->up();
        (require database_path('migrations/2026_12_26_000001_add_display_to_smart_event_welcome_jobs.php'))->up();
        (require database_path('migrations/2026_12_05_000008_add_smart_event_participant_voice_fields.php'))->up();
        (require database_path('migrations/2026_12_11_000001_create_smart_event_sessions.php'))->up();
        (require database_path('migrations/2026_12_30_000001_create_smart_event_doorprize_tables.php'))->up();
    }

    public function test_super_admin_can_create_event_and_participant_isolated_by_event(): void
    {
        $admin = User::create(['name' => 'Smart Admin', 'email' => 'smart@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $this->actingAs($admin)->post('/smart-event/events', ['name' => 'Event Uji', 'timezone' => 'Asia/Jakarta'])->assertRedirect();
        $event = SmartEvent::firstOrFail();
        $category = SmartEventCategory::create(['event_id' => $event->id, 'name' => 'Peserta']);
        SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-00001', 'full_name' => 'Peserta Uji', 'category_id' => $category->id]);
        $this->assertSame(1, $event->participants()->count());
        $this->assertSame(0, SmartEvent::where('id', '!=', $event->id)->withCount('participants')->first()?->participants_count ?? 0);
    }

    public function test_participant_can_be_deleted_only_within_its_event_by_authorized_user(): void
    {
        $admin = User::create(['name' => 'Del Admin', 'email' => 'del@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $other = User::create(['name' => 'Del Other', 'email' => 'delother@example.test', 'password' => Hash::make('secret'), 'role' => 'admin']);
        $event = SmartEvent::create(['name' => 'Del Event', 'slug' => 'del-event', 'status' => 'published', 'created_by' => $admin->id]);
        $otherEvent = SmartEvent::create(['name' => 'Else Event', 'slug' => 'else-event', 'status' => 'published', 'created_by' => $admin->id]);
        $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-00001', 'full_name' => 'Peserta Hapus']);

        $this->actingAs($other)->delete(route('smart-event.participants.destroy', [$event, $participant]))->assertForbidden();
        $this->actingAs($admin)->delete(route('smart-event.participants.destroy', [$otherEvent, $participant]))->assertNotFound();
        $this->assertDatabaseHas('smart_event_participants', ['id' => $participant->id]);

        $this->get(route('smart-event.participants.index', $event))->assertOk()->assertSee(route('smart-event.participants.destroy', [$event, $participant]), false);
        $this->delete(route('smart-event.participants.destroy', [$event, $participant]))->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('smart_event_participants', ['id' => $participant->id]);
        $this->assertDatabaseHas('smart_event_activity_logs', ['event_id' => $event->id, 'action' => 'participant.deleted']);
    }

    public function test_participant_numbers_follow_category(): void
    {
        $admin = User::create(['name' => 'Num Admin', 'email' => 'num@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Num Event', 'slug' => 'num-event', 'status' => 'published', 'created_by' => $admin->id]);
        $vip = SmartEventCategory::create(['event_id' => $event->id, 'name' => 'VIP']);
        $guest = SmartEventCategory::create(['event_id' => $event->id, 'name' => 'Tamu Undangan']);
        $old = [];
        foreach ([['SE-00007', $vip], ['SE-00008', $guest], ['SE-00009', $vip]] as [$number, $category]) {
            $old[] = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => $number, 'full_name' => $number, 'category_id' => $category->id]);
        }
        $numbers = app(\App\Services\SmartEventParticipantNumberService::class);
        $this->assertSame('PAN-01', $numbers->next($event, SmartEventCategory::create(['event_id' => $event->id, 'name' => 'Panitia'])));
        $card = $event->cards()->create(['participant_id' => $old[2]->id, 'card_number' => 'SE-00009-R1', 'token_hash' => hash('sha256', 'num'), 'raw_token' => 'num']);

        $this->actingAs($admin)->post(route('smart-event.participants.renumber', $event))->assertRedirect();
        $this->assertSame(['VIP-01', 'TU-01', 'VIP-02'], $event->participants()->orderBy('id')->pluck('participant_number')->all());
        $this->assertSame('VIP-02-R1', $card->fresh()->card_number);

        $this->post(route('smart-event.participants.store', $event), ['full_name' => 'Baru', 'category_id' => $vip->id])->assertRedirect();
        $this->assertDatabaseHas('smart_event_participants', ['full_name' => 'Baru', 'participant_number' => 'VIP-03']);

        $this->put(route('smart-event.participants.update', [$event, $old[2]]), ['full_name' => 'Pindah', 'category_id' => $guest->id])->assertRedirect();
        $this->assertSame('TU-02', $old[2]->fresh()->participant_number);
        $this->assertSame('TU-02-R1', $card->fresh()->card_number);
    }

    public function test_participant_number_can_be_chosen_by_moving_or_shifting(): void
    {
        $admin = User::create(['name' => 'Seq Admin', 'email' => 'seq@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Seq Event', 'slug' => 'seq-event', 'status' => 'published', 'created_by' => $admin->id]);
        $vip = SmartEventCategory::create(['event_id' => $event->id, 'name' => 'VIP']);
        [$a, $b, $c, $far] = array_map(fn ($n) => SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => sprintf('VIP-%02d', $n), 'full_name' => 'P'.$n, 'category_id' => $vip->id]), [1, 2, 3, 7]);
        $card = $event->cards()->create(['participant_id' => $b->id, 'card_number' => 'VIP-02-R1', 'token_hash' => hash('sha256', 'seq'), 'raw_token' => 'seq']);
        $numbers = fn () => $event->participants()->orderBy('id')->pluck('participant_number')->all();
        $save = fn (SmartEventParticipant $p, array $extra) => $this->actingAs($admin)->put(route('smart-event.participants.update', [$event, $p]), ['full_name' => $p->full_name, 'category_id' => $vip->id] + $extra)->assertRedirect()->assertSessionHasNoErrors();

        // Satu kategori: hanya bertukar.
        $save($c, ['number_seq' => 1, 'number_mode' => 'move']);
        $this->assertSame(['VIP-03', 'VIP-02', 'VIP-01', 'VIP-07'], $numbers());
        // Sisipkan di 1: yang menempel maju, yang di seberang celah tetap.
        $save($far, ['number_seq' => 1, 'number_mode' => 'shift']);
        $this->assertSame(['VIP-04', 'VIP-03', 'VIP-02', 'VIP-01'], $numbers());
        $this->assertSame('VIP-03-R1', $card->fresh()->card_number);
        $this->assertSame('seq', $card->fresh()->raw_token);

        // Peserta baru disisipkan di tengah, lalu peserta baru yang menggusur ke urutan akhir.
        $this->post(route('smart-event.participants.store', $event), ['full_name' => 'Sisip', 'category_id' => $vip->id, 'number_seq' => 2, 'number_mode' => 'shift'])->assertSessionHasNoErrors();
        $this->assertSame(['VIP-05', 'VIP-04', 'VIP-03', 'VIP-01', 'VIP-02'], $numbers());
        $this->post(route('smart-event.participants.store', $event), ['full_name' => 'Gusur', 'category_id' => $vip->id, 'number_seq' => 1, 'number_mode' => 'move'])->assertSessionHasNoErrors();
        $this->assertSame(['VIP-05', 'VIP-04', 'VIP-03', 'VIP-06', 'VIP-02', 'VIP-01'], $numbers());

        $this->get(route('smart-event.participants.edit', [$event, $a]))->assertOk()->assertSee('name="number_seq"', false);
    }

    public function test_old_three_digit_numbers_move_to_two_digits_without_losing_order(): void
    {
        $admin = User::create(['name' => 'Two Admin', 'email' => 'two@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Two Event', 'slug' => 'two-event', 'status' => 'ongoing', 'created_by' => $admin->id]);
        $vip = SmartEventCategory::create(['event_id' => $event->id, 'name' => 'VIP']);
        [$a, $b, $c] = array_map(fn ($n) => SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => $n, 'full_name' => $n, 'category_id' => $vip->id]), ['VIP-003', 'VIP-001', 'VIP-002']);
        $numbers = fn () => $event->participants()->orderBy('id')->pluck('participant_number')->all();

        // Layar undian sudah dua digit walau nomor belum disusun ulang.
        $codes = array_column(app(\App\Services\SmartEventDoorprizeService::class)->state($event)['people'], 'code');
        $this->assertSame(['VIP-01', 'VIP-02', 'VIP-03'], $codes);

        // Nomor lama tetap dianggap terpakai: bertukar, bukan dobel.
        $this->actingAs($admin)->put(route('smart-event.participants.update', [$event, $a]), ['full_name' => 'A', 'category_id' => $vip->id, 'number_seq' => 1, 'number_mode' => 'move'])->assertSessionHasNoErrors();
        $this->assertSame(['VIP-01', 'VIP-03', 'VIP-002'], $numbers());

        $this->post(route('smart-event.participants.renumber', $event))->assertRedirect();
        $this->assertSame(['VIP-01', 'VIP-03', 'VIP-02'], $numbers());

        $a->update(['participant_number' => 'VIP-99']);
        $this->assertSame('VIP-100', app(\App\Services\SmartEventParticipantNumberService::class)->next($event, $vip));
    }

    public function test_participant_list_filters_by_category_and_sorts_by_number(): void
    {
        $admin = User::create(['name' => 'Sort Admin', 'email' => 'sort@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Sort Event', 'slug' => 'sort-event', 'status' => 'published', 'created_by' => $admin->id]);
        $vip = SmartEventCategory::create(['event_id' => $event->id, 'name' => 'VIP']);
        foreach ([['VIP-002', 'Andi', $vip->id], ['VIP-001', 'Zaki', $vip->id], ['SE-001', 'Tanpa', null]] as [$number, $name, $category]) {
            SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => $number, 'full_name' => $name, 'category_id' => $category]);
        }

        $this->actingAs($admin)->get(route('smart-event.participants.index', [$event, 'category_id' => $vip->id]))->assertOk()->assertSeeInOrder(['VIP-001', 'VIP-002'])->assertDontSee('SE-001')->assertSee('Tanpa kategori');
        $this->get(route('smart-event.participants.index', [$event, 'category_id' => 'none']))->assertOk()->assertSee('SE-001')->assertDontSee('Zaki');
    }

    public function test_card_distribution_can_be_cancelled(): void
    {
        $admin = User::create(['name' => 'Bagi Admin', 'email' => 'bagi@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Bagi Event', 'slug' => 'bagi-event', 'status' => 'published', 'created_by' => $admin->id]);
        $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-001', 'full_name' => 'Peserta Bagi']);
        $card = $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'SE-001', 'token_hash' => hash('sha256', 'bagi'), 'raw_token' => 'bagi']);

        $this->actingAs($admin)->post(route('smart-event.cards.status', [$event, $card, 'distributed']))->assertRedirect();
        $this->get(route('smart-event.cards.index', $event))->assertSee('Batalkan bagikan');
        $this->post(route('smart-event.cards.undistribute', [$event, $card]))->assertRedirect();
        $this->assertSame('generated', $card->fresh()->status);
        $this->assertNull($card->fresh()->distributed_at);
        $this->post(route('smart-event.cards.undistribute', [$event, $card]))->assertStatus(422);
    }

    public function test_qr_excel_lists_active_cards_with_images(): void
    {
        $admin = User::create(['name' => 'Xls Admin', 'email' => 'xls@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Xls Event', 'slug' => 'xls-event', 'status' => 'published', 'created_by' => $admin->id]);
        $vip = SmartEventCategory::create(['event_id' => $event->id, 'name' => 'VIP']);
        foreach ([['VIP-002', '=1+1', 'generated'], ['VIP-001', 'Andi', 'printed'], ['VIP-003', 'Dicabut', 'revoked']] as [$number, $name, $status]) {
            $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => $number, 'full_name' => $name, 'category_id' => $vip->id]);
            $event->cards()->create(['participant_id' => $participant->id, 'card_number' => $number, 'token_hash' => hash('sha256', $number), 'raw_token' => hash('sha256', $number), 'status' => $status]);
        }

        $guest = SmartEventCategory::create(['event_id' => $event->id, 'name' => 'Tamu/Undangan', 'sort_order' => 1]);
        foreach ([['TU-001', $guest->id], ['SE-001', null]] as [$number, $categoryId]) {
            $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => $number, 'full_name' => $number, 'category_id' => $categoryId]);
            $event->cards()->create(['participant_id' => $participant->id, 'card_number' => $number, 'token_hash' => hash('sha256', $number), 'raw_token' => hash('sha256', $number)]);
        }

        $response = $this->actingAs($admin)->get(route('smart-event.cards.qr-excel', $event))->assertOk();
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($response->baseResponse->getFile()->getPathname());
        $this->assertSame(['VIP', 'Tamu Undangan', 'Tanpa Kategori'], $book->getSheetNames());
        $this->assertSame('TU-001', $book->getSheet(1)->getCell('A2')->getValue());
        $this->assertCount(1, $book->getSheet(2)->getDrawingCollection());
        $sheet = $book->getSheet(0);

        $this->assertSame(['VIP-001', 'Andi', 'VIP'], [$sheet->getCell('A2')->getValue(), $sheet->getCell('B2')->getValue(), $sheet->getCell('C2')->getValue()]);
        $this->assertSame('=1+1', $sheet->getCell('B3')->getValue());
        $this->assertSame(3, $sheet->getHighestRow());
        $this->assertCount(2, $sheet->getDrawingCollection());
    }

    public function test_qr_check_shows_owner_without_recording_attendance(): void
    {
        $admin = User::create(['name' => 'Cek Admin', 'email' => 'cek@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Cek Event', 'slug' => 'cek-event', 'status' => 'published', 'created_by' => $admin->id]);
        $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'VIP-001', 'full_name' => 'Peserta Cek']);
        $token = str_repeat('c', 64);
        $card = $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'VIP-001', 'token_hash' => hash('sha256', $token), 'raw_token' => $token]);

        $this->actingAs($admin)->get(route('smart-event.cards.check', $event))->assertOk()->assertSee('Tes QR');
        $this->postJson(route('smart-event.cards.check.lookup', $event), ['token' => $token])->assertOk()->assertJson(['name' => 'Peserta Cek', 'number' => 'VIP-001', 'revoked' => false]);
        $this->postJson(route('smart-event.cards.check.lookup', $event), ['token' => 'salah'])->assertNotFound();
        $this->assertSame(0, $event->registrations()->count());
        $this->assertSame('generated', $card->fresh()->status);
    }

    public function test_applause_sound_is_served_to_signed_in_users(): void
    {
        $admin = User::create(['name' => 'Clap', 'email' => 'clap@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $this->actingAs($admin)->get(route('smart-event.sound.applause'))->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
    }

    public function test_doorprize_draws_eligible_participants_once_and_respects_quota(): void
    {
        $admin = User::create(['name' => 'Prize Admin', 'email' => 'prize@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $other = User::create(['name' => 'Prize Other', 'email' => 'prizeother@example.test', 'password' => Hash::make('secret'), 'role' => 'admin']);
        $event = SmartEvent::create(['name' => 'Prize Event', 'slug' => 'prize-event', 'status' => 'ongoing', 'created_by' => $admin->id]);
        $staff = SmartEventCategory::create(['event_id' => $event->id, 'name' => 'Panitia']);
        $make = fn (string $number, array $extra = []) => SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => $number, 'full_name' => 'Nama '.$number] + $extra);
        $first = $make('PES-001'); $second = $make('PES-002'); $excluded = $make('PAN-001', ['category_id' => $staff->id]); $make('PES-003', ['is_active' => false]);

        $this->actingAs($other)->get(route('smart-event.doorprize.index', $event))->assertForbidden();
        $this->actingAs($admin)->get(route('smart-event.doorprize.index', $event))->assertOk()->assertSee('window.DOORPRIZE', false)->assertSee('Nama PES-001', false);

        $prizeId = $this->postJson(route('smart-event.doorprize.prizes.store', $event), ['name' => 'Sepeda', 'quantity' => 2])->assertOk()->json('prizes.0.id');
        $payload = ['prize_id' => $prizeId, 'exclude_categories' => [$staff->id], 'registered_only' => false];
        // Belum ada yang registrasi.
        $this->postJson(route('smart-event.doorprize.draw', $event), ['registered_only' => true] + $payload)->assertStatus(422);

        $winners = [
            $this->postJson(route('smart-event.doorprize.draw', $event), $payload)->assertOk()->json('winner.id'),
            $this->postJson(route('smart-event.doorprize.draw', $event), $payload)->assertOk()->json('winner.id'),
        ];
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $winners);
        $this->postJson(route('smart-event.doorprize.draw', $event), $payload)->assertStatus(422);

        // Tidak hadir membuka satu kuota; yang tidak hadir tidak diundi lagi.
        $draw = \App\Models\SmartEventDraw::firstOrFail();
        $this->postJson(route('smart-event.doorprize.winners.absent', [$event, $draw->id]))->assertOk();
        $this->postJson(route('smart-event.doorprize.draw', $event), $payload)->assertStatus(422);
        $this->assertSame($excluded->id, $this->postJson(route('smart-event.doorprize.draw', $event), ['exclude_categories' => []] + $payload)->assertOk()->json('winner.id'));

        $file = tempnam(sys_get_temp_dir(), 'win');
        file_put_contents($file, $this->get(route('smart-event.doorprize.export', $event))->assertOk()->streamedContent());
        $rows = \PhpOffice\PhpSpreadsheet\IOFactory::load($file)->getActiveSheet()->toArray();
        unlink($file);
        $this->assertCount(4, $rows);
        $this->assertSame(['Sepeda', 'Tidak hadir'], [$rows[1][1], $rows[1][6]]);
        $this->actingAs($other)->get(route('smart-event.doorprize.export', $event))->assertForbidden();
        $this->actingAs($admin);

        $this->postJson(route('smart-event.doorprize.reset', $event))->assertOk()->assertJsonCount(0, 'winners')->assertJsonCount(1, 'prizes');
        $this->deleteJson(route('smart-event.doorprize.prizes.destroy', [$event, $prizeId]))->assertOk()->assertJsonCount(0, 'prizes');
    }

    public function test_non_member_cannot_open_event_detail(): void
    {
        $admin = User::create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $other = User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => Hash::make('secret'), 'role' => 'admin']);
        $event = SmartEvent::create(['name' => 'Private Event', 'slug' => 'private-event', 'status' => 'published', 'created_by' => $admin->id]);
        $this->actingAs($other)->get('/smart-event/events/'.$event->id)->assertForbidden();
    }

    public function test_imports_300_synthetic_participants_and_generates_unique_cards(): void
    {
        $admin = User::create(['name' => 'Bulk Admin', 'email' => 'bulk@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Bulk Event', 'slug' => 'bulk-event', 'status' => 'published', 'created_by' => $admin->id]);
        $csv = "full_name,organization,position,category,greeting_name,group_name,is_vip\n";
        for ($i = 1; $i <= 300; $i++) $csv .= "Peserta {$i},Instansi {$i},Jabatan,Peserta,,Kelompok,0\n";
        $this->actingAs($admin)->post(route('smart-event.participants.import.preview', $event), ['file' => UploadedFile::fake()->createWithContent('participants.csv', $csv)])->assertOk();
        $this->post(route('smart-event.participants.import.confirm', $event))->assertRedirect();
        $this->assertDatabaseHas('smart_event_import_reports', ['event_id' => $event->id, 'total_rows' => 300, 'created_rows' => 300]);
        $this->assertSame(300, $event->participants()->count());
        $this->post(route('smart-event.cards.generate', $event))->assertRedirect();
        $this->assertSame(300, $event->cards()->count());
        $this->assertSame(300, $event->cards()->distinct('token_hash')->count('token_hash'));
        $card = $event->cards()->first();
        $this->get(route('smart-event.cards.qr', [$event, $card]))->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $this->get(route('smart-event.participants.template', $event))->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->get(route('smart-event.participants.export', [$event, 'xlsx' => 1]))->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->get(route('smart-event.participants.export-canva', [$event, 'xlsx' => 1]))->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->get(route('smart-event.registration.monitor', $event))->assertOk();
        $this->post(route('smart-event.cards.revoke', [$event, $card]))->assertRedirect();
        $this->assertSame('revoked', $card->fresh()->status);
        $this->get(route('smart-event.cards.qr', [$event, $card]))->assertNotFound();
        $this->post(route('smart-event.cards.replace', [$event, $card]))->assertRedirect();
        $this->assertSame(301, $event->cards()->count());
    }

    public function test_imports_300_synthetic_participants_from_actual_xlsx(): void
    {
        $admin = User::create(['name' => 'XLSX Admin', 'email' => 'xlsx@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'XLSX Event', 'slug' => 'xlsx-event', 'status' => 'published', 'created_by' => $admin->id]);
        $spreadsheet = new Spreadsheet(); $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['full_name', 'organization', 'position', 'category', 'greeting_name', 'group_name', 'is_vip'], null, 'A1');
        for ($i = 1; $i <= 300; $i++) $sheet->fromArray(["XLSX Peserta {$i}", "Instansi {$i}", 'Jabatan', 'Peserta', '', 'Kelompok', '0'], null, 'A'.($i + 1));
        $path = tempnam(sys_get_temp_dir(), 'smart-event-xlsx-').'.xlsx'; (new Xlsx($spreadsheet))->save($path);
        $file = UploadedFile::fake()->createWithContent('participants.xlsx', file_get_contents($path)); unlink($path);
        $this->actingAs($admin)->post(route('smart-event.participants.import.preview', $event), ['file' => $file])->assertOk();
        $this->post(route('smart-event.participants.import.confirm', $event))->assertRedirect();
        $this->assertSame(300, $event->participants()->count());
    }

    public function test_registration_is_idempotent_and_rejects_revoked_card(): void
    {
        $admin = User::create(['name' => 'Registration Admin', 'email' => 'registration@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Registration Event', 'slug' => 'registration-event', 'status' => 'published', 'created_by' => $admin->id]);
        $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-00001', 'full_name' => 'Scan Test']);
        $raw = bin2hex(random_bytes(32)); $card = $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'SE-00001', 'token_hash' => hash('sha256', $raw), 'raw_token' => $raw]);
        $payload = ['token' => $raw, 'idempotency_key' => 'client-1', 'device_identifier' => 'test-device'];
        $this->actingAs($admin)->postJson(route('smart-event.registration.register', $event), $payload)->assertOk()->assertJsonPath('duplicate', false);
        $this->postJson(route('smart-event.registration.register', $event), ['token' => $raw, 'idempotency_key' => 'client-2'])->assertOk()->assertJsonPath('duplicate', true);
        $this->assertDatabaseCount('smart_event_registrations', 1);
        $this->assertDatabaseCount('smart_event_welcome_jobs', 1);
        $card->update(['status' => 'revoked', 'revoked_at' => now()]);
        $this->postJson(route('smart-event.registration.register', $event), ['token' => $raw, 'idempotency_key' => 'client-3'])->assertUnprocessable();
    }

    public function test_role_matrix_and_cross_event_isolation(): void
    {
        $owner = User::create(['name' => 'Owner Matrix', 'email' => 'matrix-owner@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Matrix Event', 'slug' => 'matrix-event', 'status' => 'published', 'created_by' => $owner->id]);
        $otherEvent = SmartEvent::create(['name' => 'Other Matrix', 'slug' => 'other-matrix', 'status' => 'published', 'created_by' => $owner->id]);
        $roles = ['event_admin' => ['event.manage','participants.manage','access.manage'], 'registration' => ['participants.manage'], 'attendance' => ['attendance.scan'], 'consumption' => ['consumption.scan'], 'protocol' => ['protocol.manage'], 'doorprize' => ['doorprize.manage'], 'display' => ['display.manage'], 'viewer' => ['dashboard.view']];
        foreach ($roles as $role => $permissions) { $user = User::create(['name' => $role, 'email' => $role.'@matrix.test', 'password' => Hash::make('secret'), 'role' => 'admin']); SmartEventMembership::create(['event_id' => $event->id, 'user_id' => $user->id, 'role' => $role, 'permissions' => $permissions]); $this->assertTrue($event->allows($user, $permissions[0])); $this->assertFalse($otherEvent->allows($user, $permissions[0])); }
        $eventAdmin = User::where('email', 'event_admin@matrix.test')->first(); $this->actingAs($eventAdmin)->get(route('smart-event.events.show', $event))->assertOk(); $this->post(route('smart-event.access.store', $event), ['user_id' => $eventAdmin->id, 'role' => 'event_admin'])->assertForbidden();
    }

    public function test_phase5_privacy_opt_out_and_incremental_monitor_cursor(): void
    {
        $admin = User::create(['name'=>'Phase5 Admin','email'=>'phase5@example.test','password'=>Hash::make('secret'),'role'=>'super_admin']); $event=SmartEvent::create(['name'=>'Phase5','slug'=>'phase5','status'=>'published','created_by'=>$admin->id]);
        $p=SmartEventParticipant::create(['event_id'=>$event->id,'participant_number'=>'P5-1','full_name'=>'Private Guest','public_welcome_opt_out'=>true]); $raw=bin2hex(random_bytes(32)); $card=$event->cards()->create(['participant_id'=>$p->id,'card_number'=>'P5-1','token_hash'=>hash('sha256',$raw),'raw_token'=>$raw]);
        $this->actingAs($admin)->postJson(route('smart-event.registration.register',$event),['token'=>$raw,'idempotency_key'=>'p5-1'])->assertOk(); $this->assertDatabaseCount('smart_event_welcome_jobs',0); $this->assertDatabaseCount('smart_event_registrations',1); $this->actingAs($admin)->getJson(route('smart-event.registration.monitor',$event).'?after=0')->assertOk()->assertJsonPath('data.0.participant_id',$p->id);
    }

    public function test_screen_logos_can_be_uploaded_reordered_and_removed(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $admin = User::create(['name' => 'Logo Admin', 'email' => 'logo@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Acara Logo', 'slug' => 'acara-logo', 'status' => 'published', 'created_by' => $admin->id, 'status' => 'published']);
        $upload = fn (array $names) => $this->actingAs($admin)->post(route('smart-event.logos.store', $event), ['logos' => array_map(fn ($name) => \Illuminate\Http\UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')), $names)]);

        $upload(['satu.png', 'dua.png'])->assertSessionHasNoErrors();
        [$first, $second] = $event->refresh()->settings['screen_logos'];
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($first);

        $this->post(route('smart-event.logos.up', [$event, 1]))->assertRedirect();
        $this->assertSame([$second, $first], $event->refresh()->settings['screen_logos']);
        $this->get(route('smart-event.welcome.screen', $event))->assertOk()->assertSeeInOrder([$second, $first]);

        $this->delete(route('smart-event.logos.destroy', [$event, 0]))->assertRedirect();
        $this->assertSame([$first], $event->refresh()->settings['screen_logos']);
        \Illuminate\Support\Facades\Storage::disk('public')->assertMissing($second);

        $upload(array_fill(0, 8, 'penuh.png'))->assertSessionHasErrors('logos');
        $this->actingAs(User::create(['name' => 'Bukan Panitia', 'email' => 'luar@example.test', 'password' => Hash::make('secret'), 'role' => 'admin']))
            ->post(route('smart-event.logos.destroy', [$event, 0]), ['_method' => 'DELETE'])->assertForbidden();
    }

    public function test_welcome_screen_pairs_and_follows_operator_controls(): void
    {
        $admin = User::create(['name' => 'Admin Layar', 'email' => 'layar@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Event Layar', 'slug' => 'event-layar', 'status' => 'published', 'created_by' => $admin->id]);
        $this->actingAs($admin);

        $token = $this->postJson(route('smart-event.displays.register', $event), ['name' => 'Pintu', 'display_identifier' => 'layar-1'])->assertOk()->json('pairing_token');
        $display = ['Authorization' => 'Bearer '.$token];
        $claim = fn () => $this->postJson(route('smart-event.welcome.claim', $event), [], $display)->assertOk();
        $operate = fn (string $action) => $this->post(route('smart-event.welcome.action', [$event, $action]))->assertRedirect();

        $participant = $event->participants()->create(['full_name' => 'Tamu Satu', 'participant_number' => 'L-001']);
        $raw = bin2hex(random_bytes(32));
        $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'L-001', 'token_hash' => hash('sha256', $raw), 'raw_token' => $raw]);
        $this->postJson(route('smart-event.registration.register', $event), ['token' => $raw, 'idempotency_key' => 'layar-reg-1'])->assertSuccessful();

        $operate('pause');
        $claim()->assertJsonPath('job', null)->assertJsonPath('state.paused', true);
        $operate('resume');
        $operate('idle');
        $claim()->assertJsonPath('job', null)->assertJsonPath('state.mode', 'idle');
        $operate('resume');

        $first = $claim()->assertJsonPath('job.participant.full_name', 'Tamu Satu')->assertJsonPath('audio.enabled', true);
        $this->postJson(route('smart-event.welcome.ack', [$event, $first->json('job.id')]), ['status' => 'completed', 'claim_token' => $first->json('claim_token')], $display)->assertOk();
        $claim()->assertJsonPath('job', null);

        $register = fn (string $token, string $key) => $this->postJson(route('smart-event.registration.register', $event), ['token' => $token, 'idempotency_key' => $key]);
        $register($raw, 'layar-reg-2')->assertSuccessful()->assertJsonPath('duplicate', true);
        $claim()->assertJsonPath('notice.kind', 'duplicate')->assertJsonPath('notice.name', 'Tamu Satu');
        $register(str_repeat('0', 64), 'layar-reg-3')->assertUnprocessable();
        $claim()->assertJsonPath('notice.kind', 'failed')->assertJsonPath('notice.name', null);
        $operate('pause');
        $claim()->assertJsonPath('notice', null);
        $operate('resume');
        $this->travel(11)->seconds();
        $claim()->assertJsonPath('notice', null);

        // Lewati atau Ulangi tanpa antrean tidak boleh mengubah mode layar.
        $operate('skip');
        $claim()->assertJsonPath('state.mode', 'standard');
        $operate('replay');
        $claim()->assertJsonPath('job.participant.full_name', 'Tamu Satu');

        $operate('compact');
        $claim()->assertJsonPath('state.mode', 'compact');
        $operate('compact');
        $this->post(route('smart-event.welcome.audio', $event), ['mute' => '1', 'volume' => '0.5']);
        $claim()->assertJsonPath('state.mode', 'standard')->assertJsonPath('audio.enabled', false);

        $this->post(route('smart-event.displays.revoke', [$event, $event->displays()->first()]));
        $this->postJson(route('smart-event.welcome.claim', $event), [], $display)->assertForbidden();
    }

    public function test_welcome_screen_data_keeps_full_name_when_greeting_is_filled(): void
    {
        $admin = User::create(['name' => 'Admin Sapaan', 'email' => 'sapaan@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Event Sapaan', 'slug' => 'event-sapaan', 'status' => 'published', 'created_by' => $admin->id]);
        $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-00001', 'full_name' => 'Ahmad Muslih', 'greeting_name' => 'Yang Kami Hormati']);
        $token = str_repeat('b', 64);
        $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'SE-00001', 'token_hash' => hash('sha256', $token), 'raw_token' => $token]);
        $pairing = $this->actingAs($admin)->postJson(route('smart-event.displays.register', $event), ['name' => 'Layar', 'display_identifier' => 'layar-sapaan'])->json('pairing_token');
        $claim = fn () => $this->postJson(route('smart-event.welcome.claim', $event), [], ['Authorization' => 'Bearer '.$pairing]);
        $register = fn (string $key) => $this->postJson(route('smart-event.registration.register', $event), ['token' => $token, 'idempotency_key' => $key])->assertOk();

        $register('sapaan-1');
        $claim()->assertJsonPath('job.participant.full_name', 'Ahmad Muslih');
        $register('sapaan-2');
        $claim()->assertJsonPath('notice.name', 'Ahmad Muslih');
    }

    public function test_success_sound_is_served_to_signed_in_users(): void
    {
        $admin = User::create(['name' => 'Admin Bunyi', 'email' => 'bunyi@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $this->actingAs($admin)->get(route('smart-event.sound.success'))->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
        $this->get(route('smart-event.sound.duplicate'))->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
    }

    public function test_deleting_an_event_archives_it_and_keeps_its_data(): void
    {
        $admin = User::create(['name' => 'Admin Arsip', 'email' => 'arsip@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $other = User::create(['name' => 'Bukan Super', 'email' => 'arsip-lain@example.test', 'password' => Hash::make('secret'), 'role' => 'admin']);
        $event = SmartEvent::create(['name' => 'Event Hapus', 'slug' => 'event-hapus', 'status' => 'ongoing', 'created_by' => $admin->id]);
        $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-00001', 'full_name' => 'Tetap Ada']);
        $token = str_repeat('c', 64);
        $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'SE-00001', 'token_hash' => hash('sha256', $token), 'raw_token' => $token]);

        $this->actingAs($other)->delete(route('smart-event.events.destroy', $event))->assertForbidden();
        $this->actingAs($admin)->delete(route('smart-event.events.destroy', $event))->assertRedirect(route('smart-event.events.index'));
        $this->assertSame('archived', $event->fresh()->status);
        $this->assertSame(1, $event->participants()->count());
        $this->get(route('smart-event.events.index'))->assertOk()->assertSee('Lihat arsip (1)')->assertDontSee(route('smart-event.events.show', $event));
        $this->get(route('smart-event.dashboard'))->assertOk()->assertDontSee(route('smart-event.events.show', $event));
        $this->get(route('smart-event.events.index', ['status' => 'archived']))->assertOk()->assertSee('Pulihkan');
        $this->postJson(route('smart-event.registration.register', $event), ['token' => $token, 'idempotency_key' => 'arsip-1'])->assertUnprocessable();

        $this->post(route('smart-event.events.restore', $event))->assertRedirect(route('smart-event.events.show', $event));
        $this->assertSame('ongoing', $event->fresh()->status);
        $this->get(route('smart-event.events.show', $event))->assertOk()->assertSee('Hapus');
    }

    public function test_sessions_record_attendance_once_per_session(): void
    {
        $admin = User::create(['name' => 'Admin Sesi', 'email' => 'sesi@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Event Dua Hari', 'slug' => 'event-sesi', 'status' => 'ongoing', 'timezone' => 'Asia/Jakarta', 'created_by' => $admin->id]);
        $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-00001', 'full_name' => 'Peserta Sesi', 'is_vip' => true]);
        $token = str_repeat('d', 64);
        $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'SE-00001', 'token_hash' => hash('sha256', $token), 'raw_token' => $token]);
        $this->actingAs($admin);
        $register = fn (string $key) => $this->postJson(route('smart-event.registration.register', $event), ['token' => $token, 'idempotency_key' => $key]);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-12 07:30', 'Asia/Jakarta'));
        $this->post(route('smart-event.sessions.store', $event), ['name' => 'Hari 1', 'date' => '2026-12-12', 'opens' => '07:00', 'closes' => '10:00'])->assertSessionHasNoErrors();
        $this->post(route('smart-event.sessions.store', $event), ['name' => 'Hari 2', 'date' => '2026-12-13', 'opens' => '07:00', 'closes' => '10:00'])->assertSessionHasNoErrors();
        $this->post(route('smart-event.sessions.store', $event), ['name' => 'Salah', 'date' => '2026-12-13', 'opens' => '10:00', 'closes' => '09:00'])->assertSessionHasErrors('closes');
        [$first, $second] = $event->sessions()->orderBy('opens_at')->get()->all();

        $register('s1')->assertOk()->assertJson(['duplicate' => false, 'session' => 'Hari 1']);
        $register('s2')->assertOk()->assertJson(['duplicate' => true, 'session' => 'Hari 1']);

        // Di luar jadwal ditolak, kecuali panitia membuka sesi secara manual.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-12 14:00', 'Asia/Jakarta'));
        $register('s3')->assertUnprocessable()->assertJsonPath('message', 'Belum ada sesi presensi yang dibuka.');
        $this->post(route('smart-event.sessions.activate', [$event, $second]))->assertRedirect();
        $register('s4')->assertOk()->assertJson(['duplicate' => false, 'session' => 'Hari 2']);
        $this->post(route('smart-event.sessions.automatic', $event))->assertRedirect();

        $this->assertSame(1, $event->registrations()->count());
        $this->assertSame(2, $event->welcomeJobs()->count());
        $this->assertSame(1, \App\Models\SmartEventVipNotification::where('event_id', $event->id)->count());
        $this->assertSame(1, $first->attendances()->count());
        $this->delete(route('smart-event.sessions.destroy', [$event, $first]))->assertSessionHasErrors('session');

        $this->get(route('smart-event.sessions.index', $event))->assertOk()->assertSee('Hari 2');
        $csv = $this->get(route('smart-event.sessions.export', $event))->assertOk()->streamedContent();
        $this->assertStringContainsString('Hari 1 (12/12)', $csv);
        $this->assertStringContainsString('12/12/2026 07:30', $csv);
        $this->get(route('smart-event.registration.desk', $event))->assertOk()->assertSee('Belum ada sesi presensi yang dibuka');
        $this->get(route('smart-event.registration.kiosk', $event))->assertOk();
    }

    public function test_cards_are_accepted_only_while_the_event_is_open(): void
    {
        $admin = User::create(['name' => 'Admin Status', 'email' => 'status@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Event Status', 'slug' => 'event-status', 'status' => 'draft', 'created_by' => $admin->id]);
        $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-00001', 'full_name' => 'Peserta Status']);
        $token = str_repeat('e', 64);
        $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'SE-00001', 'token_hash' => hash('sha256', $token), 'raw_token' => $token]);
        $this->actingAs($admin);
        $register = fn () => $this->postJson(route('smart-event.registration.register', $event), ['token' => $token, 'idempotency_key' => 'st']);

        $register()->assertUnprocessable()->assertJsonPath('message', 'Event belum diterbitkan.');
        $this->post(route('smart-event.events.status', [$event, 'published']));
        $this->post(route('smart-event.events.status', [$event, 'ongoing']));
        $this->get(route('smart-event.events.show', $event))->assertOk()->assertSee('Selesaikan event');
        $this->post(route('smart-event.events.status', [$event, 'completed']));
        $register()->assertUnprocessable()->assertJsonPath('message', 'Event sudah selesai.');
    }

    public function test_reimporting_participants_without_organization_skips_duplicates(): void
    {
        $admin = User::create(['name' => 'Admin Import', 'email' => 'reimport@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Event Import', 'slug' => 'event-reimport', 'created_by' => $admin->id]);
        $this->actingAs($admin);
        foreach (range(1, 2) as $round) {
            $this->post(route('smart-event.participants.import.preview', $event), ['file' => UploadedFile::fake()->createWithContent('p.csv', "full_name,organization\nTanpa Instansi,\n")])->assertOk();
            $this->post(route('smart-event.participants.import.confirm', $event))->assertRedirect();
        }
        $this->assertSame(1, $event->participants()->count());
    }

    public function test_kiosk_page_is_restricted_and_registration_returns_participant_details(): void
    {
        $admin = User::create(['name' => 'Kiosk Admin', 'email' => 'kiosk@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $other = User::create(['name' => 'Other', 'email' => 'kiosk-other@example.test', 'password' => Hash::make('secret'), 'role' => 'admin']);
        $event = SmartEvent::create(['name' => 'Kiosk Event', 'slug' => 'kiosk-event', 'status' => 'published', 'created_by' => $admin->id]);
        $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-00001', 'full_name' => 'Peserta Kiosk', 'organization' => 'MI Contoh', 'position' => 'Guru']);
        $token = str_repeat('a', 64);
        $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'SE-00001', 'token_hash' => hash('sha256', $token), 'raw_token' => $token]);

        $svg = $this->actingAs($admin)->get(route('smart-event.cards.qr', [$event, $event->cards()->first()]))->getContent();
        $this->assertMatchesRegularExpression('/viewBox="(-?\d+) \1 (\d+) \2"/', $svg);
        $this->assertStringContainsString('data:image/png;base64,', $svg);
        $this->get(route('smart-event.cards.index', $event))->assertOk()->assertSee('id="seQrModal"', false)->assertSee('data-qr-number="SE-00001"', false);
        $this->actingAs($other)->get(route('smart-event.registration.kiosk', $event))->assertForbidden();
        $this->actingAs($admin)->get(route('smart-event.registration.kiosk', $event))->assertOk()->assertSee('Mulai Pemindaian')->assertSee('seQrReader', false);
        $this->get(route('smart-event.registration.desk', $event))->assertOk()->assertSee('Mode HP (kiosk)')->assertSee('seQrReader', false);
        $this->postJson(route('smart-event.registration.register', $event), ['token' => $token, 'idempotency_key' => 'kiosk-1'])
            ->assertOk()->assertJson(['name' => 'Peserta Kiosk', 'organization' => 'MI Contoh', 'position' => 'Guru', 'duplicate' => false]);
    }

    public function test_participant_can_be_deactivated_and_latest_card_is_used_in_safe_exports(): void
    {
        $admin = User::create(['name' => 'Admin Kartu', 'email' => 'kartu@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Event Kartu', 'slug' => 'event-kartu', 'status' => 'published', 'created_by' => $admin->id]);
        $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-00001', 'full_name' => '=1+1']);
        $old = $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'SE-00001', 'token_hash' => hash('sha256', 'lama'), 'raw_token' => 'lama']);
        $this->actingAs($admin);

        $this->post(route('smart-event.cards.replace', [$event, $old]))->assertRedirect();
        $this->assertSame('SE-00001-R1', $participant->fresh()->card->card_number);
        $this->assertSame(1, $event->participants()->whereHas('card', fn ($q) => $q->where('status', 'generated'))->count());
        $this->assertSame(0, $event->participants()->whereHas('card', fn ($q) => $q->where('status', 'revoked'))->count());

        foreach ([route('smart-event.participants.export-canva', $event), route('smart-event.registration.monitor', [$event, 'export' => 1])] as $url) {
            $csv = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString("'=1+1", $csv);
        }
        $this->assertStringContainsString('SE-00001-R1', $this->get(route('smart-event.participants.export-canva', $event))->getContent());

        $this->get(route('smart-event.participants.edit', [$event, $participant]))->assertOk()->assertSee('name="is_active" value="0"', false);
        $this->put(route('smart-event.participants.update', [$event, $participant]), ['full_name' => 'Peserta Nonaktif', 'is_active' => '0'])->assertRedirect();
        $this->assertFalse($participant->fresh()->is_active);
    }

    public function test_attendance_role_can_scan_but_cannot_manage_participants(): void
    {
        $admin = User::create(['name' => 'Admin Akses', 'email' => 'akses@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $officer = User::create(['name' => 'Petugas', 'email' => 'petugas@example.test', 'password' => Hash::make('secret'), 'role' => 'admin']);
        $event = SmartEvent::create(['name' => 'Event Petugas', 'slug' => 'event-petugas', 'status' => 'published', 'created_by' => $admin->id]);
        $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-00001', 'full_name' => 'Peserta Scan']);
        $token = str_repeat('b', 64);
        $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'SE-00001', 'token_hash' => hash('sha256', $token), 'raw_token' => $token]);
        $this->actingAs($admin)->post(route('smart-event.access.store', $event), ['user_id' => $officer->id, 'role' => 'attendance'])->assertRedirect();

        $this->actingAs($officer);
        $this->get(route('smart-event.dashboard'))->assertOk()->assertSee('Meja registrasi');
        $this->get(route('smart-event.registration.desk', $event))->assertOk()->assertDontSee('Tambah on-site');
        $this->get(route('smart-event.registration.kiosk', $event))->assertOk();
        $this->postJson(route('smart-event.registration.register', $event), ['token' => $token, 'idempotency_key' => 'p-1'])->assertOk();
        $this->get(route('smart-event.participants.index', $event))->assertForbidden();
        $this->get(route('smart-event.registration.onsite', $event))->assertForbidden();
        $this->get(route('smart-event.registration.monitor', $event))->assertForbidden();
    }

    public function test_each_screen_gets_its_own_queue_according_to_its_audience(): void
    {
        $admin = User::create(['name' => 'Admin Layar', 'email' => 'layar@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $operator = User::create(['name' => 'Operator Layar', 'email' => 'operator-layar@example.test', 'password' => Hash::make('secret'), 'role' => 'admin']);
        $event = SmartEvent::create(['name' => 'Event Layar', 'slug' => 'event-layar', 'status' => 'published', 'created_by' => $admin->id]);
        $this->actingAs($admin);
        $pair = fn (string $name) => ['Authorization' => 'Bearer '.$this->postJson(route('smart-event.displays.register', $event), ['name' => $name, 'display_identifier' => $name])->json('pairing_token')];
        $screens = ['vip' => $pair('vip'), 'a' => $pair('a'), 'b' => $pair('b')];
        $model = fn (string $name) => $event->displays()->where('name', $name)->first();
        foreach (['vip' => ['vip'], 'a' => ['regular'], 'b' => ['regular']] as $name => $audience) {
            $this->post(route('smart-event.displays.settings', [$event, $model($name)]), ['audience' => $audience, 'sound' => '1'])->assertRedirect();
        }
        $scan = function (string $name, bool $vip, string $char) use ($event) {
            $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-'.$char, 'full_name' => $name, 'is_vip' => $vip]);
            $token = str_repeat($char, 64);
            $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'SE-'.$char, 'token_hash' => hash('sha256', $token), 'raw_token' => $token]);
            $this->postJson(route('smart-event.registration.register', $event), ['token' => $token, 'idempotency_key' => $char])->assertOk();
        };
        $claim = fn (string $screen) => $this->postJson(route('smart-event.welcome.claim', $event), [], $screens[$screen])->assertOk();

        $scan('Tamu VIP', true, '1');
        $scan('Peserta Biasa', false, '2');

        $claim('vip')->assertJsonPath('job.participant.full_name', 'Tamu VIP')->assertJsonPath('audio.enabled', true);
        // Dua layar peserta sama-sama menampilkan nama yang sama.
        $claim('a')->assertJsonPath('job.participant.full_name', 'Peserta Biasa');
        $claim('b')->assertJsonPath('job.participant.full_name', 'Peserta Biasa');
        $this->assertSame(3, $event->welcomeJobs()->count());

        // "Lewati" menutup satu kedatangan di semua layar sekaligus.
        $this->post(route('smart-event.welcome.action', [$event, 'skip']));
        $this->assertSame(1, $event->welcomeJobs()->where('status', 'skipped')->distinct()->count('participant_id'));
        $skipped = $event->welcomeJobs()->where('status', 'skipped')->first();
        $this->assertSame(0, $event->welcomeJobs()->where('registration_id', $skipped->registration_id)->whereIn('status', ['pending', 'playing'])->count());

        // Layar yang lama terputus tidak memutar nama basi.
        $scan('Peserta Lama', false, '3');
        $this->travel(10)->minutes();
        $claim('a')->assertJsonPath('job', null);
        $this->travelBack();

        $this->actingAs($operator)->post(route('smart-event.displays.settings', [$event, $model('a')]), ['audience' => ['vip']])->assertForbidden();
        $this->actingAs($admin)->post(route('smart-event.displays.settings', [$event, $model('a')]), ['audience' => []])->assertSessionHasErrors('audience');
        $this->get(route('smart-event.displays.index', $event))->assertOk()->assertSee('name="audience[]"', false);
        $this->get(route('smart-event.welcome.controller', $event))->assertOk();
        $this->get(route('smart-event.attendance.dashboard', $event))->assertOk();
    }

    public function test_screen_can_scan_cards_and_list_attendees(): void
    {
        $admin = User::create(['name' => 'Admin Scan', 'email' => 'scan-layar@example.test', 'password' => Hash::make('secret'), 'role' => 'super_admin']);
        $event = SmartEvent::create(['name' => 'Event Scan', 'slug' => 'event-scan', 'status' => 'published', 'created_by' => $admin->id]);
        $this->actingAs($admin);
        $pair = fn (string $name) => $this->postJson(route('smart-event.displays.register', $event), ['name' => $name, 'display_identifier' => 'scan-'.$name])->json('pairing_token');
        [$gate, $other] = [$pair('gate'), $pair('other')];
        $screen = $event->displays()->where('name', 'gate')->first();
        $make = function (string $char, array $attributes) use ($event) {
            $participant = SmartEventParticipant::create(['event_id' => $event->id, 'participant_number' => 'SE-'.$char, ...$attributes]);
            $token = str_repeat($char, 64);
            $event->cards()->create(['participant_id' => $participant->id, 'card_number' => 'SE-'.$char, 'token_hash' => hash('sha256', $token), 'raw_token' => $token]);

            return $token;
        };
        $open = $make('1', ['full_name' => 'Peserta Terbuka']);
        $private = $make('2', ['full_name' => 'Peserta Tertutup']);
        $hidden = SmartEventParticipant::where('full_name', 'Peserta Tertutup')->first();
        $this->put(route('smart-event.participants.update', [$event, $hidden]), ['full_name' => 'Peserta Tertutup', 'is_active' => '1', 'public_welcome_opt_out' => '1'])->assertRedirect();
        $scan = fn (string $token, ?string $display) => $this->postJson(route('smart-event.registration.register', $event), ['token' => $token, 'idempotency_key' => substr($token, 0, 8), 'display_token' => $display]);
        $as = fn (string $token) => ['Authorization' => 'Bearer '.$token];
        $list = fn () => $this->postJson(route('smart-event.welcome.attendees', $event), [], $as($gate));

        // Sebelum diizinkan super admin, scan dan daftar hadir ditolak.
        $scan($open, $gate)->assertForbidden();
        $list()->assertForbidden();
        $this->post(route('smart-event.displays.settings', [$event, $screen]), ['audience' => ['vip', 'regular'], 'sound' => '1', 'scan' => 'usb', 'list' => '1'])->assertRedirect();
        $this->postJson(route('smart-event.welcome.claim', $event), [], $as($gate))->assertJsonPath('display.scan', 'usb')->assertJsonPath('display.list', true)->assertJsonPath('can_scan', true);

        $scan($open, $gate)->assertOk()->assertJsonPath('name', 'Peserta Terbuka');
        // Hasil sudah tampil di layar tempat scan, jadi hanya layar lain yang diantrekan.
        $this->postJson(route('smart-event.welcome.claim', $event), [], $as($gate))->assertJsonPath('job', null);
        $this->postJson(route('smart-event.welcome.claim', $event), [], $as($other))->assertJsonPath('job.participant.full_name', 'Peserta Terbuka');
        $scan($open, $gate)->assertOk()->assertJsonPath('duplicate', true);
        $scan(str_repeat('9', 64), $gate)->assertUnprocessable();
        $this->assertSame(0, $event->activities()->whereIn('action', ['registration.duplicate', 'registration.failed'])->count());

        $scan($private, $gate)->assertOk()->assertJsonPath('on_screen', false);
        $list()->assertOk()->assertJsonPath('arrived', 2)->assertJsonPath('total', 2)->assertJsonCount(1, 'items')->assertJsonPath('items.0.name', 'Peserta Terbuka')->assertDontSee('Peserta Tertutup');

        // Yang terakhir presensi tampil paling atas, lengkap dengan nama sesinya; di luar jam sesi tetap terlihat.
        $later = $make('3', ['full_name' => 'Peserta Sesi']);
        $session = $event->sessions()->create(['name' => 'Sesi Siang', 'opens_at' => now()->subHour(), 'closes_at' => now()->addHour()]);
        $this->travel(1)->minutes();
        $scan($open, $gate)->assertOk();
        $this->travel(1)->minutes();
        $scan($later, $gate)->assertOk();
        $list()->assertJsonPath('session', 'Sesi Siang')->assertJsonPath('items.0.name', 'Peserta Sesi')->assertJsonPath('items.0.session', 'Sesi Siang')->assertJsonPath('items.1.name', 'Peserta Terbuka');
        $this->travel(2)->hours();
        $list()->assertJsonPath('closed', true)->assertJsonPath('arrived', 2)->assertJsonPath('items.0.session', $session->name);
        $this->travelBack();

        $this->get(route('smart-event.welcome.screen', $event))->assertOk()->assertSee('sc-panel', false)->assertSee('seQrReader', false);
        $this->get(route('smart-event.displays.index', $event))->assertOk()->assertSee('name="scan"', false);
    }
}
