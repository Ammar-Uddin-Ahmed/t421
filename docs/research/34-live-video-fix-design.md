# 34 - Live video sessions: fix design (draft for owner agreement, 2026-12-09)

**Status:** design only. No code has been changed. Phase 1 does not start until the owner agrees this design (owner decision, 2026-12-09).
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

## 2. Hosting: two options (owner chooses; not decided here)

| | Option A: self-hosted Jitsi | Option B: contracted provider |
|---|---|---|
| Access control | Jitsi token authentication (JWT signed by our backend), lobby, moderator claim in the token | The provider's room tokens and lobby or "knock" feature |
| Data location | We choose the region (per market, see file 13 s4) | Provider regions; DPA and transfer terms needed |
| Cost | Servers, TURN relay bandwidth, monitoring, on-call (not sized; file 15 has no figure) | Per-minute or per-participant price (not quoted yet) |
| Effort | Operations work; we patch and run it | Vendor integration; vendor lock-in |
| Dependencies | Hosting decision, ops owner | Vendor selection, signed DPA, subprocessor list |

Either option must meet every outcome in section 1. The public `meet.jit.si` meets none of them reliably and is **not** an option for any session with a child.

## 3. Join flow (same for both options)

1. The learner taps **Join** in the app or on the web. The platform checks, on the server:
   - the user is signed in and is the session's tutor, an admin, or a learner enrolled in the cohort;
   - the session is joinable (10 minutes before start until the scheduled end, or while live);
   - for a child account: a guardian link and guardian consent exist, and the guardian has **enabled live sessions** for that child (and, for 1:1 sessions with an adult, a guardian observer is set up, see section 4).
2. The server creates a **join ticket**: a random 128-bit value with a lifetime of about 2 minutes, stored server-side against the user and session. It is marked used on first redemption. The link is `/live/enter/{ticket}`: no name, no course, no id.
3. Redeeming the ticket (signed-in session required, same user) gives a **short-lived room token** from the video service. It holds the room, role (moderator only for the tutor or admin), display name and expiry (no later than the scheduled end plus grace). The display name goes **inside the signed token, never in the URL**. For children it is the first name only, or a pseudonym the guardian chose.
4. The video opens embedded in our app or page (Jitsi iframe or provider SDK), with the **pre-join screen on** (camera, microphone and name check) and the **lobby on**. The tutor admits each learner.
5. **Room names** are random (128-bit), not derived from the course slug or session id, and are kept only on the server. Learners never see a reusable room URL.
6. **End of session:** when the tutor ends it, or at scheduled end plus grace, the server marks the session ended, refuses new tickets and (option A) closes the room or (option B) calls the provider's end-room API. Tokens already issued expire by their own expiry time.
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

1. Option A (self-hosted) or option B (contracted provider), after the cost and data-location check.
2. The age below which a child needs guardian-enabled sessions in each launch market (counsel; file 13).
3. Whether 1:1 adult-child sessions are allowed at all in the first release.

## 9. Quickest safe step today (only if real children use live sessions now; nothing changed by me)

The repo has no on/off switch for live sessions. The quickest safe step uses what already exists:

1. **Cancel every scheduled or live session.** `LiveSession::isJoinable()` returns false for `cancelled` (`app/Models/LiveSession.php`, `isJoinable`), so learners can no longer get a link from the app or the web. Where:
   - Admin panel `/admin` > Live sessions > edit > **Status = Cancelled** (`app/Filament/Resources/LiveSessions/LiveSessionResource.php:100`); or the tutor panel's **Cancel** action (`app/Filament/Tutor/Resources/LiveSessions/LiveSessionResource.php:165-172`).
   - The same in one database statement (run by you or your operator, not by me): `UPDATE live_sessions SET status = 'cancelled' WHERE status IN ('scheduled', 'live');`
2. **Stop new public rooms.** In `backend/.env` set `LIVE_PROVIDER=external`, then run `php artisan config:clear`. New sessions get no `meet.jit.si` room. Side effect: their join link is empty, so cancel them too or don't generate new ones.
3. **Limits of this step:** links already handed out still work on `meet.jit.si`, and our app cannot revoke them. Tutors should stop using those rooms, and anyone who already has a link can still enter until nobody is in the room. The session's own tutor can still fetch the link (`LiveSessionController::join` skips the window check for the tutor). That is acceptable only because tutors are adults on staff.

## Change log
- 2026-12-09: first draft, written on the owner's instruction (backlog approval condition).
