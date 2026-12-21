<?php

namespace Tests\Feature;

use App\Enums\UserPermission;
use App\Models\Hotel;
use App\Models\HostVerification;
use App\Models\User;
use App\Rules\Nip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T85 – weryfikacja gospodarza: osoba prywatna (ograniczenia) albo firma z NIP, akceptuje tylko Super Admin.
 */
class HostVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function privateData(array $overrides = []): array
    {
        return array_merge([
            'type' => 'private',
            'full_name' => 'Jan Kowalski',
            'phone' => '+48 600 100 200',
            'street' => 'ul. Prosta 1',
            'postal_code' => '00-001',
            'city' => 'Warszawa',
            'statement' => '1',
        ], $overrides);
    }

    private function companyData(array $overrides = []): array
    {
        return $this->privateData(array_merge([
            'type' => 'company',
            'company_name' => 'Kowalski Noclegi',
            'nip' => '526-000-12-46',
        ], $overrides));
    }

    private function approvedHost(string $type): User
    {
        $user = User::factory()->create(['permission' => UserPermission::Owner]);
        $user->hostVerifications()->create(array_merge(collect($this->privateData())->except('statement')->all(), [
            'type' => $type,
            'status' => HostVerification::STATUS_APPROVED,
            'company_name' => $type === 'company' ? 'Firma' : null,
            'nip' => $type === 'company' ? '5260001246' : null,
        ]));

        return $user;
    }

    public function test_nip_checksum_validation(): void
    {
        $this->assertTrue(Nip::isValid('526-000-12-46'));
        $this->assertTrue(Nip::isValid('1234563218'));
        $this->assertFalse(Nip::isValid('1234567890'));
        $this->assertFalse(Nip::isValid('12345'));
    }

    public function test_client_submits_private_request_and_stays_client_until_approved(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);

        $this->actingAs($client)
            ->post(route('host-verification.store'), $this->privateData())
            ->assertRedirect(route('become-host').'#weryfikacja');

        $verification = $client->hostVerifications()->first();
        $this->assertSame(HostVerification::STATUS_PENDING, $verification->status);
        $this->assertSame(UserPermission::Client, $client->fresh()->permission);

        $this->actingAs($client->fresh())
            ->get(route('become-host'))
            ->assertOk()
            ->assertSee('Wniosek czeka na weryfikację');
    }

    public function test_company_request_requires_valid_nip(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);

        $this->actingAs($client)
            ->from(route('become-host'))
            ->post(route('host-verification.store'), $this->companyData(['nip' => '1234567890']))
            ->assertSessionHasErrors('nip');

        $this->actingAs($client)
            ->post(route('host-verification.store'), $this->companyData(['nip' => '']))
            ->assertSessionHasErrors('nip');

        $this->assertSame(0, HostVerification::query()->count());

        $this->actingAs($client)
            ->post(route('host-verification.store'), $this->companyData())
            ->assertSessionHasNoErrors();

        $this->assertSame('5260001246', HostVerification::query()->first()->nip);
    }

    public function test_only_super_admin_can_approve_and_approval_grants_owner_role(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);
        $owner = User::factory()->create(['permission' => UserPermission::Owner]);
        $admin = User::factory()->create(['permission' => UserPermission::Administrator]);
        $verification = $client->hostVerifications()->create(collect($this->privateData())->except('statement')->all() + ['status' => 'pending']);

        $this->actingAs($owner)
            ->patch(route('manage.admin.verifications.approve', $verification))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('manage.admin.index', ['tab' => 'verifications']))
            ->assertOk()
            ->assertSee('Jan Kowalski');

        $this->actingAs($admin)
            ->patch(route('manage.admin.verifications.approve', $verification))
            ->assertRedirect(route('manage.admin.index', ['tab' => 'verifications']));

        $this->assertSame(HostVerification::STATUS_APPROVED, $verification->fresh()->status);
        $this->assertSame(UserPermission::Owner, $client->fresh()->permission);
        $this->assertSame(1, $client->fresh()->notifications()->count());
    }

    public function test_admin_rejects_with_reason_and_user_can_resubmit(): void
    {
        $client = User::factory()->create(['permission' => UserPermission::Client]);
        $admin = User::factory()->create(['permission' => UserPermission::Administrator]);
        $verification = $client->hostVerifications()->create(collect($this->privateData())->except('statement')->all() + ['status' => 'pending']);

        $this->actingAs($admin)
            ->patch(route('manage.admin.verifications.reject', $verification), ['reason' => 'Niepełny adres'])
            ->assertRedirect();

        $this->assertSame(HostVerification::STATUS_REJECTED, $verification->fresh()->status);
        $this->assertSame(UserPermission::Client, $client->fresh()->permission);

        $this->actingAs($client->fresh())
            ->get(route('become-host'))
            ->assertSee('Niepełny adres');

        $this->actingAs($client->fresh())
            ->post(route('host-verification.store'), $this->privateData())
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $client->hostVerifications()->count());
    }

    public function test_private_host_cannot_add_hotel_type_and_has_property_limit(): void
    {
        $host = $this->approvedHost('private');

        $this->assertTrue($host->isPrivateHost());
        $this->assertNotContains('hotel', $host->allowedPropertyTypes());

        $this->actingAs($host)
            ->post(route('manage.wizard.save', ['step' => 1]), ['property_type' => 'hotel'])
            ->assertSessionHasErrors('property_type');

        $this->actingAs($host)
            ->post(route('become-host.store'), ['type' => 'hotel'])
            ->assertRedirect(route('become-host'));

        Hotel::factory()->count(HostVerification::PRIVATE_LIMIT)->create(['owner_id' => $host->id]);

        $this->assertTrue($host->reachedPropertyLimit());

        $this->actingAs($host)
            ->get(route('manage.wizard.step', ['step' => 1]))
            ->assertRedirect(route('manage.hotels.index'));
    }

    public function test_company_host_can_add_hotel_without_limit(): void
    {
        $host = $this->approvedHost('company');

        $this->assertFalse($host->isPrivateHost());
        $this->assertContains('hotel', $host->allowedPropertyTypes());

        Hotel::factory()->count(5)->create(['owner_id' => $host->id]);
        $this->assertFalse($host->reachedPropertyLimit());

        $this->actingAs($host)
            ->post(route('manage.wizard.save', ['step' => 1]), ['property_type' => 'hotel'])
            ->assertSessionHasNoErrors();
    }
}
