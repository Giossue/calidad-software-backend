<?php

namespace App\Http\Resources\Api\V1;

use App\Models\MonitoringLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MonitoringLog */
class MonitoringLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getKey(),
            'type' => $this->type,
            'action' => $this->action,
            'message' => $this->message,
            'affected_table' => $this->affected_table,
            'affected_record_id' => $this->affected_record_id,
            'user' => $this->whenLoaded('user', fn (): ?string => $this->user?->nombre),
            'ip' => $this->ip,
            'http_status' => $this->http_status,
            'context' => $this->context,
            'occurred_at' => $this->occurred_at?->toISOString(),
        ];
    }
}
