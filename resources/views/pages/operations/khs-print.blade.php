<!DOCTYPE html>
<html lang="id">
<head>
   <meta charset="utf-8">
   <title>KHS {{ $result->student->nim }}</title>
   <style>
      body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
      h2, h3 { margin: 0; }
      .center { text-align: center; }
      table { width: 100%; border-collapse: collapse; margin-top: 14px; }
      th, td { border: 1px solid #999; padding: 6px; vertical-align: top; }
      th { background: #eee; text-align: left; }
      .meta td { border: 0; padding: 2px 4px; }
      .right { text-align: right; }
      .center-cell { text-align: center; }
   </style>
</head>
<body>
   <div class="center">
      <h2>Kartu Hasil Studi (KHS)</h2>
      <h3>{{ config('variables.templateName', 'SIAKA') }}</h3>
      <p>{{ $result->semester->academicYear?->name }} · {{ $result->semester->name }}</p>
   </div>

   <table class="meta">
      <tr><td style="width:150px">NIM</td><td>: {{ $result->student->nim }}</td><td style="width:150px">Program Studi</td><td>: {{ $result->student->studyProgram?->name }}</td></tr>
      <tr><td>Nama</td><td>: {{ $result->student->name }}</td><td>Fakultas</td><td>: {{ $result->student->studyProgram?->faculty?->name }}</td></tr>
   </table>

   <table>
      <thead><tr><th>No</th><th>Kode MK</th><th>Mata Kuliah</th><th class="center-cell">SKS</th><th class="center-cell">Nilai Akhir</th><th class="center-cell">Huruf</th><th class="center-cell">Mutu</th></tr></thead>
      <tbody>
         @foreach ($grades as $index => $grade)
            <tr>
               <td>{{ $index + 1 }}</td>
               <td>{{ $grade->course_code_snapshot }}</td>
               <td>{{ $grade->course_name_snapshot }}</td>
               <td class="center-cell">{{ $grade->sks_snapshot }}</td>
               <td class="center-cell">{{ $grade->final_score }}</td>
               <td class="center-cell">{{ $grade->letter_grade }}</td>
               <td class="center-cell">{{ number_format((int) $grade->sks_snapshot * (float) $grade->grade_point, 2) }}</td>
            </tr>
         @endforeach
         <tr>
            <td colspan="6" class="right"><strong>Total SKS / IPS</strong></td>
            <td class="center-cell"><strong>{{ $result->total_sks }} / {{ number_format((float) $result->ips, 2) }}</strong></td>
         </tr>
      </tbody>
   </table>

   <p class="right" style="margin-top:18px">IPK kumulatif semester ini: <strong>{{ number_format((float) $result->ipk, 2) }}</strong></p>
</body>
</html>
