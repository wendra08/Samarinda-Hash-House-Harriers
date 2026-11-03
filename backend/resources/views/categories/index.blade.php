@extends('layouts.app')

@section('title', 'Categories')
@section('subtitle', 'Manage event categories')

@section('content')
<livewire:admin-list module="categories" />
@endsection
