# 09 - Target audience and educational requirements (draft v1, 2026-12-09)

Structure: **2 web apps and 2 mobile apps** (Quran and Islamic learning; Arabic learning) on one shared platform with one account and shared XP, progress and leaderboards per app (owner decisions). Source of audiences: the owner's brief section 4 and the 1 Dec product specification (A2). This is a requirements document: nothing here claims a capability exists; "Today" cites our build (files 19 and 33). Age bands for children are a proposal for counsel; consent rules differ by market (file 13).

## 1. Audience requirements

| Audience | What they need | Surfaces | Today (our build) | Phase | Safeguards that apply |
|---|---|---|---|---|---|
| Young children (about 3-12) | Visual learning, stories, games, one-ayah reader, Qaida, supervised interaction, parent-visible progress | Mobile first; web in class | Kids screen is a flagged shell with no content; Team up disabled with the consent notice | Slice (consent), then 3 and 5 | Guardian consent, no ads or tracking SDKs, no public identity, no automated pronunciation scoring until validated, child-safe AI only behind guardian or school enablement |
| Teenagers | Interactive courses, quizzes, tajweed and hifz, competitions, stories, certificates | Mobile and web | Quizzes, points, streaks, leaderboard exist | 3, 4, 9 | Opt-in, class-scoped leaderboards; moderated groups |
| Adults | Flexible learning, advanced courses, mushaf-first reader, hifz testing, scholar assistance | Mobile and web | Course catalogue, live classes, chat with tutor | 3, 4, 6, 7 | AI explains and cites approved content only; personal fatwa-type questions go to a human scholar |
| Men and women | General content plus optional audience-specific groups | All | Not found | 8 or later | Optional groups; no single view presented as universal |
| Parents | Child profiles, consent management, progress, time, quiz and exam results, parental controls, certificates (view) | Web portal first, then mobile | No parent role (file 19) | **Slice** | Verifiable consent per market; withdrawal; data access and deletion |
| Teachers | Classes, assignments, grading, attendance, class performance, recommendations | Web first | Read-only `/teach` view of cohorts; tutor panel; no assignments | 8 | Verified identity, role-based access, scoped to their classes |
| Islamic scholars | Review of content, guidance, teaching, answering escalated questions | Web portal | No scholar role | 2, 7 | Named, published, admin-approved; AI assistance kept distinct from human guidance |
| Primary schools | Age-appropriate Islamic curriculum | Web and mobile | None | 8 | School-level consent and DPA; per-country curriculum mapping |
| Secondary schools | Structured Islamic education | Web and mobile | None | 8 | As above |
| Higher secondary schools | Advanced Islamic studies | Web and mobile | None | 8 | As above |
| Higher education institutions | Specialised courses, certificates | Web | None | 8 | Institutional certificates; no "ijazah" or accreditation claims from software |
| Islamic schools and madrasas | Dedicated programmes, madhhab-aware content | Web and mobile | None | 8 | Madhhab policy: four Sunni schools side by side; Ja'fari only with Ja'fari scholars on the board |
| Educational boards | Curriculum alignment and oversight | Web | None | 8 and 10 | Per-country configuration (file 24); no assumption of cross-country recognition |
| Non-Muslims | Accessible and respectful introduction to Islam | Web and mobile | None | 5 | Neutral, sourced, reviewable; comparative religion handled with scholarly review |
| New Muslims | Guided, personalised pathway | Mobile and web | None | 5 | Same authenticity rules; human support available |
| Embassies and corporate learners (Arabic app) | Accent presets, cohorts, invoices, reports | Web | ZATCA invoices, cohorts exist; no organisation model | 8 | Region-pinned data; per-tenant data policy |

## 2. Cross-cutting requirements for all audiences

| Requirement | Detail | Evidence or owner decision |
|---|---|---|
| Time flexibility | Self-paced lessons plus scheduled live classes; reminders; quiet mode; grace days | Built in part (daily goal, grace days, live sessions) |
| Learning without a human teacher | Self-study with approved, sourced content; escalation path to a human on request | Brief 5.2; plan decision 7 |
| Languages | EN, AR; then UR, ID, TR; others by demand data | Plan decision 3; file 03 |
| Accessibility | WCAG 2.2 AA, Arabic screen-reader labels, audio-first mode, reduced motion | Not yet audited (file 19) |
| Low bandwidth and offline | Packs with licence limits; sync with an outbox | File 23 |
| Design | Approved Dec 7 emerald Home design, light mode only | Owner decision, file 28 |
| Single account | One account across both apps; XP shared; progress and leaderboards per app; consent text covers both apps | Owner decision |
| Rewards | Digital rewards only until counsel reviews each market; no gambling-like mechanics | Owner decision 8 |
| Religious content | Every item traceable to an approved source with reviewer and version; AI cannot fabricate verses, hadith, opinions or rulings | Brief 5.2 and 6; file 10 |

## 3. Dashboards by audience (brief 5.6)

| Feature | Parents | Teachers | Institutions | Today |
|---|---|---|---|---|
| Learning progress, course completion | Yes | Yes | Yes | Learner progress and cohort report exist; no parent or institution views |
| Quiz results | Yes | Yes | Yes | Quiz attempts exist |
| Examination performance | Yes | Yes | Yes | Not found |
| Strengths and weaknesses; recommendations | Yes | Yes | Yes | Not found (path and daily goal only) |
| Learning time; attendance | Yes | Yes | Yes | Live-session attendance exists |
| Assignments | View | Manage | Oversee | Not found |
| Class performance | none | Yes | Yes | Cohort report (partial) |
| Institutional analytics | none | Scoped | Yes | Not found |
| Certificates | View | Review | Manage | Table exists; no generation |
| Parental controls | Manage | none | Policy-based | Not found |

Access is permission-based and limited to authorised students, children, classrooms and institutions (file 13 gates).

## 4. Phase-1 slice audience
Parent (portal), child (Quran app shell and reader behind an off flag). Everything else in this document waits for later phases (plan 20 section 3).

## 5. Open questions
Age bands and consent age per launch market (counsel); which audiences get gender-specific groups and under what policy; which languages show strongest demand (no data yet); whether embassies need a separate portal design (no design exists).

References: brief section 4; spec PDF A2; files 03, 10, 13, 19, 24, 28 and the bibliography (file 18).
