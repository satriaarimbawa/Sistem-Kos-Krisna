@extends('layouts.penghuni')

@section('title', 'Beranda Penghuni')
@section('page_title', 'Info Kamar & Tagihan')

@section('content')
<div class="kk-card p-4">
    <h2 class="h5 fw-bold mb-1">Halo, {{ auth()->user()->penghuni?->nama_lengkap ?? auth()->user()->username }}</h2>
    <p class="text-muted mb-0">Portal penghuni siap digunakan. Detail kamar, tagihan, arsip kuitansi, dan keluhan fasilitas akan dibangun di Fase 4.</p>
</div>
@endsection
