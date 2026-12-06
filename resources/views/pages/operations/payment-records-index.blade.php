@extends('layouts/layoutMaster')

@section('title', $title)

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      @if (session('success'))
         <div class="alert alert-success alert-dismissible fade show" role="alert">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif
      @if ($errors->any())
         <div class="alert alert-danger alert-dismissible fade show" role="alert"><strong>Periksa kembali:</strong><ul class="mb-0 mt-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>
      @endif

      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div><h4 class="mb-1">{{ $title }}</h4><p class="text-muted mb-0">Pembayaran manual menunggu verifikasi admin keuangan/akademik.</p></div>
         <a href="{{ route('payment-records.create', request()->only('student_bill_id')) }}" class="btn btn-primary"><i class="ri-add-line me-1"></i>Catat Pembayaran</a>
      </div>

      <div class="card">
         <div class="table-responsive">
            <table class="table table-hover mb-0">
               <thead class="table-light"><tr><th>Mahasiswa</th><th>Tagihan</th><th class="text-end">Jumlah</th><th>Metode / Referensi</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
               <tbody>
                  @forelse ($data as $item)
                     <tr>
                        <td>{{ $item->studentBill->student->name }}</td>
                        <td>{{ $item->studentBill->billingType->name }}<div class="text-muted small">{{ $item->studentBill->semester->name }}</div></td>
                        <td class="text-end">{{ number_format((float) $item->amount, 2) }}</td>
                        <td>{{ $item->method ?: '-' }}<div class="text-muted small">{{ $item->reference_no ?: '-' }}</div></td>
                        <td><span class="badge bg-label-info">{{ \App\Models\PaymentRecord::STATUSES[$item->status] ?? $item->status }}</span>@if ($item->notes)<div class="text-muted small">{{ $item->notes }}</div>@endif</td>
                        <td>
                           <div class="d-flex flex-wrap justify-content-center gap-1">
                              @if ($item->proof_path)
                                 <a href="{{ route('payment-records.proof', $item) }}" class="btn btn-sm btn-outline-primary">Bukti</a>
                              @endif
                              @if ($canVerify && $item->status === 'pending')
                                 <form action="{{ route('payment-records.verify', $item) }}" method="POST">@csrf<button class="btn btn-sm btn-success">Verifikasi</button></form>
                                 <form action="{{ route('payment-records.reject', $item) }}" method="POST" class="d-flex gap-1">@csrf<input type="text" name="notes" class="form-control form-control-sm" placeholder="Alasan tolak" required><button class="btn btn-sm btn-danger">Tolak</button></form>
                              @endif
                           </div>
                        </td>
                     </tr>
                  @empty
                     <tr><td colspan="6" class="text-center py-5 text-muted">Belum ada pembayaran.</td></tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>
@endsection
