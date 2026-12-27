<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StatisticsReport;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatisticsController extends Controller
{
    public function index(Request $request): View
    {
        $report = $this->report($request);

        return view('admin.statistics.index', $report->all() + ['days' => $report->days, 'since' => $report->since]);
    }

    public function export(Request $request): StreamedResponse
    {
        $report = $this->report($request);

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel: UTF-8 BOM
            fputcsv($out, ['Sana', "Ko'rsatkich", 'Kalit', 'Nomi', 'Soni']);
            foreach ($report->rows() as $row) {
                // Search words come from visitors: neutralise spreadsheet formulas.
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row));
            }
            fclose($out);
        }, "statistika-{$report->days}-kun-".now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function report(Request $request): StatisticsReport
    {
        $days = (int) $request->query('days', 30);

        return new StatisticsReport(array_key_exists($days, StatisticsReport::PERIODS) ? $days : 30);
    }
}
