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
                'mortgage_rates_table' => $this->emailTable(
                    collect($snapshot->rates)->where('category', self::DEFAULT_CATEGORY)->where('term', 30)
                ),
            ];

            foreach (collect($snapshot->rates)->where('category', self::DEFAULT_CATEGORY) as $row) {
                $key = sprintf('%d_%s', $row['term'], strtolower($row['loanType']));
                $values['mortgage_rate_' . $key] = number_format((float) $row['rate'], 2) . '%';
                $values['mortgage_apr_' . $key] = number_format((float) $row['apr'], 2) . '%';
            }

            return $values;
        });
    }

    /**
     * GoRealo-styled rates table (matches the existing campaign templates):
     * Loan Type | Interest Rate | APR, BEST badge on the lowest rate.
     */
    private function emailTable($rates): string
    {
        $head = 'padding:10px 16px;font-size:12px;font-weight:bold;color:#667085;text-transform:uppercase;letter-spacing:1px';
        $cell = 'padding:12px 16px;font-size:15px;border-bottom:1px solid #e5eaf1';
        $bestRate = $rates->min('rate');

        $rows = $rates->map(function ($row) use ($cell, $bestRate) {
            $isBest = (float) $row['rate'] === (float) $bestRate;
            $badge = $isBest
                ? ' <span style="display:inline-block;background:#0BFF56;color:#162849;font-size:10px;font-weight:bold;padding:2px 6px;border-radius:3px;vertical-align:middle">BEST</span>'
                : '';
            $loanType = $row['loanType'] === 'USRDA' ? 'USDA' : $row['loanType'];

            return sprintf(
                '<tr%s><td style="%s;color:#162849">%s%s</td><td style="%s;font-weight:bold;color:#15803d">%s%%</td><td style="%s;font-weight:bold;color:#003FDA">%s%%</td></tr>',
                $isBest ? ' style="background:#f0fdf4"' : '', $cell, e($loanType), $badge, $cell, number_format((float) $row['rate'], 3), $cell, number_format((float) $row['apr'], 3),
            );
        })->implode('');

        return '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border:1px solid #e5eaf1;border-radius:8px;overflow:hidden">'
            . '<tr style="background:#f4f6f9"><td style="' . $head . '">Loan Type</td><td style="' . $head . '">Interest Rate</td><td style="' . $head . '">APR</td></tr>'
            . $rows . '</table>';
    }
}
