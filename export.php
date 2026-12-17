<?php
require_once 'auth_check.php';
require 'db.php';

$from = date('Y-m-01');
$to = date('Y-m-t');

// Ambil daftar team untuk dropdown
$teamQuery = mysqli_query($conn, "SELECT DISTINCT team FROM agents WHERE team IS NOT NULL AND team != '' ORDER BY team ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Data - Agent Analytics</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 font-sans text-slate-800">

<div class="flex min-h-screen">

    <?php include 'includes/sidebar.php'; ?>

    <main class="flex-1 p-8 overflow-y-auto">
        <header class="mb-6">
            <h1 class="text-2xl font-bold text-slate-900">Export Data</h1>
            <p class="text-sm text-slate-500 mt-1">Pilih periode tanggal dan team sebelum mengunduh laporan ke Excel (CSV)</p>
        </header>

        <div class="max-w-xl bg-white rounded-xl p-6 shadow-sm border border-slate-100">
            <form method="GET" action="export_report.php" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Mulai</label>
                    <input type="date" name="from" value="<?= $from ?>" required
                           class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg text-sm outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Tanggal Akhir</label>
                    <input type="date" name="to" value="<?= $to ?>" required
                           class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg text-sm outline-none focus:border-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Team</label>
                    <select name="team" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg text-sm outline-none bg-white focus:border-blue-500">
                        <option value="">Semua Team</option>
                        <?php while ($t = mysqli_fetch_assoc($teamQuery)): ?>
                            <option value="<?= htmlspecialchars($t['team']) ?>"><?= htmlspecialchars($t['team']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="pt-2">
                    <button type="submit"
                            class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-sm px-5 py-2.5 rounded-lg shadow-sm flex items-center justify-center gap-2 transition">
                        <i class="fa-solid fa-file-excel"></i>
                        <span>Download Laporan (CSV)</span>
                    </button>
                </div>
            </form>
        </div>
    </main>

</div>
</body>
</html>