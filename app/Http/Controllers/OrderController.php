<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Requests\ReceiptRequest;
use App\Models\Order;
use App\Services\CustomerRequestService;
use App\Services\StaffNotifier;
use App\Services\WompiGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('orders.index', ['orders' => $request->user()->orders()->latest('id')->paginate(10)]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->ensureOwner($request, $order);

        return view('orders.show', [
            'order' => $order->load(['seatPacks.course', 'customerRequests']),
        ]);
    }

    public function pay(Request $request, Order $order, WompiGateway $wompi): RedirectResponse
    {
        $this->ensureOwner($request, $order);

        if (! $order->canBePaid() || $order->payment_method !== PaymentMethod::Online || ! $wompi->isConfigured()) {
            return back()->withErrors(['order' => 'Esta orden no se puede pagar en línea.']);
        }

        return redirect()->away($wompi->checkoutUrl($order));
    }

    public function receipt(ReceiptRequest $request, Order $order, StaffNotifier $staff): RedirectResponse
    {
        $this->ensureOwner($request, $order);

        $canUpload = $order->payment_method === PaymentMethod::Transfer
            && ($order->canBePaid() || $order->status === OrderStatus::UnderReview);

        if (! $canUpload) {
            return back()->withErrors(['order' => 'Esta orden no está esperando un soporte.']);
        }

        $previousReceipt = $order->receipt_path;

        $order->update([
            'receipt_path' => $request->file('receipt')->store('receipts', 'local'),
            'transfer_reference' => $request->validated('transfer_reference'),
            'status' => OrderStatus::UnderReview,
            'review_notes' => null,
        ]);

        if ($previousReceipt) {
            Storage::disk('local')->delete($previousReceipt);
        }

        $staff->transferToVerify($order);

        return back()->with('status', 'Recibimos el soporte. Te avisaremos por correo cuando verifiquemos el abono.');
    }

    public function withdraw(Request $request, Order $order, CustomerRequestService $requests, StaffNotifier $staff): RedirectResponse
    {
        $this->ensureOwner($request, $order);

        $data = $request->validate(['message' => ['nullable', 'string', 'max:2000']], attributes: ['message' => 'mensaje']);
        $customerRequest = $requests->registerWithdrawal($order, $data['message'] ?? null);
        $staff->newRequest($customerRequest);

        return back()->with('status', "Radicamos tu retracto con el número {$customerRequest->number}.");
    }

    private function ensureOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
