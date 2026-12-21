@extends('layouts.app')
@section('title', 'Reset password')
@section('content')
<section class="ef-container ef-container--narrow" data-scroll-section>
    <p class="ef-eyebrow">Account</p>
    <h1 class="ef-heading-xl">Set a new password</h1>
    <form class="ef-form ef-form--narrow" method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-flash />
        <div class="ef-field"><label class="ef-label" for="email">Email</label>
            <input class="ef-input" id="email" name="email" type="email" required autocomplete="email" value="{{ old('email', $email) }}">
            @error('email')<p class="ef-field__error">{{ $message }}</p>@enderror</div>
        <div class="ef-field"><label class="ef-label" for="password">New password</label>
            <input class="ef-input" id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
            @error('password')<p class="ef-field__error">{{ $message }}</p>@enderror</div>
        <div class="ef-field"><label class="ef-label" for="password_confirmation">Confirm password</label>
            <input class="ef-input" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
        <x-ui.button type="submit">Update password</x-ui.button>
    </form>
</section>
@endsection
