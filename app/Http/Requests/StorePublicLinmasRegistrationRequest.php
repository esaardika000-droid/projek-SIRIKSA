<?php

namespace App\Http\Requests;

use App\Models\LinmasRegistrationToken;
use App\Models\WilayahLinmas;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StorePublicLinmasRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $token = $this->route('token');
        abort_unless(is_string($token) && Str::length($token) === 64, 404);

        $tokenHash = hash('sha256', $token);
        $isValidToken = $this->routeIs('public.linmas-registration-unified.store')
            ? LinmasRegistrationToken::query()->where('token_hash', $tokenHash)->exists()
            : WilayahLinmas::query()->where('registration_token_hash', $tokenHash)->exists();

        abort_unless($isValidToken, 404);

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'nama' => ['required', 'string', 'max:255'],
            'jabatan_peran' => ['required', 'string', 'max:255'],
            'no_hp_posko' => ['nullable', 'string', 'max:32'],
            'tanggal_lahir' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.today()->subYears(18)->toDateString(),
            ],
            'sehat_jasmani' => ['accepted'],
            'siap_bertugas' => ['accepted'],
        ];

        if ($this->routeIs('public.linmas-registration-unified.store')) {
            $rules['kecamatan_id'] = ['required', 'integer', Rule::exists('kecamatans', 'id')];
            $rules['wilayah_linmas_id'] = [
                'required',
                'integer',
                Rule::exists('wilayah_linmas', 'id')->where(
                    fn ($query) => $query
                        ->where('kecamatan_id', $this->input('kecamatan_id'))
                        ->whereIn('jenis', WilayahLinmas::JENIS),
                ),
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date_format' => 'Tanggal lahir harus menggunakan format yang valid.',
            'tanggal_lahir.before_or_equal' => 'Usia pendaftar minimal 18 tahun.',
            'sehat_jasmani.accepted' => 'Pernyataan sehat jasmani wajib disetujui.',
            'siap_bertugas.accepted' => 'Pernyataan kesiapan bertugas wajib disetujui.',
            'kecamatan_id.required' => 'Kecamatan wajib dipilih.',
            'kecamatan_id.exists' => 'Kecamatan yang dipilih tidak valid.',
            'wilayah_linmas_id.required' => 'Desa/kelurahan wajib dipilih.',
            'wilayah_linmas_id.exists' => 'Desa/kelurahan harus berada di kecamatan yang dipilih.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tanggal_lahir' => 'tanggal lahir',
            'sehat_jasmani' => 'pernyataan sehat jasmani',
            'siap_bertugas' => 'pernyataan kesiapan bertugas',
            'kecamatan_id' => 'kecamatan',
            'wilayah_linmas_id' => 'desa/kelurahan',
        ];
    }
}
