#!/usr/bin/env bash
#
# Backup PostgreSQL harian dengan retensi bertingkat. Jalankan dari cron di server aplikasi, mis.:
#   30 1 * * *  BACKUP_DIR=/mnt/backup/db DB_NAME=fm_megadata DB_USER=postgres /path/to/tools/ops/backup-db.sh >> /var/log/fm-backup.log 2>&1
#
# Retensi (nama berkas menentukan tingkatnya):
#   harian  : 14 hari terakhir
#   mingguan: 8 minggu terakhir (salinan hari Minggu)
#   bulanan : 12 bulan terakhir (salinan tanggal 1)
#   tahunan : disimpan permanen (salinan 1 Januari)  -> penting untuk kewajiban 10 tahun
#
# PENTING: BACKUP_DIR sebaiknya VOLUME/DISK TERPISAH dari data PostgreSQL. Untuk perlindungan nyata dari
# kerusakan server, isi OFFSITE_CMD dengan perintah penyalinan ke luar server (rclone/rsync/restic),
# mis. OFFSITE_CMD='rclone copy "$BACKUP_DIR" remote:fm-megadata-backup'. Selama belum diisi, script hanya
# membuat salinan lokal dan memberi peringatan di log.
#
# Kunci enkripsi/ passphrase (BACKUP_PASSPHRASE) harus disimpan juga di luar server; tanpanya backup tidak terbaca.

set -euo pipefail

: "${BACKUP_DIR:?BACKUP_DIR wajib diisi}"
: "${DB_NAME:?DB_NAME wajib diisi}"
DB_USER="${DB_USER:-postgres}"
DB_HOST="${DB_HOST:-localhost}"
OFFSITE_CMD="${OFFSITE_CMD:-}"
BACKUP_PASSPHRASE="${BACKUP_PASSPHRASE:-}"

STAMP="$(date +%Y%m%d-%H%M%S)"
DAY_OF_WEEK="$(date +%u)"   # 7 = Minggu
DAY_OF_MONTH="$(date +%d)"
MONTH_DAY="$(date +%m%d)"

mkdir -p "$BACKUP_DIR"/{daily,weekly,monthly,yearly}

FILE="$BACKUP_DIR/daily/${DB_NAME}-${STAMP}.dump"

echo "[$(date -Is)] Memulai backup $DB_NAME -> $FILE"
pg_dump -h "$DB_HOST" -U "$DB_USER" -Fc --no-owner "$DB_NAME" > "$FILE"

# Verifikasi: arsip harus bisa dibaca pg_restore
pg_restore --list "$FILE" > /dev/null
echo "[$(date -Is)] Verifikasi pg_restore --list lolos"

# Enkripsi opsional (AES-256) bila passphrase diberikan
if [ -n "$BACKUP_PASSPHRASE" ]; then
  openssl enc -aes-256-cbc -pbkdf2 -salt -in "$FILE" -out "$FILE.enc" -pass env:BACKUP_PASSPHRASE
  rm -f "$FILE"
  FILE="$FILE.enc"
fi

( cd "$(dirname "$FILE")" && sha256sum "$(basename "$FILE")" > "$(basename "$FILE").sha256" )

# Salin ke tingkat mingguan/bulanan/tahunan sesuai tanggal
[ "$DAY_OF_WEEK" = "7" ] && cp -p "$FILE" "$BACKUP_DIR/weekly/"
[ "$DAY_OF_MONTH" = "01" ] && cp -p "$FILE" "$BACKUP_DIR/monthly/"
[ "$MONTH_DAY" = "0101" ] && cp -p "$FILE" "$BACKUP_DIR/yearly/"

# Retensi (yearly tidak pernah dihapus)
find "$BACKUP_DIR/daily"   -type f -mtime +14  -delete
find "$BACKUP_DIR/weekly"  -type f -mtime +56  -delete
find "$BACKUP_DIR/monthly" -type f -mtime +366 -delete

if [ -n "$OFFSITE_CMD" ]; then
  echo "[$(date -Is)] Menyalin ke luar server"
  eval "$OFFSITE_CMD"
else
  echo "[$(date -Is)] PERINGATAN: OFFSITE_CMD kosong, backup hanya ada di server ini."
fi

echo "[$(date -Is)] Backup selesai: $FILE"
