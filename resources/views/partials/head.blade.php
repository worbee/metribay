<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#fafaf7">
@unless($errorPage ?? false)<meta name="csrf-token" content="{{ csrf_token() }}">@endunless
<meta name="robots" content="noindex,nofollow">
<title>@yield('title', __('Dashboard')) · Metribay</title>
{{-- Signed-in display preferences come from the account, so the first paint already has the chosen theme and spacing. --}}
@php($mbPreferences = ! ($errorPage ?? false) && auth()->check() ? \Metribay\Core\Services\UserPreferences::all(auth()->user()) + ['url' => route('metribay.preferences')] : null)
<script>
window.metribayPreferences = {{ \Illuminate\Support\Js::from($mbPreferences) }};
try { var mbPick = function (key, fallback) { var mb = window.metribayPreferences; if (mb && mb.chosen.indexOf(key) >= 0) return mb.values[key]; try { return localStorage.getItem('metribay.' + key) || fallback; } catch (_) { return fallback; } }; var mbTheme = mbPick('theme', 'system'); document.documentElement.dataset.theme = mbTheme === 'system' ? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : mbTheme; var mbBar = document.querySelector('meta[name="theme-color"]'); if (mbBar) mbBar.setAttribute('content', document.documentElement.dataset.theme === 'dark' ? '#101925' : '#fafaf7'); document.documentElement.dataset.density = mbPick('density', 'comfortable'); } catch (_) {}
</script>
<link rel="icon" href="{{ asset('vendor/metribay/metribay-favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('vendor/metribay/apple-touch-icon.png') }}">
<link rel="stylesheet" href="{{ asset('vendor/metribay/app.css') }}?v={{ is_file(public_path('vendor/metribay/app.css')) ? filemtime(public_path('vendor/metribay/app.css')) : 'dev' }}">
@unless($errorPage ?? false)@livewireStyles @endunless
@stack('head')
