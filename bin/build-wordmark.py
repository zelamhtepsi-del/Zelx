#!/usr/bin/env python3
"""
Build the artist's name logo (RU and EN) as SVG outlines: uppercase, the heading typeface
(Masvol Thin, file supplied by the site owner), letter-spacing in em. No font file is needed
for the logo: the outlines are inlined by View::logo(), so nothing loads and nothing moves.

    pip install fonttools uharfbuzz
    python3 bin/build-wordmark.py path/to/font.otf [tracking_em=0.08]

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

NAMES = {'ru': 'АСИЯ БАРЕЕВА', 'en': 'ASIYA BAREEVA'}
OUT = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'site', 'templates', 'assets', 'logo')


def main(font_path, track):
    data = open(font_path, 'rb').read()
    font = TTFont(font_path)
    upm = font['head'].unitsPerEm
    glyphs, order = font.getGlyphSet(), font.getGlyphOrder()
    result = {}
    for code, text in NAMES.items():
        buf = hb.Buffer()
        buf.add_str(text)
        buf.guess_segment_properties()
        hb.shape(hb.Font(hb.Face(data)), buf, {'kern': True})
        pen = SVGPathPen(glyphs, ntos=lambda v: ('%.1f' % v).rstrip('0').rstrip('.'))
        bounds = BoundsPen(glyphs)
        x = 0
        for info, pos in zip(buf.glyph_infos, buf.glyph_positions):
            name = order[info.codepoint]
            # Font units are y-up; SVG is y-down.
            glyphs[name].draw(TransformPen(pen, (1, 0, 0, -1, x + pos.x_offset, -pos.y_offset)))
            glyphs[name].draw(TransformPen(bounds, (1, 0, 0, 1, x + pos.x_offset, pos.y_offset)))
            x += pos.x_advance + track * upm
        result[code] = (pen.getCommands(), bounds.bounds)
    top = max(r[1][3] for r in result.values())
    bottom = min(r[1][1] for r in result.values())
    for code, (path, (x0, _, x1, _)) in result.items():
        height, width = top - bottom, x1 - x0
        svg = (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{x0:.0f} {-top:.0f} {width:.0f} {height:.0f}" '
               f'width="{width / height * 32:.1f}" height="32" fill="currentColor" aria-hidden="true" focusable="false">'
               f'<path d="{path}"/></svg>\n')
        with open(os.path.join(OUT, f'name-{code}.svg'), 'w') as f:
            f.write(svg)
        print(code, f'{width / height:.2f}:1')


if __name__ == '__main__':
    main(sys.argv[1], float(sys.argv[2]) if len(sys.argv) > 2 else 0.08)
