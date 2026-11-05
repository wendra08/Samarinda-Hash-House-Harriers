@extends('layouts.app')

@section('title', 'Monitor Saldo Member')
@section('subtitle', 'Pantau saldo e-wallet member dan total dana yang telah terpotong masuk ke kas SH3')

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [
        ['label' => 'Keuangan & Sponsor', 'url' => route('admin.finances.index')],
        ['label' => 'Monitor Saldo Member'],
    ]])
@endsection

@section('actions')
    <a href="{{ route('admin.finances.index') }}" class="btn btn-secondary btn-sm flex items-center gap-1.5">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/>
        </svg>
        Dashboard Keuangan
    </a>
@endsection

@section('content')
    <livewire:finance-member-monitor />
@endsection
