<?php
require '../config.php';
if(!is_logged_in()) header('Location: ../login.php');
$user = current_user();
if($user['role'] !== 'admin' && $user['role'] !== 'supervisor') { echo 'Akses ditolak'; exit; }
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$u = $stmt->fetch();
if(!$u){ echo 'User not found'; exit; }

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $username = $_POST['username'];
    $nama = $_POST['nama'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $password = $_POST['password'] ?: null;
    
    // Check if username already exists (except current user)
    $checkStmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
    $checkStmt->execute([$username, $id]);
    if($checkStmt->fetch()){
        $error = "Username sudah digunakan!";
    } else {
        if($password){
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET username=?, nama=?, email=?, role=?, password=? WHERE id=?');
            $stmt->execute([$username, $nama, $email, $role, $hash, $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE users SET username=?, nama=?, email=?, role=? WHERE id=?');
            $stmt->execute([$username, $nama, $email, $role, $id]);
        }
        header('Location: users.php');
        exit;
    }
}

// Get assigned tasks
$taskStmt = $pdo->prepare('SELECT t.judul, p.nama as project_name, t.progress, t.status FROM tasks t JOIN projects p ON p.id=t.project_id WHERE t.assigned_to = ? ORDER BY t.created_at DESC');
$taskStmt->execute([$u['id']]);
$assignedTasks = $taskStmt->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - <?php echo e($u['username']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #4f46e5;
            --primary-dark: #4338ca;
            --secondary: #06b6d4;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --dark: #1f2937;
            --light: #f9fafb;
            --border: #e5e7eb;
            --text: #374151;
            --text-light: #6b7280;
            --shadow: 0 1px 3px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.1);
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: var(--light);
            color: var(--text);
            line-height: 1.6;
        }

        /* Header */
        header {
            background: white;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
            text-decoration: none;
            font-size: 0.95rem;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            transition: all 0.2s;
        }

        .back-btn:hover {
            background: var(--light);
            color: var(--text);
        }

        h1 {
            font-size: 1.5rem;
            color: var(--dark);
            font-weight: 700;
        }

        /* Main Container */
        main {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
        }

        /* Grid Layout */
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        /* Card */
        .card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
            animation: fadeIn 0.4s ease-out;
        }

        .card-header {
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border);
        }

        .card-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Alert */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.95rem;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text);
            font-size: 0.9rem;
        }

        .form-group label .required {
            color: var(--danger);
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .form-group input:disabled {
            background: var(--light);
            cursor: not-allowed;
            color: var(--text-light);
        }

        .form-help {
            font-size: 0.85rem;
            color: var(--text-light);
            margin-top: 0.25rem;
        }

        /* Tasks List */
        .tasks-list {
            list-style: none;
        }

        .task-item {
            padding: 1rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            margin-bottom: 0.75rem;
            transition: all 0.2s;
        }

        .task-item:hover {
            border-color: var(--primary);
            background: var(--light);
        }

        .task-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 0.5rem;
        }

        .task-title {
            font-weight: 600;
            color: var(--dark);
            font-size: 0.95rem;
        }

        .task-project {
            font-size: 0.85rem;
            color: var(--text-light);
        }

        .task-progress {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .progress-bar {
            flex: 1;
            height: 6px;
            background: var(--light);
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .progress-text {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-light);
            min-width: 40px;
            text-align: right;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.625rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .status-todo {
            background: #f3f4f6;
            color: #4b5563;
        }

        .status-progress {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-done {
            background: #d1fae5;
            color: #065f46;
        }

        .empty-state {
            text-align: center;
            padding: 2rem;
            color: var(--text-light);
        }

        .empty-state-icon {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }

        /* User Info Card */
        .info-item {
            padding: 1rem;
            background: var(--light);
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .info-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.25rem;
        }

        .info-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
        }

        .role-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .role-admin {
            background: #fee2e2;
            color: #991b1b;
        }

        .role-supervisor {
            background: #fef3c7;
            color: #92400e;
        }

        .role-anggota {
            background: #dbeafe;
            color: #1e40af;
        }

        /* Buttons */
        .btn-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn {
            flex: 1;
            padding: 0.875rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            box-shadow: var(--shadow);
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }

        .btn-secondary {
            background: white;
            color: var(--text);
            border: 1px solid var(--border);
        }

        .btn-secondary:hover {
            background: var(--light);
            border-color: var(--text-light);
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 968px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .header-content {
                padding: 1rem;
            }

            h1 {
                font-size: 1.25rem;
            }

            main {
                padding: 1.5rem 1rem;
            }

            .card {
                padding: 1.5rem;
            }

            .card-header h2 {
                font-size: 1.25rem;
            }

            .btn-group {
                flex-direction: column;
            }

            .task-header {
                flex-direction: column;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="header-left">
                <a href="users.php" class="back-btn">
                    <span>←</span>
                    <span>Kembali</span>
                </a>
                <h1>✏️ Edit User</h1>
            </div>
        </div>
    </header>

    <main>
        <?php if(isset($error)): ?>
        <div class="alert alert-error">
            <span>⚠️</span>
            <span><?php echo e($error); ?></span>
        </div>
        <?php endif; ?>

        <div class="content-grid">
            <!-- Form Section -->
            <div class="card">
                <div class="card-header">
                    <h2>📝 Informasi User</h2>
                </div>

                <form method="post">
                    <div class="form-group">
                        <label>Username <span class="required">*</span></label>
                        <input type="text" name="username" value="<?php echo e($u['username']); ?>" required>
                        <div class="form-help">Username untuk login ke sistem</div>
                    </div>

                    <div class="form-group">
                        <label>Nama Lengkap <span class="required">*</span></label>
                        <input type="text" name="nama" value="<?php echo e($u['nama']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?php echo e($u['email']); ?>">
                    </div>

                    <div class="form-group">
                        <label>Role <span class="required">*</span></label>
                        <select name="role" required>
                            <option value="anggota"<?php echo ($u['role']=='anggota'?' selected':''); ?>>Anggota</option>
                            <option value="supervisor"<?php echo ($u['role']=='supervisor'?' selected':''); ?>>Supervisor</option>
                            <option value="admin"<?php echo ($u['role']=='admin'?' selected':''); ?>>Admin</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Password Baru</label>
                        <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah password">
                        <div class="form-help">Isi hanya jika ingin mengganti password</div>
                    </div>

                    <div class="btn-group">
                        <a href="users.php" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">💾 Simpan Perubahan</button>
                    </div>
                </form>
            </div>

            <!-- Info & Tasks Section -->
            <div>
                <!-- User Info Card -->
                <div class="card" style="margin-bottom: 2rem;">
                    <div class="card-header">
                        <h2>ℹ️ Info User</h2>
                    </div>

                    <div class="info-item">
                        <div class="info-label">User ID</div>
                        <div class="info-value">#<?php echo e($u['id']); ?></div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Role Saat Ini</div>
                        <div class="info-value">
                            <span class="role-badge role-<?php echo e($u['role']); ?>">
                                <?php echo e($u['role']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-label">Total Tasks</div>
                        <div class="info-value"><?php echo count($assignedTasks); ?> tasks</div>
                    </div>
                </div>

                <!-- Assigned Tasks Card -->
                <div class="card">
                    <div class="card-header">
                        <h2>📋 Tasks Assigned</h2>
                    </div>

                    <?php if(count($assignedTasks) > 0): ?>
                    <ul class="tasks-list">
                        <?php foreach($assignedTasks as $task): ?>
                        <li class="task-item">
                            <div class="task-header">
                                <div>
                                    <div class="task-title"><?php echo e($task['judul']); ?></div>
                                    <div class="task-project">📁 <?php echo e($task['project_name']); ?></div>
                                </div>
                                <span class="status-badge status-<?php echo e($task['status']); ?>">
                                    <?php echo e($task['status']); ?>
                                </span>
                            </div>
                            <div class="task-progress">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo (int)$task['progress']; ?>%"></div>
                                </div>
                                <span class="progress-text"><?php echo (int)$task['progress']; ?>%</span>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">📝</div>
                        <p>Tidak ada task yang di-assign</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</body>
</html>