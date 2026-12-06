<!DOCTYPE html>
<html lang="id">
<head>
   <meta charset="utf-8">
   <title>{{ $title }} {{ $nim }}</title>
   <style>
      body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #222; }
      h2, h3, h4 { margin: 0; }
      .center { text-align: center; }
      table { width: 100%; border-collapse: collapse; margin-top: 8px; }
      th, td { border: 1px solid #999; padding: 5px; vertical-align: top; }
      th { background: #eee; text-align: left; }
      .meta td { border: 0; padding: 2px 4px; }
      .right { text-align: right; }
      .center-cell { text-align: center; }
      .semester { margin-top: 16px; }
   </style>
</head>
<body>
   <div class="center">
      <h2>{{ $title }}</h2>
      <h3>{{ config('variables.templateName', 'SIAKA') }}</h3>
   </div>

   <table class="meta">
      <tr><td style="width:150px">NIM</td><td>: {{ $nim }}</td><td style="width:150px">Program Studi</td><td>: {{ $study_program }}</td></tr>
      <tr><td>Nama</td><td>: {{ $name }}</td><td>Fakultas</td><td>: {{ $faculty }}</td></tr>
      <tr><td>Status Kelulusan</td><td>: {{ str_replace('_', ' ', $graduation_status) }}</td><td>IPK</td><td>: {{ number_format((float) $ipk, 2) }}</td></tr>
   </table>

   @foreach ($groups as $group)
      <h4 class="semester">{{ $group['semester_name'] }}</h4>
      <table>
         <thead><tr><th>No</th><th>Kode MK</th><th>Mata Kuliah</th><th class="center-cell">SKS</th><th class="center-cell">Nilai Akhir</th><th class="center-cell">Huruf</th><th class="center-cell">Mutu</th><th class="center-cell">IPK</th></tr></thead>
         <tbody>
            @foreach ($group['rows'] as $index => $row)
               <tr>
                  <td>{{ $index + 1 }}</td>
                  <td>{{ $row['course_code'] }}</td>
                  <td>{{ $row['course_name'] }}</td>
                  <td class="center-cell">{{ $row['sks'] }}</td>
                  <td class="center-cell">{{ $row['final_score'] }}</td>
                  <td class="center-cell">{{ $row['letter_grade'] }}</td>
                  <td class="center-cell">{{ number_format((int) $row['sks'] * (float) $row['grade_point'], 2) }}</td>
                  <td class="center-cell">{{ $row['counted'] ? 'Ya' : 'Ulang' }}</td>
               </tr>
            @endforeach
         </tbody>
      </table>
   @endforeach

   <p class="right" style="margin-top:16px">Total SKS dihitung: <strong>{{ $total_sks }}</strong> · Total mutu: <strong>{{ number_format((float) $total_grade_points, 2) }}</strong> · IPK: <strong>{{ number_format((float) $ipk, 2) }}</strong></p>
</body>
</html>
