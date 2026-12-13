<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\MortgageRateService;
use Illuminate\Http\Request;

class MortgageRatesController extends Controller
{
    public function __construct(protected MortgageRateService $mortgageRates)
    {
    }

    public function index(Request $request)
    {
        $term = (int) $request->query('term', 30);
        $term = in_array($term, MortgageRateService::TERMS, true) ? $term : 30;
        $snapshot = $this->mortgageRates->latest();
        $rates = $snapshot
            ? collect($snapshot->rates)->where('category', MortgageRateService::DEFAULT_CATEGORY)->where('term', $term)->values()
            : collect();

        return view('customer.mortgage-rates.index', compact('term', 'snapshot', 'rates'));
    }
}
