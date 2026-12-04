@extends('metribay::layouts.auth')
@section('title', __('Session expired'))
@section('heading', __('Session expired'))
@section('description', __('Reload the page or sign in again to continue.'))
@section('content')
    <div class="error-actions">
        <a class="button button-primary" href="{{ $loginUrl }}">{{ __('Sign in again') }}</a>
        <a class="button button-secondary" href="{{ $retryUrl }}">{{ __('Reload') }}</a>
    </div>
@endsection
