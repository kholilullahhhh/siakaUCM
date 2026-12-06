@extends('layouts/layoutMaster')

@section('title', 'Catat Pembayaran')

@section('content')
   <div class="container-xxl flex-grow-1 container-p-y">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
         <div><h4 class="mb-1">Catat Pembayaran</h4><p class="text-muted mb-0">Bukti pembayaran bersifat privat dan hanya dapat dilihat pengguna berwenang.</p></div>
         <a href="{{ route('payment-records.index') }}" class="btn btn-outline-secondary"><i class="ri-arrow-left-line me-1"></i>Kembali</a>
      </div>

      <div class="card">
         <div class="card-body">
            <form action="{{ route('payment-records.store') }}" method="POST" enctype="multipart/form-data">
               @csrf
               <div class="row">
                  <div class="col-md-12 mb-4">
                     <label class="form-label" for="student_bill_id">Tagihan <span class="text-danger">*</span></label>
                     <select class="form-select @error('student_bill_id') is-invalid @enderror" id="student_bill_id" name="student_bill_id" required>
                        <option value="">Pilih tagihan</option>
                        @foreach ($bills as $item)
                           <option value="{{ $item->id }}" @selected((string) old('student_bill_id', $bill?->id) === (string) $item->id)>
                              {{ $item->student->name }} — {{ $item->billingType->name }} ({{ $item->semester->name }}) · {{ number_format((float) $item->amount, 2) }}
                           </option>
                        @endforeach
                     </select>
                     @error('student_bill_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-4 mb-4">
                     <label class="form-label" for="amount">Jumlah <span class="text-danger">*</span></label>
                     <input type="number" step="0.01" min="0.01" class="form-control @error('amount') is-invalid @enderror" id="amount" name="amount" value="{{ old('amount') }}" required>
                     @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-4 mb-4">
                     <label class="form-label" for="paid_at">Tanggal Bayar <span class="text-danger">*</span></label>
                     <input type="datetime-local" class="form-control @error('paid_at') is-invalid @enderror" id="paid_at" name="paid_at" value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}" required>
                     @error('paid_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-4 mb-4">
                     <label class="form-label" for="method">Metode</label>
                     <input type="text" class="form-control" id="method" name="method" value="{{ old('method') }}" placeholder="Transfer bank, tunai, dll.">
                  </div>
                  <div class="col-md-6 mb-4">
                     <label class="form-label" for="reference_no">Nomor Referensi</label>
                     <input type="text" class="form-control @error('reference_no') is-invalid @enderror" id="reference_no" name="reference_no" value="{{ old('reference_no') }}">
                     @error('reference_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-6 mb-4">
                     <label class="form-label" for="proof">Bukti Pembayaran</label>
                     <input type="file" class="form-control @error('proof') is-invalid @enderror" id="proof" name="proof" accept=".pdf,.jpg,.jpeg,.png">
                     <div class="form-text">PDF/JPG/PNG maksimal 2 MB. File disimpan privat.</div>
                     @error('proof')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-12 mb-4">
                     <label class="form-label" for="notes">Keterangan</label>
                     <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                  </div>
               </div>
               <div class="d-flex justify-content-end gap-2">
                  <a href="{{ route('payment-records.index') }}" class="btn btn-outline-secondary">Batal</a>
                  <button type="submit" class="btn btn-primary"><i class="ri-save-line me-1"></i>Simpan Pembayaran</button>
               </div>
            </form>
         </div>
      </div>
   </div>
@endsection
