"""Jembatan ke AutoCAD yang sedang terbuka, lewat COM (hanya Windows)."""

from __future__ import annotations

import inspect
import re
import time
from collections.abc import Callable, Iterator
from concurrent.futures import ThreadPoolExecutor
from functools import wraps
from pathlib import Path
from typing import Any

import pythoncom
import pywintypes
import win32com.client
from mcp.server.mcpserver.exceptions import ToolError
from win32com.client import VARIANT, gencache

PROGID = "AutoCAD.Application"
SIBUK = {-2147418111, -2147417846}  # AutoCAD sedang menjalankan perintah lain
# Objek COM terikat pada utasnya: semua panggilan lewat satu utas tetap, bergiliran.
_utas = ThreadPoolExecutor(max_workers=1, initializer=pythoncom.CoInitialize)


class GalatCad(ToolError):
    """Pesan yang aman ditampilkan ke pemakai."""


def coba[T](fungsi: Callable[[], T], detik: float = 45) -> T:
    """Ulangi panggilan selama AutoCAD menolak karena sibuk (panggilan yang ditolak belum dijalankan)."""
    batas = time.monotonic() + detik
    while True:
        try:
            return fungsi()
        except pywintypes.com_error as e:
            if e.hresult not in SIBUK:
                rinci = e.excepinfo[2] if e.excepinfo and e.excepinfo[2] else e.strerror
                raise GalatCad(f"AutoCAD menolak: {rinci}") from e
            if time.monotonic() > batas:
                raise GalatCad("AutoCAD sedang sibuk. Selesaikan atau batalkan (Esc) perintah yang terbuka, lalu coba lagi.") from e
            time.sleep(0.1)


class Cad:
    """Pembungkus objek COM: setiap baca, tulis, dan panggilan otomatis dicoba ulang."""

    def __init__(self, asli: Any) -> None:
        object.__setattr__(self, "_asli", asli)

    def __getattr__(self, nama: str) -> Any:
        return _bungkus(coba(lambda: getattr(self._asli, nama)))

    def __setattr__(self, nama: str, nilai: Any) -> None:
        coba(lambda: setattr(self._asli, nama, _lepas(nilai)))

    def __call__(self, *a: Any) -> Any:
        a = tuple(map(_lepas, a))
        return _bungkus(coba(lambda: self._asli(*a)))

    def __iter__(self) -> Iterator[Any]:
        return (self.Item(i) for i in range(self.Count))


def _bungkus(x: Any) -> Any:
    return x if x is None or isinstance(x, (str, int, float, bool, tuple)) else Cad(x)


def _lepas(x: Any) -> Any:
    return x._asli if isinstance(x, Cad) else x


def dengan_cad(fungsi: Callable) -> Callable:
    """Sediakan objek AutoCAD sebagai argumen pertama; satu panggilan dalam satu waktu."""

    @wraps(fungsi)
    def bungkus(*a: Any, **k: Any) -> Any:
        return _utas.submit(lambda: fungsi(aplikasi(), *a, **k)).result()

    # `app` urusan dalam: jangan muncul sebagai argumen alat MCP.
    ttd = inspect.signature(fungsi, eval_str=True)
    bungkus.__signature__ = ttd.replace(parameters=[p for n, p in ttd.parameters.items() if n != "app"])
    bungkus.__annotations__ = {n: t for n, t in inspect.get_annotations(fungsi, eval_str=True).items() if n != "app"}
    del bungkus.__wrapped__
    return bungkus


def aplikasi() -> Cad:
    try:
        unk = pythoncom.GetActiveObject(PROGID)
    except pywintypes.com_error as e:
        raise GalatCad("AutoCAD belum terbuka. Buka AutoCAD dulu, tunggu sampai siap, lalu coba lagi.") from e
    disp = coba(lambda: unk.QueryInterface(pythoncom.IID_IDispatch))
    # Pengikatan awal lewat type library versi yang terpasang; tanpa ini
    # penolakan "sibuk" menyamar menjadi AttributeError.
    info = coba(disp.GetTypeInfo)
    pustaka = coba(info.GetContainingTypeLib)[0]
    iid, lcid, _, mayor, minor, _ = coba(pustaka.GetLibAttr)
    gencache.EnsureModule(iid, lcid, mayor, minor)
    kelas = coba(info.GetTypeAttr).iid
    return Cad(coba(lambda: win32com.client.Dispatch(disp, resultCLSID=kelas)))


def dokumen(app: Cad) -> Cad:
    if app.Documents.Count == 0:
        raise GalatCad("Belum ada gambar yang terbuka. Pakai gambar_baru atau buka_gambar.")
    return app.ActiveDocument


def titik(p: list[float]) -> VARIANT:
    return angka([*map(float, p), 0.0][:3])


def angka(nilai: list[float]) -> VARIANT:
    return VARIANT(pythoncom.VT_ARRAY | pythoncom.VT_R8, [float(x) for x in nilai])


def tujuan(path: str, akhiran: str, timpa: bool) -> Path:
    p = Path(path)
    if not p.is_absolute():
        raise GalatCad("Pakai path lengkap, misalnya C:/gambar/denah" + akhiran)
    if p.suffix.lower() != akhiran:
        raise GalatCad(f"Nama berkas harus berakhiran {akhiran}")
    if p.exists() and not timpa:
        raise GalatCad(f"{p.name} sudah ada. Pakai nama lain, atau timpa=true bila memang ingin diganti.")
    p.parent.mkdir(parents=True, exist_ok=True)
    return p


def lapis(doc: Cad, nama: str) -> None:
    doc.Layers.Add(nama)  # tidak mengubah lapisan yang sudah ada


def cetak_pdf(doc: Cad, keluaran: Path, nama_layout: str | None = None) -> str:
    """Cetak satu layout ke PDF skala 1:1; pengaturan halaman pemakai dikembalikan."""
    if nama_layout:
        cocok = next((x for x in doc.Layouts if x.Name == nama_layout), None)
        if cocok is None:
            raise GalatCad(f"Layout '{nama_layout}' tidak ada.")
        doc.ActiveLayout = cocok
    lay = doc.ActiveLayout
    model = bool(lay.ModelType)
    lama = {k: getattr(lay, k) for k in ("ConfigName", "CanonicalMediaName", "PlotType", "PlotRotation", "UseStandardScale", "StandardScale")}
    latar = doc.GetVariable("BACKGROUNDPLOT")
    try:
        doc.SetVariable("BACKGROUNDPLOT", 0)
        if "pdf" not in lay.ConfigName.lower():
            lay.ConfigName = "DWG To PDF.pc3"
        lay.RefreshPlotDeviceInfo()
        kertas = "594.00_x_841.00" if model else _ukuran(lama["CanonicalMediaName"])
        media = [m for m in lay.GetCanonicalMediaNames() if kertas and kertas in m]
        if media:
            lay.CanonicalMediaName = next((m for m in media if "full_bleed" in m), media[0])
        lay.UseStandardScale = True
        lay.PlotRotation = 0
        if model:
            # Batas gambar (EXTMAX) bisa basi pada gambar baru, jadi jendela cetak dihitung dari objeknya.
            lay.SetWindowToPlot(*map(angka, _batas(doc.ModelSpace)))
            lay.PlotType, lay.StandardScale, lay.CenterPlot = 4, 0, True  # pas kertas
        else:
            lay.PlotType, lay.StandardScale = 5, 16  # layout, 1:1
        doc.Plot.QuietErrorMode = True
        if not doc.Plot.PlotToFile(str(keluaran)) or not keluaran.exists():
            raise GalatCad("AutoCAD tidak menghasilkan PDF.")
        return f"{lay.Name} pada {lay.CanonicalMediaName}"
    finally:
        for k, v in lama.items():
            try:
                setattr(lay, k, v)
            except GalatCad:
                pass  # media/printer lama tidak tersedia di komputer ini
        doc.SetVariable("BACKGROUNDPLOT", latar)


def _batas(ruang: Cad) -> tuple[list[float], list[float]]:
    kotak = [e.GetBoundingBox() for e in ruang]
    if not kotak:
        raise GalatCad("Gambar masih kosong.")
    x0, y0 = (min(k[0][i] for k in kotak) for i in (0, 1))
    x1, y1 = (max(k[1][i] for k in kotak) for i in (0, 1))
    tepi = max(x1 - x0, y1 - y0) * 0.02
    return [x0 - tepi, y0 - tepi], [x1 + tepi, y1 + tepi]


def _ukuran(media: str) -> str | None:
    """Ambil '594.00_x_841.00' dari nama kertas AutoCAD atau nama buatan pustaka."""
    m = re.search(r"([\d.]+)_x_([\d.]+)", media)
    return f"{float(m[1]):.2f}_x_{float(m[2]):.2f}" if m else None
