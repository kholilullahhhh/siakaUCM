@extends('layouts/layoutMaster')

@section('title', $title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div><h4 class="mb-1">{{ $title }}</h4><p class="text-muted mb-0">{{ $description }}</p></div>
         @if ($canManage)
            <a href="{{ route('announcements.create') }}" class="btn btn-primary"><i class="ri-add-line me-1"></i>Buat Pengumuman</a>
         @endif
      </div>

      <div class="card mb-4">
         <div class="card-header border-bottom"><h5 class="card-title mb-0">Pengumuman untuk Anda</h5></div>
         <div class="list-group list-group-flush">
            @forelse ($visible as $item)
               <a href="{{ route('announcements.show', $item) }}" class="list-group-item list-group-item-action d-flex justify-content-between gap-3 flex-wrap">
                  <span><strong>{{ $item->title }}</strong><span class="text-muted d-block small">{{ $item->publish_start?->format('d M Y H:i') }} · {{ \App\Models\Announcement::SCOPES[$item->audience_scope] ?? $item->audience_scope }}</span></span>
                  <span class="badge {{ in_array($item->id, $readIds, true) ? 'bg-label-secondary' : 'bg-label-primary' }}">{{ in_array($item->id, $readIds, true) ? 'Sudah dibaca' : 'Baru' }}</span>
               </a>
            @empty
               <div class="list-group-item text-muted">Belum ada pengumuman untuk Anda.</div>
            @endforelse
         </div>
      </div>

      @if ($canManage)
         <div class="card">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Kelola Semua Pengumuman</h5></div>
            <div class="table-responsive">
               <table class="table table-hover mb-0">
                  <thead class="table-light"><tr><th>Judul</th><th>Audiens</th><th>Tayang</th><th class="text-center">Dibaca</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
                  <tbody>
                     @forelse ($manageable as $item)
                        <tr>
                           <td>{{ $item->title }}</td>
                           <td>{{ \App\Models\Announcement::SCOPES[$item->audience_scope] ?? $item->audience_scope }}</td>
                           <td>{{ $item->publish_start?->format('d M Y H:i') ?: 'Langsung' }} — {{ $item->publish_end?->format('d M Y H:i') ?: 'Tanpa batas' }}</td>
                           <td class="text-center">{{ $item->reads_count }}</td>
                           <td><span class="badge {{ $item->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                           <td>
                              <div class="d-flex justify-content-center gap-1">
                                 <a href="{{ route('announcements.show', $item) }}" class="btn btn-sm btn-outline-primary">Lihat</a>
                                 <a href="{{ route('announcements.edit', $item) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                 <form action="{{ route('announcements.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus pengumuman ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>
                              </div>
                           </td>
                        </tr>
                     @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada pengumuman.</td></tr>
                     @endforelse
                  </tbody>
               </table>
            </div>
         </div>
      @endif
   </div>
@endsection
