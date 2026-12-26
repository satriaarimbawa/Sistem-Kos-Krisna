@extends('layouts.penghuni')

@section('title', 'Arsip Kuitansi')
@section('page_title', 'Arsip Kuitansi Digital')

@section('content')
<div class="kk-card p-3 p-md-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0">Arsip Kuitansi Tagihan & Bukti Pembayaran</h2>
        <form method="GET" action="{{ route('penghuni.kuitansi.index') }}" class="d-flex gap-2">
            <input type="number" name="tahun" class="form-control form-control-sm" style="width: 110px;" placeholder="Tahun" value="{{ $tahun }}" min="2020" max="2035">
            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
        </form>
    </div>

    @if ($arsipList->isEmpty())
        <div class="text-center text-muted py-4">Belum ada arsip kuitansi untuk akun Anda.</div>
    @else
        <div class="table-responsive d-none d-md-block">
            <table class="table align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>No. Kuitansi</th>
                        <th>Periode</th>
                        <th>Jenis</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($arsipList as $t)
                        <tr>
                            <td class="fw-semibold">{{ $t->kuitansi?->nomor_kuitansi ?? '-' }}</td>
                            <td>{{ $t->periode_mulai->translatedFormat('M Y') }}</td>
                            <td>{{ $t->kuitansi?->jenis_kuitansi ?? 'Tagihan' }}</td>
                            <td>Rp {{ number_format((float) $t->total_tagihan, 0, ',', '.') }}</td>
                            <td>
                                <span class="badge {{ $t->status_pembayaran === 'Lunas' ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ $t->status_pembayaran }}
                                </span>
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalKuitansi{{ $t->id }}">
                                    <i class="bi bi-file-image"></i> Lihat / Unduh
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="d-md-none d-flex flex-column gap-2">
            @foreach ($arsipList as $t)
                <div class="border rounded p-3">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <div class="fw-bold">{{ $t->kuitansi?->nomor_kuitansi ?? '-' }}</div>
                            <div class="small text-muted">{{ $t->periode_mulai->translatedFormat('F Y') }} • {{ $t->kuitansi?->jenis_kuitansi ?? 'Tagihan' }}</div>
                        </div>
                        <span class="badge {{ $t->status_pembayaran === 'Lunas' ? 'bg-success' : 'bg-warning text-dark' }}">{{ $t->status_pembayaran }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-2">
                        <span class="fw-semibold">Rp {{ number_format((float) $t->total_tagihan, 0, ',', '.') }}</span>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalKuitansi{{ $t->id }}">Lihat / Unduh</button>
                    </div>
                </div>
            @endforeach
        </div>

        @foreach ($arsipList as $t)
            @include('partials.receipt-modal', ['t' => $t, 'pemilik' => $pemilik, 'isOwner' => false])
        @endforeach
    @endif
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
<script src="{{ asset('js/receipt-export.js') }}"></script>
@endpush
