<?php

declare(strict_types=1);

namespace Src\QR\Infrastructure\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class GenerateQrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $hex = ['nullable', 'string', 'regex:/^#?[0-9a-fA-F]{6}$/'];

        return [
            'text' => ['required', 'string', 'max:2000'],
            'size' => ['sometimes', 'integer', 'between:100,1000'],
            'foreground_color' => $hex,
            'background_color' => $hex,
            'error_correction_level' => ['sometimes', 'string', 'in:low,medium,quartile,high'],
            'margin' => ['sometimes', 'integer', 'between:0,50'],
            'round_block_size_mode' => ['sometimes', 'string', 'in:margin,enlarge,shrink,none'],
        ];
    }
}
