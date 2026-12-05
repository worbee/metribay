@php($scriptStrings = ['Choose a connected account','Color theme: :current','Dark','Down','Event: :title','Light','Matches this device. Right now, :appearance.','No credentials needed','No data','Not checked yet','Partial date.','Paused','Preference saved in this browser.','Preference saved to your account.','Previous (:date)','Previous period','Seems down','Selected period','System','The chart could not load. Daily values remain available below.','The passkey could not be added. Try again.','The passkey could not be used. Try again.','The passkey prompt was cancelled or timed out.','Unavailable','Up','Use a recovery code','Use an authenticator code','Visits','partial'])
@if(app()->getLocale() !== 'en')<script type="application/json" id="metribay-i18n">@json(collect($scriptStrings)->mapWithKeys(fn($text) => [$text => __($text)]), JSON_HEX_TAG | JSON_HEX_AMP)</script>@endif
<script type="module" src="{{ asset('vendor/metribay/app.js') }}?v={{ is_file(public_path('vendor/metribay/app.js')) ? filemtime(public_path('vendor/metribay/app.js')) : 'dev' }}"></script>
@unless($errorPage ?? false)@livewireScripts @endunless
@stack('scripts')

@unless($errorPage ?? false)@include('metribay::partials/analytics')@endunless
