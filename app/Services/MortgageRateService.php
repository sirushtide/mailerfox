<?php

namespace App\Services;

use App\Models\MortgageRateSnapshot;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class MortgageRateService
{
    public const TERMS = [10, 15, 20, 30];

    public const DEFAULT_CATEGORY = 'Purchase Home';

    public function refresh(): MortgageRateSnapshot
    {
        $data = Http::withToken((string) config('services.mortgage_rates.key'))
            ->acceptJson()
            ->timeout(30)
            ->get((string) config('services.mortgage_rates.url'))
            ->throw()
            ->json();

        $snapshot = MortgageRateSnapshot::create([
            'source' => $data['source'],
            'source_date' => $data['sourceDate'] ?? null,
            'captured_at' => $data['capturedAt'],
            'rates' => $data['rates'],
        ]);

        Cache::forget('mortgage_rates:tag_values');

        return $snapshot;
    }

    public function latest(): ?MortgageRateSnapshot
    {
        return MortgageRateSnapshot::query()->orderByDesc('captured_at')->first();
    }

    /**
     * Merge-tag values for email content. Tags resolve from the stored snapshot:
     * {{mortgage_rate_30_fha}}, {{mortgage_apr_30_fha}}, {{mortgage_rates_date}}, {{mortgage_rates_table}}.
     */
    public function tagValues(): array
    {
        return Cache::remember('mortgage_rates:tag_values', now()->addMinutes(10), function () {
            $snapshot = $this->latest();
            if (!$snapshot) {
                return [];
            }

            $values = [
                'mortgage_rates_date' => $snapshot->source_date?->format('F j, Y') ?? $snapshot->captured_at->format('F j, Y'),
                'mortgage_rates_table' => $this->emailTable(collect($snapshot->rates)->where('category', self::DEFAULT_CATEGORY)),
            ];

            foreach (collect($snapshot->rates)->where('category', self::DEFAULT_CATEGORY) as $row) {
                $key = sprintf('%d_%s', $row['term'], strtolower($row['loanType']));
                $values['mortgage_rate_' . $key] = number_format((float) $row['rate'], 2) . '%';
                $values['mortgage_apr_' . $key] = number_format((float) $row['apr'], 2) . '%';
            }

            return $values;
        });
    }

    private function emailTable($rates): string
    {
        $cell = 'padding:8px 12px;border-bottom:1px solid #e5e7eb;font-family:Arial,sans-serif;font-size:14px;';
        $rows = $rates->map(fn ($row) => sprintf(
            '<tr><td style="%s">%d-year</td><td style="%s">%s</td><td style="%s">%s%%</td><td style="%s">%s%%</td></tr>',
            $cell, $row['term'], $cell, e($row['loanType']), $cell, number_format((float) $row['rate'], 2), $cell, number_format((float) $row['apr'], 2),
        ))->implode('');

        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;">'
            . '<tr><th style="' . $cell . 'text-align:left;">Term</th><th style="' . $cell . 'text-align:left;">Loan type</th>'
            . '<th style="' . $cell . 'text-align:left;">Rate</th><th style="' . $cell . 'text-align:left;">APR</th></tr>'
            . $rows . '</table>';
    }
}
