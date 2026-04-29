<?php
$pageTitle = 'Rekapan Keseluruhan Siswa';
$currentPage = 'student_recap';
require_once 'includes/header.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$db = getDB();
$msg = '';
$msgType = '';

// ============================================================
// Handle POST actions
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'delete_student_grades_permanent':
                $studentId = (int)($_POST['student_id'] ?? 0);
                $schoolId = (int)($_POST['school_id'] ?? 0);
                if (!$studentId || !$schoolId) {
                    $msg = 'Data tidak lengkap.';
                    $msgType = 'danger';
                    break;
                }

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

                $stmtProg = $db->prepare("
                    DELETE sp FROM student_progress sp
                    JOIN schedules sc ON sp.schedule_id = sc.id
                    WHERE sp.student_id = ? AND sc.school_id = ?
                ");
                $stmtProg->execute([$studentId, $schoolId]);

                $msg = 'Data nilai siswa berhasil dihapus permanen (' . $removedCount . ' entri dihapus).';
                $msgType = 'success';
                break;

            case 'save_nilai_siswa_changes':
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

            case 'save_kehadiran_siswa_changes':
                $schoolId = (int)($_POST['att_school_id'] ?? 0);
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
                    $newStatus = $ch['status'] ?? '';

                    if (!$activityId || !$studentId || !$newStatus) continue;

                    $stmtGet = $db->prepare("SELECT attendance_data FROM activities WHERE id = ? AND activity_type = 'activity'");
                    $stmtGet->execute([$activityId]);
                    $row = $stmtGet->fetch();
                    if (!$row) continue;

                    $attArr = !empty($row['attendance_data']) ? (json_decode($row['attendance_data'], true) ?: []) : [];
                    $found = false;
                    foreach ($attArr as &$att) {
                        if ((int)$att['student_id'] === $studentId) {
                            $att['status'] = $newStatus;
                            $found = true;
                            break;
                        }
                    }
                    unset($att);

                    if (!$found) {
                        $attArr[] = [
                            'student_id' => $studentId,
                            'status' => $newStatus,
                            'score' => null,
                            'notes' => ''
                        ];
                    }

                    $stmtUp = $db->prepare("UPDATE activities SET attendance_data = ? WHERE id = ?");
                    $stmtUp->execute([json_encode($attArr), $activityId]);
                    $updatedCount++;
                }

                $msg = 'Perubahan kehadiran siswa berhasil disimpan! (' . $updatedCount . ' data diperbarui)';
                $msgType = 'success';
                break;

            case 'delete_student_attendance_permanent':
                $studentId = (int)($_POST['student_id'] ?? 0);
                $schoolId = (int)($_POST['att_school_id'] ?? 0);
                if (!$studentId || !$schoolId) {
                    $msg = 'Data tidak lengkap.';
                    $msgType = 'danger';
                    break;
                }

                $stmtActs = $db->prepare("
                    SELECT a.id, a.attendance_data
                    FROM activities a
                    JOIN schedules sc ON a.schedule_id = sc.id
                    WHERE sc.school_id = ? AND a.activity_type = 'activity'
                ");
                $stmtActs->execute([$schoolId]);
                $actsList = $stmtActs->fetchAll();

                $removedCount = 0;
                foreach ($actsList as $act) {
                    if (empty($act['attendance_data'])) continue;
                    $attArr = json_decode($act['attendance_data'], true);
                    if (!is_array($attArr)) continue;

                    $newArr = [];
                    $changed = false;
                    foreach ($attArr as $att) {
                        if ((int)$att['student_id'] === $studentId) {
                            $changed = true;
                            $removedCount++;
                            continue;
                        }
                        $newArr[] = $att;
                    }

                    if ($changed) {
                        $newJson = !empty($newArr) ? json_encode($newArr) : null;
                        $stmtUp = $db->prepare("UPDATE activities SET attendance_data = ? WHERE id = ?");
                        $stmtUp->execute([$newJson, $act['id']]);
                    }
                }

                $msg = 'Data kehadiran siswa berhasil dihapus permanen (' . $removedCount . ' entri dihapus).';
                $msgType = 'success';
                break;
        }
    } catch (PDOException $e) {
        $msg = 'Error: ' . $e->getMessage();
        $msgType = 'danger';
    }
}

// ============================================================
// Load list of all schools
// ============================================================
$allSchools = $db->query("SELECT id, name FROM schools ORDER BY name")->fetchAll();

// ============================================================
// TAB 1: Rekapan Nilai - per KELAS
// ============================================================
$selectedSchoolId = isset($_GET['school_id']) ? (int)$_GET['school_id'] : 0;
$selectedClassId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;

$schoolsWithProgress = $db->query("
    SELECT DISTINCT s.id as school_id, s.name as school_name, cl.id as class_id, cl.class_name
    FROM schools s
    JOIN classes cl ON cl.school_id = s.id
    JOIN schedules sc ON sc.class_id = cl.id AND sc.status = 'active'
    JOIN activities a ON a.schedule_id = sc.id AND a.activity_type = 'grade' AND a.grades_data IS NOT NULL
    ORDER BY s.name, cl.class_name
")->fetchAll();

$progressByStudent = [];
$selectedSchoolName = '';
$selectedClassName = '';
$weekDates = [];
$weekDatesNew = [];
$gradeActivities = [];
$schoolStudents = [];

if ($selectedSchoolId > 0 && $selectedClassId > 0) {
    foreach ($schoolsWithProgress as $opt) {
        if ($opt['school_id'] == $selectedSchoolId && $opt['class_id'] == $selectedClassId) {
            $selectedSchoolName = $opt['school_name'];
            $selectedClassName = $opt['class_name'];
            break;
        }
    }

    $stmtStudents = $db->prepare("
        SELECT st.id, st.name, cl.class_name, cl.id as class_id
        FROM students st
        JOIN classes cl ON st.class_id = cl.id
        WHERE cl.school_id = ? AND cl.id = ? AND st.status = 'active'
        ORDER BY st.name
    ");
    $stmtStudents->execute([$selectedSchoolId, $selectedClassId]);
    $schoolStudents = $stmtStudents->fetchAll();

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
    $weekDates = array_slice($attendanceDates, 0, 4);
    $weekDatesNew = array_slice($attendanceDates, 4, 4);

    $stmtGradeActs = $db->prepare("
        SELECT a.id, a.activity_date, a.grades_data, a.schedule_id, a.coach_id, a.notes,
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

// Batch BARU untuk Rekapan Nilai
$progressByStudentNew = [];
$hasNewNilaiBatch = false;

if ($selectedSchoolId > 0 && count($weekDates) === 4 && !empty($weekDatesNew)) {
    $batchPertamaLengkap = true;
    foreach ($weekDates as $d) {
        $ada = false;
        foreach ($gradeActivities as $ga) {
            if ($ga['activity_date'] === $d) { $ada = true; break; }
        }
        if (!$ada) { $batchPertamaLengkap = false; break; }
    }

    if ($batchPertamaLengkap) {
        foreach ($schoolStudents as $student) {
            $studentData = [
                'id' => $student['id'],
                'name' => $student['name'],
                'class_name' => $student['class_name'],
                'class_id' => $student['class_id'],
                'weeks' => []
            ];

            foreach ($weekDatesNew as $attDate) {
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
                    $hasNewNilaiBatch = true;
                } else {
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

            $progressByStudentNew[] = $studentData;
        }
    }
}

// ============================================================
// TAB 2: Rekapan Kehadiran - per KELAS
// ============================================================
$selectedAttSchoolId = isset($_GET['att_school_id']) ? (int)$_GET['att_school_id'] : 0;
$selectedAttClassId = isset($_GET['att_class_id']) ? (int)$_GET['att_class_id'] : 0;

$schoolsWithAttendance = $db->query("
    SELECT DISTINCT s.id as school_id, s.name as school_name, cl.id as class_id, cl.class_name
    FROM schools s
    JOIN classes cl ON cl.school_id = s.id
    JOIN schedules sc ON sc.class_id = cl.id AND sc.status = 'active'
    JOIN activities a ON a.schedule_id = sc.id AND a.activity_type = 'activity' AND a.attendance_data IS NOT NULL
    ORDER BY s.name, cl.class_name
")->fetchAll();

$attendanceByStudent = [];
$attendanceByStudentNew = [];
$hasNewKehadiranBatch = false;
$selectedAttSchoolName = '';
$selectedAttClassName = '';
$attWeekDates = [];
$attWeekDatesNew = [];
$attSchoolStudents = [];
$attActivities = [];
$attLookup = [];

if ($selectedAttSchoolId > 0 && $selectedAttClassId > 0) {
    foreach ($schoolsWithAttendance as $opt) {
        if ($opt['school_id'] == $selectedAttSchoolId && $opt['class_id'] == $selectedAttClassId) {
            $selectedAttSchoolName = $opt['school_name'];
            $selectedAttClassName = $opt['class_name'];
            break;
        }
    }

    $stmtStA = $db->prepare("
        SELECT st.id, st.name, cl.class_name, cl.id as class_id
        FROM students st
        JOIN classes cl ON st.class_id = cl.id
        WHERE cl.school_id = ? AND cl.id = ? AND st.status = 'active'
        ORDER BY st.name
    ");
    $stmtStA->execute([$selectedAttSchoolId, $selectedAttClassId]);
    $attSchoolStudents = $stmtStA->fetchAll();

    $stmtAD = $db->prepare("
        SELECT DISTINCT a.activity_date
        FROM activities a
        JOIN schedules sc ON a.schedule_id = sc.id
        WHERE sc.school_id = ? AND sc.class_id = ? AND a.activity_type = 'activity' AND a.attendance_data IS NOT NULL
        ORDER BY a.activity_date ASC
    ");
    $stmtAD->execute([$selectedAttSchoolId, $selectedAttClassId]);
    $allAttDates = $stmtAD->fetchAll(PDO::FETCH_COLUMN);
    $attWeekDates = array_slice($allAttDates, 0, 4);
    $attWeekDatesNew = array_slice($allAttDates, 4, 4);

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

    // Bangun lookup attendance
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
                    'score' => $att['score'] ?? null,
                    'coach_name' => $aa['coach_name'],
                    'class_id' => $aa['class_id']
                ];
            }
        }
    }

    foreach ($attSchoolStudents as $student) {
        $sData = [
            'id' => $student['id'],
            'name' => $student['name'],
            'class_name' => $student['class_name'],
            'class_id' => $student['class_id'],
            'weeks' => [],
            'summary' => ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'total' => 0]
        ];

        foreach ($attWeekDates as $date) {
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

    // Batch BARU Kehadiran
    if (count($attWeekDates) === 4 && !empty($attWeekDatesNew)) {
        foreach ($attSchoolStudents as $student) {
            $sData = [
                'id' => $student['id'],
                'name' => $student['name'],
                'class_name' => $student['class_name'],
                'class_id' => $student['class_id'],
                'weeks' => [],
                'summary' => ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'total' => 0]
            ];

            foreach ($attWeekDatesNew as $date) {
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
                $attendanceByStudentNew[] = $sData;
                $hasNewKehadiranBatch = true;
            }
        }
    }
}

require_once 'includes/sidebar.php';
?>

<style>
.recap-siswa-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}
.recap-siswa-table th, .recap-siswa-table td {
    border: 1px solid #ddd;
    padding: 6px 8px;
    text-align: center;
    vertical-align: middle;
}
.recap-siswa-table th {
    background: var(--primary, #4361ee);
    color: white;
    font-weight: 600;
    font-size: 11px;
    white-space: nowrap;
}
.recap-siswa-table th.sub-header {
    background: #1565C0;
    font-size: 10px;
}
.recap-siswa-table td:nth-child(1),
.recap-siswa-table td:nth-child(2),
.recap-siswa-table td:nth-child(3) {
    text-align: left;
}
.recap-siswa-table tbody tr:nth-child(even) {
    background: #f8f9fa;
}
.recap-siswa-table tbody tr:hover {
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

.att-status {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 10px;
    font-weight: 700;
}
.att-hadir { background: #d4edda; color: #155724; }
.att-izin { background: #cce5ff; color: #004085; }
.att-sakit { background: #fff3cd; color: #856404; }
.att-alpha { background: #f8d7da; color: #721c24; }

.nilai-action-btns { display: none; }
.nilai-action-btns.show { display: flex; gap: 4px; justify-content: center; }
.nilai-action-btns button {
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px 6px;
    border-radius: 4px;
    font-size: 13px;
}
.nilai-action-btns .btn-hapus { color: #d32f2f; }
.nilai-action-btns .btn-hapus:hover { background: #ffebee; }
.coach-tag {
    display: inline-block;
    font-size: 9px;
    color: #666;
    background: #f0f0f0;
    padding: 1px 5px;
    border-radius: 8px;
    margin-top: 2px;
}
.keseluruhan-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 10px;
    flex-wrap: wrap;
}
.btn-kes-delete {
    background: #d32f2f;
    color: white;
    border: none;
    padding: 6px 14px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 500;
}
.btn-kes-delete:hover { background: #b71c1c; }
.btn-kes-print {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 6px 14px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 500;
}
.btn-kes-print:hover { background: #c0392b; }
</style>

<div class="content-area">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
        <i class="fas fa-user-graduate" style="font-size:24px;color:#4361ee;"></i>
        <div>
            <h2 style="margin:0;font-size:20px;">Rekapan Siswa</h2>
            <p style="margin:0;color:#888;font-size:12px;">Pantau nilai dan kehadiran siswa secara keseluruhan per sekolah (gabungan dari semua coach).</p>
        </div>
    </div>

    <?php if ($msg): ?>
    <div class="alert alert-<?= $msgType ?>" data-dismiss>
        <i class="fas fa-<?= $msgType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>"></i>
        <?= sanitize($msg) ?>
    </div>
    <?php endif; ?>

    <div class="tabs-wrapper">
        <div class="tabs">
            <button class="tab-btn active" data-tab="tab-rekap-nilai">📊 Rekapan Nilai</button>
            <button class="tab-btn" data-tab="tab-rekap-hadir">👥 Rekapan Kehadiran</button>
            <button class="tab-btn" data-tab="tab-rekap-keseluruhan">📋 Rekapan Keseluruhan</button>
        </div>

        <!-- TAB 1: Rekapan Nilai -->
        <div class="tab-content active" id="tab-rekap-nilai">
            <div class="card mt-2">
                <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                    <h3>📊 Rekapan Nilai Siswa</h3>
                    <?php if ($selectedSchoolId > 0 && $selectedClassId > 0): ?>
                    <button class="btn btn-danger btn-sm" onclick="openPrintPageNilai(<?= $selectedSchoolId ?>, <?= $selectedClassId ?>)" style="padding:6px 14px;">
                        <i class="fas fa-file-pdf"></i> Print/PDF
                    </button>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div style="margin-bottom:20px;padding:15px;background:#f8f9fa;border-radius:8px;border:1px solid #e0e0e0;">
                        <label for="schoolFilterProgress" style="display:block;margin-bottom:8px;font-weight:600;font-size:14px;">
                            <i class="fas fa-school"></i> Pilih Sekolah Mitra (per Kelas):
                        </label>
                        <div class="d-flex gap-1 align-center" style="flex-wrap:wrap;">
                            <select id="schoolFilterProgress" style="padding:8px 12px;border:1px solid #ccc;border-radius:6px;font-size:14px;min-width:300px;background:#fff;">
                                <option value="0|0">-- Pilih Sekolah & Kelas --</option>
                                <?php foreach ($schoolsWithProgress as $opt): ?>
                                <?php $val = $opt['school_id'] . '|' . $opt['class_id']; ?>
                                <?php $isSel = ($selectedSchoolId == $opt['school_id'] && $selectedClassId == $opt['class_id']); ?>
                                <option value="<?= $val ?>" <?= $isSel ? 'selected' : '' ?>><?= sanitize($opt['school_name']) ?>-<?= sanitize($opt['class_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-primary btn-sm" onclick="filterBySchoolNilai()" style="padding:8px 16px;">
                                <i class="fas fa-search"></i> Tampilkan
                            </button>
                            <?php if ($selectedSchoolId > 0 && $selectedClassId > 0): ?>
                            <button class="btn btn-secondary btn-sm" onclick="resetSchoolFilterNilai()" style="padding:8px 16px;">
                                <i class="fas fa-times"></i> Reset
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($selectedSchoolId == 0 || $selectedClassId == 0): ?>
                    <div class="empty-state">
                        <i class="fas fa-hand-pointer"></i>
                        <h4>Silakan Pilih Sekolah & Kelas</h4>
                        <p>Pilih sekolah mitra beserta kelasnya untuk menampilkan data nilai siswa dari kelas tersebut.</p>
                    </div>
                    <?php elseif (empty($progressByStudent) || empty($weekDates)): ?>
                    <div class="empty-state">
                        <i class="fas fa-graduation-cap"></i>
                        <h4>Belum ada data nilai</h4>
                        <p>Belum ada data nilai siswa untuk kelas yang dipilih.</p>
                    </div>
                    <?php else: ?>
                    <div style="margin-bottom:12px;padding:10px 15px;background:#e8f4fd;border-radius:6px;border-left:4px solid #2196F3;">
                        <strong><i class="fas fa-school"></i> <?= sanitize($selectedSchoolName) ?> - <?= sanitize($selectedClassName) ?></strong>
                        <span style="margin-left:10px;color:#666;font-size:13px;">(<?= count($progressByStudent) ?> siswa)</span>
                    </div>

                    <div class="table-responsive">
                        <table class="recap-siswa-table" id="nilaiSiswaTable">
                            <thead>
                                <tr>
                                    <th rowspan="2" style="min-width:35px;">No</th>
                                    <th rowspan="2" style="min-width:140px;text-align:left;">Nama Siswa</th>
                                    <th rowspan="2" style="min-width:90px;text-align:left;">Kelas</th>
                                    <?php for ($w = 0; $w < 4; $w++): ?>
                                    <?php if (isset($weekDates[$w])): ?>
                                    <th colspan="2">P<?= $w + 1 ?><br><small style="font-weight:normal;font-size:10px;"><?= date('d/m/Y', strtotime($weekDates[$w])) ?></small></th>
                                    <?php else: ?>
                                    <th colspan="2" style="color:rgba(255,255,255,0.5);">P<?= $w + 1 ?><br><small style="font-weight:normal;font-size:10px;">-</small></th>
                                    <?php endif; ?>
                                    <?php endfor; ?>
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
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="margin-top:12px;font-size:11px;color:#666;">
                        <strong>Keterangan:</strong> CP = Capaian Pembelajaran &nbsp;|&nbsp;
                        <span class="grade-badge grade-A" style="margin:0 2px;">A</span> Sangat Baik &nbsp;
                        <span class="grade-badge grade-B" style="margin:0 2px;">B</span> Baik &nbsp;
                        <span class="grade-badge grade-C" style="margin:0 2px;">C</span> Cukup &nbsp;
                        <span class="grade-badge grade-D" style="margin:0 2px;">D</span> Kurang
                    </div>

                    <?php if ($hasNewNilaiBatch && !empty($progressByStudentNew) && !empty($weekDatesNew)): ?>
                    <div style="margin-top:32px;padding-top:20px;border-top:2px dashed #cbd5e1;">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
                            <i class="fas fa-arrow-down" style="color:#4361ee;"></i>
                            <h4 style="margin:0;font-size:15px;color:#333;">Progress Nilai Terbaru dari Coach</h4>
                            <span style="background:#e0e7ff;color:#4361ee;font-size:11px;padding:2px 8px;border-radius:10px;font-weight:600;">BATCH BARU</span>
                        </div>
                        <div class="table-responsive">
                            <table class="recap-siswa-table" id="nilaiSiswaTableNew">
                                <thead>
                                    <tr>
                                        <th rowspan="2" style="min-width:35px;">No</th>
                                        <th rowspan="2" style="min-width:140px;text-align:left;">Nama Siswa</th>
                                        <th rowspan="2" style="min-width:90px;text-align:left;">Kelas</th>
                                        <?php for ($w = 0; $w < 4; $w++): ?>
                                        <?php if (isset($weekDatesNew[$w])): ?>
                                        <th colspan="2">P<?= $w + 1 ?><br><small style="font-weight:normal;font-size:10px;"><?= date('d/m/Y', strtotime($weekDatesNew[$w])) ?></small></th>
                                        <?php else: ?>
                                        <th colspan="2" style="color:rgba(255,255,255,0.5);">P<?= $w + 1 ?><br><small style="font-weight:normal;font-size:10px;">-</small></th>
                                        <?php endif; ?>
                                        <?php endfor; ?>
                                    </tr>
                                    <tr>
                                        <?php for ($w = 0; $w < 4; $w++): ?>
                                        <th class="sub-header" style="min-width:90px;font-size:10px;">CP</th>
                                        <th class="sub-header" style="min-width:50px;font-size:10px;">Nilai</th>
                                        <?php endfor; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($progressByStudentNew as $idx => $student): ?>
                                    <tr data-student-id="<?= $student['id'] ?>">
                                        <td><?= $idx + 1 ?></td>
                                        <td style="text-align:left;"><strong><?= sanitize($student['name']) ?></strong></td>
                                        <td style="text-align:left;"><?= sanitize($student['class_name']) ?></td>
                                        <?php for ($w = 0; $w < 4; $w++): ?>
                                        <?php if (isset($student['weeks'][$w])): ?>
                                        <?php $wk = $student['weeks'][$w]; ?>
                                        <td style="font-size:11px;max-width:100px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= sanitize($wk['cp']) ?>">
                                            <?= !empty($wk['cp']) ? sanitize($wk['cp']) : '-' ?>
                                        </td>
                                        <td>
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
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- TAB 2: Rekapan Kehadiran -->
        <div class="tab-content" id="tab-rekap-hadir">
            <div class="card mt-2">
                <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                    <h3>👥 Rekapan Kehadiran Siswa</h3>
                    <?php if ($selectedAttSchoolId > 0 && $selectedAttClassId > 0): ?>
                    <button class="btn btn-danger btn-sm" onclick="openPrintPageKehadiran(<?= $selectedAttSchoolId ?>, <?= $selectedAttClassId ?>)" style="padding:6px 14px;">
                        <i class="fas fa-file-pdf"></i> Print/PDF
                    </button>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <div style="margin-bottom:20px;padding:15px;background:#f8f9fa;border-radius:8px;border:1px solid #e0e0e0;">
                        <label for="schoolFilterAtt" style="display:block;margin-bottom:8px;font-weight:600;font-size:14px;">
                            <i class="fas fa-school"></i> Pilih Sekolah Mitra (per Kelas):
                        </label>
                        <div class="d-flex gap-1 align-center" style="flex-wrap:wrap;">
                            <select id="schoolFilterAtt" style="padding:8px 12px;border:1px solid #ccc;border-radius:6px;font-size:14px;min-width:300px;background:#fff;">
                                <option value="0|0">-- Pilih Sekolah & Kelas --</option>
                                <?php foreach ($schoolsWithAttendance as $opt): ?>
                                <?php $val = $opt['school_id'] . '|' . $opt['class_id']; ?>
                                <?php $isSel = ($selectedAttSchoolId == $opt['school_id'] && $selectedAttClassId == $opt['class_id']); ?>
                                <option value="<?= $val ?>" <?= $isSel ? 'selected' : '' ?>><?= sanitize($opt['school_name']) ?>-<?= sanitize($opt['class_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-primary btn-sm" onclick="filterBySchoolAtt()" style="padding:8px 16px;">
                                <i class="fas fa-search"></i> Tampilkan
                            </button>
                            <?php if ($selectedAttSchoolId > 0 && $selectedAttClassId > 0): ?>
                            <button class="btn btn-secondary btn-sm" onclick="resetSchoolFilterAtt()" style="padding:8px 16px;">
                                <i class="fas fa-times"></i> Reset
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($selectedAttSchoolId == 0 || $selectedAttClassId == 0): ?>
                    <div class="empty-state">
                        <i class="fas fa-hand-pointer"></i>
                        <h4>Silakan Pilih Sekolah & Kelas</h4>
                        <p>Pilih sekolah mitra beserta kelasnya untuk melihat data kehadiran siswa.</p>
                    </div>
                    <?php elseif (empty($attendanceByStudent) || empty($attWeekDates)): ?>
                    <div class="empty-state">
                        <i class="fas fa-clipboard-list"></i>
                        <h4>Belum ada data kehadiran</h4>
                        <p>Belum ada data kehadiran siswa untuk kelas yang dipilih.</p>
                    </div>
                    <?php else: ?>
                    <div style="margin-bottom:12px;padding:10px 15px;background:#e8f4fd;border-radius:6px;border-left:4px solid #2196F3;">
                        <strong><i class="fas fa-school"></i> <?= sanitize($selectedAttSchoolName) ?> - <?= sanitize($selectedAttClassName) ?></strong>
                        <span style="margin-left:10px;color:#666;font-size:13px;">(<?= count($attendanceByStudent) ?> siswa)</span>
                    </div>

                    <div class="table-responsive">
                        <table class="recap-siswa-table" id="kehadiranSiswaTable">
                            <thead>
                                <tr>
                                    <th rowspan="2" style="min-width:35px;">No</th>
                                    <th rowspan="2" style="min-width:140px;text-align:left;">Nama Siswa</th>
                                    <th rowspan="2" style="min-width:90px;text-align:left;">Kelas</th>
                                    <?php foreach ($attWeekDates as $w => $date): ?>
                                    <th style="min-width:90px;">P<?= $w + 1 ?><br><small style="font-weight:normal;font-size:10px;"><?= date('d/m/Y', strtotime($date)) ?></small></th>
                                    <?php endforeach; ?>
                                    <th rowspan="2" style="background:#155724;min-width:50px;">Hadir</th>
                                    <th rowspan="2" style="background:#004085;min-width:50px;">Izin</th>
                                    <th rowspan="2" style="background:#856404;min-width:50px;">Sakit</th>
                                    <th rowspan="2" style="background:#721c24;min-width:50px;">Alpha</th>
                                </tr>
                                <tr>
                                    <?php foreach ($attWeekDates as $w => $date): ?>
                                    <th class="sub-header" style="font-size:10px;">Status</th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendanceByStudent as $idx => $student): ?>
                                <?php $sum = $student['summary']; ?>
                                <tr data-student-id="<?= $student['id'] ?>">
                                    <td><?= $idx + 1 ?></td>
                                    <td style="text-align:left;"><strong><?= sanitize($student['name']) ?></strong></td>
                                    <td style="text-align:left;"><?= sanitize($student['class_name']) ?></td>
                                    <?php foreach ($student['weeks'] as $wkIdx => $wk): ?>
                                    <?php if ($wk !== null): ?>
                                    <?php $stKey = $wk['status'] ?: 'alpha'; $stLabel = ucfirst($stKey); ?>
                                    <td>
                                        <span class="att-status att-<?= $stKey ?>"><?= $stLabel ?></span>
                                        <?php if (!empty($wk['coach_name'])): ?>
                                        <div class="coach-tag"><?= sanitize($wk['coach_name']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <?php else: ?>
                                    <td style="color:#ccc;">-</td>
                                    <?php endif; ?>
                                    <?php endforeach; ?>
                                    <td><span class="att-status att-hadir"><?= $sum['hadir'] ?></span></td>
                                    <td><span class="att-status att-izin"><?= $sum['izin'] ?></span></td>
                                    <td><span class="att-status att-sakit"><?= $sum['sakit'] ?></span></td>
                                    <td><span class="att-status att-alpha"><?= $sum['alpha'] ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div style="margin-top:12px;font-size:11px;color:#666;">
                        <strong>Keterangan Status:</strong>
                        <span class="att-status att-hadir" style="margin:0 4px;">Hadir</span>
                        <span class="att-status att-izin" style="margin:0 4px;">Izin</span>
                        <span class="att-status att-sakit" style="margin:0 4px;">Sakit</span>
                        <span class="att-status att-alpha" style="margin:0 4px;">Alpha</span>
                    </div>

                    <?php if ($hasNewKehadiranBatch && !empty($attendanceByStudentNew) && !empty($attWeekDatesNew)): ?>
                    <div style="margin-top:32px;padding-top:20px;border-top:2px dashed #cbd5e1;">
                        <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
                            <i class="fas fa-arrow-down" style="color:#4361ee;"></i>
                            <h4 style="margin:0;font-size:15px;color:#333;">Kehadiran Terbaru dari Coach</h4>
                            <span style="background:#e0e7ff;color:#4361ee;font-size:11px;padding:2px 8px;border-radius:10px;font-weight:600;">BATCH BARU</span>
                        </div>
                        <div class="table-responsive">
                            <table class="recap-siswa-table" id="kehadiranSiswaTableNew">
                                <thead>
                                    <tr>
                                        <th rowspan="2" style="min-width:35px;">No</th>
                                        <th rowspan="2" style="min-width:140px;text-align:left;">Nama Siswa</th>
                                        <th rowspan="2" style="min-width:90px;text-align:left;">Kelas</th>
                                        <?php foreach ($attWeekDatesNew as $w => $date): ?>
                                        <th style="min-width:90px;">P<?= $w + 1 ?><br><small style="font-weight:normal;font-size:10px;"><?= date('d/m/Y', strtotime($date)) ?></small></th>
                                        <?php endforeach; ?>
                                        <th rowspan="2" style="background:#155724;min-width:50px;">Hadir</th>
                                        <th rowspan="2" style="background:#004085;min-width:50px;">Izin</th>
                                        <th rowspan="2" style="background:#856404;min-width:50px;">Sakit</th>
                                        <th rowspan="2" style="background:#721c24;min-width:50px;">Alpha</th>
                                    </tr>
                                    <tr>
                                        <?php foreach ($attWeekDatesNew as $w => $date): ?>
                                        <th class="sub-header" style="font-size:10px;">Status</th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendanceByStudentNew as $idx => $student): ?>
                                    <?php $sum = $student['summary']; ?>
                                    <tr data-student-id="<?= $student['id'] ?>">
                                        <td><?= $idx + 1 ?></td>
                                        <td style="text-align:left;"><strong><?= sanitize($student['name']) ?></strong></td>
                                        <td style="text-align:left;"><?= sanitize($student['class_name']) ?></td>
                                        <?php foreach ($student['weeks'] as $wkIdx => $wk): ?>
                                        <?php if ($wk !== null): ?>
                                        <?php $stKey = $wk['status'] ?: 'alpha'; $stLabel = ucfirst($stKey); ?>
                                        <td>
                                            <span class="att-status att-<?= $stKey ?>"><?= $stLabel ?></span>
                                            <?php if (!empty($wk['coach_name'])): ?>
                                            <div class="coach-tag"><?= sanitize($wk['coach_name']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <?php else: ?>
                                        <td style="color:#ccc;">-</td>
                                        <?php endif; ?>
                                        <?php endforeach; ?>
                                        <td><span class="att-status att-hadir"><?= $sum['hadir'] ?></span></td>
                                        <td><span class="att-status att-izin"><?= $sum['izin'] ?></span></td>
                                        <td><span class="att-status att-sakit"><?= $sum['sakit'] ?></span></td>
                                        <td><span class="att-status att-alpha"><?= $sum['alpha'] ?></span></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- TAB 3: Rekapan Keseluruhan -->
        <div class="tab-content" id="tab-rekap-keseluruhan">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>📋 Rekapan Keseluruhan</h3>
                </div>
                <div class="card-body">
                    <div style="margin-bottom:20px;padding:15px;background:#f8f9fa;border-radius:8px;border:1px solid #e0e0e0;">
                        <label for="schoolFilterKeseluruhan" style="display:block;margin-bottom:8px;font-weight:600;font-size:14px;">
                            <i class="fas fa-school"></i> Pilih Sekolah Mitra:
                        </label>
                        <div class="d-flex gap-1 align-center" style="flex-wrap:wrap;">
                            <select id="schoolFilterKeseluruhan" style="padding:8px 12px;border:1px solid #ccc;border-radius:6px;font-size:14px;min-width:250px;background:#fff;">
                                <option value="0">-- Pilih Sekolah --</option>
                                <?php foreach ($allSchools as $school): ?>
                                <option value="<?= $school['id'] ?>"><?= sanitize($school['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-primary btn-sm" onclick="loadKeseluruhan()" style="padding:8px 16px;">
                                <i class="fas fa-search"></i> Tampilkan
                            </button>
                        </div>
                        <p style="margin-top:8px;color:#666;font-size:12px;">
                            <i class="fas fa-info-circle"></i> Menampilkan gabungan data kehadiran dan nilai siswa. Tabel akan dipisah per kelas dan per batch (4 periode per tabel).
                        </p>
                    </div>

                    <div id="keseluruhanResult">
                        <div class="empty-state">
                            <i class="fas fa-hand-pointer"></i>
                            <h4>Silakan Pilih Sekolah</h4>
                            <p>Pilih sekolah mitra untuk melihat rekapan keseluruhan (kehadiran + nilai) siswa.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Hidden forms -->
<form id="deletePermanentForm" method="POST" style="display:none;">
    <input type="hidden" name="action" value="delete_student_grades_permanent">
    <input type="hidden" name="student_id" id="deleteStudentId" value="">
    <input type="hidden" name="school_id" id="deleteSchoolId" value="">
</form>

<form id="deleteKehadiranForm" method="POST" style="display:none;">
    <input type="hidden" name="action" value="delete_student_attendance_permanent">
    <input type="hidden" name="student_id" id="deleteStudentIdHadir" value="">
    <input type="hidden" name="att_school_id" id="deleteAttSchoolId" value="">
</form>

<script>
function openPrintPageNilai(schoolId, classId) {
    var url = 'report_print.php?type=student_progress&school_id=' + schoolId + '&class_id=' + classId;
    window.open(url, '_blank');
}

function openPrintPageKehadiran(schoolId, classId) {
    var url = 'report_print.php?type=student_attendance_detail&school_id=' + schoolId + '&class_id=' + classId;
    window.open(url, '_blank');
}

function filterBySchoolNilai() {
    var val = document.getElementById('schoolFilterProgress').value;
    if (!val || val === '0|0') { alert('Silakan pilih sekolah & kelas terlebih dahulu.'); return; }
    var parts = val.split('|');
    var url = new URL(window.location.href);
    url.searchParams.set('school_id', parts[0]);
    url.searchParams.set('class_id', parts[1]);
    url.searchParams.set('tab', 'tab-rekap-nilai');
    window.location.href = url.toString();
}

function resetSchoolFilterNilai() {
    var url = new URL(window.location.href);
    url.searchParams.delete('school_id');
    url.searchParams.delete('class_id');
    url.searchParams.set('tab', 'tab-rekap-nilai');
    window.location.href = url.toString();
}

function filterBySchoolAtt() {
    var val = document.getElementById('schoolFilterAtt').value;
    if (!val || val === '0|0') { alert('Silakan pilih sekolah & kelas terlebih dahulu.'); return; }
    var parts = val.split('|');
    var url = new URL(window.location.href);
    url.searchParams.set('att_school_id', parts[0]);
    url.searchParams.set('att_class_id', parts[1]);
    url.searchParams.set('tab', 'tab-rekap-hadir');
    window.location.href = url.toString();
}

function resetSchoolFilterAtt() {
    var url = new URL(window.location.href);
    url.searchParams.delete('att_school_id');
    url.searchParams.delete('att_class_id');
    url.searchParams.set('tab', 'tab-rekap-hadir');
    window.location.href = url.toString();
}

// Auto-open tab from URL
document.addEventListener('DOMContentLoaded', function() {
    var urlParams = new URLSearchParams(window.location.search);
    var tabParam = urlParams.get('tab');
    if (tabParam) {
        document.querySelectorAll('.tab-btn').forEach(function(btn) { btn.classList.remove('active'); });
        document.querySelectorAll('.tab-content').forEach(function(content) { content.classList.remove('active'); });
        var targetBtn = document.querySelector('.tab-btn[data-tab="' + tabParam + '"]');
        var targetContent = document.getElementById(tabParam);
        if (targetBtn) targetBtn.classList.add('active');
        if (targetContent) targetContent.classList.add('active');
    }
});

// ==========================================================
// TAB 3: Rekapan Keseluruhan
// ==========================================================
var currentKeseluruhanSchoolId = 0;
var currentKeseluruhanSchoolName = '';

function loadKeseluruhan() {
    var schoolSel = document.getElementById('schoolFilterKeseluruhan');
    var schoolId = schoolSel.value;
    if (schoolId == '0') { alert('Silakan pilih sekolah terlebih dahulu.'); return; }
    currentKeseluruhanSchoolId = schoolId;
    currentKeseluruhanSchoolName = schoolSel.options[schoolSel.selectedIndex].text;

    var div = document.getElementById('keseluruhanResult');
    div.innerHTML = '<div class="text-center" style="padding:40px;"><i class="fas fa-spinner fa-spin"></i> Memuat data...</div>';

    fetch("api.php?action=get_combined_recap&school_id=" + schoolId)
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.error) {
            div.innerHTML = '<div class="empty-state"><i class="fas fa-exclamation-triangle"></i><h4>Error</h4><p>' + data.error + '</p></div>';
            return;
        }

        var students = data.students || [];
        var allDates = data.all_dates || [];

        if (students.length === 0 || allDates.length === 0) {
            div.innerHTML = '<div class="empty-state"><i class="fas fa-clipboard-list"></i><h4>Belum ada data</h4><p>Belum ada data kehadiran dan nilai untuk sekolah ini.</p></div>';
            return;
        }

        // Group students by class
        var classGroups = {};
        var classOrder = [];
        students.forEach(function(st) {
            var cid = st.class_id;
            if (!classGroups[cid]) {
                classGroups[cid] = {
                    class_id: cid,
                    class_name: st.class_name,
                    coach_name: st.coach_name,
                    students: []
                };
                classOrder.push(cid);
            }
            classGroups[cid].students.push(st);
        });

        var html = '';
        var tableIdCounter = 0;

        // Print/PDF button at top-right (single button for all data)
        html += '<div style="display:flex;justify-content:flex-end;margin-bottom:12px;">';
        html += '<button type="button" class="btn-kes-print" onclick="printKeseluruhanAll()">';
        html += '<i class="fas fa-file-pdf"></i> Print/PDF';
        html += '</button>';
        html += '</div>';

        classOrder.forEach(function(cid, classIdx) {
            var grp = classGroups[cid];
            var clsStudents = grp.students;

            // Collect dates relevant to this class
            var dateSet = {};
            clsStudents.forEach(function(st) {
                st.periods.forEach(function(p) { dateSet[p.date] = true; });
            });
            var clsDates = Object.keys(dateSet).sort();
            if (clsDates.length === 0) return;

            // Split into batches of 4
            var batches = [];
            for (var i = 0; i < clsDates.length; i += 4) {
                batches.push(clsDates.slice(i, i + 4));
            }

            if (classIdx > 0) html += '<div style="margin-top:28px;"></div>';
            html += '<div style="margin-top:16px;padding:10px 15px;background:#fff3cd;border-radius:6px;border-left:4px solid #f59e0b;">';
            html += '<strong style="font-size:14px;color:#333;"><i class="fas fa-chalkboard"></i> Kelas: ' + grp.class_name + '</strong>';
            if (grp.coach_name) html += '<span style="margin-left:10px;color:#666;font-size:12px;">Coach: ' + grp.coach_name + '</span>';
            html += '<span style="margin-left:10px;color:#666;font-size:12px;">(' + clsStudents.length + ' siswa)</span>';
            html += '</div>';

            batches.forEach(function(batchDates, batchIdx) {
                var tableId = 'keseluruhanTable_' + (tableIdCounter++);
                var isComplete = (batchDates.length === 4);

                if (batchIdx > 0) {
                    html += '<div style="margin-top:20px;padding-top:14px;border-top:2px dashed #cbd5e1;">';
                    html += '<div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">';
                    html += '<i class="fas fa-arrow-down" style="color:#4361ee;"></i>';
                    html += '<strong style="font-size:13px;color:#333;">' + grp.class_name + ' - Batch ' + (batchIdx + 1) + '</strong>';
                    html += '<span style="background:#e0e7ff;color:#4361ee;font-size:11px;padding:2px 8px;border-radius:10px;font-weight:600;">BATCH BARU</span>';
                    html += '</div>';
                }

                html += '<div class="table-responsive" style="margin-top:8px;" data-table-wrapper="' + tableId + '"><table class="recap-siswa-table" id="' + tableId + '">';
                html += '<thead><tr>';
                html += '<th rowspan="2" style="min-width:35px;">No</th>';
                html += '<th rowspan="2" style="min-width:140px;text-align:left;">Nama Siswa</th>';
                html += '<th rowspan="2" style="min-width:80px;text-align:left;">Kelas</th>';
                html += '<th rowspan="2" style="min-width:80px;text-align:left;">Coach</th>';

                for (var p = 0; p < 4; p++) {
                    if (p < batchDates.length) {
                        var d = new Date(batchDates[p]);
                        var dateStr = ("0" + d.getDate()).slice(-2) + "/" + ("0" + (d.getMonth()+1)).slice(-2) + "/" + d.getFullYear();
                        html += '<th colspan="3">P' + (p + 1) + '<br><small style="font-weight:normal;font-size:10px;">' + dateStr + '</small></th>';
                    } else {
                        html += '<th colspan="3" style="color:rgba(255,255,255,0.5);">P' + (p + 1) + '<br><small style="font-weight:normal;font-size:10px;">-</small></th>';
                    }
                }

                html += '</tr><tr>';
                for (var p = 0; p < 4; p++) {
                    html += '<th class="sub-header" style="min-width:80px;font-size:9px;">CP</th>';
                    html += '<th class="sub-header" style="min-width:70px;font-size:9px;">Kehadiran</th>';
                    html += '<th class="sub-header" style="min-width:45px;font-size:9px;">Nilai</th>';
                }
                html += '</tr></thead><tbody>';

                clsStudents.forEach(function(st, idx) {
                    html += '<tr><td>' + (idx + 1) + '</td>';
                    html += '<td style="text-align:left;"><strong>' + st.name + '</strong></td>';
                    html += '<td style="text-align:left;">' + st.class_name + '</td>';
                    html += '<td style="text-align:left;font-size:11px;">' + (st.coach_name || '-') + '</td>';

                    for (var p = 0; p < 4; p++) {
                        if (p < batchDates.length) {
                            var targetDate = batchDates[p];
                            var periodData = null;
                            for (var k = 0; k < st.periods.length; k++) {
                                if (st.periods[k].date === targetDate) { periodData = st.periods[k]; break; }
                            }
                            if (periodData) {
                                var cpText = periodData.cp || '-';
                                html += '<td style="font-size:10px;max-width:80px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="' + cpText + '">' + cpText + '</td>';
                                var status = periodData.status;
                                if (status) {
                                    var statusLabel = status.charAt(0).toUpperCase() + status.slice(1);
                                    html += '<td><span class="att-status att-' + status + '">' + statusLabel + '</span></td>';
                                } else {
                                    html += '<td style="color:#ccc;">-</td>';
                                }
                                var gradeVal = periodData.grade;
                                if (gradeVal) {
                                    html += '<td><span class="grade-badge grade-' + gradeVal + '">' + gradeVal + '</span></td>';
                                } else {
                                    html += '<td style="color:#ccc;">-</td>';
                                }
                            } else {
                                html += '<td style="color:#ccc;">-</td><td style="color:#ccc;">-</td><td style="color:#ccc;">-</td>';
                            }
                        } else {
                            html += '<td style="color:#ccc;">-</td><td style="color:#ccc;">-</td><td style="color:#ccc;">-</td>';
                        }
                    }
                    html += '</tr>';
                });

                html += '</tbody></table></div>';

                // Action buttons row: Delete only (Print/PDF is at the top)
                var batchDatesJson = JSON.stringify(batchDates).replace(/"/g, '&quot;');
                html += '<div class="keseluruhan-actions" data-for-table="' + tableId + '">';
                html += '<button type="button" class="btn-kes-delete" onclick="deleteKeseluruhanBatchClass(' + parseInt(currentKeseluruhanSchoolId) + ', ' + cid + ', ' + batchDatesJson + ', \'' + tableId + '\')">';
                html += '<i class="fas fa-trash-alt"></i> Delete';
                html += '</button>';
                html += '</div>';

                if (batchIdx > 0) html += '</div>';
            });
        });

        html += '<div style="margin-top:16px;font-size:11px;color:#666;">';
        html += '<strong>Keterangan:</strong> CP = Capaian Pembelajaran &nbsp;|&nbsp; ';
        html += '<span class="att-status att-hadir" style="margin:0 2px;">Hadir</span> ';
        html += '<span class="att-status att-izin" style="margin:0 2px;">Izin</span> ';
        html += '<span class="att-status att-sakit" style="margin:0 2px;">Sakit</span> ';
        html += '<span class="att-status att-alpha" style="margin:0 2px;">Alpha</span> &nbsp;|&nbsp; ';
        html += '<span class="grade-badge grade-A" style="margin:0 2px;">A</span> Sangat Baik ';
        html += '<span class="grade-badge grade-B" style="margin:0 2px;">B</span> Baik ';
        html += '<span class="grade-badge grade-C" style="margin:0 2px;">C</span> Cukup ';
        html += '<span class="grade-badge grade-D" style="margin:0 2px;">D</span> Kurang';
        html += '<br><em>* Klik tombol Print/PDF di atas untuk mencetak seluruh data.</em>';
        html += '</div>';

        div.innerHTML = html;
    })
    .catch(function() {
        div.innerHTML = '<div class="alert alert-danger">Gagal memuat data rekapan keseluruhan.</div>';
    });
}

function deleteKeseluruhanBatchClass(schoolId, classId, batchDates, tableId) {
    if (!schoolId || !classId) { alert('Data tidak lengkap.'); return; }
    if (!confirm('PERINGATAN: Data tabel kelas ini akan DIHAPUS PERMANEN.\n\nData ini juga akan terhapus permanen di halaman "Rekapan Keseluruhan Aktivitas" (admin_recap.php).\n\nYakin ingin melanjutkan?')) return;
    if (!confirm('Konfirmasi sekali lagi: Hapus permanen data tabel ini?')) return;

    fetch("api.php?action=delete_combined_recap_batch_class", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            school_id: parseInt(schoolId),
            class_id: parseInt(classId),
            batch_dates: batchDates
        })
    })
    .then(function(r) { return r.json(); })
    .then(function(result) {
        if (result.success) {
            alert('Data berhasil dihapus permanen! (' + (result.deleted || 0) + ' aktivitas dihapus dari database)\n\nData juga sudah terhapus di halaman Rekapan Keseluruhan Aktivitas.');
            loadKeseluruhan();
        } else {
            alert('Gagal menghapus data: ' + (result.error || 'Unknown error'));
        }
    })
    .catch(function() {
        alert('Gagal menghapus data. Silakan coba lagi.');
    });
}

function printKeseluruhanAll() {
    var resultDiv = document.getElementById('keseluruhanResult');
    if (!resultDiv) { alert('Data tidak ditemukan.'); return; }

    // Clone the result div and remove delete buttons for printing
    var clone = resultDiv.cloneNode(true);
    var deleteBtns = clone.querySelectorAll('.keseluruhan-actions');
    deleteBtns.forEach(function(btn) { btn.remove(); });
    var printBtn = clone.querySelector('.btn-kes-print');
    if (printBtn) printBtn.closest('div').remove();

    var printWin = window.open('', '_blank');
    printWin.document.write('<html><head><title>Rekapan Keseluruhan Siswa - Algoland Academy</title>');
    printWin.document.write('<style>');
    printWin.document.write('* { margin: 0; padding: 0; box-sizing: border-box; }');
    printWin.document.write('body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; font-size: 12px; color: #333; background: #fff; padding: 20px 30px; }');
    printWin.document.write('.print-header { text-align: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 3px solid #000; }');
    printWin.document.write('.print-header h1 { font-size: 18px; font-weight: 700; color: #000; }');
    printWin.document.write('.print-header h2 { font-size: 14px; font-weight: 600; color: #333; }');
    printWin.document.write('.print-header .subtitle { font-size: 15px; font-weight: 600; margin-top: 8px; }');
    printWin.document.write('.print-info { font-size: 11px; color: #666; }');
    printWin.document.write('.school-info { margin-bottom: 12px; padding: 8px 12px; background: #f5f5f5; border-left: 4px solid #000; }');
    printWin.document.write('table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 11px; border: 1px solid #000; }');
    printWin.document.write('table thead th { background: #000; color: #fff; padding: 6px 5px; text-align: center; font-weight: 600; font-size: 10px; border: 1px solid #000; }');
    printWin.document.write('table thead th.sub-header { background: #222; color: #fff; }');
    printWin.document.write('table tbody td { padding: 5px; border: 1px solid #000; text-align: center; }');
    printWin.document.write('table tbody tr:nth-child(even) { background: #f2f2f2; }');
    printWin.document.write('.att-status { display: inline-block; padding: 1px 5px; border-radius: 3px; font-size: 9px; font-weight: 700; }');
    printWin.document.write('.att-hadir { background: #d4edda; color: #155724; }');
    printWin.document.write('.att-izin { background: #cce5ff; color: #004085; }');
    printWin.document.write('.att-sakit { background: #fff3cd; color: #856404; }');
    printWin.document.write('.att-alpha { background: #f8d7da; color: #721c24; }');
    printWin.document.write('.grade-badge { display: inline-block; padding: 2px 6px; border-radius: 3px; font-size: 10px; font-weight: 700; }');
    printWin.document.write('.grade-A { background: #28a745; color: #fff; }');
    printWin.document.write('.grade-B { background: #007bff; color: #fff; }');
    printWin.document.write('.grade-C { background: #ffc107; color: #000; }');
    printWin.document.write('.grade-D { background: #dc3545; color: #fff; }');
    printWin.document.write('.legend { margin-top: 10px; font-size: 10px; }');
    printWin.document.write('.batch-separator { margin-top: 24px; padding-top: 16px; border-top: 2px dashed #999; }');
    printWin.document.write('.keseluruhan-actions { display: none; }');
    printWin.document.write('@media print { .keseluruhan-actions { display: none !important; } body { padding: 10px 15px; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; } table thead th { background: #000 !important; color: #fff !important; } .grade-A { background: #28a745 !important; color: #fff !important; } .grade-B { background: #007bff !important; color: #fff !important; } .grade-C { background: #ffc107 !important; color: #000 !important; } .grade-D { background: #dc3545 !important; color: #fff !important; } .att-hadir { background: #d4edda !important; color: #155724 !important; } .att-izin { background: #cce5ff !important; color: #004085 !important; } .att-sakit { background: #fff3cd !important; color: #856404 !important; } .att-alpha { background: #f8d7da !important; color: #721c24 !important; } }');
    printWin.document.write('</style></head><body>');
    printWin.document.write('<div class="print-header">');
    printWin.document.write('<h1>Algoland Academy</h1>');
    printWin.document.write('<h2>Sistem Penjadwalan Coach</h2>');
    printWin.document.write('<div class="subtitle">Rekapan Keseluruhan Siswa</div>');
    printWin.document.write('<div class="print-info">Dicetak pada: ' + new Date().toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'}) + ', ' + new Date().toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit'}) + ' WIB</div>');
    printWin.document.write('</div>');
    printWin.document.write('<div class="school-info"><strong>Sekolah: ' + currentKeseluruhanSchoolName + '</strong></div>');
    printWin.document.write(clone.innerHTML);
    printWin.document.write('</body></html>');
    printWin.document.close();
    printWin.focus();
    setTimeout(function() { printWin.print(); }, 300);
}
</script>

<?php require_once 'includes/footer.php'; ?>