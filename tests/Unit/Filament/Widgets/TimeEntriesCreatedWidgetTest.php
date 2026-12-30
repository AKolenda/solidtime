<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Widgets;

use App\Filament\Widgets\TimeEntriesCreated;
use App\Models\TimeEntry;
use Carbon\CarbonImmutable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\UsesClass;

#[UsesClass(TimeEntriesCreated::class)]
class TimeEntriesCreatedWidgetTest extends ChartWidgetTestCase
{
    public function test_widget_renders_with_filters(): void
    {
        // Act
        $response = Livewire::test(TimeEntriesCreated::class);

        // Assert
        $response->assertSuccessful();
        $response->assertSee('Time Entries Created');
        $response->assertSee('Last week');
        $response->assertSee('Last month');
        $response->assertSee('Last year');
        $response->assertSet('filter', 'week');
    }

    public function test_counts_only_non_imported_time_entries_created_in_the_last_week_by_default(): void
    {
        // Arrange
        TimeEntry::factory()->createMany([
            ['created_at' => now()->subDay(), 'is_imported' => false],
            ['created_at' => now()->subDays(2), 'is_imported' => false],
            ['created_at' => now()->subDays(2), 'is_imported' => true],
            ['created_at' => now()->subDays(10), 'is_imported' => false],
        ]);

        // Act
        $response = Livewire::test(TimeEntriesCreated::class);

        // Assert
        $response->assertSuccessful();
        $data = $this->getChartData($response);
        $this->assertSame('Time Entries Created', $data['datasets'][0]['label']);
        $this->assertSame(2, $this->sumOfChartData($data));
        $this->assertCount(8, $data['labels']);
        $this->assertSame(now()->subWeek()->format('Y-m-d'), $data['labels']->first());
        $this->assertSame(now()->format('Y-m-d'), $data['labels']->last());
    }

    public function test_month_filter_counts_time_entries_created_in_the_last_month_per_day(): void
    {
        // Arrange
        TimeEntry::factory()->createMany([
            ['created_at' => now()->subDay(), 'is_imported' => false],
            ['created_at' => now()->subDays(10), 'is_imported' => false],
            ['created_at' => now()->subDays(10), 'is_imported' => true],
            ['created_at' => now()->subMonths(2), 'is_imported' => false],
        ]);

        // Act
        $response = Livewire::test(TimeEntriesCreated::class)
            ->set('filter', 'month');

        // Assert
        $response->assertSuccessful();
        $response->assertDispatched('updateChartData');
        $data = $this->getChartData($response);
        $this->assertSame(2, $this->sumOfChartData($data));
        $this->assertSame(now()->subMonth()->format('Y-m-d'), $data['labels']->first());
        $this->assertSame(now()->format('Y-m-d'), $data['labels']->last());
    }

    public function test_year_filter_counts_time_entries_created_in_the_last_year_per_month(): void
    {
        foreach (self::ANNUAL_CHART_CASES as $case) {
            $start = CarbonImmutable::parse($case['start'], 'UTC');
            $end = CarbonImmutable::parse($case['end'], 'UTC');
            $this->travelTo($end);

            TimeEntry::factory()->createMany([
                ['created_at' => $start->subDay(), 'is_imported' => false],
                ['created_at' => $start->subSecond(), 'is_imported' => false],
                ['created_at' => $start, 'is_imported' => false],
                ['created_at' => $start->addDays(60), 'is_imported' => true],
                ['created_at' => $end, 'is_imported' => false],
                ['created_at' => $end->addSecond(), 'is_imported' => false],
            ]);

            $response = Livewire::test(TimeEntriesCreated::class)->set('filter', 'year');

            $this->assertAnnualChart($response, 2, $case['labels'], $case['entries']);
        }
    }

    public function test_unknown_filter_falls_back_to_last_week(): void
    {
        // Arrange
        TimeEntry::factory()->createMany([
            ['created_at' => now()->subDay(), 'is_imported' => false],
            ['created_at' => now()->subDays(10), 'is_imported' => false],
        ]);

        // Act
        $response = Livewire::test(TimeEntriesCreated::class)
            ->set('filter', 'unknown');

        // Assert
        $response->assertSuccessful();
        $data = $this->getChartData($response);
        $this->assertSame(1, $this->sumOfChartData($data));
        $this->assertCount(8, $data['labels']);
    }
}
