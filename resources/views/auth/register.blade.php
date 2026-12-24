@extends('layouts.app')
@section('title', 'Create account')
@section('content')
<section class="sr-auth"><div class="sr-auth__wrap">
<div class="sr-auth__show" data-reveal>
<span class="sr-auth__badge"><i></i>Join Soirra</span>
<h1>Make room for what <em>moves you.</em></h1><p>Create your free account to discover events or host your own like a pro.</p>
<ul class="sr-auth__perks">
<li><span>✓</span>Group tickets with a QR code for every guest</li>
<li><span>✓</span>Table &amp; seat picker, no queues at the door</li>
<li><span>✓</span>AI event planner built in, free to start</li>
</ul></div>
<div class="sr-auth__card" data-reveal>
<h2>Create account</h2><p class="sr-auth__sub">Free forever for guests. No card needed.</p>
@include('auth.partials.google-button')
<form class="sr-auth__form" method="POST" action="{{ route('register') }}">
@csrf
@if ($errors->any())<div class="sr-auth__alert" role="alert">{{ $errors->first() }}</div>@endif
<div class="sr-auth__field"><label for="name">Full name</label>
<input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" placeholder="Your name" required autofocus></div>
<div class="sr-auth__field"><label for="email">Email address</label>
<input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="you@example.com" required></div>
<div class="sr-auth__field"><label for="password">Password</label>
<input id="password" name="password" type="password" autocomplete="new-password" placeholder="At least 8 characters" required minlength="8"></div>
<div class="sr-auth__field"><label for="password_confirmation">Confirm password</label>
<input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" placeholder="Repeat your password" required></div>
<button class="sr-auth__submit" type="submit">Create my account →</button>
</form>
<p class="sr-auth__foot">Already have an account? <a class="sr-auth__link" href="{{ route('login') }}">Log in</a></p>
</div></div></section>
@endsection
