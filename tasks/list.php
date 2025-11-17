<?php
require '../config.php';
if(!is_logged_in()) header('Location: ../login.php');
$tasks = $pdo->query('SELECT t.*, p.nama as project_name, u.nama as assignee FROM tasks t LEFT JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.assigned_to ORDER BY t.created_at DESC')->fetchAll();
?>
<!doctype html><html><head><meta charset="utf-8"><title>Tasks</title><link rel="stylesheet" href="../assets/style.css"></head><body>
<div class="container">
<h2>Tasks</h2>
<a class="btn" href="add.php">+ Tambah Task</a>
<table><thead><tr><th>#</th><th>Judul</th><th>Project</th><th>Assigned</th><th>Progress</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($tasks as $t){ echo '<tr><td>'.e($t['id']).'</td><td>'.e($t['judul']).'</td><td>'.e($t['project_name']).'</td><td>'.e($t['assignee']).'</td><td>'.e($t['progress']).'%</td><td><a href="edit.php?id='.e($t['id']).'">Edit</a> | <a href="../logs/add_log.php?task_id='.e($t['id']).'">Add Log</a></td></tr>'; } ?>
</tbody></table>
</div></body></html>
