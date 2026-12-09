# 34 - Live video sessions: fix design (draft for owner agreement, 2026-12-09)

**Status:** design only. No code has been changed. **Owner confirmed the join-flow design in writing on 2026-12-09** (sections 1, 3, 4, 6: single-use expiring links, lobby, guardian-controlled sessions, no personal data in the link, acceptance tests). **Provider choice is NOT confirmed:** leading candidate 8x8 JaaS, fallback Whereby, pending written answers (draft questions in file 36, not sent). Phase 1 is unblocked because its slice contains no video. **Release gate:** no live-session feature ships until a provider is chosen and its DPA is reviewed by counsel (plan 20 s12).
**Applies to:** both apps on all four surfaces (Quran web and mobile, Arabic web and mobile). Live sessions are one shared feature.
**Problem (facts from file 33 s4 and the code, re-read 2026-12-09):** rooms are on the public `meet.jit.si` (`backend/config/lisan.php:77-80`). The room name is `Lisan-<CourseSlug>-<sessionId>-<6 random characters>` (`LiveSessionService.php:118`), so only 6 characters are secret. The host and learner links are the same URL (`:120`). There is no lobby, password or token. The pre-join screen is switched off, and the learner's full name and locale are put in the link (`:106-112`). Once someone has the link, it keeps working after the session ends.

## 1. Required outcomes

| # | Outcome | How we will know |
|---|---|---|
| 1 | Only invited, signed-in people can enter a room | A copied or forwarded link does not let anyone in |
| 2 | Links are single-use and expire | A second use of the same link fails; a link older than its lifetime fails |
| 3 | A lobby: the verified host admits each participant | Learners wait until admitted; nobody becomes moderator by arriving first |
| 4 | No personal data in any link | Links carry no name, email, locale, course slug or sequential id |
| 5 | Guardians control children's sessions | A child under the consent age can join only if a guardian has enabled it; guardians can see the schedule and observe |
| 6 | Host and learner rights differ | Only the session's verified tutor (or an admin) gets moderator rights |
| 7 | Rooms close with the session | After the scheduled end (plus a short grace period) or when the tutor ends it, nobody can enter |

## 2. Hosting: contracted provider first, self-hosting later only if needed

**Owner decision (2026-12-09):** choose a contracted provider first. Self-host later only if volume or data-residency rules require it. **Provider status (owner, 2026-12-09): leading candidate 8x8 JaaS, fallback Whereby, pending written answers.** Not a final choice. Daily and LiveKit Cloud stay in the table as reference only. The questions to put to 8x8 and Whereby are drafted in file 36 and have not been sent.

**How the comparison was made:** public provider pages and docs read on 2026-12-09. No provider was contacted, no account was opened, nothing was signed. Tags: **Confirmed** = stated on the provider's own page; **Partial** = search summary, old page or page not opened in full; **Not found** = not found on the pages read (this does not prove the feature is missing). Prices are **unverified** unless marked "provider page" with a date; none was quoted to us. Markets are those listed in file 13 s4 (KSA, UAE, EU/UK, US, Malaysia, Indonesia, Pakistan, India). Our first markets are not decided (file 00, open item 3).

### 2.1 Requirements check (section 1 and 3 outcomes)

| Requirement | 8x8 JaaS (hosted Jitsi) | Daily | LiveKit Cloud | Whereby Embedded |
|---|---|---|---|---|
| Access-controlled rooms with server-signed tokens | Confirmed: JWT with `room`, `exp`, `nbf`, moderator flag | Confirmed: private rooms need a meeting token (default room privacy is public, so we must set private) | Confirmed: JWT access token with room-join and admin grants | Partial: API-created rooms with separate host URL; no signed token documented, so access control rests on the room URL |
| Short-expiry join (single-use is done by our own ticket, s3) | Confirmed `exp`/`nbf`; single-use Not found | Confirmed `exp` and `eject_at_token_exp`; single-use Not found | Confirmed token TTL (docs advise 10 min or less); single-use Not found | Room expiry only (an hour after `endDate`); one-time links Not found |
| Lobby / waiting room, host admits | Confirmed: lobby enabled through a provisioning webhook | Partial: `enable_knocking` and an owner "grant access" call; docs not opened in full | Not found as a built-in feature; would have to be built with participant permissions (our inference) | Confirmed: locked room, visitors knock, host lets in, holds or rejects |
| Recording off by default | Not found (recording is moderator-started and billed per minute, default not stated) | Not found | Confirmed opt-in: recording "must be started explicitly" (auto-recording is a room setting we would not set) | Not found (default trigger not stated; auto-start is an option) |
| Signed data-processing agreement (DPA) | Not found for JaaS; a general 8x8 DPA exists (not opened); how to obtain Not found | Partial: DPA page exists (EU SCCs, UK addendum); how it is signed Not found | Confirmed: DPA is incorporated by ToS (click-through); a separately signed enterprise DPA is Partial | Confirmed: DPA published, effective on account creation; countersigned copy Not found |

### 2.2 Data, markets, price, embedding

| | 8x8 JaaS | Daily | LiveKit Cloud | Whereby Embedded |
|---|---|---|---|---|
| Where data is stored | Rooms use the data centre closest to the first participant; can be pinned (Frankfurt and Ashburn named). Where metadata and recordings are stored: Not found. 8x8 general sub-processors include AWS and Oracle in several regions (Partial) | Sub-processors listed in the USA (page "last updated September 1, 2026"); security page says AWS "around the world"; region choice and recording location Not found | Data region chosen at project creation, cannot be changed (US default; EU Frankfurt per a search summary). Pinning of signalling and media is Scale plan or higher and enabled by LiveKit. Recordings go to our own bucket | Account data in Ireland (EU), media "never persisted"; recordings to our own S3 bucket or Whereby storage; selectable region Not found; live-media routing Not found |
| Markets we plan (KSA, UAE, EU/UK, US, MY, ID, PK, IN) | Not found: no country or children's-data statement in the FAQ; terms not read | Not found for all eight. Terms: customer 18+, no sanctions or territory clause stated; children as end users not addressed | Not found for all eight. Terms exclude sanctioned persons; customer 18+; children as end users not addressed | Not found for all eight. Embedded terms (Oct 2024) say "worldwide" licence, silent on children; limited to commercial use |
| Price model | Per monthly active user. FAQ (undated): $0.99 per extra MAU, recording $0.01 per minute. Plan prices (e.g. $99, $499 a month) are **unverified**, from a third-party copy of an older page | Provider page (undated): 10,000 free minutes a month, then $0.004 per participant-minute (audio-only $0.00099); recording $0.01349 per recorded minute | Provider page (undated): Build $0, Ship from $50 a month, Scale from $500 a month; WebRTC minutes $0.0005 (Ship) or $0.0004 (Scale) beyond the included amount; region pinning needs Scale | Provider page dated Dec 7, 2026: Explore $0 (2,000 minutes, 30-minute meetings); Build $10.99 a month incl. 2,000 minutes, then $0.0042 per minute; Enterprise custom |
| Embeddable in our web page and Expo app | Web: iframe (Confirmed). Mobile: Jitsi mobile SDKs, a React Native SDK exists but was not verified here. Today's Jitsi embed already works the same way | Web: yes (prebuilt iframe not opened). Mobile: `react-native-daily-js`; **needs an Expo dev build, not Expo Go** (Partial) | Web: yes (not opened). Mobile: `@livekit/react-native`; **needs an Expo dev build, not Expo Go** (Confirmed) | Web: web component (Confirmed). Mobile: WebView wrapper only, no native media SDK; Expo needs camera and audio permission packages (Partial) |
| Exit path to self-hosting | **Strongest.** 8x8 states self-hosted Jitsi is possible without 8x8 support. We stay on Jitsi clients; only token format and domain change. Claim compatibility with self-hosted token auth: Not found, must be tested | **None offered** (Not found). Leaving means replacing the SDKs and rebuilding tokens, lobby and recording (our inference) | **Strong.** Server is Apache-2.0, single binary, Docker or Kubernetes; needs TURN, TLS and open UDP ports. Same client SDKs and token format after the move: Not confirmed | **None offered** (Not found). Leaving means replacing the embed and room API calls; recordings in our own bucket stay portable (our inference) |

### 2.3 What this shows (for the owner; no choice made)

1. **No provider is proven to meet every outcome on the pages read.** Single-use links, a default-off recording statement and a signed DPA are missing or unclear everywhere. The single-use ticket in section 3 is built by us, so it does not depend on the provider.
2. **Lobby is confirmed for JaaS and Whereby, partly for Daily, and must be built for LiveKit.**
3. **Exit path:** JaaS and LiveKit have a documented route to self-hosting. Daily and Whereby do not.
4. **Mobile effect:** the mobile apps run in Expo Go today. Daily and LiveKit need a custom development build, which changes the build and release process. JaaS (Jitsi) and Whereby can stay on a web view.
5. **Children and markets:** no provider page states that children are allowed as end users or that our markets are supported. This is for counsel and for written answers from the provider, after the owner approves any contact.
6. **Before any contract:** the provider's DPA, sub-processor list and terms go to counsel (see file 00, open item 6). Ask the provider in writing about: data location per market, recording default, child end users, and whether the DPA is countersigned.

### 2.4 Exit path to self-hosting later

Triggers to revisit: sustained volume where the per-minute or per-user price exceeds the estimated cost of running servers (file 15 has no figure yet), or a market or school customer that requires in-country media processing.

1. **Keep our own layer provider-neutral now.** The join ticket, room records, guardian rules, lobby decisions and end-of-session logic live in our backend (section 3). Only two small adapters talk to the provider: "create room and mint token" and "end room". The apps open whatever embed URL or token the adapter returns.
2. **Do not store provider-specific data in our tables** except an opaque room reference. Recordings, if ever enabled, go to storage we control, so they do not move.
3. **Migration steps:** stand up the self-hosted stack in the required region (Jitsi or LiveKit server, TURN, TLS, monitoring); write the third adapter; run both in parallel for a pilot cohort; switch by market; then end the contract and delete our data at the provider under the DPA.
4. **Effort by provider (inference):** JaaS to self-hosted Jitsi and LiveKit Cloud to self-hosted LiveKit keep the client code largely as it is. Daily or Whereby to self-hosted means a new client SDK in web and mobile.



## 3. Join flow (same for any provider)

1. The learner taps **Join** in the app or on the web. The platform checks, on the server:
   - the user is signed in and is the session's tutor, an admin, or a learner enrolled in the cohort;
   - the session is joinable (10 minutes before start until the scheduled end, or while live);
   - for a child account: a guardian link and guardian consent exist, and the guardian has **enabled live sessions** for that child (and, for 1:1 sessions with an adult, a guardian observer is set up, see section 4).
2. The server creates a **join ticket**: a random 128-bit value with a lifetime of about 2 minutes, stored server-side against the user and session. It is marked used on first redemption. The link is `/live/enter/{ticket}`: no name, no course, no id.
3. Redeeming the ticket (signed-in session required, same user) gives a **short-lived room token** from the video service. It holds the room, role (moderator only for the tutor or admin), display name and expiry (no later than the scheduled end plus grace). The display name goes **inside the signed token, never in the URL**. For children it is the first name only, or a pseudonym the guardian chose.
4. The video opens embedded in our app or page (Jitsi iframe or provider SDK), with the **pre-join screen on** (camera, microphone and name check) and the **lobby on**. The tutor admits each learner.
5. **Room names** are random (128-bit), not derived from the course slug or session id, and are kept only on the server. Learners never see a reusable room URL.
6. **End of session:** when the tutor ends it, or at scheduled end plus grace, the server marks the session ended, refuses new tickets and  calls the provider's end-room API (or closes the room, if self-hosted). Tokens already issued expire by their own expiry time.
7. **Host and learner URLs are separate.** The stored `join_url`/`host_url` pair is replaced by server-side room records; staff forms no longer show a public room link.

## 4. Guardian-controlled sessions (children)

| Rule | Detail |
|---|---|
| Off by default for children | Live sessions are disabled for a child account until a guardian turns them on, per child |
| Consent | Uses the guardian-child link and versioned consent from the Phase 1 slice (files 30, 31). No guardian link means no live sessions |
| Schedule visibility | The guardian sees every upcoming session, the tutor's name and verified status, and gets a notice before each session |
| Observer seat | The guardian can join as an observer (view-only token, no moderator rights) |
| 1:1 sessions with an adult | Not allowed for children unless a guardian observer is present or the guardian has explicitly accepted a recorded session (recording rules below); class sessions need a roster and a verified tutor |
| Camera and chat | Child camera off by default, guardian can allow it; in-room private chat and screen share off for children |
| Reporting | In-room report button for learners and guardians; the tutor can remove a participant; incidents logged for review |

## 5. Recording and data

- Recording is **off by default**. If it is turned on: guardian consent for each child, a visible recording notice, storage only on approved hosts, a retention limit and a deletion process (file 13 s5). The free-text `recording_url` field gets an allow-list of approved hosts (08 O-20).
- No provider analytics or third-party trackers in child sessions. A subprocessor list is published.
- Attendance keeps join and leave times only. Logs never contain room tokens.

## 6. Acceptance tests (to write when building; none exist today)

1. A forwarded join link fails for another user and on its second use.
2. A ticket older than its lifetime fails; a room token after the scheduled end plus grace fails.
3. A learner token has no moderator rights; the first learner to arrive cannot admit others.
4. No generated URL contains the user's name, email, locale, course slug or session id (checked by a test over all join responses).
5. A child account without a guardian-enabled setting gets 403 from the join endpoint.
6. After the tutor ends a session, no new ticket is issued and the room is closed.
7. A recording link on a host not on the allow-list is rejected.

## 7. Code that will change (for planning; nothing changed now)

`backend/config/lisan.php` (live provider settings), `app/Services/LiveSessionService.php` (`provisionRoom`, `joinUrlFor`), `app/Http/Controllers/Api/V1/LiveSessionController.php` and `Web/LearnController.php` (`join`), `app/Models/LiveSession.php` and its migration (`join_url`, `host_url`, `room_name`), both Filament `LiveSessionResource` forms, `mobile/src/hooks/useJoinSession.ts`, and the tests `LearningApiTest` (`live_session_join_window` currently asserts a `meet.jit.si` URL) and `TutorPanelTest`.

## 8. Decisions needed from the owner

1. **Open:** final provider. Leading candidate 8x8 JaaS, fallback Whereby, pending written answers (file 36) and counsel review of the DPA. Self-hosting is a later option only (section 2.4). Join-flow design: **confirmed 2026-12-09.**
2. The age below which a child needs guardian-enabled sessions in each launch market (counsel; file 13).
3. Whether 1:1 adult-child sessions are allowed at all in the first release.

## 9. Quickest safe step today (only if real children use live sessions now; nothing changed by me)

*Owner note 2026-12-09: whether real children use live sessions today is not known. The owner treats it as yes and applies this checklist themselves.*

The repo has no on/off switch for live sessions. The quickest safe step uses what already exists:

1. **Cancel every scheduled or live session.** `LiveSession::isJoinable()` returns false for `cancelled` (`app/Models/LiveSession.php`, `isJoinable`), so learners can no longer get a link from the app or the web. Where:
   - Admin panel `/admin` > Live sessions > edit > **Status = Cancelled** (`app/Filament/Resources/LiveSessions/LiveSessionResource.php:100`); or the tutor panel's **Cancel** action (`app/Filament/Tutor/Resources/LiveSessions/LiveSessionResource.php:165-172`).
   - The same in one database statement (run by you or your operator, not by me): `UPDATE live_sessions SET status = 'cancelled' WHERE status IN ('scheduled', 'live');`
2. **Stop new public rooms.** In `backend/.env` set `LIVE_PROVIDER=external`, then run `php artisan config:clear`. New sessions get no `meet.jit.si` room. Side effect: their join link is empty, so cancel them too or don't generate new ones.
3. **Limits of this step:** links already handed out still work on `meet.jit.si`, and our app cannot revoke them. Tutors should stop using those rooms, and anyone who already has a link can still enter until nobody is in the room. The session's own tutor can still fetch the link (`LiveSessionController::join` skips the window check for the tutor). That is acceptable only because tutors are adults on staff.

## Change log
- 2026-12-09: first draft, written on the owner's instruction (backlog approval condition).
- 2026-12-09: section 2 rewritten on the owner's decision (contracted provider first). Added a four-provider comparison (8x8 JaaS, Daily, LiveKit Cloud, Whereby Embedded) from public pages only, and the exit path to self-hosting. No provider contacted.
- 2026-12-09: owner confirmed the join-flow design; provider recorded as leading candidate 8x8 JaaS, fallback Whereby, pending written answers; live-session release gate added (plan 20 s12); provider questions drafted in file 36 (not sent).
