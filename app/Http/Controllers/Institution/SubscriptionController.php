<?php

namespace App\Http\Controllers\Institution;

use App\Http\Controllers\Controller;
use App\Http\Resources\SubscriptionResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    use ApiResponse;

    public function show(Request $request): JsonResponse
    {
        $institution = $request->user()->institution;

        if (! $institution) {
            return $this->error('لا يوجد ملف مؤسسة مرتبط بهذا الحساب.', [], 404);
        }

        return $this->success(new SubscriptionResource($institution->load('subscriptionActivations')));
    }
}
