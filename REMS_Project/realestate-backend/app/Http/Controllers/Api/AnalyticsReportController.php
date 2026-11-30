<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CustomAnalyticsService;
use App\Exports\AnalyticsExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use Symfony\Component\HttpFoundation\Response; // <-- Broad response type

class AnalyticsReportController extends Controller
{
    public function __construct(private readonly CustomAnalyticsService $analytics)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dataset' => ['nullable', 'string', 'in:payments,leases,properties'],
            'metric' => ['nullable', 'string', 'max:64'],
            'property_id' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'string', 'max:64'],
            'interval' => ['nullable', 'string', 'in:day,month'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $report = $this->analytics->runReport($validated);

        return response()->json(['status' => 'ok', 'data' => $report]);
    }

    // Changed return type to Response to allow both BinaryFileResponse and StreamedResponse
    public function export(Request $request): Response
    {
        $validated = $request->validate([
            'dataset' => ['nullable', 'string', 'in:payments,leases,properties'],
            'metric' => ['nullable', 'string', 'max:64'],
            'property_id' => ['nullable', 'string', 'max:64'],
            'status' => ['nullable', 'string', 'max:64'],
            'interval' => ['nullable', 'string', 'in:day,month'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'format' => ['nullable', 'string', 'in:pdf,xlsx,csv,docx'],
        ]);

        $report = $this->analytics->runReport($validated);
        $format = $validated['format'] ?? 'pdf';
        $filename = 'rems-report-' . now()->format('Y-m-d') . '.' . $format;

        // 1. EXCEL & CSV EXPORT
        if ($format === 'xlsx' || $format === 'csv') {
            return Excel::download(new AnalyticsExport($report), $filename);
        }

        // 2. WORD DOCUMENT EXPORT
        if ($format === 'docx') {
            $phpWord = new PhpWord();
            $section = $phpWord->addSection();
            
            $section->addTitle($report['dataset_label'] . ' Report', 1);
            $section->addText('Period: ' . $report['start_date'] . ' to ' . $report['end_date']);
            $section->addText('Metric: ' . $report['metric_label']);
            $section->addText('Total Records: ' . $report['record_count']);
            $section->addText('Total Value: ' . number_format($report['total_value'], 2));
            $section->addTextBreak(2);

            $table = $section->addTable(['borderSize' => 6, 'borderColor' => '999999']);
            $table->addRow();
            $table->addCell(2000)->addText('Date', ['bold' => true]);
            $table->addCell(2000)->addText('Value', ['bold' => true]);

            foreach ($report['series'] as $point) {
                $table->addRow();
                $table->addCell(2000)->addText($point['date']);
                $table->addCell(2000)->addText(number_format($point['value'], 2));
            }

            return response()->streamDownload(function () use ($phpWord) {
                $objWriter = IOFactory::createWriter($phpWord, 'Word2007');
                $objWriter->save('php://output');
            }, $filename);
        }

        // 3. PDF EXPORT (Default)
        $viewName = View::exists('reports.custom-analytics-pdf') ? 'reports.custom-analytics-pdf' : 'reports.investor-analytics';
        $pdf = Pdf::loadView($viewName, ['report' => $report])->setPaper('a4', 'portrait');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, $filename);
    }
}
