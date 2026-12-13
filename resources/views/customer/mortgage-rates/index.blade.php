@extends('layouts.customer')

@section('title', 'Mortgage rates')

@section('page-header')
    <x-page-header
        eyebrow="Market · Daily"
        title="Today's mortgage rates"
        description="Purchase home rates from the latest daily snapshot."
    />
@endsection

@section('content')
<div class="space-y-6">
    @include('partials.mortgage-rates-table', ['term' => $term, 'snapshot' => $snapshot, 'rates' => $rates])
</div>
@endsection
