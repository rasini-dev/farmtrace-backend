<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function pay(Request $request)
    {
        $request->validate([
            'card_name' => 'required|string',
            'card_number' => 'required|string|min:12',
            'amount' => 'required|numeric',
            'order_id' => 'nullable|integer',
        ]);

        $payment = Payment::create([
            'order_id' => $request->order_id,
            'card_name' => $request->card_name,
            'card_number_last4' => substr($request->card_number, -4),
            'amount' => $request->amount,
            'status' => 'success',
            'transaction_id' => 'DEMO-' . strtoupper(uniqid()),
        ]);

        return response()->json([
            'message' => 'Payment Successful',
            'payment' => $payment,
        ]);
    }
}
