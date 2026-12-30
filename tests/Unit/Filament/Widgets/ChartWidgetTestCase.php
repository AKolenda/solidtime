<?php

declare(strict_types=1);

namespace Tests\Unit\Filament\Widgets;

use App\Models\User;
use Closure;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Livewire\Features\SupportTesting\Testable;
use Tests\Unit\Filament\FilamentTestCase;

abstract class ChartWidgetTestCase extends FilamentTestCase
{
    // Disjoint windows let each widget exercise both calendars in one database transaction.
    protected const ANNUAL_CHART_CASES = [
        'month end' => [
            'start' => '2025-12-31 12:00:00',
            'end' => '2026-12-31 12:00:00',
            'labels' => [
                '2025-12', '2026-01', '2026-02', '2026-03', '2026-04', '2026-05', '2026-06',
                '2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12',
            ],
            'entries' => [1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1],
            'registrations' => [1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 2],
        ],
        'leap day' => [
            // The rolling cutoff overflows into March. February still needs a zero bucket.
            'start' => '2027-03-01 12:00:00',
            'end' => '2028-02-29 12:00:00',
            'labels' => [
                '2027-02', '2027-03', '2027-04', '2027-05', '2027-06', '2027-07', '2027-08',
                '2027-09', '2027-10', '2027-11', '2027-12', '2028-01', '2028-02',
            ],
            'entries' => [0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1],
            'registrations' => [0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 2],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Config::set('auth.super_admins', ['admin@example.com']);
        $user = User::factory()->withPersonalOrganization()->create([
            'email' => 'admin@example.com',
        ]);

        $this->actingAs($user);
    }

    /**
     * @param  Testable<ChartWidget>  $response
     * @param  list<string>  $labels
     * @param  list<int>  $counts
     */
    protected function assertAnnualChart(Testable $response, int $total, array $labels, array $counts): void
    {
        $response->assertSuccessful();
        $data = $this->getChartData($response);
        $this->assertSame($total, $this->sumOfChartData($data));
        $this->assertCount(13, $data['labels']);
        $this->assertSame($labels[0], $data['labels']->first());
        $this->assertSame($labels[12], $data['labels']->last());
        $this->assertSame($labels, $data['labels']->all());
        $this->assertSame($counts, $data['datasets'][0]['data']->all());
    }

    /**
     * Calls the protected getData() method of the chart widget of the given Livewire test.
     *
     * @param  Testable<ChartWidget>  $testable
     * @return array{datasets: array<int, array{label: string, data: Collection<int, int>}>, labels: Collection<int, string>}
     */
    protected function getChartData(Testable $testable): array
    {
        /** @var ChartWidget $widget */
        $widget = $testable->instance();

        /** @var array{datasets: array<int, array{label: string, data: Collection<int, int>}>, labels: Collection<int, string>} $data */
        $data = Closure::bind(fn (): array => $this->getData(), $widget, $widget)();

        return $data;
    }

    /**
     * @param  array{datasets: array<int, array{label: string, data: Collection<int, int>}>, labels: Collection<int, string>}  $data
     */
    protected function sumOfChartData(array $data): int
    {
        return (int) $data['datasets'][0]['data']->sum();
    }
}
