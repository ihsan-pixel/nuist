<?php

namespace Tests\Feature;

use App\Models\TeacherSubmission;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeacherSubmissionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Migrasi dasar repo tidak lengkap, jadi hanya tabel yang dibutuhkan yang dibuat.
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('role')->nullable();
            $table->string('nuist_id')->nullable();
            $table->unsignedBigInteger('madrasah_id')->nullable();
            $table->timestamp('last_seen')->nullable();
            $table->timestamps();
        });
        Schema::create('madrasahs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        (require database_path('migrations/2026_11_19_000001_create_teacher_submissions_table.php'))->up();
        DB::table('madrasahs')->insert(['id' => 1, 'name' => 'MI Contoh']);
        Storage::fake('public');
    }

    private function actor(string $role): User
    {
        $user = new User;
        $user->forceFill(['name' => $role, 'email' => "$role@example.test", 'role' => $role, 'madrasah_id' => 1])->save();

        return $user;
    }

    private function form(array $override = []): array
    {
        return array_merge([
            'nama' => 'Guru Baru',
            'email' => 'guru.baru@example.test',
            'password' => 'Rahasia@123',
            'password_confirmation' => 'Rahasia@123',
            'surat_permohonan' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf'),
        ], $override);
    }

    public function test_submission_is_saved_and_redirects_to_submission_list(): void
    {
        Mail::fake();

        $this->actingAs($this->actor('admin'))
            ->post(route('tenaga-pendidik.store'), $this->form())
            ->assertRedirect(route('tenaga-pendidik.submissions'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('teacher_submissions', ['status' => 'menunggu_review', 'madrasah_id' => 1]);
    }

    public function test_invalid_submission_reports_errors_and_saves_nothing(): void
    {
        $this->actingAs($this->actor('admin'))
            ->post(route('tenaga-pendidik.store'), $this->form(['password' => 'lemah123', 'password_confirmation' => 'lemah123']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('teacher_submissions', 0);
    }

    public function test_mail_failure_does_not_fail_the_submission(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));

        $this->actingAs($this->actor('admin'))
            ->post(route('tenaga-pendidik.store'), $this->form())
            ->assertRedirect(route('tenaga-pendidik.submissions'));

        $this->assertDatabaseCount('teacher_submissions', 1);
    }

    public function test_approving_a_used_email_shows_an_error(): void
    {
        $admin = $this->actor('admin');
        $submission = TeacherSubmission::create([
            'submitted_by' => $admin->id,
            'madrasah_id' => 1,
            'status' => 'menunggu_review',
            'payload' => ['nama' => 'Duplikat', 'email' => $admin->email],
        ]);

        $this->actingAs($this->actor('super_admin'))
            ->post(route('tenaga-pendidik.submissions.approve', $submission))
            ->assertSessionHas('error');

        $this->assertSame('menunggu_review', $submission->fresh()->status);
    }
}
