<?php
/**
 * report_print.php
 * Halaman khusus cetak/PDF untuk laporan Kehadiran Siswa dan Nilai Siswa.
 * Hanya bisa diakses oleh Admin.
 * PERBAIKAN: Menggunakan tabel activities (activity_type='grade') bukan grade_activities
 * PERBAIKAN: 1 tabel hanya P1-P4, tabel ke-2 mulai P1-P4 berikutnya
 * PERBAIKAN: Kolom % Hadir dihapus, data harus sama dengan student_recap.php
 */
require_once 'config/database.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$db = getDB();
$type = isset($_GET['type']) ? $_GET['type'] : '';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php if ($type === 'student_attendance') : ?>
            Cetak Laporan Kehadiran Siswa - Algoland Academy
        <?php elseif ($type === 'student_attendance_detail'): ?>
            Cetak Rekapan Kehadiran Keseluruhan Siswa - Algoland Academy
        <?php elseif ($type === 'student_progress') : ?>
            Cetak Laporan Nilai Siswa - Algoland Academy
        <?php else: ?>
            Cetak Laporan - Algoland Academy
        <?php endif; ?>
    </title>
    <link rel="icon" type="image/jpeg" href="assets/gambar/favicon.jpeg">
    <style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    font-size: 12px;
    color: #333;
    background: #fff;
    padding: 20px 30px;
}

/* HEADER */
.print-header {
    text-align: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 3px solid #000;
}
.print-header h1 {
    font-size: 18px;
    font-weight: 700;
    color: #000;
}
.print-header h2 {
    font-size: 14px;
    font-weight: 600;
    color: #333;
}
.print-header .subtitle {
    font-size: 15px;
    font-weight: 600;
    margin-top: 8px;
}
.print-info {
    font-size: 11px;
    color: #666;
}

/* INFO SEKOLAH */
.school-info {
    margin-bottom: 12px;
    padding: 8px 12px;
    background: #f5f5f5;
    border-left: 4px solid #000;
}

/* TABLE */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
    font-size: 11px;
    border: 1px solid #000;
}

/* HEADER TABLE */
table thead th {
    background: #000;
    color: #fff;
    padding: 6px 5px;
    text-align: center;
    font-weight: 600;
    font-size: 10px;
    border: 1px solid #000;
}

table thead th.sub-header {
    background: #222;
    color: #fff;
}

/* BODY TABLE */
table tbody td {
    padding: 5px;
    border: 1px solid #000;
    text-align: center;
}

table tbody td.text-left {
    text-align: left;
}

table tbody tr:nth-child(even) {
    background: #f2f2f2;
}

/* BADGE */
.badge {
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 9px;
    font-weight: 600;
}

.badge-success { background: #28a745; color: #fff; }
.badge-info { background: #17a2b8; color: #fff; }
.badge-warning { background: #ffc107; color: #000; }
.badge-danger { background: #dc3545; color: #fff; }

/* GRADE */
.grade-badge {
    padding: 2px 6px;
    border-radius: 3px;
    font-size: 10px;
    font-weight: 700;
}

.grade-A { background: #28a745; color: #fff; }
.grade-B { background: #007bff; color: #fff; }
.grade-C { background: #ffc107; color: #000; }
.grade-D { background: #dc3545; color: #fff; }

/* ATTENDANCE STATUS */
.att-status {
    display: inline-block;
    padding: 1px 5px;
    border-radius: 3px;
    font-size: 9px;
    font-weight: 700;
}
.att-hadir { background: #d4edda; color: #155724; }
.att-izin { background: #cce5ff; color: #004085; }
.att-sakit { background: #fff3cd; color: #856404; }
.att-alpha { background: #f8d7da; color: #721c24; }

/* OTHER */
.empty-message {
    text-align: center;
    padding: 40px;
    color: #999;
}

.legend {
    margin-top: 10px;
    font-size: 10px;
}

.batch-separator {
    margin-top: 24px;
    padding-top: 16px;
    border-top: 2px dashed #999;
}
.batch-label {
    font-size: 13px;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
}

/* BUTTON */
.no-print {
    margin-bottom: 15px;
}
.no-print button {
    padding: 8px 20px;
    font-size: 13px;
    cursor: pointer;
    border: 1px solid #ccc;
}
.btn-print {
    background: #000;
    color: #fff;
}
.btn-back {
    background: #f5f5f5;
}

/* PRINT MODE */
@media print {
    .no-print {
        display: none !important;
    }

    body {
        padding: 10px 15px;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    table {
        border: 1px solid #000;
    }

    table thead th {
        background: #000 !important;
        color: #fff !important;
    }

    table thead th.sub-header {
        background: #222 !important;
    }

    table tbody td {
        border: 1px solid #000 !important;
    }

    table tbody tr:nth-child(even) {
        background: #f2f2f2 !important;
    }

    /* PAKSA WARNA GRADE TETAP MUNCUL */
    .grade-A { background: #28a745 !important; color: #fff !important; }
    .grade-B { background: #007bff !important; color: #fff !important; }
    .grade-C { background: #ffc107 !important; color: #000 !important; }
    .grade-D { background: #dc3545 !important; color: #fff !important; }

    .att-hadir { background: #d4edda !important; color: #155724 !important; }
    .att-izin { background: #cce5ff !important; color: #004085 !important; }
    .att-sakit { background: #fff3cd !important; color: #856404 !important; }
    .att-alpha { background: #f8d7da !important; color: #721c24 !important; }

    .batch-separator {
        page-break-before: auto;
    }
}
</style>
</head>
<body>

<!-- Tombol cetak & kembali (tidak tampil saat print) -->
<div class="no-print">
    <button class="btn-print" onclick="window.print();">&#x1F5A8;&#xFE0F; Cetak / Simpan PDF</button>
    <button class="btn-back" onclick="window.close(); window.history.back();">&#x2190; Kembali</button>
</div>

<!-- Header -->
<div class="print-header">
    <h1>Algoland Academy</h1>
    <h2>Sistem Penjadwalan Coach</h2>
    <?php if ($type === 'student_attendance'): ?>
        <div class="subtitle">Laporan Kehadiran Siswa per Kelas</div>
    <?php elseif ($type === 'student_attendance_detail'): ?>
        <div class="subtitle">Rekapan Kehadiran Keseluruhan Siswa</div>
    <?php elseif ($type === 'student_progress'): ?>
        <div class="subtitle">Rekapan Nilai Keseluruhan Siswa</div>
    <?php endif; ?>
    <div class="print-info">Dicetak pada: <?= date('d F Y, H:i') ?> WIB</div>
</div>

<?php if ($type === 'student_attendance'): ?>
<?php
    // ========== KEHADIRAN SISWA PER KELAS (tidak diubah) ==========
    $studentAttSummary = [];
    $attActivities = $db->query("
        SELECT a.attendance_data, sc.class_id
        FROM activities a
        JOIN schedules sc ON a.schedule_id = sc.id
        WHERE a.attendance_data IS NOT NULL AND a.activity_type = 'activity'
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
?>

    <?php if (empty($studentAttSummary)): ?>
        <div class="empty-message">Belum ada data kehadiran siswa.</div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width:40px;">No</th>
                    <th class="text-left">Sekolah</th>
                    <th class="text-left">Kelas</th>
                    <th class="text-center">Total Record</th>
                    <th class="text-center">Hadir</th>
                    <th class="text-center">Izin</th>
                    <th class="text-center">Sakit</th>
                    <th class="text-center">Alpha</th>
                    <th class="text-center">% Kehadiran</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($studentAttSummary as $i => $sa): ?>
                <?php $pct = $sa['total'] > 0 ? round(($sa['hadir'] / $sa['total']) * 100) : 0; ?>
                <tr>
                    <td class="text-center"><?= $i + 1 ?></td>
                    <td class="text-left"><?= htmlspecialchars($sa['school_name']) ?></td>
                    <td class="text-left"><?= htmlspecialchars($sa['class_name']) ?></td>
                    <td class="text-center"><?= $sa['total'] ?></td>
                    <td class="text-center"><?= $sa['hadir'] ?></td>
                    <td class="text-center"><?= $sa['izin'] ?></td>
                    <td class="text-center"><?= $sa['sakit'] ?></td>
                    <td class="text-center"><?= $sa['alpha'] ?></td>
                    <td class="text-center"><strong><?= $pct ?>%</strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

<?php elseif ($type === 'student_attendance_detail'): ?>
<?php
    // ========== REKAPAN KEHADIRAN KESELURUHAN SISWA (per KELAS) ==========
    // Data harus sama persis dengan student_recap.php
    $selectedAttSchoolId = isset($_GET['school_id']) ? (int)$_GET['school_id'] : 0;
    $selectedAttClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
    $selectedAttSchoolName = '';
    $selectedAttClassName = '';
    $attendanceByStudent = [];
    $attWeekDates = [];

    if ($selectedAttSchoolId > 0 && $selectedAttClassId > 0) {
        $stmtSchool = $db->prepare("SELECT name FROM schools WHERE id = ?");
        $stmtSchool->execute([$selectedAttSchoolId]);
        $schoolRow = $stmtSchool->fetch();
        $selectedAttSchoolName = $schoolRow ? $schoolRow['name'] : 'Tidak Diketahui';

        $stmtCls = $db->prepare("SELECT class_name FROM classes WHERE id = ?");
        $stmtCls->execute([$selectedAttClassId]);
        $clsRow = $stmtCls->fetch();
        $selectedAttClassName = $clsRow ? $clsRow['class_name'] : '';

        // Ambil siswa hanya dari kelas yang dipilih
        $stmtStA = $db->prepare("
            SELECT st.id, st.name, cl.class_name, cl.id as class_id
            FROM students st
            JOIN classes cl ON st.class_id = cl.id
            WHERE cl.school_id = ? AND cl.id = ? AND st.status = 'active'
            ORDER BY st.name
        ");
        $stmtStA->execute([$selectedAttSchoolId, $selectedAttClassId]);
        $attSchoolStudents = $stmtStA->fetchAll();

        // Tanggal activity khusus untuk kelas ini
        $stmtAD = $db->prepare("
            SELECT DISTINCT a.activity_date
            FROM activities a
            JOIN schedules sc ON a.schedule_id = sc.id
            WHERE sc.school_id = ? AND sc.class_id = ? AND a.activity_type = 'activity' AND a.attendance_data IS NOT NULL
            ORDER BY a.activity_date ASC
        ");
        $stmtAD->execute([$selectedAttSchoolId, $selectedAttClassId]);
        $allAttDates = $stmtAD->fetchAll(PDO::FETCH_COLUMN);

        // Activities kelas terpilih saja
        $stmtAtA = $db->prepare("
            SELECT a.id, a.activity_date, a.attendance_data, a.schedule_id, a.coach_id,
                   sc.class_id, cl.class_name, c.nickname as coach_name
            FROM activities a
            JOIN schedules sc ON a.schedule_id = sc.id
            JOIN classes cl ON sc.class_id = cl.id
            JOIN coaches c ON a.coach_id = c.id
            WHERE sc.school_id = ? AND sc.class_id = ? AND a.activity_type = 'activity' AND a.attendance_data IS NOT NULL
            ORDER BY a.activity_date ASC, a.id DESC
        ");
        $stmtAtA->execute([$selectedAttSchoolId, $selectedAttClassId]);
        $attActivities = $stmtAtA->fetchAll();

        // Bangun lookup attendance (sama dengan student_recap.php)
        $attLookup = [];
        foreach ($attActivities as $aa) {
            $attArr = json_decode($aa['attendance_data'], true);
            if (!is_array($attArr)) continue;
            foreach ($attArr as $att) {
                $sid = (int)($att['student_id'] ?? 0);
                if (!$sid) continue;
                $dateK = $aa['activity_date'];
                if (!isset($attLookup[$sid][$dateK])) {
                    $attLookup[$sid][$dateK] = [
                        'activity_id' => $aa['id'],
                        'status' => $att['status'] ?? '',
                        'coach_name' => $aa['coach_name'],
                        'class_id' => $aa['class_id']
                    ];
                }
            }
        }

        // Build data per siswa untuk SEMUA tanggal (sama dengan student_recap.php)
        foreach ($attSchoolStudents as $student) {
            $sData = [
                'id' => $student['id'],
                'name' => $student['name'],
                'class_name' => $student['class_name'],
                'class_id' => $student['class_id'],
                'weeks' => [],
                'summary' => ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'total' => 0]
            ];

            foreach ($allAttDates as $date) {
                $entry = $attLookup[$student['id']][$date] ?? null;
                if ($entry && $entry['class_id'] == $student['class_id']) {
                    $sData['weeks'][] = $entry;
                    $st = $entry['status'];
                    if (isset($sData['summary'][$st])) $sData['summary'][$st]++;
                    $sData['summary']['total']++;
                } else {
                    $sData['weeks'][] = null;
                }
            }

            if ($sData['summary']['total'] > 0) {
                $attendanceByStudent[] = $sData;
            }
        }

        $attWeekDates = $allAttDates;
    }
?>

    <?php if ($selectedAttSchoolId > 0 && !empty($selectedAttSchoolName)): ?>
        <div class="school-info">
            <strong>Sekolah: <?= htmlspecialchars($selectedAttSchoolName) ?><?php if (!empty($selectedAttClassName)): ?> - <?= htmlspecialchars($selectedAttClassName) ?><?php endif; ?></strong>
            <span style="margin-left: 10px; color: #666;">(<?= count($attendanceByStudent) ?> siswa)</span>
        </div>
    <?php endif; ?>

    <?php if (empty($attendanceByStudent) || empty($attWeekDates)): ?>
        <div class="empty-message">Belum ada data kehadiran siswa.</div>
    <?php else: ?>
        <?php
        // Split dates into batches of 4 (P1-P4 per table)
        $attBatches = [];
        for ($i = 0; $i < count($attWeekDates); $i += 4) {
            $attBatches[] = array_slice($attWeekDates, $i, 4);
        }
        ?>

        <?php foreach ($attBatches as $batchIdx => $batchDates): ?>
            <?php if ($batchIdx > 0): ?>
            <div class="batch-separator">
                <div class="batch-label">Rekapan Kehadiran Siswa - Batch <?= $batchIdx + 1 ?></div>
            </div>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th rowspan="2" style="width:30px;">No</th>
                        <th rowspan="2" style="text-align:left;">Nama Siswa</th>
                        <th rowspan="2" style="text-align:left;">Kelas</th>
                        <?php foreach ($batchDates as $w => $date): ?>
                        <th>P<?= $w + 1 ?><br><small style="font-weight:normal;font-size:9px;"><?= date('d/m/Y', strtotime($date)) ?></small></th>
                        <?php endforeach; ?>
                        <th rowspan="2" style="width:45px;">Hadir</th>
                        <th rowspan="2" style="width:40px;">Izin</th>
                        <th rowspan="2" style="width:40px;">Sakit</th>
                        <th rowspan="2" style="width:45px;">Alpha</th>
                    </tr>
                    <tr>
                        <?php foreach ($batchDates as $w => $date): ?>
                        <th class="sub-header" style="font-size:9px;">Status</th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendanceByStudent as $idx => $student): ?>
                    <?php
                    // Calculate summary for this batch only
                    $batchSummary = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'total' => 0];
                    // Get the global offset for this batch
                    $globalOffset = $batchIdx * 4;
                    for ($bw = 0; $bw < count($batchDates); $bw++) {
                        $wk = $student['weeks'][$globalOffset + $bw] ?? null;
                        if ($wk !== null) {
                            $st = $wk['status'];
                            if (isset($batchSummary[$st])) $batchSummary[$st]++;
                            $batchSummary['total']++;
                        }
                    }
                    ?>
                    <tr>
                        <td class="text-center"><?= $idx + 1 ?></td>
                        <td class="text-left"><strong><?= htmlspecialchars($student['name']) ?></strong></td>
                        <td class="text-left"><?= htmlspecialchars($student['class_name']) ?></td>
                        <?php for ($bw = 0; $bw < count($batchDates); $bw++): ?>
                            <?php
                            $globalIdx = $batchIdx * 4 + $bw;
                            $wk = $student['weeks'][$globalIdx] ?? null;
                            ?>
                            <?php if ($wk !== null): ?>
                            <?php $stLabel = ucfirst($wk['status'] ?: 'alpha'); ?>
                            <td class="text-center" style="font-size:10px;"><span class="att-status att-<?= htmlspecialchars($wk['status'] ?: 'alpha') ?>"><?= $stLabel ?></span></td>
                            <?php else: ?>
                            <td class="text-center" style="color:#ccc;">-</td>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <td class="text-center"><?= $batchSummary['hadir'] ?></td>
                        <td class="text-center"><?= $batchSummary['izin'] ?></td>
                        <td class="text-center"><?= $batchSummary['sakit'] ?></td>
                        <td class="text-center"><?= $batchSummary['alpha'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endforeach; ?>

        <div class="legend">
            <strong>Keterangan Status:</strong>
            <span class="att-status att-hadir">Hadir</span>
            <span class="att-status att-izin">Izin</span>
            <span class="att-status att-sakit">Sakit</span>
            <span class="att-status att-alpha">Alpha</span>
            <br><em>* Data kehadiran diambil dari seluruh coach yang mengisi di sekolah ini.</em>
        </div>
    <?php endif; ?>

<?php elseif ($type === 'student_progress'): ?>
<?php
    // ========== NILAI SISWA (per KELAS) ==========
    $selectedSchoolId = isset($_GET['school_id']) ? (int)$_GET['school_id'] : 0;
    $selectedClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;
    $selectedSchoolName = '';
    $selectedClassName = '';
    $progressByStudent = [];
    $weekDates = [];

    if ($selectedSchoolId > 0 && $selectedClassId > 0) {
        $stmtSchool = $db->prepare("SELECT name FROM schools WHERE id = ?");
        $stmtSchool->execute([$selectedSchoolId]);
        $schoolRow = $stmtSchool->fetch();
        $selectedSchoolName = $schoolRow ? $schoolRow['name'] : 'Tidak Diketahui';

        $stmtCls = $db->prepare("SELECT class_name FROM classes WHERE id = ?");
        $stmtCls->execute([$selectedClassId]);
        $clsRow = $stmtCls->fetch();
        $selectedClassName = $clsRow ? $clsRow['class_name'] : '';

        // Siswa dari kelas yang dipilih saja
        $stmtStudents = $db->prepare("
            SELECT st.id, st.name, cl.class_name, cl.id as class_id
            FROM students st
            JOIN classes cl ON st.class_id = cl.id
            WHERE cl.school_id = ? AND cl.id = ? AND st.status = 'active'
            ORDER BY st.name
        ");
        $stmtStudents->execute([$selectedSchoolId, $selectedClassId]);
        $schoolStudents = $stmtStudents->fetchAll();

        // Tanggal khusus untuk kelas ini
        $stmtAttDates = $db->prepare("
            SELECT DISTINCT a.activity_date
            FROM activities a
            JOIN schedules sc ON a.schedule_id = sc.id
            WHERE sc.school_id = ? AND sc.class_id = ?
              AND (a.activity_type = 'activity' OR a.activity_type = 'grade')
            ORDER BY a.activity_date ASC
        ");
        $stmtAttDates->execute([$selectedSchoolId, $selectedClassId]);
        $attendanceDates = $stmtAttDates->fetchAll(PDO::FETCH_COLUMN);
        $weekDates = $attendanceDates;

        $stmtGradeActs = $db->prepare("
            SELECT a.id, a.activity_date, a.grades_data, a.schedule_id, a.coach_id,
                   sc.class_id, cl.class_name, c.nickname as coach_name
            FROM activities a
            JOIN schedules sc ON a.schedule_id = sc.id
            JOIN classes cl ON sc.class_id = cl.id
            JOIN coaches c ON a.coach_id = c.id
            WHERE sc.school_id = ? AND sc.class_id = ? AND a.activity_type = 'grade' AND a.grades_data IS NOT NULL
            ORDER BY a.activity_date ASC, a.id DESC
        ");
        $stmtGradeActs->execute([$selectedSchoolId, $selectedClassId]);
        $gradeActivities = $stmtGradeActs->fetchAll();

        // Deduplikasi per (class_id, activity_date) (sama dengan student_recap.php)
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

        // Build per-student data (sama dengan student_recap.php)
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
                    $studentData['weeks'][] = [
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
?>

    <?php if ($selectedSchoolId > 0 && !empty($selectedSchoolName)): ?>
        <div class="school-info">
            <strong>Sekolah: <?= htmlspecialchars($selectedSchoolName) ?><?php if (!empty($selectedClassName)): ?> - <?= htmlspecialchars($selectedClassName) ?><?php endif; ?></strong>
            <span style="margin-left: 10px; color: #666;">(<?= count($progressByStudent) ?> siswa)</span>
        </div>
    <?php endif; ?>

    <?php if (empty($progressByStudent)): ?>
        <div class="empty-message">Belum ada data nilai siswa.</div>
    <?php else: ?>
        <?php
        // Split dates into batches of 4 (P1-P4 per table)
        $gradeBatches = [];
        for ($i = 0; $i < count($weekDates); $i += 4) {
            $gradeBatches[] = array_slice($weekDates, $i, 4);
        }
        ?>

        <?php foreach ($gradeBatches as $batchIdx => $batchDates): ?>
            <?php if ($batchIdx > 0): ?>
            <div class="batch-separator">
                <div class="batch-label">Progress Nilai Siswa - Batch <?= $batchIdx + 1 ?></div>
            </div>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th rowspan="2" style="width:30px;">No</th>
                        <th rowspan="2" style="text-align:left;">Nama Siswa</th>
                        <th rowspan="2" style="text-align:left;">Kelas</th>
                        <?php for ($w = 0; $w < 4; $w++): ?>
                        <?php if ($w < count($batchDates)): ?>
                        <th colspan="2">P<?= $w + 1 ?><br><small style="font-weight:normal;font-size:9px;"><?= date('d/m/Y', strtotime($batchDates[$w])) ?></small></th>
                        <?php else: ?>
                        <th colspan="2" style="color:rgba(255,255,255,0.5);">P<?= $w + 1 ?><br><small style="font-weight:normal;font-size:9px;">-</small></th>
                        <?php endif; ?>
                        <?php endfor; ?>
                    </tr>
                    <tr>
                        <?php for ($w = 0; $w < 4; $w++): ?>
                        <th class="sub-header" style="font-size:9px;">CP</th>
                        <th class="sub-header" style="font-size:9px;width:40px;">Nilai</th>
                        <?php endfor; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($progressByStudent as $idx => $student): ?>
                    <tr>
                        <td class="text-center"><?= $idx + 1 ?></td>
                        <td class="text-left"><strong><?= htmlspecialchars($student['name']) ?></strong></td>
                        <td class="text-left"><?= htmlspecialchars($student['class_name']) ?></td>
                        <?php for ($w = 0; $w < 4; $w++): ?>
                            <?php
                            $globalIdx = $batchIdx * 4 + $w;
                            ?>
                            <?php if ($w < count($batchDates) && isset($student['weeks'][$globalIdx])): ?>
                            <?php $wk = $student['weeks'][$globalIdx]; ?>
                            <td class="text-left" style="font-size:10px;max-width:80px;overflow:hidden;text-overflow:ellipsis;">
                                <?= htmlspecialchars($wk['cp'] ?: '-') ?>
                            </td>
                            <td class="text-center">
                                <?php if (!empty($wk['grade'])): ?>
                                <?php
                                $gradeColors = ['A' => 'grade-A', 'B' => 'grade-B', 'C' => 'grade-C', 'D' => 'grade-D'];
                                ?>
                                <span class="grade-badge <?= $gradeColors[$wk['grade']] ?? '' ?>"><?= $wk['grade'] ?></span>
                                <?php else: ?>
                                -
                                <?php endif; ?>
                            </td>
                            <?php else: ?>
                            <td style="color:#ccc;">-</td>
                            <td style="color:#ccc;">-</td>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endforeach; ?>

        <div class="legend">
            <strong>Keterangan:</strong> CP = Capaian Pembelajaran &nbsp;|&nbsp;
            <span class="grade-badge grade-A">A</span> Sangat Baik &nbsp;
            <span class="grade-badge grade-B">B</span> Baik &nbsp;
            <span class="grade-badge grade-C">C</span> Cukup &nbsp;
            <span class="grade-badge grade-D">D</span> Kurang
            <br>
            <strong>Catatan:</strong> Setiap tabel menampilkan maksimal P1-P4. Tabel berikutnya menampilkan pertemuan berikutnya.
        </div>
    <?php endif; ?>

<?php else: ?>
    <div class="empty-message">Jenis laporan tidak valid. Silakan kembali ke halaman laporan.</div>
<?php endif; ?>

</body>
</html>