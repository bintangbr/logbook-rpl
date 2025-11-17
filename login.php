<?php
require 'config.php';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = $_POST['username'];
    $password = $_POST['password'];
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if($user && password_verify($password, $user['password'])){
        $_SESSION['user_id'] = $user['id'];
        header('Location: index.php');
        exit;
    } else {
        $error = 'Login gagal: username atau password salah';
    }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Login</title><link rel="stylesheet" href="assets/style.css"></head><body>
<div class="container">
<h2>Login</h2>
<?php if(!empty($error)) echo '<p class="error">'.e($error).'</p>'; ?>
<form method="post">
<label>Username</label><input name="username" required>
<label>Password</label><input name="password" type="password" required>
<button type="submit">Login</button>
</form>
<p>Belum punya akun? <a href="register.php">Register</a></p>
</div>
</body></html>
