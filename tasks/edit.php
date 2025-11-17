<?php
require '../config.php';
if(!is_logged_in()) header('Location: ../login.php');
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ?');
$stmt->execute([$id]);
$task = $stmt->fetch();
if(!$task) { echo 'Task tidak ditemukan'; exit; }
$projects = $pdo->query('SELECT id, nama FROM projects')->fetchAll();
$users = $pdo->query('SELECT id, nama FROM users')->fetchAll();
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $project_id = $_POST['project_id'];
    $judul = $_POST['judul'];
    $deskripsi = $_POST['deskripsi'];
    $assigned_to = $_POST['assigned_to'] ?: null;
    $progress = (int)$_POST['progress'];
    $status = $_POST['status'];
    $stmt = $pdo->prepare('UPDATE tasks SET project_id=?, judul=?, deskripsi=?, assigned_to=?, progress=?, status=? WHERE id=?');
    $stmt->execute([$project_id, $judul, $deskripsi, $assigned_to, $progress, $status, $id]);
    header('Location: list.php');
    exit;
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Edit Task</title><link rel="stylesheet" href="../assets/style.css"></head><body>
<div class="container">
<h2>Edit Task</h2>
<form method="post">
<label>Project</label>
<select name="project_id" required><?php foreach($projects as $p) echo '<option value="'.e($p['id']).'"'.($p['id']==$task['project_id']?' selected':'').'>'.e($p['nama']).'</option>'; ?></select>
<label>Judul</label><input name="judul" value="<?php echo e($task['judul']); ?>" required>
<label>Deskripsi</label><textarea name="deskripsi"><?php echo e($task['deskripsi']); ?></textarea>
<label>Assigned To</label>
<select name="assigned_to"><option value="">-- Pilih --</option><?php foreach($users as $u) echo '<option value="'.e($u['id']).'"'.($u['id']==$task['assigned_to']?' selected':'').'>'.e($u['nama']).'</option>'; ?></select>
<label>Progress (%)</label><input type="number" name="progress" min="0" max="100" value="<?php echo e($task['progress']); ?>">
<label>Status</label><select name="status"><option value="todo"'.($task['status']=='todo'?' selected':'').'>todo</option><option value="progress"'.($task['status']=='progress'?' selected':'').'>progress</option><option value="done"'.($task['status']=='done'?' selected':'').'>done</option></select>
<button type="submit">Simpan</button>
</form>
</div></body></html>
