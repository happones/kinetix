<?php

declare(strict_types=1);

namespace Happones\Kinetix\ReportsCenter;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * A period relative to the moment a report run is created: "previous week"
 * on a Monday schedule is the week that just ended, every week. Weeks start
 * on Monday.
 */
enum ReportPeriodPreset: string
{
    case Today         = 'today';
    case Yesterday     = 'yesterday';
    case Last7Days     = 'last_7_days';
    case Last30Days    = 'last_30_days';
    case ThisWeek      = 'this_week';
    case PreviousWeek  = 'previous_week';
    case ThisMonth     = 'this_month';
    case PreviousMonth = 'previous_month';
    case ThisYear      = 'this_year';
    case PreviousYear  = 'previous_year';

    public function label(): string
    {
        return (string) __('kinetix::kinetix.report_period_'.$this->value);
    }

    /**
     * The first and the last day of the period, as seen at `$now`. The
     * "this …" periods end today; "last N days" include today.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function range(CarbonImmutable $now): array
    {
        $today = $now->startOfDay();

        return match ($this) {
            self::Today         => [$today, $today],
            self::Yesterday     => [$today->subDay(), $today->subDay()],
            self::Last7Days     => [$today->subDays(6), $today],
            self::Last30Days    => [$today->subDays(29), $today],
            self::ThisWeek      => [$today->startOfWeek(CarbonInterface::MONDAY), $today],
            self::PreviousWeek  => [$today->subWeek()->startOfWeek(CarbonInterface::MONDAY), $today->subWeek()->endOfWeek(CarbonInterface::SUNDAY)->startOfDay()],
            self::ThisMonth     => [$today->startOfMonth(), $today],
            self::PreviousMonth => [$today->subMonthNoOverflow()->startOfMonth(), $today->subMonthNoOverflow()->endOfMonth()->startOfDay()],
            self::ThisYear      => [$today->startOfYear(), $today],
            self::PreviousYear  => [$today->subYear()->startOfYear(), $today->subYear()->endOfYear()->startOfDay()],
        };
    }
}
