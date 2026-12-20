# 21. Paid expert/teacher sessions: payments design (P0-18)

Research date: 2026-12-09. Status per claim: **Verified** (primary page read), **Partially verified** (fetch summary or secondary/professional-firm source, primary not read in full), **Unverified**. This is a design and options paper, not legal, tax or fiqh advice; items needing counsel are flagged. Existing repo (docs/04-backend-architecture-and-api.md): `PaymentGateway` interface, `AlinmaPayGateway` (live) and `SandboxGateway`, ZATCA Phase 1 simplified invoices and credit notes, `RefundService`.

## 1. Marketplace model options
| Model | Flow | Pros | Cons |
|---|---|---|---|
| A. Direct (teacher is merchant) | Learner pays teacher; platform bills teacher a subscription/lead fee separately | Platform never holds funds | Fee collection and refunds hard; leakage; poor child-safety control |
| B. Platform collects, then pays out (merchant of record) | Parent pays platform; platform pays teacher after session, minus fee | Control over refunds, safeguarding, invoices | Platform becomes the tax-accountable party in several markets (section 3); may need a payment/licensing review for holding third-party funds: **Unverified, counsel required** |
| C. PSP split payments | Gateway splits one charge into platform fee and teacher share | Funds never rest in platform account | Needs gateway support per market (section 5) |

Recommended default for design: B or C with a **hold-until-session-completed** rule (a ledger state, "held", then "releasable", then "paid out"), because it gives refund control. "Escrow" here is a ledger and release policy, not a claim that any gateway offers legal escrow. The Stripe Connect page does not mention escrow; its closest feature is separate charges and transfers that let a platform control when funds reach a seller (https://stripe.com/connect, 2026-12-09, Partially verified).

Fee benchmark: Preply 33% falling to 18%, 100% on trial lesson (https://help.preply.com/en/articles/4171383, Partially verified); the platform fee is an owner decision (file 15 assumes 20% for modelling only).

Suggested ledger additions (extend, do not replace, the Order/Payment model): `session_bookings`, `ledger_entries` (held, released, refunded, fee, payout), `payout_batches`, `teacher_payout_accounts` (tokenised, KYC status), invoice type for platform fee vs. teacher service.

## 2. Gateway coverage per market
| Market | Candidate | Evidence | Status |
|---|---|---|---|
| KSA | Alinma Pay (interface and sandbox exist) | Repo doc 04: Alinma publishes no public merchant docs; split/payout capability unknown | Unverified |
| KSA | Moyasar | Pricing page 404; search summary: no published rates, sales-quoted; marketplace page says one charge can be split into platform fee and partner shares; refunds mada 24 h to 3 business days, credit cards 7-14 business days (https://moyasar.com/en/solutions/platforms-and-marketplaces/ , https://www.moyasar.com/en/resources/faqs) | Partially verified |
| KSA, GCC | HyperPay | Headquartered in Riyadh; lists UAE, Jordan, Oman, Qatar, Iraq, Lebanon, Bahrain, Egypt; lists a "HyperSplit" payout product with no details; pricing by enquiry (https://www.hyperpay.com) | Partially verified |
| UAE, Malaysia | Stripe | Stripe's country list shows Malaysia and UAE as supported; Indonesia "Preview" via sales; Saudi Arabia and Pakistan not listed for merchant accounts (https://stripe.com/global) | Partially verified |
| Pakistan, KSA payouts | Stripe cross-border payouts | Search results: Pakistan listed as payout recipient (PKR by wire); Saudi Arabia appears on Connect availability; conflicting secondary report that Pakistan merchants cannot onboard (docs.stripe.com/global-payouts/recipient-requirements) | Unverified (conflicting) |
| UK, US | Stripe | Not fetched individually; widely used but not confirmed this run | Unverified |
| Indonesia, Pakistan, Malaysia local rails | Local gateways/banks | Not researched | Unverified |

Stripe Connect fees (https://stripe.com/connect/pricing, Partially verified): $2 per monthly active connected account plus 0.25% + 25 cents per payout when the platform handles pricing. Mada interchange: sources conflict (fixed 50 halalas vs 0.70% under SAMA rulebook revisions); third-party fee guides quote 2.5% mada for Moyasar but are not Moyasar's own figures (search summary, Partially verified). Do not use any as a quote.

Design consequence: keep the gateway-agnostic core; add an optional `SplitCapable` and a separate `PayoutProvider` interface, so a market can use PSP split (C), or collection-only plus bank/rail payouts (B). Per market, decide with real quotes.

## 3. Tax and VAT
Principle: platform fee and the teacher's service are two supplies with potentially different taxability. The platform's role (agent vs. principal/deemed supplier) drives who invoices the parent.

| Market | Finding | Status |
|---|---|---|
| KSA | ZATCA guidelines treat electronic platform operators as deemed suppliers in defined cases. Professional-firm summaries: commission charged to a resident supplier generally attracts 15% VAT when both parties are resident; for a non-resident supplier the operator reverse-charges (B2B) or charges 15% (unregistered customer); as intermediary for an unregistered resident supplier, VAT is in the resale price and the commission is not separately charged (Grant Thornton 2026 and KPMG Dec 2025 summaries). Primary PDFs: https://zatca.gov.sa/en/HelpCenter/guidelines/Documents/Guideline-for-Persons-Liable-to-Pay-Tax-in-Special-Cases-Deemed-Suppliers.pdf and .../Guideline-on-Electronic-Commerce-under-VAT-Provisions.pdf (listed, not read in full). ZATCA's own rules page returned navigation only | Partially verified |
| KSA invoices | Repo already issues Phase 1 simplified invoices with credit notes. Marketplace needs: invoice for platform fee, and (if principal) invoice for the whole session; Phase 2 (integration) is listed as future in docs/04-backend-architecture-and-api.md | Verified for repo; rules Partially verified |
| UAE | VAT standard rate 5%; education zero-rating only for qualifying institutions with recognised curricula and applied narrowly; other providers standard-rated (PwC/FTA June 2026 guide summary; https://www.pwc.com/m1/en/tax/documents/2026/vat-guide-for-the-education-sector.pdf) | Partially verified |
| Malaysia | Service tax on digital services by foreign providers 8% since 1 Mar 2024; registration threshold RM500,000 per 12 months; online platforms facilitating sales are a category (KPMG/Deloitte/PwC summaries; RMCD guide not read) | Partially verified |
| Indonesia | VAT on cross-border digital services under PMSE since 1 Jul 2020; statutory 12% on 11/12 base (effective 11%) per DGT; new collection mechanism SPP-TDLN from 25 Sep 2026 via banks/payment providers (https://www.pajak.go.id/en/about-tax/spp-tdln ; search snippet of official page). Whether live tutoring counts as a digital service is not established | Partially verified |
| Pakistan | Sales-tax withholding duties on payment intermediaries, couriers and online marketplaces for digitally ordered goods/services; rate reports differ (1% vs 2%, different dates); no result on services or on Raast treatment (FBR SRO 1775 of 10 Sep 2025 PDF listed; news Feb 2026) | Partially verified; rates Unverified |
| UK | Private tuition may be exempt (VAT Act 1994 Sch 9 Group 6 Item 2) for sole proprietors/partnerships, not generally limited companies; exemption is narrow and online-platform treatment is contested (HMRC VAT Education Manual VATEDU40200; tribunal Generic Maths Ltd [2025] UKFTT 460, outcome not read). Online marketplace VAT rules found concern goods and digital services to consumers; whether they reach tutoring marketplaces is unconfirmed (https://www.gov.uk/guidance/the-vat-rules-if-you-supply-digital-services-to-private-consumers) | Partially verified |
| US | Marketplaces/TPSOs file Form 1099-K when a payee exceeds $20,000 and 200 transactions; card processors report regardless of threshold (https://www.irs.gov/businesses/understanding-your-form-1099-k). Stripe Connect advertises 1099 generation (https://stripe.com/connect). State sales tax on tutoring: not researched | Partially verified; state tax Unverified |

Recommendation: engage a tax adviser per launch market before launch; build invoice types and a `tax_treatment` field per booking so rules are data, not code.

## 4. Payout rails and teacher/scholar KYC
- Stripe Connect covers KYC/AML onboarding, sanctions screening, payouts to bank accounts or debit cards, instant payouts (https://stripe.com/connect, Partially verified); available countries do not cover every target market (section 2).
- HyperSplit and Moyasar splitting exist but terms need quotes (Partially verified).
- Manual fallback: payout batches by bank transfer with a CSV/export approved by an admin. Local rails (SARIE/IBAN, Raast, DuitNow, Indonesian bank transfers, Faster Payments, ACH) were not researched: **Unverified**.
- KYC minimum for teachers (design, not a legal finding): legal name, national ID or passport, bank account in own name, tax identifier where required, existing credential check from the Experts module (docs/plan/20-revised-plan-and-phase-0-backlog.md), sanctions screening via provider, safeguarding checks for those teaching children (jurisdiction rules not researched: Unverified).
- Payout timing: release after session marked complete plus a dispute window (value is an owner decision).

## 5. Refunds, disputes, chargebacks
- Repo: admin refund via gateway API, refund record, credit note with ZATCA QR (docs/04-backend-architecture-and-api.md, Verified). Extend with partial refunds per booking and reversal of the teacher share (ledger entry) when funds are still held; clawback policy if already paid out.
- Policy skeleton (owner decision): no-show by teacher = full refund; no-show by learner = no refund; technical failure on platform = reschedule or refund; trial sessions per marketplace norms (Preply charges 100% fee on trial lessons, Partially verified).
- Gateway timelines: Moyasar mada 24 h-3 business days, credit cards 7-14 (Partially verified). Chargeback fees: a third-party source cites SAR 100 for Moyasar; not confirmed.
- Evidence for disputes: store booking, join logs from `LiveSessionService`, and attendance minutes; session recordings of minors are sensitive (research/13-child-safety-privacy-framework.md), so default off.
- Store rules: whether sessions bought inside the iOS/Android apps must use in-app purchase, or can use external payment for person-to-person live services, **was not verified** (App Review Guidelines and Play policy not read). Blocking item before mobile release; the Apple and Google commission figures in file 15 apply only to digital goods/subscriptions.

## 6. Minors as payers
- Design: the guardian account is always the payer and holds the payment instrument; child profiles cannot add instruments or see card data. Bookings for a child require guardian approval. Consent and data-handling rules for under-13s are in research/13-child-safety-privacy-framework.md (not re-verified here).
- Cardholder minimum age and local contracting-age rules for teen self-purchase: not researched, **Unverified**.
- Teacher-child contact: sessions only via platform-hosted rooms, no off-platform payment or contact (also prevents fee leakage).

## 7. Islamic-finance sensitivities (factual constraints, no rulings)
- Design stance: the platform offers no interest-bearing or credit features: no instalment plans with interest, no lending, no yield on held funds, no late-payment fees booked as income. This is a product constraint chosen to avoid the question, not a statement of what any scholar has ruled.
- Fees are stated up front and in plain terms (fixed percentage plus gateway pass-through); no hidden spreads.
- Where funds are held (section 1), the account type and bank are decisions for the owner and their appointed scholars/adviser; nothing in this paper asserts permissibility.
- Waqf or sponsorship flows (file 15) require a separate legal and scholarly review; not designed here.
- Card gateways and bank interchange are used as the market's standard rails; whether to use them is an owner/scholar decision.

## 8. Open items before build
1. Quotes and API docs from Alinma, Moyasar, HyperPay (split, payouts, refunds, fees).
2. Tax adviser per market; ZATCA primary PDFs read in full by the finance reviewer.
3. App-store policy on paid live sessions.
4. Payment-licence analysis for holding third-party funds in KSA and other markets.
5. Local payout rails for Pakistan, Malaysia, Indonesia, UK.
6. Owner decisions: platform fee, hold period, refund policy, launch markets.

## References (all seen 2026-12-09)
stripe.com/connect, stripe.com/connect/pricing, stripe.com/global, moyasar.com pages, hyperpay.com, help.preply.com/en/articles/4171383, zatca.gov.sa guideline PDFs, pajak.go.id SPP-TDLN page, irs.gov 1099-K page, gov.uk and HMRC VAT Education Manual pages, PwC/KPMG/Grant Thornton/Deloitte summaries as cited inline.

## Change log
- 2026-12-09 (R-14): cross-references replaced by paths (docs/04-backend-architecture-and-api.md, research/13 for consent and COPPA, docs/plan/20 for the plan). No content change.
