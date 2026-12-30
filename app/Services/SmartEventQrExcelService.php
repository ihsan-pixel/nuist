<?php

namespace App\Services;

use App\Models\SmartEvent;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Excel berisi nomor, nama, kategori, dan gambar QR tiap kartu aktif, satu sheet per kategori. */
class SmartEventQrExcelService
{
    private const IMAGE_PX = 130;

    public function __construct(private LogoQrService $qr) {}

    /**
     * @param \Illuminate\Support\Collection $cards kartu dengan relasi participant.category
     * @param callable $payload isi QR untuk satu kartu
     * @return string path berkas xlsx sementara
     */
    public function build(SmartEvent $event, $cards, callable $payload): string
    {
        // Ratusan gambar butuh waktu lebih lama daripada batas bawaan.
        @set_time_limit(300);

        $directory = storage_path('app/smart-event-qr-'.Str::random(12));
        File::ensureDirectoryExists($directory);

        try {
            $spreadsheet = new Spreadsheet;
            $spreadsheet->removeSheetByIndex(0);
            $titles = [];

            // Satu sheet per kategori, mengikuti urutan kategori; yang tanpa kategori di akhir.
            $groups = $cards->groupBy(fn ($card) => $card->participant->category_id ?? 0)
                ->sortBy(fn ($items) => ($category = $items->first()->participant->category)
                    ? sprintf('0-%010d-%s', $category->sort_order, Str::lower($category->name))
                    : '1');

            foreach ($groups as $items) {
                $title = $this->sheetTitle($items->first()->participant->category?->name ?? 'Tanpa Kategori', $titles);
                $sheet = $spreadsheet->createSheet()->setTitle($title);
                $this->fillSheet($sheet, $items, $directory, $payload);
            }
            $spreadsheet->setActiveSheetIndex(0);

            $file = tempnam(sys_get_temp_dir(), 'se-qr-');
            (new Xlsx($spreadsheet))->save($file);
            $spreadsheet->disconnectWorksheets();

            return $file;
        } finally {
            File::deleteDirectory($directory);
        }
    }

    private function fillSheet(Worksheet $sheet, $cards, string $directory, callable $payload): void
    {
        $sheet->fromArray(['Nomor', 'Nama', 'Kategori', 'QR Code'], null, 'A1');
        foreach (['A' => 14, 'B' => 45, 'C' => 24, 'D' => 21] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }

        $row = 1;
        foreach ($cards as $card) {
            $row++;
            // Ditulis sebagai teks agar nama yang diawali "=" tidak dijalankan sebagai rumus.
            foreach (['A' => $card->card_number, 'B' => $card->participant->full_name, 'C' => $card->participant->category?->name ?? '-'] as $column => $value) {
                $sheet->setCellValueExplicit($column.$row, (string) $value, DataType::TYPE_STRING);
            }
            $sheet->getRowDimension($row)->setRowHeight((self::IMAGE_PX + 12) * 0.75);

            $path = $directory.'/'.$card->id.'.png';
            File::put($path, $this->qr->png($payload($card)));
            $drawing = new Drawing;
            $drawing->setPath($path);
            $drawing->setHeight(self::IMAGE_PX);
            $drawing->setCoordinates('D'.$row);
            $drawing->setOffsetX(8);
            $drawing->setOffsetY(6);
            $drawing->setWorksheet($sheet);
        }

        $sheet->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '08745A']],
        ]);
        $sheet->getStyle('A1:D'.$row)->applyFromArray([
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D5E0E2']]],
        ]);
        $sheet->freezePane('A2');
        $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(1, 1);
    }

    /** Nama sheet Excel maksimal 31 karakter, tanpa []:*?/\, dan harus unik. */
    private function sheetTitle(string $name, array &$used): string
    {
        $clean = trim(preg_replace('/[\[\]:*?\/\\\\]+/', ' ', $name), " '") ?: 'Kategori';
        $title = mb_substr($clean, 0, 31);
        for ($n = 2; in_array(mb_strtolower($title), $used, true); $n++) {
            $title = mb_substr($clean, 0, 31 - strlen(" ($n)"))." ($n)";
        }
        $used[] = mb_strtolower($title);

        return $title;
    }
}
