@extends('layouts.app')
@section('title', 'Peserta Major Event')
@section('subtitle', 'Pendaftaran per acara, terpisah dari profil akun SH3')
@section('content')
<livewire:admin-list module="major-registrations" />
@endsection
