@extends('layouts.app')

@section('title', 'Payments')
@section('subtitle', 'Manage and verify participant payments')

@section('content')
<livewire:admin-list module="payments" />
@endsection
