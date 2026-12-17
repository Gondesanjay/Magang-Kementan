<?php

namespace Tests\Feature;

use App\Models\LogAudit;
use App\Models\Pegawai;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PasswordSementaraAdminTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->isiRoleUji();
    }

    // Tabel roles di database test kosong, sedangkan pegawais.role_id punya
    // foreign key ke sana. Kolom wajib selain id diisi otomatis.
    private function isiRoleUji(): void
    {
        $kolom = collect(DB::select('SHOW COLUMNS FROM roles'));

        foreach (range(1, 6) as $id) {
            $data = ['id' => $id];

            foreach ($kolom as $k) {
                $wajib = $k->Null === 'NO'
                    && $k->Default === null
                    && !str_contains((string) $k->Extra, 'auto_increment');

                if (!$wajib || $k->Field === 'id') {
                    continue;
                }

                $tipe = strtolower($k->Type);
                if (str_contains($tipe, 'char') || str_contains($tipe, 'text')) {
                    $data[$k->Field] = "Role {$id}";
                } elseif (str_contains($tipe, 'int')) {
                    $data[$k->Field] = $id;
                } elseif (str_contains($tipe, 'timestamp') || str_contains($tipe, 'datetime')) {
                    $data[$k->Field] = now();
                }
            }

            DB::table('roles')->insertOrIgnore($data);
        }
    }

    private function buatPegawai(int $role, string $nip, array $ekstra = []): Pegawai
    {
        return Pegawai::create(array_merge([
            'nip' => $nip,
            'nama' => 'Uji ' . $nip,
            'jabatan' => 'Pengadministrasi Perkantoran',
            'kelompok_substansi' => 'Subbagian Tata Usaha',
            'role_id' => $role,
            'status_aktif' => 'Aktif',
            'status_kepegawaian' => 'PNS',
            'password' => Hash::make('rahasia-lama'),
            'is_first_login' => false,
            'tanggal_masuk' => '2020-01-01',
        ], $ekstra));
    }

    // ---------- RESET ----------

    public function test_reset_memberi_password_acak_bukan_default(): void
    {
        $admin = $this->buatPegawai(5, '199001010000000001');
        $target = $this->buatPegawai(1, '199001010000000002');

        $this->actingAs($admin)
            ->post(route('admin.pegawai.reset-password', $target->id))
            ->assertSessionHas('password_sementara');

        $target->refresh();
        $baru = session('password_sementara')['daftar'][0]['password'];

        $this->assertTrue(Hash::check($baru, $target->password));
        $this->assertFalse(Hash::check('password123', $target->password));
        $this->assertFalse(Hash::check('rahasia-lama', $target->password));
        $this->assertTrue((bool) $target->is_first_login);
    }

    public function test_reset_dicatat_di_log_audit_tanpa_password(): void
    {
        $admin = $this->buatPegawai(5, '199001010000000011');
        $target = $this->buatPegawai(1, '199001010000000012');

        $this->actingAs($admin)
            ->post(route('admin.pegawai.reset-password', $target->id));

        $baru = session('password_sementara')['daftar'][0]['password'];

        $baris = LogAudit::where('aksi', 'reset_password')
            ->where('pegawai_id', $target->id)
            ->first();

        $this->assertNotNull($baris);
        $this->assertSame($admin->id, (int) $baris->admin_id);
        $this->assertStringNotContainsString($baru, json_encode($baris->toArray()));
    }

    public function test_non_admin_tidak_bisa_reset(): void
    {
        $staf = $this->buatPegawai(1, '199001010000000003');
        $target = $this->buatPegawai(1, '199001010000000004');

        $this->actingAs($staf)
            ->post(route('admin.pegawai.reset-password', $target->id))
            ->assertForbidden();

        $target->refresh();
        $this->assertTrue(Hash::check('rahasia-lama', $target->password));
    }

    public function test_admin_tidak_bisa_mereset_admin_lain(): void
    {
        $admin = $this->buatPegawai(5, '199001010000000005');
        $adminLain = $this->buatPegawai(5, '199001010000000006');

        $this->actingAs($admin)
            ->post(route('admin.pegawai.reset-password', $adminLain->id))
            ->assertForbidden();

        $adminLain->refresh();
        $this->assertTrue(Hash::check('rahasia-lama', $adminLain->password));
    }

    // ---------- TAMBAH ----------

    public function test_tambah_pegawai_memakai_password_acak(): void
    {
        $admin = $this->buatPegawai(5, '199001010000000021');

        $this->actingAs($admin)
            ->post(route('admin.pegawai.store'), [
                'nip' => '199505052020121001',
                'nama' => 'Pegawai Baru Uji',
                'kelompok_substansi' => 'Subbagian Tata Usaha',
                'jabatan' => 'Pengadministrasi Perkantoran',
                'status_kepegawaian' => 'PNS',
                'role_id' => 1,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('password_sementara');

        $baru = Pegawai::where('nip', '199505052020121001')->firstOrFail();
        $pw = session('password_sementara')['daftar'][0]['password'];

        $this->assertTrue(Hash::check($pw, $baru->password));
        $this->assertFalse(Hash::check('password123', $baru->password));
        $this->assertTrue((bool) $baru->is_first_login);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'tambah_pegawai',
            'pegawai_id' => $baru->id,
        ]);
    }

    // ---------- IMPOR ----------

    public function test_impor_memberi_password_acak_hanya_untuk_akun_baru(): void
    {
        $admin = $this->buatPegawai(5, '199001010000000031');
        $path = $this->buatFileImpor([
            ['199606062021011001', 'Budi Impor Satu'],
            ['199707072022012002', 'Siti Impor Dua'],
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pegawai.import'), [
                'file' => new UploadedFile($path, 'impor.xlsx', null, null, true),
            ])
            ->assertSessionHas('password_sementara');

        $daftar = session('password_sementara')['daftar'];
        $this->assertCount(2, $daftar);

        foreach ($daftar as $d) {
            $pegawai = Pegawai::where('nip', $d['nip'])->firstOrFail();
            $this->assertTrue(Hash::check($d['password'], $pegawai->password));
            $this->assertFalse(Hash::check('password123', $pegawai->password));
        }

        $this->assertNotSame($daftar[0]['password'], $daftar[1]['password']);
        $this->assertDatabaseHas('log_audit', ['aksi' => 'impor_pegawai']);
    }

    public function test_impor_ulang_tidak_menampilkan_password_dan_tidak_mengubahnya(): void
    {
        $admin = $this->buatPegawai(5, '199001010000000041');
        $path = $this->buatFileImpor([['199808082023011003', 'Andi Impor Tiga']]);
        $file = fn() => new UploadedFile($path, 'impor.xlsx', null, null, true);

        $this->actingAs($admin)->post(route('admin.pegawai.import'), ['file' => $file()]);
        $hashAwal = Pegawai::where('nip', '199808082023011003')->value('password');

        $this->actingAs($admin)
            ->post(route('admin.pegawai.import'), ['file' => $file()])
            ->assertSessionMissing('password_sementara');

        $this->assertSame(
            $hashAwal,
            Pegawai::where('nip', '199808082023011003')->value('password')
        );
    }

    private function buatFileImpor(array $barisData): string
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();

        foreach (['NIP', 'Nama', 'Jabatan', 'Role', 'Kelompok Substansi', 'Status Kepegawaian'] as $i => $h) {
            $sheet->setCellValueExplicit([$i + 1, 1], $h, DataType::TYPE_STRING);
        }

        foreach ($barisData as $r => [$nip, $nama]) {
            $baris = $r + 2;
            $sheet->setCellValueExplicit([1, $baris], $nip, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([2, $baris], $nama, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([3, $baris], 'Pengadministrasi Perkantoran', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([4, $baris], 'Staf', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([5, $baris], 'Subbagian Tata Usaha', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([6, $baris], 'PNS', DataType::TYPE_STRING);
        }

        $path = tempnam(sys_get_temp_dir(), 'impor') . '.xlsx';
        (new Xlsx($ss))->save($path);

        return $path;
    }
}
