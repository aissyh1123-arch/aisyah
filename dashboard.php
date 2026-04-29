<?php
$pageTitle = 'Dashboard';
require_once 'includes/header.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

$db = getDB();

// Stats
$totalCoaches = $db->query("SELECT COUNT(*) FROM coaches WHERE status='active'")->fetchColumn();
$totalSchools = $db->query("SELECT COUNT(*) FROM schools WHERE status='active'")->fetchColumn();
$totalStudents = $db->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();
$totalSchedules = $db->query("SELECT COUNT(*) FROM schedules WHERE status='active'")->fetchColumn();
$totalActivities = $db->query("SELECT COUNT(*) FROM activities")->fetchColumn();
$totalModules = $db->query("SELECT COUNT(*) FROM modules")->fetchColumn();

// Today's schedules
$todayDay = getDayNameIndonesia();
$todayDate = date('Y-m-d');
$todaySchedules = $db->query("
    SELECT sc.*, c.nickname as coach_name, s.name as school_name, cl.class_name
    FROM schedules sc
    JOIN coaches c ON sc.coach_id = c.id
    JOIN schools s ON sc.school_id = s.id
    JOIN classes cl ON sc.class_id = cl.id
    WHERE sc.status = 'active' AND sc.day = '$todayDay'
    ORDER BY sc.start_time
")->fetchAll();

// Get today's modules for each schedule
$todayModules = [];
try {
    $stmtMods = $db->prepare("
        SELECT m.*, c.nickname as coach_name
        FROM modules m
        JOIN coaches c ON m.coach_id = c.id
        WHERE m.module_date = ?
        ORDER BY c.nickname
    ");
    $stmtMods->execute([$todayDate]);
    $modsRaw = $stmtMods->fetchAll();
    // Group by schedule_id
    foreach ($modsRaw as $mod) {
        if ($mod['schedule_id']) {
            $todayModules[$mod['schedule_id']] = $mod;
        }
        // Also group by coach_id for schedules without module
        if (!isset($todayModules['coach_' . $mod['coach_id']])) {
            $todayModules['coach_' . $mod['coach_id']] = $mod;
        }
    }
} catch (Exception $e) {
    // Table might not exist yet
}

// Recent activities (last 7 days)
$recentActivities = $db->query("
    SELECT a.*, c.nickname as coach_name, s.name as school_name, cl.class_name
    FROM activities a
    JOIN coaches c ON a.coach_id = c.id
    JOIN schedules sc ON a.schedule_id = sc.id
    JOIN schools s ON sc.school_id = s.id
    JOIN classes cl ON sc.class_id = cl.id
    ORDER BY a.activity_date DESC, a.created_at DESC
    LIMIT 10
")->fetchAll();

// Coach class count for bar chart
$coachClassData = $db->query("
    SELECT c.nickname as label, COUNT(sc.id) as value
    FROM coaches c
    LEFT JOIN schedules sc ON c.id = sc.coach_id AND sc.status = 'active'
    WHERE c.status = 'active'
    GROUP BY c.id, c.nickname
    ORDER BY c.nickname
")->fetchAll();

// Attendance data for pie chart
$attData = $db->query("
    SELECT 
        SUM(CASE WHEN coach_status='tepat_waktu' THEN 1 ELSE 0 END) as tepat_waktu,
        SUM(CASE WHEN coach_status='terlambat' THEN 1 ELSE 0 END) as terlambat,
        SUM(CASE WHEN coach_status='tidak_hadir' THEN 1 ELSE 0 END) as tidak_hadir
    FROM activities
")->fetch();

// Schools list
$schools = $db->query("
    SELECT s.*, 
        (SELECT COUNT(*) FROM classes WHERE school_id=s.id) as class_count,
        (SELECT COUNT(*) FROM schedules WHERE school_id=s.id AND status='active') as schedule_count
    FROM schools s WHERE s.status='active' ORDER BY s.name
")->fetchAll();

// All schedules for calendar
$allSchedules = $db->query("
    SELECT sc.day, c.nickname as coach, s.name as school, 
        CONCAT(TIME_FORMAT(sc.start_time, '%H:%i'), '-', TIME_FORMAT(sc.end_time, '%H:%i')) as time
    FROM schedules sc
    JOIN coaches c ON sc.coach_id = c.id
    JOIN schools s ON sc.school_id = s.id
    WHERE sc.status = 'active'
")->fetchAll();

require_once 'includes/sidebar.php';
?>

<div class="content-area">
    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-chalkboard-teacher"></i></div>
            <div class="stat-info">
                <h3><?= $totalCoaches ?></h3>
                <p>Total Coach</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fas fa-school"></i></div>
            <div class="stat-info">
                <h3><?= $totalSchools ?></h3>
                <p>Sekolah Mitra</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-user-graduate"></i></div>
            <div class="stat-info">
                <h3><?= $totalStudents ?></h3>
                <p>Total Siswa</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple" style="background:linear-gradient(135deg,#f3e5f5,#ce93d8);"><i class="fas fa-book"></i></div>
            <div class="stat-info">
                <h3><?= $totalModules ?></h3>
                <p>Total Modul</p>
            </div>
        </div>
    </div>

    <!-- Today's Schedule -->
    <div class="card mb-3">
        <div class="card-header">
            <h3><i class="fas fa-clock" style="color:var(--secondary);margin-right:8px;"></i> Jadwal Hari Ini (<?= $todayDay ?>, <?= date('d/m/Y') ?>)</h3>
        </div>
        <div class="card-body">
            <?php if (empty($todaySchedules)): ?>
            <div class="empty-state" style="padding:30px;">
                <i class="fas fa-calendar-check" style="font-size:32px;"></i>
                <h4>Tidak ada jadwal hari ini</h4>
                <p>Semua coach libur hari ini. 🎉</p>
            </div>
            <?php else: ?>
            <div class="schedule-grid">
                <?php foreach ($todaySchedules as $ts): ?>
                <div class="schedule-card">
                    <span class="schedule-day"><?= $ts['day'] ?></span>
                    <h4><?= sanitize($ts['coach_name']) ?></h4>
                    <div class="schedule-detail">
                        <div><i class="fas fa-school"></i> <?= sanitize($ts['school_name']) ?></div>
                        <div><i class="fas fa-chalkboard"></i> <?= sanitize($ts['class_name']) ?></div>
                        <div><i class="fas fa-clock"></i> <?= formatTime($ts['start_time']) ?> - <?= formatTime($ts['end_time']) ?></div>
                        <?php
                        // Show module/materi for this schedule
                        $scheduleMod = $todayModules[$ts['id']] ?? ($todayModules['coach_' . $ts['coach_id']] ?? null);
                        if ($scheduleMod):
                        ?>
                        <div style="margin-top:8px;padding-top:8px;border-top:1px dashed #ddd;">
                            <div style="font-size:12px;color:#d32f2f;font-weight:600;">
                                <i class="fas fa-book"></i> Materi: <?= sanitize($scheduleMod['materi']) ?>
                            </div>
                            <?php if (!empty($scheduleMod['level'])): ?>
                            <div style="font-size:11px;margin-top:2px;">
                                <span class="badge <?= $scheduleMod['level'] === 'Beginner' ? 'badge-success' : ($scheduleMod['level'] === 'Intermediate' ? 'badge-warning' : 'badge-danger') ?>"><?= $scheduleMod['level'] ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($scheduleMod['link'])): ?>
                            <div style="margin-top:4px;">
                                <a href="<?= sanitize($scheduleMod['link']) ?>" target="_blank" style="font-size:11px;color:#d32f2f;text-decoration:none;">
                                    <i class="fas fa-external-link-alt"></i> Link Modul
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid-2">
        <!-- Chart: Coach vs Kelas -->
        <div class="card">
            <div class="card-header">
                <h3>📊 Jumlah Kelas per Coach</h3>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="barChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Chart: Attendance Pie -->
        <div class="card">
            <div class="card-header">
                <h3>📈 Statistik Kehadiran Coach</h3>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="pieChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Calendar -->
    <div class="calendar-container mt-3">
        <div class="calendar-header">
            <button class="btn btn-sm" style="background:rgba(255,255,255,0.2);color:white;border:none;" onclick="prevMonth()"><i class="fas fa-chevron-left"></i></button>
            <h3 id="calendarTitle"></h3>
            <button class="btn btn-sm" style="background:rgba(255,255,255,0.2);color:white;border:none;" onclick="nextMonth()"><i class="fas fa-chevron-right"></i></button>
        </div>
        <div class="calendar-grid" id="calendarGrid"></div>
    </div>

    <!-- Schools -->
    <div class="card mt-3">
        <div class="card-header">
            <h3><i class="fas fa-school" style="color:var(--primary);margin-right:8px;"></i> Sekolah Mitra</h3>
        </div>
        <div class="card-body">
            <div class="school-grid">
                <?php foreach ($schools as $school): ?>
                <div class="school-card">
                    <div class="school-icon"><i class="fas fa-school"></i>
                    </div>
                    <h4><?= sanitize($school['name']) ?></h4>
                    <div class="school-info">
                        <div><i class="fas fa-map-marker-alt"></i> <?= sanitize($school['address'] ?: '-') ?></div>
                        <div><i class="fas fa-phone"></i> <?= sanitize($school['phone'] ?: '-') ?></div>
                        <div><i class="fas fa-user"></i> <?= sanitize($school['contact_person'] ?: '-') ?></div>
                        <div><i class="fas fa-layer-group"></i> <?= $school['class_count'] ?> Kelas | <?= $school['schedule_count'] ?> Jadwal</div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

<?php
$extraScripts = '
<script>
var scheduleData = ' . json_encode($allSchedules) . ';
var coachClassData = ' . json_encode($coachClassData) . ';
var attendanceData = [
    {label: "Tepat Waktu", value: ' . (int)($attData['tepat_waktu'] ?? 0) . '},
    {label: "Terlambat", value: ' . (int)($attData['terlambat'] ?? 0) . '},
    {label: "Tidak Hadir", value: ' . (int)($attData['tidak_hadir'] ?? 0) . '}
];
</script>
';

require_once 'includes/footer.php';
?>