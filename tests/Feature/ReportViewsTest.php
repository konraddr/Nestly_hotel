<?php

namespace Tests\Feature;

use App\Enums\ReportStatus;
use App\Enums\ReportTitle;
use App\Enums\UserPermission;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportViewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_create_and_show_use_nestly_account_layout(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);

        $this->actingAs($client)
            ->get(route('manage.reports.create'))
            ->assertOk()
            ->assertSee('Nowe zgłoszenie')
            ->assertSee('Typ zgłoszenia')
            ->assertSee('Wyślij zgłoszenie');

        $report = Report::query()->create([
            'user_id' => $client->id,
            'title' => ReportTitle::HotelNieOdpowiada,
            'reason' => 'Hotel nie odpowiada na wiadomości od trzech dni.',
            'status' => ReportStatus::Pending,
        ]);

        $this->actingAs($client)
            ->get(route('manage.reports.show', $report))
            ->assertOk()
            ->assertSee('Zgłoszenie #'.$report->id)
            ->assertSee('Oczekuje')
            ->assertSee('Hotel nie odpowiada na wiadomości')
            ->assertSee('timeline', false);
    }

    public function test_admin_reports_index_uses_host_layout_and_pills(): void
    {
        $admin = User::factory()->create(['permission' => UserPermission::Administrator]);
        $client = User::factory()->create(['permission' => UserPermission::Client]);

        Report::query()->create([
            'user_id' => $client->id,
            'title' => ReportTitle::Inne,
            'reason' => 'Proszę o pomoc w sprawie konta testowego.',
            'status' => ReportStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->get(route('manage.admin.reports.index'))
            ->assertOk()
            ->assertSee('System zgłoszeń')
            ->assertSee('Tryb: Zarządzaj')
            ->assertSee('Oczekuje')
            ->assertSee('Zapisz status');
    }

    public function test_admin_can_change_status_from_index(): void
    {
        $admin = User::factory()->create(['permission' => UserPermission::Administrator]);
        $client = User::factory()->create(['permission' => UserPermission::Client]);

        $report = Report::query()->create([
            'user_id' => $client->id,
            'title' => ReportTitle::Inne,
            'reason' => 'Proszę o pomoc w sprawie konta testowego.',
            'status' => ReportStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->patch(route('manage.admin.reports.update-status', $report), [
                'status' => ReportStatus::Resolved->value,
            ])
            ->assertRedirect();

        $this->assertSame(ReportStatus::Resolved, $report->fresh()->status);
    }
}
