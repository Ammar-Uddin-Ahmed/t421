# 22 LMS Standards Scope (P0-16)

Date: 2026-12-09. Public pages only; no sign-ups, no contact. Status: V = Verified from page text this session; P = Partially verified (search summary or page silent on part); U = Unverified (background knowledge or not reachable; three failed attempts or not attempted). Fees and timelines: "not publicly stated" unless cited.

Context: file 19 shows no LTI/OneRoster/QTI/xAPI/SCORM code exists today; file 11 lists these as "Unverified"; file 20 puts them in Phase 8 (LTI 1.3, OneRoster, xAPI) and Phase 0 (conformance planning).

## 1. Standards matrix

| Standard | What it is for | Version / status seen | Source (seen 2026-12-09) | Status |
|---|---|---|---|---|
| LTI 1.3 core | Platform (LMS) launches an external tool; OpenID Connect, signed JWT, OAuth 2.0 | Final release, spec 1.3, doc v3, 16 Apr 2019 | https://www.imsglobal.org/spec/lti/v1p3/ | V |
| LTI Advantage: Deep Linking 2.0 | Teacher picks content in our tool and places it in the course | Part of Advantage | https://www.1edtech.org/standards/lti | V |
| LTI Advantage: AGS 2.0 | Tool creates line items (gradebook columns), posts scores, reads results; only for its own deployment | Final, 16 Apr 2019 | https://www.imsglobal.org/spec/lti-ags/v2p0/ | V |
| LTI Advantage: NRPS 2.0 | Tool reads course members and roles; name/email only with platform consent | Final, 16 Apr 2019 | https://www.imsglobal.org/spec/lti-nrps/v2p0 | V |
| OneRoster 1.2 | SIS to LMS/app exchange of rosters (orgs, users, classes, courses, enrolments), gradebook (line items, results), resources; REST and CSV; Assessment Results Profile add-on | 1.2 is current per page; date not read | https://www.1edtech.org/standards/oneroster | V (version) / P (date) |
| Caliper Analytics 1.2 | Learning-activity events with shared vocabulary and metric profiles; transport guidance | 1.2; Sensor API 1.1 member-only | https://www.1edtech.org/standards/caliper | V |
| QTI 3.0 | Exchange of assessment items, tests and results between authoring tools, item banks, delivery systems | 3.0 Final 11 May 2022; 3.0.1 models published | https://www.1edtech.org/standards/qti/index | V |
| Open Badges 3.0 | Signed achievement credentials following W3C Verifiable Credentials Data Model 2.0; includes Badge Connect API | Release date not on page | https://www.1edtech.org/standards/open-badges | V (content) / U (date) |
| xAPI | Activity statements to a Learning Record Store (LRS) | xAPI 2.0 is current; IEEE-hosted repo; "next version not planned" (ADL repo page) | https://github.com/adlnet/xAPI-Spec | V |
| cmi5 | xAPI profile for launching and tracking packaged content from an LMS | ADL has an open-source conformance test suite (a "predecessor to certification"); no certification announcement found | https://adlnet.gov/projects/cmi5-specification (search listing only) | P |
| SCORM 1.2 / 2004 | Legacy packaged content with JavaScript run-time | ADL: certification no longer offered through ADL or independent centers; test suite last updated 2018 | https://adlnet.gov/past-projects/scorm (search listing) | P |
| Clever (Instant Login, Secure Sync) | US K-12 SSO and rostering | Certification via Clever for Instant Login or Secure Sync; annual window mid-Oct to mid-Jul; Secure Sync needs access requested from Clever partnerships | https://dev.clever.com/v2.0/docs/clever-certification (search summary; page not fetched; developer host did not resolve once) | P |
| ClassLink | US K-12 SSO and rostering (OneRoster-based) | Not read; three attempts not made | none | U |
| Google Classroom API / add-ons | Courses, rosters, coursework, grades; add-ons embed our content in Classroom | Some features limited to Workspace for Education licence types; verification requirements not covered on the page | https://developers.google.com/workspace/classroom/guides/get-started | V (capabilities) / U (app verification) |
| Microsoft Education / Teams | M365 Education tenant, Entra ID login, Graph; the docs hub did not describe Teams assignment APIs or LTI in Teams | hub page only | https://learn.microsoft.com/en-us/education/ | U (for integration specifics) |
| SAML 2.0 / OIDC SSO for schools | Staff/student login through the school IdP (Entra ID, Google Workspace, Shibboleth, ADFS) | Not fetched | none | U (standard knowledge; OIDC is also the base of LTI 1.3 security) |

## 2. Who certifies, and cost

- **1EdTech (LTI, OneRoster, Caliper, QTI, Open Badges/Badge Connect, CASE etc.).** Standards are free to download and use. To claim conformance an organisation must be a 1EdTech member and complete the certification; certification is renewed annually and requires active membership; Technology Provider membership includes certification; Service Provider membership does not; certification is included in membership at no extra per-product cost (search summary of 1EdTech membership pages, P). Dues amounts: not publicly stated in what I could read (the K12/Supplier membership guide PDFs were listed but not opened). Certification suites (LTI Advantage suite, Open Badges 3.0 suite, Caliper certification) are listed as member-only; the LTI page mentions a newer login-only "BUILD.1EDTECH.ORG" suite. Sources: https://www.1edtech.org/about/membership/supplier ; https://www.1edtech.org/certification/get-certified (listed in search, not opened). The directory of certified products and the "TrustEd Apps" data privacy certification are 1EdTech programs (the latter mentioned in the same membership terms, P). Timeline to certify: not publicly stated.
- **ADL (xAPI, cmi5, SCORM).** ADL publishes specs and open-source test suites; for SCORM the formal certification is discontinued; for cmi5 a conformance test suite exists, no certification found (P). xAPI has a conformance testing working group, no certification programme described (V for the repo page). No fees stated.
- **Clever.** Self-service developer route: build a dev app, then submit for certification; reviewed by Clever Partner Engineering; no fee found in the search summary (not publicly stated). US-only relevance.
- **Google / Microsoft.** Platform review and OAuth verification, not conformance certification. Details: U.
- **Practical note:** you can implement and test any 1EdTech standard without membership, but cannot claim certified status or use the logo. Decide membership only when a school or district asks for it in procurement.

## 3. Role: tool provider, platform, or both

| Role | Meaning for us | Recommendation |
|---|---|---|
| **Tool provider** (LTI tool) | Schools keep their LMS (Moodle, Canvas, Blackboard, Google Classroom, Teams); our Quran reader, quizzes, lessons appear inside it | Primary for schools in US/UK/Malaysia/Indonesia that already have an LMS |
| **Platform** (LTI platform / OneRoster consumer) | Our LMS launches third-party tools and imports rosters | Needed only for Islamic schools without an LMS, who will use our own classes (Phase 8) |
| **Both** | Tool in their LMS, platform for those without one | Yes, but sequence it: tool first, platform features later. Our app is already a platform for its own courses (file 19) |

## 4. Data exchanged (and privacy implication)

- LTI 1.3 launch: user subject id, roles, context (course), resource link; optional name/email by consent. NRPS: member list and roles. AGS: scores and results for our own line items. These touch children's data; the consent and DPIA work in P0-09 applies (a school may act as the consent authority in some markets: Unverified).
- OneRoster: users, orgs, classes, enrolments, grades, resources. Requires a data processing agreement with each school and a deletion path when rosters change.
- xAPI/Caliper: learner activity events (progress, quiz results, time). Learning-data minimisation rules apply.
- Open Badges 3.0: signed credential with issuer, achievement and earner. Use for completion; **not** ijazah (file 11, doc 04).
- QTI 3: question content and results; relevant to import/export of quiz items.

## 5. Needed first by market

Evidence for market adoption is mostly U (file 11 had no public evidence for most). Treat as hypotheses to confirm with real schools.

| Market | First needs (hypothesis) | Known public evidence | Status |
|---|---|---|---|
| KSA | Probably Madrasati (Teams-based) and Noor access by government/partner route; Microsoft Entra ID login is the practical candidate; LTI/OneRoster support in Madrasati not found | MoE says Madrasati is ministry-owned; 2020 Saudi Gazette report on Microsoft 365 Education link; MoE "Minimum Standards for LMS" PDF title seen, contents not read (file 11) | U (integration); P (context) |
| GCC (UAE, Qatar, Kuwait, Oman, Bahrain) | Private schools in UAE use varied LMSs (Moodle, Teams, Google, SCORM-based content); SSO via Entra/Google likely; ADEK digital policy applies to Abu Dhabi private schools | File 11 (P for ADEK) | U |
| Pakistan | Low LMS maturity expected; Google Classroom/WhatsApp-style tools likely; no central route found | none | U |
| Malaysia | KPM uses Google Workspace and a national learning platform (DELIMa) as understood; Moodle common in higher ed | Not verified here | U |
| Indonesia | Government platform (Rumah Pendidikan / Merdeka Mengajar family) and Google/Microsoft in schools; Moodle in universities | Not verified here | U |
| UK | Google Classroom and Microsoft Teams dominate; Wonde/MIS-based rostering and Entra/Google SSO are common; Moodle in some Islamic schools | Not verified here; DfE AI product safety standards (file 11, P) | U |
| US | Clever and ClassLink rostering/SSO, Google Classroom, Canvas/Schoology LTI, OneRoster; but public-school market is closed to religious instruction (file 11), so focus on private Islamic schools and homeschool co-ops, who use varied tools | Clever certification path (P) | P (Clever), U (others) |

## 6. Not publicly known (do not state as fact)

- Any Saudi Noor/Madrasati third-party integration, SSO, or API (file 11: no public documentation; vendor claims are marketing).
- Whether Madrasati exposes LTI or OneRoster endpoints.
- 1EdTech dues amounts; certification timelines; ClassLink partner process and fees; Google/Microsoft app review timelines; ADL cmi5 certification plans.
- Whether schools in any target market require 1EdTech certification in tenders.

## 7. Recommended priority order

1. **Open Badges 3.0 issuance** for completion certificates (low cost, market-independent, fits the certificates table; no ijazah).
2. **School SSO via OIDC/SAML** (Entra ID and Google Workspace sign-in): lowest-friction first step in every market including a possible Saudi route; no certification needed.
3. **LTI 1.3 tool with Deep Linking, AGS, NRPS** (Advantage): the single standard most LMSs accept; build and test against Moodle and a Canvas sandbox before considering membership.
4. **Google Classroom integration** (add-on or Share to Classroom, roster and grade sync) and **Microsoft Teams/Entra** path: details U, to verify.
5. **OneRoster 1.2 consumer (CSV first, REST later)** for rostering; then **Clever/ClassLink** only if US private-school demand is evidenced.
6. **xAPI/Caliper event export** (xAPI 2.0 to an LRS; Caliper only if a customer asks).
7. **QTI 3 import/export** for quiz items.
8. **SCORM/cmi5 import** only if a Gulf/Asian school requires packaged content; cmi5 preferred over SCORM given ADL status.
9. **1EdTech membership and certification** last, when a signed pilot or tender needs the logo.

## 8. Mapping to phases

| Phase | Standards work |
|---|---|
| 0 (now) | This scope; confirm membership cost from 1EdTech pages; read MoE LMS minimum standards PDF |
| 1 | None required; keep stable user and course identifiers so later mapping is possible |
| 7 | Payments only; no standards |
| **8 LMS and institutions** | Organisations/classes model, then SSO, LTI 1.3 tool (+Advantage), OneRoster consumer, Open Badges 3.0, xAPI export, Google Classroom/Teams |
| 10 | Pilot-school validation, certification, store listings |

Prerequisites from file 19: organisation/tenant model, parent role, assignments and grades (none exist today); AGS needs a grade object to send.

## 9. Sources not reached (to retry)
developer.clever.com (host did not resolve once), adlnet.gov/projects/scorm (connection refused twice), 1edtech.org/certification (404), classlink.com (not attempted), Microsoft Teams education APIs (not found on the hub page).
