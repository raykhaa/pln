<?php
require __DIR__ . '/db.php';

$pdo = getPdo();
$errors = [];
$nama = '';
$harga = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $harga = trim($_POST['harga'] ?? '');

    if ($nama === '') {
        $errors[] = 'Nama pack wajib diisi.';
    }
    if ($harga === '' || !is_numeric($harga) || (float) $harga < 0) {
        $errors[] = 'Harga pack harus angka positif.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO pack (nama, harga) VALUES (:nama, :harga)');
        $stmt->execute([':nama' => $nama, ':harga' => $harga]);
        $success = true;
        $nama = '';
        $harga = '';
    }
}

if (isset($_GET['delete'])) {
    $deleteId = filter_var($_GET['delete'], FILTER_VALIDATE_INT);
    if ($deleteId) {
        $pdo->prepare('DELETE FROM pack WHERE id = :id')->execute([':id' => $deleteId]);
        header('Location: pack.php');
        exit;
    }
}

$items = $pdo->query('SELECT id, nama, harga FROM pack ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pack</title>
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
            color: #667eea;
            font-size: 24px;
            margin-bottom: 20px;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            color: #666; 
            font-weight: 600;
            font-size: 14px;
        }
        .form-group input { 
            width: 100%; 
            padding: 12px 16px; 
            border: 2px solid #e2e8f0; 
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .form-group input:focus { 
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
        a.delete { 
            color: #f43f5e; 
            text-decoration: none; 
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 8px;
            background: #fef2f2;
            transition: all 0.3s ease;
        }
        a.delete:hover { 
            background: #f43f5e; 
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <a href="index.php">🏠 Dashboard</a>
            <a href="pemesanan.php">📝 Pemesanan</a>
            <a href="kegiatan.php">🎯 Kegiatan</a>
            <a href="vendor.php">🏢 Vendor</a>
            <a href="pack.php" class="active">📦 Pack</a>
            <a href="rekap_monitoring.php">📈 Rekap</a>
        </div>

        <div class="card">
            <h2>➕ Tambah Pack</h2>
            <?php if ($success): ?>
                <div class="alert success">✅ Pack berhasil ditambahkan.</div>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
                <div class="alert error"><ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" action="pack.php">
                <div class="form-group">
                    <label for="nama">Nama Pack</label>
                    <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($nama) ?>" required>
                </div>
                <div class="form-group">
                    <label for="harga">Harga Pack</label>
                    <input type="number" step="0.01" min="0" id="harga" name="harga" value="<?= htmlspecialchars($harga) ?>" required>
                </div>
                <button class="button" type="submit">💾 Simpan Pack</button>
            </form>
        </div>

        <div class="card">
            <h2>📋 Daftar Pack</h2>
            <table>
                <thead>
                    <tr><th>ID</th><th>Nama</th><th>Harga</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                        <tr><td colspan="4">Belum ada pack.</td></tr>
                    <?php else: ?>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['id']) ?></td>
                                <td><?= htmlspecialchars($item['nama']) ?></td>
                                <td><?= 'Rp ' . number_format((float) $item['harga'], 0, ',', '.') ?></td>
                                <td><a class="delete" href="?delete=<?= $item['id'] ?>" onclick="return confirm('Hapus pack ini?')">🗑️ Hapus</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
