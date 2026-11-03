@extends('layouts.app')

@section('title', 'Notifikasi')
@section('subtitle', 'Semua notifikasi Anda')

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [['label' => 'Notifikasi']]])
@endsection

@section('actions')
    @if($unreadCount > 0)
        <form action="{{ route('admin.notifications.read-all') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                Tandai semua dibaca
            </button>
        </form>
    @endif
@endsection

@section('content')
<livewire:admin-list module="notifications" />
@endsection

@section('scripts')
<script>
    window.markNotificationRead = function (id, url) {
        window.axios.post('/admin/notifications/' + id + '/read').catch(function (error) {
            console.error('Gagal menandai notifikasi:', error);
        });

        if (url && url !== '#') {
            window.location.href = url;
        }
    };
</script>
@endsection
