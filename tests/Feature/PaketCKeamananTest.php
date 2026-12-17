<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PaketCKeamananTest extends TestCase
{
    use DatabaseTransactions;

    private const PESAN_GENERIK = 'NIP atau kata sandi yang Anda masukkan salah.';

    protected function setUp(): void
    {
        parent::setUp();

        // pegawais.role_id punya foreign key ke roles.id; database test kosong
        $this->seed(\Database\Seeders\RoleSeeder::class);
    }

    private function buat(string $nip, string $password, array $ekstra = []): Pegawai
    {
        return Pegawai::create(array_merge([
            'nip' => $nip,
            'nama' => 'Uji ' . $nip,
            'jabatan' => 'Pengadministrasi Perkantoran',
            'kelompok_substansi' => 'Subbagian Tata Usaha',
            'role_id' => 1,
            'status_aktif' => 'Aktif',
            'status_kepegawaian' => 'PNS',
            'password' => Hash::make($password),
            'is_first_login' => false,
            'tanggal_masuk' => '2020-01-01',
        ], $ekstra));
    }

    // ---------- #4 LOGIN ----------

    public function test_nip_tidak_terdaftar_dan_password_salah_pesannya_sama(): void
    {
        $this->buat('199001010000000101', 'BenarBanget123');

        $this->post('/login', ['nip' => '100000000000000000', 'password' => 'apa-saja'])
            ->assertSessionHasErrors(['nip' => self::PESAN_GENERIK]);

        $this->post('/login', ['nip' => '199001010000000101', 'password' => 'salah-total'])
            ->assertSessionHasErrors(['nip' => self::PESAN_GENERIK]);
    }

    public function test_login_benar_berhasil(): void
    {
        $this->buat('199001010000000102', 'BenarBanget123');

        $this->post('/login', ['nip' => '199001010000000102', 'password' => 'BenarBanget123'])
            ->assertSessionHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_status_nonaktif_tidak_bocor_bila_password_salah(): void
    {
        $this->buat('199001010000000103', 'BenarBanget123', ['status_aktif' => 'Pensiun']);

        $this->post('/login', ['nip' => '199001010000000103', 'password' => 'salah-total'])
            ->assertSessionHasErrors(['nip' => self::PESAN_GENERIK]);
    }

    public function test_status_nonaktif_tampil_hanya_bila_password_benar(): void
    {
        $this->buat('199001010000000104', 'BenarBanget123', ['status_aktif' => 'Pensiun']);

        $this->post('/login', ['nip' => '199001010000000104', 'password' => 'BenarBanget123'])
            ->assertSessionHasErrors('nip');

        $this->assertGuest();
        $this->assertStringContainsString(
            'Pensiun',
            session('errors')->first('nip')
        );
    }

    // ---------- #3 GANTI PASSWORD (LOGIN PERTAMA) ----------

    public function test_ganti_password_sama_dengan_sementara_ditolak(): void
    {
        $user = $this->buat('199001010000000111', 'Sementara123', ['is_first_login' => true]);

        $this->actingAs($user)
            ->post(route('password.change.store'), [
                'password' => 'Sementara123',
                'password_confirmation' => 'Sementara123',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue((bool) $user->fresh()->is_first_login);
    }

    public function test_ganti_password_mengandung_nip_ditolak(): void
    {
        $user = $this->buat('199001010000000112', 'Sementara123', ['is_first_login' => true]);

        $this->actingAs($user)
            ->post(route('password.change.store'), [
                'password' => 'x199001010000000112x',
                'password_confirmation' => 'x199001010000000112x',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_ganti_password_valid_diterima(): void
    {
        $user = $this->buat('199001010000000113', 'Sementara123', ['is_first_login' => true]);

        $this->actingAs($user)
            ->post(route('password.change.store'), [
                'password' => 'BaruAman#2026x',
                'password_confirmation' => 'BaruAman#2026x',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertTrue(Hash::check('BaruAman#2026x', $user->password));
        $this->assertFalse((bool) $user->is_first_login);
    }

    // ---------- #3 GANTI PASSWORD (PROFIL) ----------

    public function test_ubah_password_profil_sama_dengan_lama_ditolak(): void
    {
        $user = $this->buat('199001010000000121', 'Sama12345');

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'Sama12345',
                'password' => 'Sama12345',
                'password_confirmation' => 'Sama12345',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_ubah_password_profil_valid_diterima(): void
    {
        $user = $this->buat('199001010000000122', 'Sama12345');

        $this->actingAs($user)
            ->put(route('password.update'), [
                'current_password' => 'Sama12345',
                'password' => 'LainLagi#9876',
                'password_confirmation' => 'LainLagi#9876',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('LainLagi#9876', $user->fresh()->password));
    }
}
