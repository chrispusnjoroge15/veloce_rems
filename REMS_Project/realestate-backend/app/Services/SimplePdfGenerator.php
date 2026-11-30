<?php

namespace App\Services;

class SimplePdfGenerator
{
    /**
     * Generates a valid multi-line single-page or wrapped PDF 1.4 document without external dependencies.
     */
    public static function fromLines(string $title, array $lines): string
    {
        $escape = static function (string $text): string {
            $clean = preg_replace('/[^\x20-\x7E]/', '-', $text) ?? $text;
            return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
        };

        $wrapped = [];
        foreach ($lines as $line) {
            $chunks = str_split((string) $line, 92) ?: [''];
            foreach ($chunks as $chunk) {
                $wrapped[] = $chunk;
            }
        }

        $streamLines = ["BT", "/F1 15 Tf", "45 755 Td", "(" . $escape($title) . ") Tj", "/F1 10 Tf"];
        $y = 730;
        foreach (array_slice($wrapped, 0, 56) as $row) {
            if ($y < 55) {
                break;
            }
            $streamLines[] = "1 0 0 1 45 " . $y . " Tm";
            $streamLines[] = "(" . $escape($row) . ") Tj";
            $y -= 12;
        }
        $streamLines[] = "ET";
        $stream = implode("\n", $streamLines);
        $len = strlen($stream);

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Length " . $len . " >>\nstream\n" . $stream . "\nendstream\nendobj\n";
        $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefPos . "\n%%EOF\n";

        return $pdf;
    }
}