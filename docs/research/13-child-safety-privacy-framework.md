# 13 Child Safety, Privacy and Governance Framework

Date: 2026-12-09 (consolidated edition). Public information only; no regulator or vendor contacted. This is research, not legal advice; counsel must review before launch.

**Evidence key:** V = Verified (page text read, primary where stated); P = Partially verified (search summary, secondary/law-firm source, or fetch blocked); U = Unverified (background knowledge only, or three attempts failed). "Legal requirement" and "good practice" are labelled separately where it matters. Penalties and costs are not listed unless cited.

**Product context:** two web + two mobile apps (Quran learning, Arabic learning) sharing ONE account and shared XP; progress and leaderboards are per app. Children are users; parents link child profiles. A single account across two apps means one controller-level data set and one consent record covering both apps (see doc 31).

## 1. Regulation table (consolidated)

| Regime | Key points relevant to us | Status | Source (seen 2026-12-09) |
|---|---|---|---|
| US COPPA (amended Rule) | Under-13s; verifiable parental consent (VPC). Published 2025-04-22, effective 2025-06-23, compliance 2026-04-22 (dates verified earlier). Biometric identifiers incl. voiceprints added to "personal information"; separate consent for non-integral third-party disclosures (ads, data brokers, AI training); written retention policy published in notice, no indefinite retention; security programme; reasonable steps for third parties. FTC did not finalise proposed school-authorisation changes. FTC policy statement 2026-02-25 limits enforcement for data collected solely for age verification. | P (dates V; amendment details from law-firm summaries; Federal Register text not read) | https://www.federalregister.gov/documents/2025/04/22/2025-05904/childrens-online-privacy-protection-rule ; https://www.loeb.com/en/insights/publications/2025/05/childrens-online-privacy-in-2025-the-amended-coppa-rule ; https://www.davispolk.com/insights/client-update/ftc-prioritizes-coppa-enforcement-new-compliance-obligations-take-effect |
| US FERPA / state student privacy (SOPIPA, NY Ed Law 2-d, SOPPA) | School records; vendor as "school official"; no targeted ads; DPAs; deletion | U | studentprivacy.ed.gov |
| US state kids codes (CA AADC etc.) | Status in flux (litigation) | U | check |
| GDPR Art. 8 / UK GDPR | Consent basis for information society services offered directly to a child: lawful if child is 16+, else parental authorisation; Member States may lower to not below 13; controller must make "reasonable efforts to verify" parental consent "taking into consideration available technology" (Art. 8(2)); Art. 8(3) preserves national contract law. Art. 35 DPIA. UK age is 13 (Data Protection Act 2018, from background: U). | Art. 8 text V (mirror gdpr-info.eu, not EUR-Lex); national ages U | https://gdpr-info.eu/art-8-gdpr/ ; national lists: https://childreninthedigitalworld.twobirds.com/home/eu ; https://fra.europa.eu/en/publication/2017/mapping-minimum-age-requirements-concerning-rights-child-eu/consent-use-data-children (2017, dated) |
| UK Children's code (Age-Appropriate Design Code) | 15 standards; applies to information society services likely to be accessed by under-18s; effective 2020-09-02, 12-month transition; schools processing for education are excluded; DPIA standard; high-privacy defaults, geolocation and profiling off by default, no nudge techniques | P (ICO fetch 403; search summaries) | https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/childrens-information/childrens-code-guidance-and-resources/age-appropriate-design-code/ |
| UK Online Safety Act | Duties for user-to-user services; age assurance; Ofcom codes | U | ofcom.org.uk |
| EU DSA Art. 25 (dark patterns) | Online platform interface design | U | eur-lex |
| Saudi PDPL (SDAIA) | Executive Regulations Art. 13: legal-guardian consent for a data subject lacking full or partial legal capacity; 13(3) guardian consent must not harm the data subject, who may exercise rights on reaching capacity; Art. 3(3)(a) guardian exercises child's rights; Art. 4(5) address continuous/large-scale processing of such persons' data. **No age threshold was found in the Executive Regulations as summarised by Bird & Bird**; some secondary sources (for example Usercentrics, Chambers) say under 13, which this file neither confirms nor excludes; the Arabic text has not been read (age 18 for a minor comes from the Child Protection Law, Royal Decree M/14, 1436 AH, as summarised). Treat under-18 as a minor until counsel reads the Arabic text. | P | https://childreninthedigitalworld.twobirds.com/home/saudi-arabia |
| Saudi draft amendments | Consultation 2026-10-06 to 2026-11-05: DPIA where minors' data is processed, registration with National Register of Controllers, possible general localisation. Not adopted as of sources; effective 60 days after Gazette if adopted. Adoption after Nov 2026: U. | P | https://www.clydeco.com/en/insights/2026/10/sdaia-publishes-draft-amendments-to-the-pdpl ; https://www.akingump.com/en/insights/alerts/saudi-data-and-ai-authority-proposes-amendments-to-implementing-regulations-of-the-pdpl-10-key-proposed-changes |
| UAE | Federal Decree-Law 26/2025 on Child Digital Safety, in effect 2026-01-01, compliance required by 2027-01-01 (law-firm sources agree: Clyde & Co, Kennedys, Latham, search 2026-12-09; official text not read). That compliance date is about three weeks from 2026-12-09: do NOT launch for UAE users before reviewing the Cabinet methods and counsel advice; covers apps/games/platforms targeting UAE users without local presence; proportionate age verification; Cabinet to set permissible data categories and consent verification methods. Federal PDPL (Decree-Law 45/2021) executive regulation status: U. | P (primary page listed, text not read) | https://www.clydeco.com/en/insights/2026/01/uae-issues-landmark-child-digital-safety-law ; https://www.uaelegislation.gov.ae/en/legislations/3912/download |
| Pakistan | No enacted comprehensive PDPA as of sources dated May-Oct 2026; bill pending; no child provisions found; PECA 2016 applies | P | https://chambers.com/practice-guides/guides/data-protection-privacy-2026/pakistan/law-and-practice ; https://tribune.com.pk/story/2625470/pakistan-can-no-longer-wait-for-personal-data-protection-law |
| Malaysia PDPA 2010 (Amendment Act 2024, A1727) | In force in stages 2025-01-01, 04-01, 06-01: breach notification, DPO, portability, cross-border whitelist removed. No child-specific provisions found in sources seen; do not assert any. | P / U (children) | https://www.rajahtannasia.com/viewpoints/dates-of-coming-into-operation-of-the-personal-data-protection-amendment-act-2024/ |
| Indonesia | PP 17/2025 (PP Tunas): under-18 = child; age gates (16 for high-risk, 13 lower-risk platforms), age verification and parental controls; effective date conflicts (2026-03-01 vs about 2027-03-27): U on date. PDP Law 27/2022 children's consent provision: U. | P | https://www.hsfkramer.com/insights/2025-06/new-regulation-strengthens-online-safety-for-children ; https://en.antaranews.com/news/407207/indonesia-sets-age-limits-on-digital-platforms-to-protect-children |
| India DPDP Act 2023 and Rules 2025 | Rules notified Nov 2025 (sources say 13 Nov and 14 Nov: date conflict, check Gazette); phased about 18 months; Rules 3, 5-16, 22, 23 reported effective 2027-05-13 (reading of table uncertain). Rule 10: data fiduciary must adopt technical/organisational measures so verifiable parental consent is obtained before processing a child's data; child = under 18 (Act definition, background: U); ban on tracking, behavioural monitoring and targeted ads aimed at children. Educational institutions reported exempt for limited purposes (not for direct-to-consumer apps). | P | https://www.livelaw.in/amp/top-stories/digital-personal-data-protection-rules-2025-notified-309928 ; https://www.legal500.com/firms/237811-saga-legal/c-india/news-and-developments/the-privacy-timer-starts-now-analysing-the-dpdp-rules-and-its-18-month-countdown ; https://www.hoganlovells.com/en/publications/indias-digital-personal-data-protection-act-2023-brought-into-force- |
| EU AI Act | Digital Omnibus on AI ADOPTED: Regulation (EU) 2026/1744, published in the Official Journal 2026-07-24, in force 2026-07-27 (White & Case, Lewis Silkin, Cuatrecasas, searched 2026-12-09; official text not read). Annex III stand-alone high-risk obligations now apply from 2027-12-02 (law, not a provisional deal; original 2026-08-02); Annex I products 2028-08-02. Duty to tell users they are interacting with an AI (Art. 50): applies from 2026-08-02 (per file 32; not independently confirmed); Art. 50(2) marking grace for systems already on the market ended or ends 2026-12-02 (per search). Emotion recognition in education prohibited since 2025-02-02. **Annex III is not 'all education AI'**: it lists specific uses (admission, evaluating learning outcomes, determining level of education, monitoring prohibited behaviour in tests). Classification note for counsel: AI tutor (explain and cite approved content) - probably outside Annex III unless it evaluates outcomes; recitation or pronunciation scoring - may count as 'evaluating learning outcomes' if it steers learning or progression; undecided. | P | https://www.lewissilkin.com/insights/2026/07/27/the-digital-omnibus-on-ai-enters-into-force-today-102nedo ; https://www.whitecase.com/insight-alert/eu-ai-omnibus-enters-force-amending-ai-act ; https://www.cuatrecasas.com/en/global/intellectual-property/art/digital-omnibus-ai-has-been-published |
| UK DfE generative AI product safety standards | Updated 2026-01-19: filtering, activity logging, jailbreak protection | P | https://www.gov.uk/government/publications/generative-ai-product-safety-standards |
| UNICEF Policy Guidance on AI for Children (v2.0, 2021) | Nine requirements (fairness, privacy, safety, transparency, inclusion, agency) | U | unicef.org/innocenti |
| Apple App Store | Guideline 1.3 Kids Category: no links out/purchases outside parental gate; no PII or device info to third parties; no third-party analytics/ads (limited exceptions). 5.1.4: privacy policy, compliance with children's privacy statutes; parental gate is not parental consent. Last 14k characters unread. | P (last 14k characters unread; downgraded from V on 2026-12-09, R-22) | https://developer.apple.com/app-store/review/guidelines/ |
| Google Play Families | Target audience declaration; only Families Self-Certified ad SDKs; no AAID/IMEI from child-only apps; no location permission for child-only apps; social features need safety reminder, adult-controlled settings, adult verification before sharing personal info; COPPA/GDPR compliance | V | https://support.google.com/googleplay/android-developer/answer/9893335 |
| Age assurance | Self-declare (neutral age screen), parent-verified, card check, facial age estimation (biometric, avoid), OS age signals (Apple Declared Age Range, Play Age Signals): choose lowest-risk method | U | ico.org.uk age assurance opinion |
| Prizes/sweepstakes (US, high level) | Chance + prize + consideration = illegal lottery; free alternative entry; registration/bonding mainly NY and FL above about USD 5,000 (RI about USD 500 for some retail promotions); skill contests differ; age/state eligibility limits common. Minor-specific consent: not found (U). Non-US prize/gambling law, loot-box rules, dark-pattern rules, shipping to minors: U. | P (US) / U | https://www.americanbar.org/groups/gpsolo/publications/gpsolo_ereport/2022/december-2022/sales-promotions-contests-sweepstakes-laws-regulations-your-business-clients-must-know/ ; https://olshanlaw.com/sweepstakes-law-basics |

Still Unverified: FERPA/state statutes, UK OSA duties, DSA Art. 25 detail, UNICEF guidance text, India dark-pattern guidelines, FTC v Epic details, EU AI Act Art. 50 timing (per-feature application still for counsel), helpline numbers.

## 2. Gamification, rewards and money
- **Dark patterns / nudging:** avoid streak-shaming, fake urgency, confirm-shaming, hidden unsubscribe, pre-ticked consent. Relevant: UK Children's Code nudge standard, EU DSA Art. 25, FTC dark-pattern actions (e.g. FTC v Epic), India 2023 guidelines. U.
- **Loot boxes:** no randomised paid rewards for children; no purchasable virtual currency for under-18s without parent gate. Belgium/Netherlands treat paid loot boxes as gambling (background). U.
- **Prizes and competitions:** OUT OF SCOPE until counsel and the board decide (owner policy: digital rewards only until counsel reviews each market). If ever reconsidered: skill-based, free to enter, published rules; legal review per country (see table row above). U outside US.
- **Out of scope until counsel and the board decide - physical gifts to minors (no Quran copies as rewards):** if ever reconsidered, parental consent for address (COPPA treats address as personal information), minimise, delete after shipping, ship to parent, sanctions/customs checks. U.
- **Religious sensitivity:** do not tie rewards to acts of worship; avoid public leaderboards for Quran memorisation ranking of children; no gambling mechanics. Design proposal (scholar review, doc 04).
- **Shared XP across two apps:** XP is one account-level value; leaderboards are per app. Leaderboards must be opt-in and anonymised (see gate G); shared XP must not leak one app's activity to the other app's leaderboard.

## 3. Consent-verification method by market (P0-09 addition)

**Principle:** one parental account with a verified adult; the child profile is created under it; one verification event covers both apps because they share one account and one notice (document this in the consent text, doc 31). Re-verify if purposes materially change (e.g. voice teacher-review, new third party).

### 3.1 What the law says (requirement vs practice)

| Market | Legal requirement (as far as verified) | Status | Practice / our reading |
|---|---|---|---|
| US COPPA | Under-13; operator must obtain VPC by a method "reasonably calculated, in light of available technology, to ensure the person giving consent is the child's parent". Methods recognised in the amended Rule per summaries: signed form (mail/scan), payment card or other transaction that notifies the primary account holder, call/video conference with trained staff, government-ID check (with prompt deletion), knowledge-based authentication, facial-recognition match of parent's face to a government ID, and a text-plus method; the FTC may approve further methods. **Email plus** (email consent followed by a confirming step such as a delayed email, letter or call) was retained but is available ONLY where personal information is used internally and NOT disclosed to third parties; it is not valid if children can post or share data or if data is disclosed. Separate consent for non-integral disclosures. | P (law-firm summaries: DLA Piper, Davis Wright Tremaine, Jones Day via search; 312.5 text not read; the exact current list of methods and email-plus wording must be checked at https://www.ecfr.gov/current/title-16/part-312/section-312.5, whose fetch was redirected/blocked) | Legal requirement is the standard; each listed method is a recognised safe route, not the only one. Card micro-charge is the most practical for an app. |
| EU member states | GDPR Art. 8: where consent is the basis and the service is offered directly to a child under the national age (16 default; 13-16 by member state), holder of parental responsibility must give or authorise it; "reasonable efforts to verify". No prescribed method. | V (text) | Proportionate to risk. Typical: parent account + email confirmation for low-risk; card/ID for higher risk. Member-state ages (BACKGROUND, Unverified, check before launch): 13 Belgium, Denmark, Estonia, Finland, Latvia, Malta, Portugal, Sweden; 14 Austria, Bulgaria, Cyprus, Italy, Lithuania, Spain; 15 Czechia, France, Greece, Slovenia; 16 Germany, Ireland, Netherlands, Hungary, Luxembourg, Romania, Croatia, Poland, Slovakia (some may have changed). Safe design: treat under-16 as needing parent consent in all EU markets. |
| UK | UK GDPR Art. 8 with age 13 (U, background). ICO expects age-appropriate application, "reasonable efforts" scaled to risk; Children's Code (P). | P/U | Parent-verified account; avoid biometric age estimation. Under-13 via parent. |
| Saudi | Executive Regulations Art. 13: guardian consent for those lacking capacity; guardianship verification is mentioned in the earlier version of this file as an element (U: not re-confirmed this pass). No age threshold in PDPL; treat under-18 as minor (Child Protection Law definition). No prescribed method found. | P | Parent account with verified adult (card or national-ID-based check where lawful); counsel to confirm acceptable evidence of guardianship. Nafath/absher integrations: U, not researched. |
| UAE | Child Digital Safety law requires proportionate age verification and says the Cabinet will set consent verification methods and data categories: methods NOT yet identified. | P | Hold at parent card verification; re-check Cabinet decisions before launch. |
| Pakistan | No comprehensive data protection law enacted per sources; no statutory method. | P | Good practice: parent account + card or OTP to parent mobile; card penetration is low, so alternative (mobile wallet, carrier billing, school-delivered) needed: U on local feasibility. |
| Malaysia | No child-specific method found in sources. | U | As Pakistan; follow Apple/Google rules plus COPPA-grade method as global baseline. |
| Indonesia | PP 17/2025 requires age verification measures and parental controls (P); PDP Law children's consent: U. | P/U | Card or e-wallet transaction as parent; check Komdigi implementing rules. |
| India | DPDP Rule 10: verifiable parental consent via appropriate technical/organisational measures; reportedly the Rules allow verification by reference to reliable identity/age details already held or voluntarily provided, including DigiLocker-style virtual tokens (reported in secondary commentary: U; read Rule 10 and its Schedule). Under-18 treated as child (U). Not enforceable until phase dates (about 2027-05-13, P). | P/U | Verified-parent account; UPI micro-charge or Aadhaar/DigiLocker token flow if available; counsel to confirm. |

### 3.2 Method comparison (practical for an app)

| Method | Cost | Friction | Risk / weakness | Notes |
|---|---|---|---|---|
| Card micro-charge or card verification (refunded) | Low (processor fees, often less than a dollar); not stated by a source: U | Low to medium; needs a card | Children can use a parent's card; excludes unbanked families (Pakistan, parts of GCC/SEA); processor must treat as verification only | FTC-recognised in the US where the card holder is notified (P); good default in US/EU/GCC |
| Government ID check (document + selfie) | Medium to high per check (vendor fee; U) | High; privacy-heavy | Collects sensitive ID data; must delete promptly; biometrics (selfie match) add COPPA/GDPR biometric risk | Use as fallback only |
| Signed consent form (print/scan) | Very low | High, slow | Easy to forge; manual review cost | Works for school or unbanked families |
| Video call with trained staff | High (staff time) | High | Does not scale | Only for high-value cases |
| Knowledge-based authentication | Medium (vendor) | Medium | Weaker for parents without credit files outside US; questions not available in many markets | US only realistically |
| Email plus | Very low | Low | Legally limited in the US to internal-use-only; weak assurance; not workable if children share content or data goes to third parties | Option for the lowest-risk US tier only; avoid because shared leaderboards and voice AI may go beyond internal use (counsel to decide whether leaderboards count) |
| Text/SMS plus | Low | Low | Same limits as email plus (US); depends on number ownership | P |
| School-delivered consent (school as agent) | Low to us | Low for parents | In the US the FTC did not finalise formal school-authorisation text (P); legal basis differs (school as controller under DPA); only for educational-purpose use | Only for a school mode, not direct-to-consumer |
| OS-level age signals / parental controls (Apple Family Sharing "Ask to Buy", Play Family Link, Declared Age Range, Age Signals) | Free | Low | Signals not by themselves legal VPC; coverage uneven | U on legal weight; use as supporting evidence |

### 3.3 Recommended method per market (proposal for counsel)
- **US:** card-based verification (micro-authorisation with notification to the account holder) as the primary VPC; ID check as fallback; school mode via school agreement. Do not rely on email plus because the product includes shared XP/leaderboards and voice AI that may involve third parties.
- **EU (all):** parent account, email confirmation plus card verification for under-16; log consent. Lower friction acceptable only after DPIA confirms low risk.
- **UK:** same as EU for under-13; Children's Code defaults.
- **KSA:** parent account verified by card plus explicit guardian declaration; add a stronger local ID route only if counsel confirms; consent in Arabic.
- **UAE:** card plus declaration now; revisit when Cabinet sets methods.
- **Pakistan, Malaysia, Indonesia:** card/e-wallet transaction or carrier-billed OTP to the parent, with a signed-form or school-delivered fallback; local counsel.
- **India:** parent verification via the route Rule 10 permits (confirm), not before phase dates but build early.

## 4. Data residency and hosting options (P0-10)

**Cross-cutting:** a cloud region choice does not by itself satisfy a transfer or localisation rule; staff remote access, backups, support, analytics, and external AI APIs count as transfers where the law defines them so. Official region pages checked: Google Cloud locations page (V, page text read, last updated 2026-03-27, region list is in an iframe and was NOT readable; Dammam region mentioned in footnote 6 with its own access doc); AWS regions page (V: states "announced plans for 7 more Availability Zones and 2 more AWS Regions in the Kingdom of Saudi Arabia" and Chile; other regions not readable from the fetch). Azure Saudi region: reported under construction, expected 2026 (P via search); launch not confirmed.

Official region directories (seen 2026-12-09): https://cloud.google.com/about/locations ; https://aws.amazon.com/about-aws/global-infrastructure/regions_az/ ; https://azure.microsoft.com/en-us/explore/global-infrastructure/geographies/ (not fetched: U). Specific region names below are background knowledge unless stated and must be confirmed on these pages.

| Market | Constraints | Hosting options | Status |
|---|---|---|---|
| KSA | PDPL Art. 29 and the Regulation on Personal Data Transfer outside the Kingdom (original Sept 2023; updated 2024-09-01; SCCs published 2024-09-01; Risk Assessment Guideline Feb 2025): adequacy model, but adequacy list not issued as of sources; in practice appropriate safeguards (SCCs, binding common rules) plus risk assessment where sensitive data or continuous/widespread transfer. Government-agency data has strict localisation (law firm). Draft amendments (Oct-Nov 2026) may add general localisation: adoption U. No specific rule found requiring in-Kingdom hosting for private edtech education data; MoE LMS minimum-standards PDF contents unread (U). If we ever serve MoE/schools, expect in-Kingdom hosting as a procurement term (U). | In-Kingdom region: Google Cloud Dammam (page footnote confirms a Dammam region exists, V); AWS Saudi region announced (V: coming); Azure Saudi region reported 2026 (P); local sovereign clouds (e.g. STC, Oracle Jeddah/Riyadh: background U). Design: store Saudi accounts and voice in-Kingdom, pseudonymise anything leaving. | P |
| UAE | Federal PDPL (Decree-Law 45/2021) has transfer rules; executive regulation status U; Child Digital Safety law data categories TBD. Government/health sectors have localisation rules (background U). | AWS me-central-1 (UAE), Azure UAE North/Central, Google Cloud Doha is Qatar not UAE (background, U); confirm on directories. | U |
| EU/UK | GDPR Chapter V: transfers outside need adequacy/SCCs; UK adequacy for EU and reverse (background U). Storing in EU region is the simple route; supports SCC-free handling. | AWS eu-west-1 Ireland, eu-central-1 Frankfurt; GCP europe-west*; Azure West Europe; UK: AWS eu-west-2 London (background: U). | U |
| US | No general localisation; COPPA expects reasonable steps for third-party security; state student-privacy contracts may restrict offshore storage (U). | Any US region. | U |
| Malaysia | PDPA 2024 amendment removed the cross-border whitelist (P); transfers need equivalent protection/safeguards (details U). | AWS ap-southeast-5 Malaysia (background, U), Azure/Google Malaysia reported (U). | U |
| Indonesia | GR 71/2019: localisation obligations for PUBLIC electronic system operators; private operators may store offshore (P via search); PDP Law tiered transfer model adequacy, safeguards, consent (P, 2026 guide). Reports of transfer notification to the ministry: U. Government/public-sector customers would require local hosting. | AWS ap-southeast-3 Jakarta, GCP asia-southeast2 Jakarta (background, U). | P |
| Pakistan | No data protection law; draft bills include localisation proposals (U); PTA rules on cloud: U. | Nearest regions: UAE, India, Singapore; no Pakistan hyperscale region known (U). | U |
| India | DPDP Rule 15: cross-border transfers allowed subject to conditions the Central Government may impose; Rule 13 lets government restrict transfers (esp. Significant Data Fiduciaries) (P). Sectoral localisation (RBI payments) applies to payment data (background U). | AWS ap-south-1 Mumbai, ap-south-2 Hyderabad; GCP asia-south1 Mumbai, asia-south2 Delhi; Azure Central India (background, U). | P |

**Voice data:** treat as personal data; as biometric identifier risk under COPPA if voiceprints are created (P). Recommendation: score recitation on-device where possible; otherwise process in the data subject's home region, delete the raw audio after scoring, do not create speaker embeddings, never send raw child audio to an out-of-region third party without transfer safeguards and parental opt-in.

**External model APIs (AI chat/scoring):** each call is a potential cross-border transfer of personal data (the prompt may contain it). Controls: send pseudonymous ID only, strip names/voice; contract no training and zero retention; pick a provider endpoint in the same region/regional data-residency option where offered; keep a record of the transfer mechanism (SCCs in KSA/EU, risk assessment); disable AI features per market until the transfer basis is documented. Whether a given provider offers in-region processing for KSA/India/Indonesia: U (not researched).

## 5. Retention and deletion schedule (proposal for counsel)

None of these periods is mandated by the sources found; COPPA requires a written policy and no indefinite retention (P). Periods are proposals to be confirmed by counsel and aligned with tax/accounting law.

| Data type | Retention proposal | Deletion trigger / method | Notes |
|---|---|---|---|
| Parent account (email, name, verification token) | While account active; 30 days after closure | Parent deletes account; inactive 24 months then 30-day warning, delete | Consent record kept (see below) |
| Consent records (who, when, version, method) | 6 years after consent ends (proposal; limitation periods vary: U) | Auto-delete at end | Contains minimal identifiers |
| Child profile (display name or nickname, birth year, avatar; NOTE the repo currently stores a nullable full `student_profiles.date_of_birth` and `guardian_name`, see doc 30) | Life of account; delete within 30 days of parent request | Cascade to both apps | One account feeds two apps; deletion must hit both |
| Learning progress and XP (per app) | Life of account; 12 months inactive child account then archive/anonymise, 24 months then delete | Parent request deletes immediately (30 days incl. caches) | Aggregated anonymous statistics may stay |
| Leaderboard entries | Weekly/monthly period plus 30 days | Remove on child or parent request at once | Pseudonymous only |
| Voice/audio recitation | Delete raw audio immediately after scoring (target under 24 hours, on-device preferred); stored clips only with parent opt-in for teacher review: max 90 days | Auto-delete job; parent can delete anytime | No voiceprints; no model training without separate consent |
| Pronunciation scores/transcripts | Same as progress | Same as progress | |
| Chat/AI conversation logs | 30 days for safety review (proposal) then delete; flagged items per incident policy | Auto-delete; parent transcript view within the period | Check DfE logging expectation (P) vs minimisation; counsel to resolve |
| Location | Not collected; coarse country from IP used transiently and not stored | n/a | Geolocation off by default |
| Device IDs / push tokens | While device linked; delete 30 days after logout or deletion | Auto-delete; no advertising IDs | |
| Security/audit logs (IP, events) | 90 days to 12 months (proposal) | Auto-rotate | Access-controlled |
| Parent payment data | Card data held by processor only; we keep token, last 4 digits, receipts; invoices per tax law (commonly several years: U by country) | Per tax law | |
| Support tickets | 12 months after closure | Auto-delete | |
| Backups | Rolling 35 days (proposal) | Deleted data expires from backups within that window; state it in notice | |
| Data from school-managed mode | Per school DPA; default delete 30 days after contract end | School instruction | |

## 6. Release gates checklist (concrete)
Mark each: Pass/Fail/N-A with owner and evidence.

**A. Consent and age**
- [ ] Neutral age screen at first launch; no steering to enter older age.
- [ ] Under-13 (under-16 where EU member state requires; under-18 India; guardian consent for KSA minors): verifiable parental consent before any personal data collection beyond internal operations; method per section 3 documented.
- [ ] Single consent covers both apps and says so (doc 31); separate consent for any third-party disclosure; none for ads.
- [ ] Parent dashboard: view, export, delete child data; withdraw consent; works within the legal response window.
- [ ] School-authorised mode: DPA with school; school as controller; no use for own commercial purposes.

**B. Minimisation and retention**
- [ ] Data inventory per feature (doc 30); collect only needed fields (no precise geolocation, contacts, photos by default).
- [ ] Written retention schedule (section 5); auto-delete inactive child accounts; deletion cascades to backups on stated schedule; COPPA written retention policy published.
- [ ] No persistent advertising identifiers; analytics SDKs on kids-safe allowlist; no ads SDKs in children's builds.
- [ ] Data residency decision per market (section 4), documented.

**C. Voice data and biometrics**
- [ ] Recitation audio is personal data; under amended COPPA Rule voiceprints are biometric identifiers; do not create speaker-identification voiceprints.
- [ ] Prefer on-device scoring; if server-side, delete after scoring unless parent opts in to teacher review; encrypted in transit and at rest.
- [ ] No use of child voice to train models without separate parental opt-in; no third-party AI vendor retention/training (contract, zero-retention settings).
- [ ] No emotion detection from voice (EU AI Act prohibition in education).

**D. Social features**
- [ ] Live sessions with children: no child sessions on the public Jitsi instance (repo default `JITSI_DOMAIN=meet.jit.si`, backend/config/lisan.php lines 78-80, read 2026-12-09); use a self-hosted or contracted provider with a DPA, and no recording by default.
- [ ] Default off for under-13; no free-text chat or user images between children; if enabled, preset phrases or teacher-moderated classes.
- [ ] No public profiles, real names/photos, or DMs from adults other than verified teachers; teacher accounts vetted and logged; adult-to-child messaging only in school-managed groups, visible to parents/school.
- [ ] Report, block, mute in two taps; internal human-moderation SLA; OSA/DSA reporting mechanisms.

**E. Safe referral and escalation**
- [ ] Disclosure of self-harm, abuse or bullying triggers a protocol: stop the AI, supportive message, inform safeguarding lead/parent per policy, surface local helplines (verify numbers per country; U).
- [ ] Safeguarding officer named; staff training; incident log; breach notification procedure (72h GDPR; others per law).
- [ ] AI refers fatwa-type or personal-circumstance questions to a qualified scholar or parent.

**F. AI chat safeguards**
- [ ] Child-facing AI behind parental/school enablement; "you are talking to AI" disclosure.
- [ ] Grounded answers from reviewed corpus only for religious content; refuse rulings beyond corpus; show sources; no invented hadith.
- [ ] Safety classifiers on input and output; topic guardrails; Arabic and English red-team pack with documented pass threshold before every model change.
- [ ] No personal data in prompts beyond pseudonymous ID; no memory of sensitive disclosures; logs minimised and access-controlled.
- [ ] Age-appropriate tone; no emotional-dependency language; session nudges help the child leave.
- [ ] Human review path for flagged conversations; parent can view transcripts.
- [ ] DPIA / child-rights impact assessment completed (doc 30; GDPR Art. 35, UK Code, UNICEF); EU AI Act classification documented.

**G. Gamification**
- [ ] No loot boxes or paid randomised rewards; no paid virtual currency for children without parent gate.
- [ ] No streak-loss shaming, countdown pressure, confirm-shaming; streak freeze/grace days.
- [ ] No public ranking of children; leaderboards opt-in and anonymised within a class; per-app leaderboards only.
- [ ] Prize competitions: OUT OF SCOPE until counsel and board decide (digital rewards only); if reconsidered, legal review per country; free entry; skill-based; official rules; parent consent for winners' data; shipping address from parent; delete after fulfilment.
- [ ] Rewards not attached to Quran text or ayat imagery as game tokens (scholar review).

**H. App store and platform**
- [ ] Apple Kids category and Google Families declarations; accurate privacy labels; parental gate on external links, purchases, settings.
- [ ] WCAG 2.2 AA audit; RTL; reduced motion.
- [ ] Pen test, MFA for teachers/admin, encryption, vendor DPAs, SOC 2/ISO 27001 plan.

**I. Governance**
- [ ] Named DPO/privacy lead; records of processing; DPIA per major feature; vendor register; breach playbook.
- [ ] Plain-language parent notice and child-friendly notice in Arabic and English (doc 31), native Arabic review.
- [ ] Legal sign-off per target country (this file is a map, not an opinion).

## 7. Gaps and next verification steps
- Read the Federal Register / eCFR text of 16 CFR 312.5 (VPC methods, email plus wording, text plus) and 312.10 retention.
- Read the Arabic PDPL Executive Regulations Art. 13 and SDAIA transfer regulation current version; check whether Oct 2026 amendments were adopted and whether an adequacy list exists.
- Confirm national GDPR Art. 8 ages from EU/national sources (the list in section 3 is background only).
- Read DPDP Rules 10 and 15 in the Gazette; resolve notification date (13 vs 14 Nov 2025).
- Read UAE Decree-Law 26/2025 text; Indonesia PP 17/2025 effective date; Pakistan bill status; Malaysia child provisions.
- Confirm cloud region availability on provider directories and AI-vendor regional processing.
- Digital Omnibus is adopted (see s1); read the Official Journal text and confirm Art. 50 application per feature with counsel; re-check app store policies (change often).

## References (date seen 2026-12-09)
Primary/regulator or official: https://gdpr-info.eu/art-8-gdpr/ (mirror of the Regulation text) ; https://developer.apple.com/app-store/review/guidelines/ ; https://support.google.com/googleplay/android-developer/answer/9893335 ; https://cloud.google.com/about/locations ; https://aws.amazon.com/about-aws/global-infrastructure/regions_az/ ; https://www.federalregister.gov/documents/2025/04/22/2025-05904/childrens-online-privacy-protection-rule (listed by search; text not read) ; https://www.govinfo.gov/content/pkg/FR-2025-04-22/html/2025-05904.htm (listed, not read) ; https://www.uaelegislation.gov.ae/en/legislations/3912/download (listed, not read) ; https://www.gov.uk/government/publications/generative-ai-product-safety-standards .
Law-firm/secondary: Bird & Bird (KSA, EU pages), Clyde & Co, Akin Gump, Loeb, Davis Polk, DLA Piper (https://www.dlapiper.com/en/insights/publications/2025/01/ftc-finalizes-changes-to-coppa), Davis Wright Tremaine (https://www.dwt.com/blogs/privacy--security-law-blog/2025/05/coppa-rule-ftc-amended-childrens-privacy), Jones Day, King & Spalding (https://www.kslaw.com/insights/articles/international-personal-data-transfers-under-saudi-arabias-data-protection-law), Baker McKenzie (https://insightplus.bakermckenzie.com/bm/data-technology/saudi-arabia-updates-data-transfer-regulations-and-introduces-the-first-set-of-standard-contractual-clauses), Morgan Lewis (https://www.morganlewis.com/ru/blogs/sourcingatmorganlewis/2026/03/saudi-arabia-cloud-compliance-part-1-data-residency-and-contractual-expectations), Hogan Lovells (India), ITIF (https://itif.org/publications/2025/06/09/indonesia-data-localization-regulation/), Chambers, HSF Kramer, LiveLaw, Legal500, Rajah and Tann, ABA, Olshan.
Blocked: ICO pages (403), eCFR (redirect to unblock page).

## Change log
- 2026-12-09 (this edition): merged the "Verification pass" bullets and original regulation table into one table in section 1, keeping statuses, URLs and dates; added section 3 (consent verification by market), section 4 (data residency and hosting, P0-10), section 5 (retention schedule); updated release gates to cross-reference docs 30 and 31 and per-app leaderboards; unchanged correction: Saudi "under 13" withdrawn (PDPL has no age threshold). New corrections: COPPA "email plus" is retained (limited to internal use) and new methods (KBA, ID, face match, text plus) were added per summaries; India DPDP notification date conflicts between sources (13 vs 14 Nov 2025); Rule 10 is described as a parental-consent measure obligation, no specific verification method confirmed; removed the earlier assumption that the Rule is under-18-confirmed (Act definition, U).

## Change log (2026-12-09 review pass)
- R-04 EU AI Act row updated (Regulation (EU) 2026/1744, in force 2026-07-27; Annex III is specific uses; per-feature classification note for counsel). R-05 Saudi PDPL wording made consistent with file 12 (no age threshold found as summarised by one law firm; some sources say 13; Arabic unread). R-06 gate added: no child sessions on public Jitsi. R-08 prizes and physical gifts marked out of scope; Quran copies removed as a reward concept. R-10 date_of_birth fact noted. R-17 UAE compliance date stated plainly. R-22 stray question tidied; Apple row downgraded V to P. Statuses otherwise preserved.
