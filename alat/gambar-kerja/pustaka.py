"""Pustaka gambar kerja: lapisan, simbol, perabot, pipa, kop, dan viewport.

Semua ukuran model dalam milimeter skala 1:1. Tinggi teks dan simbol ditulis
dalam milimeter KERTAS, lalu dikalikan skala bidangnya, sehingga hasil cetak
seragam di 1:50 maupun 1:20.
"""

from __future__ import annotations

import math
from collections.abc import Callable, Iterable

import ezdxf
from ezdxf.enums import TextEntityAlignment as Rata
from shapely.geometry import LineString, MultiPolygon, Polygon, box
from shapely.geometry.base import BaseGeometry
from shapely.ops import unary_union

Titik = tuple[float, float]

# nama: (warna RGB atau None = hitam/putih, tebal 1/100 mm, jenis garis)
LAPISAN: dict[str, tuple[tuple[int, int, int] | None, int, str]] = {
    "A-DINDING-ISI": ((176, 180, 186), 5, "CONTINUOUS"),
    "A-DINDING": (None, 50, "CONTINUOUS"),
    "A-KOLOM": ((70, 74, 82), 35, "CONTINUOUS"),
    "A-PINTU": ((60, 64, 72), 25, "CONTINUOUS"),
    "A-JENDELA": ((0, 135, 150), 25, "CONTINUOUS"),
    "A-LANTAI": ((190, 196, 204), 9, "CONTINUOUS"),
    "A-TANGGA": ((70, 74, 82), 18, "CONTINUOUS"),
    "A-PLAFON": ((130, 136, 146), 18, "CONTINUOUS"),
    "I-PERABOT": ((52, 104, 184), 18, "CONTINUOUS"),
    "P-SANITAIR": ((30, 78, 150), 25, "CONTINUOUS"),
    "P-AIR-BERSIH": ((0, 150, 214), 40, "CONTINUOUS"),
    "P-AIR-KOTOR": ((168, 84, 28), 50, "CONTINUOUS"),
    "P-AIR-BEKAS": ((22, 146, 84), 40, "CONTINUOUS"),
    "P-VENT": ((150, 84, 190), 30, "DASHED"),
    "E-LAMPU": ((214, 132, 0), 25, "CONTINUOUS"),
    "E-SIRKUIT": ((224, 158, 40), 18, "DASHED"),
    "E-DAYA": ((206, 46, 86), 25, "CONTINUOUS"),
    "E-DAYA-SIRKUIT": ((222, 104, 134), 18, "DASHED"),
    "M-AC": ((104, 84, 200), 25, "CONTINUOUS"),
    "G-AS": ((150, 60, 60), 13, "CENTER"),
    "G-DIMENSI": ((70, 90, 84), 13, "CONTINUOUS"),
    "G-TEKS": (None, 18, "CONTINUOUS"),
    "G-POTONGAN": ((190, 30, 30), 50, "DASHDOT"),
    "G-KOP": (None, 35, "CONTINUOUS"),
    "G-VIEWPORT": ((120, 120, 120), 9, "CONTINUOUS"),
}

LTS = 3.5  # panjang pola garis putus di kertas
FONT = "TS"


class Gambar:
    """Satu berkas DWG/DXF."""

    def __init__(self) -> None:
        self.doc = ezdxf.new("R2018", setup=["linetypes"], units=ezdxf.units.MM)
        d = self.doc
        d.header["$MEASUREMENT"] = 1
        d.header["$LTSCALE"] = 1.0
        d.header["$PSLTSCALE"] = 0
        d.header["$LWDISPLAY"] = 1
        d.styles.new(FONT, dxfattribs={"font": "arial.ttf"})
        d.styles.new(FONT + "-TEBAL", dxfattribs={"font": "arialbd.ttf"})
        for nama, (rgb, tebal, garis) in LAPISAN.items():
            lp = d.layers.new(nama, dxfattribs={"linetype": garis, "lineweight": tebal, "color": 7})
            if rgb:
                lp.rgb = rgb
        d.layers.get("G-VIEWPORT").dxf.plot = 0
        self.msp = d.modelspace()
        self.jumlah: dict[str, int] = {}
        _simbol(self)
        _perabot(self)

    def hitung(self, kode: str) -> None:
        self.jumlah[kode] = self.jumlah.get(kode, 0) + 1

    def gaya_dimensi(self, skala: float) -> str:
        nama = f"TS-{skala:g}"
        if nama not in self.doc.dimstyles:
            self.doc.dimstyles.new(nama, dxfattribs={
                "dimtxsty": FONT, "dimscale": skala, "dimtxt": 2.0, "dimtsz": 1.0, "dimasz": 1.0,
                "dimexe": 1.0, "dimexo": 1.5, "dimdle": 0.8, "dimgap": 0.7, "dimtad": 1, "dimdec": 0,
                "dimtih": 0, "dimtoh": 0, "dimtix": 1, "dimtofl": 1, "dimzin": 8, "dimlfac": 1,
                "dimlwd": 13, "dimlwe": 13, "dimclrd": 256, "dimclre": 256, "dimclrt": 256,
            })
        return nama

    def blok(self, nama: str, isi: Callable[[Lokal], None]) -> None:
        if nama not in self.doc.blocks:
            isi(Lokal(self, self.doc.blocks.new(nama), 1))


class Lokal:
    """Bidang gambar dengan koordinat (u, v) sendiri; bisa dicerminkan."""

    def __init__(self, g: Gambar, ruang, skala: float, ox: float = 0, oy: float = 0, sx: int = 1, sy: int = 1) -> None:
        self.g, self.ruang, self.sk = g, ruang, skala
        self.ox, self.oy, self.sx, self.sy = ox, oy, sx, sy

    def turunan(self, u: float, v: float, sx: int = 1, sy: int = 1) -> Lokal:
        x, y = self.p(u, v)
        return Lokal(self.g, self.ruang, self.sk, x, y, self.sx * sx, self.sy * sy)

    # -- koordinat -----------------------------------------------------
    def p(self, u: float, v: float) -> Titik:
        return self.ox + self.sx * u, self.oy + self.sy * v

    def at(self, lapis: str, **lain) -> dict:
        return {"layer": lapis, "ltscale": self.sk * LTS, **lain}

    # -- bentuk dasar --------------------------------------------------
    def garis(self, a: Titik, b: Titik, lapis: str, **k) -> None:
        self.ruang.add_line(self.p(*a), self.p(*b), dxfattribs=self.at(lapis, **k))

    def poli(self, titik: Iterable[Titik], lapis: str, tutup: bool = False, **k) -> None:
        self.ruang.add_lwpolyline([self.p(*t) for t in titik], close=tutup, dxfattribs=self.at(lapis, **k))

    def kotak(self, u0: float, v0: float, u1: float, v1: float, lapis: str, r: float = 0, **k) -> None:
        if r:
            self.bidang(box(u0 + r, v0 + r, u1 - r, v1 - r).buffer(r, quad_segs=4), lapis, **k)
        else:
            self.poli([(u0, v0), (u1, v0), (u1, v1), (u0, v1)], lapis, True, **k)

    def lingkaran(self, u: float, v: float, r: float, lapis: str, **k) -> None:
        self.ruang.add_circle(self.p(u, v), r, dxfattribs=self.at(lapis, **k))

    def elips(self, u: float, v: float, ru: float, rv: float, lapis: str, **k) -> None:
        panjang, rasio = ((ru, 0), rv / ru) if ru >= rv else ((0, rv), ru / rv)
        self.ruang.add_ellipse(self.p(u, v), major_axis=panjang, ratio=rasio, dxfattribs=self.at(lapis, **k))

    def lengkung(self, a: Titik, b: Titik, cekung: float, lapis: str) -> None:
        """Busur dari a ke b, dipakai untuk garis sirkuit listrik."""
        c = cekung * self.sx * self.sy
        (x0, y0), (x1, y1) = self.p(*a), self.p(*b)
        self.ruang.add_lwpolyline([(x0, y0, c), (x1, y1, 0)], format="xyb", dxfattribs=self.at(lapis))

    def bidang(self, geo: BaseGeometry, lapis: str, **k) -> None:
        """Garis tepi poligon shapely (termasuk lubangnya)."""
        for pg in _poligon(geo):
            for cincin in (pg.exterior, *pg.interiors):
                self.poli(list(cincin.coords)[:-1], lapis, True, **k)

    def isi(self, geo: BaseGeometry, lapis: str) -> None:
        """Arsir solid."""
        for pg in _poligon(geo):
            h = self.ruang.add_hatch(color=256, dxfattribs={"layer": lapis})
            h.paths.add_polyline_path([self.p(*t) for t in list(pg.exterior.coords)[:-1]], is_closed=True, flags=1)
            for lubang in pg.interiors:
                h.paths.add_polyline_path([self.p(*t) for t in list(lubang.coords)[:-1]], is_closed=True, flags=16)

    def ubin(self, wilayah: BaseGeometry, langkah_u: float, langkah_v: float, u0: float, v0: float, lapis: str = "A-LANTAI") -> None:
        """Garis nat, dipotong rapi oleh wilayah (perabot tidak tertimpa)."""
        a, b, c, d = wilayah.bounds
        garis = [LineString([(u, b), (u, d)]) for u in _deret(u0, langkah_u, a, c)]
        garis += [LineString([(a, v), (c, v)]) for v in _deret(v0, langkah_v, b, d)]
        for ln in garis:
            potong = ln.intersection(wilayah)
            for s in getattr(potong, "geoms", [potong]):
                if s.geom_type == "LineString" and s.length > 1:
                    self.garis(s.coords[0], s.coords[-1], lapis)

    # -- teks, ukuran, penunjuk ----------------------------------------
    def teks(self, u: float, v: float, isi: str, tinggi: float = 2.2, rata: Rata = Rata.MIDDLE_CENTER, tebal: bool = False,
             putar: float = 0, lapis: str = "G-TEKS") -> None:
        self.ruang.add_text(isi, height=tinggi * self.sk, rotation=putar, dxfattribs={
            "layer": lapis, "style": FONT + ("-TEBAL" if tebal else ""),
        }).set_placement(self.p(u, v), align=rata)

    def ukur(self, a: Titik, b: Titik, geser: float, tegak: bool = False) -> None:
        """Garis ukuran; `geser` = jarak dari titik a dalam mm kertas (arah layar)."""
        pa, pb = self.p(*a), self.p(*b)
        dasar = (pa[0] + geser * self.sk, pa[1]) if tegak else (pa[0], pa[1] + geser * self.sk)
        self.ruang.add_linear_dim(base=dasar, p1=pa, p2=pb, angle=90 if tegak else 0,
                                  dimstyle=self.g.gaya_dimensi(self.sk), dxfattribs={"layer": "G-DIMENSI"}).render()

    def rantai(self, titik: list[Titik], geser: float, tegak: bool = False) -> None:
        """Ukuran berantai; semua segmen sejajar pada satu garis."""
        x0, y0 = self.p(*titik[0])
        for a, b in zip(titik, titik[1:]):
            xa, ya = self.p(*a)
            koreksi = (x0 - xa if tegak else y0 - ya) / self.sk
            self.ukur(a, b, geser + koreksi, tegak)

    def penunjuk(self, u: float, v: float, x_teks: float, y_teks: float, isi: str, tinggi: float = 1.9) -> None:
        """Garis penunjuk ke (u, v); posisi teks dalam mm kertas relatif titik asal bidang."""
        tx, ty = self.ox + x_teks * self.sk, self.oy + y_teks * self.sk
        x, y = self.p(u, v)
        arah = 1 if tx >= x else -1
        siku = tx - arah * 6 * self.sk
        a = {"layer": "G-TEKS", "lineweight": 13}
        self.ruang.add_lwpolyline([(x, y), (siku, ty), (tx - arah * self.sk, ty)], dxfattribs=a)
        self.ruang.add_circle((x, y), 0.5 * self.sk, dxfattribs=a)
        self.ruang.add_text(isi, height=tinggi * self.sk, dxfattribs={"layer": "G-TEKS", "style": FONT}).set_placement(
            (tx, ty), align=Rata.MIDDLE_LEFT if arah > 0 else Rata.MIDDLE_RIGHT)

    # -- sisipan -------------------------------------------------------
    def benda(self, nama: str, u: float, v: float, putar: float = 0, lapis: str = "I-PERABOT") -> None:
        """Blok berukuran nyata; ikut tercermin bersama bidangnya."""
        sudut = putar if self.sx * self.sy > 0 else -putar
        self.ruang.add_blockref(nama, self.p(u, v), dxfattribs={
            "layer": lapis, "xscale": self.sx, "yscale": self.sy, "rotation": sudut})

    def simbol(self, nama: str, u: float, v: float, arah: Titik = (0, 1), lapis: str = "0") -> None:
        """Simbol seukuran kertas; `arah` = hadap simbol dalam koordinat (u, v)."""
        sudut = math.degrees(math.atan2(self.sy * arah[1], self.sx * arah[0])) - 90
        self.ruang.add_blockref(nama, self.p(u, v), dxfattribs={
            "layer": lapis, "xscale": self.sk, "yscale": self.sk, "rotation": sudut})

    # -- elemen bangunan -----------------------------------------------
    def dinding(self, geo: BaseGeometry) -> None:
        self.isi(geo, "A-DINDING-ISI")
        self.bidang(geo, "A-DINDING")

    def pintu(self, engsel: Titik, tutup: Titik, buka: Titik, lebar: float, tebal: float = 40) -> None:
        """`tutup` dan `buka` = vektor satuan arah daun saat tertutup dan terbuka."""
        (u, v), (a, b), (c, d) = engsel, tutup, buka
        self.poli([(u, v), (u + c * lebar, v + d * lebar), (u + c * lebar + a * tebal, v + d * lebar + b * tebal),
                   (u + a * tebal, v + b * tebal)], "A-PINTU", True)
        x0, x1 = (self.sx * a, self.sy * b), (self.sx * c, self.sy * d)
        s0, s1 = math.degrees(math.atan2(x0[1], x0[0])), math.degrees(math.atan2(x1[1], x1[0]))
        if x0[0] * x1[1] - x0[1] * x1[0] < 0:
            s0, s1 = s1, s0
        self.ruang.add_arc(self.p(u, v), lebar, s0, s1, dxfattribs=self.at("A-PINTU", lineweight=13, linetype="DASHED"))

    def jendela(self, u0: float, v0: float, u1: float, v1: float) -> None:
        """Bukaan jendela di dinding mendatar (u lebih panjang) atau tegak."""
        self.kotak(u0, v0, u1, v1, "A-JENDELA")
        if u1 - u0 >= v1 - v0:
            t = (v0 + v1) / 2
            self.garis((u0, t - 12), (u1, t - 12), "A-JENDELA")
            self.garis((u0, t + 12), (u1, t + 12), "A-JENDELA")
            self.kotak((u0 + u1) / 2 - 25, t - 35, (u0 + u1) / 2 + 25, t + 35, "A-JENDELA")
        else:
            t = (u0 + u1) / 2
            self.garis((t - 12, v0), (t - 12, v1), "A-JENDELA")
            self.garis((t + 12, v0), (t + 12, v1), "A-JENDELA")

    def pipa(self, lapis: str, *jalur: tuple[list[Titik], float], nyata: bool = True) -> None:
        """Jalur pipa (titik, diameter luar) satu sistem.

        `nyata` menggambar dua sisi pipa dan menyatukan sambungannya; bila
        tidak, tiap jalur menjadi satu garis sumbu.
        """
        if nyata:
            badan = [LineString(t).buffer(d / 2, cap_style="flat", join_style="round", quad_segs=6) for t, d in jalur]
            self.bidang(gabung(*badan), lapis, linetype="CONTINUOUS")
        for titik, _ in jalur:
            self.poli(titik, lapis, **({"lineweight": 9, "linetype": "CENTER"} if nyata else {}))


def _deret(mulai: float, langkah: float, dari: float, sampai: float) -> list[float]:
    n = math.ceil((dari - mulai) / langkah)
    hasil = []
    while (x := mulai + n * langkah) < sampai - 1:
        if x > dari + 1:
            hasil.append(x)
        n += 1
    return hasil


def _poligon(geo: BaseGeometry) -> list[Polygon]:
    if isinstance(geo, Polygon):
        return [] if geo.is_empty else [geo]
    if isinstance(geo, MultiPolygon):
        return list(geo.geoms)
    return [p for g in getattr(geo, "geoms", []) for p in _poligon(g)]


def gabung(*kotak2: BaseGeometry) -> BaseGeometry:
    return unary_union(kotak2)


# ----------------------------------------------------------------------
# Simbol (satuan = mm kertas, hadap ke +y)
# ----------------------------------------------------------------------
def _simbol(g: Gambar) -> None:
    def lampu(b: Lokal) -> None:
        b.lingkaran(0, 0, 1.6, "E-LAMPU")
        k = 1.6 * math.sqrt(0.5)
        b.garis((-k, -k), (k, k), "E-LAMPU")
        b.garis((-k, k), (k, -k), "E-LAMPU")

    def saklar(b: Lokal) -> None:
        b.lingkaran(0, 0.8, 0.8, "E-LAMPU")
        b.poli([(0.5, 1.4), (1.9, 3.2), (2.7, 2.6)], "E-LAMPU")

    def stopkontak(b: Lokal) -> None:
        b.ruang.add_arc((0, 0.3), 1.3, 0, 180, dxfattribs={"layer": "E-DAYA"})
        b.garis((-1.3, 0.3), (1.3, 0.3), "E-DAYA")
        b.garis((0, 1.6), (0, 2.6), "E-DAYA")
        b.garis((-1.2, 1.6), (1.2, 1.6), "E-DAYA")

    def mcb(b: Lokal) -> None:
        b.kotak(-2, 0, 2, 1.8, "E-DAYA")
        b.isi(Polygon([(-2, 0), (2, 0), (2, 1.8)]), "E-DAYA")

    def asap(b: Lokal) -> None:
        b.lingkaran(0, 0, 1.4, "E-DAYA")
        b.lingkaran(0, 0, 0.5, "E-DAYA")

    def fd(b: Lokal) -> None:
        b.kotak(-1.2, -1.2, 1.2, 1.2, "P-AIR-BEKAS")
        b.lingkaran(0, 0, 0.8, "P-AIR-BEKAS")

    def exhaust(b: Lokal) -> None:
        b.kotak(-1.5, -1.5, 1.5, 1.5, "M-AC")
        b.elips(-0.65, 0, 0.6, 0.35, "M-AC")
        b.elips(0.65, 0, 0.6, 0.35, "M-AC")

    def utara(b: Lokal) -> None:
        b.lingkaran(0, 0, 7, "G-TEKS")
        b.poli([(0, 9), (-3.4, -5), (0, -2.6)], "G-TEKS", True)
        b.poli([(0, 9), (3.4, -5), (0, -2.6)], "G-TEKS", True)
        b.isi(Polygon([(0, 9), (3.4, -5), (0, -2.6)]), "G-TEKS")

    for nama, fungsi in {"S-LAMPU": lampu, "S-SAKLAR": saklar, "S-STOPKONTAK": stopkontak, "S-MCB": mcb,
                         "S-ASAP": asap, "S-FD": fd, "S-EXHAUST": exhaust, "S-UTARA": utara}.items():
        g.blok(nama, fungsi)


# ----------------------------------------------------------------------
# Perabot & sanitair (satuan = mm nyata)
# ----------------------------------------------------------------------
def _perabot(g: Gambar) -> None:
    P, S = "I-PERABOT", "P-SANITAIR"

    def kasur(b: Lokal) -> None:  # 1200 x 2000, kepala di v = 0
        b.kotak(0, 0, 1200, 2000, P, 40)
        b.kotak(0, 0, 1200, 70, P)
        b.kotak(140, 130, 1060, 480, P, 70)
        b.poli([(20, 640), (1180, 640)], P)
        b.poli([(20, 860), (1180, 860)], P)
        b.poli([(1180, 640), (760, 860)], P)
        for v in range(1000, 1960, 140):
            b.garis((30, v), (1170, v), P)

    def nakas(b: Lokal) -> None:  # 400 x 400
        b.kotak(0, 0, 400, 400, P)
        b.lingkaran(200, 200, 120, P)
        b.lingkaran(200, 200, 45, P)

    def lemari(b: Lokal) -> None:  # 1200 x 550, pintu di v = 550
        b.kotak(0, 0, 1200, 550, P)
        b.garis((0, 520), (1200, 520), P)
        b.garis((600, 520), (600, 550), P)
        b.garis((30, 275), (1170, 275), P)
        for u in range(90, 1150, 85):
            b.garis((u, 70), (u + 35, 480), P)

    def meja(b: Lokal) -> None:  # 1100 x 500, kursi di sisi v = 500
        b.kotak(0, 0, 1100, 500, P)
        b.kotak(370, 150, 730, 390, P, 15)
        b.garis((370, 200), (730, 200), P)
        b.kotak(380, 430, 720, 780, P, 60)
        b.poli([(360, 800), (430, 850), (670, 850), (740, 800)], P)
        b.lingkaran(940, 160, 70, P)

    def tanaman(b: Lokal) -> None:
        b.lingkaran(0, 0, 60, P)
        for i in range(9):
            s = math.radians(i * 40)
            c, d = math.cos(s), math.sin(s)
            b.poli([(60 * c, 60 * d), (150 * c - 45 * d, 150 * d + 45 * c), (210 * c, 210 * d), (150 * c + 45 * d, 150 * d - 45 * c)], P, True)

    def kloset(b: Lokal) -> None:  # punggung di u = 0, sumbu v = 0
        b.kotak(0, -190, 190, 190, S, 25)
        b.lingkaran(95, 0, 28, S)
        b.elips(425, 0, 255, 185, S)
        b.elips(440, 0, 195, 130, S)
        b.poli([(190, -110), (225, -110)], S)
        b.poli([(190, 110), (225, 110)], S)

    def wastafel(b: Lokal) -> None:  # 500 x 420, punggung di v = 0
        b.kotak(0, 0, 500, 420, S, 50)
        b.elips(250, 235, 190, 140, S)
        b.lingkaran(250, 210, 22, S)
        b.kotak(232, 35, 268, 145, S, 10)
        b.lingkaran(250, 50, 26, S)

    def shower(b: Lokal) -> None:  # batang di u = 0
        b.kotak(0, -70, 45, 70, S, 8)
        b.garis((45, 0), (240, 0), S)
        b.lingkaran(330, 0, 100, S)
        b.lingkaran(330, 0, 70, S)

    def kompor(b: Lokal) -> None:  # 700 x 550
        b.kotak(0, 0, 700, 420, P, 15)
        for u in (185, 515):
            b.lingkaran(u, 210, 120, P)
            b.lingkaran(u, 210, 55, P)
            b.garis((u - 150, 210), (u + 150, 210), P)
            b.garis((u, 60), (u, 360), P)

    def bak_cuci(b: Lokal) -> None:  # 800 x 450
        b.kotak(0, 0, 800, 450, S, 20)
        b.kotak(40, 60, 420, 410, S, 40)
        b.lingkaran(230, 235, 30, S)
        for u in range(480, 780, 50):
            b.garis((u, 80), (u, 390), S)

    def kulkas(b: Lokal) -> None:  # 600 x 600
        b.kotak(0, 0, 600, 560, P)
        b.kotak(0, 560, 600, 600, P)
        b.garis((0, 0), (600, 560), P)
        b.garis((600, 0), (0, 560), P)

    def mesin_cuci(b: Lokal) -> None:  # 600 x 600
        b.kotak(0, 0, 600, 600, P, 30)
        b.lingkaran(300, 320, 215, P)
        b.lingkaran(300, 320, 160, P)
        b.garis((0, 80), (600, 80), P)

    def meja_makan(b: Lokal) -> None:  # 1200 x 700, pusat (0, 0)
        b.kotak(-600, -350, 600, 350, P, 40)
        for u in (-300, 300):
            for s in (-1, 1):
                b.kotak(u - 190, min(s * 260, s * 620), u + 190, max(s * 260, s * 620), P, 60)

    def ac_dalam(b: Lokal) -> None:  # 800 x 220, punggung v = 0
        b.kotak(0, 0, 800, 220, "M-AC", 20)
        b.garis((40, 175), (760, 175), "M-AC")

    def ac_luar(b: Lokal) -> None:  # 800 x 300
        b.kotak(0, 0, 800, 300, "M-AC")
        b.lingkaran(300, 150, 125, "M-AC")
        b.lingkaran(300, 150, 30, "M-AC")
        b.garis((560, 0), (560, 300), "M-AC")

    for nama, fungsi in {"KASUR-120": kasur, "NAKAS": nakas, "LEMARI-120": lemari, "MEJA-KERJA": meja, "TANAMAN": tanaman,
                         "KLOSET": kloset, "WASTAFEL": wastafel, "SHOWER": shower, "KOMPOR": kompor, "BAK-CUCI": bak_cuci,
                         "KULKAS": kulkas, "MESIN-CUCI": mesin_cuci, "MEJA-MAKAN": meja_makan, "AC-DALAM": ac_dalam,
                         "AC-LUAR": ac_luar}.items():
        g.blok(nama, fungsi)


# ----------------------------------------------------------------------
# Lembar cetak
# ----------------------------------------------------------------------
class Lembar:
    """Layout siap cetak: bingkai, kop, tabel, dan viewport berskala."""

    def __init__(self, g: Gambar, nama: str, lebar: float, tinggi: float) -> None:
        self.g, self.w, self.h = g, lebar, tinggi
        self.ps = g.doc.layouts.get("Layout1")
        g.doc.layouts.rename("Layout1", nama)
        self.ps.page_setup(size=(lebar, tinggi), margins=(0, 0, 0, 0), units="mm", name="", device="DWG To PDF.pc3")
        self.ps.dxf_layout.dxf.layout_flags = 0  # PSLTSCALE mati: skala garis putus sudah diatur per bidang
        self.ps.viewports()[0].dxf.layer = "0"  # viewport utama wajib di lapisan 0
        self.k = Lokal(g, self.ps, 1)
        self.k.kotak(10, 10, lebar - 10, tinggi - 10, "G-KOP", lineweight=70)

    def viewport(self, x0: float, y0: float, x1: float, y1: float, skala: float, pusat: Titik) -> None:
        v = self.ps.add_viewport(center=((x0 + x1) / 2, (y0 + y1) / 2), size=(x1 - x0, y1 - y0),
                                 view_center_point=pusat, view_height=(y1 - y0) * skala, status=2)
        v.dxf.layer = "G-VIEWPORT"
        v.dxf.flags = v.dxf.flags | 16384  # terkunci: skala tidak bergeser saat di-zoom

    def judul(self, x: float, y: float, kode: str, isi: str, skala: str, lebar: float) -> None:
        k = self.k
        k.lingkaran(x + 5, y, 5, "G-KOP", lineweight=25)
        k.teks(x + 5, y, kode, 2.6, tebal=True)
        k.teks(x + 13, y + 2.4, isi, 3.4, Rata.MIDDLE_LEFT, True)
        k.garis((x + 12, y), (x + lebar, y), "G-KOP")
        k.teks(x + 13, y - 2.6, "SKALA  " + skala, 2.2, Rata.MIDDLE_LEFT)

    def tabel(self, x: float, y: float, judul: str, kolom: list[tuple[str, float]], baris: list[list[str]], t: float = 5.0) -> float:
        """Tabel dari kiri atas (x, y); mengembalikan y sisi bawahnya."""
        k = self.k
        lebar = sum(w for _, w in kolom)
        k.teks(x, y + 2.6, judul, 2.6, Rata.MIDDLE_LEFT, True)
        bawah = y - t * (len(baris) + 1)
        k.isi(box(x, y - t, x + lebar, y), "A-LANTAI")
        k.kotak(x, bawah, x + lebar, y, "G-KOP", lineweight=25)
        cx = x
        for i, (kepala, w) in enumerate(kolom):
            if i:
                k.garis((cx, bawah), (cx, y), "G-KOP", lineweight=13)
            k.teks(cx + 1.5, y - t / 2, kepala, 1.9, Rata.MIDDLE_LEFT, True)
            for j, isi in enumerate(baris):
                k.teks(cx + 1.5, y - t * (j + 1.5), isi[i], 1.9, Rata.MIDDLE_LEFT)
            cx += w
        for j in range(1, len(baris) + 1):
            k.garis((x, y - t * j), (x + lebar, y - t * j), "G-KOP", lineweight=9)
        return bawah

    def kop(self, d: dict[str, str], tinggi: float = 50) -> None:
        k, y0, y1 = self.k, 10, 10 + tinggi
        x0, x1 = 10, self.w - 10
        k.garis((x0, y1), (x1, y1), "G-KOP", lineweight=70)
        batas = [x0, x0 + 112, x0 + 266, x0 + 402, x0 + 490, x1]
        for x in batas[1:-1]:
            k.garis((x, y0), (x, y1), "G-KOP")

        def isian(x: float, y: float, label: str, isi: str, h: float = 3.0, tebal: bool = False) -> None:
            k.teks(x + 3, y, label, 1.8, Rata.MIDDLE_LEFT, lapis="G-DIMENSI")
            k.teks(x + 3, y - 2.6 - h * 0.7, isi, h, Rata.MIDDLE_LEFT, tebal)

        k.teks(batas[0] + 5, y1 - 15, d["kontraktor"], 6.5, Rata.MIDDLE_LEFT, True)
        k.teks(batas[0] + 5, y1 - 24, d["kontraktor_ket"], 2.2, Rata.MIDDLE_LEFT)
        k.kotak(batas[0] + 5, y0 + 6, batas[1] - 6, y0 + 15, "G-POTONGAN", linetype="CONTINUOUS")
        k.teks((batas[0] + batas[1]) / 2 - 0.5, y0 + 10.5, d["status"], 2.8, tebal=True, lapis="G-POTONGAN")

        isian(batas[1], y1 - 5, "PROYEK", d["proyek"], 3.8, True)
        isian(batas[1], y1 - 20, "PEMILIK", d["pemilik"])
        isian(batas[1], y1 - 34, "LOKASI", d["lokasi"])
        isian(batas[2], y1 - 5, "JUDUL GAMBAR", d["judul"], 3.8, True)
        for i, isi in enumerate(d["isi"].split("|")):
            k.teks(batas[2] + 3, y1 - 18 - i * 4.8, isi, 2.3, Rata.MIDDLE_LEFT)

        t = tinggi / 4
        for i, (label, isi) in enumerate([("DIGAMBAR", d["digambar"]), ("DIPERIKSA", ""), ("DISETUJUI", ""), ("TANGGAL", d["tanggal"])]):
            y = y1 - i * t
            if i:
                k.garis((batas[3], y), (batas[4], y), "G-KOP", lineweight=13)
            k.teks(batas[3] + 3, y - t / 2, label, 1.8, Rata.MIDDLE_LEFT, lapis="G-DIMENSI")
            k.teks(batas[3] + 27, y - t / 2, isi, 2.4, Rata.MIDDLE_LEFT)
        k.garis((batas[3] + 24, y0), (batas[3] + 24, y1), "G-KOP", lineweight=13)

        isian(batas[4], y1 - 5, "NOMOR GAMBAR", d["nomor"], 6.0, True)
        k.garis((batas[4], y1 - 18), (x1, y1 - 18), "G-KOP", lineweight=13)
        isian(batas[4], y1 - 22, "REVISI", d["revisi"], 5.0, True)
        isian(batas[4] + 28, y1 - 22, "UKURAN", d["kertas"])
        k.garis((batas[4], y1 - 34), (x1, y1 - 34), "G-KOP", lineweight=13)
        isian(batas[4], y1 - 38, "SKALA", d["skala"], 2.8)
