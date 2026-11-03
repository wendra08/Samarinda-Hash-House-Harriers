@extends('layouts.app')

@section('title', 'Galleries')
@section('subtitle', 'Manage event photos and videos')

@section('content')
<livewire:admin-list module="galleries" />
@endsection
