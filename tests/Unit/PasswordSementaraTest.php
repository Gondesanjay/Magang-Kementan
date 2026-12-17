<?php

namespace Tests\Unit;

use App\Support\PasswordSementara;
use PHPUnit\Framework\TestCase;

class PasswordSementaraTest extends TestCase
{
    public function test_panjang_dan_komposisi(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $p = PasswordSementara::buat();
            $this->assertSame(10, strlen($p));
            $this->assertMatchesRegularExpression('/[A-Z]/', $p);
            $this->assertMatchesRegularExpression('/[a-z]/', $p);
            $this->assertMatchesRegularExpression('/\d/', $p);
            $this->assertDoesNotMatchRegularExpression('/[0OIl1]/', $p);
        }
    }

    public function test_panjang_minimum_8(): void
    {
        $this->assertSame(8, strlen(PasswordSementara::buat(3)));
    }

    public function test_tidak_statis(): void
    {
        $hasil = array_map(fn() => PasswordSementara::buat(), range(1, 50));
        $this->assertGreaterThan(45, count(array_unique($hasil)));
        $this->assertNotContains('password123', $hasil);
    }
}
