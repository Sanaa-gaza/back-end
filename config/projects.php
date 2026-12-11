<?php

/*
| Fixed lists for institution projects (Sprint 3, phase B). Keys are stored in
| the database and sent by the frontend; labels are what the screens show.
*/

return [

    // "قائمة التحقق قبل بدء التنفيذ" (21.png, S3-10)
    'start_checklist' => [
        'team_attendance' => 'التحقق من حضور فريق الحرفيين المسجّل',
        'site_handover_report' => 'اعتماد محضر استلام موقع العمل',
        'execution_plan_review' => 'مراجعة خطة التنفيذ والبرنامج الزمني',
        'materials_inspection' => 'فحص المواد والمعدات الموجودة في الموقع',
        'kickoff_meeting' => 'توثيق اجتماع بدء العمل مع الفريق',
    ],

    // "طلب استكمال المتطلبات" (24.png, S3-11)
    'start_missing_items' => [
        'team_certificates' => 'إرفاق شهادات وخبرات أعضاء فريق التنفيذ',
        'unverified_craftsman' => 'استبدال حرفي غير موثق أو استكمال بيانات التحقق',
        'start_date_adjustment' => 'تعديل تاريخ البدء ليتوافق مع الجدول التعاقدي',
        'schedule_update' => 'تحديث البرنامج الزمني وتوضيح مدد المراحل',
        'equipment_materials' => 'استكمال كميات ومواصفات المعدات والمواد',
        'safety_plan' => 'إرفاق خطة السلامة ومحضر تسليم الموقع',
    ],

    // "مراجعة المؤسسة للتسليم" (27.png, S3-13)
    'handover_checklist' => [
        'contract_works_done' => 'التحقق من تنفيذ الأعمال التعاقدية',
        'previous_notes_resolved' => 'التحقق من معالجة الملاحظات السابقة',
        'as_built_drawings_review' => 'مراجعة مخططات ما بعد التنفيذ',
        'manuals_warranties_review' => 'مراجعة كتيبات التشغيل وشهادات الضمان',
        'final_committee_report' => 'اعتماد محضر لجنة الاستلام النهائي',
        'final_payment_release' => 'السماح بصرف الدفعة الختامية',
    ],

];
