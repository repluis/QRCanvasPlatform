<?php

namespace Src\QR\Application\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\Result\ResultInterface;
use Src\QR\Application\DTO\GenerateQRDTO;
use Src\QR\Domain\Entities\QR;
use Src\QR\Domain\ValueObjects\QRText;

/**
 * Generates QR images in memory. Nothing is written to disk (S4): callers either stream the
 * PNG bytes or embed the data URI.
 */
class QRService
{
    /** PNG returned as a data URI, ready for an <img src>. */
    public function generateFromDTO(GenerateQRDTO $dto): QR
    {
        $result = $this->build($dto);

        return new QR($result->getDataUri(), new QRText($dto->text));
    }

    /** Raw PNG bytes, for download/streaming responses. */
    public function generatePng(GenerateQRDTO $dto): string
    {
        return $this->build($dto)->getString();
    }

    private function build(GenerateQRDTO $dto): ResultInterface
    {
        return (new Builder(
            writer: new PngWriter,
            data: $dto->text,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::from($dto->errorCorrectionLevel),
            size: $dto->size,
            margin: $dto->margin,
            roundBlockSizeMode: RoundBlockSizeMode::from($dto->roundBlockSizeMode),
            foregroundColor: $dto->foregroundColor ? $this->hexToColor($dto->foregroundColor) : new Color(0, 0, 0),
            backgroundColor: $dto->backgroundColor ? $this->hexToColor($dto->backgroundColor) : new Color(255, 255, 255),
            validateResult: false,
        ))->build();
    }

    private function hexToColor(string $hex): Color
    {
        [$r, $g, $b] = sscanf(ltrim($hex, '#'), '%02x%02x%02x');

        return new Color($r, $g, $b);
    }
}
