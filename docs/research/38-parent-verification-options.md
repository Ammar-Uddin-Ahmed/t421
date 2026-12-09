# 38 Parent verification options by market (for counsel)

Status: draft for counsel, 9 December 2026. Not legal advice. Sources and verification status are in file 13 section 3 (this note summarises it and adds the interim decision). Nobody has been contacted.

## Interim decision (owner, 9 Dec 2026)

- Phase 1 uses **email-confirmed parent consent**: the parent account must confirm its email address through a signed link before it can give consent. Each consent stores the time, the policy version, the method (`email_verified_parent`) and the declarations, and can be withdrawn.
- This is a **placeholder**. Release gate (plan 20 section 13): parent registration is not enabled for real children in any live environment until counsel decides the verification method per market.

## Options compared

| Method | What it proves | Friction | Main weakness |
|---|---|---|---|
| Email-confirmed account (current) | Someone controls the email address | Very low | Does not show the person is an adult or the parent. In the US it matches "email plus" only if a confirming step is added, and email plus is limited to internal use with no disclosure to third parties (file 13 s3.1). |
| Card verification (small refunded authorisation, holder notified) | Someone holds a payment card | Low to medium | A child can use a parent's card; excludes families without cards. Recognised as a US method where the holder is notified (summaries, not the rule text: file 13). |
| Government ID check (document, optional selfie) | Identity and age of the adult | High | Collects sensitive ID data that must be deleted promptly; a selfie match adds biometric risk. Fallback only. |
| Signed consent form | A signature | High, slow | Easy to forge; manual review. Useful for schools or unbanked families. |
| Video call with trained staff | A person spoke to staff | High | Does not scale. |
| Knowledge-based questions | Knowledge of credit-file facts | Medium | Realistic only in the US. |
| SMS confirmation to the parent's phone | Control of a phone number | Low | Same limits as email plus in the US. |
| School-delivered consent | School acts for the parent | Low for parents | Only for a school mode; different legal basis. |

## By market (as recorded in file 13 s3; proposals for counsel)

| Market | What the law asks (file 13 reading) | Is email-confirmed enough? | Proposal in file 13 |
|---|---|---|---|
| US (COPPA, under 13) | Verifiable parental consent by a method reasonably calculated to ensure the parent consents. Email plus allowed only for internal use with no disclosure. | Probably not as built: there is no confirming second step, and leaderboards or voice AI may go beyond internal use. Counsel to decide. | Card verification with holder notification; ID check as fallback. |
| EU (GDPR Art. 8, national age 13 to 16) | Consent given or authorised by the holder of parental responsibility, with "reasonable efforts" to verify, given available technology. No method prescribed. | Possibly for low-risk processing after a DPIA. Religious learning activity may be special-category data, which raises the risk. | Email confirmation plus card verification for under-16. |
| UK (UK GDPR, age 13; Children's Code) | Reasonable efforts scaled to risk. | As EU; counsel to decide. | As EU for under-13. |
| KSA (PDPL and Executive Regulations) | Guardian consent for those lacking capacity; no method prescribed (file 13: partly verified). | Unclear; evidence of guardianship may be needed. | Card plus explicit guardian declaration; a local ID route only if counsel confirms. Consent in Arabic. |
| UAE (Child Digital Safety law) | Proportionate age verification; the Cabinet will set consent methods (not yet identified). | Unclear until the Cabinet decision. | Card plus declaration now; revisit when methods are set. |

## Questions for counsel

1. For each market, which method is acceptable for a Quran and Arabic learning app for children, given that the activity may reveal religion?
2. Does a private leaderboard among a family's own children, or the reader's progress events, count as "internal use" for US email plus?
3. Is a guardian declaration plus card verification sufficient evidence of guardianship in KSA and the UAE?
4. Must consent be repeated when the policy version changes (built: yes, an older version stops counting)?
