@extends('layouts.app')

@section('title', 'Events')
@section('subtitle', 'Kelola seluruh event lari klub Anda')

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [['label' => 'Events']]])
@endsection

@section('actions')
    <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
        </svg>
        Tambah Event
    </a>
@endsection

@section('content')
<livewire:admin-list module="events" />
@endsection
