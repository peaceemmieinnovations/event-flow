@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<section class="sr-auth"><div class="sr-auth__wrap">
<div class="sr-auth__show" data-reveal>
<span class="sr-auth__badge"><i></i>Welcome back</span>
<h1>Your next <em>unforgettable</em> night starts here.</h1><p>Log in to manage tickets, guests and events in one beautiful place.</p>
<ul class="sr-auth__perks">
<li><span>✓</span>Group tickets with a QR code for every guest</li>
<li><span>✓</span>Table &amp; seat picker, no queues at the door</li>
<li><span>✓</span>AI event planner built in, free to start</li>
</ul></div>
<div class="sr-auth__card" data-reveal>
<h2>Log in</h2><p class="sr-auth__sub">Good to see you again.</p>
@include('auth.partials.google-button')
<form class="sr-auth__form" method="POST" action="{{ route('login') }}">
@csrf
@if ($errors->any())<div class="sr-auth__alert" role="alert">{{ $errors->first() }}</div>@endif
<div class="sr-auth__field"><label for="email">Email address</label>
<input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="you@example.com" required autofocus></div>
<div class="sr-auth__field"><label for="password">Password</label>
<input id="password" name="password" type="password" autocomplete="current-password" placeholder="Your password" required></div>
<div class="sr-auth__row"><label class="sr-auth__remember"><input name="remember" type="checkbox" value="1"> Remember me</label>
<a class="sr-auth__link" href="{{ route('password.request') }}">Forgot password?</a></div>
<button class="sr-auth__submit" type="submit">Log in →</button>
</form>
<p class="sr-auth__foot">New to Soirra? <a class="sr-auth__link" href="{{ route('register') }}">Create an account</a></p>
</div></div></section>
@endsection
