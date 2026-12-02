@extends('layouts.app')

@section('title', 'Entrar | Arena Society')

@section('content')
<section class="card" style="max-width:480px;margin:60px auto">
    <h1>Acesso administrativo</h1>
    <p>Use estas credenciais para acessar a demonstração local:</p>

    <div style="background:#f2f5f2;border-radius:8px;padding:14px 18px;margin:16px 0">
        <p><strong>Usuário:</strong> Administrador Arena</p>
        <p><strong>E-mail:</strong> <code>admin@arenasociety.com</code></p>
        <p><strong>Senha:</strong> <code>admin102030</code></p>
    </div>

    <form method="post" action="{{ route('login.store') }}">
        @csrf
        <label for="email">E-mail</label><br>
        <input id="email" name="email" type="email" value="{{ old('email', 'admin@arenasociety.com') }}" autocomplete="username" required><br>
        <label for="password">Senha</label><br>
        <input id="password" name="password" type="password" autocomplete="current-password" required><br>
        <button type="submit">Entrar</button>
    </form>
</section>
@endsection
