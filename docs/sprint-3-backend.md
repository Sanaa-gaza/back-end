# صنعة — سبرنت 3: داشبورد المؤسسة — المواصفة وخطة الباك اند

> **المرجع:** تصاميم داشبورد المؤسسة المعتمدة (39 شاشة، مرقّمة `1.png` … `39.png`).
> الصور محفوظة محلياً عند إبراهيم وغير مرفوعة على الـ repo — اطلبها منه عند الحاجة.
> أرقام الشاشات في هذه الوثيقة تشير لهذا الترقيم.

**قرارات الفريق المطبّقة هنا:**

1. **العروض على المناقصات يقدّمها المقاولون والحرفيون معاً** — أي مزوّد خدمة (`role` = `contractor` أو `craftsman`).
2. **endpoints جهة المزوّد** (تقديم عرض، طلب بدء التنفيذ، تحديثات التنفيذ، طلب التسليم، المراسلات الواردة) **تُبنى في سبرنت داشبورد الحرفي**، وليس هنا.
   في هذا السبرنت تأتي بيانات المزوّد من **Seeders تغطي كل حالات العروض والمشاريع**، و**Factories بـ states** لتغيير الحالات في الاختبارات.
3. **المؤسسة غير الموثّقة لا تنشر مناقصات.** تستطيع إنشاء مسودات وتعديلها، لكن `publish` يُرفض حتى يعتمدها الأدمن (`institutions.status = approved`).
   > ⚠️ هذا **يلغي** قاعدة «`pending` لا يمنع أي شيء» في `senaa-business-rules` — **لنشر المناقصات فقط**.
   > باقي الداشبورد يبقى متاحاً للمؤسسة غير الموثّقة. يجب تحديث الـ skill ليعكس هذا.
4. **العملة الوحيدة هي الشيكل (₪ / «ش»).** أي «ر.س» في التصاميم خطأ — راجع §4.
5. **الفرونت جاهز ومبني على بيانات تجريبية (mock)** — لا يستدعي أي endpoint لسبرنت 3 بعد. **هذه الوثيقة هي العقد**،
   والفرونت يستبدل البيانات التجريبية بطلبات حسبها. اعتُمدت من اختيارات الفرونت:
   التصنيفات · «الخدمات المطلوبة» (اختيارية) · روابط تغيير كلمة المرور وحذف الحساب · نسبة الإنجاز من المهام ·
   تبويبات العروض حسب مرحلة المناقصة · مراحل المشروع الخمس · صور التنفيذ (قراءة فقط) · محادثة المشروع.
6. **الاشتراكات — نسخة مبسّطة الآن، والكاملة لاحقاً:**
   - **شهر مجاني (30 يوماً) من تاريخ إنشاء حساب المؤسسة.** بعده **لا تنشر مناقصة جديدة** إلا باشتراك فعّال.
   - **الأدمن يفعّل الاشتراك يدوياً** (المؤسسة تدفع خارج المنصة وتتواصل مع الإدارة) — راجع S3-22.
   - **مؤجّل:** التحويل البنكي ورفع الإيصال · جوال باي · الفواتير · إلغاء/استئناف التجديد · دعوات المزوّدين الخاصة.
     عند بنائها لاحقاً تعبّئ نفس حقل `subscription_ends_at` بدل الأدمن — بدون تغيير قاعدة النشر.
   - **النشر مشروط إذن بشرطين:** المؤسسة موثّقة **و** (ضمن الشهر المجاني **أو** اشتراكها فعّال).
   - المناقصات المنشورة والمشاريع الجارية **تستمر** بعد انتهاء الاشتراك — المنع على النشر الجديد فقط.

---

## 1. نطاق السبرنت

السبرنت كبير، فيُقسَّم إلى **4 مراحل** تُسلَّم بالترتيب. كل مرحلة تنتهي بـ endpoints مختبرة وموثّقة في Postman قبل بدء التالية.

| المرحلة | القصص | الشاشات |
|---|---|---|
| **أ — المناقصات والعروض** | S3-01 … S3-08 + S3-22 (الاشتراك، لأن النشر يعتمد عليه) | 3–19 + صفحة «اشتراكي» في الفرونت |
| **ب — المشاريع الجارية** | S3-09 … S3-13 | 20–28 |
| **ج — الرئيسية والإشعارات والمراسلات والإعدادات** | S3-14 … S3-18 | 1، 2، 29–32، 37–39 |
| **د — الشاشات المشتركة مع الحرفي** | S3-19 … S3-21 | 33–36 |

> المرحلة **د** مشتركة مع داشبورد الحرفي (سبرنت لاحق). في هذه الوثيقة تُحدَّد على مستوى عالٍ فقط،
> وتفاصيلها تُكتب في مواصفة داشبورد الحرفي حتى لا تُبنى مرتين.

### خارج السبرنت

| البند | السبب |
|---|---|
| الدفع داخل المنصة للاشتراك: التحويل البنكي ورفع الإيصال · جوال باي · الفواتير · إلغاء/استئناف التجديد | **مؤجّل بقرار الفريق.** الفرونت بنى صفحتها (`subscription/bank`) — حتى تُبنى، زر «اشترك الآن» يعرض «تواصل مع الإدارة لتفعيل الاشتراك» بدل الدفع. الشهر المجاني والتفعيل اليدوي **داخل السبرنت** (S3-22) |
| endpoints جهة المزوّد | قرار الفريق — سبرنت داشبورد الحرفي |
| «الاستفسارات» على المناقصة | يقدّمها المزوّد — سبرنت داشبورد الحرفي. العدّاد يُرجع `0` حالياً |
| «تنزيل الملخص» (PDF للمناقصة) | يمكن للفرونت طباعة الصفحة؛ توليد PDF من السيرفر لاحقاً |
| زر اللغة EN | ترجمة واجهة — فرونت فقط. رسائل الباك اند عربية |
| بوابة دفع / تحويل أموال | المنصة لا تحرّك أموالاً — راجع قرار #3 في §10 |
| الدردشة اللحظية (WebSockets) | المرحلة د تبدأ بـ polling — راجع S3-21 |

---

## 2. مستويات الوصول

- كل مسارات هذا السبرنت تحت البادئة `/api/institution/` ومحمية بـ:
  `auth:sanctum` · `verified.email` · `active.account` · `role:institution`.
- **الملكية:** المؤسسة ترى وتعدّل **مناقصاتها وعروضها ومشاريعها ومراسلاتها فقط**. تُفرض بـ **Policies**
  (`TenderPolicy`, `OfferPolicy`, `ProjectPolicy`, `CorrespondencePolicy`) — مورد لمؤسسة أخرى → **403**.
- **التوثيق:** middleware جديد `approved.account` يوضع على مسار `publish` فقط (راجع §5.4).
  المؤسسة بحالة `pending` أو `rejected` → 403 مع `code: "account_not_approved"`.
- **الاشتراك:** middleware جديد `active.subscription` على مسار `publish` فقط، بعد `approved.account`.
  الشهر المجاني منتهٍ ولا اشتراك فعّال → 403 مع `code: "subscription_required"`.
- الأدوار الأخرى (عميل، حرفي، مقاول) لا تصل لأي مسار `/api/institution/*` → 403 من `role:institution`.

---

## 3. المواصفة حسب الشاشات

## المرحلة أ — المناقصات والعروض

### S3-01 — إنشاء مناقصة: معالج من 4 خطوات (3.png – 6.png)

معالج فيه **حفظ كمسودة** في أي خطوة، ونسبة اكتمال (25% / 50% / 75% / 100%). الطريقة:

1. أول «حفظ كمسودة» أو «التالي» → `POST /api/institution/tenders` ينشئ مناقصة `draft`. **فقط `title` إلزامي.**
2. كل خطوة بعدها → `PATCH /api/institution/tenders/{tender}`. كل الحقول `nullable` ما دامت `draft`.
3. «نشر العطاء» (6.png) → `POST /api/institution/tenders/{tender}/publish`. **هنا فقط** يُطبَّق التحقق الكامل.

**الحقول حسب الخطوة:**

| الخطوة | الحقل | القاعدة عند النشر |
|---|---|---|
| 1 — المعلومات الأساسية | `title` | إلزامي، max 100 |
| | `category_id` | إلزامي، من `tender_categories` |
| | `service_ids[]` | **اختياري** (حتى عند النشر)، كل عنصر من `GET /api/services` — «الخدمات المطلوبة» |
| | `governorate_id` + `area_id` | إلزامي، والمنطقة تابعة للمحافظة |
| | `description` | اختياري، max 500 |
| | `latitude` + `longitude` | إلزامي (الخريطة عليها `*`) — ضمن حدود قطاع غزة تقريبياً |
| 2 — النطاق والمتطلبات | `scope_of_work` | إلزامي، max 2000 — كل سطر بند |
| | `qualification_requirements` | إلزامي، max 1000 — كل سطر بند |
| | المرفقات (كراسة الشروط) | اختياري — راجع «المرفقات» أدناه |
| 3 — الميزانية والمواعيد | `estimated_budget` | إلزامي، رقم > 0، بالشيكل |
| | `execution_duration_days` | إلزامي، عدد صحيح 1–3650 |
| | `expected_start_date` | اختياري، تاريخ ≥ اليوم |
| | `offers_deadline` | إلزامي، datetime في المستقبل (بعد ساعة على الأقل من النشر) |
| 4 — المراجعة والنشر | `confirm` | `accepted` — مربع «أؤكد أن جميع المعلومات صحيحة…» |

- **النص بأسطر:** `scope_of_work` و `qualification_requirements` يُخزَّنان نصاً، والفرونت يقسّمهما على `\n` ليعرضهما
  قائمة بنود (كما في 8.png و 9.png). الـ Resource يُرجع أيضاً `scope_items[]` و `requirement_items[]` جاهزة.
- **نسبة الاكتمال** (`completion_percent`) يحسبها الـ Resource من الحقول الإلزامية المعبّأة — لا تُخزَّن.
- **رقم المسودة** (`DRF-2026-0052` في 3.png) لا يُخزَّن — يُحسب `DRF-{year}-{id padded 4}`.
  عند النشر يُخزَّن `reference_number = TEN-{year}-{id padded 4}`.
- **المرفقات:** الفرونت يرفع عبر `POST /api/uploads` (موجود من سبرنت 1)، ثم يرسل المسار:
  `POST /api/institution/tenders/{tender}/attachments { path }` · والحذف:
  `DELETE /api/institution/tenders/{tender}/attachments/{attachment}`.
  التصميم يطلب PDF و DOCX و XLSX و DWG — راجع قرار #2 في §10.
- **حذف المسودة:** `DELETE /api/institution/tenders/{tender}` — مسموح لـ `draft` فقط.

**النشر:**

1. middleware `approved.account` → المؤسسة موثّقة.
1. middleware `active.subscription` → ضمن الشهر المجاني أو اشتراكها فعّال (S3-22).
2. التحقق الكامل للحقول أعلاه → 422 مع أخطاء كل حقل.
3. `status = open` · `published_at = now()` · توليد `reference_number`.
4. سطر في سجل النشاط: «تم نشر العطاء بنجاح».

### S3-02 — إدارة المناقصات: القائمة (7.png)

`GET /api/institution/tenders?status=&search=&page=`

- **تبويبات الحالة مع عدّاد لكل تبويب:** الكل · مفتوح · قيد التنفيذ · مكتمل · ملغاة · مسودة.
  الاستجابة تحمل `meta.counts = { all, open, awarded, completed, cancelled, draft }`.
- تبويب «مفتوح» يشمل `open` و `paused` معاً (المتوقفة مؤقتاً تظهر بشارة مختلفة).
- `search` على `title` و `reference_number`.
- أعمدة الصف: العنوان · التصنيف · المنطقة (`محافظة - منطقة`) · الموعد (`offers_deadline`) · الحالة · عدد العروض.
- **«متبقي يوم و6 ساعات»:** الباك اند يُرجع `offers_deadline` بصيغة ISO 8601، والفرونت يحسب المتبقي.
- زر «إلغاء» → S3-04.

### S3-03 — تفاصيل المناقصة (8.png – 10.png)

`GET /api/institution/tenders/{tender}`

- **الرأس:** العنوان · `reference_number` · الحالة · المحافظة · التصنيف · زر «عرض العروض (12)».
- **شريط التنبيه:** «ينتهي استقبال العروض خلال…» + «تم استلام 12 عرضاً حتى الآن» + زر «تمديد الموعد».
- **بطاقات الأرقام:** العروض المستلمة (`offers_count`) · الموعد النهائي · مدة التنفيذ · الميزانية التقديرية.
- **تبويب «نظرة عامة»:** الوصف · بيانات التنفيذ (التصنيف، الموقع، المدة) · بنود نطاق الأعمال.
- **تبويب «المتطلبات»:** بنود متطلبات التأهيل.
- **تبويب «سجل النشاط»:** `GET /api/institution/tenders/{tender}/activity` — راجع جدول `activity_logs`.
- **«حالة النشر»:** `published_at` · المشاهدات (`views_count`) · مرات الحفظ (`saves_count`) · الاستفسارات (`0` حالياً).
  المشاهدات والحفظ يزيدها المزوّدون في سبرنت الحرفي، وتُرجع قيمة الـ seeder حالياً.
- **«مسؤول العطاء»:** `contact_name` · `contact_title` · `contact_email`. عند الإنشاء تُعبّأ افتراضياً من حساب
  المؤسسة، وزر «تغيير» يعدّلها عبر `PATCH`.
- **«إجراءات سريعة»:** إرسال تنبيه للمتقدمين (S3-05) · إضافة توضيح (S3-05) · تنزيل الملخص (خارج السبرنت).

### S3-04 — إجراءات المناقصة: تعديل، تمديد، إيقاف، إلغاء (8.png ، 13.png)

| الإجراء | Endpoint | مسموح في | القواعد |
|---|---|---|---|
| تعديل العطاء (13.png) | `PATCH /tenders/{tender}` | `open`, `paused` | الحقول: `title`, `estimated_budget`, `offers_deadline` + **`reason` إلزامي** (يُسجَّل في سجل النشاط). `scope_of_work` و `qualification_requirements` و `category_id` **ممنوعة بعد استلام أول عرض** → 422 (نص التحذير في 13.png) |
| تمديد الموعد | `POST /tenders/{tender}/extend-deadline` | `open`, `paused` | `{ offers_deadline }` بعد الموعد الحالي. سطر في السجل: «تم تمديد الموعد النهائي لمدة 3 أيام» + إشعار للمتقدمين |
| إيقاف مؤقت | `POST /tenders/{tender}/pause` | `open` | يمنع استقبال عروض جديدة |
| استئناف | `POST /tenders/{tender}/resume` | `paused` | يرجع `open` — يُرفض إذا الموعد النهائي فات (لازم تمديد أولاً) |
| إلغاء | `POST /tenders/{tender}/cancel` | `draft`, `open`, `paused` | `{ reason }` إلزامي. كل العروض غير المرفوضة ← `rejected` بسبب «إلغاء المناقصة» + إشعار للمتقدمين |

> نفس `PATCH /tenders/{tender}` يخدم المسودة (S3-01) والتعديل بعد النشر. الـ FormRequest يختار القواعد
> حسب `status`: المسودة كل شيء `nullable` وبدون `reason`، والمنشورة القواعد أعلاه.

- **استقبال العروض** (يُطبَّق في سبرنت الحرفي، لكن الحالة تُحسب هنا):
  `is_accepting_offers = status == open && offers_deadline > now()`. الـ Resource يُرجعه.
- انتهاء الموعد **لا يغيّر الحالة** — المناقصة تبقى `open` (مرحلة تقييم) حتى قبول عرض أو الإلغاء.

### S3-05 — رسالة للمتقدمين وإضافة توضيح (11.png ، 12.png)

**رسالة للمتقدمين (11.png):** `POST /api/institution/tenders/{tender}/broadcasts`

| الحقل | القاعدة |
|---|---|
| `subject` | إلزامي، max 150 |
| `body` | إلزامي، max 1000 |
| `channels` | مصفوفة، عنصر واحد على الأقل من: `in_app`, `email` |

- المستلمون: كل من قدّم عرضاً غير مسحوب. **لا تظهر عناوين المستلمين لبعضهم** (كل بريد يُرسل منفصلاً).
- البريد (Brevo API الموجود) لا يُرسل داخل الطلب — يُرسل بعد الرد إلى أن يُضاف worker (راجع §5.6).
- عدد المتقدمين صفر → 422 «لا يوجد متقدمون لإرسال الرسالة».
- سطر في سجل النشاط.

**إضافة توضيح (12.png):** `POST /api/institution/tenders/{tender}/clarifications`

| الحقل | القاعدة |
|---|---|
| `category` | إلزامي: `technical`, `financial`, `timeline`, `documents`, `general` (التسميات العربية في الفرونت) |
| `title` | إلزامي، max 150 |
| `body` | إلزامي، max 1000 |
| `confirm` | `accepted` — «أؤكد نشر هذا التوضيح لجميع المتقدمين» |

- **التوضيح غير قابل للتعديل أو الحذف بعد النشر** (نص الشاشة). لا يوجد `PATCH` ولا `DELETE`.
- يُعرض ضمن تفاصيل المناقصة: `GET /api/institution/tenders/{tender}/clarifications`.
- إشعار داخل المنصة لكل المتقدمين + سطر في سجل النشاط.
- مسموح في `open` و `paused` فقط.

### S3-06 — العروض: القائمة والمتقدمون (14.png ، 15.png)

**كل العروض (14.png):** `GET /api/institution/offers?status=&search=&page=`

- عروض كل مناقصات المؤسسة. أعمدة: المناقصة · عدد المتقدمين على المناقصة · المزوّد · السعر الإجمالي · المدة · الحالة.
- `search` على عنوان المناقصة واسم المزوّد.
- **التبويبات حسب مرحلة المناقصة** (كما بناها الفرونت)، والشارة في الجدول هي **حالة العرض**:

| `stage` (التبويب) | النص | حالة المناقصة |
|---|---|---|
| — | الكل | — |
| `awaiting` | بانتظار التأكيد | `open`, `paused` |
| `executing` | قيد التنفيذ | `awarded` |
| `completed` | مكتمل | `completed` |

  الطلب: `?stage=awaiting|executing|completed` · و `meta.counts = { all, awaiting, executing, completed }`.

**متقدمو مناقصة واحدة (15.png):** `GET /api/institution/tenders/{tender}/offers?status=&sort=`

- رأس: عنوان المناقصة · `reference_number` · عدد المتقدمين · الميزانية · المدة · زر «مقارنة العروض».
- بطاقة لكل متقدم: الاسم · الحرفة/التخصص · سنوات الخبرة · الموقع · نبذة · قيمة العرض · مربع «للمقارنة» · زر «عرض التفاصيل».
- `sort`: `price_asc`, `price_desc`, `duration_asc`, `newest` (الافتراضي).

### S3-07 — تفاصيل العرض (16.png ، 18.png ، 19.png)

`GET /api/institution/offers/{offer}`

- **أول فتح** لعرض حالته `new` يحوّله تلقائياً إلى `reviewed` (يعبّئ `reviewed_at`).
- **الرأس:** اسم المزوّد · `reference_number` (`OFF-2026-0108`) · المناقصة · تاريخ التقديم · الحالة.
- **تبويب «ملخص العرض» (16.png):** رسالة المزوّد (`cover_message`) · قيمة العرض · مدة التنفيذ · صلاحية العرض
  (`validity_days`) · تاريخ البدء المتوقع (`start_within_days`: «خلال 7 أيام من الترسية») · عدد أفراد الفريق ·
  فترة الضمان (`warranty_months`) · نقاط القوة (`strengths[]`).
- **تبويب «العرض الفني» (18.png):** المنهجية — بنود مرقّمة (`technical_items[]`: `title`, `description`).
- **تبويب «العرض المالي» (19.png):** بنود الأسعار (`price_items[]`: `description`, `amount`) + الإجمالي.
  **الإجمالي = مجموع البنود دائماً** (يُفرض عند تقديم العرض في سبرنت الحرفي، والـ seeder يلتزم به).
- **تبويب «المستندات (6)»:** مرفقات العرض.
- **بطاقة المزوّد:** الاسم · شارة «مقدّم خدمة موثّق» · التقييم وعدد التقييمات · المشاريع المكتملة بنجاح ·
  التصنيف/التخصص · سنوات الخبرة · الموقع · رابط «عرض الملف» (S3-20) · زر «مراسلة مقدّم الخدمة» (S3-21).
- **ملاحظة داخلية:** `PUT /api/institution/offers/{offer}/note { internal_note }` — max 1000. **لا يراها المزوّد أبداً** —
  لا تظهر في أي endpoint خارج `/api/institution/*`.

**الإجراءات (شريط «هل انتهيت من مراجعة العرض؟»):**

| الإجراء | Endpoint | القواعد |
|---|---|---|
| قبول | `POST /offers/{offer}/accept` | العرض `new`/`reviewed`/`shortlisted` والمناقصة `open`/`paused`. يحدث في transaction واحد: العرض ← `accepted` · المناقصة ← `awarded` · باقي العروض غير المرفوضة ← `rejected` بسبب «تمت ترسية المناقصة على عرض آخر» · **إنشاء مشروع** (S3-09) · إشعارات للجميع |
| استبعاد | `POST /offers/{offer}/reject` | `{ reason }` إلزامي، max 500. يصل للمزوّد |
| قائمة مختصرة | `POST /offers/{offer}/shortlist` و `DELETE /offers/{offer}/shortlist` | بين `reviewed` و `shortlisted` |
| طلب توضيح | `POST /offers/{offer}/clarification-request` | `{ subject, body }` — يُنشئ **مراسلة رسمية صادرة** نوعها `clarification_request` مرتبطة بالعرض (S3-16) |

> القبول **نهائي** — لا يوجد «تراجع عن القبول» في التصاميم. الفرونت يجب أن يعرض تأكيداً قبل الإرسال.

### S3-08 — مقارنة العروض (17.png)

`GET /api/institution/tenders/{tender}/offers/compare?ids[]=1&ids[]=2&ids[]=3`

- 2 إلى 3 عروض **من نفس المناقصة** → غير ذلك 422.
- لكل عرض: المزوّد · قيمة العرض · مدة التنفيذ · سنوات خبرة المزوّد · فترة الضمان.
- الباك اند يحدّد `badges`: **«الأقل سعراً»** على أقل قيمة، و**«الأسرع»** على أقصر مدة.
- «التقييم الفني» في التصميم **غير مدعوم** — راجع §4 وقرار #5 في §10.

---

## المرحلة ب — المشاريع الجارية

### دورة حياة المشروع

يُنشأ المشروع تلقائياً عند قبول عرض (S3-07).

**الـ stepper — 4 مراحل** (كما في التصاميم 21 و27). المشروع يُنشأ لحظة قبول العرض، فلا توجد مرحلة «تم إنشاء المشروع» مستقلة.
الـ Resource يُرجع `stages[]` بـ `{ key, done, date }` و `current_stage` (أول مرحلة غير منجزة، و `delivered` عند الاكتمال):

| `key` | النص | تُعتبر منجزة عند | تاريخها من |
|---|---|---|---|
| `accepted` | قبول العروض | دائماً (المشروع لا يوجد بدونها) | `offers.decided_at` |
| `started` | بدء التنفيذ | اعتماد طلب البدء | `projects.started_at` |
| `executing` | قيد التنفيذ | قدّم المزوّد طلب التسليم | `project_handovers.submitted_at` |
| `delivered` | تسليم المشروع | اعتماد الاستلام النهائي | `projects.completed_at` |

| `projects.status` | التبويب في 20.png | المعنى |
|---|---|---|
| `pending` | بانتظار التأكيد | بانتظار طلب بدء التنفيذ من المزوّد أو اعتماده من المؤسسة |
| `executing` | قيد التنفيذ | اعتمدت المؤسسة البدء |
| `delivery` | (يظهر ضمن «قيد التنفيذ» بشارة «مراجعة الاستلام») | قدّم المزوّد طلب التسليم |
| `completed` | مكتمل | اعتمدت المؤسسة الاستلام النهائي — والمناقصة ← `completed` |

> **للفرونت:** أسماء الحالات هي نفسها المستخدمة في البيانات التجريبية (`pending`, `executing`, `completed`). التغيير الوحيد: مرحلة التسليم
> `status: "delivery"` **بدل** `phase: "delivery"`. باقي الأسماء مطابقة لما بناه الفرونت.

### S3-09 — المشاريع الجارية: القائمة (20.png)

`GET /api/institution/projects?status=&search=&page=`

- تبويبات مع عدّادات: الكل · قيد التنفيذ · بانتظار التأكيد · مكتمل.
- بطاقة: العنوان · المزوّد · قيمة العقد (`contract_value`) · شريط التقدّم · الوقت المتبقي · الحالة · زر «فتح» أو «مراجعة».
- **نسبة الإنجاز تُحسب من المهام** (كما بناها الفرونت): `progress_percent = round(done / total × 100)`،
  و `0` إذا لا توجد مهام. **لا تُخزَّن** — تُحسب بـ `withCount`. الـ Resource يُرجع أيضاً `tasks: { done, total }`.

### S3-10 — صفحة المشروع وقائمة التحقق قبل البدء (21.png)

`GET /api/institution/projects/{project}`

- الرأس: العنوان · `reference_number` (`PRJ-2026-0014`) · الحالة · التصنيف والموقع.
- الـ stepper: المرحلة الحالية وتواريخ المراحل المنجزة.
- بطاقة «طلب جديد من مقدّم الخدمة» إذا يوجد طلب بدء `pending` + زر «عرض الطلب» (S3-11).
- **قائمة التحقق قبل البدء** (5 بنود ثابتة من `config/projects.php`):
  التحقق من حضور فريق الحرفيين المسجّل · اعتماد محضر استلام موقع العمل · مراجعة خطة التنفيذ والبرنامج الزمني ·
  فحص المواد والمعدات الموجودة في الموقع · توثيق اجتماع بدء العمل مع الفريق.
  - `PUT /api/institution/projects/{project}/checklist/{item}` بـ `{ checked: true|false }`.
  - الاستجابة تحمل `checked_by` و `checked_at` («أكملت منه المؤسسة»).
- البطاقة الجانبية: موعد الانطلاق المقترح · المزوّد · مدة المشروع · تاريخ التسليم المتوقّع.

### S3-11 — مراجعة طلب بدء التنفيذ (22.png – 24.png)

`GET /api/institution/projects/{project}/start-request`

يُقدّمه المزوّد (seeder الآن). يحتوي:

1. **بيانات الطلب:** رسالة المزوّد · تاريخ البدء المقترح · المسؤول عن الطلب.
2. **فريق التنفيذ:** الاسم · التخصص · الخبرة بالسنوات · حالة التحقق (`team_members[]`).
3. **خطة التنفيذ المقترحة:** مراحل بتواريخ (`plan_phases[]`).
4. **مرفقات المزوّد:** ملفات (خطة التنفيذ، إدارة السلامة، كشف الفريق، قائمة المعدات…).
5. **إقرار المزوّد** بصحة البيانات.

**الإجراءات:**

| الإجراء | Endpoint | القواعد |
|---|---|---|
| اعتماد بدء التنفيذ (23.png) | `POST /projects/{project}/start-request/approve` | `{ note?, confirm: accepted }`. يُرفض بـ 422 إذا قائمة التحقق (S3-10) غير مكتملة. النتيجة: الطلب ← `approved` · المشروع ← `executing` · `started_at = now()` · `expected_end_date` تُحسب من المدة · إشعار للمزوّد |
| طلب استكمال المتطلبات (24.png) | `POST /projects/{project}/start-request/request-changes` | `{ missing_items[], notes, response_within_hours }`. `missing_items` من قائمة ثابتة (6 بنود في `config/projects.php`)، عنصر واحد على الأقل · `notes` إلزامي max 1000 · `response_within_hours` من `24`, `48`, `72`. الطلب ← `changes_requested` + إشعار للمزوّد. المزوّد يعيد التقديم (سبرنت الحرفي) |

### S3-12 — متابعة التنفيذ (25.png ، 26.png ، 28.png)

**التبويبات (25.png):** نظرة عامة · المهام (مع عدّاد) · التحديثات · المستندات.

**تبويب «نظرة عامة»:**
- **المهام الحالية** («المهام التي يعمل عليها الفريق هذا الأسبوع») — أول 3 مهام غير منجزة + رابط «عرض كل المهام».
- **آخر التحديثات** («نشاط المشروع خلال الأيام الماضية») — آخر 3 أحداث من سجل نشاط المشروع
  (رفع تقرير أسبوعي، إنجاز مرحلة، تحديث الجدول الزمني).

**تبويب «المهام»:** `GET /api/institution/projects/{project}/tasks`
- المهمة: العنوان · الجهة/الفريق المسؤول · تاريخ الاستحقاق · الحالة (`pending`, `in_progress`, `done`).
- شارة «متأخرة» يحسبها الـ Resource: `due_date < today && status != done`.
- **المزوّد هو من ينشئ المهام ويحدّثها** (سبرنت الحرفي — seeder الآن). المؤسسة **تقرأ فقط**؛ مربعات الاختيار
  في التصميم للعرض وليست إجراءً.

**تحديثات التنفيذ:** `GET /api/institution/projects/{project}/updates`

- كل تحديث: نسبة الإنجاز · الأعمال المنجزة · الأعمال المتبقية · العوائق · صور الموقع · الحالة (`pending_review`, `reviewed`).
- شريط «التقرير الأسبوعي بانتظار المراجعة» يظهر إذا يوجد تحديث `pending_review`.
- «مراجعة التقرير»: `POST /projects/{project}/updates/{update}/review { note? }` ← `reviewed`.
  (`progress_percent` في التحديث هو تقدير المزوّد للعرض فقط — نسبة المشروع الرسمية من المهام.)

**طلب تحديث التنفيذ (28.png):** `POST /api/institution/projects/{project}/update-requests`

| الحقل | القاعدة |
|---|---|
| `items[]` | عنصر واحد على الأقل من: `progress`, `site_photos`, `completed_work`, `pending_work`, `risks`, `schedule` |
| `details` | اختياري، max 1000 |
| `response_within_hours` | `24`, `48`, `72` |
| `priority` | `normal` أو `urgent` |

مسموح في `executing` فقط. يُرسل إشعاراً للمزوّد.

**تبويب «المستندات» (26.png):** `GET /api/institution/projects/{project}/documents` — كل مرفقات المشروع
(طلب البدء، التحديثات، التسليم) مع الاسم والحجم والتاريخ ومصدرها.

**توثيق التنفيذ والصور الميدانية** (في الفرونت): `GET /api/institution/projects/{project}/photos?phase=`

- كل صورة: الرابط · الوصف · المرحلة (`before`, `during`, `after`) · من رفعها (`craftsman` أو `contractor` — من دور
  الرافع) · التاريخ · `approved` (معتمد / بانتظار الاعتماد).
- **قراءة فقط في هذا السبرنت.** المزوّد يرفعها في سبرنت الحرفي، والـ seeder يملؤها الآن. لا يوجد endpoint اعتماد
  للمؤسسة بعد — `approved` تأتي من الـ seeder.

**البطاقات الجانبية (25.png):**
- **«المقاول المنفّذ»:** اسم المزوّد · التقييم · المسؤول عن المشروع · الهاتف · البريد · «عرض الملف» · زر «مراسلة المقاول».
- **«ملخص الميزانية»:** قيمة المشروع · المدفوع · المتبقي · شريط «تم دفع 74% من القيمة».
  المدفوع والمتبقي يحتاجان تسجيل الدفعات — **يتوقّف على قرار #3 في §10**. بدونه تُعرض قيمة المشروع فقط.

### S3-13 — مراجعة التسليم النهائي (27.png)

`GET /api/institution/projects/{project}/handover`

يُقدّمه المزوّد (seeder الآن) فيصبح المشروع `delivery`. يحتوي:

- **مستندات التسليم الخمسة** (ثابتة): محضر الاستلام الميداني · مخططات ما بعد التنفيذ · شهادات الضمان ·
  كتيبات التشغيل والصيانة · المخالصة النهائية. لكل مستند حالة: `received` أو `requested` أو `missing`.
  العدّاد «5/5 مستلمة».
- **قائمة تحقق المؤسسة للتسليم** (6 بنود ثابتة من `config/projects.php`) — نفس آلية S3-10:
  `PUT /projects/{project}/checklist/{item}`.
- **الدفعة الختامية المستحقة** — رقم للعرض فقط (`final_payment_amount`).
- **معاينة المؤسسة للأعمال:** `POST /projects/{project}/handover/inspection { inspection_at, notes? }`.

**الإجراءات:**

| الإجراء | Endpoint | القواعد |
|---|---|---|
| طلب ملف ناقص | `POST /projects/{project}/handover/documents/{type}/request` | المستند ← `requested` + إشعار للمزوّد |
| طلب استكمال من المزوّد | `POST /projects/{project}/handover/request-changes` | `{ notes }` إلزامي. التسليم ← `changes_requested` · المشروع يرجع `executing` |
| اعتماد الاستلام النهائي | `POST /projects/{project}/handover/approve` | يُرفض 422 إلا إذا: كل المستندات الخمسة `received` **و** قائمة تحقق التسليم مكتملة. النتيجة: التسليم ← `approved` · المشروع ← `completed` (`completed_at`) · المناقصة ← `completed` · إشعار للمزوّد |

**تقييم المزوّد بعد الاكتمال** («مشروع مكتمل بدون تقييم» في 1.png):
`POST /api/institution/projects/{project}/review { rating: 1-5, comment?: max 500 }` — مرة واحدة لكل مشروع،
يحدّث متوسط تقييم المزوّد. جدول جديد `project_reviews` لأن `reviews` الحالي مربوط بطلبات الخدمة والحرفي فقط.

---

## المرحلة ج — الرئيسية والإشعارات والمراسلات والإعدادات

### S3-14 — الرئيسية (1.png)

`GET /api/institution/dashboard` — endpoint واحد يُرجع كل الصفحة:

```json
{
  "stats": {
    "active_projects": 13,
    "open_tenders": 8,
    "new_offers": 3,
    "projects_awaiting_review": 4
  },
  "kyc": { "status": "pending", "rejection_reason": null },
  "subscription": { "status": "trial", "trial_ends_at": "…", "ends_at": null, "days_left": 7 },
  "can_publish": false,
  "active_tenders": [ /* آخر 3 مناقصات open: العنوان، المنطقة، عدد العروض، offers_deadline، published_at، الحالة */ ],
  "action_items": {
    "unanswered_correspondence": 3,
    "completed_projects_without_review": 1,
    "unpublished_drafts": 2
  }
}
```

- `new_offers` = عروض بحالة `new` (لم تُفتح بعد).
- **شريط التقدّم الزمني** في بطاقة المناقصة: الفرونت يحسبه من `published_at` و `offers_deadline`.
- تنبيه KYC يظهر إذا `kyc.status != approved`. إذا `rejected` يعرض `rejection_reason`.
- `can_publish` = موثّقة **و** اشتراك/شهر مجاني فعّال — نفس منطق الـ middleware بالضبط (من كلاس واحد مشترك).

**البحث في الرأس:** `GET /api/institution/search?q=` (min 2 حروف) — يُرجع حتى 5 نتائج من كل نوع:
مناقصات · مشاريع · مراسلات، كل نتيجة بـ `type`, `id`, `title`, `reference_number`.

### S3-15 — الإشعارات (2.png)

جدول `notifications` القياسي في لارافيل (Database Notifications).

| Method | Endpoint |
|---|---|
| GET | `/api/notifications?category=&page=` — `category`: `requests`, `tenders`, `financial` (بدون = الكل) |
| GET | `/api/notifications/unread-count` |
| POST | `/api/notifications/{id}/read` |
| POST | `/api/notifications/read-all` — «تعيين الكل كمقروء» |

- هذه المسارات **ليست تحت `/institution/`** — كل الأدوار ستستخدمها لاحقاً.
- `data` كل إشعار: `category`, `type` (لاختيار الأيقونة)، `title`, `body`, `action_url` (مسار في الفرونت).
- الإشعارات تحترم تفضيلات المستخدم (S3-18): المعطّل لا يُرسل.

**الأحداث التي تولّد إشعاراً للمؤسسة:** عرض جديد · مراسلة واردة · طلب بدء تنفيذ · تحديث تنفيذ · طلب تسليم ·
اقتراب الموعد النهائي لمناقصة (قبل 24 ساعة — راجع قرار #12) · قرار الأدمن على التوثيق.

### S3-16 — المراسلات الرسمية (29.png – 32.png)

خطابات رسمية مرتبطة بمشروع (أو بعرض)، مختلفة عن الدردشة (S3-21).

`GET /api/institution/correspondence?box=inbox|sent|archived&project_id=&status=&search=&page=`

- تبويب «الوارد» عليه عدّاد غير المقروء (`meta.unread_count`).
- `search` على الموضوع و `reference_number`. فلتر `project_id` و `status`.
- بطاقة: الموضوع · المرسل · التاريخ · الحالة.

`GET /api/institution/correspondence/{correspondence}` — الموضوع · المشروع · من · إلى · النوع · النص · المرفقات.
**فتح مراسلة واردة `new` يحوّلها لـ `under_review`** ويعبّئ `read_at`.

| الإجراء | Endpoint | القواعد |
|---|---|---|
| رد رسمي (31.png) | `POST /correspondence/{correspondence}/reply` | `{ subject, body, attachments[]? }` — `subject` max 150 · `body` max 2000 · المرفقات مسارات من `/api/uploads`. ينشئ مراسلة صادرة (`parent_id` = الأصلية، `type = reply`) · الأصلية ← `replied` |
| أرشفة | `POST /correspondence/{correspondence}/archive` | الأرشفة **لكل طرف منفصلة** — أرشفة المؤسسة لا تخفيها عند المزوّد |
| إلغاء الأرشفة | `DELETE /correspondence/{correspondence}/archive` | |

**الأنواع** (`type`): `extension_request` (طلب تمديد مدة التنفيذ) · `payment_request` (طلب صرف دفعة مستحقة) ·
`milestone_notice` (إشعار بإنجاز مرحلة) · `clarification_request` (طلب توضيح — من S3-07) · `reply` · `general`.

**الحالات** (`status`): `new` (جديدة) · `under_review` (قيد المراجعة) · `replied` (تم الرد) · `closed`.

> المراسلات الواردة يرسلها المزوّد — في هذا السبرنت تأتي من الـ seeder.

### S3-17 — الإعدادات العامة (37.png)

يُعاد استخدام `GET/PUT /api/profile` الموجود من سبرنت 1، مع إضافة:

- **صورة المؤسسة:** حقل جديد `institutions.logo_path` — يُرسل مساراً من `/api/uploads`.
- **الحقول القابلة للتعديل:** اسم المؤسسة · طبيعة النشاط · الهاتف · المحافظة · المقر (`area_id`).
- **الرخصة التجارية:** رفع ملف جديد يُحدّث `license_file_path`. **إذا كانت المؤسسة `rejected`، الرفع يعيدها `pending`**
  لتظهر للأدمن مرة أخرى. إذا كانت `approved` يبقى التوثيق كما هو — راجع قرار #8.
- `commercial_registration_number` **مقفل** (قاعدة سبرنت 1) — لا يظهر في الـ FormRequest.

### S3-18 — الإشعارات والخصوصية، والأمان (38.png ، 39.png)

**تفضيلات الإشعارات:** `GET /api/settings/notifications` و `PUT /api/settings/notifications`

- تُخزَّن في عمود جديد `users.notification_settings` (JSON) بقيم افتراضية من `config/notifications.php`.
- **قائمة المؤسسة المقترحة** (التصميم الحالي منسوخ من المقاول — راجع §4):
  عروض جديدة على مناقصاتي · تحديثات المشاريع · المراسلات الرسمية · تذكير بمواعيد الإغلاق · ملخص أسبوعي بالبريد.
- **الخصوصية:** «إظهار بيانات التواصل» و«الظهور في نتائج البحث» — أعمدة على `institutions`
  (`show_contact_info`, `is_searchable`). أثرها الفعلي يظهر في سبرنت الحرفي (عندما يتصفّح المزوّد المؤسسات).

**تغيير كلمة المرور:** `POST /api/auth/change-password { current_password, password, password_confirmation }`
(الرابط الذي اقترحه الفرونت في `src/api/endpoints.js` — معتمد)

- `current_password` خاطئة → 422.
- `password` تتبع `PasswordRule` من سبرنت 1 ولا تساوي الحالية.
- **يُلغي كل التوكنات الأخرى** ويُبقي التوكن الحالي.

**حذف حساب المؤسسة:** `DELETE /api/profile { password }` (رابط الفرونت — معتمد) — راجع قرار #9 قبل التنفيذ.

---

### S3-22 — الاشتراك: الشهر المجاني والتفعيل اليدوي (صفحة «اشتراكي» في الفرونت)

> لا توجد صورة لها في التصاميم الـ 39 — المرجع صفحة `subscription` في الفرونت.

**القواعد:**

- `institutions.trial_ends_at` = تاريخ إنشاء حساب المؤسسة + `config('subscriptions.trial_days')` (= 30).
  يُعبّأ عند التسجيل. المؤسسات الموجودة حالياً تُعبّأ بـ migration من `users.created_at`.
- `institutions.subscription_ends_at` — `null` حتى يفعّل الأدمن اشتراكاً.
- **الحالة** تُحسب ولا تُخزَّن:

| `status` | الشرط |
|---|---|
| `active` | `subscription_ends_at > now()` |
| `trial` | ليست `active` و `trial_ends_at > now()` |
| `expired` | غير ذلك |

- النشر مسموح في `trial` و `active` فقط. **كل شيء آخر** (المسودات، العروض، الترسية، المشاريع، التمديد) مسموح دائماً.
- المنطق في كلاس واحد (مثلاً `SubscriptionStatus`) يستخدمه الـ middleware والـ Resources والرئيسية — لا يُكرَّر.

**للمؤسسة:** `GET /api/institution/subscription`

```json
{
  "status": "trial",
  "trial_ends_at": "2026-12-14T00:00:00Z",
  "trial_days_total": 30,
  "subscription_ends_at": null,
  "days_left": 14,
  "can_publish": true,
  "published_this_month": 1,
  "history": [ { "starts_at": "…", "ends_at": "…", "months": 1 } ]
}
```

**للأدمن (API فقط، بدون واجهة — مثل مراجعة الحسابات في سبرنت 1):**
`POST /api/admin/institutions/{institution}/subscription { months, note? }`

- `months` عدد صحيح 1–12 · `note` max 500 (مثلاً «تحويل بنكي — إيصال رقم …»).
- يمدّد من **الأبعد** بين `now()` و `subscription_ends_at` الحالي — تفعيل قبل الانتهاء لا يضيّع أياماً.
- يكتب سطراً في `subscription_activations` (السجل الذي ستُبنى عليه الفواتير لاحقاً) + إشعار للمؤسسة «تم تفعيل اشتراكك حتى …».
- محمي بـ `role:admin` مثل باقي مسارات `/api/admin`.

> **للفرونت:** صفحة «اشتراكي» تقرأ من `GET /api/institution/subscription` بدل `subscriptionData.js`،
> وشرط النشر عندها يُبنى على `can_publish` القادم من السيرفر — **لا يُحسب في المتصفح**.

---

## المرحلة د — الشاشات المشتركة مع الحرفي (مستوى عالٍ)

> تُفصَّل في مواصفة داشبورد الحرفي. ما هنا هو ما تحتاجه المؤسسة فقط، لضمان أن التصميم يخدم الطرفين.

### S3-19 — تصفّح مزوّدي الخدمة (33.png)

- يُوسَّع `GET /api/craftsmen` الحالي أو يُنشأ `GET /api/providers` يشمل الحرفيين والمقاولين.
- فلاتر: الاسم · النوع (حرفي/مقاول) · نوع الخدمة · التقييم الأدنى.
- **حفظ المزوّد** (أيقونة الإشارة المرجعية): `POST/DELETE /api/providers/{type}/{id}/save` — جدول `saved_providers`.

### S3-20 — الملف المهني للمزوّد وطلب الخدمة (34.png ، 35.png)

- الملف المهني يحتاج حقولاً يملؤها الحرفي في داشبورده: صورة الغلاف · النبذة · ساعات العمل · مناطق الخدمة ·
  معرض الأعمال · التقييمات.
- **طلب خدمة من مؤسسة:** نموذج 35.png (العطل · التفاصيل · حتى 5 صور · اليوم · الوقت · السعر التقريبي) أوسع من
  `service_requests` الحالي (`description`, `preferred_date` فقط). يُضاف للجدول: `title`, `preferred_time`,
  `estimated_price`، والصور في `attachments`. والسماح لدور `institution` بالطلب.

### S3-21 — المحادثات (36.png)

- جداول `conversations` (طرفان) و `messages`.
- **محادثة المشروع** (`ProjectChat` في الفرونت) **ليست جدولاً جديداً**: نفس `conversations` مع عمود
  `project_id` nullable. محادثة لها `project_id` = محادثة ذلك المشروع، وبدونه = محادثة عامة (36.png).
- **البداية بـ polling** (`GET /api/conversations/{id}/messages?after_id=`) — بدون WebSockets في هذه المرحلة.
- مختلفة عن المراسلات الرسمية: غير رسمية، بدون موضوع ولا حالة.
- الرسائل الصوتية والفيديو في واجهة محادثة المشروع **مؤجّلة** — نص ومرفقات فقط.

---

## 4. تصحيحات التصميم المطلوبة

| الشاشة | التصحيح |
|---|---|
| القائمة الجانبية (معظم الشاشات) | البند الصحيح هو **«الاشتراكات»** — بعض الشاشات تعرض «التقارير المالية» بدلاً منه، وهذا خطأ |
| 8 – 13 ، 15 ، 17 | العملة «ر.س» (ريال سعودي) خطأ ← «ش» (شيكل) في كل المنصة |
| 1.png | بطاقة «المشاريع المكتملة» تعرض `4.5` مع نص «مشاريع بانتظار تقييمك» — يجب أن تكون **عدداً** وليس متوسط تقييم |
| 17.png | «التقييم الفني 86%» — لا توجد أي شاشة تُدخل فيها المؤسسة هذا التقييم. يُحذف أو تُضاف واجهة تقييم (قرار #5) |
| 8.png | «المبلغ الابتدائي: 5% من قيمة العرض» يظهر في التفاصيل لكنه **غير موجود في معالج الإنشاء** (قرار #4) |
| 38.png | تفضيلات الإشعارات والخصوصية منسوخة من المقاول («ردود على عروضي»، «مناقصات تناسب تخصص مؤسستي») ← استبدالها بقائمة المؤسسة في S3-18 |
| 3.png | الخريطة إلزامية (`*`) — يجب أن تحتوي زر «تحديد موقعي» أو بحث، والإحداثيات تُرسل `latitude`/`longitude` |
| 4.png | أنواع ملفات الكراسة تشمل DWG — راجع قرار #2 |
| 26.png ، 27.png | صور صغيرة جداً — نصوص التبويبات وبعض البنود غير مقروءة. **مطلوب تصدير بدقة أعلى من المصمّم** للتأكد من المتطلبات |

---

## 5. قواعد موحّدة

كل قواعد سبرنت 1 (شكل الاستجابة، `ApiResponse` trait، الرفع، الهاتف، كلمة المرور) **تبقى سارية**. الإضافات:

### 5.1 الترقيم (Pagination)

نفس الأسلوب المستخدم في `GET /api/craftsmen`: 15 عنصراً للصفحة، و `meta` فيها
`current_page`, `last_page`, `per_page`, `total`. القوائم ذات التبويبات تضيف `meta.counts`.

### 5.2 المبالغ والتواريخ

- **المبالغ:** `decimal(12,2)` في القاعدة، وتُرجع في الـ JSON **رقماً** (ليس نصاً)، بالشيكل دائماً. لا حقل عملة.
- **التواريخ:** تُخزَّن UTC (`config/app.php` = `UTC`) وتُرجع **ISO 8601**. الفرونت يحوّل لتوقيت غزة
  (`Asia/Gaza`) ويحسب «متبقي يومان و6 ساعات».
- **«منذ 5 د»** في الإشعارات: الفرونت يحسبها من `created_at`.

### 5.3 الأرقام المرجعية

`{PREFIX}-{year}-{id padded 4}` — تُولَّد بعد الإدخال من الـ `id`:
`TEN` (مناقصة) · `OFF` (عرض) · `PRJ` (مشروع) · `REQ-START` (طلب بدء) · `COR` (مراسلة). المسودة تُعرض `DRF` بدون تخزين.

### 5.4 Middleware جديد

| الاسم | الوظيفة |
|---|---|
| `approved.account` | يرفض بـ 403 و `code: "account_not_approved"` إذا جدول دور المستخدم ليس `approved`. **يُستخدم على `publish` فقط** في هذا السبرنت |
| `active.subscription` | يرفض بـ 403 و `code: "subscription_required"` إذا حالة اشتراك المؤسسة `expired` (S3-22). **على `publish` فقط** |

### 5.5 انتقالات الحالة

- كل إجراء يغيّر حالة **يتحقق من الحالة الحالية أولاً** — انتقال غير مسموح → **409 Conflict** برسالة واضحة
  (مثلاً: قبول عرض على مناقصة ملغاة).
- الانتقالات المركّبة (قبول عرض، اعتماد التسليم، إلغاء المناقصة) داخل `DB::transaction` مع `lockForUpdate` على
  المناقصة/المشروع لمنع قبول عرضين معاً.
- **كل** تغيير حالة على مناقصة أو مشروع يكتب سطراً في `activity_logs`.

### 5.6 الإشعارات والبريد

- كل إشعار عبر كلاس `Notification` في لارافيل بقناة `database` (+ `mail` حسب التفضيلات).
- البريد **لا يُرسل داخل الطلب**. مؤقتاً يُرسل **بعد الرد** (`dispatch(...)->afterResponse()`) لأن Railway
  لا يشغّل queue worker حالياً — أي job على اتصال `database` بدون worker سيبقى في جدول `jobs` ولن يُرسل.
- عندما يكبر حجم البريد (بث لعشرات المزوّدين): نضيف خدمة `worker` على Railway
  (`php artisan queue:work --tries=3 --timeout=90`) ونحوّل الإرسال إلى `ShouldQueue` — تغيير في الكود بسطر واحد.
- الإشعارات داخل المنصة (`database`) تُكتب مباشرة ولا تحتاج worker.

### 5.7 المرفقات

- الفرونت يرفع عبر `POST /api/uploads` ثم يرسل `path` للـ endpoint المعني.
- **قبل الربط يتحقق الباك اند** أن الملف موجود فعلاً على القرص تحت `uploads/` وغير مربوط بمورد آخر
  (منع ربط ملف يخص مستخدماً آخر).
- جدول `attachments` الحالي (polymorphic) يُستخدم لكل مرفقات هذا السبرنت، مع إضافة `original_name` و `size_bytes`
  (التصاميم تعرض اسم الملف وحجمه «2.4 MB»).

---

## 6. قاعدة البيانات

> كل التعديلات على جداول موجودة تكون بـ **migrations جديدة** — لا تعديل على migrations قديمة.

### جداول مرجعية

```
tender_categories   id, slug unique, name, is_active, timestamps
tender_services     tender_id → tenders, service_id → services     -- «الخدمات المطلوبة»، اختيارية
```

**Seeder `tender_categories`** — مطابق لقائمة الفرونت (`slug` = مفتاح الترجمة عنده):
`construction` مقاولات وبناء · `maintenance` صيانة · `electrical` أعمال كهربائية · `plumbing` أعمال سباكة ·
`supply` توريد مواد · `furnishing` تأثيث · `other` أخرى.

```
```

### المناقصات

```
tenders
  id
  institution_id            → institutions
  reference_number          unique, nullable          -- TEN-2026-0041، يُولَّد عند النشر
  title                     string(100)
  category_id               → tender_categories, nullable
  governorate_id            → governorates, nullable
  area_id                   → areas, nullable
  latitude, longitude       decimal(10,7), nullable
  description               string(500), nullable
  scope_of_work             text, nullable            -- max 2000
  qualification_requirements text, nullable           -- max 1000
  estimated_budget          decimal(12,2), nullable
  execution_duration_days   unsigned int, nullable
  expected_start_date       date, nullable
  offers_deadline           datetime, nullable
  contact_name, contact_title, contact_email   nullable
  status                    enum: draft, open, paused, awarded, completed, cancelled   default draft
  cancellation_reason       string(500), nullable
  views_count               unsigned int default 0
  saves_count               unsigned int default 0
  published_at, cancelled_at, completed_at   nullable
  timestamps
```

**فهارس:** `(institution_id, status)`, `offers_deadline`.

```
tender_clarifications
  id, tender_id → tenders, created_by → users
  category       enum: technical, financial, timeline, documents, general
  title          string(150)
  body           text                 -- max 1000
  created_at                          -- لا updated_at: غير قابل للتعديل

tender_broadcasts
  id, tender_id → tenders, created_by → users
  subject, body, channels (json), recipients_count
  created_at
```

### العروض

```
offers
  id
  reference_number       unique                       -- OFF-2026-0108
  tender_id              → tenders
  provider_id            → users                      -- role: contractor أو craftsman
  total_price            decimal(12,2)
  execution_duration_days unsigned int
  validity_days          unsigned int
  warranty_months        unsigned int, nullable
  team_size              unsigned int, nullable
  start_within_days      unsigned int, nullable
  cover_message          text, nullable
  strengths              json, nullable               -- ["مدة تنفيذ أقصر من المطلوب", …]
  status                 enum: new, reviewed, shortlisted, accepted, rejected, withdrawn   default new
  rejection_reason       string(500), nullable
  internal_note          text, nullable               -- للمؤسسة فقط
  reviewed_at, decided_at   nullable
  submitted_at
  timestamps
  unique (tender_id, provider_id)                     -- عرض واحد لكل مزوّد على المناقصة

offer_technical_items   id, offer_id → offers, title, description (text), sort_order
offer_price_items       id, offer_id → offers, description, amount decimal(12,2), sort_order
```

> `withdrawn` محجوزة لسبرنت الحرفي (سحب العرض قبل الموعد).

### المشاريع

```
projects
  id
  reference_number       unique                       -- PRJ-2026-0014
  tender_id              → tenders, unique
  offer_id               → offers, unique
  institution_id         → institutions
  provider_id            → users
  title                  -- منسوخ من المناقصة لحظة الترسية
  contract_value         decimal(12,2)                -- منسوخ من العرض
  duration_days          unsigned int
  status                 enum: pending, executing, delivery, completed   default pending
  started_at, expected_end_date, completed_at   nullable
  timestamps

project_checklist_items
  id, project_id → projects
  phase          enum: start, handover
  item_key       string                               -- من config/projects.php
  checked_at     nullable
  checked_by     → users, nullable
  unique (project_id, phase, item_key)

project_start_requests
  id, reference_number, project_id → projects
  message, proposed_start_date
  status         enum: pending, approved, changes_requested   default pending
  missing_items  json, nullable
  decision_note  text, nullable
  response_due_at, submitted_at, decided_at   nullable
  timestamps

project_team_members
  id, project_id → projects, name, specialty, experience_years, is_verified, timestamps

project_plan_phases
  id, project_id → projects, title, starts_on, ends_on
  status         enum: pending, in_progress, done   default pending
  sort_order

project_tasks
  id, project_id → projects
  title, assignee_label nullable                       -- «مسؤول: فريق العزل»
  due_date       date, nullable
  status         enum: pending, in_progress, done   default pending
  completed_at   nullable
  timestamps

project_photos
  id, project_id → projects, uploaded_by → users
  file_path, caption nullable
  phase          enum: before, during, after
  taken_on       date, nullable
  approved_at    nullable                              -- من الـ seeder الآن؛ الاعتماد لاحقاً
  timestamps

project_updates
  id, project_id → projects, submitted_by → users
  progress_percent, completed_work, pending_work, obstacles   -- نصوص nullable
  status         enum: pending_review, reviewed   default pending_review
  review_note, reviewed_at   nullable
  timestamps

project_update_requests
  id, project_id → projects, requested_by → users
  items (json), details, priority enum(normal, urgent)
  due_at
  status         enum: open, fulfilled   default open
  fulfilled_by_update_id → project_updates, nullable
  timestamps

project_handovers
  id, project_id → projects
  status         enum: pending, changes_requested, approved   default pending
  final_payment_amount   decimal(12,2), nullable
  inspection_at, inspection_notes   nullable
  decision_note, submitted_at, decided_at   nullable
  timestamps

project_handover_documents
  id, handover_id → project_handovers
  type           enum: site_handover_report, as_built_drawings, warranty_certificates,
                       operation_manuals, final_clearance
  status         enum: received, requested, missing
  attachment_id  → attachments, nullable
  requested_at   nullable
  unique (handover_id, type)

project_reviews
  id, project_id → projects unique, institution_id → institutions, provider_id → users
  rating (1-5), comment string(500) nullable, timestamps
```

### المراسلات والسجل

```
correspondences
  id, reference_number
  project_id      → projects, nullable
  offer_id        → offers, nullable
  parent_id       → correspondences, nullable          -- للردود
  sender_id       → users
  recipient_id    → users
  type            enum: extension_request, payment_request, milestone_notice,
                        clarification_request, reply, general
  subject         string(150)
  body            text
  status          enum: new, under_review, replied, closed   default new
  read_at, sender_archived_at, recipient_archived_at   nullable
  timestamps

activity_logs
  id
  subject_type, subject_id                             -- polymorphic: Tender أو Project
  actor_id        → users, nullable                    -- null = النظام
  event           string                               -- tender.published, offer.received, deadline.extended…
  description     string                               -- النص العربي الجاهز للعرض
  properties      json, nullable                       -- القيم القديمة/الجديدة، السبب…
  created_at
```

### الإشعارات

```
notifications       -- القياسي: php artisan make:notifications-table
```

### الاشتراك

```
subscription_activations
  id, institution_id → institutions, admin_id → users
  months, starts_at, ends_at
  note           string(500), nullable
  created_at
```

### تعديلات على جداول موجودة

| الجدول | التعديل |
|---|---|
| `attachments` | إضافة `original_name`, `size_bytes`, `uploaded_by` → users nullable |
| `institutions` | إضافة `logo_path` nullable · `show_contact_info` default true · `is_searchable` default true · `trial_ends_at` (يُعبّأ للموجودين من `users.created_at` + 30 يوماً) · `subscription_ends_at` nullable |
| `users` | إضافة `notification_settings` json nullable |
| `craftsmen` | **إعادة** `years_experience` unsigned tinyint nullable — حُذف في commit `8b6de26` وأُعيد بقرار الفريق لأنه موجود في داشبورد الحرفي. الحرفي يعبّئه من داشبورده لاحقاً، والـ seeder يعبّئه الآن |
| `contractors` | إضافة `years_experience` unsigned tinyint nullable — العروض تُعرض بسنوات الخبرة للمقاول والحرفي معاً |
| `conversations` | المرحلة د: `project_id` → projects nullable (محادثة المشروع) |
| `service_requests` | المرحلة د: `title`, `preferred_time`, `estimated_price` — تُحسم في مواصفة الحرفي |

### Seeders و Factories (قرار الفريق #2)

- **`InstitutionDashboardSeeder`** — اختياري (opt-in) بنفس أسلوب seeder الحرفيين التجريبي، **لا يُشغَّل على الإنتاج**:
  - مؤسسات تجريبية تغطي شروط النشر: `approved` ضمن الشهر المجاني · `approved` انتهى شهرها المجاني بدون اشتراك ·
    `approved` باشتراك فعّال · `pending` (لاختبار تنبيه KYC).
  - 3 مقاولين و 3 حرفيين `approved` كمزوّدين.
  - مناقصات **بكل حالة**: `draft` (مكتملة جزئياً) · `open` (قبل الموعد وبعده) · `paused` · `awarded` · `completed` · `cancelled`.
  - عروض **بكل حالة** مع بنود فنية ومالية متطابقة الإجمالي ومرفقات.
  - لكل مشروع مهام بحالات مختلطة (منها متأخرة) وصور تنفيذ بالمراحل الثلاث، معتمدة وغير معتمدة.
  - مشاريع **بكل حالة**: `pending` (بدون طلب بدء · طلب `pending` · طلب `changes_requested`) · `executing`
    (مع تحديثات `pending_review` و `reviewed` وطلب تحديث مفتوح) · `delivery` (مستندات ناقصة ومكتملة) · `completed`
    (مع وبدون تقييم).
  - مراسلات واردة بالأنواع الثلاثة وبالحالات الأربع، وردود صادرة، ومؤرشفة.
  - إشعارات بالفئات الثلاث، مقروءة وغير مقروءة.
- **Factories بـ states** لكل جدول رئيسي، مثل: `Tender::factory()->open()`, `->paused()`, `->pastDeadline()`,
  `Offer::factory()->shortlisted()`, `Project::factory()->inProgress()`, `->withPendingStartRequest()`,
  `->withCompleteHandover()` — ليكتب كل اختبار حالته بسطر واحد.

---

## 7. الـ Endpoints

كل المسارات أدناه تبدأ بـ `/api/institution` ومحمية بـ middleware المؤسسة (§2) — إلا المذكور غير ذلك.

### المرحلة أ — المناقصات

| Method | Endpoint |
|---|---|
| GET | `/tender-categories` *(عام، خارج `/institution`: `/api/tender-categories`)* |
| GET | `/tenders` |
| POST | `/tenders` |
| GET | `/tenders/{tender}` |
| PATCH | `/tenders/{tender}` |
| DELETE | `/tenders/{tender}` — مسودة فقط |
| POST | `/tenders/{tender}/publish` — **+ `approved.account` + `active.subscription`** |
| POST | `/tenders/{tender}/extend-deadline` |
| POST | `/tenders/{tender}/pause` |
| POST | `/tenders/{tender}/resume` |
| POST | `/tenders/{tender}/cancel` |
| POST | `/tenders/{tender}/attachments` |
| DELETE | `/tenders/{tender}/attachments/{attachment}` |
| GET | `/tenders/{tender}/activity` |
| GET | `/tenders/{tender}/clarifications` |
| POST | `/tenders/{tender}/clarifications` |
| POST | `/tenders/{tender}/broadcasts` |

### المرحلة أ — العروض

| Method | Endpoint |
|---|---|
| GET | `/offers` |
| GET | `/tenders/{tender}/offers` |
| GET | `/tenders/{tender}/offers/compare` |
| GET | `/offers/{offer}` |
| PUT | `/offers/{offer}/note` |
| POST | `/offers/{offer}/accept` |
| POST | `/offers/{offer}/reject` |
| POST | `/offers/{offer}/shortlist` |
| DELETE | `/offers/{offer}/shortlist` |
| POST | `/offers/{offer}/clarification-request` |

### المرحلة ب — المشاريع

| Method | Endpoint |
|---|---|
| GET | `/projects` |
| GET | `/projects/{project}` |
| PUT | `/projects/{project}/checklist/{item}` |
| GET | `/projects/{project}/start-request` |
| POST | `/projects/{project}/start-request/approve` |
| POST | `/projects/{project}/start-request/request-changes` |
| GET | `/projects/{project}/tasks` |
| GET | `/projects/{project}/updates` |
| POST | `/projects/{project}/updates/{update}/review` |
| POST | `/projects/{project}/update-requests` |
| GET | `/projects/{project}/documents` |
| GET | `/projects/{project}/photos` |
| GET | `/projects/{project}/handover` |
| POST | `/projects/{project}/handover/inspection` |
| POST | `/projects/{project}/handover/documents/{type}/request` |
| POST | `/projects/{project}/handover/request-changes` |
| POST | `/projects/{project}/handover/approve` |
| POST | `/projects/{project}/review` |

### المرحلة ج

| Method | Endpoint |
|---|---|
| GET | `/dashboard` |
| GET | `/search` |
| GET | `/subscription` |
| GET | `/correspondence` |
| GET | `/correspondence/{correspondence}` |
| POST | `/correspondence/{correspondence}/reply` |
| POST | `/correspondence/{correspondence}/archive` |
| DELETE | `/correspondence/{correspondence}/archive` |

**مسارات مشتركة لكل الأدوار** (بدون `/institution`، تحت `auth:sanctum` + `verified.email` + `active.account`):

| Method | Endpoint |
|---|---|
| GET | `/api/notifications` |
| GET | `/api/notifications/unread-count` |
| POST | `/api/notifications/{id}/read` |
| POST | `/api/notifications/read-all` |
| GET / PUT | `/api/settings/notifications` |
| POST | `/api/auth/change-password` |
| DELETE | `/api/profile` — body: `{ password }` — بعد قرار #9 |
| GET / PUT | `/api/profile` — موجود، يُوسَّع (S3-17) |

**مسار الأدمن** (تحت `role:admin`):

| Method | Endpoint |
|---|---|
| POST | `/api/admin/institutions/{institution}/subscription` |

### المرحلة د

تُحدَّد في مواصفة داشبورد الحرفي.

---

## 8. خطة التنفيذ

كل بند = branch مستقل من `develop` + Feature tests + توثيق Postman، والدمج عبر Pull Request (قاعدة الفريق).

### المرحلة أ — المناقصات والعروض

1. Migrations: `tender_categories`, `tenders`, `tender_clarifications`, `tender_broadcasts`, `offers` وبنودها، `activity_logs`، تعديل `attachments`، إعادة `years_experience` للحرفي وإضافته للمقاول.
2. Models + Factories بـ states + Policies.
3. middleware `approved.account` و `active.subscription` + أعمدة الاشتراك على `institutions` + `subscription_activations`
   + كلاس `SubscriptionStatus` + `GET /subscription` ومسار الأدمن (S3-22) — **قبل النشر لأنه يعتمد عليها**.
4. CRUD المسودة + النشر (S3-01).
5. القائمة والتفاصيل وسجل النشاط (S3-02، S3-03).
6. التعديل والتمديد والإيقاف والإلغاء (S3-04).
7. التوضيحات والرسائل للمتقدمين — البريد بعد الرد (S3-05، راجع §5.6).
8. قوائم العروض والتفاصيل والملاحظة (S3-06، S3-07).
9. قبول/استبعاد/قائمة مختصرة + المقارنة (S3-07، S3-08) — **القبول ينشئ المشروع، فيحتاج migration `projects` من المرحلة ب مبكراً.**
10. Seeder المرحلة أ.

### المرحلة ب — المشاريع

1. Migrations المشاريع كلها + `project_reviews`.
2. القائمة والتفاصيل وقوائم التحقق (S3-09، S3-10).
3. طلب البدء: العرض والاعتماد وطلب الاستكمال (S3-11).
4. التحديثات وطلبات التحديث والمستندات (S3-12).
5. التسليم والاعتماد والتقييم (S3-13).
6. توسيع الـ Seeder بكل حالات المشاريع.

### المرحلة ج — الرئيسية والإشعارات والمراسلات والإعدادات

1. جدول `notifications` + endpoints الإشعارات + ربط الأحداث من المرحلتين أ و ب بإشعارات.
2. المراسلات (S3-16) + ربط «طلب توضيح» من S3-07.
3. الرئيسية والبحث (S3-14).
4. الإعدادات: الشعار، الرخصة، التفضيلات، الخصوصية، كلمة المرور، حذف الحساب (S3-17، S3-18).
5. توسيع الـ Seeder بالمراسلات والإشعارات.

### المرحلة د

بعد اعتماد مواصفة داشبورد الحرفي.

---

## 9. توزيع العمل (مقترح)

| إبراهيم | زميلتك |
|---|---|
| Migrations والـ Models والـ Policies للمرحلة أ | `tender_categories` + الـ Factories بـ states |
| النشر + `approved.account` + انتقالات حالة المناقصة | القوائم والتفاصيل وسجل النشاط |
| قبول العرض وإنشاء المشروع (transaction) | تفاصيل العرض والمقارنة والملاحظة الداخلية |
| طلب البدء والتسليم (المرحلة ب) | التحديثات والمستندات والتقييم |
| الإشعارات + المراسلات | الرئيسية والبحث والإعدادات |
| — | الـ Seeder الشامل + Postman لكل مرحلة |

> **تسليم للفرونت:** بعد كل مرحلة يُسلَّم لمطوّر الفرونت: Postman collection محدّثة + الـ seeder ليشغّل بيانات حقيقية
> بكل الحالات + هذه الوثيقة كمرجع للحقول والحالات.

---

## 10. قرارات مطلوبة قبل بدء الكود

| # | القرار | يؤثر على | الافتراض إن لم يُحسم |
|---|---|---|---|
| 1 | ~~قائمة «تصنيف المناقصة»~~ | — | ✅ **محسوم:** قائمة الفرونت (§6) |
| 2 | ملفات الكراسة: التصميم يطلب DOCX و XLSX و DWG، والرفع الحالي JPG/PNG/PDF فقط. نوسّع؟ (DWG صعب التحقق من نوعه الفعلي) | `config/upload.php` + `UploadFileRequest` | إضافة DOCX و XLSX، وتأجيل DWG |
| 3 | الدفعات: 25.png يعرض «المدفوع 92,100 ش · المتبقي 32,400 ش · تم دفع 74%»، و27.png «الدفعة الختامية»، و«طلب صرف دفعة» في المراسلات — نسجّل الدفعات (تسجيل فقط بدون تحويل أموال) أم نؤجّلها؟ | جدول `project_payments` + 25.png و 27.png | تأجيل — يُعرض `contract_value` و `final_payment_amount` فقط |
| 4 | «المبلغ الابتدائي 5%» (ضمان العطاء) — حقل في المعالج أم يُحذف من التفاصيل؟ | `tenders` + 3–6.png | يُحذف من التصميم |
| 5 | «التقييم الفني 86%» في المقارنة — من يُدخله؟ | 17.png | يُحذف من التصميم |
| 6 | اسم الشركة للمقاول: التصاميم تعرض «شركة البنيان للمقاولات» وجدول `contractors` ليس فيه اسم شركة | `contractors` | يُعرض `full_name` |
| 7 | هل يُسمح بقبول عرض **قبل** انتهاء الموعد النهائي؟ | S3-07 | نعم، مسموح |
| 8 | تعديل اسم المؤسسة أو الرخصة **بعد** التوثيق — هل يعيد الحالة `pending`؟ | S3-17 | لا، يبقى موثّقاً |
| 9 | حذف حساب المؤسسة: حذف فعلي أم soft delete؟ وماذا عن المناقصات المفتوحة والمشاريع الجارية؟ | S3-18 | منع الحذف إذا يوجد مناقصة `open`/`paused` أو مشروع غير مكتمل · soft delete |
| 10 | قائمة تفضيلات إشعارات المؤسسة (التصميم منسوخ من المقاول) | 38.png | القائمة المقترحة في S3-18 |
| 11 | قبول عرض يرفض **تلقائياً** باقي العروض؟ | S3-07 | نعم |
| 12 | تذكير «قبل 24 ساعة من الإغلاق» يحتاج **Scheduler** (cron) على Railway — نضيفه الآن أم نؤجّل؟ | البنية + Railway | تأجيل لنهاية المرحلة ج |
| 13 | تحديث `senaa-business-rules`: قاعدة KYC الجديدة للنشر، وحذف «نشر الفرص — سبرنت 7» | الـ skill | — يحتاج قرار إبراهيم |
