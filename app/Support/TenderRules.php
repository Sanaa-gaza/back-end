<?php

namespace App\Support;

use App\Models\Area;
use App\Models\Tender;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;

/**
 * Tender field rules, written once (Sprint 3 spec, S3-01).
 *
 * - draft():   every field optional, used while the wizard saves step by step.
 * - publish(): the same rules with the mandatory fields required, run against
 *              the stored tender when it is published.
 */
class TenderRules
{
    /** Fields that must be filled before publishing. Also drives completion_percent. */
    public const REQUIRED_FOR_PUBLISH = [
        'title',
        'category_id',
        'governorate_id',
        'area_id',
        'latitude',
        'longitude',
        'scope_of_work',
        'qualification_requirements',
        'estimated_budget',
        'execution_duration_days',
        'offers_deadline',
    ];

    /** Rough bounding box of the Gaza Strip, with a small margin. */
    private const LATITUDE = '31.2,31.65';

    private const LONGITUDE = '34.15,34.6';

    private static function base(): array
    {
        return [
            'title' => ['string', 'max:100'],
            'category_id' => ['integer', Rule::exists('tender_categories', 'id')->where('is_active', true)],
            'governorate_id' => ['integer', 'exists:governorates,id'],
            'area_id' => ['integer', 'exists:areas,id'],
            'latitude' => ['numeric', 'between:'.self::LATITUDE],
            'longitude' => ['numeric', 'between:'.self::LONGITUDE],
            'description' => ['string', 'max:500'],
            'scope_of_work' => ['string', 'max:2000'],
            'qualification_requirements' => ['string', 'max:1000'],
            'estimated_budget' => ['numeric', 'gt:0', 'max:9999999999.99'],
            'execution_duration_days' => ['integer', 'min:1', 'max:3650'],
            'expected_start_date' => ['date', 'after_or_equal:today'],
            'offers_deadline' => ['date', 'after:now'],
            'contact_name' => ['string', 'max:255'],
            'contact_title' => ['string', 'max:255'],
            'contact_email' => ['email', 'max:255'],
            'service_ids' => ['array'],
        ];
    }

    private static function serviceItemRules(): array
    {
        return ['integer', 'distinct', Rule::exists('services', 'id')->where('is_active', true)];
    }

    /** Wizard saves: everything optional, but the title can never be blanked. */
    public static function draft(): array
    {
        $rules = [];

        foreach (self::base() as $field => $fieldRules) {
            $rules[$field] = array_merge(['sometimes', $field === 'title' ? 'required' : 'nullable'], $fieldRules);
        }

        $rules['service_ids.*'] = self::serviceItemRules();

        return $rules;
    }

    /** Run against the stored tender at publish time. */
    public static function publish(): array
    {
        $rules = [];

        foreach (self::base() as $field => $fieldRules) {
            $presence = in_array($field, self::REQUIRED_FOR_PUBLISH, true) ? 'required' : 'nullable';
            $rules[$field] = array_merge([$presence], $fieldRules);
        }

        // Providers need real time to respond: at least one hour from now.
        $rules['offers_deadline'] = ['required', 'date', 'after:'.now()->addHour()->toDateTimeString()];
        $rules['service_ids.*'] = self::serviceItemRules();

        return $rules;
    }

    /** Editable on a published (open/paused) tender — the "تعديل العطاء" modal (13.png). */
    public const LIVE_EDITABLE = ['title', 'estimated_budget', 'offers_deadline'];

    /** Also editable on a published tender, but only until the first offer arrives. */
    public const LIVE_EDITABLE_BEFORE_OFFERS = ['scope_of_work', 'qualification_requirements', 'category_id'];

    /** Editing a published tender: a reason is always required and logged. */
    public static function live(): array
    {
        $base = self::base();
        $rules = [];

        foreach ([...self::LIVE_EDITABLE, ...self::LIVE_EDITABLE_BEFORE_OFFERS] as $field) {
            $rules[$field] = array_merge(['sometimes', 'required'], $base[$field]);
        }

        $rules['offers_deadline'] = ['sometimes', 'required', 'date', 'after:'.now()->addHour()->toDateTimeString()];
        $rules['reason'] = ['required', 'string', 'max:500'];

        return $rules;
    }

    public static function liveMessages(): array
    {
        return [
            ...self::messages(),
            'reason.required' => 'سبب التعديل مطلوب، وسيظهر في سجل النشاط.',
            'reason.max' => 'سبب التعديل يجب ألا يتجاوز 500 حرف.',
        ];
    }

    public static function areaBelongsToGovernorate(?int $governorateId, ?int $areaId): bool
    {
        if ($governorateId === null || $areaId === null) {
            return true;
        }

        return Area::whereKey($areaId)->where('governorate_id', $governorateId)->exists();
    }

    public const AREA_MISMATCH_MESSAGE = 'المنطقة المختارة لا تتبع المحافظة المحددة.';

    public static function messages(): array
    {
        return [
            'title.required' => 'عنوان المناقصة مطلوب.',
            'title.max' => 'عنوان المناقصة يجب ألا يتجاوز 100 حرف.',
            'category_id.required' => 'تصنيف المناقصة مطلوب.',
            'category_id.exists' => 'التصنيف المختار غير موجود.',
            'governorate_id.required' => 'محافظة التنفيذ مطلوبة.',
            'governorate_id.exists' => 'المحافظة المختارة غير موجودة.',
            'area_id.required' => 'منطقة التنفيذ مطلوبة.',
            'area_id.exists' => 'المنطقة المختارة غير موجودة.',
            'latitude.required' => 'حدّد موقع التنفيذ على الخريطة.',
            'latitude.numeric' => 'إحداثيات الموقع غير صحيحة.',
            'latitude.between' => 'الموقع المحدد خارج قطاع غزة.',
            'longitude.required' => 'حدّد موقع التنفيذ على الخريطة.',
            'longitude.numeric' => 'إحداثيات الموقع غير صحيحة.',
            'longitude.between' => 'الموقع المحدد خارج قطاع غزة.',
            'description.max' => 'الوصف يجب ألا يتجاوز 500 حرف.',
            'scope_of_work.required' => 'نطاق الأعمال مطلوب.',
            'scope_of_work.max' => 'نطاق الأعمال يجب ألا يتجاوز 2000 حرف.',
            'qualification_requirements.required' => 'متطلبات التأهيل مطلوبة.',
            'qualification_requirements.max' => 'متطلبات التأهيل يجب ألا تتجاوز 1000 حرف.',
            'estimated_budget.required' => 'الميزانية التقديرية مطلوبة.',
            'estimated_budget.numeric' => 'أدخل قيمة صحيحة للميزانية.',
            'estimated_budget.gt' => 'الميزانية يجب أن تكون أكبر من صفر.',
            'estimated_budget.max' => 'قيمة الميزانية كبيرة جداً.',
            'execution_duration_days.required' => 'مدة التنفيذ المتوقعة مطلوبة.',
            'execution_duration_days.integer' => 'مدة التنفيذ يجب أن تكون عدداً صحيحاً من الأيام.',
            'execution_duration_days.min' => 'مدة التنفيذ يجب أن تكون يوماً واحداً على الأقل.',
            'execution_duration_days.max' => 'مدة التنفيذ طويلة جداً.',
            'expected_start_date.date' => 'تاريخ البدء المتوقع غير صحيح.',
            'expected_start_date.after_or_equal' => 'تاريخ البدء المتوقع يجب ألا يكون في الماضي.',
            'offers_deadline.required' => 'الموعد النهائي لتقديم العروض مطلوب.',
            'offers_deadline.date' => 'الموعد النهائي غير صحيح.',
            'offers_deadline.after' => 'الموعد النهائي يجب أن يكون بعد ساعة على الأقل من الآن.',
            'contact_email.email' => 'البريد الإلكتروني لمسؤول العطاء غير صحيح.',
            'service_ids.array' => 'الخدمات المطلوبة يجب أن تكون قائمة.',
            'service_ids.*.exists' => 'إحدى الخدمات المختارة غير موجودة.',
            'service_ids.*.distinct' => 'لا يمكن تكرار نفس الخدمة.',
        ];
    }

    /** Statuses in which the institution may message applicants or add a clarification (S3-05). */
    public const COMMUNICATION_STATUSES = ['open', 'paused'];

    /**
     * Everyone who applied and has not withdrawn — the audience of tender-wide notices.
     *
     * @return Collection<int, User>
     */
    public static function applicants(Tender $tender): Collection
    {
        return User::whereIn('id', self::applicantIds($tender))->get();
    }

    public static function applicantsCount(Tender $tender): int
    {
        return $tender->offers()->where('status', '!=', 'withdrawn')->distinct()->count('provider_id');
    }

    private static function applicantIds(Tender $tender)
    {
        return $tender->offers()->where('status', '!=', 'withdrawn')->select('provider_id');
    }
}
