@extends('layouts.app')

@section('title', 'Organization')
@section('subtitle', 'Manage organizational structure')

@section('content')
<livewire:admin-list module="organization" />
@endsection
