<!DOCTYPE html>
<html lang="id">
<head>
   <meta charset="utf-8">
   <title>KRS {{ $card->student->nim }}</title>
   <style>
      body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
      h1, h2, h3 { margin: 0; }
      .center { text-align: center; }
      table { width: 100%; border-collapse: collapse; margin-top: 16px; }
      th, td { border: 1px solid #999; padding: 6px; vertical-align: top; }
      th { background: #eee; text-align: left; }
      .meta { margin-top: 14px; }
      .meta td { border: 0; padding: 2px 4px; }
      .right { text-align: right; }
   </style>
</head>
<body>
   <div class="center">
      <h2>Kartu Rencana Studi (KRS)</h2>
      <h3>{{ config('variables.templateName', 'SIAKA') }}</h3>
      <p>{{ $card->semester->academicYear?->name }} · {{ $card->semester->name }}</p>
   </div>

   <table class="meta">
      <tr><td style="width:160px">NIM</td><td>: {{ $card->student->nim }}</td><td style="width:160px">Program Studi</td><td>: {{ $card->student->studyProgram?->name }}</td></tr>
      <tr><td>Nama</td><td>: {{ $card->student->name }}</td><td>Fakultas</td><td>: {{ $card->student->studyProgram?->faculty?->name }}</td></tr>
      <tr><td>Dosen Wali</td><td>: {{ $card->academicAdvisor?->name ?: '-' }}</td><td>Status</td><td>: Disetujui</td></tr>
   </table>

   <table>
      <thead>
         <tr><th>No</th><th>Kode MK</th><th>Mata Kuliah</th><th>Kelas</th><th>Jadwal</th><th>SKS</th></tr>
      </thead>
      <tbody>
         @foreach ($card->details->where('status', 'active') as $index => $detail)
            <tr>
               <td>{{ $index + 1 }}</td>
               <td>{{ $detail->classOffering->course->code }}</td>
               <td>{{ $detail->classOffering->course->name }}</td>
               <td>{{ $detail->classOffering->class_code }}</td>
               <td>
                  @foreach ($detail->classOffering->schedules->where('is_active', true) as $schedule)
                     {{ \App\Models\Schedule::DAYS[$schedule->day_of_week] ?? $schedule->day_of_week }} {{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }}<br>
                  @endforeach
               </td>
               <td class="right">{{ $detail->sks_snapshot }}</td>
            </tr>
         @endforeach
         <tr>
            <td colspan="5" class="right"><strong>Total SKS</strong></td>
            <td class="right"><strong>{{ $card->total_sks }}</strong></td>
         </tr>
      </tbody>
   </table>

   <p class="right" style="margin-top:24px">Disetujui oleh,<br><br><br>{{ $card->reviewedBy?->name ?: $card->academicAdvisor?->name ?: '-' }}</p>
</body>
</html>
