<?php
$config = require __DIR__ . '/config.php';

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;charset=%s', $config['db_host'], $config['db_port'], $config['db_charset']),
        $config['db_user'],
        $config['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    echo '<h1>Koneksi server database gagal</h1>';
    echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
    exit;
}

try {
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $config['db_name'] . '` CHARACTER SET ' . $config['db_charset'] . ' COLLATE ' . $config['db_charset'] . '_unicode_ci');
    $pdo->exec('USE `' . $config['db_name'] . '`');

    $schema = file_get_contents(__DIR__ . '/database.sql');
    if ($schema === false) {
        throw new RuntimeException('Gagal membaca file database.sql');
    }
    $schema = preg_replace('/--.*?(\r?\n)/', '\1', $schema);
    $schema = preg_replace('/\/\*.*?\*\//s', '', $schema);
    $queries = array_filter(array_map('trim', explode(';', $schema)));
    foreach ($queries as $query) {
        if ($query === '') {
            continue;
        }
        $pdo->exec($query);
    }

    echo '<h1>Instalasi Berhasil</h1>';
    echo '<p>Database dan tabel berhasil dibuat serta data contoh dimasukkan.</p>';
    echo '<ul>';
    echo '<li><a href="index.php">Buka Dashboard</a></li>';
    echo '<li><a href="database.sql">Lihat file SQL</a></li>';
    echo '</ul>';
} catch (Exception $e) {
    echo '<h1>Instalasi gagal</h1>';
    echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
    exit;
}
