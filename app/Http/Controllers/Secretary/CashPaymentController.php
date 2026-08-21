<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Http\Requests\Secretary\RecordCashPaymentRequest;
use App\Models\Order;
use App\Services\CashPaymentService;
use Illuminate\Http\RedirectResponse;

class CashPaymentController extends Controller
{
    public function store(RecordCashPaymentRequest $request, Order $order, CashPaymentService $payments): RedirectResponse
    {
        $key = $request->validated('idempotency_key');
        $sessionKey = "cash_payment_tokens.{$order->id}";

        if (! hash_equals((string) $request->session()->get($sessionKey), $key)) {
            return back()->withErrors(['payment' => 'Cette confirmation de paiement a expiré. Rechargez la page.']);
        }

        $payment = $payments->record($order, $request->user(), $key, $request->ip());
        $request->session()->forget($sessionKey);

        return redirect()->route('secretary.orders.show', $order)->with('success', "Paiement espèces {$payment->transaction_reference} enregistré.");
    }
}
