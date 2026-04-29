<?php
require_once 'includes/header.php';
$pageTitle = isAdmin() ? 'Rekapan Daftar Nilai' : 'Rekapan Daftar Nilai';

if (!isLoggedIn()) {
    redirect('index.php');
}

$db = getDB();
$msg = '';
$msgType = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'add_grades':
                if (!isCoach()) break;
                $scheduleId = (int)$_POST['schedule_id'];
                $coachId = (int)$_POST['coach_id'];
                $actDate = $_POST['activity_date'];

                $gradesData = null;
                if (isset($_POST['student_cp']) && is_array($_POST['student_cp'])) {
                    $gradesArr = [];
                    foreach ($_POST['student_cp'] as $studentId => $cp) {
                        $grade = isset($_POST['student_grade'][$studentId]) ? $_POST['student_grade'][$studentId] : '';
                        $status = isset($_POST['student_status'][$studentId]) ? $_POST['student_status'][$studentId] : 'hadir';
                        $gradesArr[] = [
                            'student_id' => (int)$studentId,
                            'status' => $status,
                            'cp' => trim($cp),
                            'grade' => $grade
                        ];
                    }
                    $gradesData = json_encode($gradesArr);
                }

                // Also insert into student_progress for students who are present and have grades
                if (isset($_POST['student_cp']) && is_array($_POST['student_cp'])) {
                    foreach ($_POST['student_cp'] as $studentId => $cp) {
                        $grade = isset($_POST['student_grade'][$studentId]) ? $_POST['student_grade'][$studentId] : '';
                        $status = isset($_POST['student_status'][$studentId]) ? $_POST['student_status'][$studentId] : 'hadir';
                        if ($status === 'hadir' && !empty($grade)) {
                            $stmtProg = $db->prepare("INSERT INTO student_progress (student_id, schedule_id, coach_id, assessment_date, materi, score, grade, notes) VALUES (?, ?, ?, ?, ?, NULL, ?, '')");
                            $stmtProg->execute([(int)$studentId, $scheduleId, $coachId, $actDate, trim($cp), $grade]);
                        }
                    }
                }

                // PERBAIKAN: Cek apakah ada grade activity yang BELUM di-submit untuk tanggal ini.
                // Jika yang ada sudah di-submit, buat activity BARU agar data tidak tersembunyi dari coach.
                $stmtCheck = $db->prepare("SELECT id, grades_data, notes FROM activities WHERE schedule_id = ? AND activity_date = ? AND activity_type = 'grade' ORDER BY id DESC LIMIT 1");
                $stmtCheck->execute([$scheduleId, $actDate]);
                $existingGradeAct = $stmtCheck->fetch();

                $isSubmitted = false;
                if ($existingGradeAct && !empty($existingGradeAct['notes']) && strpos($existingGradeAct['notes'], '[SUBMITTED]') !== false) {
                    $isSubmitted = true;
                }

                if ($existingGradeAct && !$isSubmitted) {
                    // Update existing grade activity yang belum di-submit - merge grades_data
                    $existingGrades = [];
                    if (!empty($existingGradeAct['grades_data'])) {
                        $existingGrades = json_decode($existingGradeAct['grades_data'], true) ?: [];
                    }
                    $newGrades = json_decode($gradesData, true) ?: [];
                    
                    // Merge: update existing students, add new ones
                    foreach ($newGrades as $newGd) {
                        $found = false;
                        foreach ($existingGrades as &$exGd) {
                            if ((int)$exGd['student_id'] === (int)$newGd['student_id']) {
                                $exGd['cp'] = $newGd['cp'];
                                $exGd['grade'] = $newGd['grade'];
                                $exGd['status'] = $newGd['status'];
                                $found = true;
                                break;
                            }
                        }
                        unset($exGd);
                        if (!$found) {
                            $existingGrades[] = $newGd;
                        }
                    }
                    
                    $mergedJson = json_encode($existingGrades);
                    $stmtUp = $db->prepare("UPDATE activities SET grades_data = ?, updated_at = NOW() WHERE id = ?");
                    $stmtUp->execute([$mergedJson, $existingGradeAct['id']]);
                } else {
                    // Insert new grade activity (baik karena belum ada, maupun yang sudah di-submit)
                    $stmt = $db->prepare("INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES (?, ?, ?, ?, 'grade')");
                    $stmt->execute([$scheduleId, $coachId, $actDate, $gradesData]);
                }

                $coachName = $db->prepare("SELECT nickname FROM coaches WHERE id = ?");
                $coachName->execute([$coachId]);
                $cn = $coachName->fetchColumn();
                $reminderMsg = $cn . ' telah mengisi daftar nilai tanggal ' . formatDate($actDate) . '.';
                $db->prepare("UPDATE schedules SET reminder_message = ?, notification_status = 'pending', last_notified_at = NOW() WHERE id = ?")->execute([$reminderMsg, $scheduleId]);

                $msg = 'Nilai siswa berhasil disimpan!';
                $msgType = 'success';
                break;

            case 'delete_grade_activity':
                $activityId = (int)$_POST['activity_id'];
                if (isAdmin()) {
                    $stmt = $db->prepare("DELETE FROM activities WHERE id = ? AND activity_type = 'grade'");
                    $stmt->execute([$activityId]);
                    $msg = 'Data nilai berhasil dihapus.';
                    $msgType = 'success';
                } elseif (isCoach()) {
                    $stmt = $db->prepare("DELETE FROM activities WHERE id = ? AND coach_id = ? AND activity_type = 'grade'");
                    $stmt->execute([$activityId, getCoachId()]);
                    $msg = 'Data nilai berhasil dihapus.';
                    $msgType = 'success';
                }
                break;

            case 'submit_rekap_nilai':
                if (!isCoach()) break;
                $scheduleId = (int)$_POST['submit_schedule_id'];
                $coachId = getCoachId();

                // Mark grade activities as submitted (coach won't see them anymore, admin still can)
                $stmt = $db->prepare("UPDATE activities SET notes = CONCAT(IFNULL(notes,''), ' [SUBMITTED]') WHERE schedule_id = ? AND coach_id = ? AND activity_type = 'grade' AND (notes IS NULL OR notes NOT LIKE '%[SUBMITTED]%')");
                $stmt->execute([$scheduleId, $coachId]);

                // PERBAIKAN Issue 1: Juga tandai attendance activities sebagai submitted agar tanggal P1-P4
                // ter-reset dari tampilan coach di Progress Nilai Siswa. Admin tetap bisa melihat semua data.
                $stmtAtt = $db->prepare("UPDATE activities SET notes = CONCAT(IFNULL(notes,''), ' [SUBMITTED]') WHERE schedule_id = ? AND coach_id = ? AND activity_type = 'activity' AND (notes IS NULL OR notes NOT LIKE '%[SUBMITTED]%')");
                $stmtAtt->execute([$scheduleId, $coachId]);

                $msg = 'Rekap nilai berhasil di-submit! Data telah direset untuk pekan berikutnya.';
                $msgType = 'success';
                break;

            case 'add_student_quick_grade':
                if (!isCoach() && !isAdmin()) break;
                $studentName = trim($_POST['student_name'] ?? '');
                $studentGender = $_POST['student_gender'] ?? 'L';
                $studentScheduleId = (int)$_POST['student_schedule_id'];

                if (empty($studentName) || !$studentScheduleId) {
                    $msg = 'Nama siswa dan jadwal harus diisi.';
                    $msgType = 'danger';
                    break;
                }

                $stmtSched = $db->prepare("SELECT class_id FROM schedules WHERE id = ?");
                $stmtSched->execute([$studentScheduleId]);
                $schedInfo = $stmtSched->fetch();

                if (!$schedInfo) {
                    $msg = 'Jadwal tidak ditemukan.';
                    $msgType = 'danger';
                    break;
                }

                $stmtIns = $db->prepare("INSERT INTO students (name, class_id, gender, status) VALUES (?, ?, ?, 'active')");
                $stmtIns->execute([$studentName, $schedInfo['class_id'], $studentGender]);

                $msg = 'Siswa "' . sanitize($studentName) . '" berhasil ditambahkan.';
                $msgType = 'success';
                break;
        }
    } catch (PDOException $e) {
        $msg = 'Error: ' . $e->getMessage();
        $msgType = 'danger';
    }
}

// Get all schedules
$allSchedules = $db->query("
    SELECT sc.*, s.name as school_name, cl.class_name, c.nickname as coach_name, sc.coach_id
    FROM schedules sc
    JOIN schools s ON sc.school_id = s.id
    JOIN classes cl ON sc.class_id = cl.id
    JOIN coaches c ON sc.coach_id = c.id
    WHERE sc.status = 'active'
    ORDER BY FIELD(sc.day, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')
")->fetchAll();

// Get schedules for recap dropdown
$recapSchedules = $db->query("
    SELECT sc.id, sc.day, s.name as school_name, cl.class_name, c.nickname as coach_name, sc.coach_id
    FROM schedules sc
    JOIN schools s ON sc.school_id = s.id
    JOIN classes cl ON sc.class_id = cl.id
    JOIN coaches c ON sc.coach_id = c.id
    WHERE sc.status = 'active'
    ORDER BY FIELD(sc.day, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')
")->fetchAll();

require_once 'includes/sidebar.php';
?>

<style>
.rekap-nilai-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.rekap-nilai-table th, .rekap-nilai-table td {
    border: 1px solid #ddd;
    padding: 6px 8px;
    text-align: center;
    vertical-align: middle;
}
.rekap-nilai-table th {
    background: var(--primary);
    color: white;
    font-weight: 600;
    font-size: 11px;
    white-space: nowrap;
}
.rekap-nilai-table th.sub-header {
    background: #1565C0;
    font-size: 10px;
}
.rekap-nilai-table td:first-child,
.rekap-nilai-table td:nth-child(2) {
    text-align: left;
}
.rekap-nilai-table tbody tr:nth-child(even) {
    background: #f8f9fa;
}
.rekap-nilai-table tbody tr:hover {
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
.cp-text {
    font-size: 11px;
    color: #555;
    max-width: 120px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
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
.btn-submit-rekap {
    background: var(--primary);
    color: white;
    border: none;
    padding: 8px 16px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.2s;
}
.btn-submit-rekap:hover {
    opacity: 0.9;
}
.rekap-action-btns {
    display: none;
}
.rekap-action-btns.show {
    display: flex;
    gap: 4px;
    justify-content: center;
}
.rekap-action-btns button {
    background: none;
    border: none;
    cursor: pointer;
    padding: 4px 6px;
    border-radius: 4px;
    font-size: 13px;
    transition: background 0.2s;
}
.rekap-action-btns .btn-edit { color: #1565C0; }
.rekap-action-btns .btn-edit:hover { background: #e3f2fd; }
.rekap-action-btns .btn-hapus { color: #d32f2f; }
.rekap-action-btns .btn-hapus:hover { background: #ffebee; }
.note-box {
    margin-top: 14px;
    padding: 10px 14px;
    background: #fffde7;
    border-left: 4px solid #fbc02d;
    border-radius: 4px;
    font-size: 12px;
    color: #5d4037;
}
.note-box i { margin-right: 6px; color: #f9a825; }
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
            <?php if (isCoach()): ?>
            <button class="tab-btn active" data-tab="tab-input-nilai">&#x1F4DD; Input Nilai Siswa</button>
            <button class="tab-btn" data-tab="tab-progress-nilai">&#x1F4CA; Progress Nilai Siswa</button>
            <?php else: ?>
            <button class="tab-btn active" data-tab="tab-progress-nilai">&#x1F4CA; Progress Nilai Siswa</button>
            <?php endif; ?>
        </div>

        <?php if (isCoach()): ?>
        <!-- Tab: Input Nilai Siswa -->
        <div class="tab-content active" id="tab-input-nilai">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>&#x1F4DD; Input Nilai Siswa</h3>
                </div>
                <div class="card-body">
                    <form method="POST" id="gradeForm">
                        <input type="hidden" name="action" value="add_grades">
                        <input type="hidden" name="coach_id" value="<?= getCoachId() ?>">

                        <div class="form-row">
                            <div class="form-group">
                                <label>Jadwal *</label>
                                <select name="schedule_id" id="gradeScheduleSelect" required onchange="loadStudentsGrade(this.value)">
                                    <option value="">-- Pilih Jadwal --</option>
                                    <?php foreach ($allSchedules as $sc): ?>
                                    <?php if (isCoach() && $sc['coach_id'] != getCoachId()) continue; ?>
                                    <option value="<?= $sc['id'] ?>">
                                        <?= $sc['day'] ?> | <?= sanitize($sc['school_name']) ?> - <?= sanitize($sc['class_name']) ?> (<?= formatTime($sc['start_time']) ?>-<?= formatTime($sc['end_time']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tanggal *</label>
                                <input type="date" name="activity_date" id="gradeActivityDate" required value="<?= date('Y-m-d') ?>" onchange="reloadStudentsGrade()">
                            </div>
                        </div>

                        <div id="studentGradeSection" style="display:none;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin:20px 0 12px;">
                                <h4 style="margin:0;"><i class="fas fa-users"></i> Nilai Siswa</h4>
                                <button type="button" id="btnTambahSiswaGrade" style="display:none;background:none;border:1px solid #ddd;border-radius:6px;padding:6px 10px;cursor:pointer;color:var(--primary);font-size:14px;" title="Tambah Siswa" onclick="showAddStudentGradeModal()">
                                    <i class="fas fa-user-plus"></i>
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table id="studentGradeTable">
                                    <thead>
                                        <tr>
                                            <th style="min-width:40px;">No</th>
                                            <th style="min-width:150px;text-align:left;">Nama Siswa</th>
                                            <th style="min-width:180px;">Capaian Pembelajaran</th>
                                            <th style="min-width:90px;">Nilai</th>
                                        </tr>
                                    </thead>
                                    <tbody id="studentGradeList"></tbody>
                                </table>
                            </div>
                            <div class="note-box">
                                <i class="fas fa-lightbulb"></i>
                                <strong>Catatan:</strong> Status kehadiran siswa diambil otomatis dari data Daftar Hadir. Siswa yang tidak hadir akan otomatis di-disable.
                            </div>
                        </div>

                        <div class="mt-2">
                            <button type="submit" class="btn btn-secondary"><i class="fas fa-save"></i> Simpan Nilai</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tab: Progress Nilai Siswa -->
        <div class="tab-content <?= isAdmin() ? 'active' : '' ?>" id="tab-progress-nilai">
            <div class="card mt-2">
                <div class="card-header">
                    <h3><i class="fas fa-table" style="color:var(--primary);margin-right:8px;"></i> Progress Nilai Siswa</h3>
                </div>
                <div class="card-body">
                    <p style="margin-bottom:16px;color:var(--text-secondary);font-size:13px;">
                        Pilih sekolah dan jadwal untuk melihat progress nilai siswa. Kolom P1-P4 terhubung dengan data kehadiran dari halaman Rekapan Daftar Hadir.
                    </p>
                    <div class="form-group" style="max-width:500px;">
                        <label>Sekolah dan Jadwal</label>
                        <select id="gradeRecapScheduleSelect" onchange="loadProgressNilai(this.value)">
                            <option value="">-- Pilih Sekolah dan Jadwal --</option>
                            <?php foreach ($recapSchedules as $rs): ?>
                            <?php if (isCoach() && $rs['coach_id'] != getCoachId()) continue; ?>
                            <option value="<?= $rs['id'] ?>">
                                <?= sanitize($rs['school_name']) ?> - <?= sanitize($rs['class_name']) ?> | <?= $rs['day'] ?>
                                <?= isAdmin() ? ' (' . sanitize($rs['coach_name']) . ')' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="progressNilaiResult"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Siswa -->
<div id="addStudentGradeModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;justify-content:center;align-items:center;">
    <div style="background:white;border-radius:12px;padding:24px;max-width:420px;width:90%;box-shadow:0 8px 32px rgba(0,0,0,0.2);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3 style="margin:0;font-size:16px;"><i class="fas fa-user-plus" style="color:var(--primary);margin-right:6px;"></i> Tambah Siswa Baru</h3>
            <button type="button" onclick="closeAddStudentGradeModal()" style="background:none;border:none;font-size:20px;cursor:pointer;color:#999;">&#215;</button>
        </div>
        <form method="POST" id="addStudentGradeForm">
            <input type="hidden" name="action" value="add_student_quick_grade">
            <input type="hidden" name="student_schedule_id" id="gradeModalScheduleId" value="">
            <div class="form-group" style="margin-bottom:12px;">
                <label style="font-size:13px;font-weight:600;">Nama Siswa *</label>
                <input type="text" name="student_name" required placeholder="Masukkan nama lengkap siswa" style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:13px;">
            </div>
            <div class="form-group" style="margin-bottom:16px;">
                <label style="font-size:13px;font-weight:600;">Jenis Kelamin *</label>
                <select name="student_gender" required style="width:100%;padding:8px 12px;border:1px solid #ddd;border-radius:6px;font-size:13px;">
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" onclick="closeAddStudentGradeModal()" class="btn" style="padding:8px 16px;background:#f0f0f0;color:#666;border:none;border-radius:6px;cursor:pointer;font-size:13px;">Batal</button>
                <button type="submit" class="btn btn-primary" style="padding:8px 16px;font-size:13px;"><i class="fas fa-save"></i> Simpan Siswa</button>
            </div>
        </form>
    </div>
</div>

<?php
$isAdminUser = isAdmin() ? 'true' : 'false';
$coachIdJs = getCoachId() ?: 0;

$extraScripts = <<<SCRIPT
<script>
var IS_ADMIN = {$isAdminUser};
var COACH_ID = {$coachIdJs};
var editModeNilaiActive = false;
var currentGradeScheduleId = "";
var gradeWeekActivities = [];

function reloadStudentsGrade() {
    var scheduleId = document.getElementById("gradeScheduleSelect") ? document.getElementById("gradeScheduleSelect").value : "";
    if (scheduleId) loadStudentsGrade(scheduleId);
}

function loadStudentsGrade(scheduleId) {
    var div = document.getElementById("studentGradeSection");
    var tbody = document.getElementById("studentGradeList");
    var btnTambah = document.getElementById("btnTambahSiswaGrade");
    if (!div || !tbody) return;
    if (!scheduleId) { div.style.display = "none"; if(btnTambah) btnTambah.style.display = "none"; return; }
    div.style.display = "block";
    if(btnTambah) btnTambah.style.display = "inline-flex";
    tbody.innerHTML = '<tr><td colspan="4" class="text-center"><div class="spinner"></div></td></tr>';

    var actDate = document.getElementById("gradeActivityDate") ? document.getElementById("gradeActivityDate").value : "";

    fetch("api.php?action=get_students_with_attendance&schedule_id=" + scheduleId + "&date=" + encodeURIComponent(actDate))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            var html = "";
            var students = data.students || data;
            var attendanceMap = data.attendance || {};

            if (students.length === 0) {
                html = '<tr><td colspan="4" class="text-center" style="color:#999;">Tidak ada siswa terdaftar</td></tr>';
            } else {
                students.forEach(function(s, idx) {
                    var attStatus = attendanceMap[s.id] || "";
                    var isAbsent = (attStatus === "izin" || attStatus === "sakit" || attStatus === "alpha");

                    html += '<tr' + (isAbsent ? ' style="opacity:0.5;"' : '') + '>';
                    html += '<td>' + (idx + 1) + '</td>';
                    html += '<td style="text-align:left;"><strong>' + s.name + '</strong>';

                    if (attStatus) {
                        var statusIcons = {"hadir":"&#x2705;","izin":"&#x1F4DD;","sakit":"&#x1F912;","alpha":"&#x274C;"};
                        html += ' <span style="font-size:11px;">' + (statusIcons[attStatus] || "") + '</span>';
                    }
                    html += '<input type="hidden" name="student_status[' + s.id + ']" value="' + (attStatus || "hadir") + '">';
                    html += '</td>';

                    if (isAbsent) {
                        html += '<td><input type="text" name="student_cp[' + s.id + ']" value="" disabled placeholder="-" style="width:100%;padding:6px 8px;border:1px solid #eee;border-radius:4px;font-size:12px;background:#f5f5f5;color:#999;"></td>';
                        html += '<td><select name="student_grade[' + s.id + ']" disabled style="padding:6px;border:1px solid #eee;border-radius:4px;font-size:12px;background:#f5f5f5;color:#999;"><option value="">-</option></select></td>';
                    } else {
                        html += '<td><input type="text" name="student_cp[' + s.id + ']" placeholder="Materi yang dipelajari" style="width:100%;padding:6px 8px;border:1px solid #ddd;border-radius:4px;font-size:12px;"></td>';
                        html += '<td><select name="student_grade[' + s.id + ']" style="padding:6px;border:1px solid #ddd;border-radius:4px;font-size:12px;">';
                        html += '<option value="">-- Pilih --</option><option value="A">A (Sangat Baik)</option><option value="B">B (Baik)</option><option value="C">C (Cukup)</option><option value="D">D (Kurang)</option>';
                        html += '</select></td>';
                    }
                    html += '</tr>';
                });
            }
            tbody.innerHTML = html;
        })
        .catch(function() {
            fetch("api.php?action=get_students&schedule_id=" + scheduleId)
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    var html = "";
                    if (data.length === 0) {
                        html = '<tr><td colspan="4" class="text-center" style="color:#999;">Tidak ada siswa terdaftar</td></tr>';
                    } else {
                        data.forEach(function(s, idx) {
                            html += '<tr>';
                            html += '<td>' + (idx + 1) + '</td>';
                            html += '<td style="text-align:left;"><strong>' + s.name + '</strong>';
                            html += '<input type="hidden" name="student_status[' + s.id + ']" value="hadir"></td>';
                            html += '<td><input type="text" name="student_cp[' + s.id + ']" placeholder="Materi" style="width:100%;padding:6px 8px;border:1px solid #ddd;border-radius:4px;font-size:12px;"></td>';
                            html += '<td><select name="student_grade[' + s.id + ']" style="padding:6px;border:1px solid #ddd;border-radius:4px;font-size:12px;">';
                            html += '<option value="">-- Pilih --</option><option value="A">A</option><option value="B">B</option><option value="C">C</option><option value="D">D</option>';
                            html += '</select></td>';
                            html += '</tr>';
                        });
                    }
                    tbody.innerHTML = html;
                })
                .catch(function() { tbody.innerHTML = '<tr><td colspan="4" class="text-center" style="color:red;">Gagal memuat data</td></tr>'; });
        });
}

function showAddStudentGradeModal() {
    var scheduleId = document.getElementById("gradeScheduleSelect") ? document.getElementById("gradeScheduleSelect").value : "";
    if (!scheduleId) { alert("Silakan pilih jadwal terlebih dahulu!"); return; }
    document.getElementById("gradeModalScheduleId").value = scheduleId;
    document.getElementById("addStudentGradeModal").style.display = "flex";
}

function closeAddStudentGradeModal() {
    document.getElementById("addStudentGradeModal").style.display = "none";
    document.getElementById("addStudentGradeForm").reset();
}

document.getElementById("addStudentGradeModal").addEventListener("click", function(e) {
    if (e.target === this) closeAddStudentGradeModal();
});

// ========================================
// Progress Nilai Siswa - TERHUBUNG dengan Rekap Aktivitas attendance.php
// Tanggal P1-P4 mengikuti tanggal dari Rekap Aktivitas
// Coach: data yang sudah di-submit akan hilang/ter-reset
// Admin: semua data tetap tampil
// ========================================
function loadProgressNilai(scheduleId) {
    var div = document.getElementById("progressNilaiResult");
    if (!scheduleId) { div.innerHTML = ""; return; }
    currentGradeScheduleId = scheduleId;
    div.innerHTML = '<div class="text-center"><div class="spinner"></div></div>';

    // Fetch attendance dates AND grade data
    Promise.all([
        fetch("api.php?action=get_grade_recap&schedule_id=" + scheduleId).then(function(r) { return r.json(); }),
        fetch("api.php?action=get_attendance_dates&schedule_id=" + scheduleId).then(function(r) { return r.json(); })
    ])
    .then(function(results) {
        var data = results[0];
        var attendanceDates = results[1] || [];

        if (!data.students || data.students.length === 0) {
            div.innerHTML = '<div class="empty-state"><i class="fas fa-users"></i><h4>Tidak ada siswa terdaftar</h4></div>';
            return;
        }

        // Jumlah kolom P ditentukan oleh jumlah data kehadiran dari Rekap Aktivitas
        var maxPColumns = Math.min(attendanceDates.length, 4);

        if (maxPColumns === 0) {
            div.innerHTML = '<div class="empty-state"><i class="fas fa-calendar-times"></i><h4>Belum ada data kehadiran</h4><p>Silakan isi Daftar Hadir terlebih dahulu di halaman <em>Rekapan Daftar Hadir</em> agar kolom pertemuan (P1-P4) dapat ditampilkan.</p></div>';
            return;
        }

        var activities = data.activities || [];

        // PERBAIKAN Issue 2: Coach tidak melihat data yang sudah di-submit
        // Admin tetap melihat semua data
        if (!IS_ADMIN) {
            activities = activities.filter(function(act) {
                return !(act.notes && act.notes.indexOf("[SUBMITTED]") !== -1);
            });
        }

        activities.sort(function(a, b) {
            return new Date(a.activity_date) - new Date(b.activity_date);
        });

        // PERBAIKAN Issue 2 & 3: Tanggal P1-P4 di Progress Nilai SELALU mengikuti
        // tanggal dari Rekap Aktivitas (attendance dates)
        var weekActivities = [];
        var weekLabels = [];

        for (var p = 0; p < maxPColumns; p++) {
            var attDate = attendanceDates[p];
            var d = new Date(attDate);
            var dateStr = ("0" + d.getDate()).slice(-2) + "/" + ("0" + (d.getMonth()+1)).slice(-2) + "/" + d.getFullYear();

            // Find matching grade activity for this attendance date
            var matchedAct = null;
            for (var a = 0; a < activities.length; a++) {
                if (activities[a].activity_date === attDate) {
                    matchedAct = activities[a];
                    break;
                }
            }

            weekActivities.push(matchedAct);
            weekLabels.push({
                label: "P" + (p + 1),
                date: dateStr,
                actId: matchedAct ? matchedAct.id : null,
                attDate: attDate
            });
        }

        gradeWeekActivities = weekActivities;

        // Build table
        var html = '<div class="table-responsive" style="margin-top:16px;">';
        html += '<table class="rekap-nilai-table" id="rekapNilaiTable">';

        // Header row 1
        html += '<thead><tr>';
        html += '<th rowspan="2" style="min-width:40px;">No</th>';
        html += '<th rowspan="2" style="min-width:150px;text-align:left;">Nama Siswa</th>';

        for (var w = 0; w < maxPColumns; w++) {
            html += '<th colspan="2" title="' + weekLabels[w].date + '">' + weekLabels[w].label + '<br><small style="font-weight:normal;font-size:10px;">' + weekLabels[w].date + '</small></th>';
        }

        for (var w = maxPColumns; w < 4; w++) {
            html += '<th colspan="2" style="color:rgba(255,255,255,0.5);">P' + (w + 1) + '<br><small style="font-weight:normal;font-size:10px;">-</small></th>';
        }

        html += '<th rowspan="2" class="aksi-col" style="min-width:70px;display:none;">Aksi</th>';
        html += '</tr>';

        // Header row 2: sub-columns
        html += '<tr>';
        for (var w = 0; w < 4; w++) {
            html += '<th class="sub-header" style="min-width:100px;font-size:10px;">CP</th>';
            html += '<th class="sub-header" style="min-width:60px;font-size:10px;">Nilai</th>';
        }
        html += '</tr></thead><tbody>';

        data.students.forEach(function(st, idx) {
            html += '<tr data-student-id="' + st.id + '">';
            html += '<td>' + (idx + 1) + '</td>';
            html += '<td style="text-align:left;"><strong>' + st.name + '</strong></td>';

            for (var w = 0; w < 4; w++) {
                if (w < maxPColumns && weekActivities[w] !== null) {
                    var key = weekActivities[w].id + "_" + st.id;
                    var gd = data.grades[key];
                    if (gd) {
                        var cpText = gd.cp || "-";
                        html += '<td class="cp-text" title="' + cpText + '" data-act-id="' + weekActivities[w].id + '" data-student-id="' + st.id + '" data-field="cp" data-value="' + (gd.cp || "") + '">' + cpText + '</td>';
                        var gradeVal = gd.grade || "-";
                        if (gradeVal !== "-") {
                            html += '<td data-act-id="' + weekActivities[w].id + '" data-student-id="' + st.id + '" data-field="grade" data-value="' + gradeVal + '"><span class="grade-badge grade-' + gradeVal + '">' + gradeVal + '</span></td>';
                        } else {
                            html += '<td style="color:#ccc;" data-act-id="' + weekActivities[w].id + '" data-student-id="' + st.id + '" data-field="grade" data-value="">-</td>';
                        }
                    } else {
                        // Kosong tapi activity ada - bisa ditambahkan saat edit
                        html += '<td style="color:#ccc;" data-act-id="' + weekActivities[w].id + '" data-student-id="' + st.id + '" data-field="cp" data-value="">-</td>';
                        html += '<td style="color:#ccc;" data-act-id="' + weekActivities[w].id + '" data-student-id="' + st.id + '" data-field="grade" data-value="">-</td>';
                    }
                } else if (w < maxPColumns && weekActivities[w] === null) {
                    // Belum ada grade activity untuk tanggal ini - bisa dibuat saat edit
                    html += '<td style="color:#aaa;font-size:10px;" data-att-date="' + weekLabels[w].attDate + '" data-student-id="' + st.id + '" data-field="cp" data-value="">Belum diisi</td>';
                    html += '<td style="color:#aaa;" data-att-date="' + weekLabels[w].attDate + '" data-student-id="' + st.id + '" data-field="grade" data-value="">-</td>';
                } else {
                    html += '<td style="color:#ccc;">-</td>';
                    html += '<td style="color:#ccc;">-</td>';
                }
            }

            html += '<td class="aksi-col" style="display:none;"><div class="rekap-action-btns show">';
            html += '<button type="button" class="btn-edit" title="Edit" onclick="editNilaiRow(this)"><i class="fas fa-edit"></i></button>';
            html += '<button type="button" class="btn-hapus" title="Hapus" onclick="deleteNilaiRow(this, ' + st.id + ')"><i class="fas fa-trash-alt"></i></button>';
            html += '</div></td>';

            html += '</tr>';
        });

        html += '</tbody></table></div>';

        // Legend
        html += '<div style="margin-top:12px;font-size:11px;color:var(--text-secondary);">';
        html += '<strong>Keterangan Grade:</strong> ';
        html += '<span class="grade-badge grade-A" style="margin:0 4px;">A</span> Sangat Baik &nbsp; ';
        html += '<span class="grade-badge grade-B" style="margin:0 4px;">B</span> Baik &nbsp; ';
        html += '<span class="grade-badge grade-C" style="margin:0 4px;">C</span> Cukup &nbsp; ';
        html += '<span class="grade-badge grade-D" style="margin:0 4px;">D</span> Kurang';
        html += '</div>';

        // Note box
        html += '<div class="note-box">';
        html += '<i class="fas fa-info-circle"></i>';
        html += '<strong>Catatan:</strong> Kolom P1-P' + maxPColumns + ' menunjukkan pertemuan yang sudah tercatat di Rekap Aktivitas (Rekapan Daftar Hadir). Tanggal kolom P mengikuti tanggal dari Rekap Aktivitas. Kolom pertemuan baru akan muncul setelah data kehadiran diisi.';
        html += '</div>';

        // Buttons (only for coach): Edit, Simpan, Submit
        if (!IS_ADMIN) {
            html += '<div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">';
            html += '<button type="button" class="btn-simpan-sementara" id="btnEditRekapNilai" onclick="enableEditModeNilai()"><i class="fas fa-edit"></i> Edit</button>';
            html += '<button type="button" class="btn-simpan-sementara" id="btnSimpanRekapNilai" onclick="simpanEditNilai()" style="display:none;"><i class="fas fa-save"></i> Simpan</button>';
            html += '<form method="POST" style="display:inline;" onsubmit="return confirmSubmitNilai();">';
            html += '<input type="hidden" name="action" value="submit_rekap_nilai">';
            html += '<input type="hidden" name="submit_schedule_id" value="' + scheduleId + '">';
            html += '<button type="submit" class="btn-submit-rekap"><i class="fas fa-paper-plane"></i> Submit</button>';
            html += '</form>';
            html += '</div>';
        }

        div.innerHTML = html;
        editModeNilaiActive = false;
    })
    .catch(function() { div.innerHTML = '<div class="alert alert-danger">Gagal memuat data progress nilai.</div>'; });
}

// Confirm submit for coach - data will be hidden for coach after submit
function confirmSubmitNilai() {
    return confirm("Yakin ingin submit rekap nilai? Setelah di-submit, data akan ter-reset dari tampilan Anda (coach) tetapi tetap tersimpan untuk Admin. Data baru akan muncul setelah Anda mengisi input nilai terbaru.");
}

// ========================================
// Progress Nilai - 3 Buttons: Edit, Simpan, Submit
// ========================================
function enableEditModeNilai() {
    var table = document.getElementById("rekapNilaiTable");
    if (!table) return;
    var btnEdit = document.getElementById("btnEditRekapNilai");
    var btnSimpan = document.getElementById("btnSimpanRekapNilai");

    if (editModeNilaiActive) return; // Sudah dalam mode edit

    editModeNilaiActive = true;

    // Sembunyikan tombol Edit, tampilkan tombol Simpan
    if (btnEdit) btnEdit.style.display = "none";
    if (btnSimpan) {
        btnSimpan.style.display = "inline-flex";
        btnSimpan.classList.add("active");
    }

    // Show aksi column
    var aksiHeaders = table.querySelectorAll(".aksi-col");
    aksiHeaders.forEach(function(el) { el.style.display = "table-cell"; });

    // Langsung ubah semua cell CP dan Grade menjadi input/select untuk edit
    var rows = table.querySelectorAll("tbody tr");
    rows.forEach(function(row) {
        var cpCells = row.querySelectorAll('td[data-field="cp"]');
        var gradeCells = row.querySelectorAll('td[data-field="grade"]');

        cpCells.forEach(function(cpCell, idx) {
            if (cpCell.querySelector("input")) return;
            var actId = cpCell.getAttribute("data-act-id");
            var attDate = cpCell.getAttribute("data-att-date");
            if (!actId && !attDate) return;

            var cpText = cpCell.getAttribute("data-value") || "";
            var cpInput = document.createElement("input");
            cpInput.type = "text";
            cpInput.value = cpText;
            cpInput.style.cssText = "width:100%;padding:4px;border:1px solid #ddd;border-radius:4px;font-size:11px;";
            cpInput.placeholder = "Isi CP...";
            cpCell.innerHTML = "";
            cpCell.appendChild(cpInput);

            var gradeCell = gradeCells[idx];
            if (gradeCell && !gradeCell.querySelector("select")) {
                var currentGrade = gradeCell.getAttribute("data-value") || "";
                var sel = document.createElement("select");
                sel.style.cssText = "padding:4px;border:1px solid #ddd;border-radius:4px;font-size:11px;";
                sel.innerHTML = '<option value="">-</option><option value="A"' + (currentGrade === "A" ? " selected" : "") + '>A</option><option value="B"' + (currentGrade === "B" ? " selected" : "") + '>B</option><option value="C"' + (currentGrade === "C" ? " selected" : "") + '>C</option><option value="D"' + (currentGrade === "D" ? " selected" : "") + '>D</option>';
                gradeCell.innerHTML = "";
                gradeCell.appendChild(sel);
            }
        });
    });
}

function simpanEditNilai() {
    // Simpan perubahan ke database via AJAX, lalu keluar dari mode edit
    saveRekapGrades(function() {
        editModeNilaiActive = false;
        var btnEdit = document.getElementById("btnEditRekapNilai");
        var btnSimpan = document.getElementById("btnSimpanRekapNilai");

        // Tampilkan kembali tombol Edit, sembunyikan tombol Simpan
        if (btnEdit) btnEdit.style.display = "inline-flex";
        if (btnSimpan) {
            btnSimpan.style.display = "none";
            btnSimpan.classList.remove("active");
        }

        // Hide aksi column
        var table = document.getElementById("rekapNilaiTable");
        if (table) {
            var aksiHeaders = table.querySelectorAll(".aksi-col");
            aksiHeaders.forEach(function(el) { el.style.display = "none"; });
        }

        // Reload data
        loadProgressNilai(currentGradeScheduleId);
    });
}

function saveRekapGrades(callback) {
    var table = document.getElementById("rekapNilaiTable");
    if (!table) { if (callback) callback(); return; }

    var changes = [];
    var newEntries = [];
    var rows = table.querySelectorAll("tbody tr");
    rows.forEach(function(row) {
        var studentId = row.getAttribute("data-student-id");
        if (!studentId) return;

        var cpCells = row.querySelectorAll('td[data-field="cp"]');
        var gradeCells = row.querySelectorAll('td[data-field="grade"]');

        cpCells.forEach(function(cpCell, idx) {
            var actId = cpCell.getAttribute("data-act-id");
            var attDate = cpCell.getAttribute("data-att-date");

            var originalCp = cpCell.getAttribute("data-value") || "";
            var originalGrade = "";
            var gradeCell = gradeCells[idx];
            if (gradeCell) originalGrade = gradeCell.getAttribute("data-value") || "";

            var cpInput = cpCell.querySelector("input");
            var gradeSelect = gradeCell ? gradeCell.querySelector("select") : null;

            var newCp = cpInput ? cpInput.value : originalCp;
            var newGrade = gradeSelect ? gradeSelect.value : originalGrade;

            if (newCp !== originalCp || newGrade !== originalGrade) {
                if (actId) {
                    // Activity sudah ada - update/tambah data
                    changes.push({
                        activity_id: parseInt(actId),
                        student_id: parseInt(studentId),
                        cp: newCp,
                        grade: newGrade
                    });
                } else if (attDate) {
                    // Activity belum ada untuk tanggal ini - buat baru
                    newEntries.push({
                        activity_date: attDate,
                        student_id: parseInt(studentId),
                        cp: newCp,
                        grade: newGrade
                    });
                }
            }
        });
    });

    if (changes.length === 0 && newEntries.length === 0) { if (callback) callback(); return; }

    var savePromises = [];

    // Simpan perubahan untuk activity yang sudah ada
    if (changes.length > 0) {
        savePromises.push(
            fetch("api.php?action=save_rekap_grades", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ schedule_id: parseInt(currentGradeScheduleId), changes: changes })
            }).then(function(r) { return r.json(); })
        );
    }

    // Buat activity baru untuk tanggal yang belum ada grade activity
    if (newEntries.length > 0) {
        savePromises.push(
            fetch("api.php?action=create_grade_activity", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ schedule_id: parseInt(currentGradeScheduleId), entries: newEntries })
            }).then(function(r) { return r.json(); })
        );
    }

    Promise.all(savePromises)
    .then(function(results) {
        var totalUpdated = 0;
        var allSuccess = true;
        results.forEach(function(result) {
            if (result.success) {
                totalUpdated += (result.updated || 0) + (result.created || 0);
            } else {
                allSuccess = false;
            }
        });
        if (allSuccess) {
            alert("Perubahan nilai berhasil disimpan! (" + totalUpdated + " data diperbarui)");
        } else {
            alert("Sebagian data gagal disimpan. Silakan coba lagi.");
        }
        if (callback) callback();
    })
    .catch(function() {
        alert("Gagal menyimpan perubahan.");
        if (callback) callback();
    });
}

function editNilaiRow(btn) {
    var row = btn.closest("tr");
    if (!row) return;

    var cpCells = row.querySelectorAll('td[data-field="cp"]');
    var gradeCells = row.querySelectorAll('td[data-field="grade"]');

    cpCells.forEach(function(cpCell, idx) {
        if (cpCell.querySelector("input")) return;
        var actId = cpCell.getAttribute("data-act-id");
        var attDate = cpCell.getAttribute("data-att-date");
        // Bisa edit jika ada act-id (sudah ada activity) ATAU ada att-date (belum ada activity tapi ada kehadiran)
        if (!actId && !attDate) return;

        var cpText = cpCell.getAttribute("data-value") || "";
        var cpInput = document.createElement("input");
        cpInput.type = "text";
        cpInput.value = cpText;
        cpInput.style.cssText = "width:100%;padding:4px;border:1px solid #ddd;border-radius:4px;font-size:11px;";
        cpInput.placeholder = "Isi CP...";
        cpCell.innerHTML = "";
        cpCell.appendChild(cpInput);

        var gradeCell = gradeCells[idx];
        if (gradeCell && !gradeCell.querySelector("select")) {
            var currentGrade = gradeCell.getAttribute("data-value") || "";
            var sel = document.createElement("select");
            sel.style.cssText = "padding:4px;border:1px solid #ddd;border-radius:4px;font-size:11px;";
            sel.innerHTML = '<option value="">-</option><option value="A"' + (currentGrade === "A" ? " selected" : "") + '>A</option><option value="B"' + (currentGrade === "B" ? " selected" : "") + '>B</option><option value="C"' + (currentGrade === "C" ? " selected" : "") + '>C</option><option value="D"' + (currentGrade === "D" ? " selected" : "") + '>D</option>';
            gradeCell.innerHTML = "";
            gradeCell.appendChild(sel);
        }
    });
}

function deleteNilaiRow(btn, studentId) {
    if (!confirm("Yakin ingin menghapus baris siswa ini?")) return;
    var row = btn.closest("tr");
    if (row) row.remove();
}
</script>
SCRIPT;

require_once 'includes/footer.php';
?>