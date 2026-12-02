<?php

namespace App\Http\Controllers\Institution;

use App\Actions\Tenders\PublishTender;
use App\Http\Controllers\Controller;
use App\Http\Requests\Institution\PublishTenderRequest;
use App\Http\Requests\Institution\StoreTenderRequest;
use App\Http\Requests\Institution\UpdateTenderRequest;
use App\Http\Resources\TenderResource;
use App\Models\Tender;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class TenderController extends Controller
{
    use ApiResponse;

    private const RELATIONS = ['category', 'governorate', 'area', 'services', 'attachments'];

    private const DRAFT_ONLY = 'هذا الإجراء متاح للمسودات فقط.';

    public function store(StoreTenderRequest $request): JsonResponse
    {
        $user = $request->user();
        $institution = $user->institution;

        if (! $institution) {
            return $this->error('لا يوجد ملف مؤسسة مرتبط بهذا الحساب.', [], 404);
        }

        $data = $request->validated();

        $tender = DB::transaction(function () use ($institution, $user, $data) {
            $tender = $institution->tenders()->create([
                // "مسؤول العطاء" defaults to the account; editable later.
                'contact_name' => $institution->institution_name,
                'contact_email' => $user->email,
                ...Arr::except($data, ['service_ids']),
                'status' => 'draft',
            ]);

            if (array_key_exists('service_ids', $data)) {
                $tender->services()->sync($data['service_ids'] ?? []);
            }

            return $tender;
        });

        return $this->success(
            new TenderResource($tender->fresh()->load(self::RELATIONS)),
            'تم حفظ المسودة.',
            201
        );
    }

    public function show(Request $request, Tender $tender): JsonResponse
    {
        Gate::authorize('view', $tender);

        return $this->success(new TenderResource($tender->load(self::RELATIONS)));
    }

    public function update(UpdateTenderRequest $request, Tender $tender): JsonResponse
    {
        Gate::authorize('update', $tender);

        if ($tender->status !== 'draft') {
            return $this->error(self::DRAFT_ONLY, [], 409);
        }

        $data = $request->validated();

        DB::transaction(function () use ($tender, $data) {
            $tender->update(Arr::except($data, ['service_ids']));

            if (array_key_exists('service_ids', $data)) {
                $tender->services()->sync($data['service_ids'] ?? []);
            }
        });

        return $this->success(new TenderResource($tender->fresh()->load(self::RELATIONS)), 'تم حفظ المسودة.');
    }

    public function destroy(Request $request, Tender $tender): JsonResponse
    {
        Gate::authorize('delete', $tender);

        if ($tender->status !== 'draft') {
            return $this->error(self::DRAFT_ONLY, [], 409);
        }

        // Attachments are polymorphic (no FK cascade): remove rows and files explicitly.
        $paths = $tender->attachments()->pluck('file_path')->all();

        DB::transaction(function () use ($tender) {
            $tender->attachments()->delete();
            $tender->delete();
        });

        Storage::disk('public')->delete($paths);

        return $this->success(null, 'تم حذف المسودة.');
    }

    public function publish(PublishTenderRequest $request, Tender $tender, PublishTender $publisher): JsonResponse
    {
        Gate::authorize('publish', $tender);

        if ($tender->status !== 'draft') {
            return $this->error('هذه المناقصة منشورة مسبقاً.', [], 409);
        }

        $errors = $publisher->errors($tender);

        if ($errors->isNotEmpty()) {
            return $this->error('أكمل الحقول المطلوبة قبل نشر المناقصة.', $errors->toArray(), 422);
        }

        $published = $publisher->handle($tender, $request->user());

        if (! $published) {
            return $this->error('هذه المناقصة منشورة مسبقاً.', [], 409);
        }

        return $this->success(new TenderResource($published->load(self::RELATIONS)), 'تم نشر المناقصة بنجاح.');
    }
}
