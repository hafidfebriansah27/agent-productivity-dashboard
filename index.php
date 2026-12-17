<?php
require_once 'auth_check.php';
include 'db.php';

// Ambil parameter tanggal dan team dari URL (default 'ALL' untuk semua team)
$date_filter = isset($_GET['date']) ? $_GET['date'] : '2026-12-16';
$team_filter = isset($_GET['team']) ? $_GET['team'] : 'ALL';

// Target default per agent
$default_target = 175;

// Ambil daftar team yang tersedia dari tabel agents untuk dropdown filter
$teams_result = $conn->query("SELECT DISTINCT team FROM agents WHERE team IS NOT NULL AND team != '' ORDER BY team ASC");
$teams_list = [];
if ($teams_result && $teams_result->num_rows > 0) {
    while ($t = $teams_result->fetch_assoc()) {
        $teams_list[] = $t['team'];
    }
}
if ($team_filter !== 'ALL' && !in_array($team_filter, $teams_list) && !empty($team_filter)) {
    $teams_list[] = $team_filter;
}

// 1. Ambil data detail productivity (support filter ALL atau per Team)
if ($team_filter === 'ALL') {
    $stmt = $conn->prepare("
        SELECT 
            a.agent_id,
            a.agent_name,
            a.team,
            COALESCE(p.total_data, 0) AS total_productivity,
            COALESCE(p.success_data, 0) AS success,
            COALESCE(p.failed_data, 0) AS failed
        FROM agents a
        INNER JOIN productivity p ON a.agent_id = p.agent_id
        WHERE p.activity_date = ? AND a.status = 'Active'
        ORDER BY a.agent_name ASC
    ");
    $stmt->bind_param("s", $date_filter);
} else {
    $stmt = $conn->prepare("
        SELECT 
            a.agent_id,
            a.agent_name,
            a.team,
            COALESCE(p.total_data, 0) AS total_productivity,
            COALESCE(p.success_data, 0) AS success,
            COALESCE(p.failed_data, 0) AS failed
        FROM agents a
        INNER JOIN productivity p ON a.agent_id = p.agent_id
        WHERE p.activity_date = ? AND a.team = ? AND a.status = 'Active'
        ORDER BY a.agent_name ASC
    ");
    $stmt->bind_param("ss", $date_filter, $team_filter);
}
$stmt->execute();
$detail_result = $stmt->get_result();

$agents_data = [];
$total_agent = 0;
$total_prod = 0;
$total_success = 0;
$total_failed = 0;
$total_target = 0;

if ($detail_result && $detail_result->num_rows > 0) {
    while ($row = $detail_result->fetch_assoc()) {
        // Jika total_data di DB bernilai 0 tapi success/failed terisi, hitung otomatis
        $row_total = $row['total_productivity'] > 0 ? (int)$row['total_productivity'] : ((int)$row['success'] + (int)$row['failed']);
        $row_target = $default_target;
        $pencapaian = $row_target > 0 ? round(($row['success'] / $row_target) * 100, 2) : 0;

        $agents_data[] = [
            'agent_name' => $row['agent_name'],
            'team' => $row['team'],
            'target' => $row_target,
            'success' => (int)$row['success'],
            'failed' => (int)$row['failed'],
            'total_productivity' => $row_total,
            'pencapaian' => $pencapaian
        ];

        $total_agent++;
        $total_prod += $row_total;
        $total_success += (int)$row['success'];
        $total_failed += (int)$row['failed'];
        $total_target += $row_target;
    }
}
$stmt->close();

// Hitung Achievement % dan Success Rate %
$achievement = $total_target > 0 ? round(($total_prod / $total_target) * 100, 2) : 0;
$success_rate = $total_prod > 0 ? round(($total_success / $total_prod) * 100, 1) : 0;

// Siapkan data untuk Chart.js
$chart_labels = [];
$chart_success = [];
$chart_failed = [];
$chart_target = [];

foreach ($agents_data as $ag) {
    $chart_labels[] = $ag['agent_name'];
    $chart_success[] = $ag['success'];
    $chart_failed[] = $ag['failed'];
    $chart_target[] = $ag['target'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agent Productivity Dashboard</title>
    <!-- Tailwind CSS & FontAwesome Icons -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-slate-50 font-sans text-slate-800">

<div class="flex min-h-screen">

    <!-- SIDEBAR (Dipanggil dari folder includes) -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- MAIN CONTENT -->
    <main class="flex-1 p-8 overflow-y-auto">

        <!-- Top Bar: Header & Filters -->
        <header class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Productivity Dashboard</h1>
                <p class="text-sm text-slate-500 mt-1">Monitoring produktivitas dan pencapaian agent secara real-time</p>
            </div>
            
            <form method="GET" class="flex items-center gap-3 flex-wrap">
                <div class="flex items-center bg-white border border-slate-200 rounded-lg px-3 py-2 shadow-sm">
                    <i class="fa-regular fa-calendar text-slate-400 mr-2"></i>
                    <input type="date" name="date" value="<?= htmlspecialchars($date_filter) ?>" class="outline-none text-sm text-slate-700 bg-transparent">
                </div>

                <div class="flex items-center bg-white border border-slate-200 rounded-lg px-3 py-2 shadow-sm">
                    <select name="team" class="outline-none text-sm text-slate-700 bg-transparent pr-4">
                        <option value="ALL" <?= $team_filter === 'ALL' ? 'selected' : '' ?>>All Teams</option>
                        <?php foreach ($teams_list as $t_name): ?>
                            <option value="<?= htmlspecialchars($t_name) ?>" <?= $team_filter == $t_name ? 'selected' : '' ?>>
                                <?= htmlspecialchars($t_name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-medium text-sm px-4 py-2 rounded-lg shadow-sm transition">
                    Filter
                </button>

                <a href="export_report.php?date=<?= urlencode($date_filter) ?>&team=<?= urlencode($team_filter) ?>" class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium text-sm px-4 py-2 rounded-lg shadow-sm flex items-center gap-2 transition">
                    <i class="fa-solid fa-file-excel"></i>
                    <span>Export Excel</span>
                </a>
            </form>
        </header>

        <!-- KPI Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-5 mb-8">
            <!-- Card 1: Total Agent -->
            <div class="bg-white rounded-xl p-5 border-l-4 border-blue-600 shadow-sm flex flex-col justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">Total Agent Aktif</span>
                    <h2 class="text-3xl font-bold text-slate-900 mt-1"><?= $total_agent ?></h2>
                </div>
                <div class="flex items-center justify-between mt-4 text-xs text-slate-500">
                    <span><?= $team_filter === 'ALL' ? 'All Teams' : 'Team ' . htmlspecialchars($team_filter) ?></span>
                    <span class="text-emerald-500 font-semibold"><i class="fa-solid fa-circle-check"></i> Active</span>
                </div>
            </div>

            <!-- Card 2: Total Productivity -->
            <div class="bg-white rounded-xl p-5 border-l-4 border-cyan-500 shadow-sm flex flex-col justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">Total Productivity</span>
                    <h2 class="text-3xl font-bold text-slate-900 mt-1"><?= number_format($total_prod) ?></h2>
                </div>
                <div class="flex items-center justify-between mt-4 text-xs text-slate-500">
                    <span>Total task / data processed</span>
                    <span class="text-slate-400">Total</span>
                </div>
            </div>

            <!-- Card 3: Success Data -->
            <div class="bg-white rounded-xl p-5 border-l-4 border-emerald-500 shadow-sm flex flex-col justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">Success Data</span>
                    <h2 class="text-3xl font-bold text-slate-900 mt-1"><?= number_format($total_success) ?></h2>
                </div>
                <div class="flex items-center justify-between mt-4 text-xs text-emerald-600 font-medium">
                    <span><?= $success_rate ?>% Success Rate</span>
                    <i class="fa-solid fa-arrow-trend-up text-emerald-500"></i>
                </div>
            </div>

            <!-- Card 4: Achievement -->
            <div class="bg-white rounded-xl p-5 border-l-4 border-indigo-600 shadow-sm flex flex-col justify-between">
                <div>
                    <span class="text-xs font-semibold text-slate-400 tracking-wider uppercase">Achievement</span>
                    <h2 class="text-3xl font-bold text-slate-900 mt-1"><?= $achievement ?>%</h2>
                </div>
                <div class="flex items-center justify-between mt-4 text-xs text-indigo-600 font-medium">
                    <span>Target 100%</span>
                    <span class="bg-indigo-50 px-2 py-0.5 rounded"><?= $achievement >= 90 ? 'High Perf' : 'On Progress' ?></span>
                </div>
            </div>
        </div>

        <!-- Section: Chart -->
        <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100 mb-8">
            <div class="flex justify-between items-start mb-4 flex-wrap gap-2">
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Agent Productivity Performance</h3>
                    <p class="text-sm text-slate-400">Perbandingan Success, Failed, dan Target setiap agent</p>
                </div>
                <!-- Custom Legend -->
                <div class="flex items-center gap-4 text-xs font-semibold text-slate-600">
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-emerald-500"></span> Success</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-rose-500"></span> Failed</span>
                    <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-blue-600"></span> Target</span>
                </div>
            </div>
            
            <?php if (empty($agents_data)): ?>
                <div class="py-16 text-center text-slate-400 text-sm">
                    <i class="fa-regular fa-folder-open text-3xl mb-2 block"></i>
                    Belum ada data produktivitas untuk tanggal <strong><?= htmlspecialchars($date_filter) ?></strong>
                    <?= $team_filter === 'ALL' ? 'di semua team.' : 'dan team <strong>' . htmlspecialchars($team_filter) . '</strong>.' ?>
                </div>
            <?php else: ?>
                <div class="relative h-80">
                    <canvas id="productivityChart"></canvas>
                </div>
            <?php endif; ?>
        </div>

        <!-- Section: Detail Table -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-6 border-b border-slate-100">
                <h3 class="text-lg font-bold text-slate-900">
                    Detail Produktivitas Agent - <?= $team_filter === 'ALL' ? 'All Teams' : 'Team ' . htmlspecialchars($team_filter) ?>
                </h3>
                <p class="text-sm text-slate-400">Rincian performa per agent tanggal <?= date('d M Y', strtotime($date_filter)) ?></p>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-6 w-16">No</th>
                            <th class="py-3 px-6">Nama Agent</th>
                            <th class="py-3 px-6 text-right">Target</th>
                            <th class="py-3 px-6 text-right">Success</th>
                            <th class="py-3 px-6 text-right">Failed</th>
                            <th class="py-3 px-6 text-right">Total Productivity</th>
                            <th class="py-3 px-6 text-right">Pencapaian</th>
                            <th class="py-3 px-6 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        <?php if (empty($agents_data)): ?>
                            <tr>
                                <td colspan="8" class="py-8 text-center text-slate-400">Tidak ada data untuk ditampilkan.</td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $no = 1;
                            foreach ($agents_data as $row_data): 
                                $is_on_target = $row_data['pencapaian'] >= 80;
                                $status_badge = $is_on_target ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200';
                                $status_text = $is_on_target ? 'On Target' : 'Needs Improvement';
                            ?>
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="py-4 px-6 font-medium text-slate-400"><?= $no++ ?></td>
                                <td class="py-4 px-6 font-semibold text-slate-900">
                                    <?= htmlspecialchars($row_data['agent_name']) ?>
                                    <?php if ($team_filter === 'ALL'): ?>
                                        <span class="ml-2 text-[10px] font-medium px-1.5 py-0.5 rounded bg-slate-100 text-slate-500"><?= htmlspecialchars($row_data['team']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 text-right text-slate-600 font-medium"><?= number_format($row_data['target']) ?></td>
                                <td class="py-4 px-6 text-right text-emerald-600 font-semibold"><?= number_format($row_data['success']) ?></td>
                                <td class="py-4 px-6 text-right text-rose-500 font-medium"><?= number_format($row_data['failed']) ?></td>
                                <td class="py-4 px-6 text-right text-blue-600 font-semibold"><?= number_format($row_data['total_productivity']) ?></td>
                                <td class="py-4 px-6 text-right font-bold text-slate-800"><?= $row_data['pencapaian'] ?>%</td>
                                <td class="py-4 px-6 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold <?= $status_badge ?>">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                        <?= $status_text ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <!-- Total Summary Row -->
                            <tr class="bg-slate-50/70 font-bold border-t-2 border-slate-100">
                                <td class="py-4 px-6" colspan="2">Total (<?= count($agents_data) ?> Agents)</td>
                                <td class="py-4 px-6 text-right text-slate-700"><?= number_format($total_target) ?></td>
                                <td class="py-4 px-6 text-right text-emerald-600"><?= number_format($total_success) ?></td>
                                <td class="py-4 px-6 text-right text-rose-500"><?= number_format($total_failed) ?></td>
                                <td class="py-4 px-6 text-right text-blue-600"><?= number_format($total_prod) ?></td>
                                <td class="py-4 px-6 text-right text-slate-900"><?= $achievement ?>%</td>
                                <td class="py-4 px-6 text-center">
                                    <span class="bg-blue-50 text-blue-700 border border-blue-200 px-2.5 py-1 rounded-full text-xs font-semibold">
                                        <?= $achievement >= 90 ? 'Sangat Baik' : 'Baik' ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

</div>

<?php if (!empty($agents_data)): ?>
<!-- Chart.js Script -->
<script>
const ctx = document.getElementById('productivityChart').getContext('2d');

const labels = <?= json_encode($chart_labels) ?>;
const successData = <?= json_encode($chart_success) ?>;
const failedData = <?= json_encode($chart_failed) ?>;
const targetData = <?= json_encode($chart_target) ?>;

new Chart(ctx, {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [
            {
                label: 'Success',
                data: successData,
                backgroundColor: '#10b981',
                borderRadius: 4,
                barPercentage: 0.7,
                categoryPercentage: 0.5
            },
            {
                label: 'Failed',
                data: failedData,
                backgroundColor: '#f43f5e',
                borderRadius: 4,
                barPercentage: 0.7,
                categoryPercentage: 0.5
            },
            {
                label: 'Target',
                data: targetData,
                backgroundColor: '#2563eb',
                borderRadius: 4,
                barPercentage: 0.7,
                categoryPercentage: 0.5
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: '#0f172a',
                padding: 12,
                titleFont: { size: 13, weight: 'bold' },
                bodyFont: { size: 12 },
                cornerRadius: 8
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: '#f1f5f9'
                },
                ticks: {
                    font: { size: 11 },
                    color: '#94a3b8'
                }
            },
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    font: { size: 12, weight: '600' },
                    color: '#334155'
                }
            }
        }
    }
});
</script>
<?php endif; ?>

</body>
</html>