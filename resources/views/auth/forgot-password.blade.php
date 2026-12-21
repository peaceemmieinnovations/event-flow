@extends('layouts.app')
@section('title', 'Forgot password')
@section('content')
<section class="ef-container ef-container--narrow" data-scroll-section>
    <p class="ef-eyebrow">Account</p>
    <h1 class="ef-heading-xl">Forgot your password?</h1>
    <p class="ef-lead">Enter your email and we will send a reset link.</p>
    <form class="ef-form ef-form--narrow" method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-flash />
        <div class="ef-field"><label class="ef-label" for="email">Email</label>
            <input class="ef-input" id="email" name="email" type="email" required autocomplete="email" value="{{ old('email') }}">
            @error('email')<p class="ef-field__error">{{ $message }}</p>@enderror</div>
        <x-ui.button type="submit">Send reset link</x-ui.button>
        <a class="ef-link" href="{{ route('login') }}">Back to sign in</a>
    </form>
</section>
@endsection
