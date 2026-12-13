@php
    $terms = \App\Services\MortgageRateService::TERMS;
@endphp

<div class="flex flex-wrap gap-2 border-b border-gray-200 dark:border-white/10 mb-4">
    @foreach ($terms as $tab)
        <a href="{{ request()->url() }}?term={{ $tab }}"
           class="px-4 py-2 text-sm font-medium -mb-px border-b-2 {{ $tab === $term ? 'border-indigo-600 text-indigo-600 dark:text-indigo-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200' }}">
            {{ $tab }}-year
        </a>
    @endforeach
</div>

@if (!$snapshot)
    <p class="text-sm text-gray-500">No rates have been captured yet.</p>
@else
    <p class="text-sm text-gray-500 mb-4">
        Source date: {{ $snapshot->source_date?->format('F j, Y') ?? '—' }}
        · Captured {{ $snapshot->captured_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }}
    </p>

    <div class="overflow-x-auto rounded-xl ring-1 ring-black/5 dark:ring-white/10">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 dark:bg-white/5 text-left text-gray-600 dark:text-gray-300">
                <tr>
                    <th class="px-4 py-2 font-medium">Category</th>
                    <th class="px-4 py-2 font-medium">Loan type</th>
                    <th class="px-4 py-2 font-medium">Rate</th>
                    <th class="px-4 py-2 font-medium">APR</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/10">
                @forelse ($rates as $row)
                    <tr>
                        <td class="px-4 py-2">{{ $row['category'] }}</td>
                        <td class="px-4 py-2">{{ $row['loanType'] }}</td>
                        <td class="px-4 py-2 font-semibold">{{ number_format($row['rate'], 2) }}%</td>
                        <td class="px-4 py-2">{{ number_format($row['apr'], 2) }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-gray-500">No {{ $term }}-year rates in this snapshot.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif
