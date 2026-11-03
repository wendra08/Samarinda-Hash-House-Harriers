@extends('layouts.app')

@section('title', 'Albums')
@section('subtitle', 'Manage gallery albums')

@section('content')
<livewire:admin-list module="gallery-albums" />
@endsection