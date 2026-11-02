<?php

namespace App\Http\Requests\Public\Concerns;

use Illuminate\Validation\Validator;

/**
 * Rejects submissions that fill the hidden spam-trap field rendered by
 * <x-public.honeypot />. The field is not part of the validated data.
 */
trait RejectsHoneypot
{
    public const HONEYPOT_FIELD = 'website';

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (filled($this->input(self::HONEYPOT_FIELD))) {
                    $validator->errors()->add(
                        self::HONEYPOT_FIELD,
                        'Pengiriman tidak dapat diproses. Muat ulang halaman, lalu coba lagi.'
                    );
                }
            },
        ];
    }
}
