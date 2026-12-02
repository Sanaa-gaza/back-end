<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class AttachmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->original_name ?? basename($this->file_path),
            'mime_type' => $this->file_type,
            'size_bytes' => $this->size_bytes,
            'url' => Storage::disk('public')->url($this->file_path),
            'created_at' => $this->created_at,
        ];
    }
}
