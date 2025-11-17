<?php
require '../config.php';
if(!is_logged_in()) header('Location: ../login.php');
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $nama = $_POST['nama'];
    $deskripsi = $_POST['deskripsi'];
    $start = $_POST['start_date'] ?: null;
    $end = $_POST['end_date'] ?: null;
    $stmt = $pdo->prepare('INSERT INTO projects (nama, deskripsi, start_date, end_date) VALUES (?,?,?,?)');
    $stmt->execute([$nama, $deskripsi, $start, $end]);
    header('Location: list.php');
    exit;
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Tambah Project</title><link rel="stylesheet" href="../assets/style.css"></head><body>
<div class="container">
<h2>Tambah Project</h2>
<form method="post">
<label>Nama</label><input name="nama" required>
<label>Deskripsi</label><textarea name="deskripsi"></textarea>
<label>Start Date</label><input type="date" name="start_date">
<label>End Date</label><input type="date" name="end_date">
<button type="submit">Simpan</button>
</form>
</div></body></html>
