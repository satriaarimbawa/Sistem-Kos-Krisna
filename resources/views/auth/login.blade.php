@extends('layouts.auth')

@section('title', 'Login')

@section('content')
<div class="kk-card p-4 p-sm-5">
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary mb-3" style="width: 60px; height: 60px;">
            <i class="bi bi-houses-fill fs-3"></i>
        </div>
        <h1 class="h5 fw-bold mb-1">Sistem Informasi Administrasi</h1>
        <div class="text-muted small">Kos Krisna Denpasar</div>
    </div>

    @if (session('status'))
        <div class="alert alert-info small py-2">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger small py-2">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label for="username" class="form-label small fw-semibold">Username</label>
            <input type="text" class="form-control @error('username') is-invalid @enderror"
                   id="username" name="username" value="{{ old('username') }}"
                   placeholder="Masukkan username akun" required autofocus autocomplete="username">
        </div>

        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Password</label>
            <div class="input-group">
                <input type="password" class="form-control @error('password') is-invalid @enderror"
                       id="password" name="password"
                       placeholder="Masukkan kata sandi" required autocomplete="current-password">
                <button class="btn btn-outline-secondary" type="button" id="togglePassword" aria-label="Lihat atau sembunyikan password">
                    <i class="bi bi-eye" id="togglePasswordIcon"></i>
                </button>
            </div>
        </div>

        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small text-muted" for="remember">Ingat saya di perangkat ini</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 btn-touch fw-semibold">
            <i class="bi bi-box-arrow-in-right"></i> Masuk (Login)
        </button>
    </form>

    <div class="text-center text-muted small mt-4 pt-3 border-top">
        Akun penghuni dibuatkan otomatis oleh Pemilik Kos saat pendaftaran kamar (tanpa registrasi mandiri).
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('togglePassword')?.addEventListener('click', function () {
        const input = document.getElementById('password');
        const icon = document.getElementById('togglePasswordIcon');
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        icon.classList.toggle('bi-eye', !isPassword);
        icon.classList.toggle('bi-eye-slash', isPassword);
    });
</script>
@endpush
