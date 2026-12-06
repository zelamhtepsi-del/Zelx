#!/usr/bin/env python3
"""
Build the artist's framed logo as SVG from the owner's logo image (site/setup/content/logo-source.jpg).

The lettering is traced (potrace) from the image. The frame and the four corner ticks are drawn as
clean primitives at the positions measured on the image, each with its own class, so CSS can animate
them on the loading screen: .lg-frame (rectangle, pathLength=1), .lg-tick--tl/tr/bl/br, .lg-text.
Everything is currentColor; View::logo() inlines the file, so nothing loads and nothing moves.

    pip install potracer numpy pillow
    python3 bin/build-logo.py [site/setup/content/logo-source.jpg]

Writes site/templates/assets/logo/logo.svg.
"""
import math
import os
import sys

import numpy as np
import potrace
from PIL import Image

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'site', 'templates', 'assets', 'logo', 'logo.svg')
PAD = 6  # room for the ticks' outer ends


def band(profile, threshold, lo, hi):
    """Centre and thickness of the first run of rows/columns above threshold within [lo, hi)."""
    idx = [i for i in range(lo, hi) if profile[i] > threshold]
    run = [idx[0]]
    for i in idx[1:]:
        if i != run[-1] + 1:
            break
        run.append(i)
    return (run[0] + run[-1] + 1) / 2, len(run)


def main(src):
    ink = np.array(Image.open(src).convert('L')) < 128
    h, w = ink.shape
    rows, cols = ink.sum(1), ink.sum(0)

    # Frame: the long horizontal rows and the full-height columns at the edges.
    top, t_th = band(rows, w * 0.5, 0, h // 4)
    bottom, b_th = band(rows, w * 0.5, h * 3 // 4, h)
    left, l_th = band(cols, h * 0.6, 0, w // 8)
    right, r_th = band(cols, h * 0.6, w * 7 // 8, w)
    stroke = (t_th + b_th + l_th + r_th) / 4

    # Ticks: the diagonal strokes through each corner. Measured on the top-left one: pixels near
    # the corner that are not part of the frame, projected on the diagonal.
    size = int(stroke * 4)
    ys, xs = np.nonzero(ink[:size, :size])
    off = (np.abs(xs + 0.5 - left) > stroke / 2) & (np.abs(ys + 0.5 - top) > stroke / 2)
    xs, ys = xs[off] + 0.5, ys[off] + 0.5
    along = ((xs - left) + (ys - top)) / math.sqrt(2)
    across = ((xs - left) - (ys - top)) / math.sqrt(2)
    t_out, t_in = -along.min(), along.max()  # distance outward / inward from the corner
    t_w = across.max() - across.min()

    # Lettering: everything well inside the frame.
    m = int(stroke * 3)
    letters = np.zeros_like(ink)
    inner = (slice(int(top + m), int(bottom - m)), slice(int(left + m), int(right - m)))
    letters[inner] = ink[inner]
    # potracer takes an "is paper" array (True = white) and traces the dark shapes.
    path = potrace.Bitmap(~letters).trace(turdsize=4, alphamax=1.0, opticurve=True, opttolerance=0.2)
    d = []
    for curve in path:
        s = curve.start_point
        d.append(f'M{s.x + PAD:.1f} {s.y + PAD:.1f}')
        for seg in curve.segments:
            if seg.is_corner:
                d.append(f'L{seg.c.x + PAD:.1f} {seg.c.y + PAD:.1f}L{seg.end_point.x + PAD:.1f} {seg.end_point.y + PAD:.1f}')
            else:
                d.append(f'C{seg.c1.x + PAD:.1f} {seg.c1.y + PAD:.1f} {seg.c2.x + PAD:.1f} {seg.c2.y + PAD:.1f} {seg.end_point.x + PAD:.1f} {seg.end_point.y + PAD:.1f}')
        d.append('Z')

    x0, y0, x1, y1 = left + PAD, top + PAD, right + PAD, bottom + PAD
    k = 1 / math.sqrt(2)
    ticks = []
    for name, (cx, cy, sx, sy) in {'tl': (x0, y0, -1, -1), 'tr': (x1, y0, 1, -1), 'bl': (x0, y1, -1, 1), 'br': (x1, y1, 1, 1)}.items():
        ax, ay = cx + sx * t_out * k, cy + sy * t_out * k
        bx, by = cx - sx * t_in * k, cy - sy * t_in * k
        ticks.append(f'<path class="lg-tick lg-tick--{name}" style="transform-origin:{cx:.1f}px {cy:.1f}px" '
                     f'd="M{ax:.1f} {ay:.1f}L{bx:.1f} {by:.1f}" stroke-width="{t_w:.1f}"/>')

    vw, vh = w + 2 * PAD, h + 2 * PAD
    svg = (
        f'<svg class="lg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {vw} {vh}" width="{vw}" height="{vh}" aria-hidden="true" focusable="false">'
        f'<g fill="none" stroke="currentColor">'
        f'<rect class="lg-frame" x="{x0:.1f}" y="{y0:.1f}" width="{x1 - x0:.1f}" height="{y1 - y0:.1f}" stroke-width="{stroke:.1f}" pathLength="1"/>'
        + ''.join(ticks) +
        f'</g><path class="lg-text" fill="currentColor" d="{"".join(d)}"/></svg>\n'
    )
    os.makedirs(os.path.dirname(OUT), exist_ok=True)
    with open(OUT, 'w') as f:
        f.write(svg)
    print(f'{OUT}: {vw}x{vh}, frame stroke {stroke:.1f}, ticks {t_out:.1f}/{t_in:.1f} x {t_w:.1f}, {len(path)} letter contours')


if __name__ == '__main__':
    main(sys.argv[1] if len(sys.argv) > 1 else os.path.join(ROOT, 'site', 'setup', 'content', 'logo-source.jpg'))
