<?php

namespace Tests\Unit;

use App\Support\Aturan;
use App\Support\Otp;
use App\Support\Phone;
use PHPUnit\Framework\TestCase;

class SupportHelpersTest extends TestCase
{
    public function test_phone_normalization(): void
    {
        $this->assertSame('6281234567890', Phone::normalize('0812-3456-7890'));
        $this->assertSame('6281234567890', Phone::normalize('+62 812 3456 7890'));
        $this->assertSame('6281234567890', Phone::normalize('81234567890'));
        $this->assertNull(Phone::normalize('12345'));
        $this->assertNull(Phone::normalize(null));
    }

    public function test_otp_generation_cooldown_and_validation(): void
    {
        $code = Otp::make();
        $this->assertSame(6, strlen($code));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);

        $this->assertTrue(Otp::canSend(null, 100));
        $this->assertFalse(Otp::canSend(100, 159));
        $this->assertTrue(Otp::canSend(100, 160));

        $hash = password_hash('012345', PASSWORD_DEFAULT);
        $this->assertTrue(Otp::valid('012345', $hash, 500, 0, 400));
        $this->assertFalse(Otp::valid('999999', $hash, 500, 0, 400));
        $this->assertFalse(Otp::valid('012345', $hash, 500, 0, 501));
        $this->assertFalse(Otp::valid('012345', $hash, 500, 5, 400));
    }

    public function test_competition_registration_rules(): void
    {
        $this->assertNull(Aturan::tolak(true, null, '2026-12-14', null, 99));
        $this->assertNull(Aturan::tolak(true, '2026-12-14', '2026-12-14', 8, 7));
        $this->assertSame('Lomba ini tidak dibuka.', Aturan::tolak(false, null, '2026-12-14', null, 0));
        $this->assertSame('Pendaftaran belum dibuka.', Aturan::tolak(true, '2026-12-20', '2026-12-14', null, 0, '2026-12-15'));
        $this->assertSame('Pendaftaran sudah ditutup.', Aturan::tolak(true, '2026-12-13', '2026-12-14', null, 0));
        $this->assertSame('Kuota sudah penuh.', Aturan::tolak(true, null, '2026-12-14', 8, 8));
    }
}
