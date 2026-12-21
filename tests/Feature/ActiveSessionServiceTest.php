<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ActiveSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ActiveSessionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_list_is_limited_to_the_user_and_unexpired_sessions(): void
    {
        config(['session.driver' => 'database', 'session.lifetime' => 120]);
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $activeSince = now()->subMinutes(30)->timestamp;
        $expiredAt = now()->subMinutes(121)->timestamp;

        DB::table('sessions')->insert([
            ['id' => 'current-session', 'user_id' => $user->id, 'ip_address' => '192.0.2.1', 'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0', 'payload' => '', 'last_activity' => $activeSince],
            ['id' => 'other-user-session', 'user_id' => $otherUser->id, 'ip_address' => '192.0.2.2', 'user_agent' => 'Mozilla/5.0 (Linux) Firefox/120.0', 'payload' => '', 'last_activity' => $activeSince],
            ['id' => 'expired-session', 'user_id' => $user->id, 'ip_address' => '192.0.2.3', 'user_agent' => 'Mozilla/5.0 (Macintosh) Safari/17.0', 'payload' => '', 'last_activity' => $expiredAt],
        ]);

        $sessions = app(ActiveSessionService::class)->forUser($user, 'current-session');

        $this->assertCount(1, $sessions);
        $this->assertSame('Windows · Chrome', $sessions->first()['device']);
        $this->assertTrue($sessions->first()['is_current']);
    }
}
