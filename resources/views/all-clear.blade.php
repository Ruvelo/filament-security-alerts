@php
    /** @var \Ruvelo\FilamentSecurityAlerts\Support\Summary $summary */
    $t = fn (string $key, array $replace = []): string => __('filament-security-alerts::security-alerts.'.$key, $replace);
@endphp

<div class="fi-ta-empty-state fi-sa-clear" role="status">
    <div class="fi-ta-empty-state-content">
        <div class="fi-ta-empty-state-icon-bg">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedShieldCheck" class="fi-icon" />
        </div>

        @if ($summary->neverChecked())
            <h4 class="fi-ta-empty-state-heading">{{ $t('nothing_found') }}</h4>
            <p class="fi-ta-empty-state-description">{{ $t('no_check_hint') }}</p>
        @else
            <h4 class="fi-ta-empty-state-heading">{{ $t('all_clear') }}</h4>
            <p class="fi-ta-empty-state-description">
                @if ($summary->packages !== null)
                    {{ $t('none_of_count', ['count' => number_format($summary->packages)]) }}
                @else
                    {{ $t('none_of') }}
                @endif
                {{ $t('checked_ago', ['when' => $summary->checkedAt?->diffForHumans()]) }}
            </p>
        @endif
    </div>
</div>
