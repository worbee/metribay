@extends('metribay::layouts.auth')
@section('title', __('Access denied'))
@section('heading', __('Access denied'))
@section('description', __('You don’t have permission to view this page.'))
@section('content')
    <div class="error-actions">
        <a class="button button-primary" href="{{ $homeUrl }}">{{ __('Go to dashboard') }}</a>
        @if($switchUrl)
            <a class="button button-secondary" href="{{ $switchUrl }}">{{ __('Switch workspace') }}</a>
        @endif
    </div>
@endsection
