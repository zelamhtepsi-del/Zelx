#!/usr/bin/env python3
"""
Build the artist's name logo (RU and EN) as SVG outlines from the Forum typeface
(Denis Masharov, SIL Open Font License 1.1). No font file is served: the outlines are inlined.

    pip install fonttools brotli uharfbuzz
    npm pack @fontsource/forum && tar -xzf fontsource-forum-*.tgz
    python3 bin/build-wordmark.py package/files

Writes site/templates/assets/logo/name-ru.svg and name-en.svg. Both share one vertical range,
so the baseline sits at the same height in either language.
"""
import os
import sys

import uharfbuzz as hb
from fontTools.pens.boundsPen import BoundsPen
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont

NAMES = {'ru': 'Асия Бареева', 'en': 'Asiya Bareeva'}
SUBSET = {'ru': 'cyrillic', 'en': 'latin'}
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
OUT = os.path.join(ROOT, 'site', 'templates', 'assets', 'logo')


def load(files_dir, subset):
    font = TTFont(os.path.join(files_dir, f'forum-{subset}-400-normal.woff2'))
    font.flavor = None  # WOFF2 -> plain sfnt for HarfBuzz
    from io import BytesIO
    data = BytesIO()
    font.save(data)
    return TTFont(BytesIO(data.getvalue())), data.getvalue()


def shape(text, font_bytes):
    face = hb.Face(font_bytes)
    hbfont = hb.Font(face)
    buf = hb.Buffer()
    buf.add_str(text)
    buf.guess_segment_properties()
    hb.shape(hbfont, buf, {'kern': True, 'liga': True})
    return buf.glyph_infos, buf.glyph_positions


def outline(font, infos, positions):
    glyph_set = font.getGlyphSet()
    order = font.getGlyphOrder()
    path_pen = SVGPathPen(glyph_set, ntos=lambda v: ('%.1f' % v).rstrip('0').rstrip('.'))
    bounds = BoundsPen(glyph_set)
    x = 0
    for info, pos in zip(infos, positions):
        name = order[info.codepoint]
        offset = (x + pos.x_offset, pos.y_offset)
        # Font units are y-up; SVG is y-down.
        glyph_set[name].draw(TransformPen(path_pen, (1, 0, 0, -1, offset[0], -offset[1])))
        glyph_set[name].draw(TransformPen(bounds, (1, 0, 0, 1, offset[0], offset[1])))
        x += pos.x_advance
    return path_pen.getCommands(), bounds.bounds


def main():
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    files_dir = sys.argv[1]
    results = {}
    for lang, text in NAMES.items():
        font, data = load(files_dir, SUBSET[lang])
        infos, positions = shape(text, data)
        results[lang] = outline(font, infos, positions)
    top = max(b[3] for _, b in results.values())     # highest ink (font units, y-up)
    bottom = min(b[1] for _, b in results.values())  # lowest ink (descenders)
    pad = 10
    os.makedirs(OUT, exist_ok=True)
    for lang, (path, (x_min, _, x_max, _)) in results.items():
        x0, width = x_min - pad, (x_max - x_min) + 2 * pad
        y0, height = -top - pad, (top - bottom) + 2 * pad
        # width/height: intrinsic size for a 32 px tall logo; CSS sets the real height.
        svg = (
            f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{x0:.0f} {y0:.0f} {width:.0f} {height:.0f}" '
            f'width="{width * 32 / height:.1f}" height="32" fill="currentColor" aria-hidden="true" focusable="false">'
            f'<path d="{path}"/></svg>\n'
        )
        with open(os.path.join(OUT, f'name-{lang}.svg'), 'w', encoding='utf-8') as fh:
            fh.write(svg)
        print(f'name-{lang}.svg  {len(svg)} bytes')


if __name__ == '__main__':
    main()
