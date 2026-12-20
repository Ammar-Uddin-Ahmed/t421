# 27 - Licence request drafts (P0-15) - FOR APPROVAL

DRAFT - NOT SENT - needs owner approval. Nothing here has been sent, submitted or signed up for. Date seen: 2026-12-09. Status: Verified / Partially verified / Unverified.

## A. Candidate sources and published terms

| Need | Candidate | Published terms found | Commercial status | Status |
|---|---|---|---|---|
| Slice text | Tanzil (https://tanzil.net/docs/text_license) | "Permission is granted to copy and distribute verbatim copies of this text, but CHANGING IT IS NOT ALLOWED." "This Quran text can be used in any website or application, provided that its source (Tanzil Project) is clearly indicated, and a link is made to tanzil.net..." Notice must be included in verbatim copies. CC BY 3.0 | "any website or application"; no commercial bar stated | Verified |
| Madinah Mushaf text/fonts | KFGQPC | Fetches of the copyright, developer and fonts pages: 404 or redirect to home (see file 06 update). ScanCode LicenseDB lists a proprietary notice: font is property of the Complex, "may not be reproduced, modified without the express written approval" (https://scancode-licensedb.aboutcode.org/kfgqpc-uthmanic-script-hafs.LICENSE). Third-party font sites call it freeware non-commercial, auto-generated and unreliable | Unknown; treat as restricted | Partially verified (secondary) |
| Translations | QuranEnc (https://quranenc.com/en/home/about) | Re-publish conditions: "No modification, addition, or deletion of the content."; refer to publisher and QuranEnc.com; give version number; keep transcript info; notify of notes; update to latest version; no inappropriate ads | Commercial use not addressed. Languages listed: English (Rowwad, Noor, Hilali-Khan), Urdu (Junagarhi, Al-Salafi), Indonesian (Ministry of Religious Affairs and others), Turkish (Rowwad and others) | Verified (terms page); commercial Unverified |
| Translations | QUL (https://qul.tarteel.ai/faq, /resources/translation) | FAQ: "Yes, you can use QUL data in commercial projects. However, please review the licensing terms for each resource." Resources "vary in their copyright status". Catalogue: English 24, Urdu 9, Indonesian 4, Turkish 6; per-resource licence not shown on list page | Allowed per FAQ, per-resource check | Partially verified |
| Translations | Quran Foundation API | Developer terms (file 26): commercial app allowed; no ML/eval/training; 1-week cache | Allowed, with limits | Verified |
| Translations | Tanzil translations | Not read | Unknown | Unverified |
| Tafsir | QUL tafsir (https://qul.tarteel.ai/resources/tafsir) | 108 tafsirs; no per-item publisher or licence on list; "Free for anyone building for the Quran." | Per-resource | Partially verified |
| Tafsir | Quran Foundation API | As above | Allowed, limits | Verified |
| Tafsir | tafsir.app (Al-Baheth Al-Qurani) | No licence on page; about/help pages not read | Unknown | Unverified |
| Audio | QUL recitations (https://qul.tarteel.ai/resources/recitation) | 133 recitations, JSON/SQLite with segment data; no licence shown on list | Per-resource | Partially verified |
| Audio | Quran Foundation API | Offline audio download for users allowed; credit QF and reciter | Allowed, limits | Verified |
| Audio | EveryAyah (https://everyayah.com/) | No licence or terms text on the page | Unknown | Unverified |

## B. Tanzil: compliance checklist and need for a message

No message needed to use the text: the licence grants use in "any website or application". Checklist:
1. Keep the text verbatim (no diacritic stripping or normalisation of stored/displayed text; use separate derived search fields).
2. Show source "Tanzil Project" plus a link to tanzil.net in the app (config credit_line already does).
3. Include the copyright notice in files that contain a substantial portion of the text (import file, any export or bundle).
4. Do not redistribute modified copies; our API serving the verbatim text is verbatim, but confirm with the owner.
5. Record the downloaded version and date.
Optional message only if the owner wants confirmation of offline bundling in a paid app; not required.

## C. Drafts

### C1. King Fahd Complex (KFGQPC)

DRAFT - NOT SENT - needs owner approval

Subject: Permission to use the Madinah Mushaf text and Uthmanic font in an educational app

Dear Sir or Madam,

We are the project team building Quran and Arabic learning apps for web and mobile. We would like to display the Hafs Madinah Mushaf text (and the KFGQPC Uthmanic Script font) unmodified inside a paid educational app that includes use by children. We could not find the current terms on your website. Could you please tell us:
1. Is this use allowed, and under what licence?
2. Is commercial use (paid subscription) permitted?
3. May the text and font be bundled for offline use in the app?
4. What attribution wording do you require?
5. What is the term of the permission, and are there fees?
6. Is there an official data source and version we should use?
We make no commitment by this message. Thank you.

### C2. Quran Foundation (send only if the owner approves; only if a feature needs it)

DRAFT - NOT SENT - needs owner approval

Subject: Clarification of developer terms on machine-learning use

Dear team,

We are the project team building Quran learning apps. Your developer terms (last updated 2026-11-20) prohibit using content to "train, fine-tune, evaluate, or otherwise develop" ML models and say no exceptions are granted, while the Connected Apps page says not to train on restricted content "without written permission". Could you clarify:
1. Does a runtime comparison of a learner's recitation against API text (no training) fall inside the prohibition?
2. Is an in-app retrieval index of API tafsir refreshed via Content Sync acceptable?
3. Is any written permission route available for quality evaluation of an AI feature?
4. Are children's apps allowed under the terms?
5. Is there any fee or term beyond the published terms?
No commitment is made by this message.

### C3. Translation candidates (QuranEnc, QUL per-resource publishers; also Tanzil translations if chosen)

DRAFT - NOT SENT - needs owner approval

Subject: Licence question for use of the [translation name, language] translation

Dear team,

We are the project team building Quran learning apps. We plan to show the [translation name] ([English / Urdu / Indonesian / Turkish]) translation unmodified beside the Arabic text in a paid educational app, including children. Your terms require [no modification, attribution, version number, updates]. Could you confirm:
1. Is commercial use in a paid app allowed?
2. Is offline caching of the text in the app allowed?
3. What attribution wording do you require?
4. What is the term, and are there fees?
5. May the text be used for retrieval (search) inside the app, and for measuring answer quality of an AI feature?
No commitment is made by this message.

### C4. Tafsir candidates (QUL tafsir items, tafsir.app)

DRAFT - NOT SENT - needs owner approval

Subject: Licence question for use of [tafsir name, edition, editor]

Dear team,

We are the project team building Quran learning apps. We plan to show excerpts of [tafsir, edition] in a paid educational app, including children. Please tell us:
1. Who holds the rights to this edition and what licence applies?
2. Is commercial use allowed?
3. Is offline caching allowed?
4. What attribution is required?
5. May excerpts be indexed for in-app retrieval?
6. Term and fees?
No commitment is made by this message.

### C5. Recitation audio candidates (QUL recitation items, EveryAyah, reciter or publisher)

DRAFT - NOT SENT - needs owner approval

Subject: Licence question for recitation audio by [reciter]

Dear team,

We are the project team building Quran learning apps. We plan to play recordings of [reciter, riwaya] in a paid educational app, including children, with word-level timing if available. Please tell us:
1. Who holds the rights to these recordings and under what licence are they offered?
2. Is commercial use allowed?
3. Is offline download by users allowed?
4. What credit wording is required?
5. May the recordings be used as a reference for scoring a learner's recitation (no model training)?
6. Term and fees?
No commitment is made by this message.

## D. Notes

- Choose specific translations and tafsir editions first; fill the bracketed names, then check each resource's own page before asking.
- No payment or fee offer appears in any draft.
