<?php

namespace App\Http\Requests\PublicSite;

use Illuminate\Foundation\Http\FormRequest;

class StoreInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{8,30}$/', 'required_without:email'],
            'email' => ['nullable', 'string', 'email:rfc', 'max:255', 'required_without:phone'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'consent' => ['accepted'],
            // Honeypot: real visitors never see or fill this field.
            'website' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda kurung, tanda hubung, atau + di depan.',
            'phone.max' => 'Nomor telepon terlalu panjang.',
            'phone.required_without' => 'Isi nomor telepon atau email agar kami dapat menghubungi Anda.',
            'email.email' => 'Alamat email tidak valid.',
            'email.max' => 'Alamat email terlalu panjang.',
            'email.required_without' => 'Isi email atau nomor telepon agar kami dapat menghubungi Anda.',
            'message.required' => 'Pesan wajib diisi.',
            'message.min' => 'Pesan minimal 10 karakter.',
            'message.max' => 'Pesan maksimal 2.000 karakter.',
            'consent.accepted' => 'Anda perlu menyetujui penggunaan data untuk menindaklanjuti pertanyaan ini.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($email = $this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($email))]);
        }
    }

    public function isLikelySpam(): bool
    {
        return filled($this->input('website'));
    }

    /**
     * @return array{name: string, phone: string|null, email: string|null, message: string}
     */
    public function inquiryData(): array
    {
        /** @var array{name: string, phone?: string|null, email?: string|null, message: string} $data */
        $data = $this->safe()->only(['name', 'phone', 'email', 'message']);

        return [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'message' => $data['message'],
        ];
    }
}
