<?php

declare(strict_types=1);

namespace Ruvelo\FilamentSecurityAlerts\Pages;

use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Url;
use Ruvelo\FilamentSecurityAlerts\SecurityAlertsPlugin;
use Ruvelo\FilamentSecurityAlerts\Support\Summary;
use Ruvelo\SecurityAdvisories\Severity;
use Ruvelo\SecurityAlerts\CheckResult;
use Ruvelo\SecurityAlerts\Ecosystem;
use Ruvelo\SecurityAlerts\Exceptions\NotInstalled;
use Ruvelo\SecurityAlerts\Models\SecurityAlert;
use Ruvelo\SecurityAlerts\SecurityAlerts;
use UnitEnum;

/**
 * The open alerts from the last check, exploited first, with a button to
 * check again. Reads the package's table; only "Check now" calls a feed.
 */
class SecurityAlertsPage extends Page implements HasTable
{
    use InteractsWithTable;

    /**
     * In the address, so the widget can link to a filtered list.
     *
     * @var array<string, mixed>|null
     */
    #[Url]
    public ?array $tableFilters = null;

    public static function getSlug(?Panel $panel = null): string
    {
        $panel ??= Filament::getCurrentOrDefaultPanel();
        $plugin = $panel?->hasPlugin(SecurityAlertsPlugin::ID) ? $panel->getPlugin(SecurityAlertsPlugin::ID) : null;

        return ($plugin instanceof SecurityAlertsPlugin ? $plugin : SecurityAlertsPlugin::make())->getSlug();
    }

    public static function canAccess(): bool
    {
        return SecurityAlertsPlugin::get()->userCanAccess();
    }

    public static function getNavigationLabel(): string
    {
        return SecurityAlertsPlugin::get()->getNavigationLabel();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return SecurityAlertsPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return SecurityAlertsPlugin::get()->getNavigationIcon();
    }

    public static function getNavigationSort(): ?int
    {
        return SecurityAlertsPlugin::get()->getNavigationSort();
    }

    public static function getNavigationBadge(): ?string
    {
        if (! SecurityAlertsPlugin::get()->hasNavigationBadge()) {
            return null;
        }

        $urgent = self::summary()->urgent;

        return $urgent > 0 ? (string) $urgent : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return self::summary()->exploited > 0 ? 'danger' : 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        $summary = self::summary();

        if ($summary->urgent === 0) {
            return null;
        }

        return match (true) {
            $summary->critical === 0 => self::t('badge.exploited', ['count' => $summary->exploited]),
            $summary->exploited === 0 => self::t('badge.critical', ['count' => $summary->critical]),
            default => self::t('badge.both', ['critical' => $summary->critical, 'exploited' => $summary->exploited]),
        };
    }

    public function getTitle(): string
    {
        return SecurityAlertsPlugin::get()->getNavigationLabel();
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        return [];
    }

    /**
     * Worked out once per request: the badge, its colour and its tooltip,
     * the status line and the widget all read the same one.
     */
    public static function summary(): Summary
    {
        $hours = SecurityAlertsPlugin::get()->getStaleAfterHours();
        $attributes = request()->attributes;
        $key = self::SUMMARY_KEY.$hours;

        $summary = $attributes->get($key);

        if (! $summary instanceof Summary) {
            $summary = Summary::current($hours);
            $attributes->set($key, $summary);
        }

        return $summary;
    }

    /**
     * Drops this request's summary, after a check has changed the answer.
     */
    public static function forgetSummary(): void
    {
        $attributes = request()->attributes;

        foreach (array_keys($attributes->all()) as $key) {
            if (str_starts_with((string) $key, self::SUMMARY_KEY)) {
                $attributes->remove((string) $key);
            }
        }
    }

    private const SUMMARY_KEY = 'filament-security-alerts.summary.';

    /**
     * @param  array<string, mixed>  $replace
     */
    public static function t(string $key, array $replace = [], ?int $count = null): string
    {
        $key = 'filament-security-alerts::security-alerts.'.$key;

        return (string) ($count === null ? __($key, $replace) : trans_choice($key, $count, $replace));
    }

    public function content(Schema $schema): Schema
    {
        $summary = self::summary();

        return $schema->components([
            View::make('filament-security-alerts::status')->viewData(fn (): array => ['summary' => self::summary()]),
            // Without the migration there is no table to query.
            ...($summary->installed ? [EmbeddedTable::make()] : []),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('check')
                ->label(self::t('check_now'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn (): bool => SecurityAlertsPlugin::get()->userCanCheck())
                ->action($this->checkNow(...)),
        ];
    }

    /**
     * Runs a check with fresh feeds, as the scheduler would, and says what
     * it found. Nothing is emailed unless the plugin was told to.
     */
    public function checkNow(): void
    {
        $plugin = SecurityAlertsPlugin::get();

        abort_unless($plugin->userCanCheck(), 403);

        // Each check calls the advisory feeds: once a minute per user is plenty.
        $every = $plugin->getCheckEvery();
        $key = 'filament-security-alerts:check:'.(auth()->id() ?? request()->ip());

        if ($every > 0 && RateLimiter::tooManyAttempts($key, 1)) {
            $wait = max(1, RateLimiter::availableIn($key));

            Notification::make()->warning()
                ->title(self::t('too_soon_title'))
                ->body(self::t('too_soon_body', ['count' => $wait], $wait))
                ->send();

            return;
        }

        if ($every > 0) {
            RateLimiter::hit($key, $every);
        }

        try {
            $result = SecurityAlerts::check(fresh: true, notify: $plugin->notifiesOnCheck());
        } catch (NotInstalled $e) {
            Notification::make()->danger()->persistent()
                ->title(self::t('not_set_up_title'))
                ->body(self::t('not_set_up_body'))
                ->send();

            return;
        }

        Summary::rememberSource($result->report);
        self::forgetSummary();

        self::announce($result)->send();
    }

    public static function announce(CheckResult $result): Notification
    {
        $report = $result->report;
        $counts = $report->counts();
        $open = SecurityAlerts::open()->count();
        $changes = array_filter([
            $result->found->isNotEmpty() ? self::t('new', ['count' => $result->found->count()]) : null,
            $result->resolved->isNotEmpty() ? self::t('fixed', ['count' => $result->resolved->count()]) : null,
        ]);

        if (! $report->isComplete()) {
            return Notification::make()->warning()->persistent()
                ->title(self::t('incomplete_title'))
                ->body(self::t('incomplete_body', ['problems' => implode(' ', $report->problems)]));
        }

        if ($open === 0) {
            return Notification::make()->success()
                ->title(self::t('all_clear'))
                ->body(self::t($changes === [] ? 'clear_body' : 'clear_body_changes', [
                    'packages' => self::t('packages', [], $report->packageCount()),
                    'changes' => implode(', ', $changes),
                ]));
        }

        $body = self::t($changes === [] ? 'open_body' : 'open_body_changes', [
            'alerts' => self::t('open_alerts', [], $open),
            'changes' => implode(', ', $changes),
        ]);
        $notification = Notification::make()->title(self::t(($counts['exploited'] ?? 0) > 0 ? 'complete_exploited' : 'complete'))->body($body);

        return ($counts['exploited'] ?? 0) > 0 ? $notification->danger() : $notification->warning();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => SecurityAlert::query()->open()->worstFirst())
            ->defaultSort(null)
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('exploited_at')
                    ->label(self::t('exploited'))
                    ->badge()
                    ->state(fn (SecurityAlert $record): ?string => $record->isExploited() ? self::t('exploited') : null)
                    ->color('danger')
                    ->icon(Heroicon::Fire)
                    ->placeholder('')
                    ->description(fn (SecurityAlert $record): ?string => $this->exploitedNote($record)),
                TextColumn::make('severity')
                    ->label(self::t('severity'))
                    ->badge()
                    ->formatStateUsing(fn (Severity $state): string => $state->label())
                    ->color(fn (Severity $state): string => match ($state) {
                        Severity::Critical => 'danger',
                        Severity::High => 'warning',
                        Severity::Medium => 'info',
                        Severity::Low, Severity::NotRated => 'gray',
                    }),
                TextColumn::make('package')
                    ->label(self::t('package'))
                    ->weight('medium')
                    ->searchable()
                    ->description(fn (SecurityAlert $record): string => $record->ecosystem->label().($record->dev ? ' · '.self::t('dev') : '')),
                TextColumn::make('title')
                    ->label(self::t('advisory'))
                    ->wrap()
                    ->lineClamp(2)
                    ->searchable(['title', 'cve', 'advisory_id'])
                    ->description(fn (SecurityAlert $record): string => $record->cve ?? $record->advisory_id)
                    ->url(fn (SecurityAlert $record): ?string => self::safeUrl($record->link), shouldOpenInNewTab: true)
                    ->color('primary')
                    ->tooltip(fn (SecurityAlert $record): ?string => self::safeUrl($record->link) === null ? null : self::t('read_advisory')),
                TextColumn::make('version')
                    ->label(self::t('installed'))
                    ->fontFamily('mono'),
                TextColumn::make('fixed_in')
                    ->label(self::t('fixed_in'))
                    ->fontFamily('mono')
                    ->badge()
                    ->color(fn (?string $state): string => $state === null ? 'gray' : 'success')
                    ->placeholder(self::t('no_fix'))
                    ->tooltip(fn (SecurityAlert $record): ?string => $record->fixed_in === null ? null : self::t('affected', ['versions' => $record->affected_versions])),
                TextColumn::make('first_seen_at')
                    ->label(self::t('first_seen'))
                    ->visibleFrom('lg')
                    ->since()
                    ->dateTimeTooltip()
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('severity')
                    ->label(self::t('severity'))
                    ->multiple()
                    ->options(collect(Severity::cases())->mapWithKeys(fn (Severity $severity): array => [$severity->value => $severity->label()])->all()),
                SelectFilter::make('ecosystem')
                    ->label(self::t('ecosystem'))
                    ->options(collect(Ecosystem::cases())->mapWithKeys(fn (Ecosystem $ecosystem): array => [$ecosystem->value => $ecosystem->label()])->all()),
                Filter::make('exploited')
                    ->label(self::t('exploited_in_the_wild'))
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('exploited_at')),
            ])
            ->emptyState(fn (): ?ViewContract => self::summary()->isClear()
                ? view('filament-security-alerts::all-clear', ['summary' => self::summary()])
                : null)
            ->emptyStateHeading(self::t('nothing_matches'))
            ->emptyStateDescription(self::t('nothing_matches_hint'))
            ->emptyStateIcon(Heroicon::OutlinedFunnel);
    }

    /**
     * The catalogue's dates, in words: "Listed 20 Mar 2026 · patch by 3 Apr 2026".
     */
    private function exploitedNote(SecurityAlert $record): ?string
    {
        if (! $record->isExploited()) {
            return null;
        }

        return implode(' · ', array_filter([
            self::t('listed', ['date' => self::day($record->exploited_at)]),
            $record->kev_due_date !== null ? self::t('due', ['date' => self::day($record->kev_due_date)]) : null,
            $record->ransomware ? self::t('ransomware') : null,
        ]));
    }

    /**
     * "20 Mar", or "20 Mar 2025" when it isn't this year.
     */
    private static function day(?CarbonInterface $date): string
    {
        return $date === null ? '' : $date->translatedFormat($date->isCurrentYear() ? 'j M' : 'j M Y');
    }

    /**
     * Advisory links come from feeds: only web links become links.
     */
    public static function safeUrl(?string $url): ?string
    {
        return $url !== null && preg_match('#^https?://#i', $url) === 1 ? $url : null;
    }
}
