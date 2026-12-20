# 10 - AI and human scholarly governance framework (draft v1, 2026-12-09)

Structure: 2 web + 2 mobile apps (Quran, Arabic) on one shared platform, one governance layer. **Status of this document:** a framework for the owner and the scholarly board to adopt. Items marked **Recorded** are owner decisions (plan 20 section 7). Items marked **Proposal** are for the board to accept, change or reject; the board does not exist yet and, per the owner, **nothing religious is built or released before it does**. No claim of accreditation or endorsement is made or implied.

## 1. Recorded decisions this framework rests on

| Decision | Source |
|---|---|
| Named reviewers from several madhhabs with an independent chair; the owner appoints them; they are published; nothing religious is built until they exist | plan 20 decision 5 |
| Launch madhhabs: Hanafi, Shafi'i, Maliki, Hanbali, differences shown **side by side**; Ja'fari only once Ja'fari scholars are on the board; never present one view as universal | decision 4 |
| AI explains and cites approved content only; personal fatwa-type questions escalate to a human scholar | decision 7 |
| Licences in writing; check the Quran Foundation ban against recitation scoring and answer-quality testing | decision 6; file 26 |
| Digital rewards only until counsel reviews each market; no gambling-like mechanics | decision 8 |
| First slice shows Quran text from Tanzil only, behind a flag that stays off in every release | plan 20 s4 |

## 2. Roles and responsibilities (Proposal)

| Role | Appointed by | Responsible for | Cannot |
|---|---|---|---|
| Scholarly board | Owner (published list) | Approve sources, content policy, madhhab policy, depiction guidelines, periodic audits | Be bypassed by AI or by engineering |
| Independent chair | Owner | Break ties, receive escalations about board conduct | Hold another approval role in the product |
| Content reviewers (scholars, teachers, native Arabic reviewers) | Board with admin approval | Review drafts, sign approvals with name and date | Approve their own authored content |
| Authors (human or AI-assisted) | Admin | Draft content with sources | Publish |
| Experts (live help) | Admin after credential check | Teaching and answering within registered scope | Issue personal fatwas unless registered as qualified and in scope; present AI output as their own |
| Admin | Owner | Registry, permissions, withdrawals on board instruction, audit exports | Change religious content without a reviewer approval |
| AI service | n/a | Retrieve, explain, cite, draft for human review | Publish, rule, or invent sources |
| Counsel and privacy lead | Owner | Legal review of consent, prizes, markets | |

## 3. Approved-source rules (Proposal; licences are a precondition)

1. Every religious item stores: source, edition or version, language, licence, reviewer, review date, content version and (for hadith) the grade with its grading authority.
2. **Quran text:** verbatim from the approved source only. First source for the slice: Tanzil (CC BY 3.0, verbatim, attribution). The King Fahd Complex text needs written permission (official terms unread; a secondary source shows a proprietary notice). Never alter, abridge or paraphrase Quranic Arabic.
3. **Translations, tafsir, audio, hadith:** only after each licence is in writing and the board approves the source (files 06, 27). Original text, translation and AI-generated explanation are visually and structurally distinct.
4. **Quran Foundation content** is display-only: its terms bar training or evaluating models on it, limit caching and bar redistribution (file 26). Keep it out of evaluation sets, embedding stores and training pipelines unless written permission exists.
5. Fiqh content is human-authored and scholar-approved per school, each with a named manual; side by side with a "scholars differ" panel; no school's view presented as universal.
6. Hadith: only graded entries from approved collections; the grade and authority are shown; no unverified hadith is displayed.

## 4. Content lifecycle and audit (Proposal)

States: **Draft** (human or AI-assisted) -> **In review** (assigned reviewers) -> **Approved** (named reviewer, date, version) -> **Published** (flag-controlled) -> **Corrected** (new version) or **Withdrawn** (reason logged). Rules: AI-assisted drafts cannot publish; every transition is logged (who, when, why); published items are immutable except by new version; withdrawals take effect on all four surfaces and caches within a defined time. File 14 found no ready Filament approval workflow, so this is custom states plus an audit log.

## 5. AI rules (Recorded where marked; otherwise Proposal)

| Rule | Detail |
|---|---|
| Scope (Recorded) | Explain and cite approved content only. No open fatwas. No personal rulings. |
| Verbatim quotes | Quranic text and hadith shown only by retrieval from the database, never generated |
| Citation verification | Each cited reference is checked in code against the corpus before display; unverifiable citations block the answer |
| Abstain | If retrieval is weak or the question is out of scope, say so and offer a human scholar |
| Escalation (Recorded) | Personal, sensitive or ruling-type questions go to a qualified human scholar; the user is told it is a human and the response time |
| Labelling | AI output is labelled as AI; human scholarly guidance is labelled with the scholar's name and credentials |
| Children | Child-facing AI only behind guardian or school enablement; age-appropriate tone; guardian can view transcripts; classifiers on input and output; no personal data in prompts beyond a pseudonymous id (file 13 gate F) |
| Evaluation | Build answer-quality test sets from sources without model-use limits; do not use Quran Foundation content for evaluation without written permission (file 26) |
| Red teaming | Arabic and English red-team pack with a documented pass threshold before each model change (file 13) |
| Regulatory | EU AI Act classification per feature (tutor, recitation scoring) documented for counsel (file 13 s1) |
| Evidence base | No accredited Islamic LLM was found for any madhhab (file 05); this is why the design is retrieval over an approved corpus with human review |
| Separation | AI and voice run as a separate service with its own logging and access control (file 14 recommendation, subject to owner approval) |

## 5a. AI-generated courses and materials
AI drafts courses, quizzes and assignments; a named human reviewer approves every item before it is shown as authenticated content; reviewer effort is a cost driver (file 15). Unreviewed AI material may appear only in clearly labelled practice contexts that contain no religious ruling, and never in the child experience (Proposal).

## 6. Human experts: registration to review (Proposal)

1. Applicant submits identity, qualifications, specialisation by subject, language and fiqh, and references.
2. Admin verifies identity and credentials (no accreditation body offers a standard app-approval route; this is manual verification, file 04) and the board confirms scope for religious roles.
3. Approved experts are listed with name, scope and the labels "human". Child contact rules: verified identity, no private unmonitored channels with children, sessions follow the access-controlled video design (file 08 O-1).
4. Ongoing: ratings, complaints, periodic re-verification, suspension and removal.
5. Free and paid sessions follow file 21 (payments); payments do not buy religious rulings.

## 7. Differences of scholarly opinion (Recorded principle; Proposal for presentation)
Every ruling-dependent item states the category: established teaching, scholarly interpretation, difference of opinion, or matter requiring qualified human guidance. Differences are shown side by side for the four Sunni schools; Ja'fari content is blocked until the board includes Ja'fari scholars. Kids' content uses an agreed core and defers differences to parents and teachers as the board decides.

## 8. Reporting, correction, withdrawal, audits (Proposal)
In-app report on every religious item and AI answer; triage by a reviewer within a defined time; publish a change log; withdraw first, investigate second for serious errors. Periodic scholarly audit of a sample of published items and AI transcripts; findings reported to the board and chair. Protection against extremist, hateful or misleading content: input and output classifiers, reviewer checks, a takedown route, and no user-generated religious content in child spaces.

## 9. Depiction of Prophets, Companions and sacred subjects
No consensus was found; rulings cited in file 04 come from news reports and fatwa pages, not primary texts. Until the board decides: no depiction of Prophets in app art by default, and rewards are not attached to Quran text or ayat imagery as game tokens (file 13 gate G). Decision owner: the board.

## 10. Release gates this framework feeds
Authenticity gate (named source, grade, reviewer, version); child-safety gate (file 13 including gate D on live video and gate F on AI chat); privacy gate (file 13 s5); legal gate (licences in writing); accessibility gate. None may be waived by schedule.

## 11. Open items
Board membership and chair (owner will name them); the board's charter and procedures (P0-19); content policy (P0-20); approved-source corpus (P0-05); which expert categories may answer which questions; response-time targets; counsel review of AI classification and consent text.

References: plan 20 section 7; files 04, 05, 06, 08, 13, 14, 15, 21, 26, 27 and the bibliography (file 18).
