<details class="account-menu theme-menu">
    <summary class="icon-button theme-cycle" data-theme-menu aria-label="{{ __('Color theme') }}">@include('metribay::partials/icon', ['name' => 'sun'])</summary>
    <div class="menu-popover theme-popover">
        <div class="theme-choices" role="group" aria-label="{{ __('Color theme') }}">
            <button type="button" data-theme-choice="light" aria-pressed="false"><span class="theme-choice-name">{{ __('Light') }}</span><span class="theme-choice-hint">{{ __('Always light') }}</span></button>
            <button type="button" data-theme-choice="dark" aria-pressed="false"><span class="theme-choice-name">{{ __('Dark') }}</span><span class="theme-choice-hint">{{ __('Always dark') }}</span></button>
            <button type="button" data-theme-choice="system" aria-pressed="false"><span class="theme-choice-name">{{ __('System') }}</span><span class="theme-choice-hint" data-theme-system-hint>{{ __('Matches this device') }}</span></button>
        </div>
    </div>
</details>
