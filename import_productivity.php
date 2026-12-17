<?php
require_once 'auth_check.php';
require 'db.php';

$message = '';
$errors = [];$imported = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_FILES['csv_file'])) {

    $file =$_FILES['csv_file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {$errors[] = "File gagal diupload.";
    } elseif (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {$errors[] = "Gunakan file berformat CSV.";
    } else {

        $handle = fopen($file['tmp_name'], 'r');

        if (!$handle) {$errors[] = "File tidak dapat dibaca.";
        } else {

            // Deteksi pemisah CSV
            $firstLine = fgets($handle);
            $delimiter = substr_count($firstLine, ';') >
                         substr_count($firstLine, ',') ? ';' : ',';

            rewind($handle);

            $header = fgetcsv($handle, 0,$delimiter);

            // Bersihkan nama kolom dan BOM
            $header = array_map(function($value) {
                return trim(preg_replace('/^\xEF\xBB\xBF/', '', $value));
            }, $header ?: []);

            $required = [
                'agent_name',
                'activity_date',
                'total_data',
                'success_data',
                'failed_data'
            ];

            if ($header !== $required) {$errors[] = "Format header CSV tidak sesuai.";
            } else {

                $agentQuery = mysqli_prepare($conn,
                    "SELECT agent_id FROM agents
                     WHERE agent_name = ? AND status = 'Active'"
                );

                $insertQuery = mysqli_prepare($conn,
                    "INSERT INTO productivity
                    (agent_id, activity_date, total_data,
                     success_data, failed_data)
                    VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                    total_data = VALUES(total_data),
                    success_data = VALUES(success_data),
                    failed_data = VALUES(failed_data)"
                );

                mysqli_begin_transaction($conn);

                try {

                    $rowNumber = 1;

                    while (($row = fgetcsv($handle, 0,$delimiter)) !== false) {

                        $rowNumber++;

                        if (count($row) !== 5) {
                            throw new Exception(
                                "Format baris $rowNumber tidak valid."
                            );
                        }

                        [$name,$date, $total,$success, $failed] =$row;

                        $name = trim($name);
                        $date = trim($date);

                        // Validasi tanggal
                        $dateObj = DateTime::createFromFormat('!Y-m-d',$date);

                        if (!$dateObj ||
                            $dateObj->format('Y-m-d') !==$date) {
                            throw new Exception(
                                "Tanggal pada baris $rowNumber tidak valid."
                            );
                        }

                        // Validasi angka
                        $numbers = [$total, $success,$failed];

                        foreach ($numbers as$number) {
                            if (!ctype_digit(trim((string)$number))) {
                                throw new Exception(
                                    "Data angka pada baris $rowNumber tidak valid."
                                );
                            }
                        }

                        $total = (int)$total;
                        $success = (int)$success;
                        $failed = (int)$failed;

                        if ($name === '' || $total !== $success + $failed) {
                            throw new Exception(
                                "Nama agent kosong atau total tidak sama dengan success + failed pada baris $rowNumber."
                            );
                        }

                        // Cari ID agent
                        mysqli_stmt_bind_param(
                            $agentQuery, "s", $name
                        );

                        mysqli_stmt_execute($agentQuery);

                        $result = mysqli_stmt_get_result($agentQuery);
                        $agent = mysqli_fetch_assoc($result);

                        if (!$agent) {
                            throw new Exception(
                                "Agent $name tidak ditemukan atau tidak aktif."
                            );
                        }

                        $agentId = (int)$agent['agent_id'];

                        // Insert atau update produktivitas
                        mysqli_stmt_bind_param(
                            $insertQuery,
                            "isiii",
                            $agentId,
                            $date,$total,
                            $success,$failed
                        );

                        if (!mysqli_stmt_execute($insertQuery)) {
                            throw new Exception(
                                "Gagal menyimpan data baris $rowNumber."
                            );
                        }

                        $imported++;
                    }

                    if ($imported === 0) {
                        throw new Exception("File tidak memiliki data.");
                    }

                    mysqli_commit($conn);

                    $message = "$imported baris berhasil diproses!";

                } catch (Exception $e) {

                    mysqli_rollback($conn);$imported = 0;
                    $errors[] =$e->getMessage();

                }

                mysqli_stmt_close($agentQuery);
                mysqli_stmt_close($insertQuery);
            }

            fclose($handle);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Productivity Data - Agent Analytics</title>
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
                <h1 class="text-2xl font-bold text-slate-900">Import Productivity Data</h1>
                <p class="text-sm text-slate-500 mt-1">Upload data produktivitas agent ke database MySQL melalui file CSV</p>
            </div>
        </header>

        <div class="max-w-3xl">

            <!-- Alert Success -->
            <?php if ($message): ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-5 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <!-- Alert Errors -->
            <?php foreach ($errors as$error): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-xl mb-5 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endforeach; ?>

            <!-- Upload Panel -->
            <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100 mb-6">
                <form method="POST" enctype="multipart/form-data">

                    <div class="border-2 border-dashed border-blue-200 bg-blue-50/50 rounded-xl p-8 text-center mb-5">
                        <i class="fa-solid fa-cloud-arrow-up text-4xl text-blue-500 mb-3"></i>
                        <h3 class="text-base font-bold text-slate-800">Upload File CSV</h3>
                        <p class="text-sm text-slate-500 mt-1 mb-4">Pilih file <code>productivity.csv</code> dari komputer kamu.</p>

                        <input type="file"
                               name="csv_file"
                               accept=".csv"
                               required
                               class="block w-full max-w-xs mx-auto text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-blue-600 file:text-white hover:file:bg-blue-700 cursor-pointer">
                    </div>

                    <div class="flex items