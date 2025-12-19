<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\Store;
use App\Models\listing;
use App\Models\transaction;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;;

class TransactionController extends Controller
{
    public function index()
    {
        $transaction = transaction::with('listing')->whereUserId(auth()->id())->paginate();
        
        return response()->json([
            'success' => true,
            'message' => 'Get all my transaction',
            'data' => $transaction,
        ]);
    }

    private function _fullyBookedChecker(Store $request)
    {
        $listing = listing::find($request->listing_id);
        $runningTransactionCount = transaction::whereListingId($listing->id)
            ->whereNot('status', 'canceled')
            ->where(function ($query) use ($request) {
                $query->whereBetween('start_date', [
                    $request->start_date,
                    $request->end_date,
                ])->orWhereBetween('end_date', [
                    $request->start_date,
                    $request->end_date,
                ])->orWhere(function ($subQuery) use ($request) {
                    $subQuery->where('start_date', '<', $request->start_date)
                        ->where('end_date', '>', $request->end_date);
                });
            })->count();

        if ($runningTransactionCount >= $listing->max_person) {
            throw new HttpResponseException(
                response()->json([
                    'success' => false,
                    'message' => 'Listing is fully book',
                ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY)
            );
        }
        return true;
    }

    public function isAvailable(Store $request)
    {
        $this->_fullyBookedChecker($request);

        return response()->json([
            'success' => true,
            'message' => 'Listing is ready to book',
        ]);
    }

    public function store(Store $request)
    {
        $this->_fullyBookedChecker($request);

        $transaction = transaction::create([
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'listing_id' => $request->listing_id,
            'user_id' => auth()->id()
        ]);

        $transaction->listing;

        return response()->json([
            'success' => true,
            'message' => 'New transaction created',
            'data' => $transaction
        ]);
    }

    public function show(transaction $transaction) :JsonResponse
    {
        if ($transaction->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], JsonResponse::HTTP_UNAUTHORIZED);
        }

        $transaction->listing;
        return response()->json([
            'success' => true,
            'message' => 'Get detail transaction',
            'data' => $transaction

        ]);
    }
}
