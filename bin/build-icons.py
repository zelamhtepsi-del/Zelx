#!/usr/bin/env python3
"""Builds the site icons from the monogram «АБ» in the site's font (Fira Sans Extra Condensed 400),
framed like the owner's logo (a thin frame with diagonal ticks on the corners), ink on paper.

Writes into site/templates/assets/icons/:
  favicon.svg            vector, for browsers that take SVG icons
  favicon.ico            16, 32 and 48 px (also copied to the site root)
  apple-touch-icon.png   180 px (iPhone home screen)
  icon-192.png, icon-512.png   (Android, web manifest)
  share.png              1200 × 630 preview for links of pages without their own photograph

Run: python3 bin/build-icons.py   (needs fonttools, brotli, pillow; Node with Playwright and Chromium)
"""
import subprocess
from io import BytesIO
from pathlib import Path

from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont
from PIL import Image, ImageDraw

ROOT = Path(__file__).resolve().parent.parent
FONT = ROOT / 'site/templates/assets/fonts/fira-cyrillic-400.woff2'
LOGO = ROOT / 'site/templates/assets/logo/logo.svg'
OUT = ROOT / 'site/templates/assets/icons'
PAPER, INK = '#FBFBFF', '#1D1A05'
TEXT = 'АБ'
S = 512  # master size


def font() -> TTFont:
    f = TTFont(FONT)
    f.flavor = None
    return f


def glyph_paths(f: TTFont, text: str, height: float):
    """SVG path data of text, scaled so capitals are `height` tall; returns (d, width) with origin at the baseline."""
    cmap, glyphs = f.getBestCmap(), f.getGlyphSet()
    cap = f['OS/2'].sCapHeight or f['head'].unitsPerEm * 0.7
    k = height / cap
    pen = SVGPathPen(glyphs)
    x = 0.0
    for ch in text:
        name = cmap[ord(ch)]
        glyphs[name].draw(TransformPen(pen, (k, 0, 0, -k, x, 0)))
        x += glyphs[name].width * k
    return pen.getCommands(), x


def svg(size: int, frame=True) -> str:
    f = font()
    inset = size * 0.13
    line = size * 0.035
    tick = size * 0.07
    cap = size * 0.50
    d, w = glyph_paths(f, TEXT, cap)
    tx, ty = (size - w) / 2, size / 2 + cap / 2
    parts = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {size} {size}">',
             f'<rect width="{size}" height="{size}" fill="{PAPER}"/>']
    if frame:
        a, b = inset, size - inset
        parts.append(f'<rect x="{a}" y="{a}" width="{b - a}" height="{b - a}" fill="none" stroke="{INK}" stroke-width="{line}"/>')
        t = tick * 0.5
        for cx, cy, sx, sy in ((a, a, 1, 1), (b, a, -1, 1), (a, b, 1, -1), (b, b, -1, -1)):
            parts.append(f'<line x1="{cx - sx * t}" y1="{cy - sy * t}" x2="{cx + sx * t}" y2="{cy + sy * t}" '
                         f'stroke="{INK}" stroke-width="{line * 0.8}" stroke-linecap="square"/>')
    parts.append(f'<path transform="translate({tx:.2f} {ty:.2f})" fill="{INK}" d="{d}"/>')
    parts.append('</svg>')
    return ''.join(parts)


NODE = r"""
const {chromium} = require('playwright');
let html = ''; process.stdin.on('data', c => html += c).on('end', async () => {
  const [w, h] = process.argv.slice(1).map(Number);
  const b = await chromium.launch(); const p = await b.newPage({viewport: {width: w, height: h}});
  await p.setContent(html); process.stdout.write(await p.screenshot()); await b.close();
});
"""


def render(html: str, w: int, h: int) -> Image.Image:
    """Renders HTML with Chromium (Playwright for Node), the same engine that shows the site."""
    png = subprocess.run(['node', '-e', NODE, str(w), str(h)], input=html.encode(), capture_output=True, check=True).stdout
    return Image.open(BytesIO(png)).convert('RGB')


def raster(svg_text: str, size: int) -> Image.Image:
    return render(f'<style>html,body{{margin:0}}svg{{display:block;width:{size}px;height:{size}px}}</style>{svg_text}', size, size)


def share_image() -> Image.Image:
    """1200 × 630: the framed logo centred on paper."""
    logo = LOGO.read_text(encoding='utf-8')
    return render('<style>html,body{margin:0;height:100%;background:' + PAPER + ';color:' + INK + '}'
                  'body{display:grid;place-items:center}svg{width:560px;height:auto}</style>' + logo, 1200, 630)


def main() -> None:
    OUT.mkdir(parents=True, exist_ok=True)
    (OUT / 'favicon.svg').write_text(svg(64), encoding='utf-8')
    master = raster(svg(S), S)
    small = raster(svg(S, frame=False), S)  # 16 px: the frame would be a grey smudge
    master.resize((180, 180), Image.LANCZOS).save(OUT / 'apple-touch-icon.png', optimize=True)
    master.resize((192, 192), Image.LANCZOS).save(OUT / 'icon-192.png', optimize=True)
    master.save(OUT / 'icon-512.png', optimize=True)
    ico = [small.resize((16, 16), Image.LANCZOS), master.resize((32, 32), Image.LANCZOS), master.resize((48, 48), Image.LANCZOS)]
    ico[2].save(OUT / 'favicon.ico', sizes=[(16, 16), (32, 32), (48, 48)], append_images=ico[:2])
    (ROOT / 'favicon.ico').write_bytes((OUT / 'favicon.ico').read_bytes())  # /favicon.ico, asked for by search engines
    share_image().save(OUT / 'share.png', optimize=True)
    print('icons written to', OUT.relative_to(ROOT))


if __name__ == '__main__':
    main()
