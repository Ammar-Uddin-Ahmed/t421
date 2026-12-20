# Landing page copy changes (decision 9)

The landing page (`backend/resources/views/home.blade.php`) was rebuilt to the v2 design. Pricing shows real course fees, there is no Free/Plus plan, and no claim is made that is not true today. Every change to existing copy, before to after:

| Before | After | Why |
|---|---|---|
| Hero product preview: "Live now", "Week 4 · Business Arabic", "Meetings: agreeing & disagreeing politely", "Omar Al-Harbi", "Join class", and a "Your progress 68%" ring | Removed. The Quran verse card stays exactly as it was inside a star-pattern panel | These were invented sample content shown as if real |
| "Create a free account, pick a track and reserve your seat in the next cohort." | "Create an account, pick a track and reserve your seat in the next cohort." | No "free" claim unless it is true |
| (none) | "Our tracks" label above "Two tracks. Two clear goals." | New section label |
| (none) | "Learn, meet, ask." heading above How Lisan works (the three step texts are unchanged) | New section heading |
| Audience section (Working professionals, Children in Arabic institutes, Learners worldwide) | Kept (restyled) | Nothing existing is dropped |
| (none) | "Arabic accents": chips read from the real `dialects` table (nothing renders if there are none) | New, from design web-1 |
| (none) | "For schools and embassies": "Arabic for your whole team." / "Tell us about your staff, students or families and we will help set up cohorts with a tutor for your group." with a "Talk to us" mailto to the support address | New, plain copy, no invented numbers |
| (none) | "Transparent pricing." / "Each course has one fee, shown before you enroll. A VAT invoice is issued automatically." with "from SAR x" per track from the real prices | Replaces the design's Free/Plus plans |

Left out of the design on purpose, because it is not true or not built: Free / Plus plans and "always free"/"free to start"/"free core" claims, "results never paywalled", "native-speaker audio", the AI roleplay tutor, hands-free audio, offline packs, and the sample statistics (128 learners, level A2, 34 certificates).

Taglines kept: "Speak it. Understand it." and «تكلّمها… وافهمها».

Open: the accent chips are labels only (no page filters by accent yet); the schools/embassies "Talk to us" button is a mailto until there is a contact form.
