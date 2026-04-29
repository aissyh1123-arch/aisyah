<?php
$pageTitle = 'Coach';
require_once 'includes/header.php';

$db = getDB();
$coachId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($coachId === 0) {
    // Show all coaches list
    $coaches = $db->query("
        SELECT c.*, 
            (SELECT COUNT(*) FROM schedules WHERE coach_id=c.id AND status='active') as schedule_count,
            (SELECT COUNT(DISTINCT school_id) FROM schedules WHERE coach_id=c.id AND status='active') as school_count
        FROM coaches c WHERE c.status='active' ORDER BY c.name
    ")->fetchAll();
    $pageTitle = 'Daftar Coach';
} else {
    // Get coach info
    $stmt = $db->prepare("SELECT * FROM coaches WHERE id = ?");
    $stmt->execute([$coachId]);
    $coach = $stmt->fetch();

    if (!$coach) {
        redirect('coach.php');
    }

    $pageTitle = $coach['nickname'];

    // Get schedules
    $stmt = $db->prepare("
        SELECT sc.*, s.name as school_name, cl.class_name
        FROM schedules sc
        JOIN schools s ON sc.school_id = s.id
        JOIN classes cl ON sc.class_id = cl.id
        WHERE sc.coach_id = ? AND sc.status = 'active'
        ORDER BY FIELD(sc.day, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), sc.start_time
    ");
    $stmt->execute([$coachId]);
    $coachSchedules = $stmt->fetchAll();

    // Get recent activities (for materi tab)
    $stmt = $db->prepare("
        SELECT a.*, s.name as school_name, cl.class_name
        FROM activities a
        JOIN schedules sc ON a.schedule_id = sc.id
        JOIN schools s ON sc.school_id = s.id
        JOIN classes cl ON sc.class_id = cl.id
        WHERE a.coach_id = ?
        ORDER BY a.activity_date DESC
        LIMIT 15
    ");
    $stmt->execute([$coachId]);
    $recentActivities = $stmt->fetchAll();

    // Get coach notifications (from schedules table - reminder/notification columns)
    $stmt = $db->prepare("
        SELECT sc.*, s.name as school_name, cl.class_name
        FROM schedules sc
        JOIN schools s ON sc.school_id = s.id
        JOIN classes cl ON sc.class_id = cl.id
        WHERE sc.coach_id = ? AND sc.reminder_message IS NOT NULL
        ORDER BY sc.last_notified_at DESC, sc.updated_at DESC
        LIMIT 10
    ");
    $stmt->execute([$coachId]);
    $coachNotifs = $stmt->fetchAll();

    // Get modules for this coach (from modules table)
    $stmtModules = $db->prepare("
        SELECT m.*, s.name as school_name, cl.class_name
        FROM modules m
        LEFT JOIN schedules sc ON m.schedule_id = sc.id
        LEFT JOIN schools s ON sc.school_id = s.id
        LEFT JOIN classes cl ON sc.class_id = cl.id
        WHERE m.coach_id = ?
        ORDER BY m.module_date DESC
    ");
    $stmtModules->execute([$coachId]);
    $coachModules = $stmtModules->fetchAll();

    // Stats
    $stmtStats = $db->prepare("SELECT COUNT(*) FROM activities WHERE coach_id = ?");
    $stmtStats->execute([$coachId]);
    $totalActivities = $stmtStats->fetchColumn();

    $stmtStats = $db->prepare("SELECT COUNT(*) FROM activities WHERE coach_id = ? AND coach_status = 'tepat_waktu'");
    $stmtStats->execute([$coachId]);
    $tepatWaktu = $stmtStats->fetchColumn();

    $disciplineRate = $totalActivities > 0 ? round(($tepatWaktu / $totalActivities) * 100) : 0;
}

require_once 'includes/sidebar.php';
?>

<div class="content-area">
<?php if ($coachId === 0): ?>
    <!-- All Coaches List -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-users" style="color:var(--primary);margin-right:8px;"></i> Semua Coach</h3>
        </div>
        <div class="card-body">
            <div class="school-grid">
                <?php foreach ($coaches as $c): ?>
                <a href="coach.php?id=<?= $c['id'] ?>" style="text-decoration:none;">
                    <div class="school-card" style="border-left-color:var(--secondary);cursor:pointer;">
                        <div class="school-icon" style="background:linear-gradient(135deg, var(--secondary), var(--secondary-dark));">
                            <?= strtoupper(substr($c['nickname'], 4, 1) ?: substr($c['name'], 0, 1)) ?>
                        </div>
                        <h4><?= sanitize($c['nickname']) ?></h4>
                        <div class="school-info">
                            <div><i class="fas fa-user"></i> <?= sanitize($c['name']) ?></div>
                            <div><i class="fas fa-phone"></i> <?= sanitize($c['phone'] ?: '-') ?></div>
                            <div><i class="fas fa-key"></i> <?= sanitize($c['unique_code'] ?: '-') ?></div>
                            <div><i class="fas fa-calendar"></i> <?= $c['schedule_count'] ?> Jadwal | <?= $c['school_count'] ?> Sekolah</div>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- Coach Profile -->
    <div class="coach-profile">
        <div class="coach-banner"></div>
        <div class="coach-profile-info">
            <div class="coach-avatar-lg"><?= strtoupper(substr($coach['nickname'], 4, 1) ?: substr($coach['name'], 0, 1)) ?></div>
            <div class="coach-details">
                <h2><?= sanitize($coach['nickname']) ?></h2>
                <p><?= sanitize($coach['name']) ?> | <?= sanitize($coach['unique_code'] ?: '') ?> | <?= sanitize($coach['email'] ?: '') ?> | <?= sanitize($coach['phone'] ?: '') ?></p>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-calendar-check"></i></div>
            <div class="stat-info">
                <h3><?= count($coachSchedules) ?></h3>
                <p>Jadwal Aktif</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fas fa-clipboard-list"></i></div>
            <div class="stat-info">
                <h3><?= $totalActivities ?></h3>
                <p>Total Aktivitas</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info">
                <h3><?= $disciplineRate ?>%</h3>
                <p>Kedisiplinan</p>
            </div>
        </div>
    </div>

    <!-- Welcome Message -->
    <div class="alert alert-info mb-3">
        <i class="fas fa-hand-wave"></i>
        Selamat Datang<strong><?= sanitize($coach['nickname']) ?></strong>— Berikut adalah jadwal mengajar dan informasi aktivitas coach ini.
    </div>

    <!-- Tabs - Riwayat Aktivitas DIHAPUS -->
    <div class="tabs-wrapper">
        <div class="tabs">
            <button class="tab-btn active" data-tab="tab-jadwal">📅 Jadwal Mengajar</button>
            <button class="tab-btn" data-tab="tab-materi">📚 Materi</button>
            <button class="tab-btn" data-tab="tab-notif">🔔 Notifikasi</button>
        </div>

        <!-- Tab: Jadwal -->
        <div class="tab-content active" id="tab-jadwal">
            <div class="schedule-grid mt-2">
                <?php if (empty($coachSchedules)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h4>Belum ada jadwal</h4>
                    <p>Jadwal mengajar belum ditentukan.</p>
                </div>
                <?php else: ?>
                <?php foreach ($coachSchedules as $sc): ?>
                <div class="schedule-card">
                    <span class="schedule-day"><?= $sc['day'] ?></span>
                    <h4><?= sanitize($sc['school_name']) ?></h4>
                    <div class="schedule-detail">
                        <div><i class="fas fa-chalkboard"></i> <?= sanitize($sc['class_name']) ?></div>
                        <div><i class="fas fa-clock"></i> <?= formatTime($sc['start_time']) ?> - <?= formatTime($sc['end_time']) ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tab: Materi (Modul Ajaran dari tabel modules) -->
        <div class="tab-content" id="tab-materi">
            <div class="card mt-2">
                <div class="card-header">
                    <h3><i class="fas fa-book-open" style="color:var(--primary);margin-right:8px;"></i> Modul Ajaran</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($coachModules)): ?>
                    <div class="empty-state">
                        <i class="fas fa-book-open"></i>
                        <h4>Belum ada modul ajaran</h4>
                        <p>Admin belum menambahkan modul untuk Anda.</p>
                    </div>
                    <?php else: ?>
                    <div class="school-grid">
                        <?php foreach ($coachModules as $mod): ?>
                        <div class="school-card" style="border-left-color:var(--secondary);">
                            <div class="d-flex justify-between align-center mb-1">
                                <span class="badge badge-info"><?= formatDate($mod['module_date']) ?></span>
                                <span class="badge <?= $mod['level'] === 'Beginner' ? 'badge-success' : ($mod['level'] === 'Intermediate' ? 'badge-warning' : 'badge-danger') ?>"><?= $mod['level'] ?></span>
                            </div>
                            <h4><?= sanitize($mod['materi']) ?></h4>
                            <div class="school-info">
                                <div><i class="fas fa-school"></i> <?= sanitize($mod['school_name'] ?? '-') ?></div>
                                <div><i class="fas fa-chalkboard"></i> <?= sanitize($mod['class_name'] ?? '-') ?></div>
                                <?php if (!empty($mod['link'])): ?>
                                <div><i class="fas fa-external-link-alt"></i> <a href="<?= sanitize($mod['link']) ?>" target="_blank" style="color:#d32f2f;text-decoration:none;font-size:12px;">Link Modul</a></div>
                                <?php endif; ?>
                                <?php if (!empty($mod['description'])): ?>
                                <div><i class="fas fa-sticky-note"></i> <?= sanitize(mb_substr($mod['description'], 0, 80)) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tab: Notifikasi -->
        <div class="tab-content" id="tab-notif">
            <div class="card mt-2">
                <div class="card-header">
                    <h3><i class="fas fa-bell" style="color:var(--secondary);margin-right:8px;"></i> Notifikasi & Pengingat</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($coachNotifs)): ?>
                    <div class="empty-state">
                        <i class="fas fa-bell-slash"></i>
                        <h4>Tidak ada notifikasi</h4>
                        <p>Notifikasi dan pengingat jadwal akan muncul di sini.</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($coachNotifs as $notif): ?>
                    <?php
                        // Determine read status from notification_status column
                        $isRead = ($notif['notification_status'] === 'read');
                        // Determine notification type/icon based on notification_status and reminder_message content
                        $notifIcon = 'bell';
                        $notifColor = 'var(--info)';
                        $notifTitle = 'Pengingat Jadwal';
                        if ($notif['notification_status'] === 'pending') {
                            $notifIcon = 'exclamation-triangle';
                            $notifColor = 'var(--warning)';
                            $notifTitle = 'Menunggu Konfirmasi';
                        } elseif ($notif['notification_status'] === 'sent') {
                            $notifIcon = 'paper-plane';
                            $notifColor = 'var(--info)';
                            $notifTitle = 'Pengingat Terkirim';
                        } elseif ($notif['notification_status'] === 'read') {
                            $notifIcon = 'check-circle';
                            $notifColor = 'var(--success)';
                            $notifTitle = 'Sudah Dibaca';
                        }
                        // Check if message contains "belum diisi" for warning style
                        if (strpos($notif['reminder_message'] ?? '', 'belum diisi') !== false) {
                            $notifIcon = 'exclamation-triangle';
                            $notifColor = 'var(--danger)';
                            $notifTitle = 'Laporan Belum Diisi';
                        }
                    ?>
                    <div style="padding:14px 16px;border-bottom:1px solid #F5F5F5;<?= !$isRead ? 'background:#E3F2FD;border-left:3px solid var(--primary);' : '' ?>">
                        <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">
                            <i class="fas fa-<?= $notifIcon ?>" style="color:<?= $notifColor ?>;"></i>
                            <strong style="font-size:14px;"><?= sanitize($notifTitle) ?></strong>
                            <?php if (!$isRead): ?>
                            <span class="badge badge-danger" style="font-size:9px;">Baru</span>
                            <?php endif; ?>
                        </div>
                        <p style="font-size:13px;color:var(--text-secondary);margin-bottom:4px;">
                            <?= sanitize($notif['reminder_message'] ?? 'Tidak ada pesan') ?>
                        </p>
                        <div style="display:flex;align-items:center;gap:12px;margin-top:4px;">
                            <small style="color:var(--text-light);">
                                <i class="fas fa-school"></i> <?= sanitize($notif['school_name']) ?> — <?= sanitize($notif['class_name']) ?>
                            </small>
                            <small style="color:var(--text-light);">
                                <i class="fas fa-clock"></i> <?= $notif['day'] ?>, <?= formatTime($notif['start_time']) ?> - <?= formatTime($notif['end_time']) ?>
                            </small>
                            <?php if ($notif['last_notified_at']): ?>
                            <small style="color:var(--text-light);">
                                <i class="fas fa-calendar"></i> <?= formatDate($notif['last_notified_at']) ?>
                            </small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>