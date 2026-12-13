{{-- One amount per currency, never added up across currencies. --}}
<strong @class([$class ?? '', 'money-amounts' => count($amounts) > 1])>{{ collect($amounts)->map(fn (array $amount): string => \Illuminate\Support\Number::currency($amount['value'], $amount['currency'], precision: 0, locale: app()->getLocale()))->implode(' · ') }}</strong>
