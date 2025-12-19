<?php

namespace App\Filament\Widgets;

use App\Models\transaction;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;
use Illuminate\Contracts\Support\Htmlable;

class MonthlyTransactionChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Monthly Transaction Chart';

    protected function getData(): array
    {
        $data = Trend::model(transaction::class)
        ->between(start:now()->startOfMonth(), end:now()->endOfMonth())->perDay()->count();
        return [
            'datasets' => [
                [
                    'label' => 'Transaction created',
                    'data' => $data->map(fn(TrendValue $value) => $value->aggregate),
                ],
            ],
            'labels' => $data->map(fn(TrendValue $value) => $value->date),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    public function getDescription(): string
    {
        return ('The number of transaction created per month');
    }
}
