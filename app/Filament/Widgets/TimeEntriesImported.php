<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardTrend;
use App\Models\TimeEntry;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\TrendValue;

class TimeEntriesImported extends ChartWidget
{
    protected ?string $heading = 'Time Entries Imported';

    public ?string $filter = 'week';

    protected static ?int $sort = 4;

    protected function getData(): array
    {
        $filter = $this->filter;
        $end = now();
        if ($filter === 'week') {
            $start = $end->copy()->subWeek();
        } elseif ($filter === 'month') {
            $start = $end->copy()->subMonth();
        } elseif ($filter === 'year') {
            $start = $end->copy()->subYear();
        } else {
            $start = $end->copy()->subWeek();
        }
        $trend = DashboardTrend::query(
            TimeEntry::query()->where('is_imported', '=', true)
        )
            ->between(
                start: $start,
                end: $end,
            )
            ->perDay();

        if ($filter === 'week') {
            $trend->perDay();
        } elseif ($filter === 'month') {
            $trend->perDay();
        } elseif ($filter === 'year') {
            $trend->perMonth();
        } else {
            $trend->perDay();
        }

        $data = $trend->count();

        return [
            'datasets' => [
                [
                    'label' => $this->heading,
                    'data' => $data->map(fn (TrendValue $value) => $value->aggregate),
                ],
            ],
            'labels' => $data->map(fn (TrendValue $value) => $value->date),
        ];
    }

    protected function getFilters(): ?array
    {
        return [
            'week' => 'Last week',
            'month' => 'Last month',
            'year' => 'Last year',
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
