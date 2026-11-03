@extends('layouts.app')

@section('title', 'Users')
@section('subtitle', 'Manage system users and permissions')

@section('content')
<livewire:admin-list module="users" />
@endsection
