<?php
namespace App\Exports;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
class SmartEventCanvaExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(private readonly Collection $participants) {}
    public function collection(): Collection { return $this->participants; }
    public function headings(): array { return ['participant_number','full_name','greeting_name','organization','position','category','is_vip','card_number','qr_filename']; }
    public function map($p): array { return [$p->participant_number,$p->full_name,$p->greeting_name,$p->organization,$p->position,$p->category?->name,$p->is_vip ? '1' : '0',$p->card?->card_number,$p->card ? $p->participant_number.'.svg' : null]; }
}
