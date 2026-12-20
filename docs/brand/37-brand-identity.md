# Lisan Brand Identity

Quran learning and Arabic learning, one family. Draft for owner approval, 9 December 2026.

**Rule zero:** where the app already defines a colour, font, logo or icon, the existing value wins. The values below fill gaps and set the rules. Light mode only.

## 1. Brand architecture

- **Master brand:** Lisan (لسان, "tongue, language").
- **Two products, four surfaces:**

| Product | Web | Mobile | Accent | Focus |
|---|---|---|---|---|
| Lisan Quran | Quran web app | Quran mobile app | Emerald | Reading, understanding, tajweed, memorization |
| Lisan Pro (Arabic) | Arabic web app | Arabic mobile app | Teal | Accent-first Arabic courses, conversation |

- One family, two accents. Both apps share the same palette, type, components and voice. Only the accent, icon colour and home content differ.
- Where the web and mobile values of an accent differ, the web matches mobile (the approved Dec 7 Home is mobile).
- The Arabic app is called "Lisan Pro" today. Whether to rename it "Lisan Arabic" is an owner decision (section 12).

## 2. Promise and personality

**Promise:** Learn the Quran and Arabic with confidence: authentic, guided, and safe for every age.

**Personality:** trustworthy, calm, warm, encouraging, scholarly without being stiff.

**Not:** flashy, gambling-like, childish, preachy.

## 3. Voice

| Do | Don't |
|---|---|
| Short, clear sentences. Praise effort, not only score. | Guilt ("You lost your streak!"). |
| Name the source for any religious statement. | Claim a ruling or fatwa. Send those to a scholar. |
| Greet respectfully ("Assalamu alaikum") in welcome moments. | Overuse religious phrases as decoration. |
| Give Arabic terms with a translation. | Slot-machine language: jackpot, spin, lucky, loot. |
| Kids: simple words, one idea per screen. | Talk down to teens or adults. |

## 4. Colour (existing tokens win)

| Role | Value | Use |
|---|---|---|
| Quran accent (emerald) | Existing mobile value; proposed #0F6B4F | Lisan Quran headers, primary surfaces |
| Pro accent (teal) | Existing mobile value | Lisan Pro headers, primary surfaces |
| Deep emerald | #0A4A37 | Text on light, pressed states |
| Gold | #C9A227 | Primary action and highlights in both apps (use dark text on gold) |
| Ivory | #FAF8F2 | Page background |
| Sage tint | #E8F1EC | Cards, soft sections |
| Ink | #1B2B25 | Body text |
| Success / Warning / Error | #2E7D5B / #C77D12 / #B3402F | Status |

- **Gold is the action colour only.** It is not an app accent.
- **Contrast:** body text at least 4.5:1, large text at least 3:1. Never put white text on gold.
- **No dark mode.**

## 5. Typography

| Use | Proposed | Note |
|---|---|---|
| Latin UI | Inter, or the current font if it already reads as professional | The old font looked childish. Prefer a neutral, professional face. |
| Arabic UI | IBM Plex Sans Arabic | Check the licence before shipping. |
| Quran text | A Uthmani font (KFGQPC Hafs) | **Licence unverified.** Do not ship until the terms are in writing. Interim: Amiri Quran, licence to be verified. |
| Urdu | Noto Nastaliq Urdu | Nastaliq needs generous line height. |

- Quran text is larger than UI text, with generous line height.
- No faux bold and no letter spacing on Arabic.
- Kids experience: type two steps larger.
- **Always separate** Quran text, translation and AI explanation, each in its own labelled block ("Quran (Arabic text)", "Translation", "Explanation").
- Stored Quran text is never edited. Rendering differences are handled at display time.

## 6. Logo

- **Lockup:** Latin "Lisan" with Arabic "لسان".
- **Mark concept:** an abstract, non-figurative mark, for example a pen nib (qalam) shaping the letter lam inside a rounded square. A concept only: final artwork needs a designer and owner approval.
- **Variants:** Lisan Quran (emerald accent), Lisan Pro (teal accent), master Lisan (emerald).
- **Clear space:** the height of the "L" on every side. Minimum size 24 px.
- **Never in a logo:** human or animal figures, Prophets, Quranic verses or the name of Allah.
- Use the existing logo and icon files until final artwork is approved. Code must not generate a new logo.

## 7. Imagery and illustration

- Allowed: soft geometric patterns (4 to 8% opacity), lanterns, books, pens, architecture silhouettes, non-sacred calligraphy.
- **Prophets, Companions, angels:** no depiction. Content guidelines come from the scholarly board (P0-20).
- **Kids' guide character:** non-human only, subject to board approval.
- **Quranic text:** not used as decoration, texture, confetti, stickers or shareable memes until the board rules.

## 8. Components and motion

- Rounded cards (16 to 20 px radius), rounded green header, overlapping Continue card, floating tab bar. Gold for the primary action.
- Motion is gentle: 150 to 250 ms. No confetti bursts, spins or slot-machine reveals. Rewards are calm: a badge unlocks.
- Tap targets at least 48 px. Respect "reduce motion".
- New screens reuse existing components and the approved Dec 7 style. Do not invent new visual patterns.

## 9. Three experiences, one system

| Experience | Differences |
|---|---|
| Kids | Larger type, more illustration, simpler navigation, no public leaderboards by default |
| Teens | Missions and challenges, moderated groups |
| Adults | Denser layouts, scholar and course focus |

Age bands are a proposal for counsel review. The palette stays the same.

## 10. Language and accessibility

- Arabic and Urdu mirror the layout right to left. Mirror directional icons, not logos or Quran text.
- Quran verse numbers use a distinct marker.
- Screen-reader labels on every control. Never rely on colour alone.

## 11. Do not

- Use dark mode.
- Put white text on gold, or low-contrast text on the accent header.
- Invent a logo, mascot or font in code.
- Present a translation or AI explanation as original Quran text.
- Use gambling-style visuals, countdown pressure or guilt messages with children.

## 12. Open decisions

1. Rename "Lisan Pro" to "Lisan Arabic"?
2. Who designs the final logo artwork?
3. Domains and store listings for the four surfaces.
4. Quran font licence (KFGQPC terms unread).
5. Kids' character and any depiction rules: scholarly board.
6. Final accent values: confirm the existing mobile values for emerald and teal.
