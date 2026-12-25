"""DXF -> DWG + PDF lewat accoreconsole, mesin AutoCAD tanpa jendela.

Berjalan terpisah dari AutoCAD yang sedang dipakai, jadi pekerjaan yang
terbuka tidak terganggu.  Pakai:  python cetak.py gambar.dxf [folder_hasil]
"""

from __future__ import annotations

import os
import re
import shutil
import subprocess
import sys
import tempfile
import winreg
from pathlib import Path

import ezdxf
import pymupdf

KERTAS = {"A0": (841, 1189), "A1": (594, 841), "A2": (420, 594), "A3": (297, 420), "A4": (210, 297)}


class GagalCetak(RuntimeError):
    pass


def mesin() -> Path:
    """Lokasi accoreconsole.exe dari registri AutoCAD yang terpasang."""
    try:
        clsid = winreg.QueryValue(winreg.HKEY_CLASSES_ROOT, r"AutoCAD.Application\CLSID")
        server = winreg.QueryValue(winreg.HKEY_CLASSES_ROOT, rf"CLSID\{clsid}\LocalServer32")
    except OSError as e:
        raise GagalCetak("AutoCAD tidak ditemukan di komputer ini.") from e
    exe = Path(re.split(r"(?i)acad\.exe", server.strip('"'))[0]) / "accoreconsole.exe"
    if not exe.is_file():
        raise GagalCetak(f"accoreconsole.exe tidak ada di {exe.parent}")
    return exe


def _nama_kertas(lebar: float, tinggi: float) -> str:
    for nama, sisi in KERTAS.items():
        if abs(min(lebar, tinggi) - sisi[0]) < 1 and abs(max(lebar, tinggi) - sisi[1]) < 1:
            return f"ISO full bleed {nama} ({lebar:.2f} x {tinggi:.2f} MM)"
    raise GagalCetak(f"Ukuran kertas {lebar:g} x {tinggi:g} mm belum didukung; pakai A0 sampai A4.")


def cetak(dxf: Path, folder: Path | None = None, timpa: bool = False) -> dict[str, Path]:
    dxf = dxf.resolve()
    folder = (folder or dxf.parent).resolve()
    hasil = {"dwg": folder / f"{dxf.stem}.dwg", "pdf": folder / f"{dxf.stem}.pdf"}
    ada = [p.name for p in hasil.values() if p.exists()]
    if ada and not timpa:
        raise GagalCetak(f"Sudah ada: {', '.join(ada)}. Pakai folder lain, atau izinkan menimpa.")
    lembar = [x for x in ezdxf.readfile(dxf).layouts if x.name != "Model"]

    with tempfile.TemporaryDirectory(prefix="gambar-kerja-", ignore_cleanup_errors=True) as d:
        kerja = Path(d)
        shutil.copy2(dxf, kerja / "masuk.dxf")
        baris = ["_.FILEDIA 0", "_.CMDDIA 0", "_.BACKGROUNDPLOT 0"]
        for i, x in enumerate(lembar):
            w, h = x.dxf_layout.dxf.paper_width, x.dxf_layout.dxf.paper_height
            baris += ["_.-PLOT _Y", x.name, "DWG To PDF.pc3", _nama_kertas(w, h), "_M", "_L" if w > h else "_P", "_N", "_L", "1:1", "0,0",
                      "_Y", ".", "_Y", "_N", "_N", "_N", f'"{(kerja / f"{i}.pdf").as_posix()}"', "_N", "_Y"]
        baris += [f'_.SAVEAS 2018 "{(kerja / "keluar.dwg").as_posix()}"']
        (kerja / "cetak.scr").write_text("\r\n".join(baris) + "\r\n", encoding="utf-8", newline="")
        # Klien MCP tidak meneruskan TMP; tanpanya mesin menulis ke akar drive dan gagal.
        jalan = subprocess.run([str(mesin()), "/i", str(kerja / "masuk.dxf"), "/s", str(kerja / "cetak.scr"), "/l", "en-US"],
                               cwd=kerja, capture_output=True, stdin=subprocess.DEVNULL, env=os.environ | {"TMP": d, "TEMP": d}, timeout=180, creationflags=subprocess.CREATE_NO_WINDOW)
        halaman = [kerja / f"{i}.pdf" for i in range(len(lembar))]
        kurang = [p.name for p in (*halaman, kerja / "keluar.dwg") if not p.is_file()]
        if kurang:
            log = jalan.stdout.decode("utf-16-le", "ignore").replace("\b", "")
            raise GagalCetak(f"AutoCAD tidak menghasilkan {', '.join(kurang)}. Akhir log:\n" + "\n".join([b for b in log.splitlines() if b.strip()][-15:]))

        folder.mkdir(parents=True, exist_ok=True)
        with pymupdf.open() as gabung:
            for p in halaman:
                with pymupdf.open(p) as satu:
                    gabung.insert_pdf(satu)
            gabung.save(kerja / "gabung.pdf", garbage=3, deflate=True)
        shutil.copyfile(kerja / "gabung.pdf", hasil["pdf"])
        shutil.copyfile(kerja / "keluar.dwg", hasil["dwg"])
    return hasil


if __name__ == "__main__":
    if len(sys.argv) < 2:
        sys.exit(__doc__)
    try:
        for p in cetak(Path(sys.argv[1]), Path(sys.argv[2]) if len(sys.argv) > 2 else None, timpa=True).values():
            print(p, f"{p.stat().st_size // 1024} KB")
    except GagalCetak as e:
        sys.exit(str(e))
