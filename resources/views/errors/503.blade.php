@extends('metribay::layouts.auth')
@section('title', __('Temporarily unavailable'))
@section('heading', __('Temporarily unavailable'))
@section('description', __('Metribay will be back shortly.'))
@section('content')
    <div class="error-actions">
        <a class="button button-primary" href="{{ $retryUrl }}">@include('metribay::partials/icon', ['name' => 'refresh']) {{ __('Try again') }}</a>
    </div>
    @include('metribay::partials/error-reference')
@endsection
