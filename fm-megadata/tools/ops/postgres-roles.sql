-- Role database untuk menjalankan aplikasi dengan Row Level Security (RLS) yang efektif.
--
-- Superuser PostgreSQL SELALU mengabaikan RLS, jadi aplikasi web tidak boleh memakai superuser.
-- Pakai dua role:
--   fm_owner : pemilik skema/tabel, dipakai HANYA untuk migrasi dan perintah artisan (konsol).
--   fm_app   : dipakai aplikasi web/API. NOSUPERUSER, NOBYPASSRLS, tanpa hak DDL.
--
-- Jalankan sebagai superuser pada database aplikasi (ganti nama database dan kata sandi):
--   psql -U postgres -d fm_megadata -f tools/ops/postgres-roles.sql
--
-- Urutan penerapan di produksi:
--   1. Jalankan skrip ini.
--   2. Di .env: DB_USERNAME=fm_app (web) dan jalankan migrasi dengan kredensial fm_owner
--      (mis. DB_USERNAME=fm_owner php artisan migrate --force).
--   3. RLS_ENABLED=true lalu, dengan kredensial fm_owner: php artisan rls:enable
--   4. Verifikasi: php artisan rls:check (dengan kredensial fm_app harus menyatakan role tunduk RLS).
-- Jalan keluar bila terkunci: php artisan rls:disable (kredensial fm_owner).

CREATE ROLE fm_owner LOGIN PASSWORD 'GANTI_PASSWORD_OWNER' NOSUPERUSER NOBYPASSRLS;
CREATE ROLE fm_app   LOGIN PASSWORD 'GANTI_PASSWORD_APP'   NOSUPERUSER NOBYPASSRLS NOCREATEDB NOCREATEROLE;

-- Pemilik objek
ALTER DATABASE fm_megadata OWNER TO fm_owner;
ALTER SCHEMA public OWNER TO fm_owner;
REASSIGN OWNED BY postgres TO fm_owner;   -- opsional: hanya bila tabel saat ini milik postgres

-- Hak aplikasi: hanya baca/tulis data, tanpa DDL
GRANT CONNECT ON DATABASE fm_megadata TO fm_app;
GRANT USAGE ON SCHEMA public TO fm_app;
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO fm_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO fm_app;

-- Tabel dan sequence yang dibuat migrasi berikutnya otomatis ikut dihibahkan
ALTER DEFAULT PRIVILEGES FOR ROLE fm_owner IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO fm_app;
ALTER DEFAULT PRIVILEGES FOR ROLE fm_owner IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO fm_app;
