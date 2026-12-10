@extends('layouts.guest')

@section('title', 'Masuk — SwiftTrack')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card p-4">
                <div class="text-center mb-4">
                    <h3 class="fw-bold text-navy mb-1">Masuk ke SwiftTrack</h3>
                    <p class="text-muted small mb-0">Kelola pengiriman barang dan pantau status resi</p>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger small">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" id="loginEmail" value="{{ old('email') }}" class="form-control" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" id="loginPassword" class="form-control" required>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="remember" class="form-check-input" id="remember">
                        <label class="form-check-label small" for="remember">Ingat saya</label>
                    </div>
                    <button type="submit" class="btn btn-navy w-100 fw-semibold py-2">Masuk</button>
                </form>

                <hr class="my-4">
                <div class="small text-muted mb-2 fw-semibold">Akun Demo Cepat:</div>
                <div class="d-grid gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="fillDemo('admin@umpri.ac.id')">
                        Demo Admin (admin@umpri.ac.id)
                    </button>
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="fillDemo('bika@umpri.ac.id')">
                        Demo Pengirim (bika@umpri.ac.id)
                    </button>
                </div>

                <p class="text-center small text-muted mt-4 mb-0">
                    Belum punya akun? <a href="{{ route('register') }}" class="text-emerald fw-semibold">Daftar di sini</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function fillDemo(email) {
    document.getElementById('loginEmail').value = email;
    document.getElementById('loginPassword').value = 'password';
}
</script>
@endpush
