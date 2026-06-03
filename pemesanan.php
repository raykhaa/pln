<?php
require __DIR__ . '/db.php';

$pdo = getPdo();
$errors = [];
$old = [
    'kegiatan_id' => '',
    'pack_id' => '',
    'vendor_id' => '',
    'jumlah_pack' => '',
    'total_bayar' => '',
    'tanggal_pemesanan' => date('Y-m-d'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['kegiatan_id'] = $_POST['kegiatan_id'] ?? '';
    $old['pack_id'] = $_POST['pack_id'] ?? '';
    $old['vendor_id'] = $_POST['vendor_id'] ?? '';
    $old['jumlah_pack'] = $_POST['jumlah_pack'] ?? '';
    $old['total_bayar'] = $_POST['total_bayar'] ?? '';
    $old['tanggal_pemesanan'] = $_POST['tanggal_pemesanan'] ?? date('Y-m-d');

    $kegiatanId = filter_var($old['kegiatan_id'], FILTER_VALIDATE_INT);
    $packId = filter_var($old['pack_id'], FILTER_VALIDATE_INT);
    $vendorId = filter_var($old['vendor_id'], FILTER_VALIDATE_INT);
    $jumlahPack = filter_var($old['jumlah_pack'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $totalBayar = filter_var($old['total_bayar'], FILTER_VALIDATE_FLOAT);
    $tanggal = $old['tanggal_pemesanan'];

    if (!$kegiatanId) {
        $errors[] = 'Pilih kegiatan.';
    }
    if (!$packId) {
        $errors[] = 'Pilih pack.';
    }
    if (!$vendorId) {
        $errors[] = 'Pilih vendor.';
    }
    if ($jumlahPack === false) {
        $errors[] = 'Jumlah pack harus angka minimal 1.';
    }
    if ($totalBayar === false) {
        $errors[] = 'Total bayar harus angka yang valid.';
    }
    if (empty($tanggal)) {
        $errors[] = 'Tanggal pemesanan wajib diisi.';
    }

    if (empty($errors)) {
        $pack = $pdo->prepare('SELECT harga FROM pack WHERE id = :id');
        $pack->execute([':id' => $packId]);
        $packData = $pack->fetch();

        if (!$packData) {
            $errors[] = 'Pack tidak ditemukan.';
        }
    }

    if (empty($errors)) {
        $totalTagihan = $jumlahPack * (float) $packData['harga'];
        $statusPembayaran = $totalBayar >= $totalTagihan ? 'Lunas' : 'Belum Lunas';

        $stmt = $pdo->prepare(
            'INSERT INTO pemesanan (kegiatan_id, pack_id, vendor_id, jumlah_pack, total_tagihan, total_bayar, status_pembayaran, tanggal_pemesanan) VALUES (:kegiatan_id, :pack_id, :vendor_id, :jumlah_pack, :total_tagihan, :total_bayar, :status_pembayaran, :tanggal_pemesanan)'
        );

        $stmt->execute([
            ':kegiatan_id' => $kegiatanId,
            ':pack_id' => $packId,
            ':vendor_id' => $vendorId,
            ':jumlah_pack' => $jumlahPack,
            ':total_tagihan' => $totalTagihan,
            ':total_bayar' => $totalBayar,
            ':status_pembayaran' => $statusPembayaran,
            ':tanggal_pemesanan' => $tanggal,
        ]);

        header('Location: pemesanan.php?success=1');
        exit;
    }
}

$kegiatanList = $pdo->query('SELECT id, nama FROM kegiatan ORDER BY nama')->fetchAll();
$vendorList = $pdo->query('SELECT id, nama FROM vendor ORDER BY nama')->fetchAll();
$packList = $pdo->query('SELECT id, nama, harga FROM pack ORDER BY nama')->fetchAll();
$pemesananList = $pdo->query(
    'SELECT p.id, k.nama AS kegiatan, v.nama AS vendor, pa.nama AS pack, p.jumlah_pack, p.total_tagihan, p.total_bayar, p.status_pembayaran, p.tanggal_pemesanan FROM pemesanan p LEFT JOIN kegiatan k ON p.kegiatan_id = k.id LEFT JOIN vendor v ON p.vendor_id = v.id LEFT JOIN pack pa ON p.pack_id = pa.id ORDER BY p.tanggal_pemesanan DESC, p.id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pemesanan</title>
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
        .card h2 { 
            margin-top: 0; 
            color: #005596;
            font-size: 24px;
            margin-bottom: 20px;
        }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            color: #666; 
            font-weight: 600;
            font-size: 14px;
        }
        .form-group input, .form-group select { 
            width: 100%; 
            padding: 12px 16px; 
            border: 2px solid #e2e8f0; 
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .form-group input:focus, .form-group select:focus { 
            outline: none; 
            border-color: #005596;
            box-shadow: 0 0 0 3px rgba(0, 85, 150, 0.1);
        }
        .button { 
            display: inline-flex; 
            align-items: center; 
            justify-content: center; 
            padding: 14px 28px; 
            border: none; 
            border-radius: 12px; 
            background: linear-gradient(135deg, #005596 0%, #FFD700 100%); 
            color: #fff; 
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .button:hover { 
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        .alert { 
            background: #f8fafc; 
            border: 2px solid #cbd5e1; 
            border-radius: 12px; 
            padding: 16px; 
            margin-bottom: 20px;
        }
        .alert.error { 
            border-color: #f43f5e; 
            background: #fef2f2; 
            color: #991b1b; 
        }
        .alert.success { 
            border-color: #34d399; 
            background: #ecfdf5; 
            color: #065f46; 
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
        @media (max-width: 900px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="index.php">🏠 Dashboard</a>
            <a href="pemesanan.php" class="active">📝 Pemesanan</a>
            <a href="kegiatan.php">🎯 Kegiatan</a>
            <a href="vendor.php">🏢 Vendor</a>
            <a href="pack.php">📦 Pack</a>
            <a href="rekap_monitoring.php">📈 Rekap</a>
        </div>

        <div class="card">
            <h2>➕ Tambah Data Pemesanan</h2>
            <?php if (!empty($errors)): ?>
                <div class="alert error">
                    <strong>Ada kesalahan:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert success">✅ Data pemesanan berhasil disimpan.</div>
            <?php endif; ?>

            <form method="post" action="pemesanan.php">
                <div class="grid">
                    <div class="form-group">
                        <label for="kegiatan_id">Kegiatan</label>
                        <select id="kegiatan_id" name="kegiatan_id" required>
                            <option value="">Pilih kegiatan</option>
                            <?php foreach ($kegiatanList as $kegiatan): ?>
                                <option value="<?= $kegiatan['id'] ?>" <?= $old['kegiatan_id'] == $kegiatan['id'] ? 'selected' : '' ?>><?= htmlspecialchars($kegiatan['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="pack_id">Pack</label>
                        <select id="pack_id" name="pack_id" required>
                            <option value="">Pilih pack</option>
                            <?php foreach ($packList as $pack): ?>
                                <option value="<?= $pack['id'] ?>" <?= $old['pack_id'] == $pack['id'] ? 'selected' : '' ?>><?= htmlspecialchars($pack['nama']) ?> (<?= formatRupiah($pack['harga']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="vendor_id">Vendor</label>
                        <select id="vendor_id" name="vendor_id" required>
                            <option value="">Pilih vendor</option>
                            <?php foreach ($vendorList as $vendor): ?>
                                <option value="<?= $vendor['id'] ?>" <?= $old['vendor_id'] == $vendor['id'] ? 'selected' : '' ?>><?= htmlspecialchars($vendor['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="jumlah_pack">Jumlah Pack</label>
                        <input type="number" id="jumlah_pack" name="jumlah_pack" min="1" value="<?= htmlspecialchars($old['jumlah_pack']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="total_bayar">Total Bayar</label>
                        <input type="number" step="0.01" id="total_bayar" name="total_bayar" value="<?= htmlspecialchars($old['total_bayar']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="tanggal_pemesanan">Tanggal Pemesanan</label>
                        <input type="date" id="tanggal_pemesanan" name="tanggal_pemesanan" value="<?= htmlspecialchars($old['tanggal_pemesanan']) ?>" required>
                    </div>
                </div>
                <button type="submit" class="button">💾 Simpan Pemesanan</button>
            </form>
        </div>

        <div class="card">
            <h2>📋 Daftar Pemesanan</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kegiatan</th>
                        <th>Pack</th>
                        <th>Vendor</th>
                        <th>Jumlah</th>
                        <th>Total Tagihan</th>
                        <th>Total Bayar</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pemesananList)): ?>
                        <tr><td colspan="9">Belum ada pemesanan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pemesananList as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['id']) ?></td>
                                <td><?= htmlspecialchars($item['kegiatan']) ?></td>
                                <td><?= htmlspecialchars($item['pack']) ?></td>
                                <td><?= htmlspecialchars($item['vendor']) ?></td>
                                <td><?= htmlspecialchars($item['jumlah_pack']) ?></td>
                                <td><?= formatRupiah($item['total_tagihan']) ?></td>
                                <td><?= formatRupiah($item['total_bayar']) ?></td>
                                <td><?= htmlspecialchars($item['status_pembayaran']) ?></td>
                                <td><?= htmlspecialchars($item['tanggal_pemesanan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
