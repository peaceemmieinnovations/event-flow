@extends('layouts.app')
@section('title', 'Reset password')
@section('content')
<section class="sr-auth"><div class="sr-auth__wrap">
<div class="sr-auth__show" data-reveal>
<span class="sr-auth__badge"><i></i>Almost there</span>
<h1>Set a <em>new password.</em></h1><p>Choose a strong password you have not used on Soirra before.</p>
<ul class="sr-auth__perks">
<li><span>✓</span>Group tickets with a QR code for every guest</li>
<li><span>✓</span>Table &amp; seat picker, no queues at the door</li>
<li><span>✓</span>AI event planner built in, free to start</li>
</ul></div>
<div class="sr-auth__card" data-reveal>
<h2>Set a new password</h2><p class="sr-auth__sub">At least 8 characters.</p>
<form class="sr-auth__form" method="POST" action="{{ route('password.update') }}">
@csrf
<input type="hidden" name="token" value="{{ $token }}">
<x-flash />
<div class="sr-auth__field"><label for="email">Email address</label>
<input id="email" name="email" type="email" required autocomplete="email" value="{{ old('email', $email) }}">
@error('email')<p class="sr-auth__error">{{ $message }}</p>@enderror</div>
<div class="sr-auth__field"><label for="password">New password</label>
<input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="New password">
@error('password')<p class="sr-auth__error">{{ $message }}</p>@enderror</div>
<div class="sr-auth__field"><label for="password_confirmation">Confirm password</label>
<input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" placeholder="Repeat new password"></div>
<button class="sr-auth__submit" type="submit">Update password →</button>
</form>
<p class="sr-auth__foot"><a class="sr-auth__link" href="{{ route('login') }}">← Back to log in</a></p>
</div></div></section>
@endsection
