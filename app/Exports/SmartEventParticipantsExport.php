<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class SmartEventParticipantsExport extends StringValueBinder implements FromCollection, ShouldAutoSize, WithCustomValueBinder, WithHeadings, WithMapping
{
    public function __construct(private readonly Collection $participants) {}
    public function headings(): array { return ['participant_number', 'full_name', 'greeting_name', 'organization', 'position', 'category', 'group_name', 'is_vip', 'status', 'card_status']; }
    public function collection(): Collection { return $this->participants; }
    public function map($participant): array { return [$this->safe($participant->participant_number), $this->safe($participant->full_name), $this->safe($participant->greeting_name), $this->safe($participant->organization), $this->safe($participant->position), $this->safe($participant->category?->name), $this->safe($participant->group_name), $participant->is_vip ? '1' : '0', $participant->status, $participant->card?->status ?? 'not_generated']; }
    private function safe(?string $value): string { $value = (string) $value; return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value; }
}
