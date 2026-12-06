@extends('layouts/layoutMaster')

@section('title', $title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div><h4 class="mb-1">{{ $title }}</h4><p class="text-muted mb-0">Notifikasi in-app terbaru untuk akun Anda.</p></div>
         <form action="{{ route('notifications.mark-all-read') }}" method="POST">@csrf<button class="btn btn-primary"><i class="ri-check-double-line me-1"></i>Tandai Semua Dibaca</button></form>
      </div>

      <div class="card">
         <div class="list-group list-group-flush">
            @forelse ($notifications as $notification)
               <div class="list-group-item d-flex justify-content-between align-items-center gap-3 flex-wrap {{ $notification->read_at ? '' : 'bg-label-primary' }}">
                  <div>
                     <strong>{{ $notification->data['title'] ?? 'Notifikasi' }}</strong>
                     <div>{{ $notification->data['message'] ?? '' }}</div>
                     <div class="text-muted small">{{ $notification->created_at?->format('d M Y H:i') }} · {{ $notification->data['type'] ?? $notification->type }}</div>
                  </div>
                  @unless($notification->read_at)
                     <form action="{{ route('notifications.mark-read', $notification->id) }}" method="POST">@csrf<button class="btn btn-sm btn-outline-primary">Tandai Dibaca</button></form>
                  @else
                     <span class="badge bg-label-secondary">Sudah dibaca</span>
                  @endunless
               </div>
            @empty
               <div class="list-group-item text-muted">Belum ada notifikasi.</div>
            @endforelse
         </div>
      </div>
   </div>
@endsection
