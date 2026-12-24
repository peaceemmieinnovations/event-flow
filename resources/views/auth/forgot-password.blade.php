@extends('layouts.app')
@section('title', 'Forgot password')
@section('content')
<section class="sr-auth"><div class="sr-auth__wrap">
<div class="sr-auth__show" data-reveal>
<span class="sr-auth__badge"><i></i>Account recovery</span>
<h1>Forgot it? <em>No wahala.</em></h1><p>Enter your email and we will send you a secure reset link.</p>
<ul class="sr-auth__perks">
<li><span>✓</span>Group tickets with a QR code for every guest</li>
<li><span>✓</span>Table &amp; seat picker, no queues at the door</li>
<li><span>✓</span>AI event planner built in, free to start</li>
</ul></div>
<div class="sr-auth__card" data-reveal>
<h2>Forgot your password?</h2><p class="sr-auth__sub">We will email you a reset link.</p>
<form class="sr-auth__form" method="POST" action="{{ route('password.email') }}">
@csrf
<x-flash />
<div class="sr-auth__field"><label for="email">Email address</label>
<input id="email" name="email" type="email" required autocomplete="email" placeholder="you@example.com" value="{{ old('email') }}" autofocus>
@error('email')<p class="sr-auth__error">{{ $message }}</p>@enderror</div>
<button class="sr-auth__submit" type="submit">Send reset link →</button>
</form>
<p class="sr-auth__foot"><a class="sr-auth__link" href="{{ route('login') }}">← Back to log in</a></p>
</div></div></section>
@endsection
