<?php

namespace App\Http\Resources\Api\V1\Orders;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'payment_status' => is_object($this->payment_status) ? $this->payment_status->value : $this->payment_status,
            'payment_method' => $this->payment_method,
            'gateway' => $this->gateway,
            'transaction_reference' => $this->transaction_reference,
            'idempotency_key' => $this->idempotency_key,
            'amount' => (string) $this->amount,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
