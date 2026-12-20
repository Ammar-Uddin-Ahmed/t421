# Arabic glossary (shared by the web portal and the app)

The source of truth is `docs/design-v2/glossary.ar.json`. This table is generated from it (`node docs/design-v2/check-arabic-glossary.mjs --md`); do not edit the table by hand.

**How to use it**
- Before writing or changing an Arabic string for either app, look the English word up here. If it is listed, use exactly that Arabic (or an accepted form where the noun is feminine).
- To add or change a term, edit the JSON, regenerate this table, and run `node docs/design-v2/check-arabic-glossary.mjs`. The check compares `backend/lang/ar.json` and `mobile/src/i18n/ar.ts` with the glossary and scans both UI kits for avoided words. It exits with an error on any mismatch.
- Source "reference" = wording from the design reference. "decision" = chosen by the project owner. "new" = written for v2, **needs native-speaker review before release** (see `ARABIC_REVIEW.md`).

| English | Arabic | Accepted forms | Avoid | Source | Note |
|---|---|---|---|---|---|
| Home | الرئيسية |  |  | reference |  |
| Live | مباشر |  |  | reference |  |
| Speak | تحدّث |  |  | reference |  |
| Ranks | الترتيب |  |  | reference |  |
| Me | أنا |  |  | reference | Tab label. On a podium or list, "You" is أنت. |
| Continue | تابع |  |  | reference |  |
| Level | المستوى |  |  | reference |  |
| Daily goal | الهدف اليومي |  |  | reference |  |
| Your path | مسارك |  |  | reference |  |
| Unit | الوحدة |  |  | reference |  |
| Step | الخطوة |  |  | reference |  |
| Complete | مكتمل |  |  | reference |  |
| Now | الآن |  |  | reference |  |
| Locked | مقفل |  | مغلق | decision | Decision 4 Dec 2026: مقفل is more precise for a locked unit; مغلق means "closed". The reference used مغلق and was updated. |
| Correct | صحيح | صحيحة |  | new | Use the feminine صحيحة when the noun is feminine (for example إجابة صحيحة). |
| Incorrect | غير صحيح | غير صحيحة | خطأ | decision | Decision 4 Dec 2026: pairs with صحيح and is gentler for children. Use غير صحيحة when the noun is feminine (إجابة غير صحيحة). Do not use خطأ for a quiz answer; خطأ is still right for a system error ("Something went wrong"). |
| Grace day | يوم سماح |  |  | new | A day the streak is kept safe without activity. Shown as "Grace" in the streak week. |
| Streak | السلسلة |  |  | new | A count reads "12 يومًا متتاليًا" (12 days in a row). |
| Points | نقاط |  |  | new |  |
| Top | الأول |  |  | new | Podium label for first place. |
| You | أنت |  |  | new |  |
| Today | اليوم |  |  | new |  |
| Done | تم |  |  | new |  |
| Upcoming | قادم | القادمة, قادمة, القادم |  | new | Agrees with the noun it describes (الحصص القادمة for classes). |
| Class | الصف |  |  | new |  |
| Friends | الأصدقاء |  |  | new |  |
| School | المدرسة |  |  | new |  |
| Quiet mode | الوضع الهادئ |  |  | new |  |
| Back | رجوع |  |  | new |  |
| Search | بحث |  |  | new |  |
| Name | الاسم |  |  | new |  |
| Email | البريد الإلكتروني |  |  | new |  |
| Notifications | التنبيهات |  |  | new |  |
| Daily reminder | تذكير يومي |  |  | new |  |
| Students | الطلاب |  |  | new |  |
| Average | المتوسط |  |  | new |  |
| This week | هذا الأسبوع |  |  | new |  |
