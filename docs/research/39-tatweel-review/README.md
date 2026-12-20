# 39 Tatweel review pack (for a qualified reviewer)

Prepared 9 December 2026. **No variant has been chosen.** The stored text in `backend/database/data/quran/quran-uthmani.xml` is unchanged and stays verbatim (Tanzil licence: changing the text is not allowed).

## What differs

Tanzil offers the Uthmani text with or without a tatweel (U+0640) placed below each superscript (dagger) alef (U+0670).

- **Stored in the app:** downloaded without that option (SHA-256 `5ea5cbab9b4d031613a819a70822aff75e7c4500dea4946fc554b1bf84b7468a`).
- **Variant:** `quran-uthmani-tatweel-variant.xml` in this folder, downloaded from Tanzil on 9 Dec 2026 with the same options plus the tatweel option, unchanged (SHA-256 `8c5aeae20363a98f6963720d29fce040ca8b56a8e75f8b564c257fce7f6d0417`). It is **not** imported.
- Checked by script: removing every tatweel that sits directly before a superscript alef in the variant gives the stored file exactly, byte for byte, and the copyright headers are identical. So this is the only difference.
- The stored file's own 812 tatweels (in other positions) are the same in both files.

## Counts

| Measure | Count |
|---|---|
| Tatweels added in the variant | 6,036 |
| Words affected | 5,899 |
| Distinct word forms affected | 1,707 |
| Ayat affected | 3,484 of 6,236 |
| Surahs affected | all 114 |
| Bismillah lines affected (the `bismillah` attribute shown above surahs 2 to 114, except 9) | 112 of 112 |

Most frequent affected words (first place each occurs): 2:33 (175 times), 2:25 (156), 2:21 (142), 1:1 (133), 2:5 (133), 2:44 (78), 2:85 (77 and 70), 2:35 (64), 1:2 (61). The rendering page shows these words in both forms.

## Files

- `all-differences.csv`: every affected word (surah, ayah, field, word number, stored word, variant word). Opens in Excel (UTF-8).
- `rendering-amiri-quran.html`: the 20 most frequent affected words and the first 12 affected ayat, side by side, in Amiri Quran (loaded from Google Fonts). Open it in each target browser.
- `rendering-amiri-quran.png`: screenshot of that page in Microsoft Edge (Chromium) on Windows 11, 9 Dec 2026.

## Not yet tested

- iOS and Android rendering (the mobile app currently uses Amiri, not Amiri Quran).
- Other browsers (Safari, Firefox).
- The Amiri Quran licence (brand guide file 37 s5: to be verified).

## For the reviewer to decide

Which variant renders correctly with the chosen Quran font on web, iOS and Android. If the variant is chosen, the swap is: replace the data file with the variant file unchanged, regenerate the checksum and re-import. No text is edited by hand in either case.

Quran text: Tanzil Project, tanzil.net (CC BY 3.0), copied verbatim.
