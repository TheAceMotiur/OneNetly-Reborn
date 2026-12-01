<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PaddleCheckoutPageController extends Controller
{
    /**
     * Show the checkout page Paddle opens at /pay?_ptxn=txn_…
     */
    public function __invoke(Request $request): Response
    {
        $transactionId = trim((string) $request->query('_ptxn'));

        $purchase = $transactionId === ''
            ? null
            : Purchase::query()
                ->with('plan')
                ->where('provider_reference', $transactionId)
                ->first();

        return Inertia::render('pay/Index', [
            'transactionId' => $transactionId,
            'clientToken' => filled(setting('paddle_client_token'))
                ? (string) setting('paddle_client_token')
                : null,
            'environment' => setting('paddle_environment') === 'production' ? 'production' : 'sandbox',
            'planName' => $purchase?->plan?->name,
            'amount' => $purchase?->displayAmount(),
            'purchasesUrl' => route('purchases.index'),
            'pricingUrl' => route('pricing.index'),
        ]);
    }
}
