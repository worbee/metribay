@if($reference)
    <section class="error-support" aria-label="{{ __('Error reference:') }}">
        <p class="error-reference-label">{{ __('Error reference:') }}</p>
        <div class="error-reference">
            <code id="error-reference">{{ $reference }}</code>
            <button type="button" class="button button-secondary" aria-label="{{ __('Copy error reference') }}"
                    data-copy-error-reference data-copied="{{ __('Copied') }}" data-copy-failed="{{ __('Select and copy the error reference.') }}">{{ __('Copy') }}</button>
        </div>
        <p class="sr-only" role="status" data-copy-error-status></p>
        @if($reportUrl)
            <a class="text-link error-report" href="{{ $reportUrl }}">@include('metribay::partials/icon', ['name' => 'mail']) {{ __('Report this problem') }}</a>
        @endif
    </section>
@endif
