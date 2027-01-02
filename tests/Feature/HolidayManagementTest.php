<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HolidayManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::getDriverName(), 'Tes ini hanya boleh jalan di sqlite.');

        $this->withoutMiddleware(\App\Http\Middleware\UpdateLastSeen::class);

        Schema::create('holidays', function (Blueprint $t) {
            $t->id();
            $t->date('date');
            $t->string('name');
            $t->string('type')->default('national');
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['date', 'type']);
        });
    }

    private function loginAs(string $role): void
    {
        $user = new User();
        $user->forceFill(['id' => 1, 'role' => $role, 'email_verified_at' => now()]);
        $this->actingAs($user);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'date' => '2027-03-10', 'name' => 'Idul Fitri', 'type' => 'national', 'is_active' => '1',
        ], $overrides);
    }

    public function test_only_super_admin_can_manage_holidays(): void
    {
        foreach (['admin', 'admin_yayasan', 'pengurus', 'tenaga_pendidik'] as $role) {
            $this->loginAs($role);
            $this->post(route('holidays.store'), $this->payload());
            $this->get(route('holidays.index'))->assertDontSee('Daftar Hari Libur');
            $this->assertSame(0, Holiday::count(), $role);
        }

        $this->loginAs('super_admin');
        $this->post(route('holidays.store'), $this->payload())
            ->assertRedirect(route('holidays.index', ['year' => 2027]));
        $this->assertSame(1, Holiday::count());
    }

    public function test_range_creates_one_row_per_day(): void
    {
        $this->loginAs('super_admin');
        $this->post(route('holidays.store'), $this->payload(['end_date' => '2027-03-12']))->assertSessionHasNoErrors();

        $this->assertSame(
            ['2027-03-10', '2027-03-11', '2027-03-12'],
            Holiday::orderBy('date')->get()->map(fn ($h) => $h->date->toDateString())->all()
        );
    }

    public function test_invalid_ranges_and_taken_dates_are_rejected_without_partial_insert(): void
    {
        $this->loginAs('super_admin');
        $this->post(route('holidays.store'), $this->payload(['date' => '2027-03-11']));

        $this->post(route('holidays.store'), $this->payload(['end_date' => '2027-03-12', 'type' => 'joint_leave']))
            ->assertSessionHasErrors('date');
        $this->post(route('holidays.store'), $this->payload(['date' => '2027-04-02', 'end_date' => '2027-04-01']))
            ->assertSessionHasErrors('end_date');
        $this->post(route('holidays.store'), $this->payload(['date' => '2027-04-01', 'end_date' => '2028-04-01']))
            ->assertSessionHasErrors('end_date');
        $this->post(route('holidays.store'), $this->payload(['date' => '2027-04-01', 'type' => 'bebas']))
            ->assertSessionHasErrors('type');

        $this->assertSame(1, Holiday::count());
    }

    public function test_update_and_delete(): void
    {
        $this->loginAs('super_admin');
        $this->post(route('holidays.store'), $this->payload(['end_date' => '2027-03-11']));
        [$first, $second] = Holiday::orderBy('date')->get()->all();

        $this->put(route('holidays.update', $first), $this->payload(['name' => 'Diubah', 'is_active' => '0']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Diubah', $first->fresh()->name);
        $this->assertFalse($first->fresh()->is_active);

        $this->put(route('holidays.update', $first), $this->payload(['date' => '2027-03-11']))
            ->assertSessionHasErrors('date');

        $this->delete(route('holidays.destroy', $second));
        $this->assertNull($second->fresh());
    }

    public function test_inactive_holiday_is_not_counted_as_holiday(): void
    {
        DB::table('holidays')->insert([
            ['date' => '2027-03-10', 'name' => 'A', 'is_active' => true],
            ['date' => '2027-03-11', 'name' => 'B', 'is_active' => false],
        ]);

        $this->assertTrue(Holiday::isHoliday('2027-03-10'));
        $this->assertFalse(Holiday::isHoliday('2027-03-11'));
    }
}
