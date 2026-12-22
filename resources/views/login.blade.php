@extends('layout')
@section('content')
<main class="gate"><span class="eyebrow">A LITTLE CORNER OF THE INTERNET</span><div class="gate-star" aria-hidden="true">✧</div>
<h1>Reserved for two.</h1><p>This little corner of the internet is reserved for two people.</p>
<form method="post" action="{{ route('login.request') }}">@csrf
<label for="email">Your email address</label><input id="email" name="email" type="email" required autocomplete="email" maxlength="254">
@error('email')<p role="alert">{{ $message }}</p>@enderror
<button>Send my private sign-in link <span aria-hidden="true">↗</span></button></form>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
<small>A private gift. No registration, no tracking.</small></main>
@endsection
