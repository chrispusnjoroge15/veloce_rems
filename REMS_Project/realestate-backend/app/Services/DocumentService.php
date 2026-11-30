<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class DocumentService
{
    public function generateLeasePdf($lease, $tenant, $property, $unit)
    {
        $pdf = Pdf::loadView('documents.lease', [
            'lease' => $lease,
            'tenant' => $tenant,
            'property' => $property,
            'unit' => $unit,
            'date' => now()->format('dS F Y'),
        ]);

        $fileName = 'leases/lease_' . $lease->id . '_' . time() . '.pdf';

        Storage::disk('local')->put($fileName, $pdf->output());

        return $fileName;
    }
}