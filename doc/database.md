# Database Design — PSchool (MySQL / MariaDB 10.11 InnoDB)

> **Catatan Implementasi Aktual:** Rancangan awal berbasis PostgreSQL 16 telah diadaptasi penuh ke **MySQL / MariaDB 10.11 InnoDB** (`utf8mb4_unicode_ci`) dengan **17 file migrasi (`000001`–`000017`, 46 tabel aktif)** pada skema `pschool`.
> - UUID v7 disimpan sebagai `CHAR(36) CHARACTER SET ascii COLLATE ascii_bin` (dibuat di aplikasi via `App\Libraries\Uuid::v7()`).
> - Timestamp menggunakan `DATETIME` (selalu UTC, `app.appTimezone = UTC`).
> - Isolasi multi-tenant ditegakkan di lapisan query melalui `App\Services\Access` (`scopeSchool`, `assertSchool`, `scopeStudents`).

## Prinsip
- **Multi-tenant:** semua tabel bisnis punya `school_id` dengan isolasi ketat per cabang (`Access`).
- UUID v7 sebagai primary key, `DATETIME` UTC, soft delete via `deleted_at`.
- Uang disimpan dalam **integer rupiah** (`BIGINT`), tanpa desimal.
- Data pribadi anak: minimisasi, enkripsi kolom sensitif (`students.notes_encrypted`), jejak audit (`audit_logs`).

## ERD (ringkas)

```mermaid
erDiagram
  schools ||--o{ classes : has
  schools ||--o{ users : employs
  classes ||--o{ enrollments : has
  students ||--o{ enrollments : joins
  users ||--o{ guardianships : is
  students ||--o{ guardianships : has
  classes ||--o{ attendance_sessions : has
  attendance_sessions ||--o{ attendance_records : has
  students ||--o{ attendance_records : has
  classes ||--o{ posts : has
  posts ||--o{ post_media : has
  posts ||--o{ post_students : tags
  students ||--o{ invoices : billed
  invoices ||--o{ invoice_items : has
  invoices ||--o{ payments : paid_by
  payments ||--o{ ledger_entries : records
```

## Skema

```sql
CREATE TYPE user_role AS ENUM ('owner','admin','teacher','parent');
CREATE TYPE attendance_status AS ENUM ('present','excused','sick','absent');
CREATE TYPE invoice_status AS ENUM ('draft','issued','partially_paid','paid','overdue','void');
CREATE TYPE payment_status AS ENUM ('pending','paid','failed','expired','refunded');

CREATE TABLE schools (
  id uuid PRIMARY KEY,
  name text NOT NULL,
  address text,
  payment_account_ref text,            -- ID sub-akun gateway yayasan
  timezone text NOT NULL DEFAULT 'Asia/Jakarta',
  created_at timestamptz NOT NULL DEFAULT now(),
  deleted_at timestamptz
);

CREATE TABLE users (
  id uuid PRIMARY KEY,
  school_id uuid REFERENCES schools(id),   -- NULL untuk orang tua lintas sekolah
  role user_role NOT NULL,
  full_name text NOT NULL,
  phone text UNIQUE,
  email text UNIQUE,
  status text NOT NULL DEFAULT 'active',
  created_at timestamptz NOT NULL DEFAULT now(),
  deleted_at timestamptz,
  CHECK (phone IS NOT NULL OR email IS NOT NULL)
);

CREATE TABLE devices (
  id uuid PRIMARY KEY,
  user_id uuid NOT NULL REFERENCES users(id),
  fcm_token text NOT NULL,
  platform text NOT NULL,
  last_seen_at timestamptz,
  UNIQUE (user_id, fcm_token)
);

CREATE TABLE classes (
  id uuid PRIMARY KEY,
  school_id uuid NOT NULL REFERENCES schools(id),
  name text NOT NULL,
  academic_year text NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE class_teachers (
  class_id uuid REFERENCES classes(id),
  user_id uuid REFERENCES users(id),
  PRIMARY KEY (class_id, user_id)
);

CREATE TABLE students (
  id uuid PRIMARY KEY,
  school_id uuid NOT NULL REFERENCES schools(id),
  full_name text NOT NULL,
  birth_date date,
  photo_consent boolean NOT NULL DEFAULT false,   -- persetujuan wali untuk foto/video
  notes_encrypted bytea,                          -- alergi/catatan kesehatan
  created_at timestamptz NOT NULL DEFAULT now(),
  deleted_at timestamptz
);

CREATE TABLE guardianships (
  student_id uuid REFERENCES students(id),
  user_id uuid REFERENCES users(id),
  relation text NOT NULL,
  is_billing_contact boolean NOT NULL DEFAULT false,
  PRIMARY KEY (student_id, user_id)
);

CREATE TABLE enrollments (
  id uuid PRIMARY KEY,
  student_id uuid NOT NULL REFERENCES students(id),
  class_id uuid NOT NULL REFERENCES classes(id),
  starts_on date NOT NULL,
  ends_on date
);

CREATE TABLE attendance_sessions (
  id uuid PRIMARY KEY,
  school_id uuid NOT NULL REFERENCES schools(id),
  class_id uuid NOT NULL REFERENCES classes(id),
  date date NOT NULL,
  taken_by uuid REFERENCES users(id),
  UNIQUE (class_id, date)
);

CREATE TABLE attendance_records (
  session_id uuid REFERENCES attendance_sessions(id),
  student_id uuid REFERENCES students(id),
  status attendance_status NOT NULL,
  note text,
  client_updated_at timestamptz,       -- untuk resolusi konflik sinkronisasi offline
  PRIMARY KEY (session_id, student_id)
);

CREATE TABLE posts (
  id uuid PRIMARY KEY,
  school_id uuid NOT NULL REFERENCES schools(id),
  class_id uuid REFERENCES classes(id),
  author_id uuid NOT NULL REFERENCES users(id),
  body text,
  visibility text NOT NULL DEFAULT 'class',   -- class | tagged_only
  created_at timestamptz NOT NULL DEFAULT now(),
  deleted_at timestamptz
);

CREATE TABLE post_students (
  post_id uuid REFERENCES posts(id),
  student_id uuid REFERENCES students(id),
  PRIMARY KEY (post_id, student_id)
);

CREATE TABLE post_media (
  id uuid PRIMARY KEY,
  post_id uuid NOT NULL REFERENCES posts(id),
  storage_key text NOT NULL,
  mime_type text NOT NULL,
  size_bytes bigint NOT NULL,
  thumb_key text,
  position smallint NOT NULL DEFAULT 0
);

CREATE TABLE invoices (
  id uuid PRIMARY KEY,
  school_id uuid NOT NULL REFERENCES schools(id),
  student_id uuid NOT NULL REFERENCES students(id),
  number text NOT NULL,
  status invoice_status NOT NULL DEFAULT 'draft',
  total_amount bigint NOT NULL CHECK (total_amount >= 0),
  due_date date NOT NULL,
  idempotency_key text,
  created_at timestamptz NOT NULL DEFAULT now(),
  UNIQUE (school_id, number),
  UNIQUE (school_id, idempotency_key)
);

CREATE TABLE invoice_items (
  id uuid PRIMARY KEY,
  invoice_id uuid NOT NULL REFERENCES invoices(id),
  description text NOT NULL,
  amount bigint NOT NULL
);

CREATE TABLE payments (
  id uuid PRIMARY KEY,
  invoice_id uuid NOT NULL REFERENCES invoices(id),
  provider text NOT NULL,
  provider_ref text NOT NULL,
  method text,                          -- va | qris | ewallet
  amount bigint NOT NULL,
  status payment_status NOT NULL DEFAULT 'pending',
  paid_at timestamptz,
  UNIQUE (provider, provider_ref)
);

CREATE TABLE webhook_events (
  id uuid PRIMARY KEY,
  provider text NOT NULL,
  event_id text NOT NULL,
  payload jsonb NOT NULL,
  received_at timestamptz NOT NULL DEFAULT now(),
  processed_at timestamptz,
  UNIQUE (provider, event_id)           -- dedup webhook
);

CREATE TABLE ledger_entries (
  id uuid PRIMARY KEY,
  school_id uuid NOT NULL REFERENCES schools(id),
  payment_id uuid REFERENCES payments(id),
  entry_type text NOT NULL,             -- charge | payment | fee | refund
  amount bigint NOT NULL,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE notifications (
  id uuid PRIMARY KEY,
  user_id uuid NOT NULL REFERENCES users(id),
  type text NOT NULL,
  payload jsonb NOT NULL,
  read_at timestamptz,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE audit_logs (
  id uuid PRIMARY KEY,
  school_id uuid,
  actor_id uuid,
  action text NOT NULL,
  entity text NOT NULL,
  entity_id uuid,
  meta jsonb,
  created_at timestamptz NOT NULL DEFAULT now()
);

CREATE TABLE data_deletion_requests (
  id uuid PRIMARY KEY,
  requested_by uuid NOT NULL REFERENCES users(id),
  student_id uuid REFERENCES students(id),
  status text NOT NULL DEFAULT 'received',
  requested_at timestamptz NOT NULL DEFAULT now(),
  completed_at timestamptz
);
```

## Indeks Penting

```sql
CREATE INDEX ON posts (class_id, created_at DESC) WHERE deleted_at IS NULL;
CREATE INDEX ON attendance_sessions (school_id, date);
CREATE INDEX ON invoices (school_id, status, due_date);
CREATE INDEX ON invoices (student_id);
CREATE INDEX ON payments (invoice_id);
CREATE INDEX ON notifications (user_id, created_at DESC);
```

## RLS (contoh)

```sql
ALTER TABLE posts ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON posts
  USING (school_id = current_setting('app.school_id')::uuid);
-- Orang tua: batasi lagi lewat join guardianships/post_students di lapisan query.
```

## Aturan Data
- Webhook diproses dalam satu transaksi: insert `webhook_events` (dedup) → update `payments` → update `invoices` → insert `ledger_entries`.
- Media tidak pernah publik; akses via signed URL ≤15 menit.
- Penghapusan data: anonimisasi `students`, hapus media, simpan ledger sesuai kewajiban pajak/akuntansi.
- Retensi: audit log 2 tahun, webhook payload 90 hari.


---

## Modul & Tabel Tambahan Implementasi Aktual (`000006` s.d. `000017`)

Selain skema inti di atas (`000001`–`000005`), proyek **PSchool** menambahkan tabel-tabel operasional berikut:

| Migrasi | Tabel / Kolom | Fungsi Utama |
|---|---|---|
| `000006` | `milestones`, `message_threads`, `message_items`, `privacy_requests`, `notification_preferences`, `otp_codes` | Milestone perkembangan anak, pesan dua arah wali–guru, hak privasi UU PDP, preferensi notifikasi |
| `000007`–`000010` | `theme_palettes`, `national_days`, `theme_overrides` | Tema adaptif Hari Nasional, palet warna & font kustom, gambar latar WebP |
| `000011` | `app_settings` | Branding sistem (nama, tagline, logo, favicon, WhatsApp kunjungan, `default_theme_palette`) |
| `000012` | `cms_sections`, `cms_items` | CMS Landing Page Company Profile standar WordPress Astra (`/`, `/cms`) |
| `000013` | `admission_leads`, `admission_activities` | CRM PDB / PPDB (`lead` → `contacted` → `opportunity` → `application` → `payment` → `enrolled` / `lost`) + konversi atomik menjadi siswa aktif |
| `000014` | `live_chat_sessions`, `live_chat_messages` | Live Chat Native PSchool (widget publik + inbox balas langsung Admin + 1-klik jadi Lead PDB) |
| `000015` | `posts.view_count`, `post_comments` | Jumlah dilihat (bertambah saat buka detail `/feed/{id}`) & komentar posting aktivitas |
| `000016` | `post_likes` | Reaksi Love / Like per posting (`PRIMARY KEY (post_id, user_id)`) + popup daftar penyuka |
| `000017` | `post_comment_likes` | Reaksi Love / Like per komentar (`PRIMARY KEY (comment_id, user_id)`) + popup daftar penyuka |
