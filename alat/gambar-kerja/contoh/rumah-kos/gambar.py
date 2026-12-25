"""Contoh gambar kerja: rumah kos 2 lantai, denah lantai 2 + detail kamar dan KM/WC.

Jalankan:  python contoh/rumah-kos/gambar.py [berkas.dxf]
Hasil DXF lalu dijadikan DWG dan PDF oleh AutoCAD:  python cetak.py <berkas.dxf>.
"""

from __future__ import annotations

import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parents[2]))

from ezdxf.enums import TextEntityAlignment as Rata  # noqa: E402
from shapely.affinity import translate  # noqa: E402
from shapely.geometry import Point, box  # noqa: E402

from pustaka import Gambar, Lembar, Lokal, gabung  # noqa: E402

# ---- Data dari sketsa ------------------------------------------------
BAY = 3300                       # jarak as kamar
N_BAY = 6
AS_Y = [0, 5000, 6800, 11800]    # as A, B, C, D
T = 75                           # setengah tebal dinding 150
LEBAR = BAY * N_BAY
KM_U, KM_V = 1575, 2175          # sisi dalam KM/WC: 1500 x 2100
D_KM = 100                       # tebal dinding KM

# Kamar: (nomor, as tempat KM saling membelakangi, baris, cermin u, cermin v)
KAMAR = [
    ("201", 1, AS_Y[1], -1, -1), ("202", 1, AS_Y[1], 1, -1), ("203", 3, AS_Y[1], -1, -1),
    ("204", 3, AS_Y[1], 1, -1), ("205", 5, AS_Y[1], -1, -1), ("206", 5, AS_Y[1], 1, -1),
    ("207", 2, AS_Y[2], -1, 1), ("208", 2, AS_Y[2], 1, 1), ("209", 5, AS_Y[2], -1, 1), ("210", 5, AS_Y[2], 1, 1),
]
ACUAN = 1  # kamar 202 dipakai untuk semua detail

SHAFT = box(T, T, 525, 375)
KM = box(T, T, KM_U, KM_V)
TIDUR = gabung(box(T, KM_V + D_KM, BAY - T, 5000 - T), box(KM_U + D_KM, T, BAY - T, KM_V + D_KM + 1))

# Titik pipa tegak di shaft (u, v)
R_AB, R_ABK, R_AK, R_V = (150, 150), (430, 150), (280, 240), (170, 330)
FD = (475, 1775)
KLOSET_V = 850


def kotak_lokal(k: tuple, u0: float, v0: float, u1: float, v1: float):
    """Persegi dalam koordinat kamar -> koordinat denah."""
    _, as_x, y, sx, sy = k
    xs, ys = sorted((as_x * BAY + sx * u0, as_x * BAY + sx * u1)), sorted((y + sy * v0, y + sy * v1))
    return box(xs[0], ys[0], xs[1], ys[1])


# ---- Dinding & kolom -------------------------------------------------
def susun_dinding():
    isi = [box(-T, y - T, LEBAR + T, y + T) for y in AS_Y]
    isi += [box(-T, -T, T, AS_Y[3] + T), box(LEBAR - T, -T, LEBAR + T, AS_Y[3] + T)]
    for i in range(1, N_BAY):
        isi += [box(i * BAY - T, -T, i * BAY + T, AS_Y[1] + T), box(i * BAY - T, AS_Y[2] - T, i * BAY + T, AS_Y[3] + T)]
    lubang = []
    for k in KAMAR:
        isi += [kotak_lokal(k, KM_U, T, KM_U + D_KM, KM_V + D_KM), kotak_lokal(k, T, KM_V, KM_U + D_KM, KM_V + D_KM),
                kotak_lokal(k, T, 375, 600, 450), kotak_lokal(k, 525, T, 600, 450)]
        lubang += [kotak_lokal(k, 2075, -T, 2975, T), kotak_lokal(k, KM_U, 1375, KM_U + D_KM, 2075), kotak_lokal(k, 900, 5000 - T, 2400, 5000 + T)]
    y = AS_Y
    lubang += [
        box(T + 100, y[2] - T, BAY - T - 100, y[2] + T), box(1050, y[3] - T, 2250, y[3] + T),              # tangga
        box(3 * BAY + 900, y[2] - T, 3 * BAY + 2400, y[2] + T), box(3 * BAY + 750, y[3] - T, 3 * BAY + 2550, y[3] + T),  # dapur
        box(-T, y[1] + 300, T, y[2] - 300), box(LEBAR - T, y[1] + 300, LEBAR + T, y[2] - 300),             # ujung selasar
    ]
    dinding = gabung(*isi).difference(gabung(*lubang))
    kolom = []
    for i in range(N_BAY + 1):
        x = min(max(i * BAY, 0), LEBAR)
        for a, b in ((-T, 225), (y[1] - 225, y[1] + T), (y[2] - T, y[2] + 225), (y[3] - 225, y[3] + T)):
            kolom.append(box(x - T, a, x + T, b))
    return dinding, gabung(*kolom)


DINDING, KOLOM = susun_dinding()


# ---- Isi kamar -------------------------------------------------------
def bukaan(L: Lokal, hitung: bool = False) -> None:
    L.pintu((2975, T), (-1, 0), (0, 1), 900)
    L.garis((2075, -T), (2975, -T), "A-PINTU", lineweight=13)
    L.pintu((KM_U, 2075), (0, -1), (-1, 0), 700)
    L.garis((KM_U + D_KM, 1375), (KM_U + D_KM, 2075), "A-PINTU", lineweight=13)
    L.jendela(900, 5000 - T, 2400, 5000 + T)
    if hitung:
        for kode in ("P1", "P2", "J1"):
            L.g.hitung(kode)


def perabot(L: Lokal) -> None:
    L.benda("NAKAS", 95, 2395)
    L.benda("KASUR-120", 95, 2860)
    L.benda("MEJA-KERJA", BAY - T, 2350, 90)
    L.benda("LEMARI-120", BAY - T, 3680, 90)
    L.benda("TANAMAN", 1520, 4690)


def sanitair(L: Lokal) -> None:
    L.benda("KLOSET", T, KLOSET_V, lapis="P-SANITAIR")
    L.benda("WASTAFEL", 900, T, lapis="P-SANITAIR")
    L.benda("SHOWER", T, FD[1] - 200, lapis="P-SANITAIR")
    L.garis((T, 1375), (875, 1375), "P-SANITAIR", linetype="DASHED")
    L.garis((875, 1375), (875, KM_V), "P-SANITAIR", linetype="DASHED")


JEJAK_KM = gabung(box(T, KLOSET_V - 190, 265, KLOSET_V + 190), Point(500, KLOSET_V).buffer(185), box(265, KLOSET_V - 120, 500, KLOSET_V + 120),
                  box(900, T, 1400, 495), box(T, T, 600, 450))
JEJAK_KAMAR = gabung(box(95, 2395, 495, 2795), box(95, 2860, 1295, 4860), box(2445, 2350, BAY - T, 3450), box(2675, 3680, BAY - T, 4880),
                     Point(1520, 4690).buffer(210))


def ubin_km(L: Lokal) -> None:
    L.ubin(KM.difference(JEJAK_KM), 300, 300, T, T)


def plumbing(L: Lokal, nyata: bool = False) -> None:
    """Jalur pipa KM; `nyata` menggambar diameter luar sebenarnya."""
    L.pipa("P-AIR-KOTOR", ([R_AK, (R_AK[0], 825), (305, KLOSET_V)], 114), nyata=nyata)
    L.pipa("P-AIR-BEKAS", ([FD, (640, 1610), (640, 360), R_ABK], 89), ([(1150, 285), (1150, 600), (1000, 750), (790, 750), (640, 600)], 48), nyata=nyata)
    L.pipa("P-VENT", ([(R_AK[0], 440), R_V], 60), nyata=False)
    L.pipa("P-AIR-BERSIH", ([R_AB, (150, 100), (1150, 100), (1150, 135)], 22), ([R_AB, (100, 150), (100, FD[1] - 200)], 22), nyata=nyata)
    for (u, v), r, lapis in ((R_AK, 57, "P-AIR-KOTOR"), (R_ABK, 44, "P-AIR-BEKAS"), (R_V, 30, "P-VENT"), (R_AB, 17, "P-AIR-BERSIH")):
        L.lingkaran(u, v, r, lapis, linetype="CONTINUOUS")
        L.lingkaran(u, v, r * 0.86, lapis, linetype="CONTINUOUS", lineweight=9)
    L.lingkaran(100, KLOSET_V + 260, 20, "P-AIR-BERSIH")
    L.kotak(FD[0] - 60, FD[1] - 60, FD[0] + 60, FD[1] + 60, "P-AIR-BEKAS")
    L.lingkaran(*FD, 40, "P-AIR-BEKAS")


EXHAUST = (1330, 700)
LAMPU = {"kamar": (1800, 3600), "masuk": (2350, 1250), "km": (1060, 1080)}


def listrik(L: Lokal, hitung: bool = False) -> None:
    s = (KM_U + D_KM, 1130)
    L.lengkung(s, LAMPU["masuk"], 0.25, "E-SIRKUIT")
    L.lengkung(LAMPU["masuk"], LAMPU["kamar"], 0.18, "E-SIRKUIT")
    L.lengkung(s, LAMPU["km"], -0.35, "E-SIRKUIT")
    for t in LAMPU.values():
        L.simbol("S-LAMPU", *t)
    L.simbol("S-SAKLAR", *s, arah=(1, 0))
    mcb, daya = (BAY - T, 1500), [(BAY - T, 2230), (BAY - T, 3560)]
    L.lengkung(mcb, daya[0], 0.3, "E-DAYA-SIRKUIT")
    L.lengkung(daya[0], daya[1], 0.12, "E-DAYA-SIRKUIT")
    L.lengkung(daya[0], (T, 2830), 0.14, "E-DAYA-SIRKUIT")
    L.simbol("S-MCB", *mcb, arah=(-1, 0))
    for t in daya:
        L.simbol("S-STOPKONTAK", *t, arah=(-1, 0))
    L.simbol("S-STOPKONTAK", T, 2830, arah=(1, 0))
    L.simbol("S-ASAP", 1800, 4350)
    if hitung:
        for kode, n in (("LAMPU", 3), ("SAKLAR", 1), ("STOPKONTAK", 3), ("MCB", 1), ("ASAP", 1), ("AC", 1), ("FD", 1), ("EXHAUST", 1)):
            for _ in range(n):
                L.g.hitung(kode)


def tata_udara(L: Lokal) -> None:
    L.benda("AC-DALAM", BAY - T, 2560, 90, lapis="M-AC")
    L.benda("AC-LUAR", 2440, 5000 + T + 60, lapis="M-AC")
    L.pipa("M-AC", ([(BAY - 125, 3360), (BAY - 125, 5135)], 0), nyata=False)
    # KM/WC tanpa jendela: udara lembap dibuang lewat shaft
    L.garis(EXHAUST, (600, 420), "M-AC", linetype="DASHED")
    L.simbol("S-EXHAUST", *EXHAUST)


# ---- Bidang 1: denah -------------------------------------------------
def denah(g: Gambar) -> None:
    D = Lokal(g, g.msp, 50)
    D.dinding(DINDING)
    D.isi(KOLOM, "A-KOLOM")

    for k in KAMAR:
        nomor, as_x, y, sx, sy = k
        L = D.turunan(as_x * BAY, y, sx, sy)
        ubin_km(L)
        bukaan(L, True)
        perabot(L)
        sanitair(L)
        tata_udara(L)
        plumbing(L)
        listrik(L, True)
        L.kotak(1640, 2560, 2260, 2860, "G-TEKS", 60, lineweight=18)
        L.teks(1950, 2710, nomor, 3.0, tebal=True)

    # Tangga: 2 x 9 anak tangga, optrede 178, antrede 280
    t = D.turunan(0, AS_Y[2])
    for i in range(9):
        v = 1275 + i * 280
        t.garis((T, v), (1550, v), "A-TANGGA")
        t.garis((1750, v), (BAY - T, v), "A-TANGGA")
    t.kotak(1550, 1195, 1750, 3595, "A-TANGGA")
    t.poli([(812, 1100), (812, 4200), (2487, 4200), (2487, 1250)], "A-TANGGA")
    t.poli([(2407, 1430), (2487, 1250), (2567, 1430)], "A-TANGGA")
    t.lingkaran(812, 1100, 45, "A-TANGGA")
    t.teks(812, 860, "TURUN", 2.0)
    t.teks(BAY / 2, 4560, "TANGGA", 2.4, tebal=True)
    t.jendela(1050, 5000 - T, 2250, 5000 + T)
    g.hitung("J2")

    # Dapur bersama
    p = D.turunan(3 * BAY, AS_Y[2])
    p.jendela(750, 5000 - T, 2550, 5000 + T)
    g.hitung("J3")
    p.kotak(T, 4325, BAY - T, 5000 - T, "I-PERABOT")
    p.kotak(T, 2350, T + 600, 4325, "I-PERABOT")
    p.benda("BAK-CUCI", 1250, 4400, lapis="P-SANITAIR")
    p.benda("KOMPOR", T + 510, 2700, 90)
    p.benda("KULKAS", BAY - T, 3600, 90)
    p.benda("MESIN-CUCI", BAY - T, 2900, 90)
    p.benda("MESIN-CUCI", BAY - T, 2250, 90)
    p.benda("MEJA-MAKAN", 1680, 1350)
    p.teks(1650, 3560, "DAPUR", 2.4, tebal=True)
    p.teks(1650, 3340, "BERSAMA", 2.4, tebal=True)
    for v in (1350, 3000):
        p.simbol("S-LAMPU", 1680, v)
        g.hitung("LAMPU")
    p.lengkung((T, 1900), (1680, 1350), 0.2, "E-SIRKUIT")
    p.lengkung((1680, 1350), (1680, 3000), 0.18, "E-SIRKUIT")
    p.simbol("S-SAKLAR", T, 1900, arah=(1, 0))
    g.hitung("SAKLAR")
    for v in (2550, 3200):
        p.simbol("S-STOPKONTAK", BAY - T, v, arah=(-1, 0))
        g.hitung("STOPKONTAK")
    t.simbol("S-LAMPU", BAY / 2, 3950)
    g.hitung("LAMPU")

    # Selasar
    s = D.turunan(0, AS_Y[1])
    for x in (0, LEBAR):
        s.jendela(x - T, 300, x + T, 1500)
        g.hitung("J2")
    titik = [(BAY * (i + 0.5), 900) for i in range(N_BAY)]
    for a, b in zip(titik, titik[1:]):
        s.lengkung(a, b, 0.1, "E-SIRKUIT")
    for a in titik:
        s.simbol("S-LAMPU", *a)
        g.hitung("LAMPU")
    # Satu saklar ganda di mulut tangga: selasar dan tangga
    sk = (T + 40, AS_Y[2] - AS_Y[1] - T)
    s.lengkung(sk, titik[0], 0.2, "E-SIRKUIT")
    s.lengkung(sk, (BAY / 2, AS_Y[2] - AS_Y[1] + 3950), -0.08, "E-SIRKUIT")
    s.simbol("S-SAKLAR", *sk, arah=(0, -1))
    g.hitung("SAKLAR")
    s.teks(BAY * 3.5, 430, "SELASAR  +3,20", 2.4, tebal=True)

    # As bangunan & ukuran
    atas = AS_Y[3] + 1350
    for i in range(N_BAY + 1):
        x = i * BAY
        D.garis((x, -650), (x, atas), "G-AS")
        D.lingkaran(x, atas + 225, 225, "G-AS", linetype="CONTINUOUS", lineweight=25)
        D.teks(x, atas + 225, str(i + 1), 3.0, tebal=True)
    for nama, y in zip("ABCD", AS_Y):
        D.garis((-1100, y), (LEBAR + 600, y), "G-AS")
        D.lingkaran(-1325, y, 225, "G-AS", linetype="CONTINUOUS", lineweight=25)
        D.teks(-1325, y, nama, 3.0, tebal=True)
    D.rantai([(i * BAY, 0) for i in range(N_BAY + 1)], -19)
    D.ukur((0, 0), (LEBAR, 0), -27)
    D.rantai([(LEBAR, y) for y in AS_Y], 19, True)
    D.ukur((LEBAR, 0), (LEBAR, AS_Y[3]), 27, True)


# ---- Bidang 2-4: detail ----------------------------------------------
def dinding_detail(L: Lokal, u0: float, v0: float, u1: float, v1: float) -> None:
    """Potongan dinding denah di sekitar kamar acuan, dipindah ke bidang detail."""
    _, as_x, y, _, _ = KAMAR[ACUAN]
    klip = kotak_lokal(KAMAR[ACUAN], u0, v0, u1, v1)
    dunia = Lokal(L.g, L.ruang, L.sk)
    dx, dy = L.ox - as_x * BAY, L.oy - y
    dunia.dinding(translate(DINDING.intersection(klip), dx, dy))
    dunia.isi(translate(KOLOM.intersection(klip), dx, dy), "A-KOLOM")


def detail_kamar(g: Gambar, L: Lokal, instalasi: bool) -> None:
    dinding_detail(L, -T, -T, BAY + T, 5000 + T)
    ubin_km(L)
    bukaan(L)
    perabot(L)
    sanitair(L)
    if not instalasi:
        L.ubin(TIDUR.difference(JEJAK_KAMAR), 600, 600, T, 5000 - T)
        L.teks(1120, 1180, "KM/WC", 2.4, tebal=True)
        L.teks(1120, 1290, "-0,05", 2.0)
        L.teks(1950, 2960, "KAMAR", 2.4, tebal=True)
        L.teks(1950, 3070, "TIDUR", 2.4, tebal=True)
        L.teks(1950, 3190, "±0,00", 2.0)
        L.teks(1950, 3300, f"{TIDUR.area / 1e6:.1f} m²".replace(".", ","), 2.0)
        for kode, u, v in (("P1", 2300, 560), ("P2", 1230, 1840), ("J1", 2200, 4790)):
            L.lingkaran(u, v, 75, "G-TEKS", lineweight=18)
            L.teks(u, v, kode, 2.0, tebal=True)
        L.rantai([(T, -T), (KM_U, -T), (KM_U + D_KM, -T), (BAY - T, -T)], 7)
        L.ukur((-T, -T), (BAY + T, -T), 13)
        L.rantai([(BAY + T, T), (BAY + T, KM_V), (BAY + T, KM_V + D_KM), (BAY + T, 5000 - T)], 7, True)
        L.ukur((BAY + T, -T), (BAY + T, 5000 + T), 13, True)
        L.rantai([(-T, 5000 + T), (900, 5000 + T), (2400, 5000 + T), (BAY + T, 5000 + T)], -7)
        return
    tata_udara(L)
    plumbing(L)
    listrik(L)
    x = 142
    for i, (u, v, isi) in enumerate([
        (1000, 100, "Air bersih PVC AW Ø1/2\""), (430, 150, "Pipa tegak di shaft"), (280, 500, "Air kotor PVC D Ø4\""), (*EXHAUST, "Exhaust fan Ø4\" ke shaft"),
        (640, 1000, "Air bekas PVC D Ø3\""), (KM_U + D_KM + 60, 1130, "Saklar ganda, h = 1,20 m"), (2350, 1250, "Lampu LED 9 W"),
        (BAY - T - 30, 1500, "MCB kamar 1P 6 A"), (BAY - T - 60, 2230, "Stop kontak, h = 0,40 m"),
        (BAY - 200, 2960, "AC split 1/2 PK, h = 2,40 m"), (1800, 3600, "Lampu LED 12 W"), (1800, 4350, "Detektor asap"),
        (BAY - 125, 4600, "Pipa refrigeran + drain"), (2900, 5300, "Unit luar AC"),
    ]):
        L.penunjuk(u, v, x, -1 - i * 15.4, isi)


def detail_km(g: Gambar, L: Lokal) -> None:
    batas = (-T, -T, KM_U + D_KM + 150, KM_V + D_KM)
    dinding_detail(L, *batas)
    ubin_km(L)
    L.pintu((KM_U, 2075), (0, -1), (-1, 0), 700)
    sanitair(L)
    plumbing(L, True)
    for u0, v0, u1, v1 in ((475, 1775, 870, 1910),):
        L.teks((u0 + u1) / 2 + 20, v1, "i = 1%", 1.9)
        L.poli([(720, 1840), (590, 1800)], "G-TEKS", lineweight=18)
        L.poli([(630, 1785), (590, 1800), (620, 1830)], "G-TEKS", lineweight=18)
    L.rantai([(T, -T), (525, -T), (KM_U, -T)], 7)
    L.rantai([(-T, T), (-T, KLOSET_V), (-T, FD[1]), (-T, KM_V)], -7, True)
    L.ukur((-T, T), (-T, KM_V), -13, True)
    L.ukur((T, KM_V + D_KM), (FD[0], KM_V + D_KM), -6)
    L.ukur((FD[0], KM_V + D_KM), (KM_U, KM_V + D_KM), -6)
    # Tanda potongan A-A di u = 800
    for v, s in ((-T - 60, -1), (KM_V + D_KM + 60, 1)):
        L.garis((800, v - s * 60), (800, v + s * 60), "G-POTONGAN")
        L.poli([(800, v + s * 60), (700, v + s * 60)], "G-POTONGAN", linetype="CONTINUOUS")
        L.teks(650, v + s * 60, "A", 2.8, tebal=True, lapis="G-POTONGAN")
    for i, (u, v, isi) in enumerate([
        (1080, 100, "Air bersih PVC AW Ø1/2\""), (1200, 330, "Wastafel, tepi atas h = 0,80 m"), (R_ABK[0], R_ABK[1], "Air bekas tegak Ø3\""),
        (R_AK[0], R_AK[1], "Air kotor tegak Ø4\""), (R_V[0], R_V[1], "Vent Ø2\""), (560, KLOSET_V + 60, "Kloset duduk"),
        (640, 1200, "Air bekas Ø3\", i = 2%"), (FD[0], FD[1], "Floor drain + leher angsa"),
    ]):
        L.penunjuk(u, v, 96, -1 - i * 14.5, isi)


def potongan_km(g: Gambar, H: Lokal) -> None:
    """Potongan A-A, melihat ke dinding shaft. H.u = jarak v pada denah, H.v = elevasi."""
    lantai, plafon, atas = -50, 2550, 2800
    beton = gabung(box(-250, -170, -T, -50), box(-T, -220, KM_V + D_KM, -100), box(KM_V + D_KM, -170, KM_V + 350, -50),
                   box(-T, -520, T, -100), box(KM_V, -520, KM_V + D_KM, -100))
    spesi = gabung(box(-250, -50, -T, 0), box(T, -100, KM_V, lantai), box(KM_V + D_KM, -50, KM_V + 350, 0))
    tembok = gabung(box(-T, -100, T, atas), box(375, lantai, 450, plafon), box(KM_V, -100, KM_V + D_KM, atas))
    dinding_kosong = box(450, lantai, KM_V, 2100)
    kloset_v = gabung(box(KLOSET_V - 190, 350, KLOSET_V + 190, 730), box(KLOSET_V - 180, 330, KLOSET_V + 180, 370), box(KLOSET_V - 125, lantai, KLOSET_V + 125, 350))
    mandi = gabung(box(FD[1] - 200 - 70, 950, FD[1] - 200 + 70, 1050), box(FD[1] - 200 - 100, 1890, FD[1] - 200 + 100, 1950))
    H.isi(beton, "A-DINDING-ISI")
    H.isi(spesi, "A-LANTAI")
    H.dinding(tembok)
    H.bidang(beton, "A-DINDING")
    H.bidang(spesi, "A-DINDING", lineweight=18)
    H.ubin(dinding_kosong.difference(gabung(kloset_v, mandi)), 600, 300, KM_V, lantai)
    H.garis((450, 2100), (KM_V, 2100), "A-LANTAI", lineweight=25)
    H.kotak(T, plafon, KM_V, plafon + 12, "A-PLAFON")
    for v in range(200, KM_V, 600):
        H.garis((v, plafon + 12), (v, atas), "A-PLAFON")
    # Sanitair
    H.kotak(KLOSET_V - 190, 370, KLOSET_V + 190, 730, "P-SANITAIR", 20)
    H.kotak(KLOSET_V - 200, 710, KLOSET_V + 200, 740, "P-SANITAIR", 10)
    H.kotak(KLOSET_V - 180, 330, KLOSET_V + 180, 370, "P-SANITAIR", 15)
    H.poli([(KLOSET_V - 170, 330), (KLOSET_V - 125, 120), (KLOSET_V - 125, lantai), (KLOSET_V + 125, lantai), (KLOSET_V + 125, 120), (KLOSET_V + 170, 330)], "P-SANITAIR")
    sh = FD[1] - 200
    H.kotak(sh - 70, 960, sh + 70, 1040, "P-SANITAIR", 15)
    H.garis((sh, 1040), (sh, 1890), "P-SANITAIR")
    H.poli([(sh - 100, 1890), (sh + 100, 1890), (sh + 70, 1945), (sh - 70, 1945)], "P-SANITAIR", True)
    for i in range(-3, 4):
        H.garis((sh + i * 28, 1870), (sh + i * 42, 1700), "P-SANITAIR", lineweight=9, linetype="DASHED")
    # Pipa tegak di shaft, lalu datar di bawah pelat
    H.pipa("P-VENT", ([(R_V[1], atas), (R_V[1], -250), (R_AK[1], -340)], 60))
    H.pipa("P-AIR-KOTOR", ([(R_AK[1], atas), (R_AK[1], -520)], 114), ([(KLOSET_V, lantai), (KLOSET_V, -230), (KLOSET_V - 80, -310), (R_AK[1], -322)], 114))
    H.pipa("P-AIR-BEKAS", ([(R_ABK[1], atas), (R_ABK[1], -520)], 89),
           ([(FD[1], lantai), (FD[1], -300), (FD[1] - 40, -365), (FD[1] - 110, -365), (FD[1] - 150, -300), (FD[1] - 200, -270),
             (FD[1] - 250, -300), (FD[1] - 250, -390), (FD[1] - 290, -430), (R_ABK[1], -456)], 89))
    H.kotak(FD[1] - 60, lantai - 12, FD[1] + 60, lantai, "P-AIR-BEKAS")
    H.pipa("P-AIR-BERSIH", ([(R_AB[1] - 45, atas), (R_AB[1] - 45, 1000), (sh - 70, 1000)], 22),
           ([(KLOSET_V + 260, 1000), (KLOSET_V + 260, 250), (KLOSET_V + 190, 250)], 22), nyata=False)
    # Ukuran & elevasi
    H.rantai([(KM_V + D_KM, lantai), (KM_V + D_KM, 950 + 50), (KM_V + D_KM, 1950), (KM_V + D_KM, plafon)], 17, True)
    H.rantai([(T, atas), (KLOSET_V, atas), (sh, atas), (KM_V, atas)], 5)
    for u, z, isi in ((KM_V + 225, 0, "±0,00"), (1330, lantai, "-0,05")):
        H.poli([(u, z), (u - 40, z + 60), (u + 40, z + 60)], "G-TEKS", True, lineweight=13)
        H.teks(u, z + 115, isi, 2.0)
    H.garis((-250, atas), (KM_V + 350, atas), "G-AS")
    for z_teks, u, z, isi in ((2450, 1300, plafon, "Plafon PVC, h = 2,60 m"), (1700, sh + 100, 1910, "Shower h = 2,00 m"),
                              (1290, 1950, 1350, "Keramik 30x60, t = 2,10 m"), (960, sh + 70, 1000, "Kran mixer h = 1,05 m"),
                              (560, KLOSET_V + 190, 560, "Kloset duduk"), (-120, 1400, -75, "Waterproofing + spesi"),
                              (-330, FD[1] + 44, -250, "Floor drain + leher angsa"), (-540, 1300, -435, "Pipa digantung, i = 2%")):
        H.penunjuk(u, z, 137, z_teks / 20, isi)


# ---- Lembar A1 -------------------------------------------------------
def lembar(g: Gambar) -> None:
    S = Lembar(g, "SD-ARS-001", 594, 841)
    n = g.jumlah

    S.viewport(12, 492, 582, 829, 50, (LEBAR / 2 + 60, 6080))
    S.judul(202, 482, "1", "DENAH LANTAI 2 - ARSITEKTUR + INSTALASI", "1 : 50", 190)
    S.k.simbol("S-UTARA", 562, 800)
    S.k.teks(562, 813, "U", 3, tebal=True)

    S.viewport(12, 214, 184, 466, 25, (1960, -9000 - 2620))
    S.judul(18, 206, "2", "KAMAR TIPE A - ARSITEKTUR", "1 : 25", 120)
    S.viewport(186, 214, 386, 466, 25, (9000 + 2320, -9000 - 2620))
    S.judul(196, 206, "3", "KAMAR TIPE A - INSTALASI", "1 : 25", 120)
    S.viewport(388, 312, 582, 466, 20, (20000 + 1500, -9000 - 1100))
    S.judul(396, 303, "4", "DENAH KM/WC - PEMIPAAN", "1 : 20", 120)
    S.viewport(388, 88, 582, 288, 20, (20000 + 1590, -16000 + 1160))
    S.judul(396, 76, "5", "POTONGAN A-A KM/WC", "1 : 20", 120)

    k = S.k
    y0 = 184
    k.teks(16, y0 + 2.6, "LEGENDA", 2.6, Rata.MIDDLE_LEFT, True)
    simbol = [("S-LAMPU", (0, 1), "Titik lampu"), ("S-SAKLAR", (0, 1), "Saklar"), ("S-STOPKONTAK", (0, 1), "Stop kontak 16 A"),
              ("S-MCB", (0, 1), "MCB kamar"), ("S-ASAP", (0, 1), "Detektor asap"), ("S-EXHAUST", (0, 1), "Exhaust fan"), ("S-FD", (0, 1), "Floor drain")]
    for i, (nama, arah, isi) in enumerate(simbol):
        y = y0 - 6 - i * 7.4
        k.simbol(nama, 21, y - (1 if nama in ("S-SAKLAR", "S-STOPKONTAK", "S-MCB") else 0), arah)
        k.teks(28, y, isi, 1.9, Rata.MIDDLE_LEFT)
    for i, (lapis, isi) in enumerate([("P-AIR-BERSIH", "Air bersih"), ("P-AIR-KOTOR", "Air kotor"), ("P-AIR-BEKAS", "Air bekas"), ("P-VENT", "Vent"),
                                      ("E-SIRKUIT", "Sirkuit lampu"), ("E-DAYA-SIRKUIT", "Sirkuit daya"), ("M-AC", "Refrigeran AC")]):
        y = y0 - 6 - (i + len(simbol)) * 7.4
        k.garis((16, y), (26, y), lapis)
        k.teks(28, y, isi, 1.9, Rata.MIDDLE_LEFT)

    b = S.tabel(66, y0, "JADWAL PINTU & JENDELA", [("Kode", 12), ("Ukuran (mm)", 24), ("Bahan", 46), ("Jumlah", 14)], [
        ["P1", "900 x 2100", "Pintu engineering, kusen aluminium", str(n["P1"])], ["P2", "700 x 2000", "Pintu PVC KM/WC", str(n["P2"])],
        ["J1", "1500 x 1200", "Aluminium geser, kaca 5 mm", str(n["J1"])], ["J2", "1200 x 1200", "Aluminium mati + jalusi", str(n["J2"])],
        ["J3", "1800 x 1200", "Aluminium geser, kaca 5 mm", str(n["J3"])]], 6)
    S.tabel(66, b - 11, "REKAP TITIK LANTAI 2", [("Uraian", 58), ("Satuan", 19), ("Jumlah", 19)], [
        ["Titik lampu", "titik", str(n["LAMPU"])], ["Saklar", "buah", str(n["SAKLAR"])], ["Stop kontak", "titik", str(n["STOPKONTAK"])],
        ["MCB kamar", "buah", str(n["MCB"])], ["Detektor asap", "buah", str(n["ASAP"])], ["Exhaust fan Ø4\"", "unit", str(n["EXHAUST"])], ["AC split 1/2 PK", "unit", str(n["AC"])], ["Kloset, wastafel, shower", "set", str(n["FD"])]], 6)
    b = S.tabel(172, y0, "SPESIFIKASI PIPA PER KM/WC", [("Sistem", 24), ("Pipa", 34), ("Kemiringan", 22), ("Tujuan", 28)], [
        ["Air bersih", "PVC AW Ø1/2\"", "-", "Tangki atas"], ["Air kotor", "PVC D Ø4\"", "min. 2%", "Septic tank"],
        ["Air bekas FD", "PVC D Ø3\"", "min. 2%", "Bak kontrol"], ["Air bekas wastafel", "PVC D Ø1 1/2\"", "min. 2%", "Air bekas Ø3\""], ["Vent", "PVC D Ø2\"", "-", "Atas atap"]], 6)
    k.teks(172, b - 8.4, "CATATAN", 2.6, Rata.MIDDLE_LEFT, True)
    for i, isi in enumerate([
        "1. Semua ukuran dalam milimeter, elevasi dalam meter terhadap lantai jadi kamar lantai 2.",
        "2. Ukuran wajib dicek ulang di lapangan sebelum pekerjaan dimulai.",
        "3. Kolom dan balok digambar sebagai acuan; dimensi dan tulangan mengikuti gambar struktur.",
        "4. KM/WC di-waterproofing naik 30 cm ke dinding (200 cm di area shower), lalu uji rendam 24 jam.",
        "5. Pipa diuji tekan sebelum ditutup spesi atau plafon.",
        "6. Instalasi listrik mengikuti PUIL; stop kontak wajib berarde.",
        "7. Perbedaan antar gambar ditanyakan ke perencana sebelum dikerjakan.",
    ]):
        k.teks(172, b - 15 - i * 6, isi, 2.0, Rata.MIDDLE_LEFT)

    S.kop({
        "kontraktor": "tukangsync", "kontraktor_ket": "Contoh gambar kerja yang dibuat dari sketsa kontraktor", "status": "CONTOH - BUKAN UNTUK PELAKSANAAN",
        "proyek": "RUMAH KOS 2 LANTAI", "pemilik": "(diisi sesuai proyek)", "lokasi": "(diisi sesuai proyek)",
        "judul": "DENAH & DETAIL KAMAR KOS", "isi": "Denah lantai 2 + instalasi|Detail kamar tipe A|Detail dan potongan KM/WC",
        "digambar": "Claude + AutoCAD", "tanggal": "25-12-2026", "nomor": "SD-ARS-001", "revisi": "R0", "kertas": "A1 (594 x 841)", "skala": "1:50, 1:25, 1:20",
    })


def buat() -> Gambar:
    g = Gambar()
    denah(g)
    detail_kamar(g, Lokal(g, g.msp, 25, 0, -9000, 1, -1), False)
    detail_kamar(g, Lokal(g, g.msp, 25, 9000, -9000, 1, -1), True)
    detail_km(g, Lokal(g, g.msp, 20, 20000, -9000, 1, -1))
    potongan_km(g, Lokal(g, g.msp, 20, 20000, -16000))
    lembar(g)
    return g


if __name__ == "__main__":
    keluaran = Path(sys.argv[1]) if len(sys.argv) > 1 else Path(__file__).with_name("SD-ARS-001-R0.dxf")
    g = buat()
    g.doc.saveas(keluaran)
    salah = g.doc.audit()
    print(f"{keluaran.name}: {len(g.msp)} objek model, {len(salah.errors)} galat audit, jumlah {g.jumlah}")
