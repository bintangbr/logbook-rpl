<?php
require '../config.php';
if(!is_logged_in()) header('Location: ../login.php');
$user = current_user();
$projects = $pdo->query('SELECT * FROM projects ORDER BY created_at DESC')->fetchAll();
?>
<!doctype html><html><head><meta charset="utf-8"><title>Projects</title><link rel="stylesheet" href="../assets/style.css"></head><body>
<div class="container">
<h2>Projects</h2>
<a class="btn" href="add.php">+ Tambah Project</a>
<table><thead><tr><th>#</th><th>Nama</th><th>Start</th><th>End</th><th>Aksi</th></tr></thead><tbody>
<?php foreach($projects as $p){ echo '<tr><td>'.e($p['id']).'</td><td>'.e($p['nama']).'</td><td>'.e($p['start_date']).'</td><td>'.e($p['end_date']).'</td><td><a href="edit.php?id='.e($p['id']).'">Edit</a> | <a href="view.php?id='.e($p['id']).'">View</a></td></tr>'; } ?>
</tbody></table>
</div></body></html>
