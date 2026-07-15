<x-guest-layout>
    <h2 class="h5 mb-3 text-center">Masuk ke Akun</h2>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror" required autofocus>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input id="password" type="password" name="password"
                   class="form-control @error('password') is-invalid @enderror" required>
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3 form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label" for="remember">Ingat saya</label>
        </div>

        <button type="submit" class="btn btn-primary w-100">Login</button>
    </form>

    <hr class="my-4">
    <div class="small text-muted">
        <strong>Akun demo:</strong>
        <ul class="mb-0 ps-3">
            <li>staff@test.com / password</li>
            <li>spv@test.com / password</li>
            <li>manager@test.com / password</li>
            <li>direktur@test.com / password</li>
            <li>finance@test.com / password</li>
        </ul>
    </div>
</x-guest-layout>
