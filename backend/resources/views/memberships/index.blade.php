@extends('layouts.app')

@section('title', 'Memberships')
@section('subtitle', 'Kelola membership peserta klub')

@section('content')
<livewire:admin-list module="memberships" />
@endsection
