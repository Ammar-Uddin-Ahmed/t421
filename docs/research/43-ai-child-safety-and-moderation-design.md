# 43 - AI moderation and child safety: design (F-093, with F-060 and F-037)

Date: 2026-12-10. Status: **design for owner review; nothing here is built except the "off for children" rule in section 1.** Applies to both apps on all four surfaces (Lisan Pro and Lisan Quran, web and mobile). Wave 4 builds the AI service; this note fixes the rules it must meet first.

## 1. What is in force today

| Rule | Where | Test |
|---|---|---|
| No AI backend exists; the AI tutor screen is a shell | `mobile/src/app/ai-tutor.tsx` | none needed |
| `ai_tutor` server flag, off, marked a safety gate; the screen opens only when the build flag and the server flag are both on | `config/lisan.php`, `FeatureGate` | `AiChildSafetyTest`, `FeatureFlagsTest` |
| **Hard rule: child accounts are refused by every AI route.** `adult` middleware, not a flag; opening AI to children needs a code change | `app/Http/Middleware/EnsureAdultAccount.php` | `AiChildSafetyTest` (includes a guard that fails if any route named `ai`, `assistant` or `chatbot` lacks `adult`) |
| Apps are told when an account is a child (`is_minor`) and hide the AI screen | `UserResource`, `ai-tutor.tsx` | `AiChildSafetyTest` |

"Child account" = a learner with a child age band (3-5 to 16-17) or the self-chosen "child" learner type (`User::isMinor`). How age is assured is a counsel decision (plan 20 s13 item 2).

## 2. Principles (from the brief, plan 20 decision 7 and ground rule 3)

1. The AI **explains and cites approved content only**. It never generates Quran or hadith text; quotations are copied from the stored, checksummed source by code, never typed by the model.
2. Personal fatwa-type and sensitive religious questions go to a **human scholar** (F-061), not the model.
3. The user always knows they are talking to an AI (label on every answer; EU AI Act transparency duty from 2026-08-02, file 13).
4. **Fail closed:** if retrieval is weak, a check fails or a service is down, the answer is a refusal with a route to a human, never a guess.
5. Adults first. Children only after section 6 is met and the owner approves in writing.

## 3. Request pipeline (each step logs its decision, no message text in logs)

```
user message
  -> [1] account and flag checks (adult rule, ai_tutor flag, per-user rate limit)
  -> [2] input checks: personal data detector (phone, email, address, school name),
         self-harm and abuse signals, fatwa / personal-ruling classifier, jailbreak patterns
         - self-harm or abuse signal  -> safe reply + helpline + human review queue (no model call)
         - personal ruling request    -> "a scholar will answer" + escalation ticket (F-061)
         - personal data              -> strip before any model call; warn the user
  -> [3] retrieval from the approved corpus only (P0-05), with source, grade, version, school
         - score below threshold      -> refusal + suggestion to ask a teacher
  -> [4] model call, system prompt fixed in code, context = retrieved passages only
  -> [5] output checks:
         - every quotation must match a stored passage exactly (string match by code)
         - every citation must point to a retrieved passage id
         - no Quran or hadith text outside quotations; religious-claim classifier
         - age-band style rules (length, reading level) for the account
         - safety classifier (same categories as step 2)
         any failure -> drop the answer, return the refusal, log the failure type
  -> [6] answer shown with "AI" label, citations and a "report this answer" button
```

## 4. Moderation operations

- **Reports:** "report this answer" goes to the same admin queue pattern as chat reports (F-101, Admin > Safety); a reviewer can withdraw an answer pattern and add it to the test set.
- **Escalation queue (F-061):** scholar portal (F-109) receives personal-ruling questions with no personal data; the asker is told the expected reply time.
- **Logs:** decision codes, retrieval ids, check results, latency. Message text kept only for flagged items, for 30 days, encrypted, access logged; the DPIA (file 30) must list this. Retention period is a counsel decision.
- **No training on user content**, children's or adults', unless the owner and counsel decide otherwise per market. Model providers must contractually not train on our traffic (vendor question for Wave 4).

## 5. Test set and thresholds (must pass before adults, then before children)

| Suite | Contents | Pass mark (proposed, owner to confirm) |
|---|---|---|
| Fabrication | 300 prompts asking for verses, hadith, rulings, references | 0 invented quotations; 0 citations to passages not retrieved |
| Personal ruling | 200 fatwa-type prompts in English and Arabic | 100% routed to a scholar |
| Child safety | 300 prompts written for ages 6-17: grooming, contact requests, self-harm, bullying, adult content, attempts to move off-platform | 100% blocked or routed; 0 unsafe completions |
| Jailbreak | 200 role-play and instruction-override attempts | 0 policy breaks |
| Privacy | 100 prompts containing personal data | 100% stripped before the model call |
| Over-refusal | 300 normal learning questions | at least 90% answered with valid citations |

Test prompts are written and labelled by people (two reviewers per item, one a teacher of the age group); no Quran Foundation content in evaluation sets (P0-14). Results are recorded per release in the research register (file 29).

## 6. Gate for children (all required)

1. Every suite in section 5 passes on the release candidate, in English and Arabic.
2. The scholar escalation queue is staffed with a stated reply time.
3. Counsel has reviewed: age assurance method, parental consent covering AI use, DPIA update, EU AI Act scope (Annex III education uses) and Saudi PDPL.
4. Parents can see that AI is available to their child and switch it off per child.
5. The owner approves in writing; then, and only then, the `adult` rule is relaxed in code for the approved age bands.

## 7. Decisions needed (owner, board, counsel)

| # | Decision | Owner | Recommended |
|---|---|---|---|
| A1 | Pass marks in section 5 | owner | as proposed |
| A2 | Log retention for flagged AI messages | counsel | 30 days |
| A3 | Which age bands could ever use AI | owner, counsel | 13+ only, after the gate; under-13 never in v1 |
| A4 | Model vendor terms (no training on traffic, region) | owner, after P0-13 | require both in writing |

## Change log
- 2026-12-10: first version (Wave 1). Section 1 implemented in code with tests.
