<?php
require '../config.php';
require '../helpers.php';
if(!is_logged_in()) header('Location: ../login.php');
$user = current_user();
if($user['role'] !== 'admin' && $user['role'] !== 'supervisor') { 
    header('Location: ../index.php');
    exit; 
}

$user_id = $_GET['user_id'] ?? null;
if (!$user_id) {
    header('Location: users.php');
    exit;
}

// Get user info
$userStmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$userStmt->execute([$user_id]);
$userData = $userStmt->fetch();

if (!$userData) {
    header('Location: users.php');
    exit;
}

// Get logs with task and project info
$logsStmt = $pdo->prepare('
    SELECT l.*, t.judul, p.nama as project_name 
    FROM logs l 
    JOIN tasks t ON t.id = l.task_id 
    JOIN projects p ON p.id = t.project_id 
    WHERE l.user_id = ? 
    ORDER BY l.tanggal DESC
');
$logsStmt->execute([$user_id]);
$logs = $logsStmt->fetchAll();

// Handle PDF Download
if($_GET['action'] ?? null === 'download_pdf') {
    require_once '../vendor/autoload.php';
    $mpdf = new \Mpdf\Mpdf(['format' => 'A4']);

    // Header & Identitas
    $html = '
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; }
        .header { font-weight: bold; font-size: 16px; margin-bottom: 8px; }
        .subheader { font-size: 13px; margin-bottom: 8px; }
        .identitas, .table-log, .table-cpmk { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .identitas td { padding: 4px 8px; border: 1px solid #333; }
        .table-log th, .table-log td, .table-cpmk th, .table-cpmk td { border: 1px solid #333; padding: 6px; vertical-align: top; }
        .table-log th { background: #e5e7eb; }
        .table-cpmk th { background: #e5e7eb; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .img-bukti { width: 300px; height: 200px; object-fit: cover; border-radius: 6px; border: 1px solid #ccc; }
    </style>
    <div class="header">LOGBOOK PROJECT - BNTG. DEV - PT PENGEMBANG APLIKASI KITA</div>
    <div class="subheader">Jl. Kauman no 2, Grobogan, Jawa Tengah - Indonesia<br>Telp. (0292) 658482, Email: bintang@linkbit.net.id, Website: bnt.my.id</div>
    <table class="identitas">
        <tr>
            <td>Nama</td><td>'.e($userData['nama']).'</td>
        </tr>
        <tr>
            <td>NPM</td><td>'.e($userData['username']).'</td>
        </tr>

    </table>
   
    ';

    // Tabel Logbook
    $html .= '
    <table class="table-log">
        <tr>
            <th>Tanggal</th>
            <th>Jabatan</th>
            <th>Progress LOG</th>
            <th>Bukti</th>
        </tr>';
    foreach($logs as $log) {
        $jam_kerja = '-';
        if($log['jam_mulai'] && $log['jam_selesai']) {
            $mulai = new DateTime($log['jam_mulai']);
            $selesai = new DateTime($log['jam_selesai']);
            $interval = $mulai->diff($selesai);
            $jam_kerja = $interval->format('%h:%i');
        }
        $html .= '<tr>
            <td>'.e($log['tanggal']).'<br>Waktu: '.e($jam_kerja).' jam</td>
            <td>'.e($log['judul']).'</td>
            <td>'.nl2br(e($log['deskripsi'])).'</td>
            <td class="center">';
        if($log['bukti']) {
            $imgPath = '../uploads/' . $log['bukti'];
            if(file_exists($imgPath)) {
                $html .= '<img src="'.$imgPath.'" class="img-bukti">';
            } else {
                $html .= 'Tidak ada bukti';
            }
        } else {
            $html .= 'Tidak ada bukti';
        }
        $html .= '</td>
        </tr>';
    }
    $html .= '</table>';

    $mpdf->WriteHTML($html);
    $mpdf->Output('Logbook_'.$userData['username'].'.pdf', 'D');
    exit;
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Log - <?php echo e($userData['nama']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--light);
            color: var(--text);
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

        /* Main Container */
        main {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
        }

        /* User Info Card */
        .user-info {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }

        .info-item h3 {
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .info-item p {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--primary);
        }

        /* Actions */
        .actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.2s;
            box-shadow: var(--shadow);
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

        .btn-success {
            background: var(--success);
        }

        .btn-success:hover {
            background: #059669;
        }

        /* Section */
        section {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
        }

        section h2 {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border);
        }

        /* Log Card */
        .log-card {
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            transition: all 0.2s;
        }

        .log-card:hover {
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
            transform: translateY(-2px);
        }

        .log-card-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .log-badge {
            display: inline-block;
            background: var(--secondary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .log-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .log-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin: 1rem 0;
        }

        .meta-item {
            display: flex;
            flex-direction: column;
        }

        .meta-label {
            font-size: 0.85rem;
            color: var(--text-light);
            font-weight: 600;
            margin-bottom: 0.25rem;
        }

        .meta-value {
            font-size: 0.95rem;
            color: var(--text);
            font-weight: 600;
        }

        .progress-section {
            margin: 1.5rem 0;
        }

        .progress-bar {
            width: 100%;
            height: 10px;
            background: var(--border);
            border-radius: 5px;
            overflow: hidden;
            margin-top: 0.5rem;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transition: width 0.3s ease;
        }

        .description-section {
            margin: 1.5rem 0;
            padding: 1rem;
            background: var(--light);
            border-left: 4px solid var(--primary);
            border-radius: 4px;
        }

        .section-title {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .description-text {
            color: var(--text);
            line-height: 1.6;
            font-size: 0.95rem;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .bukti-section {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 2px solid var(--border);
        }

        .bukti-container {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .bukti-item {
            position: relative;
            overflow: hidden;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: var(--shadow);
        }

        .bukti-item:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-lg);
        }

        .bukti-item img {
            width: 300px;
            height: 400px;
            object-fit: cover;
            display: block;
        }

        .bukti-item.pdf {
            width: 300px;
            height: 400px;
            background: var(--light);
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid var(--border);
        }

        .bukti-item.pdf i {
            font-size: 4rem;
            color: var(--primary);
        }

        .no-logs {
            text-align: center;
            padding: 3rem 1rem;
            color: var(--text-light);
        }

        .no-logs i {
            font-size: 3rem;
            display: block;
            margin-bottom: 1rem;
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
            background-color: rgba(0, 0, 0, 0.7);
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            border-radius: 12px;
            max-width: 90vw;
            max-height: 90vh;
            overflow: auto;
            position: relative;
        }

        .modal-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: white;
            border: none;
            font-size: 2rem;
            cursor: pointer;
            z-index: 1001;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.2s;
        }

        .modal-close:hover {
            background: var(--light);
            transform: rotate(90deg);
        }

        .modal img {
            max-width: 100%;
            height: auto;
            display: block;
        }

        /* Print Styles */
        @media print {
            body { background: white; }
            header, .actions { display: none; }
            .log-card { box-shadow: none; border: 1px solid #ddd; page-break-inside: avoid; }
        }

        /* Responsive */
        @media (max-width: 768px) {
            main { padding: 1rem; }
            .user-info { grid-template-columns: 1fr; padding: 1.5rem; }
            section { padding: 1.5rem; }
            .log-meta-grid { grid-template-columns: 1fr; }
            .bukti-item img { width: 100%; height: auto; aspect-ratio: 3/4; }
            .bukti-item.pdf { width: 100%; }
        }

        @media (max-width: 480px) {
            h1 { font-size: 1.1rem; }
            .log-title { font-size: 1.1rem; }
            .log-badge { font-size: 0.75rem; }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <h1>📋 Progress Log</h1>
            <a href="users.php" style="text-decoration: none; color: var(--primary); font-weight: 500;">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </header>

    <main>
        <!-- User Info -->
        <div class="user-info">
            <div class="info-item">
                <h3>Nama Lengkap</h3>
                <p><?php echo e($userData['nama'] ?: $userData['username']); ?></p>
            </div>
            <div class="info-item">
                <h3>Username</h3>
                <p><?php echo e($userData['username']); ?></p>
            </div>
            <div class="info-item">
                <h3>Role</h3>
                <p><?php echo ucfirst($userData['role']); ?></p>
            </div>
            <div class="info-item">
                <h3>Total Logs</h3>
                <p><?php echo count($logs); ?></p>
            </div>
        </div>

        <!-- Actions -->
        <div class="actions">
            <a href="?user_id=<?php echo e($user_id); ?>&action=download_pdf" class="btn btn-success">
                <i class="fas fa-download"></i> Download HTML
            </a>
            <!-- Action view MPDF -->
             <a href="?user_id=<?php echo e($user_id); ?>&action=download_pdf" class="btn btn-success">
                <i class="fas fa-file-pdf"></i> Download PDF
            </a>
            <button onclick="window.print()" class="btn btn-secondary">
                <i class="fas fa-print"></i> Cetak / Save PDF
            </button>
        </div>

        <!-- Logs -->
        <section>
            <h2 class="mb-4 font-bold text-lg text-primary">Laporan Logbook</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-300">
                    <thead>
                        <tr class="bg-blue-600 text-white">
                            <!-- <th class="border px-4 py-2">No</th> -->
                            <th class="border px-4 py-2">Tanggal</th>
                            <th class="border px-4 py-2">Waktu</th>
                            <th class="border px-4 py-2">Deskripsi</th>
                            <th class="border px-4 py-2">Progress (%)</th>
                            <th class="border px-4 py-2">Bukti</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($logs as $log): 
                            $jam_kerja = '-';
                            if($log['jam_mulai'] && $log['jam_selesai']) {
                                $mulai = new DateTime($log['jam_mulai']);
                                $selesai = new DateTime($log['jam_selesai']);
                                $interval = $mulai->diff($selesai);
                                $jam_kerja = $interval->format('%h:%i');
                            }
                        ?>
                        <tr>
                            <td class="border px-4 py-2 align-top"><?php echo e($log['tanggal']); ?></td>
                            <td class="border px-4 py-2 align-top">
                                <?php echo e($log['jam_mulai'] ?? '-'); ?> - <?php echo e($log['jam_selesai'] ?? '-'); ?><br>
                                <span class="text-xs text-gray-500">Durasi: <?php echo e($jam_kerja); ?> jam</span>
                            </td>
                            <td class="border px-4 py-2 align-top"><?php echo nl2br(e($log['deskripsi'])); ?></td>
                            <td class="border px-4 py-2 align-top text-center font-bold"><?php echo e($log['progress_after']); ?>%</td>
                            <td class="border px-4 py-2 align-top">
                                <?php if($log['bukti']): ?>
                                    <img src="../uploads/<?php echo e($log['bukti']); ?>" alt="Bukti" style="width:300px;height:200px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;">
                                <?php else: ?>
                                    <span class="text-gray-400">Tidak ada bukti</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <!-- Modal Preview -->
    <div id="buktiModal" class="modal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal()">&times;</button>
            <div id="modalBody"></div>
        </div>
    </div>

    <script>
        function openModal(filename) {
            const ext = filename.split('.').pop().toLowerCase();
            const modalBody = document.getElementById('modalBody');
            
            if(['jpg', 'jpeg', 'png', 'gif'].includes(ext)) {
                modalBody.innerHTML = '<img src="../uploads/' + filename + '" style="width: 100%; height: auto;">';
            } else if(ext === 'pdf') {
                modalBody.innerHTML = '<embed src="../uploads/' + filename + '" type="application/pdf" width="100%" height="800">';
            }
            
            document.getElementById('buktiModal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('buktiModal').classList.remove('active');
        }

        document.getElementById('buktiModal').addEventListener('click', function(e) {
            if(e.target === this) closeModal();
        });

        document.addEventListener('keydown', function(e) {
            if(e.key === 'Escape') closeModal();
        });
    </script>
</body>
</html>