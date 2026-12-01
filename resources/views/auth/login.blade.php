@extends('layouts.app')

@section('content')
<section class="section">
    <div class="container">
        <form class="summary-card login-wrap" method="post" action="{{ route('login.store') }}">
            @csrf
            <h1 class="h4 mb-3">Masuk</h1>
            <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>@error('email')<div class="field-error">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label" for="password">Kata sandi</label><input class="form-control" id="password" type="password" name="password" required></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="remember" id="remember" value="1"><label class="form-check-label" for="remember">Ingat saya</label></div>
            <button class="btn btn-brand w-100" type="submit">Masuk</button>
        </form>
    </div>
</section>
@endsection
