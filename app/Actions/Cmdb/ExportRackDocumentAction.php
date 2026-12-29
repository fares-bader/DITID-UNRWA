<?php

namespace App\Actions\Cmdb;

use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;
use TCPDF;

class ExportRackDocumentAction
{
    public static function run(object $room, Collection $racks, Collection $mounts): Response
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->setPrintHeader(false);
        $pdf->setRTL(str_starts_with(app()->getLocale(), 'ar'));
        $pdf->SetMargins(14, 14, 14);
        $pdf->SetAutoPageBreak(true, 16);
        $pdf->SetTitle(trans('cmdb.documentation').' · '.$room->name);
        $pdf->AddPage();
        $pdf->SetFont('dejavusans', '', 9);
        $pdf->writeHTML('<h1 style="color:#164864">'.e(trans('cmdb.documentation')).'</h1><p>'.e($room->site.' / '.$room->name).' · '.e(now()->format('Y-m-d H:i')).'</p>');
        foreach ($racks as $rack) {
            $rows = $mounts->where('rack_id', $rack->id);
            $positions = $rows->whereNull('parent_mount_id')->whereNotIn('kind', ['object', 'component']);
            $used = $positions->sum('height_u');
            $pdf->writeHTML('<h2 style="color:#164864">'.e($rack->name).'</h2><p>'.e(trans('cmdb.capacity')).' '.$rack->capacity.' U · '.e(trans('cmdb.occupied')).' '.$used.' U · '.e(trans('cmdb.available')).' '.($rack->capacity - $used).' U<br>'.e(trans('cmdb.grid_row')).' '.$rack->grid_row.' · '.e(trans('cmdb.grid_col')).' '.$rack->grid_col.'</p>');
            $html = '<table border="1" cellpadding="5"><thead><tr bgcolor="#dcebf3"><th width="17%">U</th><th width="83%">'.e(trans('cmdb.devices')).'</th></tr></thead>';
            for ($u = $rack->capacity; $u >= 1; $u--) {
                $row = $positions->first(fn (object $row): bool => $u >= $row->start_u && $u <= $row->top);
                $html .= '<tr><td width="17%">U'.$u.'</td><td width="83%">'.e($row?->label ?? trans('cmdb.empty_slot')).'</td></tr>';
            }
            $pdf->writeHTML($html.'</table>');
            $ordered = collect();
            foreach ($positions as $position) {
                $ordered->push($position, ...$rows->where('parent_mount_id', $position->id)->all());
            }
            $ordered = $ordered->merge($rows->whereNull('parent_mount_id')->whereIn('kind', ['object', 'component']));
            foreach ($ordered as $row) {
                $position = $row->parent_mount_id
                    ? trans('cmdb.installed_on').' '.($rows->firstWhere('id', $row->parent_mount_id)?->label ?? '')
                    : (in_array($row->kind, ['object', 'component'], true) ? trans('cmdb.legacy_attachments') : 'U'.$row->start_u.'–U'.$row->top);
                $pdf->writeHTML('<h3>'.e($row->label).' · '.e($position).'</h3><p>'.e($row->kind).' #'.$row->device_id.' · '.e($row->status).'</p>');
                if (! $row->device) {
                    continue;
                }
                $pdf->writeHTML('<p>'.e($row->info).'</p>');
                foreach (['manifest', 'notes'] as $field) {
                    if ($row->$field) {
                        $pdf->writeHTML('<h4>'.e(trans('cmdb.'.$field)).'</h4><p>'.nl2br(e($row->$field)).'</p>');
                    }
                }
            }
        }

        return response($pdf->Output('', 'S'), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="rack-documentation-'.$room->id.'.pdf"']);
    }
}
