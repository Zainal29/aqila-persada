<?php

namespace App\Services;

use App\Models\StudentReport;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;

class ReportQrService
{
    public function generateToken(): string
    {
        return Str::random(48);
    }

    public function verificationUrl(StudentReport $report): string
    {
        return route('reports.verify', ['token' => $report->qr_token]);
    }

    /**
     * Hasilkan QR code format SVG (tidak memerlukan ekstensi GD).
     */
    public function svg(StudentReport $report, int $size = 200): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(max(64, $size), margin: 2),
            new SvgImageBackEnd,
        );

        $writer = new Writer($renderer);

        return $writer->writeString($this->verificationUrl($report));
    }
}
