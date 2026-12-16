
<?php

require_once "auth.php";
require_once "koneksi.php";

requireRole(['karyawan']);

$database = new Database();
$conn = $database->getConnection();

$userId = (int) $_SESSION['user_id'];

$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

$error = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } else {

        $action = $_POST['action'] ?? '';

        if ($action === 'open_shift') {

            $modalAwal = filter_var(
                $_POST['opening_cash'] ?? null,
                FILTER_VALIDATE_FLOAT
            );

            if ($modalAwal === false || $modalAwal === null || $modalAwal < 0) {
                $error = "Masukkan modal awal yang valid.";
            } else {

                try {
                    $stmtCheck = $conn->prepare(
                        "SELECT shift_id FROM cashier_shifts
                         WHERE user_id = ? AND status = 'open'
                         LIMIT 1"
                    );

                    $stmtCheck->execute([$userId]);

                    if ($stmtCheck->fetch()) {
                        $error = "Kamu masih memiliki shift yang belum ditutup.";
                    } else {

                        $stmtInsert = $conn->prepare(
                            "INSERT INTO cashier_shifts
                            (user_id, opening_cash, opened_at, status)
                            VALUES (?, ?, NOW(), 'open')"
                        );

                        $stmtInsert->execute([$userId, $modalAwal]);

                        $_SESSION['message'] =
                            "Shift berhasil dibuka. Selamat bekerja!";

                        header("Location: dashboard_karyawan.php");
                        exit;
                    }

                } catch (PDOException $e) {
                    $error = "Shift gagal dibuka. Pastikan tidak ada shift aktif.";
                }
            }

        } elseif ($action === 'close_shift') {

            $uangAktual = filter_var(
                $_POST['closing_cash_actual'] ?? null,
                FILTER_VALIDATE_FLOAT
            );

            if ($uangAktual === false || $uangAktual === null || $uangAktual < 0) {
                $error = "Masukkan jumlah uang aktual yang valid.";
            } else {

                try {
                    $conn->beginTransaction();

                    $stmtShift = $conn->prepare(
                        "SELECT shift_id FROM cashier_shifts
                         WHERE user_id = ?
                         AND status = 'open'
                         LIMIT 1
                         FOR UPDATE"
                    );

                    $stmtShift->execute([$userId]);
                    $shift = $stmtShift->fetch(PDO::FETCH_ASSOC);

                    if (!$shift) {

                        $conn->rollBack();
                        $error = "Tidak ditemukan shift aktif untuk ditutup.";

                    } else {

                        $stmtClose = $conn->prepare(
                            "UPDATE cashier_shifts
                             SET closing_cash_actual = ?,
                                 closed_at = NOW(),
                                 status = 'closed'
                             WHERE shift_id = ?
                             AND user_id = ?
                             AND status = 'open'"
                        );

                        $stmtClose->execute([
                            $uangAktual,
                            $shift['shift_id'],
                            $userId
                        ]);

                        if ($stmtClose->rowCount() !== 1) {
                            throw new Exception("Shift gagal diperbarui.");
                        }

                        $conn->commit();

                        $_SESSION['message'] =
                            "Shift berhasil ditutup. Sekarang kamu sudah bisa logout.";

                        header("Location: dashboard_karyawan.php");
                        exit;
                    }

                } catch (Throwable $e) {

                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }

                    $error = "Terjadi kesalahan saat menutup shift. Silakan coba lagi.";
                }
            }

        } else {
            $error = "Aksi tidak dikenali.";
        }
    }
}

// Ambil shift aktif
$stmtActive = $conn->prepare(
    "SELECT * FROM cashier_shifts
     WHERE user_id = ? AND status = 'open'
     LIMIT 1"
);

$stmtActive->execute([$userId]);
$activeShift = $stmtActive->fetch(PDO::FETCH_ASSOC);

// Riwayat shift
$stmtHistory = $conn->prepare(
    "SELECT * FROM cashier_shifts
     WHERE user_id = ?
     ORDER BY opened_at DESC
     LIMIT 10"
);

$stmtHistory->execute([$userId]);
$shiftHistory = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);

function rupiahDashboard($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Karyawan - Smart Cafe POS</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        .dashboard-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .welcome-card {
            background: linear-gradient(135deg, #14532d, #198754);
            color: white;
            padding: 28px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .welcome-card h2 {
            margin-top: 0;
        }

        .shift-status {
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .shift-open {
            background: #e8f5e9;
            color: #176b35;
        }

        .shift-closed {
            background: #f1f5f9;
            color: #475569;
        }

        .opening-form {
            max-width: 450px;
        }

        .opening-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .opening-form input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            margin-bottom: 15px;
            box-sizing: border-box;
        }

        .opening-form button {
            background: #198754;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 7px;
            cursor: pointer;
            font-weight: bold;
        }

        .opening-form button:hover {
            background: #146c43;
        }

        .close-button {
            background: #dc3545 !important;
        }

        .close-button:hover {
            background: #bb2d3b !important;
        }

        .message-box {
            background: #e8f5e9;
            color: #176b35;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .error-box {
            background: #fee2e2;
            color: #b91c1c;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .shift-table-wrapper {
            overflow-x: auto;
        }

        .shift-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .shift-table th,
        .shift-table td {
            padding: 13px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .shift-table th {
            background: #f5f6f8;
        }

        .status-open {
            color: #198754;
            font-weight: bold;
        }

        .status-closed {
            color: #64748b;
            font-weight: bold;
        }

        .employee-navbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            flex-wrap: wrap;
        }

        .navbar-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }

        .logout-link,
        .cashier-link,
        .report-link {
            display: inline-block;
            color: white !important;
            padding: 9px 15px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.2s;
        }

        .logout-link {
            background: #dc3545;
        }

        .cashier-link {
            background: #198754;
        }

        .report-link {
            background: #2563eb;
        }

        .cashier-link:hover {
            background: #146c43;
        }

        .report-link:hover {
            background: #1d4ed8;
        }

        .logout-link:hover {
            background: #b91c1c;
        }

        .form-note {
            color: #64748b;
            font-size: 13px;
            margin-top: -5px;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

<div class="container">

    <header class="page-header">
        <div>
            <h1>Dashboard Karyawan</h1>
            <p>Selamat datang di Smart Cafe POS.</p>
        </div>
    </header>

    <nav class="main-nav employee-navbar">

        <span>
            <?= htmlspecialchars($_SESSION['full_name']) ?>
            (Karyawan)
        </span>

        <div class="navbar-actions">

            <?php if ($activeShift): ?>
                <a href="kasir_karyawan.php" class="cashier-link">
                    Kasir
                </a>
            <?php endif; ?>

            <!-- TOMBOL LAPORAN SHIFT -->
            <a href="laporan_shift_karyawan.php" class="report-link">
                Laporan Shift
            </a>

            <?php if ($activeShift): ?>
                <span class="logout-link" style="opacity:0.7;">
                    Tutup shift sebelum logout
                </span>
            <?php else: ?>
                <a href="logout.php" class="logout-link">
                    Logout
                </a>
            <?php endif; ?>

        </div>

    </nav>

    <?php if ($message !== ''): ?>
        <div class="message-box">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error-box">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <section class="welcome-card">

        <h2>
            Halo, <?= htmlspecialchars($_SESSION['full_name']) ?>!
        </h2>

        <p>
            Selamat bekerja. Pastikan kamu membuka shift sebelum memulai transaksi.
        </p>

    </section>

    <section class="dashboard-section">

        <h2>Status Shift</h2>

        <?php if ($activeShift): ?>

            <div class="shift-status shift-open">

                <h3>Shift Sedang Berjalan</h3>

                <p>
                    <strong>ID Shift:</strong>
                    #<?= (int)$activeShift['shift_id'] ?>
                </p>

                <p>
                    <strong>Waktu Dibuka:</strong>
                    <?= date('d-m-Y H:i:s', strtotime($activeShift['opened_at'])) ?>
                </p>

                <p>
                    <strong>Modal Awal:</strong>
                    <?= rupiahDashboard($activeShift['opening_cash']) ?>
                </p>

            </div>

            <h3>Tutup Shift</h3>

            <p>
                Hitung uang tunai yang ada di laci kasir, kemudian masukkan jumlah aktualnya.
            </p>

            <form method="POST" class="opening-form"
                  onsubmit="return confirm('Apakah kamu yakin ingin menutup shift ini?');">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="action" value="close_shift">

                <label for="closing_cash_actual">
                    Jumlah Uang Tunai Aktual
                </label>

                <input
                    type="number"
                    id="closing_cash_actual"
                    name="closing_cash_actual"
                    min="0"
                    step="0.01"
                    placeholder="Contoh: 250000"
                    required
                >

                <p class="form-note">
                    Masukkan jumlah uang tunai yang benar-benar ada di laci kasir.
                </p>

                <button type="submit" class="close-button">
                    Tutup Shift
                </button>

            </form>

        <?php else: ?>

            <div class="shift-status shift-closed">
                <h3>Belum Ada Shift Aktif</h3>
                <p>Kamu harus membuka shift sebelum menggunakan kasir.</p>
            </div>

            <form method="POST" class="opening-form">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="action" value="open_shift">

                <label for="opening_cash">Modal Awal Kasir</label>

                <input
                    type="number"
                    id="opening_cash"
                    name="opening_cash"
                    min="0"
                    step="0.01"
                    placeholder="Contoh: 100000"
                    required
                >

                <button type="submit">
                    Buka Shift
                </button>

            </form>

        <?php endif; ?>

    </section>

    <section class="dashboard-section">

        <h2>Riwayat Shift Saya</h2>

        <div class="shift-table-wrapper">

            <table class="shift-table">

                <thead>
                    <tr>
                        <th>ID Shift</th>
                        <th>Waktu Dibuka</th>
                        <th>Waktu Ditutup</th>
                        <th>Modal Awal</th>
                        <th>Uang Aktual</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (empty($shiftHistory)): ?>

                        <tr>
                            <td colspan="6">
                                Belum ada riwayat shift.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($shiftHistory as $shift): ?>

                            <tr>
                                <td>#<?= (int)$shift['shift_id'] ?></td>

                                <td>
                                    <?= date('d-m-Y H:i', strtotime($shift['opened_at'])) ?>
                                </td>

                                <td>
                                    <?php if ($shift['closed_at']): ?>
                                        <?= date('d-m-Y H:i', strtotime($shift['closed_at'])) ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= rupiahDashboard($shift['opening_cash']) ?>
                                </td>

                                <td>
                                    <?php if ($shift['closing_cash_actual'] !== null): ?>
                                        <?= rupiahDashboard($shift['closing_cash_actual']) ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($shift['status'] === 'open'): ?>
                                        <span class="status-open">Berjalan</span>
                                    <?php else: ?>
                                        <span class="status-closed">Ditutup</span>
                                    <?php endif; ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

</body>
</html>
