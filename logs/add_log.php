<?php
require '../config.php';
require '../helpers.php';
if(!is_logged_in()) header('Location: ../login.php');
$user = current_user();

$tasks = $pdo->query('SELECT t.id, t.judul, p.nama as project_name FROM tasks t JOIN projects p ON p.id=t.project_id')->fetchAll();

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $task_id = $_POST['task_id'];
    $tanggal = $_POST['tanggal'];
    $jam_mulai = $_POST['jam_mulai'] ?: null;
    $jam_selesai = $_POST['jam_selesai'] ?: null;
    $deskripsi = $_POST['deskripsi'];
    $progress_after = (int)$_POST['progress_after'];
    $bukti = upload_file($_FILES['bukti']);

    $stmt = $pdo->prepare('INSERT INTO logs (task_id, user_id, tanggal, jam_mulai, jam_selesai, deskripsi, progress_after, bukti) VALUES (?,?,?,?,?,?,?,?)');
    $stmt->execute([$task_id, $user['id'], $tanggal, $jam_mulai, $jam_selesai, $deskripsi, $progress_after, $bukti]);

    // update task progress & status
    $update = $pdo->prepare('UPDATE tasks SET progress = ?, status = ? WHERE id = ?');
    $status = $progress_after >= 100 ? 'done' : ($progress_after > 0 ? 'progress' : 'todo');
    $update->execute([$progress_after, $status, $task_id]);

    header('Location: ../index.php');
    exit;
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Tambah Log</title><link rel="stylesheet" href="../assets/style.css"></head><body>
<div class="container">
<h2>Tambah Log Harian</h2>
<form method="post" enctype="multipart/form-data">
<label>Task</label>
<select name="task_id" required>
<option value="">-- Pilih Task --</option>
<?php foreach($tasks as $t) echo '<option value="'.e($t['id']).'">'.e($t['project_name'].' - '.$t['judul']).'</option>'; ?>
</select>
<label>Tanggal</label><input type="date" name="tanggal" required value="<?php echo date('Y-m-d'); ?>">
<label>Jam Mulai</label><input type="time" name="jam_mulai">
<label>Jam Selesai</label><input type="time" name="jam_selesai">
<label>Deskripsi</label><textarea name="deskripsi"></textarea>
<label>Progress Setelah Pekerjaan (%)</label><input type="number" name="progress_after" min="0" max="100" value="0">
<label>Bukti (foto/pdf)</label><input type="file" name="bukti">
<button type="submit">Simpan</button>
</form>
</div>
</body></html>
