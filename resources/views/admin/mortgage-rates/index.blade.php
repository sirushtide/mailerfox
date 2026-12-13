@extends('layouts.admin')

@section('title', __('Mortgage rates'))
@section('page-title', __('Mortgage rates'))

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-gray-900 dark:text-white">Today's mortgage rates</h1>
            <p class="text-sm text-gray-500">Stored snapshot used by the <code>{{ '{{mortgage_rate_30_fha}}' }}</code> email tags.</p>
        </div>
        <form method="POST" action="{{ route('admin.mortgage-rates.update') }}">
            @csrf
            <button type="submit" class="mp-btn mp-btn--md mp-btn--primary">Update rates</button>
        </form>
    </div>

    @include('partials.mortgage-rates-table', ['term' => $term, 'snapshot' => $snapshot, 'rates' => $rates])
</div>
@endsection
