import json, re, sys

reg = open('docs/research/07-master-feature-register.md', encoding='utf-8').read()
rows = {}
sec = None
for l in reg.split('\n'):
    m = re.match(r'## ([A-Z]2?)\. ', l)
    if m:
        sec = m.group(1)
    m = re.match(r'\| (F-\d+A?) \| ([^|]+) \|', l)
    if m:
        last = l.rstrip(' |').split(' | ')[-1].strip()
        if sec == 'G2':
            st = 'oos'
        elif last.startswith('Merged'):
            st = 'merged'
        elif last.startswith('Not found'):
            st = 'not'
        else:
            st = 'part'
        note = ''
        if st == 'part':
            t = re.sub(r'\*\*|`', '', last)
            t = re.sub(r'^(Partial|Shell|Built|Seed-demo)[^:]*:?\s*', '', t)
            t = re.split(r'[;.]| Wave 1, | · ', t)[0].strip()
            t = re.sub(r'\s*\((O|F)-[^)]*\)', '', t)
            note = t[:140]
            if not note:
                note = 'Screen or structure only'
        rows[m.group(1)] = {'id': m.group(1), 'name': m.group(2).strip(), 'st': st, 'note': note}

NOTES = {
    'F-001': 'Tanzil text loaded with its checksum; reader behind an off flag',
    'F-010': 'Kids screen behind an off flag, no content',
    'F-012': 'Last-read only, behind the off reader flag',
    'F-016': 'Screen behind an off flag; no teacher inbox',
    'F-096': 'Offline row behind an off flag; no packs',
    'F-030': 'Dialects table and one demo phrase',
    'F-031': 'Dialect variants table, demo content only',
    'F-036': 'Speaking screen behind an off flag; no speech service',
    'F-017': 'Screen off; a text matcher exists as a base',
    'F-018': 'Screen behind an off flag',
    'F-116': 'Voice-commands flag only',
    'F-060': 'No AI backend; children refused by a hard server rule',
    'F-037': 'Screen only; children refused by a hard server rule',
    'F-065': 'Flag only',
    'F-102': 'Sandbox payments, refunds and VAT invoices; VAT and CR numbers are placeholders',
    'F-110': 'Booking screen behind an off flag',
    'F-113': 'Course outcomes and read-side lesson unlock only',
    'F-115': 'Progress summary and tutor roster only',
    'F-117': 'Kids screen behind an off flag',
    'F-105': 'Player with chapters, DRAFT captions, transcript, vocabulary, materials, reviewer and resume; DEMO for Lisan Pro only',
    'F-071': 'Parent portal with progress and consent; verification method waits for counsel',
    'F-097': 'Two websites by host name; parity with mobile not reached',
    'F-100': 'Reset, verification, token expiry, devices list, staff MFA',
    'F-104': 'App profile per app, two sites, two distinct mobile builds; no per-app content scope',
    'F-062': 'Credential checks with expiry, verified-only teaching and review, adult star ratings',
    'F-043': 'Urdu on all four surfaces behind an off flag; 188 machine-drafted strings marked DRAFT; review and font decisions open',
    'F-098': 'Free orders, scholarships behind an off flag, plan tiers with no prices; prices and criteria are the owner\'s',
    'F-095': 'Automated WCAG 2.2 AA audit clean on both websites and both app web builds, both languages; statement published; screen-reader testing by people and app text size open',
    'F-093': 'AI refused for children by a code rule; moderation designed, not built',
    'F-090': 'No tracking SDK; Google Fonts removed; list published; video embeds open',
    'F-101': 'Report, block, moderation queue; chat closed to children',
    'F-103': 'Server flags per environment and app, audited',
    'F-038': 'Off by default; children can never join; provider not chosen',
    'F-081': 'Opt-in, children never listed, one board per app',
    'F-092': 'Age bands, versioned consent, parent sign-up gated off',
    'F-094': '5 roles incl. verified scholars, staff MFA, audit log',
    'F-039': 'Named reviewer and date on phrases, board content and lessons',
    'F-058A': 'Per-school approval rules enforced; policy is the board\'s',
    'F-061': 'Adults ask a verified scholar; children refused; flag off',
    'F-063': 'Review and versioned approval workflow for all content types',
    'F-066': 'Report an error; scholars accept (withdraw) or dismiss; flag off',
    'F-099': 'Depictions blocked by a server rule; guideline is the board\'s',
    'F-109': 'Scholar portal: review queue, questions, reports',
}
for k, v in NOTES.items():
    if k in rows and rows[k]['st'] == 'part':
        rows[k]['note'] = v

phases = [
    ('2', 'Approved sources and review workflow', ['F-063', 'F-066', 'F-039', 'F-105']),
    ('3', 'Quran learning depth', ['F-001', 'F-002', 'F-003', 'F-004', 'F-005', 'F-006', 'F-007', 'F-008', 'F-009', 'F-010', 'F-011', 'F-012', 'F-013', 'F-014', 'F-015', 'F-016', 'F-019', 'F-021', 'F-023', 'F-096']),
    ('4', 'Arabic app and speech service', ['F-030', 'F-031', 'F-032', 'F-033', 'F-034', 'F-035', 'F-036', 'F-017', 'F-018', 'F-020', 'F-022', 'F-040', 'F-041', 'F-044', 'F-045', 'F-116']),
    ('5', 'New Islamic content (only through the board)', ['F-050', 'F-051', 'F-052', 'F-053', 'F-054', 'F-055', 'F-056', 'F-057', 'F-058', 'F-058A', 'F-059', 'F-099', 'F-106', 'F-107', 'F-108']),
    ('6', 'AI service', ['F-060', 'F-037', 'F-061', 'F-064', 'F-065', 'F-093']),
    ('7', 'Experts, live sessions, payments', ['F-062', 'F-038', 'F-102', 'F-109', 'F-110', 'F-111']),
    ('8', 'LMS and institutions', ['F-070', 'F-073', 'F-072', 'F-074', 'F-075', 'F-076', 'F-112', 'F-113', 'F-115']),
    ('9', 'Gamification and social', ['F-080', 'F-081', 'F-082', 'F-083', 'F-086', 'F-114']),
    ('10', 'Hardening, launch and cross-cutting', ['F-043', 'F-071', 'F-090', 'F-091', 'F-092', 'F-094', 'F-095', 'F-097', 'F-098', 'F-100', 'F-101', 'F-103', 'F-104', 'F-117']),
]
used = [f for _, _, ids in phases for f in ids]
counted = [k for k, v in rows.items() if v['st'] in ('part', 'not')]
missing = sorted(set(counted) - set(used))
extra = sorted(set(used) - set(counted))
assert not missing and not extra and len(used) == len(set(used)), (missing, extra)

data = [{'phase': p, 'title': t, 'items': [rows[f] for f in ids]} for p, t, ids in phases]
part = sum(1 for f in counted if rows[f]['st'] == 'part')
notn = sum(1 for f in counted if rows[f]['st'] == 'not')
print(len(counted), part, notn, file=sys.stderr)

tpl = open(sys.argv[1], encoding='utf-8').read()
out = tpl.replace('/*DATA*/[]', json.dumps(data, ensure_ascii=False)).replace('{{TOTAL}}', str(len(counted))).replace('{{PART}}', str(part)).replace('{{NOT}}', str(notn))
open(sys.argv[2], 'w', encoding='utf-8', newline='\n').write(out)
