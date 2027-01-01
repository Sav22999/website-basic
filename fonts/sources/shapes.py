"""Sav Cipresso: the shape of every glyph.

Nothing here is traced. A glyph is a list of polygons; the corners that carry a class are then rounded by outline().
Parts may overlap: build.py joins them into clean outlines.

Corner classes: 'O' outside of a bowl, 'i' inside of a bowl, 'S' spine of the S, 'n' notch at the waist,
'e' end of a stroke (cut at an angle), a number = that radius, '' = sharp.
"""
import math

CAP, XH, ASC, DESC = 700, 520, 740, -160   # heights
S, T, W = 92, 82, 268                      # vertical stem, horizontal bar, width of the O
R, OVER, FULL = (116, 122), 6, 1.12        # outer corner (x, y), overshoot, fullness of the curves
WAIST, SLANT, SB = .64, .38, 34            # height of the middle bar, angle of the stroke ends, side bearing of a stem
SD = S * 1.04                              # horizontal thickness of a diagonal


# ---------------------------------------------------------------- outline

def radii(c):
    if isinstance(c, (int, float)): return c, c
    return {'O': R, 'i': (max(R[0] - S, 8), max(R[1] - T, 8)), 'S': (R[0] * .62, R[1] * .62), 'n': (R[0] * .7, R[1] * .7)}.get(c, (0, 0))


def outline(pts):
    """Polygon -> [('l', point) | ('c', control, control, point)], with the corners rounded."""
    pts = [p if len(p) == 3 else (*p, '') for p in pts]
    pts = [p for i, p in enumerate(pts) if math.dist(p[:2], pts[i - 1][:2]) > .5]
    n = len(pts); want = []
    flat = lambda d: abs(d[0]) >= abs(d[1])
    for i, (x, y, c) in enumerate(pts):
        a, b = pts[i - 1], pts[(i + 1) % n]; rx, ry = radii(c)
        want.append([rx if flat((x - a[0], y - a[1])) else ry, rx if flat((b[0] - x, b[1] - y)) else ry])
    size = [math.dist(pts[i][:2], pts[(i + 1) % n][:2]) for i in range(n)]
    for i in range(n):  # two corners never take more than the side between them
        j = (i + 1) % n; q = want[i][1] + want[j][0]
        if q > size[i]: want[i][1] *= size[i] / q; want[j][0] *= size[i] / q
    out = []
    for i, (x, y, c) in enumerate(pts):
        a, b = pts[i - 1], pts[(i + 1) % n]; la, lb = size[i - 1], size[i]; p, q = want[i]
        if p < .5 and q < .5: out.append(('l', (x, y))); continue
        P = (x + (a[0] - x) * p / la, y + (a[1] - y) * p / la); Q = (x + (b[0] - x) * q / lb, y + (b[1] - y) * q / lb)
        v, u = (x - a[0], y - a[1]), (b[0] - x, b[1] - y)
        f = min(max(abs(math.atan2(v[0] * u[1] - v[1] * u[0], v[0] * u[0] + v[1] * u[1])), .05), 3.05)
        k = min(4 / 3 * math.tan(f / 4) / math.tan(f / 2) * FULL, .97) if f < 2.6 else .5
        out += [('l', P), ('c', (P[0] + (x - P[0]) * k, P[1] + (y - P[1]) * k), (Q[0] + (x - Q[0]) * k, Q[1] + (y - Q[1]) * k), Q)]
    return out


class Curve(list):
    """A contour given directly as the segments that outline() returns."""


# ---------------------------------------------------------------- tools

def rev(p): return p[::-1]
def rect(x0, y0, x1, y1, c=('',) * 4): return [(x0, y0, c[0]), (x1, y0, c[1]), (x1, y1, c[2]), (x0, y1, c[3])]
def hole(x0, y0, x1, y1, c=('i',) * 4): return rev(rect(x0, y0, x1, y1, c))


def change(ps, f, flip=False):
    """Applies f(x, y) to all the points; flip keeps the direction after a mirror."""
    out = []
    for p in ps:
        if isinstance(p, Curve):
            q = Curve((c[0], *(f(*v) for v in c[1:])) for c in p)
            if flip:  # walk the contour backwards
                ends = [c[-1] for c in q]; r = Curve()
                for i in range(len(q) - 1, -1, -1): r.append((q[i][0], *q[i][1:-1][::-1], ends[i - 1]))
                q = r
            out.append(q)
        else:
            q = [(*f(v[0], v[1]), *v[2:]) for v in p]; out.append(q[::-1] if flip else q)
    return out


def move(ps, dx=0, dy=0): return change(ps, lambda x, y: (x + dx, y + dy))
def mirror(ps, w): return change(ps, lambda x, y: (w - x, y), True)
def turn(ps, w, h): return change(ps, lambda x, y: (w - x, h - y))
def scale(ps, k, ky=None): return change(ps, lambda x, y: (x * k, y * (ky or k)))
def box(ps):
    v = [q for p in ps for c in (p if isinstance(p, Curve) else [('l', q[:2]) for q in p]) for q in c[1:]]
    return min(q[0] for q in v), min(q[1] for q in v), max(q[0] for q in v), max(q[1] for q in v)


def ellipse(cx, cy, rx, ry, inner=False):
    k = .5523; c = Curve()
    for (ax, ay), (bx, by) in (((1, 0), (0, 1)), ((0, 1), (-1, 0)), ((-1, 0), (0, -1)), ((0, -1), (1, 0))):
        c.append(('c', (cx + rx * (ax + bx * k), cy + ry * (ay + by * k)), (cx + rx * (bx + ax * k), cy + ry * (by + ay * k)), (cx + rx * bx, cy + ry * by)))
    return change([c], lambda x, y: (2 * cx - x, y), False)[0] if inner else c


def cut(ps):
    """Cuts the stroke ends at an angle: the outer side of the stroke is longer than the inner one."""
    out = []
    for p in ps:
        if isinstance(p, Curve): out.append(p); continue
        p = [(*q, '') if len(q) == 2 else q for q in p]; q = list(p)
        x0, x1 = min(v[0] for v in p), max(v[0] for v in p); mid = (min(v[1] for v in p) + max(v[1] for v in p)) / 2
        for i in range(len(p)):
            j = (i + 1) % len(p)
            if p[i][2] == p[j][2] == 'e' and abs(p[i][1] - p[j][1]) < .1:
                d = S * SLANT * (-1 if p[i][1] > mid else 1)
                for m in (i, j):
                    outer = min(abs(p[m][0] - x0), abs(p[m][0] - x1)) < 9
                    q[m] = (p[m][0], p[m][1] + (d if outer else -d), 'e')
        out.append(q)
    return out


# ---------------------------------------------------------------- letters that exist at two heights (h) and widths (w)

def ring(w, h): return [rect(0, -OVER, w, h + OVER, ('O',) * 4), hole(S, T - OVER, w - S, h + OVER - T)]

def cee(w, h, top=.68, low=.32):
    o = OVER; yt, yb = h * top, h * low
    return cut([[(w, yt, 'e'), (w, h + o, 'O'), (0, h + o, 'O'), (0, -o, 'O'), (w, -o, 'O'), (w, yb, 'e'), (w - S, yb, 'e'), (w - S, T - o, 'i'), (S, T - o, 'i'), (S, h + o - T, 'i'), (w - S, h + o - T, 'i'), (w - S, yt, 'e')]])

def ess(w, h):
    o = OVER; yt, yb = h * .71, h * .30; d = h * .085; u, v = h * .565, h * .36
    return cut([[(w, yt, 'e'), (w, h + o, 'O'), (0, h + o, 'O'), (0, u + d, 'S'), (w - S, v + d, 'S'), (w - S, T - o, 'i'), (S, T - o, 'i'), (S, yb, 'e'), (0, yb, 'e'), (0, -o, 'O'), (w, -o, 'O'), (w, h - u + d, 'S'), (S, h - v + d, 'S'), (S, h + o - T, 'i'), (w - S, h + o - T, 'i'), (w - S, yt, 'e')]])

FLAT = S * .44  # half of the flat tip of a diagonal letter

def vee(w, h):
    k = (w / 2 - FLAT) / h; y = h - (w / 2 - SD) / k
    return [[(0, h), (w / 2 - FLAT, 0), (w / 2 + FLAT, 0), (w, h), (w - SD, h), (w / 2, y), (SD, h)]]

def dubya(h, k):
    """W: the middle tip stays lower than the other two. k: how much the strokes lean."""
    q = SD * .94; f = FLAT; y = (q - f) / k; low = h * .78; c1 = f + k * h; cm = c1 + f + k * (low - y); w = 2 * cm; c2 = w - c1
    return w, [[(0, h), (c1 - f, 0), (c1 + f, 0), (cm, low - y), (c2 - f, 0), (c2 + f, 0), (w, h), (w - q, h), (c2, y), (cm + f, low), (cm - f, low), (c1, y), (q, h)]]

def ex(w, h):
    k = (w - SD) / h; q = SD / (2 * k)
    return [[(0, 0), (SD, 0), (w / 2, h / 2 - q), (w - SD, 0), (w, 0), ((w + SD) / 2, h / 2), (w, h), (w - SD, h), (w / 2, h / 2 + q), (SD, h), (0, h), ((w - SD) / 2, h / 2)]]

def zed(w, h):
    q = S * 1.16; return [[(0, 0), (w, 0), (w, T), (q, T), (w, h - T), (w, h), (0, h), (0, h - T), (w - q, h - T), (0, T)]]

def kay(w, h, top):
    xj, yj = S + .34 * (w - S), h * .58; k, kl = (w - xj) / (h - yj), (w + 4 - xj) / yj
    return [[(0, 0), (S, 0), (S, (w + 4 - SD - S) / kl), (w + 4 - SD, 0), (w + 4, 0), (xj, yj), (w, h), (w - SD, h), (S, h - (w - SD - S) / k), (S, top), (0, top)]]

def em(w, h):
    c = w / 2; g = S * .40; x0 = S * .34; q = S * .98; yb = h * .36; k = (c - g - x0) / (h - yb)
    return [[(0, 0), (S, 0), (S, h - (S - x0) / k), (c - g, yb), (c + g, yb), (w - S, h - (S - x0) / k), (w - S, 0), (w, 0), (w, h), (w - x0 - q, h), (c, h - (c - x0 - q) / k), (x0 + q, h), (0, h)]]

def en(w, h):
    q = S * .96; k = (w - q) / h
    return [[(0, 0), (S, 0), (S, h - S / k), (w - q, 0), (w, 0), (w, h), (w - S, h), (w - S, S / k), (q, h), (0, h)]]

def bee(w, h):
    u = w - 8; n = S * .30; m = h * WAIST
    return [[(0, 0), (w, 0, 'O'), (w, m, 'n'), (u - n, m), (u, m, 'n'), (u, h, 'O'), (0, h)], hole(S, m + T / 2, u - S, h - T, ('', 'i', 'i', '')), hole(S, T, w - S, m - T / 2, ('', 'i', 'i', ''))]

def ee(w, h):
    a = w * .92; m = h * WAIST
    return [[(0, 0), (w, 0), (w, T), (S, T), (S, m - T / 2), (a, m - T / 2), (a, m + T / 2), (S, m + T / 2), (S, h - T), (w, h - T), (w, h), (0, h)]]

def aitch(w, h):
    m = h * WAIST; return [[(0, 0), (S, 0), (S, m - T / 2), (w - S, m - T / 2), (w - S, 0), (w, 0), (w, h), (w - S, h), (w - S, m + T / 2), (S, m + T / 2), (S, h), (0, h)]]

def tee(w, h): c = w / 2; return [[(c - S / 2, 0), (c + S / 2, 0), (c + S / 2, h - T), (w, h - T), (w, h), (0, h), (0, h - T), (c - S / 2, h - T)]]

def arr(w, h):
    m = h * WAIST; n = S * .30
    return [[(0, 0), (S, 0), (S, m - T / 2), (w - S, m - T / 2, 'n'), (w - S, 0), (w, 0), (w, m, 'n'), (w - n, m), (w, m, 'n'), (w, h, 'O'), (0, h)], hole(S, m + T / 2, w - S, h - T, ('', 'i', 'i', ''))]

def three(w, h):
    o = OVER; m = h * WAIST; n = S * .30; u = w - 8
    return cut([[(0, h * .30, 'e'), (0, -o, 'O'), (w, -o, 'O'), (w, m, 'n'), (u - n, m), (u, m, 'n'), (u, h + o, 'O'), (0, h + o, 'O'), (0, h * .72, 'e'), (S, h * .72, 'e'), (S, h + o - T, 'i'), (u - S, h + o - T, 'i'), (u - S, m + T / 2, 'i'), (w * .38, m + T / 2), (w * .38, m - T / 2), (w - S, m - T / 2, 'i'), (w - S, T - o, 'i'), (S, T - o, 'i'), (S, h * .30, 'e')]])

# ---- shapes that only Cyrillic needs
def be(w, h):
    m = h * .60; return [[(0, 0), (w, 0, 'O'), (w, m, 'O'), (S, m), (S, h - T), (w * .92, h - T), (w * .92, h), (0, h)], hole(S, T, w - S, m - T, ('', 'i', 'i', ''))]
def soft(w, h):
    m = h * .60; return [[(0, 0), (w, 0, 'O'), (w, m, 'O'), (S, m), (S, h), (0, h)], hole(S, T, w - S, m - T, ('', 'i', 'i', ''))]
def ghe(w, h): return [[(0, 0), (S, 0), (S, h - T), (w, h - T), (w, h), (0, h)]]
def pe(w, h): return [[(0, 0), (S, 0), (S, h - T), (w - S, h - T), (w - S, 0), (w, 0), (w, h), (0, h)]]
def el(w, h): return [[(0, 0), (34 + S, 0, 'S'), (40 + S, h - T), (w - S, h - T), (w - S, 0), (w, 0), (w, h), (44, h), (36, T), (0, T)]]
def de(w, h, foot=-104):
    b = 30; d = 40 * h / CAP; x = lambda y: b + d * y / h
    return [rect(0, 0, w, T), rect(0, foot, S * .84, T), rect(w - S * .84, foot, w, T), [(b, 0), (w - b, 0), (w - b, h), (b + d, h)], rev([(x(T) + S, T), (w - b - S, T), (w - b - S, h - T), (x(h - T) + S, h - T)])]
def tail(x, foot=-104): return rect(x - S * .84, foot, x, T)
def tse(w, h): return [[(0, 0), (w, 0), (w, h), (w - S, h), (w - S, T), (S, T), (S, h), (0, h)], rect(w - S, 0, w + 36, T), tail(w + 36)]
def che(w, h):
    m = h * .36; return [[(0, h), (0, m, 'O'), (w - S, m), (w - S, 0), (w, 0), (w, h), (w - S, h), (w - S, m + T), (S, m + T, 'i'), (S, h)]]
def sha(w, h):
    a = (w - S) / 2; return [[(0, 0), (w, 0), (w, h), (w - S, h), (w - S, T), (a + S, T), (a + S, h), (a, h), (a, T), (S, T), (S, h), (0, h)]]
def you(w, h):
    m = h * .32; return [[(0, h), (0, m, 'O'), (w - S, m), (w - S, T, 'i'), (w * .10, T), (w * .10, 0), (w, 0, 'O'), (w, h), (w - S, h), (w - S, m + T), (S, m + T, 'i'), (S, h)]]
def zhe(w, h): a = (w + S) / 2; k = kay(a - 4, h, h); return move(k, w - a) + mirror(k, a)
def backe(w, h): m = h * .5; return mirror(cee(w, h), w) + [rect(w * .30, m - T / 2, w - S / 2, m + T / 2)]
def yu(w, h): a = S + 44; m = h * .5; return [rect(0, 0, S, h), rect(S - 2, m - T / 2, a + S / 2, m + T / 2)] + move(ring(w - a, h), a)


# ---------------------------------------------------------------- accents, drawn around x = 0 and standing on y = 0

def grave(): a, b, h = 74, 40, 122; return [[(-a / 2 + b / 2 + 4, 0), (a / 2 + b / 2 - 4, 0), (a / 2 - b / 2, h), (-a / 2 - b / 2, h)]]
def circumflex(): return [[(-84, 0), (-26, 0), (0, 50), (26, 0), (84, 0), (30, 112), (-30, 112)]]
def dieresis(): q = S * .76; return [rect(-q - 24, 4, -24, 4 + q), rect(24, 4, 24 + q, 4 + q)]
def breve(): return [[(-86, 112), (-86, 0, 70), (86, 0, 70), (86, 112), (32, 112), (32, 52, 18), (-32, 52, 18), (-32, 112)]]
def macron(): return [rect(-84, 22, 84, 82)]
def over(): return [rect(-S / 2, 0, S / 2, S * .96)]
def circle(): return [ellipse(0, 62, 68, 64), ellipse(0, 62, 31, 28, True)]
def tilde():
    a = [('c', (-98, 72), (-80, 108), (-46, 108)), ('c', (-14, 108), (8, 64), (38, 64)), ('c', (50, 64), (52, 80), (52, 100)), ('l', (98, 100))]
    return [Curve(a + [(c[0], *((-x, 110 - y) for x, y in c[1:])) for c in a])][:1]
def ogonek(): return [[(0, 24), (0, -126, 74), (118, -126), (118, -70), (60, -70, 22), (60, 24)]]
def cedilla(): return [[(-26, 12), (-26, -74), (12, -74, 8), (12, -98, 12), (-66, -98), (-66, -150), (68, -150, 60), (68, -32, 34), (26, -32), (26, 12)]]
def comma(q): return [[(0, 0), (q * .30, 0), (q * .08, -q * .78), (q * .62, -q * .78), (q, 0), (q, q), (0, q)]]
def below(): return move(scale(comma(S), .64), -S * .32, -36 - S * .64)


def glyphs():
    """name -> (width, contours, left bearing, right bearing)"""
    G = {}; r, e, d = SB, SB - 5, 10  # bearings: stem, bowl, diagonal
    def g(name, w, ps, left=r, right=None): G[name] = (w, ps, left, left if right is None else right)
    H, s, t, o = CAP, S, T, OVER; ym = H * WAIST; n = s * .30

    # ---- capitals
    w = W * 1.14; k = (w / 2 - FLAT) / H; b0, b1 = H * .11, H * .11 + t * .92; x = lambda y: SD + k * y
    g('A', w, [[(0, 0), (SD, 0), (x(b0), b0), (w - x(b0), b0), (w - SD, 0), (w, 0), (w / 2 + FLAT, H), (w / 2 - FLAT, H)], [(x(b1), b1), (w / 2, H - (SD - FLAT) / k), (w - x(b1), b1)]], d)
    g('V', w, vee(w, H), d); wv, ps = dubya(H, k * 1.10); g('W', wv, ps, d)
    g('B', W, bee(W, H), r, e); g('C', W, cee(W, H), e, e - 4); g('S', W, ess(W, H), e, e)
    g('D', W, [rect(0, 0, W, H, ('', 'O', 'O', '')), hole(s, t, W - s, H - t, ('', 'i', 'i', ''))], r, e)
    w = W * .88; g('E', w, ee(w, H), r, 20)
    m = w * .92; yf = ym - t / 2 - 14
    g('F', w, [[(0, 0), (s, 0), (s, yf), (m, yf), (m, yf + t), (s, yf + t), (s, H - t), (w, H - t), (w, H), (0, H)]], r, 14)
    gy = H * .43; yt = H * .68
    g('G', W, cut([[(W, yt, 'e'), (W, H + o, 'O'), (0, H + o, 'O'), (0, -o, 'O'), (W, -o, 'O'), (W, gy), (W * .50, gy), (W * .50, gy - t), (W - s, gy - t), (W - s, t - o, 'i'), (s, t - o, 'i'), (s, H + o - t, 'i'), (W - s, H + o - t, 'i'), (W - s, yt, 'e')]]), e)
    g('H', W, aitch(W, H)); g('I', s, [rect(0, 0, s, H)])
    w = W * .86; yb = H * .32
    g('J', w, cut([[(0, yb, 'e'), (0, -o, 'O'), (w, -o, 'O'), (w, H), (w - s, H), (w - s, t - o, 'i'), (s, t - o, 'i'), (s, yb, 'e')]]), 14, r)
    w = W * 1.04; g('K', w, kay(w, H, H), r, 4); w = W * .82; g('L', w, [[(0, 0), (w, 0), (w, t), (s, t), (s, H), (0, H)]], r, 12)
    w = W * 1.56; g('M', w, em(w, H)); w = W * 1.08; g('N', w, en(w, H))
    g('O', W, ring(W, H), e); g('Q', W, ring(W, H) + [rect(W / 2 - s * .46, -H * .15, W / 2 + s * .46, t * .7)], e)
    m = ym - t / 2; g('P', W, [[(0, 0), (s, 0), (s, m), (W, m, 'O'), (W, H, 'O'), (0, H)], hole(s, m + t, W - s, H - t, ('', 'i', 'i', ''))], r, 20)
    g('R', W, arr(W, H), r, r - 2); w = W * .98; g('T', w, tee(w, H), 10)
    g('U', W, [[(0, H), (0, -o, 'O'), (W, -o, 'O'), (W, H), (W - s, H), (W - s, t - o, 'i'), (s, t - o, 'i'), (s, H)]], r - 1)
    w = W * 1.08; g('X', w, ex(w, H), d)
    w = W * 1.10; c = w / 2; yj = H * .46; k = (c - s / 2) / (H - yj)
    g('Y', w, [[(c - s / 2, 0), (c + s / 2, 0), (c + s / 2, yj), (w, H), (w - SD, H), (c, H - (c - SD) / k), (SD, H), (0, H), (c - s / 2, yj)]], d)
    w = W * .94; g('Z', w, zed(w, H), 18)

    # ---- small letters
    w = W * .93; bowl = lambda c: hole(s, t, w - s, XH - t, c); right, left = ('', 'i', 'i', ''), ('i', '', '', 'i')
    aye = lambda foot: cut([[(0, 0, 'O'), (w, 0, foot), (w, XH + o, 'O'), (0, XH + o, 'O'), (0, XH * .70, 'e'), (s, XH * .70, 'e'), (s, XH + o - t, 'i'), (w - s, XH + o - t, 'i'), (w - s, XH * .60), (0, XH * .60, 'O')]]) + [hole(s, t, w - s, XH * .60 - t * .86, left)]
    g('a', w, aye(''), e, r)
    g('b', w, [[(0, 0), (w, 0, 'O'), (w, XH, 'O'), (s, XH), (s, ASC), (0, ASC)], bowl(right)], r, e); G['d'] = (w, mirror(G['b'][1], w), e, r)
    g('p', w, [[(0, DESC), (s, DESC), (s, 0), (w, 0, 'O'), (w, XH, 'O'), (0, XH)], bowl(right)], r, e); G['q'] = (w, mirror(G['p'][1], w), e, r)
    g('c', w * .94, cee(w * .94, XH, .67, .33), e, 18); g('s', w * .94, ess(w * .94, XH), e - 4); g('o', w, ring(w, XH), e)
    y = XH * .43
    eye = cut([[(w, y), (w, XH + o, 'O'), (0, XH + o, 'O'), (0, -o, 'O'), (w, -o, 'O'), (w, XH * .29, 'e'), (w - s, XH * .29, 'e'), (w - s, t - o, 'i'), (s, t - o, 'i'), (s, y)]]) + [hole(s, y + t * .84, w - s, XH + o - t, ('', '', 'i', 'i'))]
    g('e', w, eye, e)
    w1 = W * .66; x0 = s * .36
    g('f', w1, [[(x0, 0), (x0 + s, 0), (x0 + s, XH - t), (w1, XH - t), (w1, XH), (x0 + s, XH), (x0 + s, ASC - t, 'i'), (w1, ASC - t), (w1, ASC), (x0, ASC, 'O'), (x0, XH), (0, XH), (0, XH - t), (x0, XH - t)]], 8, 4)
    g('g', w, [[(w * .08, DESC), (w, DESC, 'O'), (w, XH), (0, XH, 'O'), (0, 0, 'O'), (w - s, 0), (w - s, DESC + t, 'i'), (w * .08, DESC + t)], bowl(left)], e, r)
    g('h', w, [[(0, 0), (s, 0), (s, XH - t, 'i'), (w - s, XH - t, 'i'), (w - s, 0), (w, 0), (w, XH, 'O'), (s, XH), (s, ASC), (0, ASC)]])
    g('n', w, [[(0, 0), (s, 0), (s, XH - t, 'i'), (w - s, XH - t, 'i'), (w - s, 0), (w, 0), (w, XH, 'O'), (0, XH)]]); G['u'] = (w, turn(G['n'][1], w, XH), r, r)
    w2 = w * 2 - s - 14; x1 = w2 / 2 - s / 2
    g('m', w2, [[(0, 0), (s, 0), (s, XH - t, 'i'), (x1, XH - t, 'i'), (x1, 0), (x1 + s, 0), (x1 + s, XH - t, 'i'), (w2 - s, XH - t, 'i'), (w2 - s, 0), (w2, 0), (w2, XH, 'O'), (0, XH)]])
    g('dotlessi', s, [rect(0, 0, s, XH)]); dot = move(over(), s / 2, XH + 62); g('i', s, G['dotlessi'][1] + dot)
    wj = s * 1.5; g('dotlessj', wj, [[(0, DESC), (wj, DESC, 'n'), (wj, XH), (wj - s, XH), (wj - s, DESC + t), (0, DESC + t)]], -24, r); G['j'] = (wj, G['dotlessj'][1] + move(dot, wj - s), -24, r)
    g('k', w, kay(w, XH, ASC), r, 4); g('l', s, [rect(0, 0, s, ASC)])
    w3 = w * .64; g('r', w3, [[(0, 0), (s, 0), (s, XH - t, 'i'), (w3, XH - t), (w3, XH), (0, XH)]], r, 6)
    top = XH + 130; g('t', w1, [[(x0, 0, 'O'), (w1, 0), (w1, t), (x0 + s, t, 'i'), (x0 + s, XH - t), (w1, XH - t), (w1, XH), (x0 + s, XH), (x0 + s, top), (x0, top), (x0, XH), (0, XH), (0, XH - t), (x0, XH - t)]], 8, 6)
    w4 = w * 1.06; g('v', w4, vee(w4, XH), 7); ww, ps = dubya(XH, (w4 / 2 - FLAT) / XH * 1.12); g('w', ww, ps, 7)
    w4 = w * 1.02; g('x', w4, ex(w4, XH), 7)
    g('y', w, [[(0, XH), (0, 0, 'O'), (w - s, 0), (w - s, DESC + t, 'i'), (w * .08, DESC + t), (w * .08, DESC), (w, DESC, 'O'), (w, XH), (w - s, XH), (w - s, t), (s, t, 'i'), (s, XH)]])
    g('z', w * .88, zed(w * .88, XH), 16)

    # ---- letters of other languages
    ae = aye('n'); g('ae', 2 * w - s, ae + move(eye, w - s), e); g('oe', 2 * w - s, ring(w, XH) + move(eye, w - s), e)
    xe = 190; we = W * .88; k = (xe - 6) / H; yr = (xe + s - SD) / k; ya, yb_ = H * .11, H * .11 + t * .92
    g('AE', xe + we, [[(0, 0), (SD, 0), (xe + s, min(yr, H)), (xe + s, H), (xe - 6, H)], rect(SD + k * ya - 8, ya, xe + 10, yb_)] + move(ee(we, H), xe), d, 20)
    g('OE', W - s + we, mirror(G['D'][1], W) + move(ee(we, H), W - s), e, 20)
    def sharp(w, h):
        u = w - 8; m = h * .60
        return [[(0, 0), (s, 0), (s, h + o - t, 'i'), (u - s, h + o - t, 'i'), (u - s, m + t / 2, 'i'), (w * .52, m + t / 2), (w * .52, m - t / 2), (w - s, m - t / 2, 'i'), (w - s, t, 'i'), (w * .50, t), (w * .50, 0), (w, 0, 'O'), (w, m, 'n'), (u - n, m), (u, m, 'n'), (u, h + o, 'O'), (0, h + o, 'O')]]
    g('germandbls', w * 1.03, sharp(w * 1.03, ASC), r, e); g('uni1E9E', W * 1.04, sharp(W * 1.04, H), r, e)
    g('thorn', w, [[(0, DESC), (s, DESC), (s, 0), (w, 0, 'O'), (w, XH, 'O'), (s, XH), (s, ASC), (0, ASC)], bowl(right)], r, e)
    m0, m1 = H * .20, H * .80; g('Thorn', W, [[(0, 0), (s, 0), (s, m0), (W, m0, 'O'), (W, m1, 'O'), (s, m1), (s, H), (0, H)], hole(s, m0 + t, W - s, m1 - t, right)], r, 20)
    g('eth', w, ring(w, XH) + [[(w - s, XH * .5), (w, XH * .5), (w, XH + 50, 60), (w * .46, ASC + 20), (w * .18, ASC + 20), (w - s, XH + 30, 40)], [(w * .14, XH + 74), (w * .92, XH + 152), (w * .92, XH + 208), (w * .14, XH + 130)]], e)
    bar = lambda x0, x1, y: rect(x0, y, x1, y + t * .80)
    g('Eth', W, G['D'][1] + [bar(-34, W * .52, H * .46)], r, e); G['Dcroat'] = G['Eth']
    g('dcroat', w, G['d'][1] + [bar(w * .42, w + 30, XH + 74)], e, r - 14); g('hbar', w, G['h'][1] + [bar(-30, w * .60, XH + 74)], r - 14, r)
    g('Hbar', W, G['H'][1] + [bar(-34, W + 34, H * .80)], r - 6, r - 6)
    slash = lambda x0, x1, y0, y1: [(x0, y0), (x1, y1), (x1, y1 + 84), (x0, y0 + 84)]
    G['Lslash'] = (W * .82, G['L'][1] + [slash(-36, s + 54, H * .34, H * .47)], r + 10, 12); G['lslash'] = (s, G['l'][1] + [slash(-40, s + 40, ASC * .36, ASC * .49)], r + 16, r + 16)
    diag = lambda w, h: [[(-20, -44), (36, -44), (w + 20, h + 44), (w - 36, h + 44)]]
    g('oslash', w, ring(w, XH) + diag(w, XH), e); g('Oslash', W, ring(W, H) + diag(W, H), e)
    g('eng', w, [[(0, 0), (s, 0), (s, XH - t, 'i'), (w - s, XH - t, 'i'), (w - s, DESC + t, 'i'), (w * .46, DESC + t), (w * .46, DESC), (w, DESC, 'O'), (w, XH, 'O'), (0, XH)]])

    # ---- letters with an accent
    marks = {'grave': grave(), 'acute': mirror(grave(), 0), 'circumflex': circumflex(), 'caron': turn(circumflex(), 0, 112), 'dieresis': dieresis(), 'tilde': tilde(), 'breve': breve(), 'macron': macron(), 'dotaccent': over(), 'ring': circle(),
             'hungarumlaut': move(mirror(scale(grave(), .92, 1), 0), -50) + move(mirror(scale(grave(), .92, 1), 0), 50)}
    def accent(name, base, mark):
        w_, ps, a, b = G[base]; cap = base[0].isupper() or base.startswith('cap'); y = H + 40 if cap else XH + 56
        m = scale(marks[mark], 1, .90) if cap else marks[mark]; c = {'L': s / 2 + 6, 'Lslash': s / 2, 'dotlessj': w_ - s / 2, 'F': w_ / 2}.get(base, w_ / 2)
        m = move(m, c - (box(m)[0] + box(m)[2]) / 2, y); x0, _, x1, _ = box(m); pad = 22
        G[name] = (w_, ps + m, max(a, pad - x0), max(b, pad - (w_ - x1)) if base != 'L' else b)
    table = {'grave': 'AEIOUaeiou', 'acute': 'AEIOUYaeiouyCcNnSsZzLRrWw', 'circumflex': 'AEIOUaeiouCcGgHhJjSsWwYy', 'caron': 'CcDEeNnRrSsTZzGgAaOo', 'dieresis': 'AEIOUYaeiouyWw', 'tilde': 'ANOanoIiUu', 'breve': 'AaGgEeIiUuOo', 'macron': 'AaEeIiOoUu', 'dotaccent': 'CcEeGgIZz', 'ring': 'AaUu', 'hungarumlaut': 'OoUu'}
    for mark, letters in table.items():
        for l in letters:
            if l == 'h': continue
            accent(l + mark, {'i': 'dotlessi', 'j': 'dotlessj'}.get(l, l), mark)
    m = move(scale(marks['acute'], 1, .90), s / 2 - 8, ASC + 36); G['lacute'] = (s, G['l'][1] + m, r, r + 14)
    under = {'ogonek': {'A': W * 1.14 - SD - 2, 'a': w - 112, 'E': W * .88 - 118, 'e': w - 122, 'I': s / 2 - 46, 'i': s / 2 - 46, 'U': W * .5 - 20, 'u': w - 112}, 'cedilla': {l: G[l][0] / 2 for l in 'CcSsTt'}, 'commaaccent': {l: G[l][0] / 2 for l in 'GKkLlNnRrSsTt'}}
    for mark, letters in under.items():
        for l, x in letters.items():
            w_, ps, a, b = G[l]; m = {'ogonek': ogonek, 'cedilla': cedilla, 'commaaccent': below}[mark]()
            if l in 'rRl' and mark == 'commaaccent' and l != 'R': x = s / 2
            if l == 't': x = w1 / 2 + 10
            G[l + mark] = (w_, ps + move(m, x), a, max(b, 14 + box(move(m, x))[2] - w_))
    w_, ps, a, b = G['g']; m = turn(below(), 0, 0); G['gcommaaccent'] = (w_, ps + move(m, w_ / 2, XH + 50 - box(m)[1]), a, b)
    tick = lambda x, top: move(scale(comma(s), .72), x, top - s * .72)
    for l, x, top, more in (('d', w + 16, ASC, 74), ('t', x0 + s + 26, XH + 196, 34), ('l', s + 16, ASC, 74), ('L', s + 40, H, 0)):
        w_, ps, a, b = G[l]; G[l + 'caron'] = (w_, ps + tick(x, top), a, b + more - (r - 14 if more == 74 else 0))

    # ---- Cyrillic
    for cyr, lat in zip('АВЕКМНОРСТХІЈЅ', 'ABEKMHOPCTXIJS'): G['cap' + cyr] = G[lat]
    for cyr, lat in zip('аеорсухіјѕ', 'aeopcyxijs'): G['sm' + cyr] = G[lat]
    for p, h, q in (('cap', H, W), ('sm', XH, w)):
        c_ = lambda l: p + (l.lower() if p == 'sm' else l)
        g(c_('Б'), q, be(q, h), r, e); g(c_('Г'), q * .80, ghe(q * .80, h), r, 8); v = q * 1.26; g(c_('Д'), v, de(v, h), 12)
        v = q * 1.80; g(c_('Ж'), v, zhe(v, h), 6); g(c_('З'), q * .97, three(q * .97, h), 20, e); v = q * 1.06; g(c_('И'), v, mirror(en(v, h), v))
        v = q * 1.08; g(c_('Л'), v, el(v, h), 10, r); g(c_('П'), q, pe(q, h)); g(c_('Ц'), q, tse(q, h), r, 46); g(c_('Ч'), q * .98, che(q * .98, h), r - 2, r)
        v = q * 1.62; g(c_('Ш'), v, sha(v, h)); g(c_('Щ'), v, sha(v, h) + [rect(v - s, 0, v + 36, t), tail(v + 36)], r, 46)
        g(c_('Ь'), q, soft(q, h), r, e); g(c_('Ъ'), q + 62, move(soft(q, h), 62) + [rect(0, h - t, 62 + s, h)], 10, e); g(c_('Ы'), q + 50 + s, soft(q, h) + [rect(q + 50, 0, q + 50 + s, h)])
        g(c_('Э'), q, backe(q, h), e - 4, e); g(c_('Є'), q, mirror(backe(q, h), q), e, e - 4); v = q * 1.58; g(c_('Ю'), v, yu(v, h), r, e); g(c_('Я'), q, mirror(arr(q, h), q), r - 2, r)
        g(c_('Ґ'), q * .80, ghe(q * .80, h) + [rect(q * .80 - s * .84, h - t, q * .80, h + 92)], r, 8)
    g('capУ', W, you(W, H), r - 2, r); v = W * 1.60; c = v / 2; lo, hi = H * .13, H * .87
    g('capФ', v, [rect(0, lo, v, hi, ('O',) * 4), hole(s, lo + t, c - s / 2, hi - t), hole(c + s / 2, lo + t, v - s, hi - t), rect(c - s / 2, 0, c + s / 2, H)], e)
    v = w * 1.66; c = v / 2; g('smф', v, [rect(0, -o, v, XH + o, ('O',) * 4), hole(s, t - o, c - s / 2, XH + o - t), hole(c + s / 2, t - o, v - s, XH + o - t), rect(c - s / 2, DESC, c + s / 2, ASC)], e)
    g('smб', w, [[(w - 8, ASC), (0, ASC, 'O'), (0, -o, 'O'), (w, -o, 'O'), (w, XH, 'O'), (s, XH), (s, ASC - t, 'i'), (w - 8, ASC - t)], hole(s, t - o, w - s, XH - t)], e)
    g('smв', w, bee(w, XH), r, e); g('smк', w, kay(w, XH, XH), r, 4); v = w * 1.60; g('smм', v, em(v, XH)); g('smн', w, aitch(w, XH)); g('smт', w * .96, tee(w * .96, XH), 10)
    accent('capЁ', 'capЕ', 'dieresis'); accent('smё', 'smе', 'dieresis'); accent('capЇ', 'I', 'dieresis'); accent('smї', 'dotlessi', 'dieresis')
    accent('capЙ', 'capИ', 'breve'); accent('smй', 'smи', 'breve'); accent('capЎ', 'capУ', 'breve'); accent('smў', 'smу', 'breve')

    # ---- figures, all with the same width
    w = W * .98; y5, y6 = H * .60, H * .60; F = {'zero': ring(w, H)}
    c = w * .56; F['one'] = [[(c - s / 2, 0), (c + s / 2, 0), (c + s / 2, H), (c - s / 2 + 8, H), (c - s / 2 - s * .86, H - t * 1.25), (c - s / 2 - s * .86, H - t * 2.35), (c - s / 2, H - t * 1.5)]]
    # 2: the diagonal is as thick as the stems; both its sides are parallel, from the bowl to the foot
    lean, xf, yf = 1.56, s * .84, t * 1.42; hi, lo = yf + lean * (w - s), t + lean * (w - xf)
    F['two'] = cut([[(0, 0), (w, 0), (w, t), (xf, t), (w, lo, 190), (w, H + o, 'O'), (0, H + o, 'O'), (0, H * .70, 'e'), (s, H * .70, 'e'), (s, H + o - t, 'i'), (w - s, H + o - t, 'i'), (w - s, hi, 110), (0, yf)]])
    F['three'] = three(w, H)
    xs = w - s - 26; yb = H * .18; xa = xs - s * .28; k = xa / (H - yb - t); yh = yb + t + (xs - SD * 1.02) / k
    F['four'] = [[(xs, 0), (xs + s, 0), (xs + s, yb), (w + 6, yb), (w + 6, yb + t), (xs + s, yb + t), (xs + s, H), (xa, H), (0, yb + t), (0, yb), (xs, yb)], [(SD * 1.02, yb + t), (xs, yh), (xs, yb + t)]]
    F['five'] = cut([[(0, H * .30, 'e'), (0, -o, 'O'), (w, -o, 'O'), (w, y5, 'O'), (s, y5), (s, H - t), (w * .95, H - t), (w * .95, H), (0, H), (0, y5 - t), (w - s, y5 - t, 'i'), (w - s, t - o, 'i'), (s, t - o, 'i'), (s, H * .30, 'e')]])
    F['six'] = cut([[(w, H * .72, 'e'), (w, H + o, 'O'), (0, H + o, 'O'), (0, -o, 'O'), (w, -o, 'O'), (w, y6, 'O'), (s, y6), (s, H + o - t, 'i'), (w - s, H + o - t, 'i'), (w - s, H * .72, 'e')]]) + [hole(s, t - o, w - s, y6 - t)]
    F['seven'] = [[(w * .16, 0), (w * .16 + SD, 0), (w, H - t), (w, H), (0, H), (0, H - t), (w - SD, H - t)]]
    F['eight'] = [[(0, -o, 'O'), (w, -o, 'O'), (w, ym, 'n'), (w - 6 - n, ym), (w - 6, ym, 'n'), (w - 6, H + o, 'O'), (6, H + o, 'O'), (6, ym, 'n'), (6 + n, ym), (0, ym, 'n')], hole(6 + s, ym + t / 2, w - 6 - s, H + o - t), hole(s, t - o, w - s, ym - t / 2)]
    F['nine'] = turn(F['six'], w, H)
    for name, v in F.items(): g(name, w, v, e)

    # ---- punctuation and signs
    q = s * 1.02; dotq = [rect(0, 0, q, q)]; tk = comma(q); mid = H * .36
    g('period', q, dotq, 18); g('comma', q, tk, 18); g('colon', q, dotq + move(dotq, 0, XH - q), 18); g('semicolon', q, tk + move(dotq, 0, XH - q), 18)
    g('ellipsis', q * 3 + 72, dotq + move(dotq, q + 36) + move(dotq, 2 * q + 72), 18); g('periodcentered', q, move(dotq, 0, H * .5 - q / 2), 18); g('bullet', q * 1.5, [rect(0, H * .5 - q * .75, q * 1.5, H * .5 + q * .75)], 24)
    hi = H - q; left_ = turn(tk, q, 0); up_ = move(tk, 0, hi); lup = move(left_, 0, H - q * .78)
    g('quoteright', q, up_, 14); g('quoteleft', q, lup, 14); g('quotedblright', 2 * q + 24, up_ + move(up_, q + 24), 14); g('quotedblleft', 2 * q + 24, lup + move(lup, q + 24), 14)
    g('quotesinglbase', q, tk, 14); g('quotedblbase', 2 * q + 24, tk + move(tk, q + 24), 14); pin = [[(q * .16, H - 240), (q * .80, H - 240), (q * .96, H), (0, H)]]
    g('quotesingle', q * .96, pin, 16); g('quotedbl', q * .96 * 2 + 30, pin + move(pin, q * .96 + 30), 16)
    excl = dotq + [[(q * .14, q + 52), (q * .86, q + 52), (q, H), (0, H)]]; g('exclam', q, excl, 24); g('exclamdown', q, move(turn(excl, q, H), 0, XH - H), 24)
    w = W * .92; c = w * .48
    ask = cut([[(c - s / 2, q + 46), (c + s / 2, q + 46), (c + s / 2, H * .36), (w, H * .50, 'S'), (w, H + o, 'O'), (0, H + o, 'O'), (0, H * .70, 'e'), (s, H * .70, 'e'), (s, H + o - t, 'i'), (w - s, H + o - t, 'i'), (w - s, H * .555, 'S'), (c - s / 2, H * .43)]]) + [rect(c - q / 2, 0, c + q / 2, q)]
    g('question', w, ask, 16); g('questiondown', w, move(turn(ask, w, H), 0, XH - H), 16)
    for name, v, b in (('hyphen', W * .62, 22), ('endash', W * 1.1, 18), ('emdash', W * 2.1, 18)): g(name, v, [rect(0, mid, v, mid + t)], b)
    g('underscore', W * 1.3, [rect(0, -120, W * 1.3, -120 + t * .8)], 0)
    w = W * .9; sl = [[(0, -30), (SD * .86, -30), (w, H + 30), (w - SD * .86, H + 30)]]; g('slash', w, sl, 4); g('backslash', w, mirror(sl, w), 4); g('bar', s * .8, [rect(0, DESC, s * .8, ASC + 20)], 40)
    v = W * .46; y0, y1 = -60, H + 60; par = [[(v, y0), (v, y0 + t), (s, y0 + t, 'i'), (s, y1 - t, 'i'), (v, y1 - t), (v, y1), (0, y1, 'O'), (0, y0, 'O')]]
    g('parenleft', v, par, e, 12); g('parenright', v, mirror(par, v), 12, e); brk = [[(v, y0), (v, y0 + t), (s, y0 + t), (s, y1 - t), (v, y1 - t), (v, y1), (0, y1), (0, y0)]]
    g('bracketleft', v, brk, r, 12); g('bracketright', v, mirror(brk, v), 12, r); c = H / 2; v = W * .56; x0 = 46
    cur = [[(v, y0), (v, y0 + t), (x0 + s * .9, y0 + t, 16), (x0 + s * .9, c - 20, 30), (x0 + 10, c, 10), (x0 + s * .9, c + 20, 30), (x0 + s * .9, y1 - t, 16), (v, y1 - t), (v, y1), (x0, y1, 70), (x0, c + t / 2, 30), (0, c + t / 2), (0, c - t / 2), (x0, c - t / 2, 30), (x0, y0, 70)]]
    g('braceleft', v, cur, 14, 12); g('braceright', v, mirror(cur, v), 12, 14)
    def angle(k=1): a = W * .40; h = H * .30; z = SD * .96; return a + z, [[(0, h / 2), (a, 0), (a + z, 0), (z, h / 2), (a + z, h), (a, h)]]
    v, an = angle(); an = move(an, 0, XH * .5 - H * .15); two = an + move(an, v * .74)
    g('guilsinglleft', v, an, 14, 18); g('guilsinglright', v, mirror(an, v), 18, 14); g('guillemotleft', v * 1.74, two, 14, 18); g('guillemotright', v * 1.74, mirror(two, v * 1.74), 18, 14)
    w = W * .90; c = w / 2; m = H * .44; u = t * .96; hb = rect(0, m - u / 2, w, m + u / 2)
    g('plus', w, [hb, rect(c - s / 2, m - c, c + s / 2, m + c)], 20); g('minus', w, [hb], 20); eq = [rect(0, m + 34, w, m + 34 + u), rect(0, m - 34 - u, w, m - 34)]; g('equal', w, eq, 20)
    rot = lambda ps, f: change(ps, lambda x, y: (x * math.cos(f) - y * math.sin(f), x * math.sin(f) + y * math.cos(f)))
    stick = [rect(-u * .52, -138, u * .52, 138)]; cr = move(rot(stick, math.pi / 4) + rot(stick, -math.pi / 4), 127, m); g('multiply', 254, cr, 14)
    g('plusminus', w, [rect(0, 0, w, u), hb, rect(c - s / 2, m - c + 14, c + s / 2, m + c)], 20); g('divide', w, [hb, rect(c - q / 2, m + 76, c + q / 2, m + 76 + q * .9), rect(c - q / 2, m - 76 - q * .9, c + q / 2, m - 76)], 20)
    a = H * .25; ls = [[(0, m + 40), (w, m + a), (w, m + a - 90), (106, m), (w, m - a + 90), (w, m - a), (0, m - 40)]]; g('less', w, ls, 18, 20); g('greater', w, mirror(ls, w), 20, 18)
    td = scale(tilde(), 1.18); g('asciitilde', 232, move(td, 116, m - 65), 18); g('asciicircum', 200, [[(0, H - 220), (64, H - 220), (100, H - 120), (136, H - 220), (200, H - 220), (132, H), (68, H)]], 16)
    ow, oh = W * .66, H * .47; a, b = s * .76, t * .76
    small = lambda x, y: [rect(x, y, x + ow, y + oh, (70, 70, 70, 70)), hole(x + a, y + b, x + ow - a, y + oh - b, (16,) * 4)]
    v = ow * 2 + W * .50; c = v / 2; g('percent', v, small(0, H + o - oh) + small(v - ow, -o) + [[(c - W * .33, 0), (c - W * .33 + a, 0), (c + W * .33, H), (c + W * .33 - a, H)]], e)
    g('degree', 168, [ellipse(84, H - 78, 84, 84), ellipse(84, H - 78, 38, 38, True)], 16)
    eu = move(cee(W, H, .70, .30), 40); g('Euro', W + 40, eu + [rect(0, H * .41, W * .76, H * .41 + t * .62), rect(0, H * .54, W * .76, H * .54 + t * .62)], 6, 20)
    g('dollar', W, ess(W, H) + [rect(W / 2 - s * .40, H - t, W / 2 + s * .40, H + 78), rect(W / 2 - s * .40, -78, W / 2 + s * .40, t)], e)
    v = W * 1.02; x0 = 30; g('sterling', v, cut([[(v, H * .70, 'e'), (v, H + o, 'O'), (x0, H + o, 'O'), (x0, t), (0, t), (0, 0), (v, 0), (v, t), (x0 + s, t), (x0 + s, H + o - t, 'i'), (v - s, H + o - t, 'i'), (v - s, H * .70, 'e')]]) + [rect(0, H * .36, v * .76, H * .36 + t * .86)], 12, 16)
    w_, ps, a_, b_ = G['Y']; G['yen'] = (w_, ps + [rect(w_ / 2 - 118, H * .30, w_ / 2 + 118, H * .30 + 54), rect(w_ / 2 - 118, H * .17, w_ / 2 + 118, H * .17 + 54)], a_, b_)
    v = W * 1.5; b = s * .78; sk = 46; hsh = [[(x, 0), (x + b, 0), (x + b + sk, H), (x + sk, H)] for x in (54, v - 54 - sk - b)] + [rect(12, H * .58, v, H * .58 + t * .82), rect(0, H * .28, v - 12, H * .28 + t * .82)]; g('numbersign', v, hsh, 10)
    # the ampersand: a closed loop on top, an open bowl below and a leg that crosses them
    bw, foot, leg = 366, 424, 104; m = H * .595; yr = H * .47; d_ = s * SLANT; x0, x1 = 28, 288; lx, ly = 50, m + 26
    g('ampersand', foot, [rect(x0, m - t / 2, x1, H + o, ('S', 'O', 'O', 'O')), hole(x0 + s, m + t / 2, x1 - s, H + o - t),
        [(bw, yr + d_), (bw - s, yr - d_), (bw - s, t - o, 'i'), (s, t - o, 'i'), (s, m - t / 2, 'i'), (190, m - t / 2), (190, m + t / 2), (0, m + t / 2, 'O'), (0, -o, 'O'), (foot - leg - 60, -o), (foot - leg + 6, 0), (bw, 0)],
        [(foot - leg, 0), (foot, 0), (lx + leg, ly), (lx, ly)]], e, 8)
    b = s * .70; c = t * .70; v = W * 1.86; y0, y1 = -96, H - 30; ix, iw = 124, v - 124 - 100; iy, ih = H * .17, H * .46
    g('at', v, [[(v - b, iy), (v, iy, 50), (v, y1, 130), (0, y1, 130), (0, y0, 130), (v - 70, y0), (v - 70, y0 + c), (b, y0 + c, 66), (b, y1 - c, 66), (v - b, y1 - c, 66)], rect(ix, iy, ix + iw, iy + ih, (70, 0, 0, 70)), hole(ix + b, iy + c, ix + iw - b, iy + ih - c, (16, 0, 0, 16)), rect(ix + iw - b, iy, v - b / 2, iy + c), rect(v - b, iy + c - 1, v, iy + c + 60)], 22)
    st = [rect(-26, 0, 26, 132)]
    g('asterisk', 250, [p for i in range(5) for p in move(rot(st, math.radians(72 * i)), 125, H - 138)], 12)
    sc = lambda name, k, weight=1: scale(G[name][1], k)
    def inring(letter, k):
        R_ = 262; c = R_; w_ = G[letter][0]; return [ellipse(c, H / 2, R_, R_ + 40), ellipse(c, H / 2, R_ - 54, R_ + 40 - 54, True)] + move(scale(G[letter][1], k), c - w_ * k / 2, H / 2 - H * k / 2)
    g('copyright', 524, inring('C', .52), 24); g('registered', 524, inring('R', .50), 24); tm = scale(G['T'][1], .46); wt, wm = G['T'][0] * .46, G['M'][0] * .46
    g('trademark', wt + 22 + wm, move(tm, 0, H * .54) + move(scale(G['M'][1], .46), wt + 22, H * .54), 14)
    g('numero', G['N'][0] + 24 + ow, G['N'][1] + move(small(0, 0), G['N'][0] + 24, H - oh) + [rect(G['N'][0] + 30, H * .34, G['N'][0] + 18 + ow, H * .34 + 60)], r, e)
    g('ordfeminine', 250 * .6, move(scale(G['a'][1], .60), 0, H - XH * .60), 16); g('ordmasculine', 250 * .6, move(scale(G['o'][1], .60), 0, H - XH * .60), 16)
    v = W * .9; lo, hi = H * .24, H * .70
    hook = cut([[(v, H * .84, 'e'), (v, H + o, 'O'), (0, H + o, 'O'), (0, H * .5), (s, H * .5), (s, H + o - t, 'i'), (v - s, H + o - t, 'i'), (v - s, H * .84, 'e')]])
    g('section', v, [rect(0, lo, v, hi, ('O', '', 'O', '')), hole(s, lo + t, v - s, hi - t)] + hook + move(turn(hook, v, H), 0, -H * .06), e)
    for name, d_ in (('uni00B9', 'one'), ('uni00B2', 'two'), ('uni00B3', 'three')): g(name, G[d_][0] * .58, move(scale(G[d_][1], .58), 0, H * .42), 14)
    g('cent', G['c'][0], G['c'][1] + [rect(W * .44 - s * .38, XH - t, W * .44 + s * .38, XH + 84), rect(W * .44 - s * .38, -84, W * .44 + s * .38, t)], e, 18)
    g('space', W * .58, [], 0); return G
