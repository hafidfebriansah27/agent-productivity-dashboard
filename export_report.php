
<?php
require_once 'auth_check.php';
// ...kode kamu selanjutnya...
require 'db.php';

// Mengambil filter
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-t');
$team = $_GET['team'] ?? '';

// Validasi tanggal
$d1 = DateTime::createFromFormat('!Y-m-d', $from);
$d2 = DateTime::createFromFormat('!Y-m-d', $to);

if (!$d1 || $d1->format('Y-m-d') !== $from ||
    !$d2 || $d2->format('Y-m-d') !== $to ||
    $from > $to) {
    die("Periode tanggal tidak valid.");
}

// Query laporan
$sql = "
SELECT
    a.agent_name,
    a.team,
    COALESCE(p.active_days, 0) AS active_days,
    COALESCE(p.total_data, 0) AS total_data,
    COALESCE(p.success_data, 0) AS success_data,
    COALESCE(p.failed_data, 0) AS failed_data,
    COALESCE(t.target_data, 0) AS target_data
FROM agents a

LEFT JOIN (
    SELECT agent_id,
        COUNT(DISTINCT activity_date) AS active_days,
        SUM(total_data) AS total_data,
        SUM(success_data) AS success_data,
        SUM(failed_data) AS failed_data
    FROM productivity
    WHERE activity_date BETWEEN ? AND ?
    GROUP BY agent_id
) p ON a.agent_id = p.agent_id

LEFT JOIN (
    SELECT agent_id, SUM(target_data) AS target_data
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
    $stmt, "ssssss",
    $from, $to, $from, $to, $team, $team
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// Header download CSV
$filename = "Productivity_Report_" . $from . "_to_" . $to . ".csv";

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Membuka output file
$output = fopen('php://output', 'w');

// BOM agar karakter Indonesia terbaca Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header kolom
fputcsv($output, [
    'Rank',
    'Agent Name',
    'Team',
    'Active Days',
    'Total Data',
    'Success Data',
    'Failed Data',
    'Target Data',
    'Achievement (%)'
], ';');

// Isi laporan
$rank = 1;

while ($row = mysqli_fetch_assoc($result)) {

    $target = (int)$row['target_data'];
    $total = (int)$row['total_data'];

    $achievement = $target > 0
        ? ($total / $target) * 100 : 0;

    fputcsv($output, [
        $rank,
        $row['agent_name'],
        $row['team'],
        $row['active_days'],
        $row['total_data'],
        $row['success_data'],
        $row['failed_data'],
        $row['target_data'],
        number_format($achievement, 2, '.', '')
    ], ';');

    $rank++;
}

fclose($output);
exit;
?>
