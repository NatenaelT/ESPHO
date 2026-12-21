<?php

namespace Tests\Unit;

use App\Services\Totp;
use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyAndTotpTest extends TestCase
{
    public function test_parses_major_units_into_integer_minor_units(): void
    {
        $this->assertSame(150050, Money::toMinor('1,500.50'));
        $this->assertSame(150000, Money::toMinor('1500'));
        $this->assertSame(10, Money::toMinor('0.1'));
        $this->assertSame('1500.05', Money::toMajorString(150005));
        $this->assertSame('ETB 1,500.50', Money::format(150050));
    }

    public function test_rejects_malformed_amounts(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::toMinor('12.345');
    }

    public function test_totp_matches_rfc_6238_vector(): void
    {
        // RFC 6238 SHA1 seed "12345678901234567890", T=59 -> 94287082 (last 6 digits).
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->assertSame('287082', Totp::code($secret, 59));
        $this->assertFalse(Totp::verify($secret, '000000x'));
    }
}
