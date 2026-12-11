"""
Option F ornament ("medallion and dome arch"): one source for the web assets and the mobile geometry.

    python docs/brand/art/make_ornament.py

Writes
  backend/public/art/medallion.svg        glowing gold medallion, for dark and accent surfaces
  backend/public/art/medallion-light.svg  deep-gold medallion, for light grounds (tints, paper)
  backend/public/art/lattice.svg          one tile of the star-and-cross lattice (gold line; the glow is a CSS drop-shadow)
  backend/public/art/lattice-light.svg    the same tile in deep gold
  backend/public/art/dome-mask.svg        the dome (onion arch) silhouette, used as a CSS mask by .arch and .arch-sm
  backend/public/art/dome-line.svg        the double gold outline that sits just inside that silhouette
  mobile/src/theme/ornament.ts            the same geometry as path strings for react-native-svg

Colours are the brand book v5 values only: gold #C9A24B, light gold #E4CD94, deep gold #8A6A1F.
No text of any kind is drawn: the ornament is pure geometry.
"""
import math, os

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "..", ".."))
WEB = os.path.join(ROOT, "backend", "public", "art")
MOB = os.path.join(ROOT, "mobile", "src", "theme", "ornament.ts")
os.makedirs(WEB, exist_ok=True)

GOLD, LGOLD, DGOLD = "#C9A24B", "#E4CD94", "#8A6A1F"


def f(v):
    return f"{v:.2f}".rstrip("0").rstrip(".")


def poly(pts):
    return "M" + "L".join(f"{f(x)} {f(y)}" for x, y in pts) + "Z"


def starpoly(R, n, k, rot=0.0):
    return poly([(R * math.cos(rot + 2 * math.pi * (j * k % n) / n - math.pi / 2),
                  R * math.sin(rot + 2 * math.pi * (j * k % n) / n - math.pi / 2)) for j in range(n)])


def star8(cx, cy, R):
    ri = R * math.cos(math.pi / 4) / math.cos(math.pi / 8)
    return poly([(cx + (R if k % 2 == 0 else ri) * math.cos(k * math.pi / 8 - math.pi / 2),
                  cy + (R if k % 2 == 0 else ri) * math.sin(k * math.pi / 8 - math.pi / 2)) for k in range(16)])


def sparkle(cx, cy, r):
    k = r * 0.28
    return poly([(cx, cy - r), (cx + k, cy - k), (cx + r, cy), (cx + k, cy + k), (cx, cy + r), (cx - k, cy + k), (cx - r, cy), (cx - k, cy - k)])


# ------------------------------------------------------------------ medallion geometry, radius 100 around (0, 0)
STARS = [starpoly(93, 12, 5), starpoly(60, 12, 5, math.pi / 12)]
RINGS = [(100, 2.2), (95.5, 1.0), (34, 1.4)]
DOTS = [(110 * math.cos(2 * math.pi * i / 60), 110 * math.sin(2 * math.pi * i / 60), 1.6 if i % 2 == 0 else 0.9) for i in range(60)]
SPARKLES = "".join(
    sparkle(78 * math.cos(2 * math.pi * i / 12 - math.pi / 2), 78 * math.sin(2 * math.pi * i / 12 - math.pi / 2), 5)
    + sparkle(47 * math.cos(2 * math.pi * i / 12 - math.pi / 2 + math.pi / 12), 47 * math.sin(2 * math.pi * i / 12 - math.pi / 2 + math.pi / 12), 3.5)
    for i in range(12))


def petals():
    out = []
    for i in range(16):
        a = 2 * math.pi * i / 16
        p0 = (5 * math.cos(a), 5 * math.sin(a))
        p1 = (25 * math.cos(a), 25 * math.sin(a))
        c1 = (17 * math.cos(a - 0.2), 17 * math.sin(a - 0.2))
        c2 = (17 * math.cos(a + 0.2), 17 * math.sin(a + 0.2))
        out.append(f"M{f(p0[0])} {f(p0[1])}Q{f(c1[0])} {f(c1[1])} {f(p1[0])} {f(p1[1])}Q{f(c2[0])} {f(c2[1])} {f(p0[0])} {f(p0[1])}Z")
    return "".join(out)


PETALS = petals()
DOTS_PATH = "".join(f"M{f(x - r)} {f(y)}a{f(r)} {f(r)} 0 1 0 {f(2 * r)} 0a{f(r)} {f(r)} 0 1 0 {f(-2 * r)} 0Z" for x, y, r in DOTS)


def medallion_svg(light):
    line_a, line_b, line_c = (LGOLD, GOLD, DGOLD) if not light else (GOLD, DGOLD, DGOLD)
    halo = 0.42 if not light else 0.22
    blur = 2.4 if not light else 1.4
    core = "" if light else "".join(f'<path d="{d}" stroke="{LGOLD}" stroke-width="0.8" opacity="0.9"/>' for d in STARS)
    rings = "".join(f'<circle r="{r}" stroke="url(#m)" stroke-width="{w}"/>' for r, w in RINGS)
    stars = "".join(f'<path d="{d}" stroke="url(#m)" stroke-width="3"/>' for d in STARS)
    return f'''<svg xmlns="http://www.w3.org/2000/svg" width="480" height="480" viewBox="-120 -120 240 240" fill="none">
<defs>
<linearGradient id="m" gradientUnits="userSpaceOnUse" x1="-100" y1="-100" x2="100" y2="100"><stop offset="0" stop-color="{line_a}"/><stop offset=".5" stop-color="{line_b}"/><stop offset="1" stop-color="{line_c}"/></linearGradient>
<radialGradient id="h"><stop offset="0" stop-color="{GOLD}" stop-opacity="{halo}"/><stop offset=".55" stop-color="{GOLD}" stop-opacity="{halo * 0.3:.3f}"/><stop offset="1" stop-color="{GOLD}" stop-opacity="0"/></radialGradient>
<filter id="g" x="-20%" y="-20%" width="140%" height="140%"><feGaussianBlur stdDeviation="{blur}" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
</defs>
<circle r="119" fill="url(#h)"/>
<g filter="url(#g)">
<path d="{DOTS_PATH}" fill="url(#m)"/>
{rings}{stars}{core}
<path d="{SPARKLES}" fill="{line_a}"/>
<path d="{PETALS}" fill="url(#m)"/>
<circle r="6" fill="{line_a}"/>
</g>
</svg>
'''


# ------------------------------------------------------------------ lattice tile (72 x 72): stars on the corners, a cross in the middle
T = 72


def lattice_paths():
    R = T / 2
    stars = "".join(star8(x, y, R * 0.98) for x in (0, T) for y in (0, T))
    c, a, b = T / 2, T * 0.12, T * 0.3
    cross = poly([(c - a, c - b), (c + a, c - b), (c + a, c - a), (c + b, c - a), (c + b, c + a), (c + a, c + a), (c + a, c + b), (c - a, c + b), (c - a, c + a), (c - b, c + a), (c - b, c - a), (c - a, c - a)])
    return stars + cross


LATTICE = lattice_paths()


def lattice_svg(color):
    return f'<svg xmlns="http://www.w3.org/2000/svg" width="{T}" height="{T}" viewBox="0 0 {T} {T}"><path d="{LATTICE}" fill="none" stroke="{color}" stroke-width="1"/></svg>\n'


# ------------------------------------------------------------------ dome (onion arch)
def dome_d(x, y, w, h, closed=False):
    st = w * 0.045
    ys = y + w * 0.78
    d = (f"M{f(x)} {f(y + h)}L{f(x)} {f(ys)}L{f(x - st)} {f(ys)}"
         f"C{f(x - st - w * 0.1)} {f(ys - w * 0.34)} {f(x + w * 0.26)} {f(y + w * 0.24)} {f(x + w / 2)} {f(y)}"
         f"C{f(x + w * 0.74)} {f(y + w * 0.24)} {f(x + w + st + w * 0.1)} {f(ys - w * 0.34)} {f(x + w + st)} {f(ys)}"
         f"L{f(x + w)} {f(ys)}L{f(x + w)} {f(y + h)}")
    return d + ("Z" if closed else "")


# Silhouette: 100 wide, 400 tall so it can be sized "100% auto" from the top and still reach the bottom of any frame up to 1:4.
DOME_MASK = dome_d(11, 2, 78, 398, closed=True)
DOME_OUTER = dome_d(14.5, 6.5, 71, 400)
DOME_INNER = dome_d(19.5, 13.5, 61, 400)


def dome_mask_svg():
    return f'<svg xmlns="http://www.w3.org/2000/svg" width="100" height="400" viewBox="0 0 100 400"><path d="{DOME_MASK}" fill="#000"/></svg>\n'


def dome_line_svg():
    return f'''<svg xmlns="http://www.w3.org/2000/svg" width="100" height="400" viewBox="0 0 100 400" fill="none">
<defs>
<linearGradient id="d" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="{LGOLD}"/><stop offset=".2" stop-color="{GOLD}"/><stop offset="1" stop-color="{DGOLD}"/></linearGradient>
<filter id="g" x="-20%" y="-5%" width="140%" height="110%"><feGaussianBlur stdDeviation="0.9" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
</defs>
<g filter="url(#g)" stroke="url(#d)" stroke-linejoin="round">
<path d="{DOME_OUTER}" stroke-width="2.2" vector-effect="non-scaling-stroke"/>
<path d="{DOME_INNER}" stroke-width="1" vector-effect="non-scaling-stroke"/>
</g>
</svg>
'''


files = {
    "medallion.svg": medallion_svg(False),
    "medallion-light.svg": medallion_svg(True),
    "lattice.svg": lattice_svg(GOLD),
    "lattice-light.svg": lattice_svg(DGOLD),
    "dome-mask.svg": dome_mask_svg(),
    "dome-line.svg": dome_line_svg(),
}
for name, body in files.items():
    with open(os.path.join(WEB, name), "w", encoding="utf-8", newline="\n") as fh:
        fh.write(body)

ts = f'''/**
 * Option F ornament geometry ("medallion and dome arch"), generated by docs/brand/art/make_ornament.py. Do not edit by hand:
 * change the generator and run it again, so the web assets in backend/public/art stay identical.
 * Medallion paths are drawn at radius 100 around (0, 0); the lattice tile is {T} x {T}.
 */
export const MEDALLION = {{
  stars: {STARS!r},
  rings: {[list(r) for r in RINGS]!r} as [number, number][],
  dots: {DOTS_PATH!r},
  sparkles: {SPARKLES!r},
  petals: {PETALS!r},
}};

export const LATTICE_TILE = {T};
export const LATTICE_PATH = {LATTICE!r};

/** Onion-dome outline in a box at (x, y) of width w reaching down to y + h. closed adds the base for a filled shape. */
export function domePath(x: number, y: number, w: number, h: number, closed = false): string {{
  const st = w * 0.045;
  const ys = y + w * 0.78;
  const n = (v: number) => Math.round(v * 100) / 100;
  const d =
    `M${{n(x)}} ${{n(y + h)}}L${{n(x)}} ${{n(ys)}}L${{n(x - st)}} ${{n(ys)}}` +
    `C${{n(x - st - w * 0.1)}} ${{n(ys - w * 0.34)}} ${{n(x + w * 0.26)}} ${{n(y + w * 0.24)}} ${{n(x + w / 2)}} ${{n(y)}}` +
    `C${{n(x + w * 0.74)}} ${{n(y + w * 0.24)}} ${{n(x + w + st + w * 0.1)}} ${{n(ys - w * 0.34)}} ${{n(x + w + st)}} ${{n(ys)}}` +
    `L${{n(x + w)}} ${{n(ys)}}L${{n(x + w)}} ${{n(y + h)}}`;
  return closed ? `${{d}}Z` : d;
}}
'''.replace("'", "'")
# Python repr uses single quotes; the mobile lint prefers single quotes too.
with open(MOB, "w", encoding="utf-8", newline="\n") as fh:
    fh.write(ts)
print("ok")
