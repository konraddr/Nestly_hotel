<?php

namespace Tests\Unit;

use App\Services\TwoFactorService;
use PHPUnit\Framework\TestCase;

/**
 * T72 – kody TOTP zgodne z wektorami testowymi RFC 6238 (sekret "12345678901234567890").
 */
class TwoFactorServiceTest extends TestCase
{
    private const SECRET = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function test_codes_match_rfc_6238_vectors(): void
    {
        $service = new TwoFactorService();

        $this->assertSame('287082', $service->codeAt(self::SECRET, 59));
        $this->assertSame('081804', $service->codeAt(self::SECRET, 1111111109));
        $this->assertSame('005924', $service->codeAt(self::SECRET, 1234567890));
        $this->assertSame('279037', $service->codeAt(self::SECRET, 2000000000));
    }

    public function test_generated_secret_verifies_current_code_and_rejects_wrong_one(): void
    {
        $service = new TwoFactorService();
        $secret = $service->generateSecret();

        $this->assertSame(32, strlen($secret));
        $this->assertTrue($service->verify($secret, $service->codeAt($secret)));
        $this->assertFalse($service->verify($secret, 'abcdef'));
        $this->assertFalse($service->verify($secret, '12345'));
    }
}
