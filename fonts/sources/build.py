"""Builds Sav Cipresso (OTF, TTF, WOFF2) from shapes.py.   python3 sources/build.py   needs fonttools, brotli and macOS."""
import json, os, subprocess, tempfile, unicodedata
from fontTools.agl import toUnicode
from fontTools.feaLib.builder import addOpenTypeFeaturesFromString
from fontTools.fontBuilder import FontBuilder
from fontTools.pens.cu2quPen import Cu2QuPen
from fontTools.pens.t2CharStringPen import T2CharStringPen
from fontTools.pens.ttGlyphPen import TTGlyphPen
from shapes import ASC, CAP, DESC, XH, Curve, glyphs, hole, outline, rect

FAMILY, VERSION = 'Sav Cipresso', '1.000'
COPYRIGHT = 'Copyright 2027 Saverio Morelli'
LICENSE = 'This Font Software is licensed under the SIL Open Font License, Version 1.1. This license is available with a FAQ at: https://openfontlicense.org'
HERE = os.path.dirname(os.path.abspath(__file__)); OUT = os.path.join(HERE, '..')
SPECIAL = {'commaaccent': '\u0326', 'dotlessj': 'ȷ', 'Dcroat': 'Đ', 'Eth': 'Ð', 'numero': '№', 'minus': '−', 'uni1E9E': 'ẞ', 'periodcentered': '·', 'dcroat': 'đ', 'hbar': 'ħ', 'Hbar': 'Ħ', 'eng': 'ŋ', 'Euro': '€'}
MARK = {'grave': '\u0300', 'acute': '\u0301', 'circumflex': '\u0302', 'tilde': '\u0303', 'macron': '\u0304', 'breve': '\u0306', 'dotaccent': '\u0307', 'dieresis': '\u0308', 'ring': '\u030a', 'hungarumlaut': '\u030b', 'caron': '\u030c', 'cedilla': '\u0327', 'ogonek': '\u0328', 'commaaccent': '\u0326'}


def code(name):
    """Glyph name -> character, or None when Unicode has no single character for it."""
    if name.startswith(('cap', 'sm')) and ord(name[-1]) > 0x3ff: return name[-1]
    if name in SPECIAL: return SPECIAL[name]
    if name[0].isascii() and name[1:] in MARK:
        c = unicodedata.normalize('NFC', name[0] + MARK[name[1:]])
        if len(c) > 1 and name[1:] == 'commaaccent': c = unicodedata.normalize('NFC', name[0] + '\u0327')
        return c if len(c) == 1 else None
    c = toUnicode(name); return c if len(c) == 1 else None


def join(G):
    """Draws the polygons, joins the overlaps and gives back clean contours with whole coordinates."""
    data = {}
    for name, (w, ps, l, r) in G.items():
        cmds = []
        for p in ps:
            o = p if isinstance(p, Curve) else outline(p)
            cmds.append(['m', *o[-1][-1]])
            for c in o: cmds.append([c[0], *(v for q in c[1:] for v in q)])
            cmds.append(['z'])
        data[name] = cmds
    tool = os.path.join(tempfile.gettempdir(), 'sav-cipresso-union')
    subprocess.run(['swiftc', '-O', os.path.join(HERE, 'union.swift'), '-o', tool], check=True)
    res = json.loads(subprocess.run([tool], input=json.dumps(data).encode(), capture_output=True, check=True).stdout)
    clean = {}
    for name, cmds in res.items():
        l = G[name][2]; contours, cur = [], None
        for c in cmds:
            if c[0] == 'z': continue
            q = [(round(c[i] + l), round(c[i + 1])) for i in range(1, len(c), 2)]
            if c[0] == 'm': cur = [q[0]]; contours.append(cur); continue
            if c[0] == 'q': a = cur[-1] if not isinstance(cur[-1][0], tuple) else cur[-1][-1]; q = [(round(a[0] + (q[0][0] - a[0]) * 2 / 3), round(a[1] + (q[0][1] - a[1]) * 2 / 3)), (round(q[1][0] + (q[0][0] - q[1][0]) * 2 / 3), round(q[1][1] + (q[0][1] - q[1][1]) * 2 / 3)), q[1]]
            cur.append(tuple(q))
        good = []
        for cur in contours:
            start, segs = cur[0], [s for s in cur[1:]]; pts = [start] + [s[-1] for s in segs]
            segs = [s for i, s in enumerate(segs) if s[-1] != pts[i] or len(s) == 3 and any(v != pts[i] for v in s)]
            if segs and segs[-1][-1] != start: segs.append((start,))
            area = 0; prev = start
            for s in segs:
                for v in s: area += prev[0] * v[1] - v[0] * prev[1]; prev = v
            if abs(area) < 60: continue
            i = 0
            while i < len(segs) and len(segs) > 2:  # no point in the middle of a straight side
                a, b = segs[i - 1], segs[i]; c0 = segs[i - 2][-1]
                if len(a) == len(b) == 1 and abs((a[0][0] - c0[0]) * (b[0][1] - a[0][1]) - (a[0][1] - c0[1]) * (b[0][0] - a[0][0])) <= 1.5 * max(abs(a[0][0] - c0[0]) + abs(a[0][1] - c0[1]), abs(b[0][0] - a[0][0]) + abs(b[0][1] - a[0][1])) * .5: segs.pop(i - 1 if i else len(segs) - 1); continue
                i += 1
            good.append(segs)
        clean[name] = orient(good)
    return clean


def flat(segs):
    """A contour as a list of points, good enough to measure it."""
    pts, prev = [], segs[-1][-1]
    for s in segs:
        if len(s) == 1: pts.append(s[0])
        else:
            for k in range(1, 9):
                t = k / 8; u = 1 - t; pts.append(tuple(u ** 3 * prev[i] + 3 * u * u * t * s[0][i] + 3 * u * t * t * s[1][i] + t ** 3 * s[2][i] for i in (0, 1)))
        prev = s[-1]
    return pts


def orient(contours):
    """Outer contours counterclockwise, counters clockwise."""
    F = [flat(c) for c in contours]; out = []
    area = lambda p: sum(p[i - 1][0] * p[i][1] - p[i][0] * p[i - 1][1] for i in range(len(p)))
    def inside(q, p):
        r = False
        for i in range(len(p)):
            (x0, y0), (x1, y1) = p[i - 1], p[i]
            if (y0 > q[1]) != (y1 > q[1]) and q[0] < (x1 - x0) * (q[1] - y0) / (y1 - y0) + x0: r = not r
        return r
    for i, c in enumerate(contours):
        q = ((F[i][0][0] + F[i][1][0]) / 2 + .013, (F[i][0][1] + F[i][1][1]) / 2 + .017)
        depth = sum(inside(q, p) for j, p in enumerate(F) if j != i)
        if (area(F[i]) > 0) != (depth % 2 == 0):
            ends = [s[-1] for s in c]; c = [(*c[k][:-1][::-1], ends[k - 1]) for k in range(len(c) - 1, -1, -1)]
        out.append(c)
    return out


def draw(contours, pen):
    for segs in contours:
        pen.moveTo(segs[-1][-1])
        for i, s in enumerate(segs):
            if len(s) == 1:
                if i < len(segs) - 1: pen.lineTo(s[0])
            else: pen.curveTo(*s)
        pen.closePath()


def features(G):
    base = lambda n: 'A' if n == 'AE' else n
    fam = lambda *ls: [n for n in G if code(n) and any(n == l or n[:1] == l and n[1:] in MARK for l in ls)]
    cy = lambda s: [('cap' if c.isupper() else 'sm') + c for c in s]
    cls = {'A': fam('A') + cy('АЛ'), 'V': fam('V', 'W'), 'Y': fam('Y'), 'T': fam('T') + cy('Т'), 'Lat': fam('L') + ['Lslash'], 'P': ['P', 'F'] + cy('Р'), 'Ghe': cy('ГҐ'), 'round': fam('O', 'C', 'G') + ['Q', 'OE', 'Oslash'] + cy('ОСЄ'), 'right': fam('D', 'O') + ['Q', 'Oslash', 'Eth'] + cy('ОЭЮФ'),
           'low': fam('a', 'c', 'e', 'g', 'o', 'q', 's') + ['ae', 'oe', 'oslash', 'd', 'dcaron', 'dcroat'] + cy('аеосєфэ'), 'stem': fam('m', 'n', 'p', 'r', 'u') + cy('гикнпрцшщьюя'), 'el': cy('лд'), 'v': fam('v', 'w', 'y'), 'dots': ['period', 'comma', 'ellipsis', 'quotesinglbase', 'quotedblbase'], 'quotes': ['quoteright', 'quoteleft', 'quotedblright', 'quotedblleft', 'quotesingle', 'quotedbl'], 'dash': ['hyphen', 'endash', 'emdash']}
    cls = {k: list(dict.fromkeys(n for n in v if n in G)) for k, v in cls.items()}
    left = {'V2': cls['V'], 'Y2': cls['Y'] + cy('У')}
    defs = ''.join(f'@{k} = [{" ".join(nice(n) for n in v)}];\n' for k, v in {**cls, **left}.items())
    pairs = [('A', 'V', -34), ('A', 'Y', -40), ('A', 'T', -30), ('A', 'v', -12), ('A', 'round', -8), ('A', 'quotes', -36), ('V2', 'A', -34), ('Y2', 'A', -40), ('T', 'A', -30), ('Lat', 'T', -42), ('Lat', 'V', -40), ('Lat', 'Y', -46), ('Lat', 'quotes', -56), ('P', 'A', -36), ('P', 'dots', -54),
             ('V2', 'dots', -44), ('Y2', 'dots', -54), ('T', 'dots', -50), ('Ghe', 'dots', -56), ('Ghe', 'A', -34), ('V2', 'low', -18), ('Y2', 'low', -30), ('T', 'low', -34), ('T', 'stem', -22), ('T', 'v', -16), ('Ghe', 'low', -30), ('Ghe', 'stem', -18), ('Ghe', 'el', -34), ('T', 'el', -34), ('Y2', 'el', -30), ('T', 'dash', -36), ('V2', 'round', -8), ('right', 'A', -8), ('right', 'V', -8), ('right', 'Y', -14), ('right', 'T', -8), ('v', 'dots', -30)]
    return defs + 'languagesystem DFLT dflt;\nlanguagesystem latn dflt;\nlanguagesystem cyrl dflt;\nfeature kern {\n' + ''.join(f'  pos @{a} @{b} {v};\n' for a, b, v in pairs) + '  pos [r rcaron racute rcommaaccent f] @dots -34;\n} kern;\n'


def nice(name):
    """Production name: glyph names with Cyrillic letters become uniXXXX."""
    return name if name.isascii() else 'uni%04X' % ord(name[-1])


def build():
    G = {n: v for n, v in glyphs().items()}
    G['.notdef'] = (240, [rect(0, 0, 240, CAP), hole(44, 44, 196, CAP - 44, ('',) * 4)], 40, 40)
    shapes = join(G); cmap = {}
    for n in G:
        if n != '.notdef' and code(n): cmap[ord(code(n))] = nice(n)
    cmap.update({0xA0: 'space', 0x2010: 'hyphen', 0x2011: 'hyphen', 0x2C9: 'hyphen'}); cmap.pop(0x2C9)
    order = ['.notdef'] + sorted(set(nice(n) for n in G) - {'.notdef'}, key=lambda n: (min([k for k, v in cmap.items() if v == n] or [0x10FFFF]), n)); by = {nice(n): n for n in G}
    os.makedirs(OUT, exist_ok=True); ps = FAMILY.replace(' ', '') + '-Regular'; made = []
    for ttf in (False, True):
        fb = FontBuilder(1000, isTTF=ttf); fb.setupGlyphOrder(order); fb.setupCharacterMap(cmap); out, adv = {}, {}
        for n in order:
            w, _, l, r = G[by[n]]; width = round(w + l + r); xs = [v[0] for s in shapes[by[n]] for v in flat(s)]
            if ttf: pen = TTGlyphPen(None); draw(shapes[by[n]], Cu2QuPen(pen, 1.0, reverse_direction=True)); out[n] = pen.glyph()
            else: pen = T2CharStringPen(width, None); draw(shapes[by[n]], pen); out[n] = pen.getCharString()
            adv[n] = (width, round(min(xs)) if xs else 0)
        if ttf: fb.setupGlyf(out); adv = {n: (a, fb.font['glyf'][n].xMin if fb.font['glyf'][n].numberOfContours else 0) for n, (a, _) in adv.items()}
        else: fb.setupCFF(ps, {'FullName': FAMILY, 'FamilyName': FAMILY, 'Weight': 'Regular', 'Notice': COPYRIGHT}, out, {})
        fb.setupHorizontalMetrics(adv); fb.setupHorizontalHeader(ascent=920, descent=-200)
        fb.setupNameTable({'copyright': COPYRIGHT, 'familyName': FAMILY, 'styleName': 'Regular', 'uniqueFontIdentifier': f'{VERSION};{ps}', 'fullName': FAMILY, 'version': f'Version {VERSION}', 'psName': ps, 'designer': 'Saverio Morelli', 'description': 'A tall, condensed display typeface with slanted stroke ends and a high waist, made for Sav PDF Viewer.', 'licenseDescription': LICENSE, 'licenseInfoURL': 'https://openfontlicense.org'})
        fb.setupOS2(sTypoAscender=920, sTypoDescender=-200, sTypoLineGap=0, usWinAscent=940, usWinDescent=210, sxHeight=XH, sCapHeight=CAP, usWeightClass=400, usWidthClass=3, fsType=0, fsSelection=0x40 | 0x80, achVendID='SAVM', version=4)
        fb.font['OS/2'].recalcUnicodeRanges(fb.font); fb.font['OS/2'].recalcAvgCharWidth(fb.font); fb.setupPost(underlinePosition=-110, underlineThickness=66)
        if ttf:
            from fontTools.ttLib import newTable
            gasp = newTable('gasp'); gasp.version = 1; gasp.gaspRange = {0xFFFF: 0x000F}; fb.font['gasp'] = gasp
        addOpenTypeFeaturesFromString(fb.font, features(G)); path = os.path.join(OUT, ps + ('.ttf' if ttf else '.otf')); fb.save(path); made.append(path)
        if ttf: fb.font.flavor = 'woff2'; fb.font.save(path[:-4] + '.woff2'); made.append(path[:-4] + '.woff2')
    missing = [n for n in G if n != '.notdef' and not code(n)]
    print(len(order), 'glyphs,', len(cmap), 'characters; without a character:', missing)
    for p in made: print(os.path.getsize(p), os.path.normpath(p))


if __name__ == '__main__': build()
