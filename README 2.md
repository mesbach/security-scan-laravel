# Laravel Project RAG Analyzer (Local, Private, Fast)

AI yang bisa **membaca 1 project Laravel** dan menjawab pertanyaan/analisa berbasis konteks kode,
menggunakan **Ollama + LangChain + Chroma**. Cocok buat audit cepat, cari alur fitur, atau memberi saran refactor.

## Fitur
- Index file penting: `.php`, `.blade.php`, `composer.json`, config, route, migration, dsb.
- **RAG**: pertanyaan akan di-*grounding* dengan cuplikan kode paling relevan.
- Ambil **route** otomatis via `php artisan route:list --json` (opsional).
- Baca **hasil static analysis** (PHPStan/Psalm) jika tersedia.
- Lokal & privat (tidak kirim kode ke cloud bila pakai Ollama).

---

## 1) Persiapan
1. Install **Ollama**: https://ollama.com (pastikan sudah berjalan di `http://localhost:11434`).
2. Pull model:
   ```bash
   ollama pull llama3.1
   ollama pull mxbai-embed-large
   # atau:
   # ollama pull nomic-embed-text
   ```
3. Buat virtualenv & install deps:
   ```bash
   python -m venv .venv
   source .venv/bin/activate  # Windows: .venv\Scripts\activate
   pip install -r requirements.txt
   ```

## 2) Konfigurasi
- Duplikat `.env.example` menjadi `.env`, lalu set `PROJECT_DIR` ke folder Laravel kamu.
- Atur `INCLUDE_GLOBS`, `EXCLUDE_DIRS`, `CHUNK_SIZE`, dll sesuai kebutuhan.

## 3) Ingest / Index Project
Jalankan:
```bash
python ingest.py --fresh
```
Opsi:
- `--fresh` : reset Chroma index.
- `--routes` : ambil daftar route dari artisan.
- `--phpstan path/to/phpstan.neon` : baca report PHPStan (jika ada).

Contoh lengkap:
```bash
python ingest.py --fresh --routes --project ~/code/my-laravel-app
```

## 4) Tanya Jawab (RAG)
```bash
python app.py "Di mana middleware auth diterapkan?"
```

Mode interaktif:
```bash
python app.py
```

## 5) Contoh Pertanyaan
- "Jelaskan alur autentikasi (login -> middleware -> controller) di project ini."
- "Controller yang mengakses model `User`?"
- "Ada kemungkinan N+1 query di controller mana saja?"
- "Endpoint yang memakai policy `PostPolicy@update`?"
- "Beri saran refactor untuk controller X agar lebih modular."

## 6) Tips
- Untuk proyek besar, naikkan `CHUNK_SIZE` (1200) dan kecilkan `TOP_K` (6) bila jawaban melebar.
- Masukkan hasil `php artisan route:list --json` sebagai dokumen tambahan meningkatkan kualitas jawaban.
- Simpan report PHPStan/Psalm ke `data/` agar ikut terindeks.

## 7) Catatan
- Folder `vendor`, `storage` dikecualikan default.
- Kamu bisa ganti backend ke **OpenAI** dengan mengisi `OPENAI_API_KEY` dan menyesuaikan kode (sudah disiapkan).

---
Lisensi: MIT
