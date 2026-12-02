<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Midtrans\MidtransService;
use App\Support\OrderStatus;
use Illuminate\Support\Facades\DB;

/**
 * Shared order state transitions used by both the web (PaymentController)
 * and the mobile API (Api\OrderController) so the rules never drift.
 */
class OrderLifecycleService
{
    public function __construct(
        private readonly MidtransService $midtransService
    ) {}

    /**
     * Customer confirms the goods were received — order moves Dikirim → Selesai.
     *
     * Mirrors PaymentController::confirmReceived; returns false when the
     * order is not in a confirmable state so callers can pick their response.
     */
    public function confirmReceived(Order $order): bool
    {
        if ($order->status !== OrderStatus::SHIPPED) {
            return false;
        }

        $order->update(['status' => OrderStatus::COMPLETED]);
        $order->getOrInitPengiriman()->update(['status_pengiriman' => 'Diterima']);

        if ($order->user) {
            try {
                $order->user->notify(new \App\Notifications\OrderStatusNotification($order, OrderStatus::COMPLETED));
            } catch (\Throwable $e) {
                // Silently ignore
            }
        }

        return true;
    }

    /**
     * Customer cancels their own unpaid order — restocks inventory and
     * voids pending payment attempts. Mirrors PaymentController::cancelOrder;
     * returns false when the order is not cancellable.
     */
    public function cancelUnpaid(Order $order): bool
    {
        if ($order->status !== OrderStatus::WAITING_FOR_PAYMENT) {
            return false;
        }

        $this->applyCancellation($order);

        return true;
    }

    /**
     * Customer submits a cancellation request for a paid-but-not-yet-shipped
     * order (PRD: boleh dibatalkan sebelum Dikirim, disetujui admin).
     *
     * Returns false when the order is not requestable (already shipped,
     * already cancelled, or the request was already submitted).
     */
    public function requestCancellation(Order $order): bool
    {
        if (! in_array($order->status, [OrderStatus::WAITING_FOR_PROCESSING, OrderStatus::PROCESSING], true)) {
            return false;
        }

        if ($order->cancel_requested_at !== null) {
            return false;
        }

        $order->update(['tanggal_pengajuan_batal' => now()]);

        return true;
    }

    /**
     * Admin rejects a pending cancellation request — order keeps moving.
     * Returns false when there is nothing to reject.
     */
    public function rejectCancellation(Order $order): bool
    {
        if ($order->cancel_requested_at === null) {
            return false;
        }

        $order->update(['tanggal_pengajuan_batal' => null]);

        return true;
    }

    /**
     * Apply a cancellation: restock inventory, void pending payment attempts,
     * and mark the order (and any pending payment) cancelled. Shared by the
     * unpaid direct cancel and the admin approval paths so restock rules
     * stay identical everywhere.
     */
    private function applyCancellation(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            // Kembalikan stok produk yang sempat terpotong saat checkout.
            foreach ($order->items as $item) {
                if ($item->produk) {
                    $extractedUkuran = null;
                    if (preg_match('/\((S|M|L|XL|XXL|All Size)\)$/i', (string) $item->produk_name, $m)) {
                        $extractedUkuran = strtoupper($m[1]);
                    }
                    $item->produk->incrementStokForUkuran($extractedUkuran, $item->quantity);
                }
            }

            $order->update([
                'status' => OrderStatus::CANCELLED,
                'tanggal_pengajuan_batal' => null,
            ]);

            if ($order->payment_status === Order::PAYMENT_PENDING) {
                $order->update(['status_pembayaran' => Order::PAYMENT_CANCELLED]);
            }

            // Cancel pending payment attempts locally and on Midtrans to prevent phantom payments.
            $pendingPayments = $order->payments()->where('status_pembayaran', Payment::STATUS_PENDING)->get();
            foreach ($pendingPayments as $pendingPayment) {
                $pendingPayment->status = Payment::STATUS_CANCELLED;
                $pendingPayment->save();

                try {
                    $this->midtransService->cancelTransaction($pendingPayment->midtrans_order_id);
                } catch (\Throwable) {
                    // Ignore if the transaction is already closed or was never created on Midtrans.
                }
            }
        });
    }
}
