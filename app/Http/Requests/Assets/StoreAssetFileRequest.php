<?php

namespace App\Http\Requests\Assets;

use App\Enums\AssetFileType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\Enum;

/**
 * Subida directa de archivos desde la ficha del activo. Acepta un solo
 * archivo en `file` (formato original) o varios en `files[]` (galería de
 * fotos tomadas desde el teléfono). El permiso lo decide el middleware
 * `editar-activos` del controlador.
 */
class StoreAssetFileRequest extends FormRequest
{
    /** Máximo de archivos aceptados en una sola petición. */
    public const int MAX_FILES = 20;

    /** Tamaño máximo de una foto, en KB. */
    public const int MAX_PHOTO_KB = 10240;

    /** Tamaño máximo de una factura o documento, en KB. */
    public const int MAX_DOCUMENT_KB = 10240;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $fileRules = $this->isPhoto()
            ? ['image', 'max:'.self::MAX_PHOTO_KB]
            : ['file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::MAX_DOCUMENT_KB];

        return [
            'type' => ['required', new Enum(AssetFileType::class)],
            'file' => ['required_without:files', ...$fileRules],
            'files' => ['required_without:file', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'files.*' => ['required', ...$fileRules],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'files.max' => 'Puedes subir hasta '.self::MAX_FILES.' archivos a la vez.',
            'files.*.image' => 'Cada foto debe ser una imagen.',
            'files.*.max' => 'Cada foto debe pesar menos de '.(self::MAX_PHOTO_KB / 1024).' MB.',
        ];
    }

    public function fileType(): AssetFileType
    {
        return AssetFileType::from($this->string('type')->toString());
    }

    /**
     * Archivos a guardar, sin importar si llegaron en `file` o en `files[]`.
     *
     * @return list<UploadedFile>
     */
    public function uploadedFiles(): array
    {
        $files = [];
        $single = $this->file('file');

        if ($single instanceof UploadedFile) {
            $files[] = $single;
        }

        foreach ((array) $this->file('files', []) as $file) {
            if ($file instanceof UploadedFile) {
                $files[] = $file;
            }
        }

        return $files;
    }

    private function isPhoto(): bool
    {
        return $this->string('type')->toString() === AssetFileType::Foto->value;
    }
}
