@extends('auth.layout')
@section('title', 'Potvrda prijave')
@section('content')
    <h1>Potvrda prijave</h1>
    @if ($totp)
        <p>Unesite šestocifreni kod iz aplikacije za provjeru.</p>
    @else
        <p>Poslali smo šestocifreni kod na {{ $email }}. Važi 10 minuta.</p>
    @endif
    @if (session('status'))<p class="ok">{{ session('status') }}</p>@endif
    <form method="POST" action="{{ route('mfa.verify') }}">
        @csrf
        <label for="code">Kod</label>
        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required autofocus>
        @error('code')<p class="err">{{ $message }}</p>@enderror
        <button type="submit">Potvrdi</button>
    </form>
    @unless ($totp)
        <form method="POST" action="{{ route('mfa.resend') }}">@csrf<button type="submit" class="link">Pošalji novi kod</button></form>
    @endunless
@endsection
