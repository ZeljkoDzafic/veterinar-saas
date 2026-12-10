@extends('auth.layout')
@section('title', 'Aplikacija za provjeru')
@section('content')
    <h1>Aplikacija za provjeru (TOTP)</h1>
    <p>Dodajte ključ u aplikaciju za provjeru (npr. Google Authenticator, Aegis), pa potvrdite kodom.</p>
    <p><strong>Ključ:</strong> <code>{{ $secret }}</code></p>
    <p class="muted">otpauth veza: <code>{{ $uri }}</code></p>
    <form method="POST" action="{{ route('mfa.totp.confirm') }}">
        @csrf
        <label for="code">Kod iz aplikacije</label>
        <input id="code" name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required>
        @error('code')<p class="err">{{ $message }}</p>@enderror
        <button type="submit">Uključi</button>
    </form>
@endsection
