<?php

namespace App\Http\Controllers;

use App\Models\Period;
use App\Services\CashFlowService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashFlowController extends Controller
{
    public function __construct(private readonly CashFlowService $cashFlow) {}

    public function index(Request $request): View
    {
        $default = Period::defaultReportPeriod();
        $year = (int) $request->input('year', $default->year);
        $month = min(12, max(1, (int) $request->input('month', $default->month)));

        return view('reports.cash-flow', [
            'year' => $year,
            'month' => $month,
            'report' => $this->cashFlow->forMonth($year, $month),
            'projection' => $this->cashFlow->forecast($year, $month),
        ]);
    }
}
