<?php

namespace App\Http\Controllers;

class PaymentOnboardPlaceholderController extends Controller
{
    public function unavailable(): never
    {
        abort(404);
    }
}
