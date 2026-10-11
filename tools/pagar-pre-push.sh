#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────────────────────
# PAGAR SEBELUM PUSH (repo HRIS)
#
# Dipasang di .git/hooks/pre-push, jadi SETIAP push (termasuk dari agen) harus
# lewat sini dulu. Tujuannya mencegah "salah edit" sampai ke GitHub:
#   1. berkas terlarang (.env, writable/, .github/, vendor/, config bot)
#   2. sintaks PHP rusak (kejadian nyata: sisa baris "];" bikin bot mati ~9 jam)
#   3. penanda konflik yang belum dibereskan (<<<<<<<, =======, >>>>>>>)
#   4. kredensial ikut terunggah (kunci API, sandi, token)
#   5. perubahan terlalu besar dalam sekali jalan (>= 600 baris)
#
# Untuk melewati pagar ini dibutuhkan --no-verify, dan itu DILARANG dalam aturan
# (docs/PAGAR-EDIT.md). Kalau pagar menolak, betulkan kodenya — jangan dilewati.
# ─────────────────────────────────────────────────────────────────────────────
set -u

MERAH=$'\033[31m'; HIJAU=$'\033[32m'; NOL=$'\033[0m'
gagal=0

sebut_gagal() { printf '%sPAGAR MENOLAK PUSH:%s %s\n' "$MERAH" "$NOL" "$1"; gagal=1; }

# Berkas yang tidak boleh diubah oleh agen/otomatis.
cek_terlarang() {
  local berkas="$1"
  case "$berkas" in
    .env|*/.env|.env.*|*/.env.*)      sebut_gagal "$berkas — berkas kredensial"; return;;
    .github/*|*/.github/*)            sebut_gagal "$berkas — berkas CI (diubah manual oleh Owner)"; return;;
    vendor/*|*/vendor/*)              sebut_gagal "$berkas — dependensi pihak ketiga"; return;;
    node_modules/*|*/node_modules/*)  sebut_gagal "$berkas — dependensi pihak ketiga"; return;;
    writable/*|*/writable/*)          sebut_gagal "$berkas — berkas runtime server (log/cache/upload)"; return;;
    public/bot/bot_config.json)       sebut_gagal "$berkas — konfigurasi bot di server"; return;;
  esac
}

# Kredensial di baris yang ditambahkan.
cek_kredensial() {
  local teks="$1"
  if printf '%s' "$teks" | grep -qE 'sk-[A-Za-z0-9]{20,}'; then
    sebut_gagal "ada kunci API (pola sk-…) di baris baru"; fi
  if printf '%s' "$teks" | grep -qiE "(api[_-]?key|token|secret|katasandi)['\"]?[[:space:]]*[:=][[:space:]]*['\"][A-Za-z0-9_.-]{20,}"; then
    sebut_gagal "ada kredensial literal di baris baru"; fi
}

printf 'menjalankan pagar sebelum push...\n'

while read -r _local_ref local_sha _remote_ref remote_sha; do
  case "$local_sha" in 0000000000000000000000000000000000000000) continue;; esac

  if [ "$remote_sha" = "0000000000000000000000000000000000000000" ]; then
    base=$(git merge-base origin/main "$local_sha" 2>/dev/null || true)
    if [ -n "$base" ]; then rentang="$base..$local_sha"; else rentang="$local_sha"; fi
  else
    rentang="$remote_sha..$local_sha"
  fi

  berkas=$(git diff --name-only --diff-filter=ACMR "$rentang" 2>/dev/null | sed '/^$/d' || true)
  if [ -z "$berkas" ]; then continue; fi

  while IFS= read -r f; do cek_terlarang "$f"; done <<< "$berkas"

  tambah=$(git diff "$rentang" 2>/dev/null | grep -E '^\+' | grep -vE '^\+\+\+' || true)
  cek_kredensial "$tambah"
  if printf '%s' "$tambah" | grep -qE '^(<<<<<<<|=======|>>>>>>>)'; then
    sebut_gagal "ada penanda konflik yang belum dibereskan"; fi

  tmp=$(mktemp -d)
  while IFS= read -r f; do
    case "$f" in *.php)
      if git show "$local_sha:$f" > "$tmp/cek.php" 2>/dev/null; then
        if ! php -l "$tmp/cek.php" > "$tmp/keluar.txt" 2>&1; then
          sebut_gagal "sintaks PHP rusak di $f — $(head -2 "$tmp/keluar.txt" | tail -1 | cut -c1-160)"
        fi
      fi;;
    esac
  done <<< "$berkas"
  rm -rf "$tmp"

  jumlah=$(git diff --numstat "$rentang" 2>/dev/null | awk '{s+=$1} END {print s+0}')
  if [ "$jumlah" -ge 600 ]; then
    sebut_gagal "terlalu besar sekali push: $jumlah baris baru (batas 600) — pecah jadi beberapa perubahan kecil"
  else
    printf '  %sperubahan %s baris, %s berkas — ukuran wajar%s\n' "$HIJAU" "$jumlah" "$(printf '%s\n' "$berkas" | grep -c .)" "$NOL"
  fi
done

if [ "$gagal" -ne 0 ]; then
  printf '\n%sTidak dipush.%s Betulkan dulu, jangan pakai --no-verify.\n' "$MERAH" "$NOL"
  exit 1
fi
printf '%sPagar lulus.%s\n' "$HIJAU" "$NOL"
exit 0
