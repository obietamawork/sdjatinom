<?php

namespace App\Exceptions;

use Exception;

class ImageProcessingException extends Exception
{
    public function __construct(
        string $message = 'Gagal memproses gambar.',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
