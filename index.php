<?php
$config = require __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $config['db_host'], $config['db_port'], $config['db_name'], $config['db_charset']),
        $config['db_user'],
        $config['db_pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    echo '<h1>Koneksi database gagal</h1>';
    echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p>Pastikan Anda sudah menjalankan <a href="install.php">install.php</a>.</p>';
    exit;
}

function fetchSummary(PDO $pdo): array
{
    $summary = [];
    $summary['total_pemesanan'] = (int) $pdo->query('SELECT COUNT(*) FROM pemesanan')->fetchColumn();
    $summary['total_kegiatan'] = (int) $pdo->query('SELECT COUNT(*) FROM kegiatan')->fetchColumn();
    $summary['total_vendor'] = (int) $pdo->query('SELECT COUNT(*) FROM vendor')->fetchColumn();
    $summary['total_pack'] = (int) $pdo->query('SELECT COUNT(*) FROM pack')->fetchColumn();
    $summary['jumlah_lunas'] = (int) $pdo->query("SELECT COUNT(*) FROM pemesanan WHERE status_pembayaran = 'Lunas'")->fetchColumn();
    $summary['jumlah_belum'] = (int) $pdo->query("SELECT COUNT(*) FROM pemesanan WHERE status_pembayaran = 'Belum Lunas'")->fetchColumn();
    $summary['total_tagihan'] = (float) $pdo->query('SELECT COALESCE(SUM(total_tagihan), 0) FROM pemesanan')->fetchColumn();
    $summary['total_bayar'] = (float) $pdo->query('SELECT COALESCE(SUM(total_bayar), 0) FROM pemesanan')->fetchColumn();
    return $summary;
}

function fetchReport(PDO $pdo, ?string $statusFilter): array
{
    $sql = "
        SELECT
            p.id AS pemesanan_id,
            k.nama AS kegiatan,
            p.jumlah_pack,
            v.nama AS vendor,
            p.total_tagihan,
            p.total_bayar,
            p.status_pembayaran,
            p.tanggal_pemesanan
        FROM pemesanan p
        LEFT JOIN kegiatan k ON p.kegiatan_id = k.id
        LEFT JOIN vendor v ON p.vendor_id = v.id
    ";

    $params = [];
    if ($statusFilter === 'Lunas' || $statusFilter === 'Belum Lunas') {
        $sql .= ' WHERE p.status_pembayaran = :status';
        $params[':status'] = $statusFilter;
    }

    $sql .= ' ORDER BY p.tanggal_pemesanan DESC, p.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function exportCsv(array $rows): void
{
    $filename = 'rekap_monitoring_pemesanan_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fputs($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($output, ['ID', 'Kegiatan', 'Jumlah Pack', 'Vendor', 'Total Tagihan', 'Total Bayar', 'Status Pembayaran', 'Tanggal Pemesanan']);
    foreach ($rows as $row) {
        fputcsv($output, [$row['pemesanan_id'], $row['kegiatan'], $row['jumlah_pack'], $row['vendor'], $row['total_tagihan'], $row['total_bayar'], $row['status_pembayaran'], $row['tanggal_pemesanan']]);
    }
    fclose($output);
    exit;
}

$statusFilter = $_GET['status'] ?? null;
$report = fetchReport($pdo, $statusFilter);
$summary = fetchSummary($pdo);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    exportCsv($report);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Monitoring Pemesanan</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #005596 0%, #FFD700 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 1400px; margin: 0 auto; }
        .banner { 
            background: rgba(255,255,255,0.95); 
            padding: 30px; 
            border-radius: 20px; 
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .banner h1 { 
            color: #005596; 
            font-size: 32px; 
            margin-bottom: 10px;
            background: linear-gradient(135deg, #005596 0%, #FFD700 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .banner p { color: #666; font-size: 16px; }
        
        .toolbar { 
            display: flex; 
            flex-wrap: wrap; 
            gap: 10px; 
            margin-bottom: 30px;
        }
        .toolbar a, .toolbar button { 
            padding: 12px 24px; 
            border: none; 
            border-radius: 12px; 
            text-decoration: none; 
            font-size: 14px; 
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .toolbar a:hover, .toolbar button:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,0.15); }
        .btn-primary { background: linear-gradient(135deg, #005596 0%, #FFD700 100%); color: #fff; }
        .btn-secondary { background: #fff; color: #005596; border: 2px solid #005596; }
        .btn-secondary:hover { background: #005596; color: #fff; }
        
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .card { 
            padding: 25px; 
            border-radius: 20px; 
            background: rgba(255,255,255,0.95); 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(0,0,0,0.2); }
        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(135deg, #005596 0%, #FFD700 100%);
        }
        .card h3 { margin: 0 0 15px; font-size: 14px; color: #666; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .card p { margin: 0; font-size: 36px; color: #005596; font-weight: 700; }
        
        .charts-container { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); 
            gap: 20px; 
            margin-bottom: 30px; 
        }
        .chart-card { 
            background: rgba(255,255,255,0.95); 
            padding: 25px; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .chart-card h3 { 
            color: #005596; 
            margin-bottom: 20px; 
            font-size: 20px;
            font-weight: 700;
        }
        
        .table-wrap { 
            background: rgba(255,255,255,0.95); 
            padding: 30px; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 15px 12px; border: 1px solid #e3e8ef; text-align: left; }
        th { 
            background: linear-gradient(135deg, #005596 0%, #FFD700 100%); 
            color: #fff; 
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        tr:nth-child(even) { background: #f8f9fa; }
        tr:hover { background: #e9ecef; }
        
        .filter { margin-left: auto; }
        select { 
            padding: 12px 16px; 
            border: 2px solid #005596; 
            border-radius: 12px; 
            font-size: 14px;
            font-weight: 600;
            color: #005596;
            cursor: pointer;
        }
        select:focus { outline: none; border-color: #FFD700; }
        
        @media print { .toolbar, .cards, .charts-container { display: none; } body { background: #fff; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="banner">
            <h1>📊 Dashboard Monitoring Pemesanan</h1>
            <p>Rekap pemesanan kegiatan dengan informasi kegiatan, jumlah pack, vendor, dan status pembayaran.</p>
        </div>

        <div class="toolbar">
            <a href="index.php" class="btn-secondary">🏠 Dashboard</a>
            <a href="pemesanan.php" class="btn-secondary">📝 Pemesanan</a>
            <a href="kegiatan.php" class="btn-secondary">🎯 Kegiatan</a>
            <a href="vendor.php" class="btn-secondary">🏢 Vendor</a>
            <a href="pack.php" class="btn-secondary">📦 Pack</a>
            <a href="rekap_monitoring.php" class="btn-secondary">📈 Rekap</a>
        </div>

        <div class="cards">
            <div class="card"><h3>Total Pemesanan</h3><p><?= number_format($summary['total_pemesanan']) ?></p></div>
            <div class="card"><h3>Total Kegiatan</h3><p><?= number_format($summary['total_kegiatan']) ?></p></div>
            <div class="card"><h3>Total Vendor</h3><p><?= number_format($summary['total_vendor']) ?></p></div>
            <div class="card"><h3>Total Pack</h3><p><?= number_format($summary['total_pack']) ?></p></div>
            <div class="card"><h3>Sudah Lunas</h3><p><?= number_format($summary['jumlah_lunas']) ?></p></div>
            <div class="card"><h3>Belum Lunas</h3><p><?= number_format($summary['jumlah_belum']) ?></p></div>
        </div>

        <div class="charts-container">
            <div class="chart-card">
                <h3>📊 Status Pembayaran</h3>
                <canvas id="statusChart"></canvas>
            </div>
            <div class="chart-card">
                <h3>📈 Total Tagihan vs Bayar</h3>
                <canvas id="paymentChart"></canvas>
            </div>
        </div>

        <div class="table-wrap">
            <div class="toolbar">
                <a class="btn-primary" href="?export=csv<?= $statusFilter ? '&status=' . urlencode($statusFilter) : '' ?>">📥 Download Excel (CSV)</a>
                <button class="btn-secondary" onclick="window.print();">🖨️ Cetak Halaman</button>
                <form class="filter" method="get" action="index.php">
                    <label for="status">Filter status:</label>
                    <select id="status" name="status" onchange="this.form.submit()">
                        <option value="">Semua</option>
                        <option value="Lunas" <?= $statusFilter === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                        <option value="Belum Lunas" <?= $statusFilter === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                    </select>
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kegiatan</th>
                        <th>Jumlah Pack</th>
                        <th>Vendor</th>
                        <th>Total Tagihan</th>
                        <th>Total Bayar</th>
                        <th>Status Pembayaran</th>
                        <th>Tanggal Pemesanan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($report)): ?>
                        <tr><td colspan="8">Tidak ada data pemesanan untuk filter ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($report as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['pemesanan_id']) ?></td>
                                <td><?= htmlspecialchars($row['kegiatan']) ?></td>
                                <td><?= htmlspecialchars($row['jumlah_pack']) ?></td>
                                <td><?= htmlspecialchars($row['vendor']) ?></td>
                                <td><?= 'Rp ' . number_format((float) $row['total_tagihan'], 0, ',', '.') ?></td>
                                <td><?= 'Rp ' . number_format((float) $row['total_bayar'], 0, ',', '.') ?></td>
                                <td><?= htmlspecialchars($row['status_pembayaran']) ?></td>
                                <td><?= htmlspecialchars($row['tanggal_pemesanan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Status Pembayaran Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Lunas', 'Belum Lunas'],
                datasets: [{
                    data: [<?= $summary['jumlah_lunas'] ?>, <?= $summary['jumlah_belum'] ?>],
                    backgroundColor: [
                        'rgba(0, 85, 150, 0.8)',
                        'rgba(255, 215, 0, 0.8)'
                    ],
                    borderColor: [
                        'rgba(0, 85, 150, 1)',
                        'rgba(255, 215, 0, 1)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            font: { size: 14, weight: 'bold' },
                            padding: 20
                        }
                    }
                }
            }
        });

        // Payment Chart
        const paymentCtx = document.getElementById('paymentChart').getContext('2d');
        new Chart(paymentCtx, {
            type: 'bar',
            data: {
                labels: ['Total Tagihan', 'Total Bayar'],
                datasets: [{
                    label: 'Jumlah (Rp)',
                    data: [<?= $summary['total_tagihan'] ?>, <?= $summary['total_bayar'] ?>],
                    backgroundColor: [
                        'rgba(0, 85, 150, 0.8)',
                        'rgba(255, 215, 0, 0.8)'
                    ],
                    borderColor: [
                        'rgba(0, 85, 150, 1)',
                        'rgba(255, 215, 0, 1)'
                    ],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
