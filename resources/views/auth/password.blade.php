@extends($layout)

@section('title', 'Ubah Password')
@section('page_title', 'Ubah Password Akun')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-6">
        <div class="kk-card p-4">
            <h2 class="h6 fw-bold mb-1">Ganti Password Mandiri</h2>
            <p class="text-muted small mb-4">Pastikan password baru minimal 6 karakter dan mudah Anda ingat.</p>

            @if ($errors->any())
                <div class="alert alert-danger small py-2">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="current_password" class="form-label small fw-semibold">Password Lama</label>
                    <input type="password" name="current_password" id="current_password" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold">Password Baru</label>
                    <input type="password" name="password" id="password" class="form-control" minlength="6" required>
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" minlength="6" required>
                </div>

                <button type="submit" class="btn btn-primary btn-touch w-100 fw-semibold">
                    <i class="bi bi-check2-circle"></i> Simpan Password Baru
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
