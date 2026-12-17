# 📊 Agent Productivity Dashboard

Web-based productivity monitoring & reporting dashboard built with **PHP**, **MySQL**, **Tailwind CSS**, and **Chart.js**. Features real-time KPI visualization, automated CSV import with database transactions, and Excel/CSV export.

---

## ✨ Fitur Utama
- **Productivity Dashboard:** Visualisasi KPI secara real-time (Total Agent Aktif, Total Productivity, Success Data, dan Achievement).
- **Grafik Interaktif:** Perbandingan Success, Failed, dan Target setiap agent menggunakan Chart.js.
- **Filter Data:** Filter performa berdasarkan tanggal dan tim.
- **Master Data Agent:** Pengelolaan data agent (`agents.php`).
- **Import Productivity Data:** Import data produktivitas secara otomatis melalui file CSV (`import_productivity.php`).
- **Productivity Report:** Laporan rincian performa per agent (`report.php`).
- **Export Data:** Ekspor data dan laporan ke format Excel/CSV (`export.php` & `export_report.php`).
- **Autentikasi:** Sistem login dan logout untuk keamanan akses (`login.php`, `logout.php`, `auth_check.php`).

---

## 🛠️ Teknologi yang Digunakan
- **Backend:** PHP
- **Database:** MySQL (`database.sql`)
- **Frontend:** Tailwind CSS, Chart.js

---

## 🚀 Cara Instalasi di Localhost (XAMPP)
1. Clone atau download repository ini:
   ```bash
   git clone [https://github.com/hafidfebriansah27/agent-productivity-dashboard.git](https://github.com/hafidfebriansah27/agent-productivity-dashboard.git)
