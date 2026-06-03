<?php
require __DIR__ . '/db.php';
$pdo = getPdo();

function fetchBookingReport(PDO $pdo): array
{
    $sql = "
        SELECT
            p.id AS pemesanan_id,
            COALESCE(k.nama, p.nama_kegiatan, '-') AS kegiatan,
            COALESCE(p.jumlah_pack, '-') AS jumlah_pack,
            COALESCE(v.nama, p.nama_vendor, '-') AS vendor,
            COALESCE(p.total_tagihan, p.total_bayar, 0) AS total_pembayaran,
            CASE
                WHEN p.status_pembayaran IN ('lunas', 'paid') OR p.terbayar = 1 THEN 'Lunas'
                ELSE 'Belum Lunas'
            END AS status_pembayaran,
            COALESCE(p.tanggal_pemesanan, p.created_at, '-') AS tanggal_pemesanan
        FROM pemesanan p
        LEFT JOIN kegiatan k ON p.kegiatan_id = k.id
        LEFT JOIN pack ON p.pack_id = pack.id
        LEFT JOIN vendor v ON p.vendor_id = v.id
        ORDER BY p.tanggal_pemesanan DESC
    ";

    return $pdo->query($sql)->fetchAll();
}

function exportCsv(array $rows): void
{
    $filename = 'rekap_monitoring_pemesanan_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $output = fopen('php://output', 'w');
    fputs($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($output, ['ID Pemesanan', 'Kegiatan', 'Jumlah Pack', 'Vendor', 'Total Pembayaran', 'Status Pembayaran', 'Tanggal Pemesanan']);

    foreach ($rows as $row) {
        fputcsv($output, [
            $row['pemesanan_id'],
            $row['kegiatan'],
            $row['jumlah_pack'],
            $row['vendor'],
            $row['total_pembayaran'],
            $row['status_pembayaran'],
            $row['tanggal_pemesanan'],
        ]);
    }

    fclose($output);
    exit;
}

$report = fetchBookingReport($pdo);

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    exportCsv($report);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Monitoring Pemesanan</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #005596 0%, #FFD700 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 1400px; margin: 0 auto; }
        .nav { 
            display: flex; 
            flex-wrap: wrap; 
            gap: 10px; 
            margin-bottom: 30px; 
        }
        .nav a { 
            padding: 12px 24px; 
            background: rgba(255,255,255,0.95); 
            border: 2px solid #005596; 
            border-radius: 12px; 
            color: #005596; 
            text-decoration: none; 
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .nav a:hover { 
            background: #005596; 
            color: #fff; 
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        .nav a.active { 
            background: linear-gradient(135deg, #005596 0%, #FFD700 100%); 
            color: #fff; 
            border-color: transparent;
        }
        .card { 
            background: rgba(255,255,255,0.95); 
            padding: 30px; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); 
            margin-bottom: 30px;
        }
        .card h1 { 
            margin-top: 0; 
            color: #005596;
            font-size: 32px;
            margin-bottom: 10px;
        }
        .card p { 
            color: #666; 
            margin-bottom: 20px;
        }
        .actions { 
            display: flex; 
            gap: 12px; 
            margin-bottom: 20px;
        }
        .btn { 
            display: inline-flex; 
            align-items: center; 
            padding: 12px 24px; 
            border: none; 
            border-radius: 12px; 
            text-decoration: none; 
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .btn-primary { 
            background: linear-gradient(135deg, #005596 0%, #FFD700 100%); 
            color: #fff; 
        }
        .btn-primary:hover { 
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        .btn-secondary { 
            background: #fff; 
            color: #005596; 
            border: 2px solid #005596;
        }
        .btn-secondary:hover { 
            background: #005596; 
            color: #fff;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px; 
        }
        th, td { 
            padding: 15px 12px; 
            border: 1px solid #e2e8f0; 
            text-align: left; 
        }
        th { 
            background: linear-gradient(135deg, #005596 0%, #FFD700 100%); 
            color: #fff;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        tr:nth-child(even) { background: #f8f9fa; }
        tr:hover { background: #e9ecef; }
        @media print { .nav, .actions { display: none; } body { background: #fff; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="index.php">🏠 Dashboard</a>
            <a href="pemesanan.php">📝 Pemesanan</a>
            <a href="kegiatan.php">🎯 Kegiatan</a>
            <a href="vendor.php">🏢 Vendor</a>
            <a href="pack.php">📦 Pack</a>
            <a href="rekap_monitoring.php" class="active">📈 Rekap</a>
        </div>

        <div class="card">
            <h1>📊 Rekap Monitoring Pemesanan</h1>
            <p>Daftar pemesanan kegiatan termasuk pack, vendor, dan status pembayaran.</p>

            <div class="actions">
                <a class="btn btn-primary" href="?export=csv">📥 Download Excel (CSV)</a>
                <button class="btn btn-secondary" onclick="window.print();">🖨️ Cetak Halaman</button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kegiatan</th>
                        <th>Jumlah Pack</th>
                        <th>Vendor</th>
                        <th>Total Pembayaran</th>
                        <th>Status Pembayaran</th>
                        <th>Tanggal Pemesanan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($report) === 0): ?>
                        <tr><td colspan="7">Tidak ada data pemesanan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($report as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['pemesanan_id']) ?></td>
                                <td><?= htmlspecialchars($row['kegiatan']) ?></td>
                                <td><?= htmlspecialchars($row['jumlah_pack']) ?></td>
                                <td><?= htmlspecialchars($row['vendor']) ?></td>
                                <td><?= htmlspecialchars($row['total_pembayaran']) ?></td>
                                <td><?= htmlspecialchars($row['status_pembayaran']) ?></td>
                                <td><?= htmlspecialchars($row['tanggal_pemesanan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
