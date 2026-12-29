<?php

namespace App\Actions\Cmdb;

use App\Helpers\CmdbXlsxWriter;
use Symfony\Component\HttpFoundation\Response;
use TCPDF;

class ExportPerformanceReportAction
{
    public static function run(array $report, string $format): Response
    {
        $filename = 'CMDB-'.$report['filters']['from'].'-'.$report['filters']['to'];
        $headers = [trans('cmdb.period'), trans('cmdb.site'), trans('cmdb.type'), trans('general.cmdb_report_item_name'),
            trans('cmdb.availability'), trans('cmdb.service_availability'), trans('cmdb.incidents'), trans('cmdb.downtime_hours'), trans('cmdb.mttr')];
        if ($format === 'xlsx') {
            return app(CmdbXlsxWriter::class)->download($filename.'.xlsx', $headers, function (callable $append) use ($report): void {
                foreach (self::rows($report) as $row) {
                    $append($row);
                }
            });
        }
        $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->setPrintHeader(false);
        $pdf->SetTitle(trans('cmdb.performance'));
        $pdf->SetMargins(12, 12, 12);
        $pdf->SetAutoPageBreak(true, 16);
        $pdf->setRTL(str_starts_with(app()->getLocale(), 'ar'));
        $pdf->AddPage();
        $pdf->SetFont('dejavusans', 'B', 16);
        $pdf->SetTextColor(18, 69, 100);
        $pdf->Cell(0, 10, trans('cmdb.performance').'   /   CMDB', 0, 1);
        $pdf->SetFont('dejavusans', '', 9);
        $pdf->MultiCell(0, 6, trans('cmdb.period').'   '.$report['start']->format('Y-m-d').' — '.$report['end']->subSecond()->format('Y-m-d H:i').'     ·     '.trans('cmdb.total').'   '.$report['rows']->count(), 0, '');
        $pdf->MultiCell(0, 6, trans('cmdb.metrics_help'), 0, '');
        $pdf->Ln(3);
        $pdf->SetFont('dejavusans', '', 8);
        $widths = [13, 14, 10, 17, 9, 10, 9, 9, 9];
        $head = '<table cellpadding="5"><thead><tr bgcolor="#164864" color="#ffffff">';
        foreach ($headers as $i => $header) {
            $head .= '<th width="'.$widths[$i].'%">'.e($header).'</th>';
        }
        $head .= '</tr></thead>';
        $body = '';
        foreach (self::rows($report) as $i => $row) {
            $body .= '<tr nobr="true" bgcolor="'.($i < 2 ? '#d6ebf3' : ($i % 2 ? '#eff5f8' : '#ffffff')).'">';
            foreach ($row as $index => $value) {
                $body .= '<td width="'.$widths[$index].'%">'.e((string) ($value ?? '—')).'</td>';
            }
            $body .= '</tr>';
            if (($i + 1) % 100 === 0) {
                $pdf->writeHTML($head.$body.'</table>');
                $body = '';
            }
        }
        if ($body !== '') {
            $pdf->writeHTML($head.$body.'</table>');
        }

        return response($pdf->Output('', 'S'), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"']);
    }

    private static function rows(array $report): \Generator
    {
        $periods = ['current' => [$report['start'], $report['end']], 'previous' => [$report['prior'], $report['start']]];
        foreach ([[$report], $report['sites'], $report['rows']] as $group) {
            foreach ($group as $entry) {
                foreach ($periods as $key => [$from, $until]) {
                    $metrics = $entry[$key];
                    $service = isset($entry['id']) ? ($entry['service'] ? $metrics['availability'] : null) : $metrics['service_availability'];
                    yield [$from->format('Y-m-d H:i').' / '.$until->subSecond()->format('Y-m-d H:i'), $entry['site'] ?? trans('cmdb.total'),
                        $entry['type'] ?? '', $entry['name'] ?? '', $metrics['availability'], $service, $metrics['duration'] ? $metrics['count'] : null,
                        $metrics['duration'] ? $metrics['downtime_hours'] : null, $metrics['mttr']];
                }
            }
        }
    }
}
