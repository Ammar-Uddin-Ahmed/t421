# Quran text data (Tanzil Project)

The Quran text is NOT typed or generated anywhere in this repository. It comes only from these two files, which the project owner downloads from https://tanzil.net/download/ (accepting the terms) and commits unchanged:

| File | Content |
|---|---|
| `quran-uthmani.xml` | Tanzil Quran text, Uthmani, XML output |
| `quran-data.xml` | Tanzil metadata, downloaded from http://tanzil.net/res/text/metadata/quran-data.xml (linked from https://tanzil.net/docs/Quran_Metadata). Checked on 4 Dec 2026: root `<quran type="metadata" version="1.0" copyright="(C) 2008-2009 Tanzil.info" license="cc-by">`, then `<suras>` with one `<sura index ayas start name tname ename type order rukus />` per surah (`type` is Meccan or Medinan; `ayas` is the verse count). It also carries juz, hizb, manzil, ruku, page and sajda tables, which the importer ignores. |

Plus `quran-uthmani.xml.sha256` (see below). Do not edit, re-save, re-encode or reformat these files; the Tanzil licence says changing the text is not allowed and the copyright header must stay.

## What is verified and what is not (4 Dec 2026)

- **Verified from tanzil.net:** the metadata file's location and structure (above), the download options on the download page, and the licence terms.
- **Not documented by Tanzil, so the parser is a guess until the real file is inspected:** the XML layout of the Quran TEXT download (element and attribute names, where the bismillah goes). Run `quran:import --inspect` first and compare; the attribute map is in `app/Services/QuranXmlParser.php`.
- The totals 114 surahs and 6,236 verses are not stated on the pages read; the metadata file lists 114 `sura` elements and the last surah starts at offset 6230 with 6 verses, which is consistent with 6,236.

## Download options chosen by the owner

- Quran text type: Uthmani (not "Uthmani (Minimal)")
- Output format: XML
- Include pause marks: ON
- Include sajdah signs: ON
- Include rub-el-hizb signs: OFF
- Sequential tanweens: OFF
- Tatweel below superscript alef: import both variants locally and keep the one that renders correctly in Amiri (iOS, Android, web); commit only the kept one.

## Import

From `backend/`:

```
# 1. Make the checksum file (run once, commit it with the data file)
sha256sum database/data/quran/quran-uthmani.xml > database/data/quran/quran-uthmani.xml.sha256
#    PowerShell: (Get-FileHash database/data/quran/quran-uthmani.xml -Algorithm SHA256).Hash.ToLower() | Set-Content -NoNewline database/data/quran/quran-uthmani.xml.sha256

# 2. Look at the structure first (writes nothing)
php artisan quran:import --inspect

# 3. Check everything without writing, then import
php artisan quran:import --dry-run
php artisan quran:import
```

The import refuses (non-zero exit, nothing written) if the checksum file is missing or different, or unless it finds exactly 114 surahs and 6,236 ayat and every surah's ayah count equals the metadata. It stores the text exactly as read, in one transaction, and is safe to re-run. Metadata fields that are not in `quran-data.xml` are left empty and reported.

To compare an old hardcoded string with the imported text (diacritics, tatweel and alef/hamza variants ignored for matching only):

```
php artisan quran:match --text="..."
php artisan quran:match --file=strings.txt   # one string per line
```

## Licence summary

Tanzil Project, Creative Commons Attribution 3.0. You may copy and distribute verbatim copies and use the text in any website or application, provided the source (Tanzil Project) is clearly indicated, a link to tanzil.net is made, and the copyright notice (the header comment of the data file) is kept. Changing the text is not allowed. Credit line used in the product: "Quran text: Tanzil Project, tanzil.net (CC BY 3.0)". Translations are a different licence and are not used. Commercial use is for the owner to confirm with Tanzil. The metadata file declares `license="cc-by"` and its own copyright attribute: credit it on the credits page too.
