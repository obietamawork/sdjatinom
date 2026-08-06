<?php

namespace App\Services\Ai;

use App\Data\Ai\AiRequest;
use App\Data\Ai\AiResponse;
use App\Enums\AiErrorCategory;

class AiFallbackService
{
    /**
     * Generate a fallback response based on error category and feature.
     */
    public function fallback(AiRequest $request, ?AiErrorCategory $category = null, ?string $fallbackReason = null): AiResponse
    {
        $message = $this->messageFor($request->feature, $category);

        return new AiResponse(
            success: false,
            textOutput: $message,
            errorCategory: $category?->value ?? AiErrorCategory::Unknown->value,
            fallbackUsed: true,
            fallbackReason: $fallbackReason ?? ($category?->label() ?? 'unknown'),
        );
    }

    private function messageFor(string $feature, ?AiErrorCategory $category): string
    {
        // Disabled feature
        if ($category === AiErrorCategory::Disabled) {
            return 'Fitur bantuan AI sedang tidak diaktifkan.';
        }

        // Timeout
        if ($category === AiErrorCategory::Timeout) {
            return 'Layanan bantuan AI sedang lambat. Silakan coba kembali atau gunakan pencarian biasa.';
        }

        // Provider error
        if ($category === AiErrorCategory::ProviderError || $category === AiErrorCategory::Connection) {
            return 'Layanan bantuan AI sementara tidak tersedia.';
        }

        // Rate limited
        if ($category === AiErrorCategory::RateLimited) {
            return 'Terlalu banyak permintaan. Silakan tunggu beberapa saat sebelum mencoba lagi.';
        }

        // Invalid structured response
        if ($category === AiErrorCategory::StructuredValidationFailed || $category === AiErrorCategory::InvalidResponse) {
            return 'Jawaban AI tidak dapat digunakan dengan aman. Silakan gunakan fitur non-AI.';
        }

        // Configuration error
        if ($category === AiErrorCategory::Configuration) {
            return 'Fitur bantuan AI belum dikonfigurasi. Silakan hubungi administrator.';
        }

        // Default fallback
        return 'Layanan bantuan AI sedang tidak tersedia. Silakan coba lagi nanti.';
    }
}
