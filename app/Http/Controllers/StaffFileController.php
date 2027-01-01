<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffFileController extends Controller
{
    public function receipt(Request $request, Order $order): StreamedResponse
    {
        abort_unless($request->user()->isAdmin() && $order->receipt_path, 404);
        abort_unless(Storage::disk('local')->exists($order->receipt_path), 404);

        return Storage::disk('local')->response($order->receipt_path);
    }
}
