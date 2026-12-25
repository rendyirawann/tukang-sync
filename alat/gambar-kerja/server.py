"""Server MCP "autocad": Claude menggambar langsung di AutoCAD yang terbuka.

Berjalan lokal lewat stdio. Tidak ada alat untuk menjalankan perintah atau
LISP bebas, dan berkas yang sudah ada tidak ditimpa tanpa diminta.
"""

from __future__ import annotations

import math
import tempfile
from contextlib import suppress
from pathlib import Path

import pymupdf
from mcp.server import MCPServer
from mcp.server.mcpserver import Image

import autocad as cad
import cetak as mesin_cetak

mcp = MCPServer("autocad", instructions=(
    "Menggambar di AutoCAD yang sedang terbuka. Satuan milimeter, skala 1:1. Mulai dengan status_autocad. "
    "Untuk satu set gambar kerja, buat DXF dengan pustaka.py lalu cetak_dxf; untuk tambahan kecil di gambar yang terbuka pakai gambar_objek. "
    "Periksa hasilnya dengan lihat_gambar sebelum menyimpan."))

MAKS_OBJEK = 2000


@mcp.tool()
@cad.dengan_cad
def status_autocad(app: cad.Cad) -> dict:
    """Versi AutoCAD, gambar yang terbuka, dan apakah AutoCAD siap menerima perintah."""
    daftar = [{"nama": d.Name, "tersimpan": bool(d.Saved)} for d in app.Documents]
    return {"versi": app.Version, "siap": bool(app.GetAcadState().IsQuiescent), "gambar": daftar,
            "aktif": app.ActiveDocument.Name if daftar else None}


@mcp.tool()
@cad.dengan_cad
def gambar_baru(app: cad.Cad) -> str:
    """Buka gambar kosong baru bersatuan milimeter. Gambar lain tidak disentuh."""
    doc = app.Documents.Add("acadiso.dwt")
    doc.SetVariable("INSUNITS", 4)
    return f"Gambar baru: {doc.Name}"


@mcp.tool()
@cad.dengan_cad
def buka_gambar(app: cad.Cad, path: str) -> str:
    """Buka berkas DWG atau DXF (path lengkap) dan jadikan gambar aktif."""
    p = Path(path)
    if p.suffix.lower() not in (".dwg", ".dxf") or not p.is_file():
        raise cad.GalatCad(f"Berkas DWG/DXF tidak ditemukan: {path}")
    for d in app.Documents:
        if d.FullName and Path(d.FullName) == p:
            d.Activate()
            return f"{d.Name} sudah terbuka, sekarang aktif."
    doc = app.Documents.Open(str(p))
    return f"{doc.Name} terbuka, {doc.ModelSpace.Count} objek."


@mcp.tool()
@cad.dengan_cad
def gambar_objek(app: cad.Cad, objek: list[dict]) -> dict:
    """Tambahkan banyak objek sekaligus ke model gambar aktif (bisa dibatalkan dengan satu Ctrl+Z).

    Tiap objek berisi `jenis` dan `lapis` (dibuat otomatis), koordinat [x, y] dalam mm:
    - garis: dari, ke
    - polyline: titik [[x, y], ...], tutup
    - kotak: dari, ke (dua sudut)
    - lingkaran: pusat, r
    - busur: pusat, r, mulai, selesai (derajat, berlawanan jarum jam)
    - teks: titik, isi, tinggi (mm model), putar (derajat)
    - ukuran: dari, ke, garis (titik yang dilewati garis ukuran), sudut (0 mendatar, 90 tegak), tinggi
    Opsional: warna [r, g, b] untuk objek itu saja.
    """
    if len(objek) > MAKS_OBJEK:
        raise cad.GalatCad(f"Maksimal {MAKS_OBJEK} objek sekali kirim.")
    doc = cad.dokumen(app)
    ruang, siap, dibuat, gagal = doc.ModelSpace, set(), [], []
    doc.StartUndoMark()
    try:
        for i, o in enumerate(objek):
            try:
                nama = str(o.get("lapis", "0"))
                if nama not in siap:
                    cad.lapis(doc, nama)
                    siap.add(nama)
                e = _buat(ruang, o)
                e.Layer = nama
                if o.get("warna"):
                    warna = e.TrueColor
                    warna.SetRGB(*o["warna"])
                    e.TrueColor = warna
                dibuat.append(e.Handle)
            except (KeyError, TypeError, ValueError, cad.GalatCad) as e:
                gagal.append(f"objek ke-{i + 1} ({o.get('jenis')}): {e!r}")
    finally:
        doc.EndUndoMark()
    with suppress(cad.GalatCad):
        app.ZoomExtents()  # gagal bila jendela tersembunyi; objeknya tetap sudah dibuat
    return {"dibuat": len(dibuat), "handle": dibuat[:200], "gagal": gagal[:20]}


def _buat(ruang: cad.Cad, o: dict) -> cad.Cad:
    t = cad.titik
    match o["jenis"]:
        case "garis":
            return ruang.AddLine(t(o["dari"]), t(o["ke"]))
        case "polyline":
            e = ruang.AddLightWeightPolyline(cad.angka([x for p in o["titik"] for x in p[:2]]))
            e.Closed = bool(o.get("tutup", False))
            return e
        case "kotak":
            (x0, y0), (x1, y1) = o["dari"], o["ke"]
            e = ruang.AddLightWeightPolyline(cad.angka([x0, y0, x1, y0, x1, y1, x0, y1]))
            e.Closed = True
            return e
        case "lingkaran":
            return ruang.AddCircle(t(o["pusat"]), float(o["r"]))
        case "busur":
            return ruang.AddArc(t(o["pusat"]), float(o["r"]), math.radians(o["mulai"]), math.radians(o["selesai"]))
        case "teks":
            e = ruang.AddText(str(o["isi"]), t(o["titik"]), float(o["tinggi"]))
            e.Rotation = math.radians(o.get("putar", 0))
            return e
        case "ukuran":
            e = ruang.AddDimRotated(t(o["dari"]), t(o["ke"]), t(o["garis"]), math.radians(o.get("sudut", 0)))
            tinggi = float(o.get("tinggi", 125))
            e.ScaleFactor, e.TextHeight, e.ArrowheadSize = 1, tinggi, tinggi * 0.6
            return e
    raise ValueError(f"jenis tidak dikenal: {o['jenis']}")


@mcp.tool()
@cad.dengan_cad
def daftar_objek(app: cad.Cad, lapis: str | None = None, maks: int = 100) -> dict:
    """Ringkasan objek model per lapisan dan jenis, plus handle beberapa objek (untuk hapus_objek)."""
    doc = cad.dokumen(app)
    ringkas: dict[str, int] = {}
    contoh = []
    for e in doc.ModelSpace:
        nama, jenis = e.Layer, e.ObjectName.removeprefix("AcDb")
        if lapis and nama != lapis:
            continue
        ringkas[f"{nama} / {jenis}"] = ringkas.get(f"{nama} / {jenis}", 0) + 1
        if len(contoh) < maks and lapis:
            contoh.append({"handle": e.Handle, "jenis": jenis})
    return {"gambar": doc.Name, "jumlah": sum(ringkas.values()), "ringkasan": ringkas, "objek": contoh}


@mcp.tool()
@cad.dengan_cad
def hapus_objek(app: cad.Cad, handle: list[str]) -> str:
    """Hapus objek tertentu berdasarkan handle dari gambar_objek atau daftar_objek (bisa di-Ctrl+Z)."""
    doc = cad.dokumen(app)
    doc.StartUndoMark()
    try:
        for h in handle:
            doc.HandleToObject(h).Delete()
    finally:
        doc.EndUndoMark()
    return f"{len(handle)} objek dihapus."


@mcp.tool()
@cad.dengan_cad
def lihat_gambar(app: cad.Cad, layout: str | None = None, lebar_px: int = 1400) -> Image:
    """Lihat hasil cetak gambar aktif sebagai PNG. Tanpa `layout`, yang dipakai layout yang sedang aktif."""
    with tempfile.TemporaryDirectory(ignore_cleanup_errors=True) as d:
        pdf = Path(d) / "lihat.pdf"
        cad.cetak_pdf(cad.dokumen(app), pdf, layout)
        with pymupdf.open(stream=pdf.read_bytes()) as dok:
            hal = dok[0]
            skala = min(max(lebar_px, 400), 3000) / hal.rect.width
            return Image(data=hal.get_pixmap(matrix=pymupdf.Matrix(skala, skala)).tobytes("png"), format="png")


@mcp.tool()
@cad.dengan_cad
def simpan_dwg(app: cad.Cad, path: str, timpa: bool = False) -> str:
    """Simpan gambar aktif sebagai DWG (path lengkap)."""
    p = cad.tujuan(path, ".dwg", timpa)
    doc = cad.dokumen(app)
    doc.SaveAs(str(p))
    return f"Tersimpan: {p} ({p.stat().st_size // 1024} KB)"


@mcp.tool()
@cad.dengan_cad
def ekspor_pdf(app: cad.Cad, path: str, layout: str | None = None, timpa: bool = False) -> str:
    """Cetak satu layout gambar aktif ke PDF skala 1:1 (path lengkap)."""
    p = cad.tujuan(path, ".pdf", timpa)
    rincian = cad.cetak_pdf(cad.dokumen(app), p, layout)
    return f"Tersimpan: {p} ({p.stat().st_size // 1024} KB), {rincian}"


@mcp.tool()
def cetak_dxf(path: str, folder: str | None = None, timpa: bool = False) -> str:
    """Ubah DXF menjadi DWG + PDF berskala memakai mesin AutoCAD tanpa jendela.

    Jalur utama untuk satu set gambar kerja: tidak menyentuh AutoCAD yang sedang dipakai.
    """
    p = Path(path)
    if p.suffix.lower() != ".dxf" or not p.is_file():
        raise cad.GalatCad(f"Berkas DXF tidak ditemukan: {path}")
    try:
        hasil = mesin_cetak.cetak(p, Path(folder) if folder else None, timpa)
    except mesin_cetak.GagalCetak as e:
        raise cad.GalatCad(str(e)) from e
    return "\n".join(f"{x} ({x.stat().st_size // 1024} KB)" for x in hasil.values())


if __name__ == "__main__":
    mcp.run()
