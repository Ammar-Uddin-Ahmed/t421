# 36 - Written questions to video providers (DRAFT FOR OWNER REVIEW, NOT SENT)

**Status:** draft, 2026-12-09. **Nothing has been sent and no provider has been contacted.** The owner reviews and approves each message before anything leaves this repo (same rule as file 27). Providers covered: **8x8 (JaaS)**, leading candidate, and **Whereby (Embedded)**, fallback (file 34 s2).
**Purpose:** get written answers on points the public pages did not settle (file 34 s2.1 to 2.3), before a provider is chosen and counsel reviews the DPA.
**Placeholders:** `[COMPANY]`, `[SENDER NAME AND ROLE]`, `[CONTACT EMAIL]` are left blank on purpose. Do not add personal details until the owner decides who sends and from which address.

## A. Shared context paragraph (both messages)

> We are evaluating a live video provider for an online learning platform. Learners include **children** (from about 6 years old), taught by verified tutors in 1:1 and small-class sessions. Our backend creates each room and issues a short-lived token or link per participant; a tutor admits each learner from a waiting room. We would embed video in a web page and in an Expo (React Native) mobile app. We are not asking for a quote yet. We need written answers so our legal counsel can review them. Please answer each numbered question, or tell us it is not supported. Where a document answers it, please give the document name and section.

## B. Questions common to both providers (the owner's required list)

1. **Children as end users.** Are children under 13 (and under 16 in the EU/UK) permitted as end users of rooms created by a business customer? What does your contract require from us (parental consent, age gating, notices)? Do your terms or policies restrict use by or for children?
2. **Where data is stored and processed.** For each of these, please state the location(s) and whether we can choose or pin the region: (a) live audio and video media routing; (b) account and room metadata (participant names, join times, IP addresses); (c) recordings and transcripts, if we ever enable them; (d) logs and analytics. Which of your sub-processors touch each?
3. **Supported countries.** Is the service available to us and to end users in each of: **Saudi Arabia, United Arab Emirates, EU, United Kingdom, United States, Malaysia, Indonesia, Pakistan, India**? Please list any country where service is restricted, blocked, throttled or needs a different contract, and any export-control or sanctions terms that affect us. Is any market served by in-country or nearby regions for call quality?
4. **Recording default.** Is recording **off by default** for every room, token and account? Can it be disabled so that no participant, including a moderator, can start it? Can we also disable provider-side transcription, chat storage and analytics for child sessions?
5. **Single-use links.** Can a join link or token be made **single-use** (invalid after the first successful join) and **short-lived** (for example 2 minutes)? If not, what is the shortest lifetime and is there a way to revoke a token or remove a participant and block re-entry?
6. **How the DPA is signed.** Is your data-processing agreement click-through, or signed by both parties? Can we receive a countersigned copy? Which version applies to this product (not only your general terms), which transfer mechanism does it use (for example EU SCCs, UK addendum), and does it cover children's data? Who is the contracting entity?
7. **Sub-processor list.** Please send the current list for this product, with the location and purpose of each, how we are notified of changes (and the notice period), and whether we can object.

## C. Extra questions: 8x8 (JaaS)

8. Which **data-processing terms** apply to JaaS specifically (your FAQ points to the CPaaS service terms, section 6)? Is there a JaaS-specific DPA and sub-processor list, separate from the general 8x8 documents?
9. Can a meeting be **pinned to a named data centre** per room (for example Frankfurt or a London region), and which regions are available today? Where are JaaS metadata and recordings stored?
10. Is the **lobby** enabled per room by default or per tenant through the provisioning webhook? Can the moderator role be limited to our tutor and admins through the token, so the first person to arrive never becomes a moderator?
11. Please confirm the **current price model** (monthly active users, plan names, included users, overage, recording) and what counts as one active user when a child joins from two devices.
12. If we later move to **self-hosted Jitsi**, how do token claims and the JWT key format differ from JaaS, so that our token code can be reused? Are there any contract exit or data-return terms?
13. Is there an officially supported **React Native** (Expo) route, or do you recommend a web view, for mobile?

## D. Extra questions: Whereby (Embedded)

8. Does the **Embedded** product offer **signed or tokenised** access beyond room and host URLs, so that a copied link cannot be reused by someone else? How do hosts authenticate, and can a host URL be restricted to one person?
9. Can we **choose the region** where live media is routed (you state account data is stored in Ireland)? Are call media and metadata processed outside the EU/EEA at any point, for example for participants in Asia or the Gulf?
10. The Embedded terms limit use to commercial or business purposes and are silent on age. Please confirm that **tutoring sessions with child learners** are an allowed use, and which terms govern child participants.
11. How does the **waiting room** (locked room, knock) behave when the host is not yet present? Can we stop learners from entering before the host, and can a host remove a participant and block re-entry?
12. Please confirm the **current Embedded prices** (the page we read is dated 7 December 2026) and whether the Explore plan's 30-minute meeting cap and Build plan limits apply to our use.
13. For **mobile**, your SDK is a web-view wrapper. Is a native media SDK planned? Which Expo permissions and versions do you support?
14. Is any **self-hosted or on-premise** option available, and how do we export room and usage data if we leave?

## E. Before sending (checklist for the owner)

- [ ] Owner approves the wording of each message and who sends it, from which address.
- [ ] No child, parent or company personal data is in the message (none is in this draft).
- [ ] Counsel agrees the questions cover what the DPA review will need.
- [ ] Replies are saved in the research register (file 29) with the date and the exact wording received.
- [ ] No commitment, trial sign-up or payment is made while asking.

## Change log
- 2026-12-09: first draft. Not sent.
