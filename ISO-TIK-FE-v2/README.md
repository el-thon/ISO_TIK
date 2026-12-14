# ISO-TIK Frontend v2

Frontend aplikasi **Sistem Formulir Ketidaksesuaian ISO-TIK** berbasis React + Vite.

## Ringkasan Sistem

Sistem ini mengelola hierarki data berikut:

1. **Periode** (periode/ruang kerja utama)
2. **Forum** (bagian diskusi/kerja di dalam ruangan)
3. **Formulir Ketidaksesuaian** (entri formulir di dalam forum)

Struktur akses bersifat bertingkat: akses ke forum dan formulir mengikuti keanggotaan user pada ruangan/forum.

## Role Global

Sistem memiliki 3 role global:

- **member**
- **admin**
- **product_owner**

### Matriks Hak Akses Utama

| Fitur / Aksi                                       | member                             | admin                              | product_owner   |
| -------------------------------------------------- | ---------------------------------- | ---------------------------------- | --------------- |
| Lihat daftar Periode                               | ✅                                 | ✅                                 | ✅              |
| Buat Periode                                       | ✅                                 | ✅                                 | ❌              |
| Ubah Periode (jika owner/creator)                  | ✅                                 | ✅                                 | ❌              |
| Lihat detail Periode (list forum)                  | Terbatas sesuai keanggotaan        | Terbatas sesuai keanggotaan        | ✅              |
| Lihat detail forum (list formulir ketidaksesuaian) | Hanya forum yang menjadi bagiannya | Hanya forum yang menjadi bagiannya | ✅              |
| Dashboard ringkasan                                | ✅                                 | ✅                                 | ✅              |
| CRUD Dokumen Header formulir                       | ❌                                 | ✅                                 | Read-only di UI |
| CRUD Pengguna (role lain)                          | ❌                                 | ✅                                 | ❌              |
| CRUD Klausul                                       | ❌                                 | ✅                                 | ❌              |

> Catatan: rule final tetap ditentukan backend authorization. README ini mendokumentasikan alur sistem yang saat ini digunakan pada frontend.

## Alur Akses yang Diimplementasikan

1. **User non-member Periode**
   - Bisa melihat daftar seluruh Periode (tanpa akses penuh ke rincian tertentu).
   - Bisa bergabung ke Periode menggunakan **join code** dari owner Periode.

2. **User member Periode**
   - Tidak otomatis bisa membaca semua forum.
   - Hanya bisa mengakses forum yang memang menjadi bagiannya.

3. **Join forum (invite)**
   - User harus diundang oleh owner/pengelola forum agar menjadi bagian forum.

4. **Dashboard lintas role**
   - Dapat diakses semua role (member/admin/product_owner).
   - Menampilkan statistik agregat, termasuk total forum pada Periode dan total formulir ketidaksesuaian pada forum.

## Modul Utama Frontend

- **Autentikasi**: login, refresh session, profile.
- **Periode**: list, create, detail, update, join by code.
- **Forum**: list forum yang relevan dengan user, detail forum, peserta forum.
- **Formulir Ketidaksesuaian**: list, detail, pembuatan, assignment, attachment, workflow.
- **Dashboard**: statistik pengguna, Periode/forum, formulir.
- **Administrasi**:
  - Klausul (`/admin/system/clauses`)
  - Dokumen Header (`/admin/topic-document-masters`)
  - Manajemen Pengguna (`/admin/users`)

## Rute Halaman Utama

- `/beranda` → Dashboard
- `/Period` → Manajemen Periode
- `/forum` → Daftar Forum
- `/forum/:id` → Detail Forum
- `/formulir/:id` → Detail Formulir
- `/formulir/buat` → Buat Formulir
- `/administrasi` → Modul Administrasi
- `/profil` → Profil Pengguna

## Teknologi

- React 19
- Vite
- React Router
- TanStack React Query
- Tailwind CSS
- Radix UI
- Axios

## Persiapan Development

### Prasyarat

- Node.js 20+
- npm 10+

### Menjalankan Lokal

```bash
npm install --legacy-peer-deps
npm run dev
```

Akses: `http://localhost:5173`

### Environment

Salin `.env.example` ke `.env` jika perlu mengubah konfigurasi Vite atau nama key penyimpanan browser. Saat memakai Compose, nilai pada bagian `environment` di Compose lebih diutamakan. Alamat API tetap `/api/v1`; Vite meneruskan permintaan ke Laravel.

### Compose dengan hot reload

Dari root repositori, jalankan keduanya bersama PostgreSQL:

```powershell
podman compose up -d --build
```

Kalau backend sudah berjalan dari `iso-tik-be/docker-compose.yml`, jalankan frontend saja dari root repositori:

```powershell
podman build -t iso-tik-fe:dev -f ISO-TIK-FE-v2/Dockerfile.dev ISO-TIK-FE-v2
podman compose -f ISO-TIK-FE-v2/docker-compose.dev.yml up -d --no-build
```

Buka `http://localhost:5173`. Kedua perintah Compose menjalankan Vite dengan hot reload. Source di-mount ke `/app`, dan polling diaktifkan secara bawaan agar perubahan dari editor Windows terlihat dari container. Gunakan satu perintah Compose frontend pada satu waktu.

Compose frontend terpisah bergabung ke jaringan backend `iso-tik-be_default` dan memakai `http://app:8080` sebagai proxy. Jika proyek backend memakai nama jaringan berbeda, sesuaikan `BACKEND_NETWORK` saat menjalankan Compose. Jika `package-lock.json` berubah, jalankan `podman exec iso-tik-fe-dev npm ci --legacy-peer-deps` lalu `podman restart iso-tik-fe-dev` agar volume dependensi mengikuti lockfile.

Lihat [prompt setup dari awal](../PROMPT-SETUP-ISO-TIK.md) untuk konfigurasi backend, frontend, SMTP, dan akun seed.

## Script NPM

- `npm run dev` — jalankan mode development
- `npm run build` — build produksi
- `npm run preview` — preview hasil build
- `npm run lint` — linting ESLint

## Struktur Folder Inti

- `src/pages` → halaman utama aplikasi
- `src/services` → API services + hooks React Query
- `src/routes` → route guard dan proteksi akses
- `src/components` → komponen UI dan komponen fitur
- `src/layout` → layout aplikasi
