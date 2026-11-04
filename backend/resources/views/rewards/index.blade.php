@extends('layouts.app')

@section('title', 'Poin & Ranking')
@section('subtitle', 'Peringkat pelari & sponsor beserta aturan konversi dan level tier poin')

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [
        ['label' => 'Peserta & Member'],
        ['label' => 'Poin & Ranking'],
    ]])
@endsection

@section('content')
<livewire:admin-list module="rewards" />
@endsection
