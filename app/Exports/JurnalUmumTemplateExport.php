<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class JurnalUmumTemplateExport implements FromArray, WithHeadings, WithColumnFormatting, ShouldAutoSize
{
    public function headings(): array
    {
        return ['tanggal', 'keterangan', 'toko', 'kategori', 'debet', 'kredit'];
    }

    public function array(): array
    {
        return [
            [
                // Teks dd/mm/yyyy, bukan sel tanggal, agar Excel tidak membalik hari dan bulan.
                now()->format('d/m/Y'),
                'Contoh keterangan',
                'Nama Toko',
                'Nama Kategori',
                150000,
                0,
            ],
        ];
    }

    public function columnFormats(): array
    {
        return [
            // Kolom tanggal berformat Text: yang diketik pengguna tetap seperti apa adanya.
            'A1:A5000' => NumberFormat::FORMAT_TEXT,
        ];
    }
}
