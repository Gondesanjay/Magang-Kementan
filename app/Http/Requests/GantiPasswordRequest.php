<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

// Validasi ganti password pertama kali (routes/web.php: password.change.store).
class GantiPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // rute sudah dilindungi middleware 'auth'
    }

    public function rules(): array
    {
        return [
            'password' => [
                'bail',
                'required',
                'confirmed',
                'min:8',
                function (string $attribute, mixed $value, Closure $fail) {
                    $user = $this->user();

                    if ($user === null) {
                        return;
                    }

                    // Form login pertama tidak punya field password lama,
                    // jadi dibandingkan dengan password tersimpan (sementara).
                    if (Hash::check((string) $value, (string) $user->password)) {
                        $fail('Kata sandi baru tidak boleh sama dengan kata sandi sementara.');
                        return;
                    }

                    $nip = (string) $user->nip;

                    if ($nip !== '' && stripos((string) $value, $nip) !== false) {
                        $fail('Kata sandi tidak boleh mengandung NIP Anda.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required'  => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min'       => 'Password minimal 8 karakter.',
        ];
    }
}
