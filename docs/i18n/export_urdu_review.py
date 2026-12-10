"""F-043: list every Urdu string with its English source for a human reviewer.

Usage (from the repository root): python docs/i18n/export_urdu_review.py
Writes docs/i18n/urdu-review.csv. Every row starts as DRAFT (machine translation, not checked). A reviewer fills in
the reviewed text and their name; the Urdu flag stays off until every row the release needs is reviewed (plan 20, D-18).
"""
import csv
import json
import re
import subprocess
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / "docs" / "i18n" / "urdu-review.csv"


def web_rows():
    ur = json.loads((ROOT / "backend" / "lang" / "ur.json").read_text(encoding="utf-8"))
    for english, urdu in ur.items():
        yield "backend/lang/ur.json", english, english, urdu


def app_rows():
    # Flatten both TypeScript string files with Node, so nested keys match exactly.
    script = (
        "const ts=require('typescript');const fs=require('fs');"
        "const load=f=>{const src=ts.transpileModule(fs.readFileSync(f,'utf8'),{compilerOptions:{module:1}}).outputText;"
        "const m={exports:{}};new Function('module','exports','require',src)(m,m.exports,require);return m.exports.default;};"
        "const flat=(o,p='')=>Object.entries(o).flatMap(([k,v])=>typeof v==='string'?[[p+k,v]]:flat(v,p+k+'.'));"
        "const en=Object.fromEntries(flat(load('mobile/src/i18n/en.ts')));"
        "console.log(JSON.stringify(flat(load('mobile/src/i18n/ur.ts')).map(([k,v])=>[k,en[k]??'',v])));"
    )
    out = subprocess.run(["node", "-e", script], cwd=ROOT, capture_output=True, text=True, encoding="utf-8", check=True,
                         env={**__import__("os").environ, "NODE_PATH": str(ROOT / "mobile" / "node_modules")})
    for key, english, urdu in json.loads(out.stdout):
        yield "mobile/src/i18n/ur.ts", key, english, urdu


def main():
    rows = list(web_rows()) + list(app_rows())
    with OUT.open("w", encoding="utf-8-sig", newline="") as f:
        w = csv.writer(f)
        w.writerow(["file", "key", "english", "urdu_draft", "status", "reviewed_urdu", "reviewer", "notes"])
        for file, key, english, urdu in rows:
            placeholders = sorted(set(re.findall(r":[a-z_]+|\{\{\w+\}\}", english)))
            note = ("keep " + " ".join(placeholders)) if placeholders else ""
            w.writerow([file, key, english, urdu, "DRAFT", "", "", note])
    print(f"{len(rows)} Urdu strings written to {OUT.relative_to(ROOT)}")


if __name__ == "__main__":
    main()
