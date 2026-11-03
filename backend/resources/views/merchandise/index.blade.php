@extends('layouts.app')

@section('title', 'Merchandise')
@section('subtitle', 'Manage club merchandise')

@section('content')
<livewire:admin-list module="merchandise" />
@endsection
