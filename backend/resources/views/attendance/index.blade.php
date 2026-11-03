@extends('layouts.app')

@section('title', 'Attendance')
@section('subtitle', $event->title)

@section('content')
<livewire:admin-list module="attendance.by-event" :parameters="['eventId' => $event->id]" />
@endsection
