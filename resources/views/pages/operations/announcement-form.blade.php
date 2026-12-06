@extends('layouts/layoutMaster')

@section('title', ($announcement ? 'Edit ' : 'Buat ') . 'Pengumuman')

@section('content')
   @php
      $selectedScope = old('audience_scope', $announcement?->audience_scope ?? 'all');
      $selectedTargets = collect(old('target_ids', $announcement?->targets->pluck('target_id')->all() ?? []))->map(fn ($id) => (string) $id);
      $cohortValue = old('cohort_years', $selectedScope === 'cohort' ? $selectedTargets->implode(',') : '');
   @endphp
   <div class="container-xxl flex-grow-1 container-p-y">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div><h4 class="mb-1">{{ $announcement ? 'Edit' : 'Buat' }} Pengumuman</h4><p class="text-muted mb-0">Pilih audiens dan target yang dituju.</p></div>
         <a href="{{ route('announcements.index') }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Kembali</a>
      </div>

      <div class="card">
         <div class="card-body">
            <form action="{{ $announcement ? route('announcements.update', $announcement) : route('announcements.store') }}" method="POST">
               @csrf
               @if ($announcement) @method('PUT') @endif
               <div class="row">
                  <div class="col-12 mb-4">
                     <label class="form-label" for="title">Judul <span class="text-danger">*</span></label>
                     <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title', $announcement?->title) }}" required>
                     @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-6 mb-4">
                     <label class="form-label" for="audience_scope">Audiens <span class="text-danger">*</span></label>
                     <select class="form-select @error('audience_scope') is-invalid @enderror" id="audience_scope" name="audience_scope" required>
                        @foreach ($scopes as $value => $label)
                           <option value="{{ $value }}" @selected($selectedScope === $value)>{{ $label }}</option>
                        @endforeach
                     </select>
                     @error('audience_scope')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-6 mb-4">
                     <label class="form-label">Mulai / Akhir Tayang</label>
                     <div class="d-flex gap-2">
                        <input type="datetime-local" class="form-control" name="publish_start" value="{{ old('publish_start', $announcement?->publish_start?->format('Y-m-d\TH:i')) }}">
                        <input type="datetime-local" class="form-control" name="publish_end" value="{{ old('publish_end', $announcement?->publish_end?->format('Y-m-d\TH:i')) }}">
                     </div>
                     @error('publish_end')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                  </div>

                  <div class="col-12 mb-4 target-group" data-scope="role" hidden>
                     <label class="form-label" for="target_roles">Role Target</label>
                     <select class="form-select" id="target_roles" name="target_ids[]" multiple size="5">
                        @foreach ($roles as $role)<option value="{{ $role->id }}" @selected($selectedTargets->contains((string) $role->id))>{{ $role->name }}</option>@endforeach
                     </select>
                  </div>
                  <div class="col-12 mb-4 target-group" data-scope="faculty" hidden>
                     <label class="form-label" for="target_faculties">Fakultas Target</label>
                     <select class="form-select" id="target_faculties" name="target_ids[]" multiple size="5">
                        @foreach ($faculties as $faculty)<option value="{{ $faculty->id }}" @selected($selectedTargets->contains((string) $faculty->id))>{{ $faculty->name }}</option>@endforeach
                     </select>
                  </div>
                  <div class="col-12 mb-4 target-group" data-scope="study_program" hidden>
                     <label class="form-label" for="target_programs">Program Studi Target</label>
                     <select class="form-select" id="target_programs" name="target_ids[]" multiple size="5">
                        @foreach ($studyPrograms as $program)<option value="{{ $program->id }}" @selected($selectedTargets->contains((string) $program->id))>{{ $program->name }}</option>@endforeach
                     </select>
                  </div>
                  <div class="col-12 mb-4 target-group" data-scope="cohort" hidden>
                     <label class="form-label" for="cohort_years">Tahun Angkatan (pisahkan koma)</label>
                     <input type="text" class="form-control" id="cohort_years" name="cohort_years" value="{{ $cohortValue }}" placeholder="Contoh: 2024,2025">
                  </div>
                  <div class="col-12 mb-4 target-group" data-scope="user" hidden>
                     <label class="form-label" for="target_users">Pengguna Target</label>
                     <select class="form-select" id="target_users" name="target_ids[]" multiple size="6">
                        @foreach ($users as $user)<option value="{{ $user->id }}" @selected($selectedTargets->contains((string) $user->id))>{{ $user->name }} ({{ $user->email }})</option>@endforeach
                     </select>
                  </div>
                  @error('target_ids')<div class="text-danger small mb-3">{{ $message }}</div>@enderror

                  <div class="col-12 mb-4">
                     <label class="form-label" for="content">Isi Pengumuman <span class="text-danger">*</span></label>
                     <textarea class="form-control @error('content') is-invalid @enderror" id="content" name="content" rows="7" required>{{ old('content', $announcement?->content) }}</textarea>
                     @error('content')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 mb-4">
                     <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $announcement?->is_active ?? true))>
                        <label class="form-check-label" for="is_active">Pengumuman aktif</label>
                     </div>
                  </div>
               </div>
               <div class="d-flex justify-content-end gap-2">
                  <a href="{{ route('announcements.index') }}" class="btn btn-outline-secondary">Batal</a>
                  <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i>Simpan</button>
               </div>
            </form>
         </div>
      </div>
   </div>

   <script>
      const scopeSelect = document.getElementById('audience_scope');
      function syncTargets() {
         document.querySelectorAll('.target-group').forEach((group) => {
            group.hidden = group.dataset.scope !== scopeSelect.value;
         });
      }
      scopeSelect.addEventListener('change', syncTargets);
      syncTargets();
   </script>
@endsection
