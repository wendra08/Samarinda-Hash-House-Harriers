<?php

namespace App\Http\Requests;

use App\Models\GalleryAlbum;
use Illuminate\Foundation\Http\FormRequest;

class GalleryAlbumRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isCreate = $this->isMethod('POST');

        $rules = [
            'event_id' => ['nullable', 'exists:events,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'image', 'max:4096'],
            'gdrive_folder_url' => ['nullable', 'string', 'max:2048', 'url', $this->gdriveFolderUrlRule()],
            'photos' => $isCreate ? ['required', 'array', 'size:5'] : ['nullable', 'array', 'max:5'],
            'photos.*' => $isCreate ? ['required', 'image', 'max:5120'] : ['nullable', 'image', 'max:5120'],
            'replace_photos' => ['nullable', 'array'],
            'replace_photos.*' => ['nullable', 'image', 'max:5120'],
        ];

        return $rules;
    }

    public function messages(): array
    {
        return [
            'photos.required' => 'Wajib mengunggah 5 foto dokumentasi untuk album ini.',
            'photos.size' => 'Wajib mengunggah tepat 5 foto dokumentasi (Foto 1 sampai Foto 5).',
            'photos.*.required' => 'Setiap slot foto dokumentasi (1–5) wajib diisi.',
            'photos.*.image' => 'File dokumentasi harus berupa gambar (JPG, PNG, WebP).',
            'photos.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
            'replace_photos.*.image' => 'File pengganti harus berupa gambar (JPG, PNG, WebP).',
            'replace_photos.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ];
    }

    private function gdriveFolderUrlRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (! is_string($value) || $value === '') {
                return;
            }

            $albumId = $this->route('gallery_album');

            if ($albumId) {
                $album = GalleryAlbum::find($albumId);

                if ($album && $album->gdrive_folder_url === $value) {
                    return;
                }
            }

            if (! preg_match('/drive\.google\.com\/drive\/folders\/[a-zA-Z0-9_-]+/', $value)) {
                $fail('Link Google Drive harus berupa link folder (drive.google.com/drive/folders/...).');
            }
        };
    }
}
