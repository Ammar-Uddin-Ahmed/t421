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
