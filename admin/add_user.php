<?php
require '../config.php';
if(!is_logged_in()) header('Location: ../login.php');
$user = current_user();
if($user['role'] !== 'admin' && $user['role'] !== 'supervisor') { echo 'Akses ditolak'; exit; }
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = $_POST['username'];
    $password = $_POST['password'];
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (username, password, nama, email, role) VALUES (?,?,?,?,?)');
    $stmt->execute([$username, $hash, $nama, $email, $role]);
    header('Location: users.php');
    exit;
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Tambah User</title><link rel="stylesheet" href="../assets/style.css"></head><body>
<div class="container">
<h2>Tambah User</h2>
<form method="post">
<label>Username</label><input name="username" required>
<label>Password</label><input name="password" type="password" required>
<label>Nama</label><input name="nama">
<label>Email</label><input name="email" type="email">
<label>Role</label><select name="role"><option value="anggota">anggota</option><option value="supervisor">supervisor</option><option value="admin">admin</option></select>
<button type="submit">Simpan</button>
</form>
</div></body></html>
