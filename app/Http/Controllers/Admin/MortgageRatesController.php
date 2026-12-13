<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MortgageRateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MortgageRatesController extends Controller
{
    public function __construct(protected MortgageRateService $mortgageRates)
    {
    }

    public function index(Request $request)
    {
        $term = $this->resolveTerm($request);
        $snapshot = $this->mortgageRates->latest();
        $rates = $snapshot ? collect($snapshot->rates)->where('term', $term)->values() : collect();

        return view('admin.mortgage-rates.index', compact('term', 'snapshot', 'rates'));
    }

    public function update()
    {
        try {
            $snapshot = $this->mortgageRates->refresh();
        } catch (\Throwable $e) {
            Log::warning('Mortgage rates refresh failed', ['error' => $e->getMessage()]);

            return back()->with('error', 'Could not fetch the latest rates. Check the API key and try again.');
        }

        return redirect()->route('admin.mortgage-rates.index', ['term' => $this->resolveTerm(request())])
            ->with('success', 'Rates updated from snapshot of ' . ($snapshot->source_date?->format('M j, Y') ?? 'unknown date') . '.');
    }

    private function resolveTerm(Request $request): int
    {
        $term = (int) $request->query('term', 30);

        return in_array($term, MortgageRateService::TERMS, true) ? $term : 30;
    }
}
