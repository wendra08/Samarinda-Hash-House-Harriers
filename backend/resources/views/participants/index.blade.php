@extends('layouts.app')

@section('title', 'Participants')
@section('subtitle', 'Manage club participants and members')

@section('content')
<livewire:admin-list module="participants" />
@endsection
