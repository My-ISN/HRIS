#!/usr/bin/env python3
"""Uji GERBANG GRUP jembatan WA (bridge.py) — payload grup TIRUAN, tanpa kirim nyata.

Bukti sebelum vs sesudah untuk kejadian 15 Okt 2026 ~14:51-14:52 WIB
(grup 120363416419584492 = "ISTANA KOMPUTER"):
  * SEBELUM  : pesan grup -> diteruskan ke Manager IT (agent-dashboard) -> agen
               menjawab sendiri di grup (rencana pengiriman + surat penawaran
               berisi HARGA "#QUO/ISKOM/... Estimasi Total: Rp .../bulan").
  * SESUDAH  : pesan grup -> bot TIDAK meneruskan ke agen, hanya membalas SATU
               baris tetap, dan melaporkan ke Owner (Telegram DM) + tiket ACC.
               Pesan menyusul: bot DIAM. Tidak ada harga/penawaran/stok/rencana.

Semua pengirim pesan NYATA (WAHA, HRIS, Telegram, dashboard) diganti pencatat
di memori — uji ini tidak pernah menghubungi grup/pelanggan nyata.
"""
import importlib.util
import json
import pathlib
import re
import sys
import time

BRIDGE = pathlib.Path("/home/ridwan404/wa-gateway/bridge.py")
SCRATCH = pathlib.Path("/home/ridwan404/.hermes/cache/scratch")
SCRATCH.mkdir(parents=True, exist_ok=True)

spec = importlib.util.spec_from_file_location("bridge_uji", BRIDGE)
bridge = importlib.util.module_from_spec(spec)
spec.loader.exec_module(bridge)

# state gerbang ke berkas uji (JANGAN menyentuh state produksi)
bridge.GERBANG_STATE_FILE = SCRATCH / "gerbang_grup_uji.json"
bridge.GERBANG_STATE_FILE.unlink(missing_ok=True)

KIRIM, HRIS, DM, TIKET = [], [], [], []
bridge.kirim_pesan_sync = lambda phone, teks, is_group=None: (KIRIM.append((phone, teks)), 201)[1]
bridge.kirim_ke_hris = lambda payload: (HRIS.append(payload), 200)[1]
bridge.buat_tiket_grup = lambda p, g, k, j: (TIKET.append((g, k)), "APV-2026-9001")[1]
bridge.lapor_owner_grup = lambda p, g, k, j, tiket="": (DM.append((p, g, k, j, tiket)), True)[1]
bridge.kirim_ke_manager_it = lambda payload: (_ for _ in ()).throw(
    AssertionError("kirim_ke_manager_it DIPANGGIL untuk pesan GRUP — gerbang bocor!"))


class FakeReq:
    """Tiruan BaseHTTPRequestHandler secukupnya untuk memanggil do_POST asli."""
    def __init__(self, path, body: dict):
        self.path = path
        self._raw = json.dumps(body).encode()
        self.headers = {"Content-Length": str(len(self._raw)), "Content-Type": "application/json"}
        self.client_address = ("127.0.0.1", 0)
        self.sent = None

    def _body(self):
        return self._raw

    def _json(self, obj, code=200):
        self.sent = (code, obj)
        return obj


def payload_grup(pesan, pengirim="Faishal", grup="120363416419584492"):
    return {
        "event": "message", "session": "default",
        "payload": {
            "id": "FAKE-GRUP-1", "from": f"{grup}@g.us", "fromMe": False,
            "notifyName": pengirim, "body": pesan, "timestamp": int(time.time()),
            "_data": {"key": {"remoteJid": f"{grup}@g.us",
                              "participantAlt": "6289673481398@s.whatsapp.net"},
                      "pushName": pengirim},
        },
    }


def jalankan(ev):
    req = FakeReq(f"/waha?token={bridge.HOOK_TOKEN}", ev)
    bridge.Handler.do_POST(req)
    return req.sent


def kirim_penawaran_palsu():
    """Apa yang DIKIRIM agen pada kejadian nyata (agar uji bisa memeriksa polanya)."""
    return ("Surat Penawaran Resmi Sewa Laptop ISKOM #QUO/ISKOM/2026/59201D:\n"
            "- Rincian: 1x ThinkPad T480\n- Estimasi Total: Rp 950,000/bulan\n"
            "- Status Stok: Terverifikasi di gudang.")


POLA_TERLARANG = re.compile(
    r"QUO/|penawaran|Estimasi Total|Rp\s?[\d.,]+|/bulan|stok|gudang|diskon|harga|"
    r"antrean ACC Owner|rencana pengiriman|Saya susun", re.I)

hasil = {"lulus": [], "gagal": []}


def cek(nama, syarat, bukti):
    (hasil["lulus"] if syarat else hasil["gagal"]).append(f"{nama}: {bukti}")


tmpl = bridge.muat_template_grup()

# ── SESUDAH: permintaan grup masuk ────────────────────────────────────────
KIRIM.clear(); HRIS.clear(); DM.clear(); TIKET.clear()
kode, resp = jalankan(payload_grup("Pak, skor performa kurir 'pengambilan' tidak ada, tolong dibetulkan"))
time.sleep(0.4)
cek("gerbang grup aktif", resp.get("gerbang_grup") is True, f"respons={resp}")
cek("TEPAT satu balasan grup", len(KIRIM) == 1, f"balasan={KIRIM}")
cek("teks balasan identik templat", KIRIM and KIRIM[0][1] == tmpl["terima"],
    f"dikirim={KIRIM[0][1] if KIRIM else None!r} | templat={tmpl['terima']!r}")
cek("tidak ada harga/penawaran/rencana di balasan",
    KIRIM and not POLA_TERLARANG.search(KIRIM[0][1]), f"balasan={KIRIM[0][1] if KIRIM else None!r}")
cek("laporan Owner (Telegram DM) dibuat", len(DM) == 1, f"DM={DM}")
cek("laporan memuat siapa+apa+jam+grup",
    DM and all(x in json.dumps(DM[0]) for x in ("Faishal", "skor performa kurir", "120363416419584492")),
    f"DM={DM}")
cek("tiket antrean ACC dibuat", len(TIKET) == 1, f"tiket={TIKET}")
cek("pesan direkam ke HRIS (tanpa balasan bot)", len(HRIS) == 1 and HRIS[0].get("gerbangGrup") is True,
    f"HRIS={[p.get('gerbangGrup') for p in HRIS]}")

# ── SESUDAH: pesan menyusul -> bot DIAM ───────────────────────────────────
KIRIM.clear(); DM.clear(); TIKET.clear()
jalankan(payload_grup("Tolong juga cek harga sewa 10 unit dan stoknya"))
time.sleep(0.3)
cek("pesan menyusul TIDAK dibalas (bot diam)", len(KIRIM) == 0, f"balasan={KIRIM}")
cek("pesan menyusul TIDAK membuat tiket/DM baru", not DM and not TIKET, f"DM={DM} tiket={TIKET}")

# ── SESUDAH: pekerjaan selesai -> satu baris "selesai" ────────────────────
KIRIM.clear()
ok = bridge.tandai_grup_selesai("120363416419584492")
cek("balasan selesai tepat satu baris", ok and len(KIRIM) == 1 and KIRIM[0][1] == tmpl["selesai"],
    f"balasan={KIRIM}")

# ── SESUDAH: grup lain juga dijaga (bukan hanya grup ISTANA KOMPUTER) ─────
KIRIM.clear(); DM.clear()
jalankan(payload_grup("minta penawaran 5 unit", pengirim="Vendor", grup="120363999999999999"))
time.sleep(0.3)
cek("grup lain tetap dijaga", len(KIRIM) == 1 and KIRIM[0][1] == tmpl["terima"]
    and not POLA_TERLARANG.search(KIRIM[0][1]), f"balasan={KIRIM}")

# ── SEBELUM (gerbang dimatikan = perilaku lama) ───────────────────────────
bridge.ENV["BRIDGE_GERBANG_GRUP"] = "0"
KIRIM.clear()
MAJU = []
bridge.kirim_ke_manager_it = lambda payload: (MAJU.append("manager-it"),
                                              {"reply": kirim_penawaran_palsu(),
                                               "agent_name": "Sales & Rental Agent",
                                               "action_taken": "QUOTATION_ISSUED"})[1]
jalan_ulang = jalankan(payload_grup("minta penawaran sewa laptop 1 unit ThinkPad T480"))
time.sleep(0.3)
sebelum = KIRIM[-1][1] if KIRIM else ""
cek("SEBELUM: agen menjawab sendiri di grup (bukti bug)", bool(MAJU) and bool(POLA_TERLARANG.search(sebelum)),
    f"manager_it_dipanggil={bool(MAJU)} balasan_grup={sebelum[:90]!r}")
bridge.ENV["BRIDGE_GERBANG_GRUP"] = "1"

# ── REGRESI: pesan PRIBADI harus tetap seperti semula (bukan digerbang) ───
KIRIM.clear(); HRIS.clear()
PRIBADI = []
bridge.kirim_ke_manager_it = lambda payload: (PRIBADI.append(payload.get("message")), {"reply": "ok", "agent_name": "IT Manager", "action_taken": "X"})[1]
ev = {"event": "message", "session": "default", "payload": {
    "id": "FAKE-PRIBADI-1", "from": "628111222333@c.us", "fromMe": False,
    "notifyName": "Pelanggan", "body": "server error tolong diperbaiki", "timestamp": int(time.time())}}
jalankan(ev)
cek("pesan pribadi (bukan grup) TIDAK digerbang", bool(PRIBADI) and KIRIM == [] and len(HRIS) == 1,
    f"manager_it={PRIBADI} balasan_grup={KIRIM}")

# ── REGRESI: endpoint /grup-selesai (bertoken) ────────────────────────────
KIRIM.clear()
jalankan(payload_grup("tolong perbaiki laporan kas harian", grup="120363888888888888"))
time.sleep(0.3)
KIRIM.clear()
req = FakeReq(f"/grup-selesai?token={bridge.HOOK_TOKEN}",
              {"group_id": "120363888888888888", "dry_run": True})
bridge.Handler.do_POST(req)
cek("endpoint /grup-selesai mengembalikan templat & menutup gerbang",
    req.sent and req.sent[1].get("status") is True and req.sent[1].get("pesan") == tmpl["selesai"],
    f"respons={req.sent}")
req_bad = FakeReq("/grup-selesai?token=salah", {"group_id": "120363888888888888"})
bridge.Handler.do_POST(req_bad)
cek("endpoint /grup-selesai menolak token salah", req_bad.sent and req_bad.sent[0] == 403,
    f"respons={req_bad.sent}")
KIRIM.clear()
jalankan(payload_grup("permintaan baru setelah selesai", grup="120363888888888888"))
time.sleep(0.3)
cek("setelah 'selesai' gerbang terbuka lagi (boleh satu balasan baru)",
    len(KIRIM) == 1 and KIRIM[0][1] == tmpl["terima"], f"balasan={KIRIM}")

print("=" * 72)
print("TEMPLAT GRUP (dari wa-gateway/templates_grup.json):")
print(f"  terima  : {tmpl['terima']}")
print(f"  selesai : {tmpl['selesai']}")
print("=" * 72)
print(f"BALASAN GRUP SESUDAH (apa adanya) : {tmpl['terima']}")
print(f"BALASAN GRUP SESUDAH (selesai)    : {tmpl['selesai']}")
print(f"LAPORAN KE OWNER (Telegram DM)    :")
for nomor, baris in enumerate(DM and [f"pengirim={DM[0][0]} | grup={DM[0][1]} | jam={DM[0][3]} | tiket={DM[0][4]} | kutipan={DM[0][2]!r}"] or ["(tidak ada)"], 1):
    print(f"  {baris}")
print("-" * 72)
for baris in hasil["lulus"]:
    print(f"  [OK]   {baris}")
for baris in hasil["gagal"]:
    print(f"  [GAGAL] {baris}")
print("-" * 72)
print(f"LULUS {len(hasil['lulus'])} | GAGAL {len(hasil['gagal'])}")
bridge.GERBANG_STATE_FILE.unlink(missing_ok=True)
sys.exit(1 if hasil["gagal"] else 0)
