{{-- Gaya bersama laporan PDF. DomPDF hanya mengenal CSS 2.1. --}}
@page { margin: 12mm 13mm 15mm 13mm; }
* { box-sizing: border-box; }
body { margin: 0; color: #1a1d23; font-family: 'DejaVu Sans', sans-serif; font-size: 8px; line-height: 1.4; }
.lembar { page-break-after: always; }
.lembar.akhir { page-break-after: auto; }
table { width: 100%; border-collapse: collapse; }
td, th { vertical-align: top; text-align: left; }

.kop td { padding-bottom: 7px; border-bottom: 2px solid #1E3A5F; }
.kop .nama { color: #1E3A5F; font-size: 13.5px; font-weight: bold; }
.kop .alamat { color: #4b5563; font-size: 7.5px; }
.kop .dok { width: 190px; text-align: right; }
.kop .dok b { display: block; color: #1E3A5F; font-size: 13.5px; }

.ident { margin-top: 7px; border: 0.8px solid #8a97a8; }
.ident td { padding: 2.6px 6px; }
.ident .l { width: 82px; color: #4b5563; }
.ident .batas { border-left: 0.8px solid #8a97a8; }

.status { margin-top: 6px; }
.status td { padding: 3.5px 5px; border: 0.8px solid #8a97a8; text-align: center; }
.status span { display: block; color: #4b5563; font-size: 7px; }
.status b { font-size: 8.8px; }

h2 { margin: 8px 0 3px; color: #1E3A5F; font-size: 8.8px; }
.data th, .data td { padding: 2.8px 5px; border: 0.6px solid #aab4c1; }
.data th { background: #E3EAF4; color: #1E3A5F; font-size: 7.5px; }
.data .n { width: 20px; text-align: center; }
.data .r { text-align: right; white-space: nowrap; }
.data .t { text-align: center; }
.data .jumlah td { background: #F1F4F9; font-weight: bold; }
.nihil { color: #6b7280; font-style: italic; }

.ttd { margin-top: 12px; page-break-inside: avoid; }
.ttd td { width: 33.33%; padding: 0 12px; text-align: center; }
.ttd .ruang { height: 46px; }
.ttd .garis { padding-top: 2px; border-top: 0.8px solid #1a1d23; font-weight: bold; }
.ttd .jab { color: #4b5563; font-size: 7.5px; }
.utuh { page-break-inside: avoid; }
