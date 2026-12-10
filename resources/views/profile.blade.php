@extends('metribay::layouts/app')
@section('title', __('Profile and preferences'))
@section('content')
<header class="page-heading"><div><div class="eyebrow">{{ __('Personal settings') }}</div><h1>{{ __('Profile and preferences') }}</h1><p class="page-description">{{ __('Your sign-in details, security, language and how Metribay looks.') }}</p></div></header>
@php($profileLinks = array_filter([
    ['id' => 'details', 'label' => __('Personal details')],
    ['id' => 'password-change', 'label' => __('Password')],
    \Illuminate\Support\Facades\Route::has('two-factor.enable') ? ['id' => 'two-factor', 'label' => __('Two-factor authentication')] : null,
    \Illuminate\Support\Facades\Route::has('passkey.store') ? ['id' => 'passkeys', 'label' => __('Passkeys')] : null,
    ['id' => 'language', 'label' => __('Language')],
    ['id' => 'appearance', 'label' => __('Appearance')],
]))
@php($hostProfileSections = collect((array) config('metribay.profile_sections', []))->filter(fn ($section) => is_array($section) && ! empty($section['id']) && ! empty($section['view']))->values())
<nav class="profile-sections" aria-label="{{ __('On this page') }}"><ul>@foreach($profileLinks as $link)<li><a href="#{{ $link['id'] }}">{{ $link['label'] }}</a></li>@endforeach @foreach($hostProfileSections as $section)<li><a href="#{{ $section['id'] }}">{{ isset($section['label']) ? __($section['label']) : \Illuminate\Support\Str::headline($section['id']) }}</a></li>@endforeach</ul></nav>
<section class="settings-section" id="details" aria-labelledby="profile-heading">
    <div class="section-intro"><h2 id="profile-heading">{{ __('Personal details') }}</h2><p>{{ __('Your name and sign-in email.') }}</p></div>
    <form class="form-stack form-width" method="POST" action="{{ url('/user/profile-information') }}">@csrf @method('PUT')
        <div class="field"><label for="profile-name">{{ __('Name') }}</label><input id="profile-name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required maxlength="120"></div>
        <div class="field"><label for="profile-email">{{ __('Email address') }}</label><input id="profile-email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required></div>
        <div class="field"><label for="profile-current-password">{{ __('Current password') }}</label><input id="profile-current-password" name="current_password" type="password" autocomplete="current-password" aria-describedby="profile-password-hint"><p id="profile-password-hint" class="field-hint">{{ __('Enter your current password only when changing your email address.') }}</p></div>
        <div><button class="button button-primary" type="submit">{{ __('Save details') }}</button></div>
    </form>
</section>
<section class="settings-section" id="password-change" aria-labelledby="password-heading">
    <div class="section-intro"><h2 id="password-heading">{{ __('Password') }}</h2><p>{{ __('Use a strong, unique password.') }}</p></div>
    <form class="form-stack form-width" method="POST" action="{{ url('/user/password') }}">@csrf @method('PUT')
        <div class="field"><label for="current_password">{{ __('Current password') }}</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required></div>
        <div class="form-grid"><div class="field"><label for="new-password">{{ __('New password') }}</label><input id="new-password" name="password" type="password" autocomplete="new-password" minlength="14" required></div><div class="field"><label for="password_confirmation">{{ __('Confirm password') }}</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="14" required></div></div>
        <p class="field-hint">{{ __('At least 14 characters.') }}</p><div><button class="button button-primary" type="submit">{{ __('Update password') }}</button></div>
    </form>
</section>
@if (\Illuminate\Support\Facades\Route::has('two-factor.enable'))
<section class="settings-section" id="two-factor" aria-labelledby="two-factor-heading">
    <div class="section-intro"><h2 id="two-factor-heading">{{ __('Two-factor authentication') }}</h2><p>{{ __('An extra layer of protection when you sign in.') }}</p></div>
    <div class="form-stack form-width">
    @if (!$user->two_factor_secret)
        <p class="muted">{{ __('Use an authenticator app to verify your identity when you sign in.') }}</p>
        <form method="POST" action="{{ route('two-factor.enable') }}">@csrf<button class="button button-primary" type="submit">{{ __('Enable two-factor authentication') }}</button></form>
    @elseif ((int)session('auth.password_confirmed_at', 0) < time() - (int)config('auth.password_timeout', 10800))
        <p class="muted">{{ __('Confirm your password to view two-factor setup and recovery details.') }}</p>
        <a class="button button-secondary" href="{{ route('password.confirm') }}">{{ __('Confirm password') }}</a>
    @elseif (!$user->two_factor_confirmed_at)
        <p>{{ __('Scan this QR code in your authenticator app, then enter a code to finish setup.') }}</p>
        <div class="qr-code">{!! $user->twoFactorQrCodeSvg() !!}</div>
        <details class="disclosure"><summary>{{ __('Enter setup key manually') }}</summary><code class="secret-code">{{ decrypt($user->two_factor_secret) }}</code></details>
        <form class="form-stack" method="POST" action="{{ route('two-factor.confirm') }}">@csrf<div class="field"><label for="setup-code">{{ __('Authentication code') }}</label><input id="setup-code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></div><div><button class="button button-primary" type="submit">{{ __('Confirm setup') }}</button></div></form>
    @else
        <div class="inline-status">@include('metribay::partials/icon', ['name'=>'check']) {{ __('Two-factor authentication is enabled.') }}</div>
        <details class="disclosure"><summary>{{ __('View recovery codes') }}</summary><p class="field-hint">{{ __('Save these somewhere private. Each code can be used once.') }}</p><div class="recovery-codes">@foreach ($user->recoveryCodes() as $code)<code>{{ $code }}</code>@endforeach</div></details>
        @if (\Illuminate\Support\Facades\Route::has('two-factor.recovery-codes'))
        <form method="POST" action="{{ url('/user/two-factor-recovery-codes') }}">@csrf<button class="button button-secondary" type="submit">{{ __('Generate new recovery codes') }}</button></form>
        @endif
        <form method="POST" action="{{ route('two-factor.disable') }}" data-confirm="{{ __('Disable two-factor authentication for your account?') }}">@csrf @method('DELETE')<button class="button button-danger-quiet" type="submit">{{ __('Disable two-factor authentication') }}</button></form>
    @endif
    </div>
</section>
@endif
@if (\Illuminate\Support\Facades\Route::has('passkey.store'))
@php($passkeys = $user->passkeys()->orderBy('created_at')->get())
@php($passwordConfirmed = (int) session('auth.password_confirmed_at', 0) >= time() - (int) config('auth.password_timeout', 10800))
<section class="settings-section" id="passkeys" aria-labelledby="passkeys-heading">
    <div class="section-intro"><h2 id="passkeys-heading">{{ __('Passkeys') }}</h2><p>{{ __('Sign in with Touch ID, Face ID, Windows Hello or a security key instead of your password and code.') }}</p></div>
    <div class="form-stack form-width">
    @if ($passkeys->isEmpty())
        <p class="muted">{{ __('No passkeys yet. Your password keeps working after you add one.') }}</p>
    @else
        <ul class="passkey-list">
        @foreach ($passkeys as $passkey)
            <li class="passkey-item">
                @include('metribay::partials/icon', ['name'=>'key'])
                <div class="passkey-details"><strong>{{ $passkey->name }}</strong><span>{{ $passkey->authenticator ? $passkey->authenticator.' · ' : '' }}{{ __('Added :date', ['date' => $passkey->created_at?->translatedFormat('j M Y')]) }} · {{ $passkey->last_used_at ? __('Last used :date', ['date' => $passkey->last_used_at->translatedFormat('j M Y')]) : __('Not used yet') }}</span></div>
                @if ($passwordConfirmed)
                <form method="POST" action="{{ route('passkey.destroy', $passkey) }}" data-confirm="{{ __('Remove the passkey “:name”? You can still sign in with your password.', ['name' => $passkey->name]) }}">@csrf @method('DELETE')<button class="button button-danger-quiet" type="submit">{{ __('Remove') }}</button></form>
                @endif
            </li>
        @endforeach
        </ul>
    @endif
    @if (! $passwordConfirmed)
        <p class="muted">{{ __('Confirm your password to add or remove passkeys.') }}</p>
        <a class="button button-secondary" href="{{ route('password.confirm') }}">{{ __('Confirm password') }}</a>
    @else
        <form class="form-stack" data-passkey data-options-url="{{ route('passkey.registration-options') }}" data-submit-url="{{ route('passkey.store') }}" data-confirm-url="{{ route('password.confirm') }}" hidden>
            <div class="field"><label for="passkey-name">{{ __('Passkey name') }}</label><input id="passkey-name" name="name" maxlength="80" required placeholder="{{ __('For example, MacBook Touch ID') }}" autocomplete="off"><p class="field-hint">{{ __('Your browser or device asks you to confirm with your fingerprint, face, PIN or security key.') }}</p></div>
            <div><button class="button button-primary" type="submit">{{ __('Add a passkey') }}</button></div>
            <p class="passkey-error" role="alert" data-passkey-error hidden></p>
        </form>
        <p class="muted" data-passkey-unsupported hidden>{{ __('This browser can’t create passkeys. Try a current version of Safari, Chrome, Edge or Firefox.') }}</p>
    @endif
    </div>
</section>
@endif
<section class="settings-section" id="language" aria-labelledby="language-heading">
    <div class="section-intro"><h2 id="language-heading">{{ __('Language') }}</h2><p>{{ __('Used for the interface and the emails Metribay sends you.') }}</p></div>
    <div class="form-stack form-width">@include('metribay::partials/language-select')<p class="field-hint">{{ __('Names and content from your providers are shown as they are.') }}</p></div>
</section>
<div id="appearance" class="profile-anchor">@include('metribay::partials/appearance')</div>
@foreach($hostProfileSections as $section)
<div id="{{ $section['id'] }}" class="profile-anchor">@include($section['view'], ['user' => $user])</div>
@endforeach
@endsection
