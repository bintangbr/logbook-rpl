<?php
require 'config.php';
if(!is_logged_in()) header('Location: login.php');
$user = current_user();

// Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_log'])){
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
    header('Location: index.php');
    exit;
}

// fetch projects, tasks, summary
$projects = $pdo->query('SELECT * FROM projects ORDER BY created_at DESC')->fetchAll();
$tasks = $pdo->prepare('SELECT t.*, u.nama as assignee, p.nama as project_name FROM tasks t LEFT JOIN users u ON u.id=t.assigned_to LEFT JOIN projects p ON p.id=t.project_id');
$tasks->execute();
$tasks = $tasks->fetchAll();

// Tasks for dropdown - filter by role
if($user['role'] === 'admin' || $user['role'] === 'supervisor'){
    // Admin/supervisor bisa assign log ke semua task
    $tasksList = $pdo->query('SELECT t.id, t.judul, p.nama as project_name FROM tasks t JOIN projects p ON p.id=t.project_id')->fetchAll();
} else {
    // User hanya bisa isi log untuk task yang di-assign ke dirinya
    $tasksList = $pdo->prepare('SELECT t.id, t.judul, p.nama as project_name FROM tasks t JOIN projects p ON p.id=t.project_id WHERE t.assigned_to = ?');
    $tasksList->execute([$user['id']]);
    $tasksList = $tasksList->fetchAll();
}

// Progress per anggota - weekly logs from project start to end
$startDate = date('Y-m-d', strtotime('-12 weeks'));
$endDate = date('Y-m-d');

if($user['role'] === 'admin' || $user['role'] === 'supervisor'){
    $progressStmt = $pdo->query("
        SELECT 
            DATE(DATE_SUB(l.tanggal, INTERVAL WEEKDAY(l.tanggal) DAY)) as week_start,
            u.id,
            u.nama,
            COUNT(l.id) as log_count,
            AVG(l.progress_after) as avg_progress
        FROM logs l
        JOIN users u ON u.id = l.user_id
        WHERE l.tanggal BETWEEN '$startDate' AND '$endDate'
        GROUP BY week_start, u.id, u.nama
        ORDER BY week_start DESC, u.nama
    ");
} else {
    $progressStmt = $pdo->query("
        SELECT 
            DATE(DATE_SUB(l.tanggal, INTERVAL WEEKDAY(l.tanggal) DAY)) as week_start,
            u.id,
            u.nama,
            COUNT(l.id) as log_count,
            AVG(l.progress_after) as avg_progress
        FROM logs l
        JOIN users u ON u.id = l.user_id
        WHERE l.user_id = ".$user['id']." AND l.tanggal BETWEEN '$startDate' AND '$endDate'
        GROUP BY week_start, u.id, u.nama
        ORDER BY week_start DESC, u.nama
    ");
}
$progressData = $progressStmt->fetchAll();

// Format data for weekly chart
$weeklyData = [];
foreach($progressData as $row){
    $week = $row['week_start'];
    if(!isset($weeklyData[$week])) $weeklyData[$week] = [];
    $weeklyData[$week][] = $row;
}
ksort($weeklyData);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Logbook</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        h1 {
            font-size: 1.5rem;
            color: var(--primary);
            font-weight: 700;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 0.95rem;
        }

        nav span {
            color: var(--text);
            font-weight: 500;
        }

        nav a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }

        nav a:hover {
            color: var(--primary-dark);
        }

        /* Main Container */
        main {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
        }

        /* Cards Grid */
        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .card h3 {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .card p {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary);
        }

        /* Section */
        section {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        section h2 {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border);
        }

        /* Chart Container */
        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 1rem;
        }

        /* Table */
        .table-container {
            overflow-x: auto;
            margin-top: 1rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        thead {
            background: var(--light);
        }

        th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text);
            border-bottom: 2px solid var(--border);
            white-space: nowrap;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid var(--border);
        }

        tbody tr {
            transition: background 0.2s;
        }

        tbody tr:hover {
            background: var(--light);
        }

        /* Buttons */
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-top: 1rem;
        }

        .btn {
            display: inline-block;
            padding: 0.75rem 1.5rem;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.2s;
            box-shadow: var(--shadow);
            text-align: center;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
            box-shadow: var(--shadow-lg);
        }

        .btn-secondary {
            background: var(--secondary);
        }

        .btn-secondary:hover {
            background: #0891b2;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            animation: fadeIn 0.3s ease-out;
        }

        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            width: 100%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
            animation: slideUp 0.3s ease-out;
        }

        .modal-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            padding: 0;
            border: none;
            font-size: 1.5rem;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--text-light);
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: all 0.2s;
        }

        .close-btn:hover {
            background: var(--light);
            color: var(--text);
        }

        .modal-body {
            padding: 2rem;
        }

        /* Form Styles */
        form label {
            display: block;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--text);
            font-size: 0.9rem;
        }

        form input,
        form select,
        form textarea {
            width: 100%;
            padding: 0.75rem;
            margin-bottom: 1.25rem;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.95rem;
            font-family: inherit;
            transition: all 0.2s;
        }

        form input:focus,
        form select:focus,
        form textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        form textarea {
            resize: vertical;
            min-height: 100px;
        }

        form input[type="file"] {
            padding: 0.5rem;
        }

        .form-footer {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .form-footer button,
        .form-footer .btn {
            flex: 1;
        }

        .btn-cancel {
            background: var(--border);
            color: var(--text);
        }

        .btn-cancel:hover {
            background: #d1d5db;
        }

        /* Table Links */
        table a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            padding: 0.25rem 0.75rem;
            border-radius: 4px;
            transition: all 0.2s;
        }

        table a:hover {
            background: var(--primary);
            color: white;
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                padding: 1rem;
            }

            h1 {
                font-size: 1.25rem;
            }

            nav {
                font-size: 0.875rem;
            }

            main {
                padding: 1.5rem 1rem;
            }

            section {
                padding: 1.5rem;
            }

            .cards {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .card {
                padding: 1.5rem;
            }

            .card p {
                font-size: 2rem;
            }

            .chart-container {
                height: 250px;
            }

            th, td {
                padding: 0.75rem 0.5rem;
                font-size: 0.85rem;
            }

            .btn {
                padding: 0.625rem 1.25rem;
                font-size: 0.875rem;
                flex: 1 1 auto;
                min-width: 140px;
            }

            .modal-content {
                max-height: 95vh;
            }

            .modal-header {
                padding: 1.25rem 1.5rem;
            }

            .modal-body {
                padding: 1.5rem;
            }

            .form-footer {
                flex-direction: column;
            }
        }

        @media (max-width: 480px) {
            h1 {
                font-size: 1.1rem;
            }

            section h2 {
                font-size: 1.1rem;
            }

            .card p {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <h1>📊 Logbook Dashboard</h1>
            <nav>
                <span>Halo, <?php echo e($user['nama']?:$user['username']); ?></span>
                <span>|</span>
                <a href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <main>
                <!-- Action Buttons -->
        <section>
            <div class="actions">
                <button class="btn" onclick="openModal()">+ Tambah Log</button>
                <?php if($user['role'] === 'admin' || $user['role'] === 'supervisor'){ ?>
                <a class="btn btn-secondary" href="projects/list.php">Projects</a>
                <a class="btn btn-secondary" href="tasks/list.php">Tasks</a>
                    <a class="btn btn-secondary" href="admin/users.php">Manage Users</a>
                <?php } ?>
            </div>
        </section>
        <!-- Stats Cards -->
        <div class="cards">
            <div class="card">
                <h3>Total Projects</h3>
                <p><?php echo count($projects); ?></p>
            </div>
            <div class="card">
                <h3>Total Jabatan</h3>
                <p><?php echo count($tasks); ?></p>
            </div>
            <div class="card">
                <h3>Total Logs</h3>
                <?php
                if($user['role'] === 'admin' || $user['role'] === 'supervisor'){
                    $logCount = $pdo->query('SELECT COUNT(*) FROM logs')->fetchColumn();
                } else {
                    $stmt = $pdo->prepare('SELECT COUNT(*) FROM logs WHERE user_id = ?');
                    $stmt->execute([$user['id']]);
                    $logCount = $stmt->fetchColumn();
                }
                ?>
                <p><?php echo $logCount; ?></p>
                </div>
            <div class="card">
                <h3>Total Users</h3>
                <?php
                $userCount = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
                ?>
                <p><?php echo $userCount; ?></p>
            </div>
        </div>

        <!-- Progress Chart - Weekly Logs -->
        <section>
            <h2><?php echo ($user['role'] === 'admin' || $user['role'] === 'supervisor') ? 'Progress Tim per Minggu' : 'Progress Anda per Minggu'; ?> </h2>
            <div class="chart-container">
                <canvas id="chartProgress"></canvas>
            </div>
        </section>

        <!-- Recent Logs -->
        <section>
            <h2>Recent Logs</h2><button class="btn" onclick="location.reload()">⟳ Refresh</button>  <button class="btn" onclick="location.href='logs_summary.php'">📄 Laporan Lengkap</button>
                            <button class="btn" onclick="openModal()">+ Tambah Log</button>

            <div class="table-container">
                <form method="get" style="margin-bottom:1rem;">
                    <?php if($user['role'] === 'admin' || $user['role'] === 'supervisor'): ?>
                        <label for="user_filter" style="font-weight:600;">Filter User:</label>
                        <select name="user_id" id="user_filter" onchange="this.form.submit()" style="margin-left:8px;padding:6px;border-radius:6px;">
                            <option value="">-- Semua User --</option>
                            <?php
                            $userList = $pdo->query('SELECT id, nama, username FROM users')->fetchAll();
                            foreach($userList as $u) {
                                $selected = (isset($_GET['user_id']) && $_GET['user_id'] == $u['id']) ? 'selected' : '';
                                echo '<option value="'.e($u['id']).'" '.$selected.'>'.e($u['nama'] ?: $u['username']).'</option>';
                            }
                            ?>
                        </select>
                    <?php endif; ?>
                </form>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tanggal</th>
                            <th>Task</th>
                            <th>Deskripsi</th>
                            <th>Progress</th>
                            <th>Bukti</th>
                            <th>User</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Filter log sesuai role dan filter user
                        if($user['role'] === 'admin' || $user['role'] === 'supervisor'){
                            $filterUser = isset($_GET['user_id']) && $_GET['user_id'] ? intval($_GET['user_id']) : null;
                            if($filterUser){
                                $stmt = $pdo->prepare('SELECT l.*, t.judul, u.nama FROM logs l JOIN tasks t ON t.id = l.task_id JOIN users u ON u.id = l.user_id WHERE l.user_id = ? ORDER BY l.created_at DESC LIMIT 10');
                                $stmt->execute([$filterUser]);
                            } else {
                                $stmt = $pdo->query('SELECT l.*, t.judul, u.nama FROM logs l JOIN tasks t ON t.id = l.task_id JOIN users u ON u.id = l.user_id ORDER BY l.created_at DESC LIMIT 10');
                            }
                        } else {
                            $stmt = $pdo->prepare('SELECT l.*, t.judul, u.nama FROM logs l JOIN tasks t ON t.id = l.task_id JOIN users u ON u.id = l.user_id WHERE l.user_id = ? ORDER BY l.created_at DESC LIMIT 10');
                            $stmt->execute([$user['id']]);
                        }
                        $list = $stmt->fetchAll();
                        foreach($list as $r){
                            echo '<tr>';
                            echo '<td>'.e($r['id']).'</td>';
                            echo '<td>'.e($r['tanggal']).'</td>';
                            echo '<td>'.e($r['judul']).'</td>';
                            echo '<td>'.nl2br(e($r['deskripsi'])).'</td>';
                            echo '<td>'.e($r['progress_after']).'%</td>';
                            echo '<td>';
                            if($r['bukti']) {
                                $ext = strtolower(pathinfo($r['bukti'], PATHINFO_EXTENSION));
                                if(in_array($ext, ['jpg','jpeg','png','gif'])) {
                                    echo '<img src="uploads/'.e($r['bukti']).'" alt="Bukti" style="width:80px;height:60px;object-fit:cover;border-radius:4px;border:1px solid #e5e7eb;">';
                                } elseif($ext === 'pdf') {
                                    echo '<a href="uploads/'.e($r['bukti']).'" target="_blank">PDF</a>';
                                }
                            } else {
                                echo '-';
                            }
                            echo '</td>';
                            echo '<td>'.e($r['nama']).'</td>';
                            echo '</tr>';
                        }
                        ?>
                    </tbody>
                    <!-- Tombol Download Logbook PDF -->
                     <tfoot>
                        <tr>
                            <td colspan="7" style="text-align:right;">
                                <button class="btn" onclick="window.location.href='download_logbook.php<?php echo (isset($_GET['user_id']) ? '?user_id='.intval($_GET['user_id']) : ''); ?>'">📥 Download Logbook PDF</button>
                            </td>
                        </tr>
                    </tfoot>
                
                </table>
            </div>
        </section>


    </main>

    <!-- Modal Add Log -->
    <div id="logModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Tambah Log Harian</h2>
                <button type="button" class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="add_log" value="1">
                    
                    <label>Task *</label>
                    <select name="task_id" required>
                        <?php if(count($tasksList) === 1): ?>
        <option value="<?php echo e($tasksList[0]['id']); ?>" selected>
            <?php echo e($tasksList[0]['project_name'].' - '.$tasksList[0]['judul']); ?>
        </option>
    <?php else: ?>
        <option value="">-- Pilih Task --</option>
        <?php foreach($tasksList as $t): ?>
            <option value="<?php echo e($t['id']); ?>">
                <?php echo e($t['project_name'].' - '.$t['judul']); ?>
            </option>
        <?php endforeach; ?>
    <?php endif; ?>
                    </select>

                    <label>Tanggal *</label>
                    <input type="date" name="tanggal" required value="<?php echo date('Y-m-d'); ?>">

                    <label>Jam Mulai</label>
                    <input type="time" name="jam_mulai">

                    <label>Jam Selesai</label>
                    <input type="time" name="jam_selesai">

                    <label>Deskripsi</label>
                    <textarea name="deskripsi" placeholder="Jelaskan pekerjaan yang telah dilakukan..."></textarea>

                    <label>Progress Setelah Pekerjaan (%) *</label>
                    <input type="number" name="progress_after" min="0" max="100" value="0" required>

                    <label>Bukti (foto/pdf)</label>
                    <input type="file" name="bukti" accept="image/*,.pdf">

                    <div class="form-footer">
                        <button type="button" class="btn btn-cancel" onclick="closeModal()">Batal</button>
                        <button type="submit" class="btn">Simpan Log</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Prepare weekly data
        const weeklyChartData = <?php 
            $chartLabels = [];
            $chartDatasets = [];
            
            foreach($weeklyData as $week => $users){
                $chartLabels[] = date('d M Y', strtotime($week));
                foreach($users as $user_data){
                    $userId = $user_data['id'];
                    if(!isset($chartDatasets[$userId])){
                        $chartDatasets[$userId] = [
                            'label' => $user_data['nama'],
                            'data' => [],
                            'borderWidth' => 2,
                            'tension' => 0.4
                        ];
                    }
                    $chartDatasets[$userId]['data'][] = (float)$user_data['avg_progress'];
                }
            }
            
            // Fill missing weeks with null for users
            foreach($chartDatasets as $userId => &$dataset){
                $dataset['data'] = array_pad($dataset['data'], count($chartLabels), null);
            }
            
            echo json_encode([
                'labels' => $chartLabels,
                'datasets' => array_values($chartDatasets)
            ]);
        ?>;
        
        const ctx = document.getElementById('chartProgress');
        
        new Chart(ctx, {
            type: 'line',
            data: weeklyChartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        borderRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.parsed.y.toFixed(1) + '%';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        ticks: {
                            callback: function(value) {
                                return value + '%';
                            }
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        // Modal Functions
        function openModal() {
            document.getElementById('logModal').classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            document.getElementById('logModal').classList.remove('active');
            document.body.style.overflow = 'auto';
        }

        document.getElementById('logModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
</body>
</html>