<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportExport
{
    public static function unduh(Request $request, string $namaFile, string $judul, array $headers, array $rows)
    {
        if ($request->query('format') === 'csv') {
            return self::csv($namaFile, $headers, $rows);
        }

        return self::pdf($namaFile, $judul, $headers, $rows);
    }

    public static function csv(string $namaFile, array $headers, array $rows)
    {
        $nama = $namaFile.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, ';');

            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }

            fclose($out);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function pdf(string $namaFile, string $judul, array $headers, array $rows)
    {
        $pdf = Pdf::loadView('laporan.pdf', [
            'judul' => $judul,
            'headers' => $headers,
            'rows' => $rows,
            'dibuat' => now()->format('d M Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download($namaFile.'-'.now()->format('Ymd-His').'.pdf');
    }
}
