<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreImageScanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'photo' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:10240',
                'dimensions:min_width=1,min_height=1,max_width=8192,max_height=8192',
            ],
        ];
    }

    /**
     * Custom validation messages in Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => 'Silakan pilih atau seret sebuah file foto terlebih dahulu.',
            'photo.file' => 'Unggahan tidak dikenali sebagai file yang valid.',
            'photo.image' => 'File yang diunggah harus berupa gambar utuh yang dapat dibaca.',
            'photo.mimes' => 'Format foto harus berupa JPG, JPEG, PNG, atau WEBP.',
            'photo.mimetypes' => 'Header biner file tidak sesuai dengan format gambar JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto tidak boleh melebihi 10 MB.',
            'photo.dimensions' => 'Resolusi gambar melebihi batas keamanan maksimum (8192 x 8192 piksel).',
        ];
    }
}
