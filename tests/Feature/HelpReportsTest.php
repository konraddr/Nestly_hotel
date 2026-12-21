<?php

namespace Tests\Feature;

use App\Enums\UserPermission;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T90 – zgłoszenia ogólne do administratora i limity znaków.
 */
class HelpReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_general_report_reaches_administrators_and_appears_in_my_reports(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);
        $admin = User::factory()->create(['permission' => UserPermission::Administrator]);

        $this->actingAs($client)
            ->get(route('manage.reports.create', ['type' => 'platnosci']))
            ->assertOk()
            ->assertSee('Zgłoszenie do administratora')
            ->assertSee('Płatności i zwroty')
            ->assertSee('0 / 3000');

        $this->actingAs($client)
            ->post(route('manage.reports.store'), [
                'title' => 'platnosci',
                'reason' => 'Pobrano mnie dwa razy za tę samą rezerwację.',
            ])
            ->assertRedirect();

        $report = Report::query()->first();
        $this->assertNull($report->hotel_id);
        $this->assertSame(1, $admin->notifications()->count());

        $this->actingAs($client)
            ->get(route('manage.reports.index'))
            ->assertOk()
            ->assertSee('Pomoc i zgłoszenia')
            ->assertSee('Płatności i zwroty')
            ->assertSee('Nestly (ogólne)');
    }

    public function test_report_reason_has_character_limit(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);

        $this->actingAs($client)
            ->post(route('manage.reports.store'), [
                'title' => 'problem_techniczny',
                'reason' => str_repeat('a', 3001),
            ])
            ->assertSessionHasErrors('reason');

        $this->assertSame(0, Report::query()->count());
    }

    public function test_user_sees_only_own_reports(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);
        $other = User::factory()->create(['permission' => UserPermission::Client]);
        Report::query()->create(['user_id' => $other->id, 'title' => 'konto', 'reason' => 'Cudze zgłoszenie testowe.']);

        $this->actingAs($client)
            ->get(route('manage.reports.index'))
            ->assertOk()
            ->assertDontSee('Cudze zgłoszenie testowe')
            ->assertSee('Nie masz jeszcze zgłoszeń');
    }
}
