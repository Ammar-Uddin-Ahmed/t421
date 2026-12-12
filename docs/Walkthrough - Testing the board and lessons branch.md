# Testing the board and lessons branch yourself

This guide covers the branch `wave2/board-and-lessons`, which lives in the folder `c:\laragon\www\t421-board`. Lisan is two apps, Lisan Pro (Arabic) and Lisan Quran, each with a website and a mobile app. That makes 2 websites and 2 mobile apps, and every check below says which ones it applies to.

This folder has its own database, `t421_board`, so testing here cannot affect the data in `c:\laragon\www\t421`.

All demo accounts use the password `password`.

| Account | Use it for |
|---|---|
| student@lisan.test | Learner (already enrolled in 2 courses) |
| imran@lisan.test, amina@lisan.test, david@lisan.test, fatima@lisan.test | Other learners |
| tutor.omar@lisan.test, tutor.aisha@lisan.test, tutor.yusuf@lisan.test | Tutor portal (`/tutor`) |
| admin@lisan.test | Admin panel (`/admin`) |

## 1. One-time setup

The database already exists and `backend\.env` already points to it. Run this once, and again whenever you want clean demo data:

```
cd c:\laragon\www\t421-board\backend
php artisan migrate:fresh --seed
php artisan lisan:seed-lesson-demo --fresh-videos
php artisan lisan:seed-lesson-player-demo
npm run build
```

The second command takes about 15 minutes. It makes the DEMO videos. You can skip it if you don't need to test the lesson player.

## 2. Start it

Both folders use the same ports, so stop the servers you run from `c:\laragon\www\t421` (ports 8421, 8422 and Metro on 8081) first.

**Websites.** Run each in its own terminal:

```
cd c:\laragon\www\t421-board\backend
php artisan serve --host=0.0.0.0 --port=8421
```

```
cd c:\laragon\www\t421-board\backend
php artisan serve --host=0.0.0.0 --port=8422
```

- Lisan Pro: http://127.0.0.1:8421
- Lisan Quran: http://127.0.0.1:8422
- Admin panel: `/admin`. Scholar portal: `/scholar`. Tutor portal: `/tutor`.

**Mobile apps.** Plug in the phone, then run one of these:

```
cd c:\laragon\www\t421-board\mobile
npm run phone:pro
```

```
cd c:\laragon\www\t421-board\mobile
npm run phone:quran
```

## 3. Staff sign-in needs an authenticator app

The admin, scholar and tutor portals ask you to set up an authenticator app (such as Google Authenticator or Microsoft Authenticator) on your first sign-in. This is decision D-2. Scan the QR code shown on the page, then enter the 6-digit code. This only has to be done once per account, and again after each `migrate:fresh`.

## 4. Turn features on (this computer only)

Every new feature is off by default. Turn on only the one you are testing, from `t421-board\backend`:

```
php artisan lisan:flag scholarships --on --reason="Local testing on my computer"
php artisan lisan:flag urdu --on --reason="Local testing on my computer"
php artisan lisan:flag religious_content --on --reason="Local testing on my computer"
php artisan lisan:flag scholar_questions --on --reason="Local testing on my computer"
php artisan lisan:flag parent_registration --on --reason="Local testing on my computer"
```

- To list all flags: `php artisan lisan:flag`
- To turn one off again, use `--off` instead of `--on`.
- Every change is recorded in Admin → Feature flag audits.
- The mobile apps pick up a change after you close and reopen them.

## 5. What to check

For each item, first check it with the flag **off**: the feature should be missing everywhere, and its address should give "not found". Then turn the flag on and run the steps.

### Scholarships, free courses and plans (F-098): flag `scholarships`

Applies to both websites and both apps.

1. As a learner, open a paid course, for example http://127.0.0.1:8421/courses/business-arabic-foundations. Under the price you should see "Is the fee hard for you? Ask for a scholarship". You won't see it if you are signed out, signed in as a child, or on a free course.
2. Open the link, write a reason and send it. The page should show the request as waiting. You can withdraw it.
3. As admin, open Admin → Finance → Scholarships, choose "Award" and enter a percentage, for example 50.
4. As the learner, open the course again: it should say "50% scholarship awarded". Enrol: the checkout should show the course fee, the scholarship discount, VAT on the reduced amount, and the total.
5. Award 100%: enrolling should finish straight away without payment, and no invoice should be issued (D-19).
6. Free course: in Admin → Courses, set a course's price to 0. The course page should show "Free", and enrolling should work without payment.
7. Plans: in Admin → Plans you should see individual, family and school plans with no price. A plan cannot be made active until it has a price (D-20).
8. In the app: the course screen shows the same link, a scholarship screen, and the discount lines at checkout.

### Urdu (F-043): flag `urdu`

Applies to both websites and both apps.

1. With the flag off, there should be no Urdu link, and http://127.0.0.1:8421/lang/ur should show "not found".
2. With the flag on, the header gains "اردو". The site should switch to Urdu, right to left, with a DRAFT banner at the top.
3. Account settings: the language list shows "اردو (DRAFT)".
4. App: Profile → Language shows Urdu with a DRAFT label and a note. Turn the flag off again and reopen the app: it should fall back to English.

### Accessibility (F-095)

No flag. Applies to both websites and both apps.

1. On any website page, press Tab once. A "Skip to main content" link should appear.
2. The footer links to the Accessibility statement (`/accessibility`), in English and Arabic.
3. In Windows, turn on Settings → Accessibility → Visual effects → Animation effects off. The page animations should stop.
4. App: on a phone, turn on TalkBack (Android) or VoiceOver (iPhone). Course cards, lesson rows and the "Transcript" button should be read out with their visible text.
5. App: raise the phone's font size to the largest setting. Text should grow without overlapping (capped at 110% for now, see D-16).

### Lesson player (F-105)

Lisan Pro only, website and app. Needs the setup commands from section 1.

1. Sign in as student@lisan.test, open My learning, then a lesson in a Lisan Pro course.
2. Check:
   - the video plays;
   - chapters jump to the right place;
   - captions can be switched between English and Arabic (marked DRAFT);
   - the speed control works;
   - "Transcript" opens the text;
   - the vocabulary list appears under the video.
3. Every demo item is marked DEMO.

### Teacher registry and ratings (F-062)

Applies to both websites and both apps.

1. As admin, in Admin → Teachers, open a tutor. Record a credential check with an expiry date and mark the tutor verified.
2. As a learner enrolled in that tutor's group, the course page in My learning shows "Verified teacher" and lets you rate the tutor 1 to 5 stars.
3. Set the credential's expiry date in the past, then run `php artisan lisan:check-teacher-credentials`. The tutor should lose the "Verified" badge.

### Board tooling: scholars, review, reports, ask a scholar (F-094 and related)

Applies to both websites and both apps. Flags: `religious_content`, `scholar_questions`.

The religious content library is empty on purpose: it is only loaded from licensed sources. What you are testing here is the process around it, not the content.

1. As admin, open Admin → Scholar profiles and choose "Register an appointed scholar". Pick an existing account (for example david@lisan.test), record the identity and qualification check, and mark it verified.
2. Sign in at `/scholar` as that account (it needs an authenticator, see section 3). You should see the Review queue, Questions and Content reports.
3. As admin, add a test item in Admin → Content items, clearly marked TEST, and send it for review. It should appear in the scholar's Review queue. Approve it, or send it back with a note. Board resolutions in Admin record the decision.
4. As a learner, open the approved item (`/content/...`) and use "Report an error". The report should appear in the scholar's Content reports.
5. As a learner, open http://127.0.0.1:8421/ask-a-scholar, ask a question, and check that it appears in Scholar → Questions. Children cannot open this page.

### Children

There is no child account in the demo data. To make one:

1. Turn on `parent_registration`.
2. Register a new account as a parent.
3. On the parent page, add a child and give consent.
4. Sign in as the child (website or app). Check that you see:
   - no scholarship link;
   - no Ask a scholar;
   - no Urdu warning about missing content;
   - no ads or tracking.

Child flags such as `chat_for_minors` and `kids_mode` stay off unless you are testing them on purpose.

## 6. Features from the main folder

Offline packs (F-096), the AI tutor, speech, Quran study, Draft with AI and kids mode are on the other branch, `wave2/lms`, in `c:\laragon\www\t421`. Test those from that folder with its own guide, `docs\Walkthrough - Testing as a Learner.md`.

Some items were built on both branches (see D-21). Their behaviour differs:
- Urdu is on by default on `wave2/lms`;
- here, Urdu is behind a flag and marked DRAFT.

## 7. Go back to the main folder

1. Stop the two `php artisan serve` terminals and Metro.
2. Start the servers again from `c:\laragon\www\t421` as usual.

The two folders use different databases, so nothing needs resetting.
