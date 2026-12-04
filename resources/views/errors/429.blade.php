@extends('metribay::layouts.auth')
@section('title', __('Too many requests'))
@section('heading', __('Too many requests'))
@section('description', $retryWait ? __('Try again in :time.', ['time' => $retryWait]) : __('Wait a moment and try again.'))
@section('content')
    <div class="error-actions">
        <a class="button button-primary" href="{{ $retryUrl }}">@include('metribay::partials/icon', ['name' => 'refresh']) {{ __('Try again') }}</a>
    </div>
@endsection
