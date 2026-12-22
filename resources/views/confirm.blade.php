@extends('layout')
@section('content')
<main class="gate"><span class="eyebrow">YOUR PRIVATE INVITATION</span><h1>Come on in.</h1><p>Confirm below to use your one-time sign-in link.</p><form method="post" action="{{ route('login.consume', $token) }}">@csrf<button>Open my little corner ↗</button></form></main>
@endsection
