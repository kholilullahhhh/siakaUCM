@extends('layouts/layoutMaster')

@section('title', $announcement->title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div>
            <h4 class="mb-1">{{ $announcement->title }}</h4>
            <p class="text-muted mb-0">{{ $announcement->publish_start?->format('d M Y H:i') }} · {{ \App\Models\Announcement::SCOPES[$announcement->audience_scope] ?? $announcement->audience_scope }}</p>
         </div>
         <a href="{{ route('announcements.index') }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Kembali</a>
      </div>
      <div class="card">
         <div class="card-body" style="white-space: pre-wrap;">{{ $announcement->content }}</div>
      </div>
      <p class="text-muted mt-3 mb-0">Pengumuman ini telah ditandai sebagai dibaca untuk akun Anda.</p>
   </div>
@endsection
