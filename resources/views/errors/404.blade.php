@extends('metribay::layouts.auth')
@section('title', __('Page not found'))
@section('heading', __('Page not found'))
@section('description', __('This page may have moved or been deleted.'))
@section('content')
    <div class="error-actions">
        <a class="button button-primary" href="{{ $signedIn ? $homeUrl : $loginUrl }}">{{ $homeLabel }}</a>
        <a class="button button-secondary" href="{{ $backUrl }}">@include('metribay::partials/icon', ['name' => 'arrow-left']) {{ __('Back') }}</a>
    </div>
@endsection
