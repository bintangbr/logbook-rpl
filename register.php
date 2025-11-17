<?php
require 'config.php';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    // simple validation
    if(!$username || !$password){
        $error = 'Username and password are required';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'anggota'; // default role
        $stmt = $pdo->prepare('INSERT INTO users (username, password, nama, email, role) VALUES (?,?,?,?,?)');
        try {
            $stmt->execute([$username, $hash, $nama, $email, $role]);
            header('Location: login.php');
            exit;
        } catch (Exception $e){
            $error = 'Gagal registrasi: ' . $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Register</title><link rel="stylesheet" href="assets/style.css"></head><body>
<div class="container">
<h2>Register</h2>
<?php if(!empty($error)) echo '<p class="error">'.e($error).'</p>'; ?>
<form method="post">
<label>Username</label><input name="username" required>
<label>Password</label><input name="password" type="password" required>
<label>Nama</label><input name="nama">
<label>Email</label><input name="email" type="email">
<button type="submit">Register</button>
</form>
</div>
</body></html>
