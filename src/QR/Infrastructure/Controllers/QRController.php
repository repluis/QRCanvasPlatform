<?php

namespace Src\QR\Infrastructure\Controllers;

use Illuminate\Http\Response;
use Inertia\Inertia;
use Src\QR\Application\DTO\GenerateQRDTO;
use Src\QR\Application\Services\QRService;
use Src\QR\Infrastructure\Requests\GenerateQrRequest;
use Src\Shared\Infrastructure\Controllers\BaseController;

class QRController extends BaseController
{
    public function __construct(
        private readonly QRService $qrService
    ) {}

    public function love()
    {
        $url = route('qr.love');

        $qr = $this->qrService->generateFromDTO(new GenerateQRDTO(
            text: $url,
            size: 250,
            foregroundColor: '#e91e63',
            backgroundColor: '#ffffff',
        ));

        return Inertia::render('QR/Views/LoveDeclaration', [
            'qrImageUrl' => $qr->getImageUrl(),
            'pageUrl' => $url,
        ]);
    }

    /** Streams the PNG directly; no file is stored on the server. */
    public function generate(GenerateQrRequest $request): Response
    {
        $data = $request->validated();

        $png = $this->qrService->generatePng(new GenerateQRDTO(
            text: $data['text'],
            size: (int) ($data['size'] ?? 200),
            foregroundColor: $data['foreground_color'] ?? null,
            backgroundColor: $data['background_color'] ?? null,
            errorCorrectionLevel: $data['error_correction_level'] ?? 'medium',
            margin: (int) ($data['margin'] ?? 10),
            roundBlockSizeMode: $data['round_block_size_mode'] ?? 'margin',
        ));

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
