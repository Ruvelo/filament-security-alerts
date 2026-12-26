<?php

declare(strict_types=1);

namespace Ruvelo\FilamentSecurityAlerts\Widgets;

use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Ruvelo\FilamentSecurityAlerts\Pages\SecurityAlertsPage;
use Ruvelo\FilamentSecurityAlerts\Support\Summary;

/**
 * Open alerts by severity and how many are exploited in the wild, red when
 * any is, plus when the last check ran. Reads the database and the cache;
 * never a feed.
 */
class SecurityAlertsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    // Two cheap reads; no reason to flash a placeholder first.
    protected static bool $isLazy = false;

    protected ?string $heading = null;

    protected ?string $description = null;

    protected int|array|null $columns = 3;

    protected ?string $pollingInterval = null;

    protected function getHeading(): ?string
    {
        return $this->heading ?? self::t('heading');
    }

    /**
     * @param  array<string, mixed>  $replace
     */
    private static function t(string $key, array $replace = [], ?int $count = null): string
    {
        return SecurityAlertsPage::t('widget.'.$key, $replace, $count);
    }

    public static function canView(): bool
    {
        return SecurityAlertsPage::canAccess();
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $summary = SecurityAlertsPage::summary();
        $page = SecurityAlertsPage::getUrl();

        return [
            $this->exploited($summary, $page),
            $this->severity(self::t('critical'), $summary->critical, 'danger', $page, 'critical'),
            $this->severity(self::t('high'), $summary->high, 'warning', $page, 'high'),
            $this->severity(self::t('medium'), $summary->medium, 'info', $page, 'medium'),
            $this->severity(self::t('low'), $summary->low, 'gray', $page, 'low', 'unknown'),
            $this->lastChecked($summary, $page),
        ];
    }

    private function exploited(Summary $summary, string $page): Stat
    {
        $stat = Stat::make(self::t('exploited'), $summary->exploited)
            ->url($page.'?'.http_build_query(['tableFilters' => ['exploited' => ['isActive' => true]]]));

        if ($summary->exploited === 0) {
            return $stat->description($summary->isClear() ? SecurityAlertsPage::t('all_clear') : self::t('nothing_under_attack'))
                ->descriptionIcon(Heroicon::CheckCircle)
                ->color('success');
        }

        $worst = $summary->worstExploited;

        return $stat
            ->description($worst === null ? self::t('patch_today') : self::t('patch_package_today', ['package' => $worst->package, 'version' => $worst->version]))
            ->descriptionIcon(Heroicon::Fire)
            ->color('danger')
            ->extraAttributes(['class' => 'fi-sa-exploited']);
    }

    private function severity(string $label, int $count, string $color, string $page, string ...$values): Stat
    {
        return Stat::make($label, $count)
            ->color($count > 0 ? $color : 'gray')
            ->url($page.'?'.http_build_query(['tableFilters' => ['severity' => ['values' => array_values($values)]]]));
    }

    private function lastChecked(Summary $summary, string $page): Stat
    {
        $stat = Stat::make(self::t('last_checked'), $summary->checkedAt?->diffForHumans(short: true, parts: 1) ?? self::t('never'))->url($page);

        if ($summary->isStale()) {
            return $stat
                ->description($summary->neverChecked() ? self::t('run_a_check') : self::t('over', ['hours' => SecurityAlertsPage::t('hours', [], $summary->staleAfterHours)]))
                ->descriptionIcon(Heroicon::ExclamationTriangle)
                ->color('warning');
        }

        return $stat
            ->description($summary->packages !== null ? self::t('packages_checked', ['packages' => SecurityAlertsPage::t('packages', [], $summary->packages)]) : self::t('scheduled_daily'))
            ->descriptionIcon($summary->complete ? Heroicon::CheckCircle : Heroicon::ExclamationTriangle)
            ->color($summary->complete ? 'gray' : 'warning');
    }
}
