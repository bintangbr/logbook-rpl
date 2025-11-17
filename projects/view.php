<?php
require '../config.php';
if(!is_logged_in()) header('Location: ../login.php');
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM projects WHERE id = ?');
$stmt->execute([$id]);
$project = $stmt->fetch();
if(!$project) { echo 'Project tidak ditemukan'; exit; }
$tasks = $pdo->prepare('SELECT * FROM tasks WHERE project_id = ?');
$tasks->execute([$id]);
$tasks = $tasks->fetchAll();
?>
<!doctype html><html><head><meta charset="utf-8"><title>Project View</title><link rel="stylesheet" href="../assets/style.css"></head><body>
<div class="container">
<h2><?php echo e($project['nama']); ?></h2>
<p><?php echo nl2br(e($project['deskripsi'])); ?></p>
<p>Periode: <?php echo e($project['start_date']); ?> - <?php echo e($project['end_date']); ?></p>
<h3>Tasks</h3>
<a class="btn" href="../tasks/add.php?project_id=<?php echo e($project['id']); ?>">+ Tambah Task</a>
<table><thead><tr><th>#</th><th>Judul</th><th>Assigned</th><th>Progress</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($tasks as $t){ 
    $assignee = $t['assigned_to'] ? ($pdo->query('SELECT nama FROM users WHERE id='.intval($t['assigned_to']))->fetchColumn()):'-';
    echo '<tr><td>'.e($t['id']).'</td><td>'.e($t['judul']).'</td><td>'.e($assignee).'</td><td>'.e($t['progress']).'%</td><td><a href="../tasks/edit.php?id='.e($t['id']).'">Edit</a></td></tr>';
} ?>
</tbody></table>
</div></body></html>
