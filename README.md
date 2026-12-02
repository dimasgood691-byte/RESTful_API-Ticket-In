# Concert & Event Ticketing REST API (PHP Native)

Backend REST API berbasis **PHP Native** dan **MySQL (PDO)** untuk mendukung ekosistem **2 aplikasi mobile**:
1. **Buyer App (Aplikasi Pembeli):** Menjelajahi katalog konser/event (mode *browse-first* sebelum register/login), melakukan pemesanan & pembayaran tiket, serta melihat e-ticket / QR token.
2. **Scanner App (Aplikasi Petugas Pintu / Gate Staff):** Login petugas, memilih event & pintu masuk (*gate*), serta memindai QR code tiket secara *real-time* untuk mencegah *double scan*.

---

## Struktur Folder

```text
api/
├── config/
│   └── database.php          # Koneksi PDO ($db), konfigurasi host/port/DB, & header dasar
├── helpers/
│   ├── response.php          # Standar format JSON response & pembacaan JSON body
│   ├── validator.php         # Validasi input (email, telepon, angka positif, field wajib)
│   └── auth.php              # Pembuatan & verifikasi Bearer token (tabel user_tokens)
├── middleware/
│   ├── cors.php              # Pengaturan CORS & preflight request (OPTIONS)
│   └── auth_middleware.php   # Guard autentikasi untuk endpoint yang wajib login
├── endpoints/
│   ├── auth/
│   │   ├── register.php      # Registrasi akun pembeli baru
│   │   └── login.php         # Login & penerbitan Bearer token
│   ├── events/
│   │   ├── index.php         # Daftar event konser (akses publik / guest)
│   │   └── show.php          # Detail event & kategori tiket (ticket_types)
│   ├── orders/
│   │   ├── checkout.php      # Pembuatan order & pengurangan kuota tiket
│   │   └── pay.php           # Konfirmasi pembayaran & penerbitan tiket satuan
│   ├── tickets/
│   │   └── my_tickets.php    # Daftar e-ticket milik user yang login
│   └── scanner/
│       ├── assignments.php   # Daftar penugasan event & gate untuk petugas
│       └── scan.php          # Validasi QR token, cegah double scan, & catat check_in_logs
└──index.html
└── README.md