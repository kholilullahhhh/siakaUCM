@php
   $configData = Helper::appClasses();
   $stats = $dashboard['stats'];
   $academic = $dashboard['academic'];
   $attendance = $dashboard['attendance'];
   $selectedSemester = $dashboard['selected_semester'];
   $statCards = [
      ['label' => 'Total Mahasiswa', 'value' => $stats['students_total'], 'icon' => 'ri-user-line', 'color' => 'primary', 'hint' => 'Seluruh mahasiswa terdaftar'],
      ['label' => 'Mahasiswa Aktif', 'value' => $stats['students_active'], 'icon' => 'ri-user-follow-line', 'color' => 'success', 'hint' => 'Status aktif'],
      ['label' => 'Mahasiswa Nonaktif', 'value' => $stats['students_inactive'], 'icon' => 'ri-user-unfollow-line', 'color' => 'secondary', 'hint' => 'Status tidak aktif'],
      ['label' => 'Mahasiswa Cuti', 'value' => $stats['students_leave'], 'icon' => 'ri-user-shared-line', 'color' => 'warning', 'hint' => 'Sedang menjalani cuti'],
      ['label' => 'Total Dosen', 'value' => $stats['lecturers_total'], 'icon' => 'ri-user-voice-line', 'color' => 'info', 'hint' => 'Dosen aktif'],
      ['label' => 'Total Fakultas', 'value' => $stats['faculties_total'], 'icon' => 'ri-building-2-line', 'color' => 'primary', 'hint' => 'Fakultas aktif'],
      ['label' => 'Total Program Studi', 'value' => $stats['programs_total'], 'icon' => 'ri-book-open-line', 'color' => 'success', 'hint' => 'Program studi aktif'],
      ['label' => 'Total Mata Kuliah', 'value' => $stats['courses_total'], 'icon' => 'ri-book-marked-line', 'color' => 'info', 'hint' => 'Mata kuliah aktif'],
      ['label' => 'Kelas Semester Ini', 'value' => $stats['offerings_total'], 'icon' => 'ri-group-line', 'color' => 'warning', 'hint' => $selectedSemester?->name ?? 'Belum ada semester dipilih'],
   ];
@endphp

@extends('layouts/layoutMaster')

@section('title', 'Dashboard Administrator')

@section('vendor-style')
   @vite(['resources/assets/vendor/libs/apex-charts/apex-charts.scss', 'resources/assets/vendor/libs/swiper/swiper.scss'])
@endsection

@section('page-style')
   @vite(['resources/assets/vendor/scss/pages/cards-statistics.scss', 'resources/assets/vendor/scss/pages/cards-analytics.scss'])
@endsection

@section('vendor-script')
   @vite(['resources/assets/vendor/libs/apex-charts/apexcharts.js'])
@endsection

@section('content')
   <div class="row g-2">
      <div class="col-12">
         <div class="card">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
               <div>
                  <p class="text-muted mb-1">{{ $dashboard['university_name'] }}</p>
                  <h4 class="mb-1">Dashboard Administrator</h4>
                  <p class="mb-0 text-muted">Selamat datang kembali, <strong>{{ $dashboard['greeting_name'] }}</strong>. Pantau aktivitas akademik melalui ringkasan berikut.</p>
               </div>
               <div class="text-end">
                  <div class="fw-semibold">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</div>
                  <div class="text-muted">
                     @if ($selectedSemester)
                        {{ $selectedSemester->name }} · {{ $selectedSemester->academicYear?->name }}
                     @else
                        Belum ada semester aktif
                     @endif
                  </div>
                  <span class="badge bg-label-success mt-1">{{ $selectedSemester ? 'Semester terpilih' : 'Menunggu semester aktif' }}</span>
               </div>
            </div>
         </div>
      </div>

      <div class="col-12">
         <form method="GET" action="{{ route('dashboard') }}" class="card">
            <div class="card-body">
               <div class="row g-2 align-items-end">
                  <div class="col-md-6 col-xl-2">
                     <label class="form-label" for="academic_year_id">Tahun Akademik</label>
                     <select class="form-select" id="academic_year_id" name="academic_year_id">
                        <option value="">Semua tahun</option>
                        @foreach ($dashboard['options']['academic_years'] as $year)
                           <option value="{{ $year->id }}" @selected((string) $dashboard['filters']['academic_year_id'] === (string) $year->id)>{{ $year->name }}</option>
                        @endforeach
                     </select>
                  </div>
                  <div class="col-md-6 col-xl-2">
                     <label class="form-label" for="semester_id">Semester</label>
                     <select class="form-select" id="semester_id" name="semester_id">
                        <option value="">Semester aktif</option>
                        @foreach ($dashboard['options']['semesters'] as $semester)
                           <option value="{{ $semester->id }}" @selected((string) $dashboard['filters']['semester_id'] === (string) $semester->id)>{{ $semester->name }}</option>
                        @endforeach
                     </select>
                  </div>
                  <div class="col-md-6 col-xl-2">
                     <label class="form-label" for="faculty_id">Fakultas</label>
                     <select class="form-select" id="faculty_id" name="faculty_id">
                        <option value="">Semua fakultas</option>
                        @foreach ($dashboard['options']['faculties'] as $faculty)
                           <option value="{{ $faculty->id }}" @selected((string) $dashboard['filters']['faculty_id'] === (string) $faculty->id)>{{ $faculty->name }}</option>
                        @endforeach
                     </select>
                  </div>
                  <div class="col-md-6 col-xl-2">
                     <label class="form-label" for="study_program_id">Program Studi</label>
                     <select class="form-select" id="study_program_id" name="study_program_id">
                        <option value="">Semua program studi</option>
                        @foreach ($dashboard['options']['study_programs'] as $program)
                           <option value="{{ $program->id }}" @selected((string) $dashboard['filters']['study_program_id'] === (string) $program->id)>{{ $program->name }}</option>
                        @endforeach
                     </select>
                  </div>
                  <div class="col-md-12 col-xl-4 d-flex justify-content-end align-items-end gap-2">
                     <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm">Reset Filter</a>
                     <button type="submit" class="btn btn-primary btn-sm"><i class="ri-filter-3-line me-1"></i>Terapkan Filter</button>
                  </div>
               </div>
            </div>
         </form>
      </div>

      @foreach ($statCards as $card)
         <div class="col-xl-4 col-md-6">
            <div class="card h-100">
               <div class="card-body d-flex align-items-center gap-2">
                  <div class="avatar avatar-md">
                     <span class="avatar-initial rounded bg-label-{{ $card['color'] }}"><i class="{{ $card['icon'] }}"></i></span>
                  </div>
                  <div class="min-w-0">
                     <div class="text-muted text-truncate">{{ $card['label'] }}</div>
                     <h4 class="mb-0">{{ number_format($card['value'], 0, ',', '.') }}</h4>
                     <small class="text-muted text-truncate d-block">{{ $card['hint'] }}</small>
                  </div>
               </div>
            </div>
         </div>
      @endforeach

      <div class="col-xl-8">
         <div class="card h-100">
            <div class="card-header border-bottom">
               <h5 class="card-title mb-0">Perkembangan Mahasiswa per Angkatan</h5>
            </div>
            <div class="card-body">
               @if (array_sum($dashboard['charts']['students_by_entry_year']['values']) > 0)
                  <div id="chartStudentsByEntryYear"></div>
               @else
                  <div class="text-center text-muted py-4">Belum ada data mahasiswa untuk ditampilkan.</div>
               @endif
            </div>
         </div>
      </div>

      <div class="col-xl-4">
         <div class="card h-100">
            <div class="card-header border-bottom">
               <h5 class="card-title mb-0">Presensi Semester</h5>
            </div>
            <div class="card-body">
               @if ($attendance['total'] > 0)
                  <div id="chartAttendance"></div>
                  <div class="text-center mt-2">
                     <span class="text-muted">Persentase hadir</span>
                     <h4 class="mb-0">{{ number_format((float) $attendance['percentage'], 2, ',', '.') }}%</h4>
                     <small class="text-muted">{{ number_format($attendance['hadir'], 0, ',', '.') }} dari {{ number_format($attendance['total'], 0, ',', '.') }} catatan valid</small>
                  </div>
               @else
                  <div class="text-center text-muted py-4">Belum ada catatan presensi pada semester ini.</div>
               @endif
            </div>
         </div>
      </div>

      <div class="col-xl-4">
         <div class="card h-100">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Distribusi per Fakultas</h5></div>
            <div class="card-body">
               @if (array_sum($dashboard['charts']['students_by_faculty']['values']) > 0)
                  <div id="chartStudentsByFaculty"></div>
               @else
                  <div class="text-center text-muted py-4">Belum ada data distribusi fakultas.</div>
               @endif
            </div>
         </div>
      </div>

      <div class="col-xl-4">
         <div class="card h-100">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Distribusi per Program Studi</h5></div>
            <div class="card-body">
               @if (array_sum($dashboard['charts']['students_by_program']['values']) > 0)
                  <div id="chartStudentsByProgram"></div>
               @else
                  <div class="text-center text-muted py-4">Belum ada data distribusi program studi.</div>
               @endif
            </div>
         </div>
      </div>

      <div class="col-xl-4">
         <div class="card h-100">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Distribusi Status Mahasiswa</h5></div>
            <div class="card-body">
               @if (array_sum($dashboard['charts']['students_by_status']['values']) > 0)
                  <div id="chartStudentsByStatus"></div>
               @else
                  <div class="text-center text-muted py-4">Belum ada data status mahasiswa.</div>
               @endif
            </div>
         </div>
      </div>

      <div class="col-xl-6">
         <div class="card h-100">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Ringkasan Akademik Semester</h5></div>
            <div class="list-group list-group-flush">
               <div class="list-group-item d-flex justify-content-between"><span>Sudah registrasi (disetujui)</span><strong>{{ number_format($academic['approved_registrations'], 0, ',', '.') }}</strong></div>
               <div class="list-group-item d-flex justify-content-between"><span>Belum registrasi selesai</span><strong>{{ number_format($academic['not_registered'], 0, ',', '.') }}</strong></div>
               <div class="list-group-item d-flex justify-content-between"><span>KRS draft</span><strong>{{ number_format($academic['krs_draft'], 0, ',', '.') }}</strong></div>
               <div class="list-group-item d-flex justify-content-between"><span>KRS menunggu persetujuan</span><strong>{{ number_format($academic['krs_submitted'], 0, ',', '.') }}</strong></div>
               <div class="list-group-item d-flex justify-content-between"><span>KRS disetujui / selesai</span><strong>{{ number_format($academic['krs_approved'], 0, ',', '.') }}</strong></div>
               <div class="list-group-item d-flex justify-content-between"><span>KRS ditolak</span><strong>{{ number_format($academic['krs_rejected'], 0, ',', '.') }}</strong></div>
               <div class="list-group-item d-flex justify-content-between"><span>KRS perlu revisi</span><strong>{{ number_format($academic['krs_revised'], 0, ',', '.') }}</strong></div>
               <div class="list-group-item d-flex justify-content-between"><span>Kelas aktif semester ini</span><strong>{{ number_format($academic['active_offerings'], 0, ',', '.') }}</strong></div>
            </div>
         </div>
      </div>

      <div class="col-xl-6">
         <div class="card h-100">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Informasi Akademik</h5></div>
            <div class="card-body">
               @if ($selectedSemester)
                  <dl class="row mb-3">
                     <dt class="col-sm-5 text-muted fw-normal">Semester aktif</dt><dd class="col-sm-7 mb-1">{{ $selectedSemester->name }}</dd>
                     <dt class="col-sm-5 text-muted fw-normal">Tahun akademik</dt><dd class="col-sm-7 mb-1">{{ $selectedSemester->academicYear?->name }}</dd>
                     <dt class="col-sm-5 text-muted fw-normal">Perkuliahan</dt><dd class="col-sm-7 mb-1">{{ $selectedSemester->start_date?->format('d M Y') }} — {{ $selectedSemester->end_date?->format('d M Y') }}</dd>
                     <dt class="col-sm-5 text-muted fw-normal">Periode registrasi</dt><dd class="col-sm-7 mb-1">{{ $selectedSemester->registration_start?->format('d M Y') ?: '-' }} — {{ $selectedSemester->registration_end?->format('d M Y') ?: '-' }}</dd>
                     <dt class="col-sm-5 text-muted fw-normal">Periode KRS</dt><dd class="col-sm-7 mb-0">{{ $selectedSemester->krs_start?->format('d M Y') ?: '-' }} — {{ $selectedSemester->krs_end?->format('d M Y') ?: '-' }}</dd>
                  </dl>
               @else
                  <p class="text-muted mb-3">Belum ada semester aktif yang dipilih.</p>
               @endif

               <h6 class="mt-3">Agenda Kalender Akademik</h6>
               @forelse ($dashboard['calendars'] as $event)
                  <div class="d-flex justify-content-between gap-3 border-top py-2">
                     <span>{{ $event->title }}</span>
                     <span class="text-muted text-nowrap">{{ $event->start_date?->format('d M Y') }} — {{ $event->end_date?->format('d M Y') }}</span>
                  </div>
               @empty
                  <p class="text-muted mb-0">Belum ada agenda kalender akademik pada semester ini.</p>
               @endforelse
            </div>
         </div>
      </div>

      <div class="col-xl-8">
         <div class="card h-100">
            <div class="card-header border-bottom d-flex justify-content-between align-items-center">
               <h5 class="card-title mb-0">Aktivitas Akademik Terbaru</h5>
               @if (auth()->user()->hasPermission('activity-log.index', 'read'))
                  <a href="{{ route('activity-log.index') }}" class="btn btn-sm btn-outline-primary">Lihat Semua Aktivitas</a>
               @endif
            </div>
            <div class="table-responsive">
               <table class="table table-hover mb-0">
                  <thead class="table-light"><tr><th>No</th><th>Aktivitas</th><th>Pengguna</th><th>Modul</th><th>Waktu</th><th>Status</th></tr></thead>
                  <tbody>
                     @forelse ($dashboard['activities'] as $index => $activity)
                        <tr>
                           <td>{{ $index + 1 }}</td>
                           <td>{{ $activity['activity'] }}</td>
                           <td>{{ $activity['user'] }}</td>
                           <td>{{ $activity['module'] }}</td>
                           <td class="text-nowrap">{{ $activity['time']?->format('d M Y H:i') }}</td>
                           <td><span class="badge bg-label-info">{{ $activity['status'] }}</span></td>
                        </tr>
                     @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada aktivitas terbaru.</td></tr>
                     @endforelse
                  </tbody>
               </table>
            </div>
         </div>
      </div>

      <div class="col-xl-4">
         <div class="card h-100">
            <div class="card-header border-bottom"><h5 class="card-title mb-0">Quick Action</h5></div>
            <div class="card-body">
               @forelse ($dashboard['quick_actions'] as $action)
                  <a href="{{ route($action['route']) }}" class="d-flex align-items-center gap-3 text-decoration-none border rounded-3 p-2 mb-2">
                     <span class="avatar avatar-sm"><span class="avatar-initial rounded bg-label-primary"><i class="{{ $action['icon'] }}"></i></span></span>
                     <span class="text-heading fw-medium">{{ $action['label'] }}</span>
                     <i class="ri-arrow-right-s-line ms-auto"></i>
                  </a>
               @empty
                  <p class="text-muted mb-0">Tidak ada quick action yang tersedia untuk permission Anda.</p>
               @endforelse
            </div>
         </div>
      </div>
   </div>
@endsection

@section('page-script')
   <script>
      document.addEventListener('DOMContentLoaded', function () {
         const charts = @json($dashboard['charts']);
         const colors = ['#696cff', '#71dd37', '#03c3ec', '#ffab00', '#ff3e1d', '#6d788d'];

         function renderChart(id, data, type, height) {
            const element = document.getElementById(id);
            if (!element || !window.ApexCharts) return;

            const options = {
               chart: { type: type, height: height || 300, toolbar: { show: false }, fontFamily: 'Inter, sans-serif' },
               series: [{ name: 'Jumlah', data: data.values }],
               labels: data.labels,
               colors: colors,
               legend: { show: type !== 'area', position: 'bottom' },
               tooltip: { enabled: true },
               noData: { text: 'Belum ada data' }
            };

            if (type === 'area') {
               options.stroke = { curve: 'smooth', width: 2 };
               options.fill = { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } };
               options.xaxis = { categories: data.labels };
               options.yaxis = { labels: { formatter: value => Math.round(value) } };
               delete options.labels;
            }

            if (type === 'bar') {
               options.plotOptions = { bar: { borderRadius: 5, horizontal: false } };
               options.xaxis = { categories: data.labels };
               options.yaxis = { labels: { formatter: value => Math.round(value) } };
               delete options.labels;
            }

            if (type === 'donut') {
               options.plotOptions = { pie: { donut: { labels: { show: true, total: { show: true, label: 'Total' } } } };
               options.dataLabels = { enabled: true, formatter: value => value.toFixed(1) + '%' };
            }

            new ApexCharts(element, options).render();
         }

         renderChart('chartStudentsByEntryYear', charts.students_by_entry_year, 'area', 240);
         renderChart('chartAttendance', charts.attendance, 'donut', 210);
         renderChart('chartStudentsByFaculty', charts.students_by_faculty, 'bar', 240);
         renderChart('chartStudentsByProgram', charts.students_by_program, 'donut', 240);
         renderChart('chartStudentsByStatus', charts.students_by_status, 'donut', 240);
      });
   </script>
@endsection
