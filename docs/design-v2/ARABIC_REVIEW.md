# Arabic strings that need native-speaker review

Strings that are **not** in the design reference (`docs/lisan-design-v2/reference`) and were written for the v2 work. Strings copied from the reference are not listed.
Nothing here is used in product screens yet: these are UI-kit sample strings (dev-only). Product strings are added in Phases 3 to 6.

## Phase 2: UI kit samples (mobile `src/app/ui-kit.tsx`)

| English | Arabic used | Note |
|---|---|---|
| Claim 20 points | احصل على 20 نقطة | |
| Not now | ليس الآن | |
| 12 day streak | 12 يومًا متتاليًا | |
| 1,240 points | 1,240 نقطة | |
| Grace (day) | يوم سماح | streak grace day |
| Top | الأول | podium label |
| You | أنت | the reference tab uses «أنا» for "Me"; the podium needs "You" |
| Correct | صحيح | |
| Incorrect | غير صحيح | decision: pairs with صحيح; feminine غير صحيحة with a feminine noun |
| Name | الاسم | |
| Enter your name | أدخل اسمك | |
| As it appears on your ID | كما يظهر في هويتك | |
| Back | رجوع | |
| Search | بحث | |
| Quiet mode | الوضع الهادئ | |
| No confetti, praise or streak reminders | بلا احتفالات أو ثناء أو تذكيرات السلسلة | |
| Active this week | نشطون هذا الأسبوع | |
| Weekdays | الإثنين، الثلاثاء، الأربعاء، الخميس، الجمعة، السبت، الأحد (single-letter initials: ن ث ر خ ج س ح) | initials are a guess; check which learners expect |

## Brand text kept in Latin on purpose
- "PRO" on the gold chip next to Lisan Pro (web and app). It is a brand badge, not a translated word.
- "AI" on AI avatars (as in the reference).

## Phase 2: UI kit samples (web `resources/views/dev/ui-kit/_samples.blade.php`)

Local environment only (`/dev/ui-kit`). Digits are Western, as in the design.

| English | Arabic used |
|---|---|
| Ranks / Me | الترتيب / أنا (both are in the reference) |
| Name | الاسم |
| Email | البريد الإلكتروني |
| Helper: "We only use it to sign you in" | نستخدمه لتسجيل الدخول فقط |
| Error: "Enter a valid email" | أدخل بريداً إلكترونياً صحيحاً |
| Notifications | التنبيهات |
| Daily reminder | تذكير يومي |
| Correct / Incorrect | صحيح / غير صحيح |
| Complete / Now / Locked | مكتمل / الآن / مقفل (decision: مقفل everywhere) |
| Step 3 of 5 | الخطوة 3 من 5 |
| Top / You | الأول / أنت |
| Students / Average / This week | الطلاب / المتوسط / هذا الأسبوع |
| Class / Friends / School | الصف / الأصدقاء / المدرسة |
| Unit 2 / Level 4 | الوحدة 2 / المستوى 4 |
| Done / Grace day / Today / Upcoming | تم / يوم سماح / اليوم / قادم |
| Weekday letters | ن ث ر خ ج س ح |

Wording is now unified in `ARABIC_GLOSSARY.md` (one glossary for both apps, checked by `node docs/design-v2/check-arabic-glossary.mjs`): Locked = مقفل and Incorrect = غير صحيح everywhere. The whole glossary, plus every string above, still goes to a native Arabic speaker before release.

## Phase 3: mobile screens (new strings, need native review)
Reported by the two mobile engineers. Anything already in the glossary is not repeated.

| Area | Arabic used (English meaning) |
|---|---|
| Speak tab | استمع واقرأ (Listen and read) · افتح درسك الحالي وتابع معه. (Open your current lesson and continue) · افتح الدرس (Open lesson) · لا يوجد درس للتمرين بعد (No lesson to practise yet) · سجّل في دورة وسيظهر درسك التالي هنا. (Enrol in a course and your next lesson will appear here) |
| Ranks | يمكنك إخفاء نفسك من كل اللوحات من صفحة «أنا». (You can hide yourself from every board on the Me page) · أخفِني (Hide me) |
| Home | صباح الخير / مساء الخير (greetings, no name) · دوراتك (Your courses) · الوحدة {n} · {title} · {current} من {total} · الخطوة {current} من {total} · باقي {count} (left) · اختر دورة لتبدأ مسارك. (Pick a course to start your path) · قل «ابدأ الدرس» لاستخدام صوتك. (flag off) |
| Onboarding | أيّ لهجة عربية تريد أن تتحدّثها؟ (Which Arabic do you want to speak?) · اختر واحدة لتبدأ. يمكنك تغييرها لاحقًا من صفحة «أنا». · عرض الكل ({count}) · لهجات أخرى |
| Quiz | اضغط مطولًا للتحدث (flag off) · لقد نجحت (You passed) · لم تنجح بعد (Not yet) · {correct} من {total} صحيحة · درجة النجاح {percent}% · إجاباتك · الإجابة الصحيحة · بلا إجابة · نتائج الاختبار مجانية دائمًا. تُمنح النقاط مرة واحدة لكل اختبار. |
| Me | الهدوء والخصوصية · الحصص المباشرة · الرسائل · الوضع الهادئ (glossary) · بلا احتفالات أو ثناء أو تذكيرات السلسلة · أيام سماح السلسلة · حافظ على سلسلتك في الأيام التي تفوتك · تفضيل المعلّم · ملفات العائلة والأطفال · الحزم دون اتصال · اللهجة · {count} غير مقروءة |
| Courses and lessons | المسار (Track) · جرّب بحثًا أو مستوى آخر. · التالي (Up next) · عبارات للتدرّب (Phrases to practise) · لا تتوفر عبارات التدرّب لهذا الدرس بعد. |

Notes: Western digits and the Western percent sign "%" are used everywhere (the app and web strings were normalised). "نتائج الاختبار مجانية دائمًا" ("Quiz results are always free") comes from the design reference (mobile-04); it is only true for as long as results are never paywalled: confirm the product claim before release.

## Phase 5: web pages (new strings, need native review)
| English | Arabic used |
|---|---|
| Main (navigation label) | التنقل الرئيسي |
| Menu | القائمة |
| Payment methods | طرق الدفع |
| Breadcrumb | مسار التصفح |
| Arabic accents | اللهجات العربية |
| Our tracks | مساراتنا |
| Learn, meet, ask. | تعلّم والتقِ واسأل. |
| For schools and embassies | للمدارس والسفارات |
| Arabic for your whole team. | العربية لفريقك بأكمله. |
| Tell us about your staff, students or families and we will help set up cohorts with a tutor for your group. | أخبرنا عن موظفيك أو طلابك أو عائلاتك، وسنساعدك في إعداد مجموعات مع معلم لفريقك. |
| Talk to us | تواصل معنا |
| Transparent pricing. | أسعار واضحة. |
| Each course has one fee, shown before you enroll. A VAT invoice is issued automatically. | لكل دورة رسم واحد يظهر قبل التسجيل، وتصدر فاتورة ضريبية تلقائيًا. |
| Create an account, pick a track and reserve your seat in the next cohort. | أنشئ حسابًا، واختر مسارًا، واحجز مقعدك في المجموعة القادمة. |
| Unread | غير مقروءة |
| Learner navigation | التنقل في التعلّم |
| Switch conversation | تبديل المحادثة |

Existing product wording kept on purpose: "Not correct" stays «غير صحيحة» in quizzes (feminine form agrees with «إجابة»; accepted by the glossary).

## Phase 4: flag-gated mobile shells (new strings, need native review)
The exact wording is in `mobile/src/i18n/ar.ts` under `ai`, `experts` and `kids`. None appear in the default build (flags are off).
- **AI tutor:** المدرّب الذكي · الردود من ذكاء اصطناعي وليست من شخص. (AI labelling, legally important: review first) · ذكاء اصطناعي · تلميح · أعد ببطء · ردّك · قل ردّك · وضوح {{percent}}% · unavailable title and body.
- **Experts:** جلسات الخبراء · لهجة · معلّمات فقط · معلّمون فقط · فردي · مجموعة صغيرة · موثّق · معلّمة · معلّم · احجز · عرض المواعيد · empty title and body · rating text.
- **Kids:** الأطفال · أهلاً! · هيا نلعب · مغامرة اليوم · العب · طابقها · قلها · العب مع فريق · ولي الأمر · الأصدقاء والمسابقات تحتاج إلى موافقة أحد الوالدين (consent text: review first) · coming-soon title and body.

## Phase 6 (part): web teacher view (new strings, need native review)
الصفوف (Classes) · لوحة المعلم · قائمة المعلم · عرض المعلم · ليس لديك صفوف بعد · learner counts (plural forms: لا يوجد متعلمون | متعلم واحد | متعلمان | :count متعلمين | :count متعلمًا) · كل الصفوف · المتعلمون المسجلون · النشطون هذا الأسبوع · من :count · متوسط التقدم · يحتاج إلى تذكير · لا نشاط منذ :days أيام · تقدم المتعلمين · لا يوجد متعلمون مسجلون في هذا الصف بعد. · المتعلم · الدروس المنجزة · آخر نشاط · الحالة · على المسار · يتباطأ · لا نشاط بعد.

## G1 speaking lesson (new strings, need native review)
- **Mobile** (`speaking` namespace in `mobile/src/i18n/ar.ts`): انطقها · مراجعة: {name} · استمع إليها بلهجة أخرى · {count} لهجات أخرى · لهجات أخرى · تعذّر تحميل هذه اللهجة. حاول مرة أخرى. · استمع · أبطئ · لا يوجد صوت بعد · الصوت قادم قريبًا · كلمة بكلمة · نصيحة اختيارية: · تخطَّ النصائح · العبارة التالية · إنهاء · الخطوة {current} من {total} · أغلق الدرس · لا توجد عبارات للتدرّب في هذا الدرس بعد · لم تُنشر عبارات لهذا الدرس. يمكنك قراءة الدرس وأداء الاختبار. · العودة إلى الدرس · تدرّب على العبارات · استمع إلى كل عبارة، وتابعها كلمة بكلمة، واختر لهجتك.
- **Web lesson section** (`lang/ar.json`): تدرّب على العبارات · استمع واقرأ · الخطوة :n من :m · راجعه :name · استمع بلهجة · لهجات أخرى · لم تُراجع هذه العبارة بهذه اللهجة بعد. المعروض: :accent. · استمع · أبطئ · لا يوجد تسجيل صوتي بعد · العبارة السابقة · العبارة التالية · كلمة بكلمة · معاني الكلمات راجعها المراجع. · نصيحة نحوية اختيارية · هذه النصيحة لا تمنع تقدمك أبداً. · تخطَّ النصائح
- **Web dev preview fixture** (not shipped to learners): the Arabic meaning, tip and word glosses in `PhrasePreviewController.php` are the engineer's own wording.
- **Admin panel** (`app/Filament/lang/ar.json`): العبارات · المعنى (بالإنجليزية) / (بالعربية) · نصيحة (بالإنجليزية) / (بالعربية) · النص العربي · النطق بالحروف اللاتينية · الصوت · شرح الكلمات · الكلمة · الشرح (بالإنجليزية) / (بالعربية) · مسودة · قيد المراجعة · منشورة · نشر · إلغاء النشر · أُلغي النشر · مؤهل المراجع (بالإنجليزية) / (بالعربية) · يمكن للمراجع فقط النشر. · مراجع المحتوى · تُحفظ اللهجات الجديدة كمسودات. ينشرها المراجع بإجراء النشر. · يمكنه نشر محتوى العبارات بصفته مراجعاً مؤهلاً. · تعديل المحتوى المراجَع يعيده إلى مسودة.

Wording notes for the reviewer: «انطقها» (Say it) and «راجعه :name» (Reviewed by) must agree in gender with the context; «لا يوجد تسجيل صوتي» (web) and «لا يوجد صوت» (mobile) mean the same thing: pick one.

## G2/G3 web account settings and Quran credits (new strings, need native review)
- **Learning settings (web Account page):** إعدادات التعلّم · عبارات للتدرّب عليها كل يوم. · بلا احتفالات أو عبارات تشجيع أو تذكيرات بالسلسلة. · أيام السماح · حافظ على سلسلتك عندما يفوتك يوم. تُستخدم تلقائيًا. · تفضيل المعلم · بلا تفضيل · معلمات · معلمون · أنت وحدك ترى هذا. (Daily goal and Quiet mode use the glossary words.)
- **Credits page (`/credits`):** حول المنصة والاعتمادات · نص القرآن · نص القرآن: مشروع تنزيل، tanzil.net (CC BY 3.0) · يُعرض نص القرآن كما نشره مشروع تنزيل تمامًا، ولا يُغيَّر أبدًا. · إشعار حقوق النشر من ملف بيانات تنزيل

## Web dashboard cards and phrase completion (new strings, need native review)
السلسلة · اليوم · يوم سماح · لا نشاط · قادم · استُخدم يوم سماح في :day، فسلسلتك بأمان. · استُخدمت أيام سماح في :days، فسلسلتك بأمان. · بقيت … عبارة (plural forms of "N phrases left") · اكتمل الهدف اليومي · إنهاء.
