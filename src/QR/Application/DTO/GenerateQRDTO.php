<?php

namespace Src\QR\Application\DTO;

/**
 * Logos are intentionally not supported here: the server must never read a file path sent by the
 * client (S3). Logos will come from the user's own media library (F4-05).
 */
class GenerateQRDTO
{
    public function __construct(
        public readonly string $text,
        public readonly int $size = 200,
        public readonly ?string $foregroundColor = null,
        public readonly ?string $backgroundColor = null,
        public readonly string $errorCorrectionLevel = 'medium',
        public readonly int $margin = 10,
        public readonly string $roundBlockSizeMode = 'margin',
    ) {}
}
