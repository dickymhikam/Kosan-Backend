<?php

namespace App\Filament\Widgets;

use App\Models\listing;
use App\Models\transaction;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class StatsOverview extends BaseWidget
{
    private function getPercentage(int $from, int $to){
        return $to - $from / ($to + $from / 2) * 100;
    }


    protected function getStats(): array
    {
        $newListing = listing::whereMonth('created_at', Carbon::now()->month)->whereYear('created_at', Carbon::now()->year)->count();
        $transaction = transaction::whereStatus('approved')->whereMonth('created_at', Carbon::now()->month)->whereYear('created_at', Carbon::now()->year);
        $prevTransaction = transaction::whereStatus('approved')->whereMonth('created_at', Carbon::now()->subMonth()->month)->whereYear('created_at', Carbon::now()->subMonth()->year);
        $transactionPercentage = $this->getPercentage($prevTransaction->count(), $transaction->count());
        $revenuePercentage = $this->getPercentage($prevTransaction->sum('total_price'), $transaction->sum('total_price'));
        return [
            Stat::make('New Listing of the month', $newListing),
            Stat::make('Transaction of the month', $transaction->count())
            ->description($transactionPercentage > 0 ? "{$transactionPercentage}% increased" : "{$transactionPercentage}% decreased" )
            ->descriptionIcon($transactionPercentage > 0 ? "heroicon-m-arrow-trending-up" : "heroicon-m-arrow-trending-down" )
            ->color($transactionPercentage > 0 ? "success" : "danger"),
            Stat::make('Revenue of the month', Number::currency($transaction->sum('total_price'), 'IDR'))
            ->description($revenuePercentage > 0 ? "{$revenuePercentage}% increased" : "{$revenuePercentage}% decreased" )
            ->descriptionIcon($revenuePercentage > 0 ? "heroicon-m-arrow-trending-up" : "heroicon-m-arrow-trending-down" )
            ->color($revenuePercentage > 0 ? "success" : "danger"),
        ];
    }
}
