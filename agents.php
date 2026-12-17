<?php
require_once 'auth_check.php';
require 'db.php';

$message = '';
$editAgent = null;

// PROSES TAMBAH AGENT
if (isset($_POST['add_agent'])) {
    $name = trim($_POST['agent_name']);
    $team = trim($_POST['team']);

    if ($name !== '' && $team !== '') {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO agents (agent_name, team, status)
             VALUES (?, ?, 'Active')"
        );

        mysqli_stmt_bind_param($stmt, "ss", $name, $team);

        if (mysqli_stmt_execute($stmt)) {
            $message = "Agent berhasil ditambahkan!";
        } else {
            $message = "Gagal menambahkan agent.";
        }
    } else {
        $message = "Nama dan team wajib diisi.";
    }
}

// PROSES EDIT AGENT
if (isset($_POST['update_agent'])) {
    $id = (int)$_POST['agent_id'];
    $name = trim($_POST['agent_name']);
    $team = trim($_POST['team']);

    if ($id > 0 && $name !== '' && $team !== '') {
        $stmt = mysqli_prepare($conn,
            "UPDATE agents
             SET agent_name = ?, team = ?
             WHERE agent_id = ?"
        );

        mysqli_stmt_bind_param($stmt, "ssi", $name, $team, $id);

        if (mysqli_stmt_execute($stmt)) {
            $message = "Data agent berhasil diperbarui!";
        } else {
            $message = "Gagal memperbarui data.";
        }
    }
}

// PROSES UBAH STATUS AGENT
if (isset($_POST['toggle_status'])) {
    $id = (int)$_POST['agent_id'];

    $stmt = mysqli_prepare($conn,
        "UPDATE agents
         SET status = CASE
             WHEN status = 'Active' THEN 'Inactive'
             ELSE 'Active'
         END
         WHERE agent_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $message = "Status agent berhasil diperbarui!";
}

// AMBIL DATA UNTUK FORM EDIT
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];

    $stmt = mysqli_prepare($conn,
        "SELECT * FROM agents WHERE agent_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editAgent = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );
}

// PENCARIAN AGENT
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $keyword = "%$search%";

    $stmt = mysqli_prepare($conn,
        "SELECT * FROM agents
         WHERE agent_name LIKE ? OR team LIKE ?
         ORDER BY agent_id DESC"
    );

    mysqli_stmt_bind_param($stmt, "ss", $keyword, $keyword);
    mysqli_stmt_execute($stmt);
    $agents = mysqli_stmt_get_result($stmt);

} else {
    $agents = mysqli_query($conn,
        "SELECT * FROM agents ORDER BY agent_id DESC"
    );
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
    <title>Master Data Agent - Agent Analytics</title>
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
                <h1 class="text-2xl font-bold text-slate-900">Master Data Agent</h1>
                <p class="text-sm text-slate-500 mt-1">Pengelolaan database agent dan team</p>
            </div>
        </header>

        <!-- Alert Message -->
        <?php if ($message !== ''): ?>
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-xl mb-6 text-sm flex items-center gap-2">
                <i class="fa-solid fa-circle-check"></i>
                <span><?= e($message) ?></span>
            </div>
        <?php endif; ?>

        <!-- Form Panel: Tambah / Edit Agent -->
        <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100 mb-6">
            <h3 class="text-lg font-bold text-slate-900 mb-4">
                <?= $editAgent ? 'Edit Data Agent' : 'Tambah Agent Baru' ?>
            </h3>

            <form method="POST">
                <?php if ($editAgent): ?>
                    <input type="hidden" name="agent_id" value="<?= e($editAgent['agent_id']) ?>">
                <?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Agent</label>
                        <input type="text"
                               name="agent_name"
                               placeholder="Masukkan nama agent"
                               value="<?= e($editAgent['agent_name'] ?? '') ?>"
                               required
                               class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Team</label>
                        <select name="team" required
                                class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg text-sm outline-none bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition">
                            <option value="">Pilih Team</option>
                            <?php
                            $teams = ['HWB', 'LK', 'LC'];
                            foreach ($teams as $t):
                                $selected = ($editAgent['team'] ?? '') === $t ? 'selected' : '';
                            ?>
                                <option value="<?= $t ?>" <?= $selected ?>><?= $t ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <?php if ($editAgent): ?>
                        <button type="submit" name="update_agent"
                                class="bg-amber-500 hover:bg-amber-600 text-white font-medium text-sm px-4 py-2.5 rounded-lg shadow-sm transition">
                            <i class="fa-solid fa-floppy-disk mr-1"></i> Simpan Perubahan
                        </button>
                        <a href="agents.php"
                           class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium text-sm px-4 py-2.5 rounded-lg transition">
                            Batal
                        </a>
                    <?php else: ?>
                        <button type="submit" name="add_agent"
                                class="bg-blue-600 hover:bg-blue-700 text-white font-medium text-sm px-4 py-2.5 rounded-lg shadow-sm transition">
                            <i class="fa-solid fa-plus mr-1"></i> Tambah Agent
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Table Panel: Daftar Agent -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <h3 class="text-lg font-bold text-slate-900">Daftar Agent</h3>

                <form method="GET" class="flex items-center gap-2">
                    <input type="text"
                           name="search"
                           placeholder="Cari nama atau team agent..."
                           value="<?= e($search) ?>"
                           class="px-3.5 py-2 border border-slate-200 rounded-lg text-sm outline-none focus:border-blue-500 w-full sm:w-64">
                    <button type="submit"
                            class="bg-blue-600 hover:bg-blue-700 text-white font-medium text-sm px-4 py-2 rounded-lg transition">
                        Cari
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                            <th class="py-3 px-6 w-20">ID</th>
                            <th class="py-3 px-6">Nama Agent</th>
                            <th class="py-3 px-6">Team</th>
                            <th class="py-3 px-6">Status</th>
                            <th class="py-3 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                    <?php while ($a = mysqli_fetch_assoc($agents)): ?>
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-4 px-6 font-medium text-slate-400"><?= e($a['agent_id']) ?></td>
                            <td class="py-4 px-6 font-semibold text-slate-900"><?= e($a['agent_name']) ?></td>
                            <td class="py-4 px-6">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-xs font-medium">
                                    <?= e($a['team']) ?>
                                </span>
                            </td>
                            <td class="py-4 px-6">
                                <?php if ($a['status'] === 'Active'): ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span> Active
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-current"></span> Inactive
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-6">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="agents.php?edit=<?= $a['agent_id'] ?>"
                                       class="bg-amber-500 hover:bg-amber-600 text-white text-xs font-medium px-3 py-1.5 rounded-lg transition">
                                        Edit
                                    </a>

                                    <form method="POST" class="inline">
                                        <input type="hidden" name="agent_id" value="<?= e($a['agent_id']) ?>">
                                        <button type="submit"
                                                name="toggle_status"
                                                onclick="return confirm('Ubah status agent ini?')"
                                                class="<?= $a['status'] === 'Active' ? 'bg-rose-500 hover:bg-rose-600' : 'bg-emerald-600 hover:bg-emerald-700' ?> text-white text-xs font-medium px-3 py-1.5 rounded-lg transition">
                                            <?= $a['status'] === 'Active' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

</body>
</html>