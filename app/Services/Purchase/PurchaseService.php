<?php

namespace App\Services\Purchase;

use App\Exceptions\Purchase\PurchaseException;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\KoperasiStockMovement;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Services\Stock\StockService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Mengelola seluruh alur pembelian Koperasi (DEV-04):
 * - Permintaan kebutuhan Gudang (FR-04)
 * - Pengajuan resmi Finance & Approval Manager (FR-05, BR-02, BR-03)
 * - Penerimaan barang Gudang & pembaruan stok lewat StockService (BR-11, BR-13)
 */
class PurchaseService
{
    public function __construct(
        private readonly StockService $stockService,
    ) {}

    /**
     * Gudang membuat dan mengirim permintaan kebutuhan pembelian (AC-07).
     *
     * @param  array<int, array{koperasi_product_id:int, unit_id?:int|null, quantity:int, notes?:string|null}>  $items
     */
    public function createRequest(
        array $items,
        ?string $notes = null,
        ?string $requestedDate = null,
        Model|int|null $actor = null,
    ): PurchaseRequest {
        if (empty($items)) {
            throw PurchaseException::emptyItems();
        }

        return DB::transaction(function () use ($items, $notes, $requestedDate, $actor) {
            $pr = PurchaseRequest::create([
                'number' => $this->generateNumber('PR', PurchaseRequest::class),
                'requested_date' => $requestedDate ?? now()->toDateString(),
                'status' => PurchaseRequest::STATUS_SENT,
                'notes' => $notes,
                'requested_by' => $this->resolveActorId($actor),
            ]);

            foreach ($items as $item) {
                PurchaseRequestItem::create([
                    'purchase_request_id' => $pr->id,
                    'koperasi_product_id' => (int) $item['koperasi_product_id'],
                    'unit_id' => $item['unit_id'] ?? null,
                    'quantity' => (int) $item['quantity'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            return $pr->load('items.product', 'items.unit');
        });
    }

    /**
     * Finance membuat pengajuan pembelian (PO) dari permintaan Gudang atau langsung (AC-08).
     *
     * @param  array<int, array{koperasi_product_id:int, unit_id?:int|null, quantity:int, unit_price?:float|int}>  $items
     */
    public function createOrder(
        array $items,
        ?PurchaseRequest $purchaseRequest = null,
        ?string $supplierName = null,
        ?string $notes = null,
        ?string $orderDate = null,
        bool $submitImmediately = false,
        Model|int|null $actor = null,
    ): PurchaseOrder {
        if (empty($items)) {
            throw PurchaseException::emptyItems();
        }

        return DB::transaction(function () use ($items, $purchaseRequest, $supplierName, $notes, $orderDate, $submitImmediately, $actor) {
            if ($purchaseRequest !== null && $purchaseRequest->status !== PurchaseRequest::STATUS_SENT) {
                throw PurchaseException::invalidStatus($purchaseRequest->status, 'membuat pengajuan dari permintaan ini');
            }

            $po = PurchaseOrder::create([
                'number' => $this->generateNumber('PO', PurchaseOrder::class),
                'purchase_request_id' => $purchaseRequest?->id,
                'order_date' => $orderDate ?? now()->toDateString(),
                'status' => $submitImmediately ? PurchaseOrder::STATUS_PENDING : PurchaseOrder::STATUS_DRAFT,
                'supplier_name' => $supplierName,
                'notes' => $notes,
                'created_by' => $this->resolveActorId($actor),
                'submitted_at' => $submitImmediately ? now() : null,
            ]);

            foreach ($items as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'koperasi_product_id' => (int) $item['koperasi_product_id'],
                    'unit_id' => $item['unit_id'] ?? null,
                    'quantity' => (int) $item['quantity'],
                    'received_quantity' => 0,
                    'unit_price' => (float) ($item['unit_price'] ?? 0),
                ]);
            }

            if ($purchaseRequest !== null) {
                $purchaseRequest->update(['status' => PurchaseRequest::STATUS_PROCESSED]);
            }

            return $po->load('items.product', 'items.unit');
        });
    }

    /**
     * Finance mengirim draft pengajuan untuk persetujuan Manager.
     */
    public function submitOrder(PurchaseOrder $order): PurchaseOrder
    {
        if ($order->status === PurchaseOrder::STATUS_REJECTED) {
            throw PurchaseException::alreadyRejected();
        }

        if ($order->status !== PurchaseOrder::STATUS_DRAFT) {
            throw PurchaseException::invalidStatus($order->status, 'mengirim pengajuan');
        }

        $order->update([
            'status' => PurchaseOrder::STATUS_PENDING,
            'submitted_at' => now(),
        ]);

        return $order;
    }

    /**
     * Manager menyetujui pengajuan pembelian (AC-11).
     */
    public function approveOrder(PurchaseOrder $order, Model|int|null $actor = null): PurchaseOrder
    {
        if ($order->status === PurchaseOrder::STATUS_REJECTED) {
            throw PurchaseException::alreadyRejected();
        }

        if ($order->status !== PurchaseOrder::STATUS_PENDING) {
            throw PurchaseException::invalidStatus($order->status, 'menyetujui pengajuan');
        }

        $order->update([
            'status' => PurchaseOrder::STATUS_APPROVED,
            'approved_by' => $this->resolveActorId($actor),
            'approved_at' => now(),
        ]);

        return $order;
    }

    /**
     * Manager menolak pengajuan pembelian (AC-12, BR-03).
     */
    public function rejectOrder(PurchaseOrder $order, ?string $reason = null, Model|int|null $actor = null): PurchaseOrder
    {
        if ($order->status === PurchaseOrder::STATUS_REJECTED) {
            throw PurchaseException::alreadyRejected();
        }

        if ($order->status !== PurchaseOrder::STATUS_PENDING) {
            throw PurchaseException::invalidStatus($order->status, 'menolak pengajuan');
        }

        $order->update([
            'status' => PurchaseOrder::STATUS_REJECTED,
            'rejection_reason' => $reason,
            'approved_by' => $this->resolveActorId($actor),
            'rejected_at' => now(),
        ]);

        return $order;
    }

    /**
     * Finance menindaklanjuti pengajuan yang sudah disetujui (BR-02, AC-10).
     */
    public function startFulfillment(PurchaseOrder $order): PurchaseOrder
    {
        if ($order->status === PurchaseOrder::STATUS_REJECTED) {
            throw PurchaseException::alreadyRejected();
        }

        if ($order->status !== PurchaseOrder::STATUS_APPROVED) {
            throw PurchaseException::invalidStatus($order->status, 'menindaklanjuti pembelian');
        }

        $order->update([
            'status' => PurchaseOrder::STATUS_IN_PROGRESS,
        ]);

        return $order;
    }

    /**
     * Gudang mencatat penerimaan barang (sebagian atau penuh) (AC-13, AC-14, BR-11).
     *
     * @param  array<int, array{purchase_order_item_id:int, quantity_received:int}>  $receivedItems
     */
    public function receiveGoods(
        PurchaseOrder $order,
        array $receivedItems,
        ?string $receivedDate = null,
        ?string $notes = null,
        Model|int|null $actor = null,
    ): GoodsReceipt {
        if ($order->status === PurchaseOrder::STATUS_REJECTED) {
            throw PurchaseException::alreadyRejected();
        }

        if ($order->status !== PurchaseOrder::STATUS_IN_PROGRESS) {
            throw PurchaseException::invalidStatus($order->status, 'mencatat penerimaan barang');
        }

        if (empty($receivedItems)) {
            throw PurchaseException::emptyItems();
        }

        return DB::transaction(function () use ($order, $receivedItems, $receivedDate, $notes, $actor) {
            $order->load('items.product');

            $receipt = GoodsReceipt::create([
                'number' => $this->generateNumber('GR', GoodsReceipt::class),
                'purchase_order_id' => $order->id,
                'received_date' => $receivedDate ?? now()->toDateString(),
                'notes' => $notes,
                'received_by' => $this->resolveActorId($actor),
            ]);

            foreach ($receivedItems as $input) {
                $qty = (int) $input['quantity_received'];
                if ($qty < 1) {
                    continue;
                }

                /** @var PurchaseOrderItem $poItem */
                $poItem = $order->items->firstWhere('id', (int) $input['purchase_order_item_id']);
                if ($poItem === null) {
                    throw new PurchaseException('Item pembelian tidak ditemukan pada PO ini.');
                }

                $remaining = $poItem->remainingQuantity();
                if ($qty > $remaining) {
                    throw PurchaseException::overReceived(
                        $poItem->product->name,
                        $remaining,
                        $qty,
                    );
                }

                GoodsReceiptItem::create([
                    'goods_receipt_id' => $receipt->id,
                    'purchase_order_item_id' => $poItem->id,
                    'koperasi_product_id' => $poItem->koperasi_product_id,
                    'unit_id' => $poItem->unit_id,
                    'quantity_received' => $qty,
                ]);

                $poItem->increment('received_quantity', $qty);

                // Tambah stok lewat StockService agar konversi satuan & riwayat tercatat.
                $this->stockService->stockIn(
                    product: $poItem->koperasi_product_id,
                    quantity: $qty,
                    unit: $poItem->unit_id,
                    type: KoperasiStockMovement::TYPE_GOODS_RECEIPT,
                    reference: $receipt,
                    actor: $actor,
                );
            }

            // Cek apakah seluruh item sudah diterima lengkap.
            $order->refresh()->load('items');
            $allReceived = $order->items->every(fn (PurchaseOrderItem $item) => $item->received_quantity >= $item->quantity);

            if ($allReceived) {
                $order->update(['status' => PurchaseOrder::STATUS_COMPLETED]);
            }

            return $receipt->load('items.product', 'items.unit');
        });
    }

    private function generateNumber(string $prefix, string $modelClass): string
    {
        $datePart = now()->format('Ymd');
        $count = $modelClass::query()->whereDate('created_at', now()->toDateString())->count() + 1;

        return sprintf('%s-%s-%04d', $prefix, $datePart, $count);
    }

    private function resolveActorId(Model|int|null $actor): ?int
    {
        if ($actor instanceof Model) {
            return (int) $actor->getKey();
        }

        return $actor ?? (Auth::id() !== null ? (int) Auth::id() : null);
    }
}
