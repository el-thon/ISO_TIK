# Prompt setup ISO TIK dari awal

Salin prompt berikut ke sesi asisten yang mempunyai akses ke workspace ISO TIK.

---

Bantu saya menyiapkan ISO TIK di Windows PowerShell menggunakan Podman dan Compose. Jalankan langkahnya, tampilkan command penting dan hasil verifikasinya, lalu laporkan jika Windows meminta restart atau ada akses yang perlu saya berikan. Proyek memakai Laravel dan PostgreSQL di `iso-tik-be`, serta React dan Vite di `ISO-TIK-FE-v2`. Jalankan frontend dengan hot reload.

## 1. Periksa prasyarat dan kondisi awal

- Dari root proyek, jalankan `git status --short --branch`, `podman --version`, `podman compose version`, `wsl --status`, dan `podman machine list`. Periksa container dan port yang sudah aktif sebelum membuat yang baru.
- Di Windows, jika Podman atau provider Compose belum tersedia, instal dengan `winget install --id RedHat.Podman --exact` dan `winget install --id Docker.DockerCompose --exact`. Jika WSL belum aktif, gunakan `wsl.exe --install --no-distribution`. Jika diminta restart, berhenti pada titik itu agar saya bisa menyimpan pekerjaan dan restart sendiri.
- Jika belum ada Podman Machine, jalankan `podman machine init --now`. Jika sudah ada tetapi berhenti, jalankan `podman machine start`. Bila terminal lama belum melihat instalasi baru, buka terminal baru.

## 2. Siapkan `.env` tanpa menimpa konfigurasi yang sudah ada

- Untuk backend baru, salin `iso-tik-be/.env.example` ke `iso-tik-be/.env`. Untuk frontend baru, salin `ISO-TIK-FE-v2/.env.example` ke `ISO-TIK-FE-v2/.env`. Jika file sudah ada, cek struktur dan pertahankan nilai pengguna.
- Buat `APP_KEY` Laravel jika kosong. Di PowerShell, dari root proyek, blok berikut menghasilkan kunci base64 32 byte tanpa mencetaknya:

  ```powershell
  $envPath = Join-Path (Get-Location) 'iso-tik-be/.env'
  $envText = [IO.File]::ReadAllText($envPath)
  if ($envText -match '(?m)^APP_KEY=[\t ]*\r?$') {
    $keyBytes = New-Object byte[] 32
    $rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($keyBytes) } finally { $rng.Dispose() }
    $envText = $envText -replace '(?m)^APP_KEY=[\t ]*(?=\r?$)', ('APP_KEY=base64:' + [Convert]::ToBase64String($keyBytes))
    [IO.File]::WriteAllText($envPath, $envText, [Text.UTF8Encoding]::new($false))
  }
  ```

- Backend lokal memakai `APP_ENV=local`, `APP_URL=http://localhost:8080`, `DB_CONNECTION=pgsql`, `DB_HOST=postgres`, `DB_PORT=5432`, `DB_DATABASE=iso_tik_be_db`, dan `DB_USERNAME=iso_tik_be_user`. `DB_PASSWORD` harus sama dengan `POSTGRES_PASSWORD` di Compose. Jika mengganti kredensial pada database yang sudah ada, ingat bahwa nilai inisialisasi image PostgreSQL hanya berlaku saat volume dibuat pertama kali. Host Windows menggunakan port `5433` untuk koneksi langsung ke PostgreSQL.
- Gunakan `FRONTEND_URL=http://localhost:5173` dan `CORS_ALLOWED_ORIGINS=http://localhost:5173,http://127.0.0.1:5173`. Untuk file, sesi, queue, dan cache lokal, gunakan `FILESYSTEM_DISK=public`, `SESSION_DRIVER=file`, `QUEUE_CONNECTION=sync`, dan `CACHE_STORE=array` sesuai template.
- Frontend memakai `VITE_API_BASE_URL=/api/v1` dan `VITE_STORAGE_BASE_URL=http://localhost:8080`. Di Compose, `VITE_PROXY_TARGET=http://app:8080` mengarahkan proxy Vite ke Laravel, dan `VITE_USE_POLLING=true` membantu hot reload pada mount Windows/WSL. Jika Vite dijalankan langsung di host, gunakan `VITE_PROXY_TARGET=http://localhost:8080`. `VITE_ACCESS_TOKEN_KEY`, `VITE_REFRESH_TOKEN_KEY`, `VITE_REMEMBER_KEY`, dan `VITE_REMEMBER_USERNAME_KEY` hanya nama key penyimpanan browser.
- Gunakan `MAIL_MAILER=log` untuk pengujian awal. Jika akan menguji pengiriman Gmail, gunakan `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtps`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=465`, `MAIL_USERNAME` berisi alamat akun pengirim, `MAIL_PASSWORD` berisi App Password Google tanpa spasi, `MAIL_FROM_ADDRESS="${MAIL_USERNAME}"`, dan `MAIL_FROM_NAME="ISO TIK"`. Minta saya memasukkan App Password langsung di `.env`. Jangan menyalin isi `.env` ke jawaban, log, dokumen, atau commit. Konfirmasi dengan saya sebelum mengirim email uji.

## 3. Jalankan container

- Untuk instalasi baru, jalankan dari root proyek:

  ```powershell
  podman build -t localhost/iso-tik-be-app:local -f iso-tik-be/Containerfile iso-tik-be
  podman build -t iso-tik-fe:dev -f ISO-TIK-FE-v2/Dockerfile.dev ISO-TIK-FE-v2
  podman compose up -d --no-build
  ```

- Jika hanya ingin menjalankan backend lebih dulu, gunakan `podman compose -f iso-tik-be/docker-compose.yml up -d --no-build` setelah membangun image backend. Setelah backend siap, bangun image Vite dan jalankan `podman compose -f ISO-TIK-FE-v2/docker-compose.dev.yml up -d --no-build`. Compose frontend terpisah memakai jaringan `iso-tik-be_default` secara bawaan.
- Kalau masih ada container frontend lama bernama `iso-tik-fe-prod` yang memakai port `5173`, cek bahwa container itu memang frontend ISO TIK, lalu hentikan dan hapus container tersebut. Pertahankan container Laravel, PostgreSQL, dan volume data yang sudah aktif. Hindari `down -v` atau reset database saat migrasi setup lokal ini.
- Startup backend menjalankan Composer, migration, dan seeder. Tunggu sampai Laravel siap. Jalankan `podman exec iso-tik-be-app php artisan migrate:status` dan `podman exec iso-tik-be-app php artisan storage:link` jika link penyimpanan belum ada. PHP dan Composer ada di container backend.

## 4. Verifikasi dan siapkan akun bila diperlukan

- Jalankan `Invoke-RestMethod -Uri 'http://localhost:8080/api/v1/health'` dan pastikan status aplikasi serta database `ok`.
- Buka `http://localhost:5173/login`. Pastikan Vite menyajikan frontend, dan `http://localhost:5173/api/v1/health` meneruskan permintaan ke Laravel. Uji hot reload dengan menyentuh file JSX tanpa mengubah isinya atau dengan edit sementara yang dikembalikan setelah pengujian. Pantau log Vite untuk pembaruan HMR.
- Untuk akun yang bisa menerima OTP, sesuaikan dua alamat langsung di `iso-tik-be/database/seeders/Auth/ProductionUserSeeder.php`. Alamat `.test` dipakai untuk contoh lokal. Isi `PRODUCTION_ADMIN_PASSWORD` dan `PRODUCTION_PRODUCT_OWNER_PASSWORD` sendiri di `.env`, aktifkan `SEED_PRODUCTION_ADMIN=true` serta `SEED_PRODUCTION_PRODUCT_OWNER=true`, dan gunakan `SEED_DEMO_DATA=false` bila tidak menginginkan akun demo tambahan. Password perlu minimal 12 karakter dengan huruf besar, huruf kecil, angka, dan simbol, serta maksimal 72 byte. Jalankan seeder akun terpisah bila diminta:

  ```powershell
  podman exec iso-tik-be-app php artisan db:seed --class='Database\Seeders\Auth\ProductionUserSeeder' --force
  ```

- Sebutkan alamat yang siap dibuka, apakah hot reload dan health check berhasil, serta langkah manual yang masih diperlukan. Verifikasi bahwa kedua `.env` tetap diabaikan Git.
