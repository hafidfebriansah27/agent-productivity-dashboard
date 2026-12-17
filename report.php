<?php
require_once 'auth_check.php';
require 'db.php';

// Filter laporan
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-t');
$team = $_GET['team'] ?? '';

// Validasi tanggal
$validFrom = DateTime::createFromFormat('!Y-m-d', $from);
$validTo = DateTime::createFromFormat('!Y-m-d', $to);

if (!$validFrom || $validFrom->format('Y-m-d') !== $from ||
    !$validTo || $validTo->format('Y-m-d') !== $to ||
    $from > $to) {
    die("Periode tanggal tidak valid.");
}

// Ambil daftar team
$teamQuery = mysqli_query($conn,
    "SELECT DISTINCT team FROM agents WHERE team IS NOT NULL AND team != '' ORDER BY team"
);

// Query laporan produktivitas
$sql = "
SELECT
    a.agent_id,
    a.agent_name,
    a.team,
    COALESCE(p.total_data, 0) AS total_data,
    COALESCE(p.success_data, 0) AS success_data,
    COALESCE(p.failed_data, 0) AS failed_data,
    COALESCE(p.active_days, 0) AS active_days,
    COALESCE(t.target_data, 0) AS target_data
FROM agents a

LEFT JOIN (
    SELECT
        agent_id,
        SUM(total_data) AS total_data,
        SUM(success_data) AS success_data,
        SUM(failed_data) AS failed_data,
        COUNT(DISTINCT activity_date) AS active_days
    FROM productivity
    WHERE activity_date BETWEEN ? AND ?
    GROUP BY agent_id
) p ON a.agent_id = p.agent_id

LEFT JOIN (
    SELECT
        agent_id,
        SUM(target_data) AS target_data
    FROM daily_targets
    WHERE target_date BETWEEN ? AND ?
    GROUP BY agent_id
) t ON a.agent_id = t.agent_id

WHERE a.status = 'Active'
AND (? = '' OR a.team = ?)

ORDER BY total_data DESC
";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param(
    $stmt,
    "ssssss",
    $from, $to,
    $from, $to,
    $team, $team
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$rows = [];

$totalData = 0;
$totalSuccess = 0;
$totalFailed = 0;
$totalTarget = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row;

    $totalData += (int)$row['total_data'];
    $totalSuccess += (int)$row['success_data'];
    $totalFailed += (int)$row['failed_data'];
    $totalTarget += (int)$row['target_data'];
}

$achievement = $totalTarget > 0
    ? ($totalData / $totalTarget) * 100 : 0;

function formatNumber($number) {
    return number_format((float)$number, 0, ',', '.');
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Productivity Report - Agent Analytics</title>
    <!-- Tailwind CSS & FontAwesome Icons -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-50 font-sans text-slate-800">

<div class="flex min-h-screen">

    <!-- SIDEBAR (Dipanggil dari folder includes) -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="flex-1 p-8 overflow-y-auto">

        <!-- Header -->
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Monthly Productivity Report</h1>
                <p class="text-sm text-slate-500 mt-1">Laporan produktivitas agent berdasarkan periode dan team</p>
            </div>
        </header>

        <!-- Filter Panel -->
        <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100 mb-6">
            <h3 class="text-sm font-bold text-slate-700 uppercase tracking-wider mb-4">Filter Laporan</h3>

            <form method="GET" class="flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Tanggal Mulai</label>
                    <input type="date" name="from" value="<?= e($from) ?>" required
                           class="px-3.5 py-2 border border-slate-200 rounded-lg text-sm outline-none focus:border-blue-500 bg-white">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Tanggal Akhir</label>
                    <input type="date" name="to" value="<?= e($to) ?>" required
                           class="px-3.5 py-2 border border-slate-200 rounded-lg text-sm outline-none focus:border-blue-500 bg-white">
                </div>

                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">Team</label>
                    <select name="team"
                            class="px-3.5 py-2 border border-slate-200 rounded-lg text-sm outline-none focus:border-blue-500 bg-white pr-8">
                        <option value="">Semua Team</option>
                        <?php while ($t = mysqli_fetch_assoc($teamQuery)): ?>
                            <option value="<?= e($t['team']) ?>" <?= $team === $t['team'] ? 'selected' : '' ?>>
                                <?= e($t['team']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <button type="submit"
                        class="bg-blue-600 hover:bg-blue-700 text-white font-medium text-sm px-5 py-2 rounded-lg shadow-sm transition">
                    <i class="fa-solid fa-filter mr-1"></i> Tampilkan
                </button>

                <a href="export_report.php?from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>&team=<?= urlencode($team) ?>"
                   class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-sm px-5 py-2 rounded-lg shadow-sm flex items-center gap-2 transition">
                    <i class="fa-solid fa-file-excel"></i>
                    <span>Export Excel (CSV)</span>
                </a>
            </form>
        </div>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-6">
            <div class="bg-white rounded-xl p-5 border-l-4 border-cyan-500 shadow-sm">
                <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">Total Productivity</span>
                <h2 class="text-3xl font-bold text-slate-900 mt-1"><?= formatNumber($totalData) ?></h2>
            </div>

            <div class="bg-white rounded-xl p-5 border-l-4 border-emerald-500 shadow-sm">
                <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">Success Data</span>
                <h2 class="text-3xl font-bold text-slate-900 mt-1"><?= formatNumber($totalSuccess) ?></h2>
            </div>

            <div class="bg-white rounded-xl p-5 border-l-4 border-rose-500 shadow-sm">
                <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">Failed Data</span>
                <h2 class="text-3xl font-bold text-slate-900 mt-1"><?= formatNumber($totalFailed) ?></h2>
            </div>

            <div class="bg-white rounded-xl p-5 border-l-4 border-indigo-600 shadow-sm">
                <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">Achievement</span>
                <h2 class="text-3xl font-bold text-slate-900 mt-1"><?= number_format($achievement, 2) ?>%</h2>
            </div>
        </div>

        <!-- Table Panel: Summary -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-6 border-b border-slate-100">
                <h3 class="text-lg font-bold text-slate-900">Agent Productivity Summary</h3>
                <p class="text-sm text-slate-400 mt-0.5">
                    Periode: <strong class="text-slate-600"><?= e($from) ?></strong> sampai <strong class="text-slate-600"><?= e($to) ?></strong>
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-6 w-20">Rank</th>
                            <th class="py-3 px-6">Agent Name</th>
                            <th class="py-3 px-6">Team</th>
                            <th class="py-3 px-6 text-right">Active Days</th>
                            <th class="py-3 px-6 text-right">Total Data</th>
                            <th class="py-3 px-6 text-right">Success</th>
                            <th class="py-3 px-6 text-right">Failed</th>
                            <th class="py-3 px-6 text-right">Target</th>
                            <th class="py-3 px-6 text-right">Achievement</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                    <?php if (count($rows) > 0): ?>
                        <?php foreach ($rows as $i => $r): ?>
                            <?php
                            $ach = $r['target_data'] > 0
                                ? ($r['total_data'] / $r['target_data']) * 100
                                : 0;
                            ?>
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="py-4 px-6 font-bold text-slate-400">#<?= $i + 1 ?></td>
                                <td class="py-4 px-6 font-semibold text-slate-900"><?= e($r['agent_name']) ?></td>
                                <td class="py-4 px-6">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-xs font-medium">
                                        <?= e($r['team']) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right text-slate-600"><?= formatNumber($r['active_days']) ?></td>
                                <td class="py-4 px-6 text-right text-blue-600 font-semibold"><?= formatNumber($r['total_data']) ?></td>
                                <td class="py-4 px-6 text-right text-emerald-600 font-semibold"><?= formatNumber($r['success_data']) ?></td>
                                <td class="py-4 px-6 text-right text-rose-500 font-medium"><?= formatNumber($r['failed_data']) ?></td>
                                <td class="py-4 px-6 text-right text-slate-600"><?= formatNumber($r['target_data']) ?></td>
                                <td class="py-4 px-6 text-right font-bold text-slate-800"><?= number_format($ach, 2) ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-400">
                                <i class="fa-regular fa-folder-open text-2xl mb-2 block"></i>
                                Belum ada data laporan untuk periode ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

</body>
</html>