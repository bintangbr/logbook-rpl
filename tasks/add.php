<?php
require '../config.php';
if(!is_logged_in()) header('Location: ../login.php');
$projects = $pdo->query('SELECT id, nama FROM projects')->fetchAll();
$users = $pdo->query('SELECT id, nama FROM users')->fetchAll();
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $project_id = $_POST['project_id'];
    $judul = $_POST['judul'];
    $deskripsi = $_POST['deskripsi'];
    $assigned_to = $_POST['assigned_to'] ?: null;
    $stmt = $pdo->prepare('INSERT INTO tasks (project_id, judul, deskripsi, assigned_to) VALUES (?,?,?,?)');
    $stmt->execute([$project_id, $judul, $deskripsi, $assigned_to]);
    header('Location: list.php');
    exit;
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Tambah Task</title><link rel="stylesheet" href="../assets/style.css"></head><body>
<div class="container">
<h2>Tambah Task</h2>
<form method="post">
<label>Project</label>
<select name="project_id" required><option value="">-- Pilih --</option><?php foreach($projects as $p) echo '<option value="'.e($p['id']).'">'.e($p['nama']).'</option>'; ?></select>
<label>Judul</label><input name="judul" required>
<label>Deskripsi</label><textarea name="deskripsi"></textarea>
<label>Assigned To</label>
<select name="assigned_to"><option value="">-- Pilih --</option><?php foreach($users as $u) echo '<option value="'.e($u['id']).'">'.e($u['nama']).'</option>'; ?></select>
<button type="submit">Simpan</button>
</form>
</div></body></html>
