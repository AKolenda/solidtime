<?php

declare(strict_types=1);

namespace App\Filament\Support;

use DateTimeImmutable;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Support\Collection;
use stdClass;

final class DashboardTrend extends Trend
{
    /**
     * @param  Collection<int, stdClass>  $values
     * @return Collection<int, TrendValue>
     */
    public function mapValuesToDates(Collection $values): Collection
    {
        if ($this->interval !== 'month') {
            return parent::mapValuesToDates($values);
        }

        // Anchor the annual labels to month starts so month-end and leap-day cutoffs never skip a month.
        $month = DateTimeImmutable::createFromInterface($this->end)
            ->modify('first day of this month')
            ->modify('-1 year');
        $counts = $values->pluck('aggregate', $this->dateAlias);
        $months = [];

        while ($month <= $this->end) {
            $date = $month->format('Y-m');
            $months[] = new TrendValue(date: $date, aggregate: $counts->get($date, 0));
            $month = $month->modify('+1 month');
        }

        return collect($months);
    }
}
