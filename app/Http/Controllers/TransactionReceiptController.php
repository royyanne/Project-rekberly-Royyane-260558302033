<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TransactionReceiptController extends Controller
{
    public function __invoke(Transaction $transaction): View
    {
        Gate::authorize('view', $transaction);

        $transaction->load([
            'seller',
            'buyer',
            'payments',
            'shipment',
            'confirmation',
        ]);

        return view('transactions.receipt', compact('transaction'));
    }
}
