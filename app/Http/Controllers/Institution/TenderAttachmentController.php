<?php

namespace App\Http\Controllers\Institution;

use App\Http\Controllers\Controller;
use App\Http\Requests\Institution\StoreTenderAttachmentRequest;
use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;
use App\Models\Tender;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class TenderAttachmentController extends Controller
{
    use ApiResponse;

    private const DRAFT_ONLY = 'يمكن تعديل المرفقات في المسودة فقط.';

    public function store(StoreTenderAttachmentRequest $request, Tender $tender): JsonResponse
    {
        Gate::authorize('update', $tender);

        if ($tender->status !== 'draft') {
            return $this->error(self::DRAFT_ONLY, [], 409);
        }

        $path = $request->validated('path');
        $disk = Storage::disk('public');

        $attachment = $tender->attachments()->create([
            'file_path' => $path,
            'file_type' => $disk->mimeType($path),
            'original_name' => basename($path),
            'size_bytes' => $disk->size($path),
            'uploaded_by' => $request->user()->id,
        ]);

        return $this->success(new AttachmentResource($attachment), 'تم إرفاق الملف.', 201);
    }

    public function destroy(Request $request, Tender $tender, Attachment $attachment): JsonResponse
    {
        Gate::authorize('update', $tender);

        if ($attachment->owner_type !== $tender->getMorphClass() || (int) $attachment->owner_id !== $tender->id) {
            return $this->error('المرفق غير موجود في هذه المناقصة.', [], 404);
        }

        if ($tender->status !== 'draft') {
            return $this->error(self::DRAFT_ONLY, [], 409);
        }

        $attachment->delete();
        Storage::disk('public')->delete($attachment->file_path);

        return $this->success(null, 'تم حذف المرفق.');
    }
}
