@extends('layouts.app')

@section('title', 'Kontribusi Sponsor')
@section('subtitle', 'Pencatatan dana & logistik dari sponsor beserta kredit poin')

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [
        ['label' => 'Keuangan & Sponsor'],
        ['label' => 'Kontribusi Sponsor'],
    ]])
@endsection

@section('content')
<livewire:admin-list module="sponsor-contributions" />
@endsection

