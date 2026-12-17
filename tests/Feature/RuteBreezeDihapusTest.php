<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RuteBreezeDihapusTest extends TestCase
{
    public function test_rute_breeze_tidak_ada(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        $this->post('/forgot-password', [])->assertNotFound();
        $this->get('/reset-password/token')->assertNotFound();
        $this->post('/reset-password', [])->assertNotFound();
        $this->get('/verify-email')->assertNotFound();
        $this->get('/confirm-password')->assertNotFound();
    }

    public function test_rute_yang_harus_tetap_ada(): void
    {
        foreach (['login', 'logout', 'password.update', 'password.change', 'password.change.store'] as $nama) {
            $this->assertTrue(Route::has($nama), "Rute {$nama} hilang");
        }
    }

    public function test_halaman_login_tidak_mengirim_prop_reset(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('canResetPassword');
    }
}
