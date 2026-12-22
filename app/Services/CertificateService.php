<?php

namespace App\Services;

use App\Models\Certificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class CertificateService
{
    public function generate(Certificate $certificate): void
    {
        $certificate->load(['course', 'user']);

        $pdf = Pdf::loadView('certificates.default', [
            'certificate' => $certificate,
            'course' => $certificate->course,
            'user' => $certificate->user,
        ])->setPaper('a4', 'landscape');

        $filename = "certificates/{$certificate->certificate_uuid}.pdf";
        Storage::disk('yandex')->put($filename, $pdf->output());

        $certificate->update(['pdf_path' => $filename]);
    }
}
