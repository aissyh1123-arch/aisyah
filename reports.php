<?php
$pageTitle = 'Laporan';
require_once 'includes/header.php';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Coach tidak memiliki akses ke halaman laporan
if (isCoach()) {
    redirect('attendance.php');
}

$db = getDB();
$msg = '';
$msgType = '';

// ============================================================
// Handle POST actions untuk tabel Nilai Siswa
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            // Admin permanent delete: hapus grades_data untuk student tertentu
            case 'delete_student_grades_permanent':
                if (!isAdmin()) {
                    $msg = 'Tidak memiliki izin.';
                    $msgType = 'danger';
                    break;
                }
                $studentId = (int)($_POST['student_id'] ?? 0);
                $schoolId = (int)($_POST['school_id'] ?? 0);
                if (!$studentId || !$schoolId) {
                    $msg = 'Data tidak lengkap.';
                    $msgType = 'danger';
                    break;
                }

                // Ambil semua grade activities untuk sekolah ini
                $stmtActs = $db->prepare("
                    SELECT a.id, a.grades_data
                    FROM activities a
                    JOIN schedules sc ON a.schedule_id = sc.id
                    WHERE sc.school_id = ? AND a.activity_type = 'grade'
                ");
                $stmtActs->execute([$schoolId]);
                $actsList = $stmtActs->fetchAll();

                $removedCount = 0;
                foreach ($actsList as $act) {
                    if (empty($act['grades_data'])) continue;
                    $gradesArr = json_decode($act['grades_data'], true);
                    if (!is_array($gradesArr)) continue;

                    $newArr = [];
                    $changed = false;
                    foreach ($gradesArr as $gd) {
                        if ((int)$gd['student_id'] === $studentId) {
                            $changed = true;
                            $removedCount++;
                            continue;
                        }
                        $newArr[] = $gd;
                    }

                    if ($changed) {
                        $newJson = !empty($newArr) ? json_encode($newArr) : null;
                        $stmtUp = $db->prepare("UPDATE activities SET grades_data = ? WHERE id = ?");
                        $stmtUp->execute([$newJson, $act['id']]);
                    }
                }

                // Juga hapus dari student_progress
                $stmtProg = $db->prepare("
                    DELETE sp FROM student_progress sp
                    JOIN schedules sc ON sp.schedule_id = sc.id
                    WHERE sp.student_id = ? AND sc.school_id = ?
                ");
                $stmtProg->execute([$studentId, $schoolId]);

                $msg = 'Data nilai siswa berhasil dihapus permanen (' . $removedCount . ' entri dihapus).';
                $msgType = 'success';
                break;

            // Simpan perubahan CP/Nilai dari tabel Nilai Siswa (mirror grades.php save_rekap)
            case 'save_nilai_siswa_changes':
                if (!isCoach() && !isAdmin()) break;
                $schoolId = (int)($_POST['school_id'] ?? 0);
                $changesJson = $_POST['changes_json'] ?? '[]';
                $changes = json_decode($changesJson, true);

                if (!$schoolId || !is_array($changes) || empty($changes)) {
                    $msg = 'Tidak ada perubahan untuk disimpan.';
                    $msgType = 'warning';
                    break;
                }

                $updatedCount = 0;
                foreach ($changes as $ch) {
                    $activityId = (int)($ch['activity_id'] ?? 0);
                    $studentId = (int)($ch['student_id'] ?? 0);
                    $newCp = $ch['cp'] ?? '';
                    $newGrade = $ch['grade'] ?? '';

                    if (!$activityId || !$studentId) continue;

                    $stmtGet = $db->prepare("SELECT grades_data FROM activities WHERE id = ? AND activity_type = 'grade'");
                    $stmtGet->execute([$activityId]);
                    $row = $stmtGet->fetch();
                    if (!$row) continue;

                    $gradesArr = !empty($row['grades_data']) ? (json_decode($row['grades_data'], true) ?: []) : [];
                    $found = false;
                    foreach ($gradesArr as &$gd) {
                        if ((int)$gd['student_id'] === $studentId) {
                            $gd['cp'] = $newCp;
                            $gd['grade'] = $newGrade;
                            $found = true;
                            break;
                        }
                    }
                    unset($gd);

                    if (!$found) {
                        $gradesArr[] = [
                            'student_id' => $studentId,
                            'status' => 'hadir',
                            'cp' => $newCp,
                            'grade' => $newGrade
                        ];
                    }

                    $stmtUp = $db->prepare("UPDATE activities SET grades_data = ? WHERE id = ?");
                    $stmtUp->execute([json_encode($gradesArr), $activityId]);
                    $updatedCount++;
                }

                $msg = 'Perubahan nilai siswa berhasil disimpan! (' . $updatedCount . ' data diperbarui)';
                $msgType = 'success';
                break;
        }
    } catch (PDOException $e) {
        $msg = 'Error: ' . $e->getMessage();
        $msgType = 'danger';
    }
}

// ============================================================
// Coach attendance summary
// ============================================================
$coachAttendance = $db->query("
    SELECT c.nickname, 
        COUNT(a.id) as total_activities,
        SUM(CASE WHEN a.coach_status='tepat_waktu' THEN 1 ELSE 0 END) as tepat_waktu,
        SUM(CASE WHEN a.coach_status='terlambat' THEN 1 ELSE 0 END) as terlambat,
        SUM(CASE WHEN a.coach_status='tidak_hadir' THEN 1 ELSE 0 END) as tidak_hadir
    FROM coaches c
    LEFT JOIN activities a ON c.id = a.coach_id
    WHERE c.status = 'active'
    GROUP BY c.id, c.nickname
    ORDER BY c.nickname
")->fetchAll();

// ============================================================
// Student attendance summary
// ============================================================
$studentAttSummary = [];
$attActivities = $db->query("
    SELECT a.attendance_data, sc.class_id
    FROM activities a
    JOIN schedules sc ON a.schedule_id = sc.id
    WHERE a.attendance_data IS NOT NULL
")->fetchAll();

$classAttData = [];
foreach ($attActivities as $act) {
    $attendanceArr = json_decode($act['attendance_data'], true);
    if (!is_array($attendanceArr)) continue;
    $classId = $act['class_id'];
    if (!isset($classAttData[$classId])) {
        $classAttData[$classId] = ['total' => 0, 'hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
    }
    foreach ($attendanceArr as $att) {
        $classAttData[$classId]['total']++;
        $status = $att['status'] ?? '';
        if (isset($classAttData[$classId][$status])) {
            $classAttData[$classId][$status]++;
        }
    }
}

if (!empty($classAttData)) {
    $classIds = array_keys($classAttData);
    $placeholders = implode(',', array_fill(0, count($classIds), '?'));
    $stmtClasses = $db->prepare("
        SELECT cl.id, cl.class_name, s.name as school_name
        FROM classes cl
        JOIN schools s ON cl.school_id = s.id
        WHERE cl.id IN ($placeholders)
        ORDER BY s.name, cl.class_name
    ");
    $stmtClasses->execute($classIds);
    $classInfos = $stmtClasses->fetchAll();

    foreach ($classInfos as $ci) {
        $data = $classAttData[$ci['id']];
        $studentAttSummary[] = [
            'school_name' => $ci['school_name'],
            'class_name' => $ci['class_name'],
            'total' => $data['total'],
            'hadir' => $data['hadir'],
            'izin' => $data['izin'],
            'sakit' => $data['sakit'],
            'alpha' => $data['alpha']
        ];
    }
}

// ============================================================
// Schedule report
// ============================================================
$scheduleReport = $db->query("
    SELECT sc.day, sc.start_time, sc.end_time, c.nickname as coach_name, s.name as school_name, cl.class_name
    FROM schedules sc
    JOIN coaches c ON sc.coach_id = c.id
    JOIN schools s ON sc.school_id = s.id
    JOIN classes cl ON sc.class_id = cl.id
    WHERE sc.status = 'active'
    ORDER BY FIELD(sc.day, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), sc.start_time
")->fetchAll();

// ============================================================
// Student Progress / Nilai Siswa
// PERBAIKAN: Sinkron dengan grades.php "Progress Nilai Siswa"
// - Kolom P1-P4 mengikuti tanggal attendance (activity_type='activity')
// - Coach: filter yang sudah [SUBMITTED] (tidak tampil)
// - Admin: tampilkan semua data
// ============================================================
$selectedSchoolId = isset($_GET['school_id']) ? (int)$_GET['school_id'] : 0;

// Get list of schools yang punya grade data
if (isAdmin()) {
    // Admin: semua sekolah yang pernah ada grade activity
    $schoolsWithProgress = $db->query("
        SELECT DISTINCT s.id, s.name
        FROM schools s
        JOIN classes cl ON cl.school_id = s.id
        JOIN schedules sc ON sc.class_id = cl.id AND sc.status = 'active'
        JOIN activities a ON a.schedule_id = sc.id AND a.activity_type = 'grade' AND a.grades_data IS NOT NULL
        ORDER BY s.name
    ")->fetchAll();
} else {
    // Coach: hanya sekolah dengan grade activity yang belum di-submit DAN milik coach ini
    $coachIdCurrent = getCoachId() ?: 0;
    $stmtSch = $db->prepare("
        SELECT DISTINCT s.id, s.name
        FROM schools s
        JOIN classes cl ON cl.school_id = s.id
        JOIN schedules sc ON sc.class_id = cl.id AND sc.status = 'active'
        JOIN activities a ON a.schedule_id = sc.id AND a.activity_type = 'grade' AND a.grades_data IS NOT NULL
        WHERE sc.coach_id = ?
          AND (a.notes IS NULL OR a.notes NOT LIKE '%[SUBMITTED]%')
        ORDER BY s.name
    ");
    $stmtSch->execute([$coachIdCurrent]);
    $schoolsWithProgress = $stmtSch->fetchAll();
}

// Build progress data per school
$progressByStudent = [];
$selectedSchoolName = '';
$weekDates = [];

if ($selectedSchoolId > 0) {
    foreach ($schoolsWithProgress as $school) {
        if ($school['id'] == $selectedSchoolId) {
            $selectedSchoolName = $school['name'];
            break;
        }
    }

    // Get all students in this school
    $stmtStudents = $db->prepare("
        SELECT st.id, st.name, cl.class_name, cl.id as class_id
        FROM students st
        JOIN classes cl ON st.class_id = cl.id
        WHERE cl.school_id = ? AND st.status = 'active'
        ORDER BY cl.class_name, st.name
    ");
    $stmtStudents->execute([$selectedSchoolId]);
    $schoolStudents = $stmtStudents->fetchAll();

    // Get attendance dates (untuk menentukan P1-P4)
    // Coach: filter yang [SUBMITTED], Admin: semua
    if (isAdmin()) {
        $stmtAttDates = $db->prepare("
            SELECT DISTINCT a.activity_date
            FROM activities a
            JOIN schedules sc ON a.schedule_id = sc.id
            WHERE sc.school_id = ?
              AND (a.activity_type = 'activity' OR a.activity_type = 'grade')
            ORDER BY a.activity_date ASC
        ");
        $stmtAttDates->execute([$selectedSchoolId]);
    } else {
        $coachIdCurrent = getCoachId() ?: 0;
        $stmtAttDates = $db->prepare("
            SELECT DISTINCT a.activity_date
            FROM activities a
            JOIN schedules sc ON a.schedule_id = sc.id
            WHERE sc.school_id = ? AND sc.coach_id = ?
              AND (a.activity_type = 'activity' OR a.activity_type = 'grade')
              AND (a.notes IS NULL OR a.notes NOT LIKE '%[SUBMITTED]%')
            ORDER BY a.activity_date ASC
        ");
        $stmtAttDates->execute([$selectedSchoolId, $coachIdCurrent]);
    }
    $attendanceDates = $stmtAttDates->fetchAll(PDO::FETCH_COLUMN);
    $weekDates = array_slice($attendanceDates, 0, 4);

    // Get grade activities
    if (isAdmin()) {
        $stmtGradeActs = $db->prepare("
            SELECT a.id, a.activity_date, a.grades_data, a.schedule_id, a.coach_id, a.notes,
                   sc.class_id, cl.class_name, c.nickname as coach_name
            FROM activities a
            JOIN schedules sc ON a.schedule_id = sc.id
            JOIN classes cl ON sc.class_id = cl.id
            JOIN coaches c ON a.coach_id = c.id
            WHERE sc.school_id = ? AND a.activity_type = 'grade' AND a.grades_data IS NOT NULL
            ORDER BY a.activity_date ASC, a.id DESC
        ");
        $stmtGradeActs->execute([$selectedSchoolId]);
    } else {
        $coachIdCurrent = getCoachId() ?: 0;
        $stmtGradeActs = $db->prepare("
            SELECT a.id, a.activity_date, a.grades_data, a.schedule_id, a.coach_id, a.notes,
                   sc.class_id, cl.class_name, c.nickname as coach_name
            FROM activities a
            JOIN schedules sc ON a.schedule_id = sc.id
            JOIN classes cl ON sc.class_id = cl.id
            JOIN coaches c ON a.coach_id = c.id
            WHERE sc.school_id = ? AND sc.coach_id = ?
              AND a.activity_type = 'grade' AND a.grades_data IS NOT NULL
              AND (a.notes IS NULL OR a.notes NOT LIKE '%[SUBMITTED]%')
            ORDER BY a.activity_date ASC, a.id DESC
        ");
        $stmtGradeActs->execute([$selectedSchoolId, $coachIdCurrent]);
    }
    $gradeActivities = $stmtGradeActs->fetchAll();

    // Deduplikasi grade activities per (class_id, activity_date) - ambil id tertinggi
    $seenKeys = [];
    $dedupedGradeActs = [];
    foreach ($gradeActivities as $ga) {
        $k = $ga['class_id'] . '_' . $ga['activity_date'];
        if (!isset($seenKeys[$k])) {
            $seenKeys[$k] = true;
            $dedupedGradeActs[] = $ga;
        }
    }
    $gradeActivities = $dedupedGradeActs;

    // Build per-student data
    foreach ($schoolStudents as $student) {
        $studentData = [
            'id' => $student['id'],
            'name' => $student['name'],
            'class_name' => $student['class_name'],
            'class_id' => $student['class_id'],
            'weeks' => []
        ];

        foreach ($weekDates as $attDate) {
            $foundGrade = null;
            foreach ($gradeActivities as $ga) {
                if ($ga['class_id'] != $student['class_id']) continue;
                if ($ga['activity_date'] !== $attDate) continue;

                $gradesArr = json_decode($ga['grades_data'], true);
                if (!is_array($gradesArr)) continue;
                foreach ($gradesArr as $gd) {
                    if ((int)$gd['student_id'] === (int)$student['id']) {
                        $foundGrade = [
                            'activity_id' => $ga['id'],
                            'date' => $ga['activity_date'],
                            'cp' => $gd['cp'] ?? '',
                            'grade' => $gd['grade'] ?? '',
                            'coach_name' => $ga['coach_name']
                        ];
                        break 2;
                    }
                }
            }

            if ($foundGrade) {
                $studentData['weeks'][] = $foundGrade;
            } else {
                // Cari activity_id jika ada grade activity untuk tanggal ini (utk edit)
                $actId = null;
                foreach ($gradeActivities as $ga) {
                    if ($ga['class_id'] == $student['class_id'] && $ga['activity_date'] === $attDate) {
                        $actId = $ga['id'];
                        break;
                    }
                }
                $studentData['weeks'][] = [
                    'activity_id' => $actId,
                    'date' => $attDate,
                    'cp' => '',
                    'grade' => '',
                    'coach_name' => ''
                ];
            }
        }

        $progressByStudent[] = $studentData;
    }
}

require_once 'includes/sidebar.php';
?>

<style>
.progress-nilai-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}
.progress-nilai-table th, .progress-nilai-table td {
    border: 1px solid #ddd;
    padding: 6px 8px;
    text-align: center;
    vertical-align: middle;
}
.progress-nilai-table th {
    background: var(--primary);
    color: white;
    font-weight: 600;
    font-size: 11px;
    white-space: nowrap;
}
.progress-nilai-table th.sub-header {
    background: #1565C0;
    font-size: 10px;
}
.progress-nilai-table td:nth-child(1),
.progress-nilai-table td:nth-child(2),
.progress-nilai-table td:nth-child(3) {
    text-align: left;
}
.progress-nilai-table tbody tr:nth-child(even) {
    background: #f8f9fa;
}
.progress-nilai-table tbody tr:hover {
    background: #e8f4fd;
}
.grade-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 700;
}
.grade-A { background: #d4edda; color: #155724; }
.grade-B { background: #d1ecf1; color: #0c5460; }
.grade-C { background: #fff3cd; color: #856404; }
.grade-D { background: #f8d7da; color: #721c24; }

.btn-simpan-sementara {
    background: #f0f0f0;
    color: #555;
    border: 1px solid #ddd;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.2s;
}
.btn-simpan-sementara:hover {
    background: #e0e0e0;
}
.btn-simpan-sementara.active {
    background: #1565C0;
    color: white;
    border-color: #1565C0;
}
.btn-delete-admin {
    background: #d32f2f;
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.2s;
}
.btn-delete-admin:hover {
    background: #b71c1c;
}
.nilai-action-btns {
    display: none;
}
.nilai-action-btns.show {
    display: flex;
    gap: 4px;
    justify-content: center;
}
.nilai-action-btns button {
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px 6px;
    border-radius: 4px;
    font-size: 13px;
    transition: background 0.2s;
}
.nilai-action-btns .btn-hapus { color: #d32f2f; }
.nilai-action-btns .btn-hapus:hover { background: #ffebee; }
</style>

<div class="content-area">
    <?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>" data-dismiss>
        <i class="fas fa-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
        <?= sanitize($msg) ?>
    </div>
    <?php endif; ?>

    <!-- Tabs -->
    <div class="tabs-wrapper">
        <div class="tabs">
            <button class="tab-btn active" data-tab="tab-sched-report">📅 Jadwal Coach</button>
            <button class="tab-btn" data-tab="tab-coach-att">👨‍🏫 Kehadiran Coach</button>
            <button class="tab-btn" data-tab="tab-student-att">👩‍🎓 Kehadiran Siswa</button>
        </div>

        <!-- Schedule Report -->
        <div class="tab-content active" id="tab-sched-report">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>Laporan Jadwal Coach</h3>
                </div>
                <div class="card-body" id="schedReportContent">
                    <div class="table-responsive">
                        <table id="schedReportTable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Hari</th>
                                    <th>Jam</th>
                                    <th>Coach</th>
                                    <th>Sekolah</th>
                                    <th>Kelas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($scheduleReport as $i => $sr): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><span class="badge badge-info"><?= $sr['day'] ?></span></td>
                                    <td><?= formatTime($sr['start_time']) ?> - <?= formatTime($sr['end_time']) ?></td>
                                    <td><strong><?= sanitize($sr['coach_name']) ?></strong></td>
                                    <td><?= sanitize($sr['school_name']) ?></td>
                                    <td><?= sanitize($sr['class_name']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Coach Attendance -->
        <div class="tab-content" id="tab-coach-att">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>Laporan Kehadiran Coach</h3>
                </div>
                <div class="card-body" id="coachAttContent">
                    <div class="table-responsive">
                        <table id="coachAttTable">
                            <thead>
                                <tr>
                                    <th>Coach</th>
                                    <th>Total Aktivitas</th>
                                    <th>Tepat Waktu</th>
                                    <th>Terlambat</th>
                                    <th>Tidak Hadir</th>
                                    <th>Kedisiplinan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($coachAttendance as $ca): ?>
                                <?php
                                $total = max((int)$ca['total_activities'], 1);
                                $pct = round(((int)$ca['tepat_waktu'] / $total) * 100);
                                ?>
                                <tr>
                                    <td><strong><?= sanitize($ca['nickname']) ?></strong></td>
                                    <td><?= $ca['total_activities'] ?></td>
                                    <td><span class="badge badge-success"><?= $ca['tepat_waktu'] ?></span></td>
                                    <td><span class="badge badge-warning"><?= $ca['terlambat'] ?></span></td>
                                    <td><span class="badge badge-danger"><?= $ca['tidak_hadir'] ?></span></td>
                                    <td>
                                        <div class="d-flex align-center gap-1">
                                            <div class="progress-bar" style="flex:1;">
                                                <div class="progress-fill <?= $pct >= 80 ? 'green' : ($pct >= 50 ? 'orange' : 'blue') ?>" style="width:<?= $pct ?>%"></div>
                                            </div>
                                            <span style="font-size:12px;font-weight:600;"><?= $pct ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Attendance -->
        <div class="tab-content" id="tab-student-att">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>Laporan Kehadiran Siswa per Kelas</h3>
                </div>
                <div class="card-body" id="studentAttContent">
                    <?php if (empty($studentAttSummary)): ?>
                    <div class="empty-state">
                        <i class="fas fa-chart-bar"></i>
                        <h4>Belum ada data kehadiran</h4>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table id="studentAttTable">
                            <thead>
                                <tr>
                                    <th>Sekolah</th>
                                    <th>Kelas</th>
                                    <th>Total Record</th>
                                    <th>Hadir</th>
                                    <th>Izin</th>
                                    <th>Sakit</th>
                                    <th>Alpha</th>
                                    <th>% Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($studentAttSummary as $sa): ?>
                                <?php $pct = $sa['total'] > 0 ? round(($sa['hadir'] / $sa['total']) * 100) : 0; ?>
                                <tr>
                                    <td><?= sanitize($sa['school_name']) ?></td>
                                    <td><?= sanitize($sa['class_name']) ?></td>
                                    <td><?= $sa['total'] ?></td>
                                    <td><span class="badge badge-success"><?= $sa['hadir'] ?></span></td>
                                    <td><span class="badge badge-info"><?= $sa['izin'] ?></span></td>
                                    <td><span class="badge badge-warning"><?= $sa['sakit'] ?></span></td>
                                    <td><span class="badge badge-danger"><?= $sa['alpha'] ?></span></td>
                                    <td>
                                        <div class="d-flex align-center gap-1">
                                            <div class="progress-bar" style="flex:1;">
                                                <div class="progress-fill <?= $pct >= 80 ? 'green' : ($pct >= 50 ? 'orange' : 'blue') ?>" style="width:<?= $pct ?>%"></div>
                                            </div>
                                            <span style="font-size:12px;font-weight:600;"><?= $pct ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Student Progress / Nilai Siswa - DIPINDAH KE student_recap.php -->
        <div class="tab-content" id="tab-student-progress" style="display:none;">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>📊 Laporan Nilai Siswa</h3>
                </div>
                <div class="card-body" id="progressContent" style="display:none;">
                    <!-- School Selection Filter -->
                    <div style="margin-bottom: 20px; padding: 15px; background: var(--bg-light, #f8f9fa); border-radius: 8px; border: 1px solid var(--border-color, #e0e0e0);">
                        <label for="schoolFilterProgress" style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px;">
                            <i class="fas fa-school"></i> Pilih Sekolah Mitra:
                        </label>
                        <div class="d-flex gap-1 align-center" style="flex-wrap: wrap;">
                            <select id="schoolFilterProgress" style="padding: 8px 12px; border: 1px solid var(--border-color, #ccc); border-radius: 6px; font-size: 14px; min-width: 250px; background: #fff;">
                                <option value="0">-- Pilih Sekolah --</option>
                                <?php foreach ($schoolsWithProgress as $school): ?>
                                <option value="<?= $school['id'] ?>" <?= ($selectedSchoolId == $school['id']) ? 'selected' : '' ?>><?= sanitize($school['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-primary btn-sm" onclick="filterBySchool()" style="padding: 8px 16px;">
                                <i class="fas fa-search"></i> Tampilkan
                            </button>
                            <?php if ($selectedSchoolId > 0): ?>
                            <button class="btn btn-secondary btn-sm" onclick="resetSchoolFilter()" style="padding: 8px 16px;">
                                <i class="fas fa-times"></i> Reset
                            </button>
                            <?php endif; ?>
                        </div>
                        <?php if (empty($schoolsWithProgress)): ?>
                        <p style="margin-top: 8px; color: #999; font-size: 13px;"><i class="fas fa-info-circle"></i> Belum ada sekolah dengan data nilai siswa. Data akan muncul setelah coach mengisi nilai di halaman "Rekapan Daftar Nilai".</p>
                        <?php endif; ?>
                    </div>

                    <?php if ($selectedSchoolId == 0): ?>
                    <div class="empty-state">
                        <i class="fas fa-hand-pointer"></i>
                        <h4>Silakan Pilih Sekolah</h4>
                        <p>Pilih sekolah mitra terlebih dahulu untuk menampilkan data nilai siswa dari semua kelas.</p>
                    </div>
                    <?php elseif (empty($progressByStudent) || empty($weekDates)): ?>
                    <div class="empty-state">
                        <i class="fas fa-graduation-cap"></i>
                        <h4>Belum ada data nilai</h4>
                        <p>Belum ada data nilai siswa untuk sekolah yang dipilih. Nilai akan muncul setelah coach mengisi di halaman "Rekapan Daftar Nilai".</p>
                    </div>
                    <?php else: ?>
                    <!-- Selected school info -->
                    <div style="margin-bottom: 12px; padding: 10px 15px; background: var(--primary-light, #e8f4fd); border-radius: 6px; border-left: 4px solid var(--primary, #2196F3);">
                        <strong><i class="fas fa-school"></i> <?= sanitize($selectedSchoolName) ?></strong>
                        <span style="margin-left: 10px; color: #666; font-size: 13px;">(<?= count($progressByStudent) ?> siswa dari semua kelas)</span>
                    </div>

                    <div class="table-responsive">
                        <table class="progress-nilai-table" id="nilaiSiswaTable">
                            <thead>
                                <tr>
                                    <th rowspan="2" style="min-width:35px;">No</th>
                                    <th rowspan="2" style="min-width:140px;text-align:left;">Nama Siswa</th>
                                    <th rowspan="2" style="min-width:90px;text-align:left;">Kelas</th>
                                    <?php for ($w = 0; $w < 4; $w++): ?>
                                    <?php if (isset($weekDates[$w])): ?>
                                    <th colspan="2" title="<?= formatDate($weekDates[$w]) ?>">P<?= $w + 1 ?><br><small style="font-weight:normal;font-size:10px;"><?= date('d/m/Y', strtotime($weekDates[$w])) ?></small></th>
                                    <?php else: ?>
                                    <th colspan="2" style="color:rgba(255,255,255,0.5);">P<?= $w + 1 ?><br><small style="font-weight:normal;font-size:10px;">-</small></th>
                                    <?php endif; ?>
                                    <?php endfor; ?>
                                    <?php if (isAdmin()): ?>
                                    <th rowspan="2" class="aksi-col-nilai" style="min-width:70px;display:none;">Aksi</th>
                                    <?php endif; ?>
                                </tr>
                                <tr>
                                    <?php for ($w = 0; $w < 4; $w++): ?>
                                    <th class="sub-header" style="min-width:90px;font-size:10px;">CP</th>
                                    <th class="sub-header" style="min-width:50px;font-size:10px;">Nilai</th>
                                    <?php endfor; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($progressByStudent as $idx => $student): ?>
                                <tr data-student-id="<?= $student['id'] ?>">
                                    <td><?= $idx + 1 ?></td>
                                    <td style="text-align:left;"><strong><?= sanitize($student['name']) ?></strong></td>
                                    <td style="text-align:left;"><?= sanitize($student['class_name']) ?></td>
                                    <?php for ($w = 0; $w < 4; $w++): ?>
                                    <?php if (isset($student['weeks'][$w])): ?>
                                    <?php $wk = $student['weeks'][$w]; ?>
                                    <td class="cp-cell" data-field="cp"
                                        data-act-id="<?= $wk['activity_id'] ?? '' ?>"
                                        data-value="<?= htmlspecialchars($wk['cp'], ENT_QUOTES) ?>"
                                        style="font-size:11px;max-width:100px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"
                                        title="<?= sanitize($wk['cp']) ?>">
                                        <?= !empty($wk['cp']) ? sanitize($wk['cp']) : '-' ?>
                                    </td>
                                    <td class="grade-cell" data-field="grade"
                                        data-act-id="<?= $wk['activity_id'] ?? '' ?>"
                                        data-value="<?= htmlspecialchars($wk['grade'], ENT_QUOTES) ?>">
                                        <?php if (!empty($wk['grade'])): ?>
                                        <?php $gradeColors = ['A' => 'grade-A', 'B' => 'grade-B', 'C' => 'grade-C', 'D' => 'grade-D']; ?>
                                        <span class="grade-badge <?= $gradeColors[$wk['grade']] ?? '' ?>"><?= $wk['grade'] ?></span>
                                        <?php else: ?>
                                        <span style="color:#ccc;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php else: ?>
                                    <td style="color:#ccc;">-</td>
                                    <td style="color:#ccc;">-</td>
                                    <?php endif; ?>
                                    <?php endfor; ?>
                                    <?php if (isAdmin()): ?>
                                    <td class="aksi-col-nilai" style="display:none;">
                                        <div class="nilai-action-btns show">
                                            <button type="button" class="btn-hapus" title="Hapus Permanen" onclick="deleteStudentNilaiPermanent(<?= $student['id'] ?>, '<?= addslashes($student['name']) ?>', <?= $selectedSchoolId ?>)">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Legend -->
                    <div style="margin-top:12px;font-size:11px;color:var(--text-secondary);">
                        <strong>Keterangan:</strong> CP = Capaian Pembelajaran &nbsp;|&nbsp;
                        <span class="grade-badge grade-A" style="margin:0 2px;">A</span> Sangat Baik &nbsp;
                        <span class="grade-badge grade-B" style="margin:0 2px;">B</span> Baik &nbsp;
                        <span class="grade-badge grade-C" style="margin:0 2px;">C</span> Cukup &nbsp;
                        <span class="grade-badge grade-D" style="margin:0 2px;">D</span> Kurang
                    </div>

                    <!-- Action Buttons (kanan bawah) -->
                    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;flex-wrap:wrap;">
                        <button type="button" class="btn-simpan-sementara" id="btnSimpanPerubahanNilai" onclick="toggleEditModeNilaiSiswa()">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                        <?php if (isAdmin()): ?>
                        <button type="button" class="btn-delete-admin" id="btnToggleDeleteMode" onclick="toggleDeleteModeNilai()">
                            <i class="fas fa-trash-alt"></i> Delete
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden form for permanent delete -->
<form id="deletePermanentForm" method="POST" style="display:none;">
    <input type="hidden" name="action" value="delete_student_grades_permanent">
    <input type="hidden" name="student_id" id="deleteStudentId" value="">
    <input type="hidden" name="school_id" id="deleteSchoolId" value="">
</form>

<!-- Hidden form for save changes -->
<form id="saveNilaiForm" method="POST" style="display:none;">
    <input type="hidden" name="action" value="save_nilai_siswa_changes">
    <input type="hidden" name="school_id" value="<?= $selectedSchoolId ?>">
    <input type="hidden" name="changes_json" id="saveNilaiChangesJson" value="">
</form>

<script>
var editModeNilaiSiswaActive = false;
var deleteModeNilaiActive = false;

function openPrintPage(type, schoolId) {
    var url = 'report_print.php?type=' + encodeURIComponent(type);
    if (schoolId) {
        url += '&school_id=' + schoolId;
    }
    window.open(url, '_blank');
}

function filterBySchool() {
    var schoolId = document.getElementById('schoolFilterProgress').value;
    if (schoolId == '0') {
        alert('Silakan pilih sekolah terlebih dahulu.');
        return;
    }
    var url = new URL(window.location.href);
    url.searchParams.set('school_id', schoolId);
    url.searchParams.set('tab', 'tab-student-progress');
    window.location.href = url.toString();
}

function resetSchoolFilter() {
    var url = new URL(window.location.href);
    url.searchParams.delete('school_id');
    url.searchParams.set('tab', 'tab-student-progress');
    window.location.href = url.toString();
}

// ==========================================================
// Toggle Edit Mode untuk Nilai Siswa (mirip grades.php)
// ==========================================================
function toggleEditModeNilaiSiswa() {
    var table = document.getElementById('nilaiSiswaTable');
    if (!table) return;
    var btn = document.getElementById('btnSimpanPerubahanNilai');

    if (!editModeNilaiSiswaActive) {
        // Masuk mode edit
        editModeNilaiSiswaActive = true;
        if (btn) {
            btn.classList.add('active');
            btn.innerHTML = '<i class="fas fa-check"></i> Terapkan Perubahan';
        }

        // Ubah setiap cell CP dan Grade menjadi input/select
        var rows = table.querySelectorAll('tbody tr');
        rows.forEach(function(row) {
            var cpCells = row.querySelectorAll('td[data-field="cp"]');
            var gradeCells = row.querySelectorAll('td[data-field="grade"]');

            cpCells.forEach(function(cpCell, idx) {
                if (cpCell.querySelector('input')) return;
                var actId = cpCell.getAttribute('data-act-id');
                if (!actId) return; // Tidak ada activity, skip

                var cpVal = cpCell.getAttribute('data-value') || '';
                var cpInput = document.createElement('input');
                cpInput.type = 'text';
                cpInput.value = cpVal;
                cpInput.placeholder = 'Isi CP...';
                cpInput.style.cssText = 'width:100%;padding:4px;border:1px solid #ddd;border-radius:4px;font-size:11px;';
                cpCell.innerHTML = '';
                cpCell.appendChild(cpInput);

                var gradeCell = gradeCells[idx];
                if (gradeCell && !gradeCell.querySelector('select')) {
                    var gVal = gradeCell.getAttribute('data-value') || '';
                    var sel = document.createElement('select');
                    sel.style.cssText = 'padding:4px;border:1px solid #ddd;border-radius:4px;font-size:11px;';
                    sel.innerHTML = '<option value="">-</option>' +
                        '<option value="A"' + (gVal === 'A' ? ' selected' : '') + '>A</option>' +
                        '<option value="B"' + (gVal === 'B' ? ' selected' : '') + '>B</option>' +
                        '<option value="C"' + (gVal === 'C' ? ' selected' : '') + '>C</option>' +
                        '<option value="D"' + (gVal === 'D' ? ' selected' : '') + '>D</option>';
                    gradeCell.innerHTML = '';
                    gradeCell.appendChild(sel);
                }
            });
        });
    } else {
        // Kumpulkan perubahan dan submit
        saveChangesNilaiSiswa();
    }
}

function saveChangesNilaiSiswa() {
    var table = document.getElementById('nilaiSiswaTable');
    if (!table) return;

    var changes = [];
    var rows = table.querySelectorAll('tbody tr');
    rows.forEach(function(row) {
        var studentId = row.getAttribute('data-student-id');
        if (!studentId) return;

        var cpCells = row.querySelectorAll('td[data-field="cp"]');
        var gradeCells = row.querySelectorAll('td[data-field="grade"]');

        cpCells.forEach(function(cpCell, idx) {
            var actId = cpCell.getAttribute('data-act-id');
            if (!actId) return;

            var origCp = cpCell.getAttribute('data-value') || '';
            var gradeCell = gradeCells[idx];
            var origGrade = gradeCell ? (gradeCell.getAttribute('data-value') || '') : '';

            var cpInput = cpCell.querySelector('input');
            var gradeSelect = gradeCell ? gradeCell.querySelector('select') : null;

            var newCp = cpInput ? cpInput.value : origCp;
            var newGrade = gradeSelect ? gradeSelect.value : origGrade;

            if (newCp !== origCp || newGrade !== origGrade) {
                changes.push({
                    activity_id: parseInt(actId),
                    student_id: parseInt(studentId),
                    cp: newCp,
                    grade: newGrade
                });
            }
        });
    });

    if (changes.length === 0) {
        alert('Tidak ada perubahan untuk disimpan.');
        // Revert UI
        window.location.reload();
        return;
    }

    if (!confirm('Yakin ingin menyimpan ' + changes.length + ' perubahan data nilai?')) {
        return;
    }

    document.getElementById('saveNilaiChangesJson').value = JSON.stringify(changes);
    document.getElementById('saveNilaiForm').submit();
}

// ==========================================================
// Toggle Delete Mode - khusus Admin untuk hapus permanen
// ==========================================================
function toggleDeleteModeNilai() {
    var table = document.getElementById('nilaiSiswaTable');
    if (!table) return;
    var btn = document.getElementById('btnToggleDeleteMode');

    deleteModeNilaiActive = !deleteModeNilaiActive;
    var aksiCols = table.querySelectorAll('.aksi-col-nilai');
    aksiCols.forEach(function(el) {
        el.style.display = deleteModeNilaiActive ? 'table-cell' : 'none';
    });

    if (btn) {
        if (deleteModeNilaiActive) {
            btn.innerHTML = '<i class="fas fa-times"></i> Tutup Delete';
            btn.style.background = '#757575';
        } else {
            btn.innerHTML = '<i class="fas fa-trash-alt"></i> Delete';
            btn.style.background = '#d32f2f';
        }
    }
}

function deleteStudentNilaiPermanent(studentId, studentName, schoolId) {
    if (!confirm('PERINGATAN: Data nilai siswa "' + studentName + '" akan DIHAPUS PERMANEN dari database dan tidak dapat dikembalikan.\n\nYakin ingin melanjutkan?')) {
        return;
    }
    if (!confirm('Konfirmasi sekali lagi: Hapus permanen data nilai untuk "' + studentName + '"?')) {
        return;
    }
    document.getElementById('deleteStudentId').value = studentId;
    document.getElementById('deleteSchoolId').value = schoolId;
    document.getElementById('deletePermanentForm').submit();
}

// Auto-open tab from URL
document.addEventListener('DOMContentLoaded', function() {
    var urlParams = new URLSearchParams(window.location.search);
    var tabParam = urlParams.get('tab');
    if (tabParam) {
        document.querySelectorAll('.tab-btn').forEach(function(btn) {
            btn.classList.remove('active');
        });
        document.querySelectorAll('.tab-content').forEach(function(content) {
            content.classList.remove('active');
        });
        var targetBtn = document.querySelector('.tab-btn[data-tab="' + tabParam + '"]');
        var targetContent = document.getElementById(tabParam);
        if (targetBtn) targetBtn.classList.add('active');
        if (targetContent) targetContent.classList.add('active');
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>