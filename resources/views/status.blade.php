@php
    /** @var \Ruvelo\FilamentSecurityAlerts\Support\Summary $summary */
    $t = fn (string $key, array $replace = []): string => __('filament-security-alerts::security-alerts.'.$key, $replace);
    $time = $summary->checkedAt === null ? '' : '<time datetime="'.e($summary->checkedAt->toIso8601String()).'" title="'.e($summary->checkedAt->toDayDateTimeString()).'">'.e($summary->checkedAt->diffForHumans()).'</time>';
@endphp

<div class="fi-sa-status" role="status">
    @if (! $summary->installed)
        <x-filament::badge color="danger" :icon="\Filament\Support\Icons\Heroicon::ExclamationCircle">{{ $t('not_set_up') }}</x-filament::badge>
        <span>{!! $t('table_missing') !!}</span>
    @elseif ($summary->neverChecked())
        <x-filament::badge color="warning" :icon="\Filament\Support\Icons\Heroicon::ExclamationTriangle">{{ $t('not_checked') }}</x-filament::badge>
        <span>{{ $t('not_checked_hint') }}</span>
    @elseif ($summary->isStale())
        <x-filament::badge color="warning" :icon="\Filament\Support\Icons\Heroicon::ExclamationTriangle">{{ $t('out_of_date') }}</x-filament::badge>
        <span>
            {!! $t('last_checked_at', ['time' => $time]) !!}
            {{ $t('scheduler_running') }}
        </span>
    @else
        <x-filament::badge color="gray" :icon="\Filament\Support\Icons\Heroicon::Clock">{{ $t('checked') }}</x-filament::badge>
        <span>
            {!! $time !!}@if ($summary->packages !== null), {{ $t('looked_at', ['packages' => trans_choice('filament-security-alerts::security-alerts.packages', $summary->packages)]) }} @endif@if ($summary->source !== null) · {{ $t('via', ['source' => $summary->source]) }}@endif
        </span>
    @endif

    @if ($summary->installed && ! $summary->complete && ! $summary->neverChecked())
        <x-filament::badge color="warning" :icon="\Filament\Support\Icons\Heroicon::ExclamationTriangle">{{ $t('incomplete') }}</x-filament::badge>
        <span>{{ $t('incomplete_hint') }}</span>
    @endif
</div>
