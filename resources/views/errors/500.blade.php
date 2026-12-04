@extends('metribay::layouts.auth')
@section('title', __('Something went wrong'))
@section('heading', __('Something went wrong'))
@section('description', __('We couldn’t complete your request.'))
@section('content')
    <div class="error-actions">
        <a class="button button-primary" href="{{ $retryUrl }}">@include('metribay::partials/icon', ['name' => 'refresh']) {{ __('Try again') }}</a>
        <a class="button button-secondary" href="{{ $homeUrl }}">{{ __('Go home') }}</a>
    </div>
    @include('metribay::partials/error-reference')
@endsection
