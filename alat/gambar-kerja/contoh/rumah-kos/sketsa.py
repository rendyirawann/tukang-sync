"""Tiruan sketsa tangan kontraktor, sebagai contoh bahan masukan."""

from __future__ import annotations

import math
import random
from pathlib import Path

from PIL import Image, ImageDraw, ImageFilter, ImageFont

random.seed(7)
W, H = 1800, 1350
TINTA, MERAH = (38, 52, 110), (176, 44, 44)
img = Image.new("RGB", (W, H), (250, 247, 238))
d = ImageDraw.Draw(img)
for y in range(70, H, 46):
    d.line([(0, y), (W, y)], fill=(214, 224, 236), width=2)
d.line([(110, 0), (110, H)], fill=(236, 190, 190), width=3)


def font(n: int) -> ImageFont.FreeTypeFont:
    return ImageFont.truetype("C:/Windows/Fonts/segoepr.ttf", n)


def garis(a, b, warna=TINTA, tebal=5, goyang=2.4) -> None:
    """Garis tangan: sedikit bergelombang dan kelewatan di ujungnya."""
    p = math.dist(a, b)
    n = max(2, int(p / 38))
    ux, uy = (b[0] - a[0]) / p, (b[1] - a[1]) / p
    lebih = random.uniform(-3, 9)
    titik = [(a[0] + (b[0] - a[0]) * i / n + random.uniform(-goyang, goyang), a[1] + (b[1] - a[1]) * i / n + random.uniform(-goyang, goyang)) for i in range(n + 1)]
    titik[-1] = (b[0] + ux * lebih, b[1] + uy * lebih)
    d.line(titik, fill=warna, width=tebal, joint="curve")


def kotak(x0, y0, x1, y1, **k) -> None:
    for a, b in (((x0, y0), (x1, y0)), ((x1, y0), (x1, y1)), ((x1, y1), (x0, y1)), ((x0, y1), (x0, y0))):
        garis(a, b, **k)


def tulis(x, y, isi, n=30, warna=TINTA) -> None:
    lapis = Image.new("RGBA", (int(len(isi) * n * 0.8) + 40, n * 2 + 20), (0, 0, 0, 0))
    ImageDraw.Draw(lapis).text((10, 4), isi, font=font(n), fill=(*warna, 255))
    lapis = lapis.rotate(random.uniform(-1.6, 1.6), expand=True, resample=Image.BICUBIC)
    img.paste(lapis, (int(x), int(y)), lapis)


tulis(150, 14, "KOS 2 LT - LANTAI 2  (10 kamar)", 40)
S, X, Y = 0.066, 210, 180  # piksel per mm
bx = lambda mm: X + mm * S  # noqa: E731
by = lambda mm: Y + mm * S  # noqa: E731
kotak(bx(0), by(0), bx(19800), by(11800), tebal=7)
garis((bx(3300), by(5000)), (bx(19800), by(5000)), tebal=6)
garis((bx(0), by(6800)), (bx(19800), by(6800)), tebal=6)
for i in range(1, 6):
    garis((bx(i * 3300), by(0)), (bx(i * 3300), by(5000)))
    garis((bx(i * 3300), by(6800)), (bx(i * 3300), by(11800)))


def km(as_i, bawah, arah) -> None:
    x0, x1 = as_i * 3300, as_i * 3300 + arah * 1600
    v0, v1 = (6800, 9000) if bawah else (5000, 2800)
    garis((bx(x1), by(v0)), (bx(x1), by(v1)), tebal=4)
    garis((bx(x0), by(v1)), (bx(x1), by(v1)), tebal=4)
    tulis(bx(min(x0, x1)) + 26, by(min(v0, v1)) + 34, "KM", 24)


for i, bawah, arah in ((1, 1, -1), (1, 1, 1), (3, 1, -1), (3, 1, 1), (5, 1, -1), (5, 1, 1), (2, 0, -1), (2, 0, 1), (5, 0, -1), (5, 0, 1)):
    km(i, bawah, arah)
for i in range(6):
    tulis(bx(i * 3300) + 62, by(10000), f"20{i + 1}", 30)
for i, n in ((1, "207"), (2, "208"), (4, "209"), (5, "210")):
    tulis(bx(i * 3300) + 62, by(900), n, 30)
for k in range(8):
    garis((bx(300), by(900 + k * 400)), (bx(3000), by(900 + k * 400)), tebal=3)
tulis(bx(550), by(4150), "tangga", 26)
tulis(bx(3 * 3300) + 40, by(1500), "dapur", 30)
tulis(bx(3 * 3300) + 24, by(2300), "bersama", 26)
tulis(bx(8200), by(5350), "selasar 1,8 m", 32)
for i in range(6):
    tulis(bx(i * 3300) + 64, by(11800) + 14, "3,3", 30, MERAH)
garis((bx(0), by(11800) + 78), (bx(19800), by(11800) + 78), MERAH, 3)
tulis(bx(9000), by(11800) + 78, "19,8 m", 32, MERAH)
for v, isi in ((2100, "5 m"), (5500, "1,8"), (8900, "5 m")):
    tulis(bx(19800) + 20, by(v), isi, 32, MERAH)
for i, isi in enumerate(["- dinding bata 15, KM di dalam ukuran 1,5 x 2,1", "- tiap kamar: kasur 120, lemari, meja, AC 1/2 pk",
                         "- KM: kloset duduk, wastafel, shower. shaft pipa di pojok, 2 KM adu punggung"]):
    tulis(170, 1096 + i * 50, isi, 30)
tulis(1130, 1262, "tolong dibuatkan gambar kerjanya ya", 30, MERAH)

img = img.filter(ImageFilter.GaussianBlur(0.6)).rotate(-0.7, resample=Image.BICUBIC, fillcolor=(228, 222, 208))
img.save(Path(__file__).with_name("sketsa.png"), optimize=True)
