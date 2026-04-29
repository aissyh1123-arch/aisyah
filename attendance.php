<?php
require_once 'includes/header.php';
$pageTitle = isAdmin() ? 'Laporan Kehadiran' : 'Rekapan Daftar Hadir';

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
            case 'add_attendance':
                // Coach saves attendance (Input Daftar Hadir)
                if (!isCoach()) break;
                $scheduleId = (int)$_POST['schedule_id'];
                $coachId = (int)$_POST['coach_id'];
                $actDate = $_POST['activity_date'];

                // Build attendance JSON data (only status, no score/notes)
                $attendanceData = null;
                if (isset($_POST['student_status']) && is_array($_POST['student_status'])) {
                    $attendanceArr = [];
                    foreach ($_POST['student_status'] as $studentId => $status) {
                        $attendanceArr[] = [
                            'student_id' => (int)$studentId,
                            'status' => $status,
                            'score' => null,
                            'notes' => ''
                        ];
                    }
                    $attendanceData = json_encode($attendanceArr);
                }

                // Determine coach status (default tepat_waktu since no arrival time)
                $coachStatus = 'tepat_waktu';

                $stmt = $db->prepare("INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data) VALUES (?, ?, ?, NULL, NULL, '', '', ?, ?)");
                $stmt->execute([$scheduleId, $coachId, $actDate, $coachStatus, $attendanceData]);

                // Update schedule notification
                $coachName = $db->prepare("SELECT nickname FROM coaches WHERE id = ?");
                $coachName->execute([$coachId]);
                $cn = $coachName->fetchColumn();
                $reminderMsg = $cn . ' telah mengisi daftar hadir tanggal ' . formatDate($actDate) . '.';
                $db->prepare("UPDATE schedules SET reminder_message = ?, notification_status = 'pending', last_notified_at = NOW() WHERE id = ?")->execute([$reminderMsg, $scheduleId]);

                $msg = 'Kehadiran berhasil disimpan!';
                $msgType = 'success';
                break;

            case 'delete_activity':
                // Coach can delete own activity, Admin can delete any
                $activityId = (int)$_POST['activity_id'];
                if (isAdmin()) {
                    $stmt = $db->prepare("DELETE FROM activities WHERE id = ?");
                    $stmt->execute([$activityId]);
                    $msg = 'Data kehadiran berhasil dihapus.';
                    $msgType = 'success';
                } elseif (isCoach()) {
                    $stmt = $db->prepare("DELETE FROM activities WHERE id = ? AND coach_id = ?");
                    $stmt->execute([$activityId, getCoachId()]);
                    $msg = 'Data kehadiran berhasil dihapus.';
                    $msgType = 'success';
                }
                break;

            case 'submit_rekap':
                if (!isCoach()) break;
                $scheduleId = (int)$_POST['submit_schedule_id'];
                $coachId = getCoachId();

                $stmt = $db->prepare("UPDATE activities SET notes = CONCAT(IFNULL(notes,''), ' [SUBMITTED]') WHERE schedule_id = ? AND coach_id = ? AND notes NOT LIKE '%[SUBMITTED]%'");
                $stmt->execute([$scheduleId, $coachId]);

                $msg = 'Rekap berhasil di-submit! Data telah direset untuk pekan berikutnya.';
                $msgType = 'success';
                break;

            case 'add_student_quick':
                // Coach or Admin can add student quickly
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

// Coaches for forms
$coaches = $db->query("SELECT * FROM coaches WHERE status='active' ORDER BY name")->fetchAll();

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
/* Rekap Table Styles */
.rekap-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.rekap-table th, .rekap-table td {
    border: 1px solid #ddd;
    padding: 8px 10px;
    text-align: center;
    vertical-align: middle;
}
.rekap-table th {
    background: var(--primary);
    color: white;
    font-weight: 600;
    font-size: 12px;
    white-space: nowrap;
}
.rekap-table td:first-child,
.rekap-table td:nth-child(2) {
    text-align: left;
}
.rekap-table tbody tr:nth-child(even) {
    background: #f8f9fa;
}
.rekap-table tbody tr:hover {
    background: #e8f4fd;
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
.rekap-action-btns .btn-edit {
    color: #1565C0;
}
.rekap-action-btns .btn-edit:hover {
    background: #e3f2fd;
}
.rekap-action-btns .btn-hapus {
    color: #d32f2f;
}
.rekap-action-btns .btn-hapus:hover {
    background: #ffebee;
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
.status-icon {
    font-size: 16px;
}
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
            <button class="tab-btn active" data-tab="tab-input">📝 Input Daftar Hadir</button>
            <button class="tab-btn" data-tab="tab-rekap">📊 Rekap Aktivitas</button>
            <?php else: ?>
            <!-- Admin: hanya Rekap Aktivitas -->
            <button class="tab-btn active" data-tab="tab-rekap">📊 Rekap Aktivitas</button>
            <?php endif; ?>
        </div>

        <?php if (isCoach()): ?>
        <!-- Tab: Input Daftar Hadir (HANYA untuk Coach) -->
        <div class="tab-content active" id="tab-input">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>Input Daftar Hadir</h3>
                </div>
                <div class="card-body">
                    <form method="POST" id="attendanceForm">
                        <input type="hidden" name="action" value="add_attendance">
                        <input type="hidden" name="coach_id" value="<?= getCoachId() ?>">

                        <div class="form-row">
                            <div class="form-group">
                                <label>Jadwal *</label>
                                <select name="schedule_id" id="scheduleSelect" required onchange="loadStudentsAttendance(this.value)">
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
                                <input type="date" name="activity_date" required value="<?= date('Y-m-d') ?>">
                            </div>
                        </div>

                        <!-- Student Attendance -->
                        <div id="studentAttendance" style="display:none;">
                            <div style="display:flex;justify-content:space-between;align-items:center;margin:20px 0 12px;">
                                <h4 style="margin:0;"><i class="fas fa-users"></i> Kehadiran Siswa</h4>
                                <button type="button" id="btnTambahSiswa" style="display:none;background:none;border:1px solid #ddd;border-radius:6px;padding:6px 10px;cursor:pointer;color:var(--primary);font-size:14px;transition:all 0.2s;" title="Tambah Siswa" onclick="showAddStudentModal()">
                                    <i class="fas fa-user-plus"></i>
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table id="studentTable">
                                    <thead>
                                        <tr>
                                            <th>Nama Siswa</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="studentList"></tbody>
                                </table>
                            </div>
                        </div>

                        <div class="mt-2">
                            <button type="submit" class="btn btn-secondary"><i class="fas fa-save"></i> Simpan Kehadiran</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tab: Rekap Aktivitas -->
        <div class="tab-content <?= isAdmin() ? 'active' : '' ?>" id="tab-rekap">
            <div class="card mt-2">
                <div class="card-header">
                    <h3><i class="fas fa-table" style="color:var(--primary);margin-right:8px;"></i> Rekap Aktivitas</h3>
                </div>
                <div class="card-body">
                    <p style="margin-bottom:16px;color:var(--text-secondary);font-size:13px;">
                        Pilih sekolah dan jadwal untuk melihat rekapitulasi kehadiran siswa per pekan.
                    </p>
                    <div class="form-group" style="max-width:500px;">
                        <label>Sekolah dan Jadwal</label>
                        <select id="recapScheduleSelect" onchange="loadRekapAktivitas(this.value)">
                            <option value="">-- Pilih Sekolah dan Jadwal --</option>
                            <?php foreach ($recapSchedules as $rs): ?>
                            <?php
                            // Coach only sees own schedules in rekap
                            if (isCoach() && $rs['coach_id'] != getCoachId()) continue;
                            ?>
                            <option value="<?= $rs['id'] ?>">
                                <?= sanitize($rs['school_name']) ?> - <?= sanitize($rs['class_name']) ?> | <?= $rs['day'] ?>
                                <?= isAdmin() ? ' (' . sanitize($rs['coach_name']) . ')' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="rekapResult"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Siswa -->
<div id="addStudentModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:9999;justify-content:center;align-items:center;">
    <div style="background:white;border-radius:12px;padding:24px;max-width:420px;width:90%;box-shadow:0 8px 32px rgba(0,0,0,0.2);">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
            <h3 style="margin:0;font-size:16px;"><i class="fas fa-user-plus" style="color:var(--primary);margin-right:6px;"></i> Tambah Siswa Baru</h3>
            <button type="button" onclick="closeAddStudentModal()" style="background:none;border:none;font-size:20px;cursor:pointer;color:#999;">&times;</button>
        </div>
        <form method="POST" id="addStudentForm">
            <input type="hidden" name="action" value="add_student_quick">
            <input type="hidden" name="student_schedule_id" id="modalScheduleId" value="">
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
                <button type="button" onclick="closeAddStudentModal()" class="btn" style="padding:8px 16px;background:#f0f0f0;color:#666;border:none;border-radius:6px;cursor:pointer;font-size:13px;">Batal</button>
                <button type="submit" class="btn btn-primary" style="padding:8px 16px;font-size:13px;"><i class="fas fa-save"></i> Simpan Siswa</button>
            </div>
        </form>
    </div>
</div>

<?php
$isAdminUser = isAdmin() ? 'true' : 'false';
$coachIdJs = getCoachId() ?: 0;

$extraScripts = '
<script>
var IS_ADMIN = ' . $isAdminUser . ';
var COACH_ID = ' . $coachIdJs . ';
var editModeActive = false;
var currentRekapScheduleId = "";
var rekapWeekActivities = []; // Store activity data for saving

// ========================================
// Input Daftar Hadir - Load Students
// ========================================
function loadStudentsAttendance(scheduleId) {
    var div = document.getElementById("studentAttendance");
    var tbody = document.getElementById("studentList");
    var btnTambah = document.getElementById("btnTambahSiswa");
    if (!div || !tbody) return;
    if (!scheduleId) { div.style.display = "none"; if(btnTambah) btnTambah.style.display = "none"; return; }
    div.style.display = "block";
    if(btnTambah) btnTambah.style.display = "inline-flex";
    tbody.innerHTML = "<tr><td colspan=\"2\" class=\"text-center\"><div class=\"spinner\"></div></td></tr>";
    fetch("api.php?action=get_students&schedule_id=" + scheduleId)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            var html = "";
            if (data.length === 0) {
                html = "<tr><td colspan=\"2\" class=\"text-center\" style=\"color:#999;\">Tidak ada siswa terdaftar</td></tr>";
            } else {
                data.forEach(function(s) {
                    html += "<tr>";
                    html += "<td><strong>" + s.name + "</strong> <span class=\"badge " + (s.gender === "L" ? "badge-info" : "badge-warning") + "\" style=\"font-size:9px;\">" + (s.gender === "L" ? "L" : "P") + "</span></td>";
                    html += "<td><select name=\"student_status[" + s.id + "]\" style=\"padding:6px;border:1px solid #ddd;border-radius:4px;\">";
                    html += "<option value=\"hadir\">✅ Hadir</option><option value=\"izin\">📝 Izin</option><option value=\"sakit\">🤒 Sakit</option><option value=\"alpha\">❌ Alpha</option>";
                    html += "</select></td>";
                    html += "</tr>";
                });
            }
            tbody.innerHTML = html;
        })
        .catch(function() { tbody.innerHTML = "<tr><td colspan=\"2\" class=\"text-center\" style=\"color:red;\">Gagal memuat data</td></tr>"; });
}

// ========================================
// Modal Tambah Siswa
// ========================================
function showAddStudentModal() {
    var scheduleId = document.getElementById("scheduleSelect") ? document.getElementById("scheduleSelect").value : "";
    if (!scheduleId) {
        alert("Silakan pilih jadwal terlebih dahulu!");
        return;
    }
    document.getElementById("modalScheduleId").value = scheduleId;
    var modal = document.getElementById("addStudentModal");
    modal.style.display = "flex";
}

function closeAddStudentModal() {
    document.getElementById("addStudentModal").style.display = "none";
    document.getElementById("addStudentForm").reset();
}

document.getElementById("addStudentModal").addEventListener("click", function(e) {
    if (e.target === this) closeAddStudentModal();
});

// ========================================
// Rekap Aktivitas - Load Weekly Table
// ========================================
function loadRekapAktivitas(scheduleId) {
    var div = document.getElementById("rekapResult");
    if (!scheduleId) { div.innerHTML = ""; return; }
    currentRekapScheduleId = scheduleId;
    div.innerHTML = "<div class=\"text-center\"><div class=\"spinner\"></div></div>";

    fetch("api.php?action=get_attendance_recap&schedule_id=" + scheduleId)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.students || data.students.length === 0) {
                div.innerHTML = "<div class=\"empty-state\"><i class=\"fas fa-users\"></i><h4>Tidak ada siswa terdaftar</h4></div>";
                return;
            }

            // Filter activities: for coach, hide submitted ones; for admin, show all
            var activities = data.activities || [];
            if (!IS_ADMIN) {
                activities = activities.filter(function(act) {
                    return !(act.notes && act.notes.indexOf("[SUBMITTED]") !== -1);
                });
            }

            if (activities.length === 0) {
                div.innerHTML = "<div class=\"empty-state\"><i class=\"fas fa-calendar-times\"></i><h4>Belum ada data kehadiran</h4></div>";
                return;
            }

            // Sort by date ascending
            activities.sort(function(a, b) {
                return new Date(a.activity_date) - new Date(b.activity_date);
            });

            // Take max 4 activities as P1-P4
            var weekActivities = activities.slice(0, 4);
            rekapWeekActivities = weekActivities; // Store for saving
            var weekLabels = [];
            for (var w = 0; w < weekActivities.length; w++) {
                var d = new Date(weekActivities[w].activity_date);
                var dateStr = ("0" + d.getDate()).slice(-2) + "/" + ("0" + (d.getMonth()+1)).slice(-2) + "/" + d.getFullYear();
                weekLabels.push({
                    label: "P" + (w + 1),
                    date: dateStr,
                    actId: weekActivities[w].id
                });
            }

            // Build table
            var html = "<div class=\"table-responsive\" style=\"margin-top:16px;\">";
            html += "<table class=\"rekap-table\" id=\"rekapTable\">";
            html += "<thead><tr>";
            html += "<th style=\"min-width:40px;\">No</th>";
            html += "<th style=\"min-width:150px;text-align:left;\">Nama Siswa</th>";

            // Week columns P1-P4
            for (var w = 0; w < weekLabels.length; w++) {
                html += "<th style=\"min-width:80px;\" title=\"" + weekLabels[w].date + "\">" + weekLabels[w].label + "<br><small style=\"font-weight:normal;font-size:10px;\">" + weekLabels[w].date + "</small></th>";
            }

            // Empty columns for remaining weeks
            for (var w = weekLabels.length; w < 4; w++) {
                html += "<th style=\"min-width:80px;color:rgba(255,255,255,0.5);\">P" + (w + 1) + "<br><small style=\"font-weight:normal;font-size:10px;\">-</small></th>";
            }

            html += "<th class=\"aksi-col\" style=\"min-width:70px;display:none;\">Aksi</th>";
            html += "</tr></thead><tbody>";

            data.students.forEach(function(st, idx) {
                html += "<tr data-student-id=\"" + st.id + "\">";
                html += "<td>" + (idx + 1) + "</td>";
                html += "<td style=\"text-align:left;\"><strong>" + st.name + "</strong></td>";

                for (var w = 0; w < 4; w++) {
                    if (w < weekActivities.length) {
                        var key = weekActivities[w].id + "_" + st.id;
                        var att = data.attendance[key];
                        if (att) {
                            var statusIcons = {"hadir":"✅","izin":"📝","sakit":"🤒","alpha":"❌"};
                            html += "<td class=\"status-icon\" data-act-id=\"" + weekActivities[w].id + "\" data-student-id=\"" + st.id + "\" data-status=\"" + att.status + "\">" + (statusIcons[att.status] || "-") + "</td>";
                        } else {
                            html += "<td style=\"color:#ccc;\" data-act-id=\"" + weekActivities[w].id + "\" data-student-id=\"" + st.id + "\" data-status=\"\">-</td>";
                        }
                    } else {
                        html += "<td style=\"color:#ccc;\">-</td>";
                    }
                }

                html += "<td class=\"aksi-col\" style=\"display:none;\"><div class=\"rekap-action-btns show\">";
                html += "<button type=\"button\" class=\"btn-edit\" title=\"Edit\" onclick=\"editRekapRow(this)\"><i class=\"fas fa-edit\"></i></button>";
                html += "<button type=\"button\" class=\"btn-hapus\" title=\"Hapus\" onclick=\"deleteRekapRow(this, " + st.id + ")\"><i class=\"fas fa-trash-alt\"></i></button>";
                html += "</div></td>";

                html += "</tr>";
            });

            html += "</tbody></table></div>";

            // Legend
            html += "<div style=\"margin-top:12px;font-size:11px;color:var(--text-secondary);\">✅ Hadir &nbsp; 📝 Izin &nbsp; 🤒 Sakit &nbsp; ❌ Alpha</div>";

            // Buttons at bottom right (only for coach): Edit, Simpan, Submit
            if (!IS_ADMIN) {
                html += "<div style=\"display:flex;justify-content:flex-end;gap:10px;margin-top:16px;\">";
                html += "<button type=\"button\" class=\"btn-simpan-sementara\" id=\"btnEditRekapAtt\" onclick=\"enableEditModeAttendance()\"><i class=\"fas fa-edit\"></i> Edit</button>";
                html += "<button type=\"button\" class=\"btn-simpan-sementara\" id=\"btnSimpanRekapAtt\" onclick=\"simpanEditAttendance()\" style=\"display:none;\"><i class=\"fas fa-save\"></i> Simpan</button>";
                html += "<form method=\"POST\" style=\"display:inline;\" onsubmit=\"return confirmSubmitRekap();\">";
                html += "<input type=\"hidden\" name=\"action\" value=\"submit_rekap\">";
                html += "<input type=\"hidden\" name=\"submit_schedule_id\" value=\"" + scheduleId + "\">";
                html += "<button type=\"submit\" class=\"btn-submit-rekap\"><i class=\"fas fa-paper-plane\"></i> Submit</button>";
                html += "</form>";
                html += "</div>";
            }

            div.innerHTML = html;
            editModeActive = false;
        })
        .catch(function() { div.innerHTML = "<div class=\"alert alert-danger\">Gagal memuat data rekap.</div>"; });
}

// ========================================
// Rekap Edit Mode - 3 Buttons: Edit, Simpan, Submit
// ========================================
function enableEditModeAttendance() {
    var table = document.getElementById("rekapTable");
    if (!table) return;
    var btnEdit = document.getElementById("btnEditRekapAtt");
    var btnSimpan = document.getElementById("btnSimpanRekapAtt");

    if (editModeActive) return; // Sudah dalam mode edit

    editModeActive = true;

    // Sembunyikan tombol Edit, tampilkan tombol Simpan
    if (btnEdit) btnEdit.style.display = "none";
    if (btnSimpan) {
        btnSimpan.style.display = "inline-flex";
        btnSimpan.classList.add("active");
    }

    // Show aksi column
    var aksiHeaders = table.querySelectorAll(".aksi-col");
    aksiHeaders.forEach(function(el) {
        el.style.display = "table-cell";
    });

    // Langsung ubah semua cell status menjadi dropdown untuk edit
    var rows = table.querySelectorAll("tbody tr");
    rows.forEach(function(row) {
        var cells = row.querySelectorAll("td[data-act-id]");
        cells.forEach(function(cell) {
            if (cell.querySelector("select")) return;
            var currentStatus = cell.getAttribute("data-status") || "";
            var sel = document.createElement("select");
            sel.style.cssText = "padding:4px;border:1px solid #ddd;border-radius:4px;font-size:12px;";
            sel.innerHTML = "<option value=\"\">-</option><option value=\"hadir\"" + (currentStatus === "hadir" ? " selected" : "") + ">✅</option><option value=\"izin\"" + (currentStatus === "izin" ? " selected" : "") + ">📝</option><option value=\"sakit\"" + (currentStatus === "sakit" ? " selected" : "") + ">🤒</option><option value=\"alpha\"" + (currentStatus === "alpha" ? " selected" : "") + ">❌</option>";
            cell.innerHTML = "";
            cell.appendChild(sel);
        });
    });
}

function simpanEditAttendance() {
    // Simpan perubahan ke database via AJAX, lalu keluar dari mode edit
    saveRekapAttendance(function() {
        editModeActive = false;
        var btnEdit = document.getElementById("btnEditRekapAtt");
        var btnSimpan = document.getElementById("btnSimpanRekapAtt");

        // Tampilkan kembali tombol Edit, sembunyikan tombol Simpan
        if (btnEdit) btnEdit.style.display = "inline-flex";
        if (btnSimpan) {
            btnSimpan.style.display = "none";
            btnSimpan.classList.remove("active");
        }

        // Hide aksi column
        var table = document.getElementById("rekapTable");
        if (table) {
            var aksiHeaders = table.querySelectorAll(".aksi-col");
            aksiHeaders.forEach(function(el) {
                el.style.display = "none";
            });
        }

        // Reload data
        loadRekapAktivitas(currentRekapScheduleId);
    });
}

function saveRekapAttendance(callback) {
    var table = document.getElementById("rekapTable");
    if (!table) { if (callback) callback(); return; }

    var changes = [];
    var rows = table.querySelectorAll("tbody tr");
    rows.forEach(function(row) {
        var studentId = row.getAttribute("data-student-id");
        if (!studentId) return;
        var cells = row.querySelectorAll("td[data-act-id]");
        cells.forEach(function(cell) {
            var actId = cell.getAttribute("data-act-id");
            var currentStatus = cell.getAttribute("data-status");
            // Check if there is a select element (edited)
            var sel = cell.querySelector("select");
            if (sel && sel.value !== currentStatus) {
                changes.push({
                    activity_id: parseInt(actId),
                    student_id: parseInt(studentId),
                    status: sel.value
                });
            }
        });
    });

    if (changes.length === 0) {
        if (callback) callback();
        return;
    }

    fetch("api.php?action=save_rekap_attendance", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            schedule_id: parseInt(currentRekapScheduleId),
            changes: changes
        })
    })
    .then(function(r) { return r.json(); })
    .then(function(result) {
        if (result.success) {
            alert("Perubahan berhasil disimpan! (" + result.updated + " data diperbarui)");
        } else {
            alert("Gagal menyimpan: " + (result.error || "Unknown error"));
        }
        if (callback) callback();
    })
    .catch(function() {
        alert("Gagal menyimpan perubahan. Silakan coba lagi.");
        if (callback) callback();
    });
}

function editRekapRow(btn) {
    var row = btn.closest("tr");
    if (!row) return;

    // Get all status cells with data-act-id
    var cells = row.querySelectorAll("td[data-act-id]");
    cells.forEach(function(cell) {
        // Skip if already has a select
        if (cell.querySelector("select")) return;

        var currentStatus = cell.getAttribute("data-status") || "";
        var sel = document.createElement("select");
        sel.style.cssText = "padding:4px;border:1px solid #ddd;border-radius:4px;font-size:12px;";
        sel.innerHTML = "<option value=\"\">-</option><option value=\"hadir\"" + (currentStatus === "hadir" ? " selected" : "") + ">✅</option><option value=\"izin\"" + (currentStatus === "izin" ? " selected" : "") + ">📝</option><option value=\"sakit\"" + (currentStatus === "sakit" ? " selected" : "") + ">🤒</option><option value=\"alpha\"" + (currentStatus === "alpha" ? " selected" : "") + ">❌</option>";
        cell.innerHTML = "";
        cell.appendChild(sel);
    });
}

function deleteRekapRow(btn, studentId) {
    if (!confirm("Yakin ingin menghapus baris siswa ini dari rekap?")) return;
    var row = btn.closest("tr");
    if (row) row.remove();
}

function confirmSubmitRekap() {
    var weekCount = 0;
    var table = document.getElementById("rekapTable");
    if (table) {
        var headers = table.querySelectorAll("thead th");
        headers.forEach(function(th) {
            if (th.textContent.trim().match(/^P[1-4]/)) {
                var colIdx = th.cellIndex;
                var rows = table.querySelectorAll("tbody tr");
                var hasData = false;
                rows.forEach(function(row) {
                    var cell = row.cells[colIdx];
                    if (cell && cell.textContent.trim() !== "-" && cell.textContent.trim() !== "") {
                        hasData = true;
                    }
                });
                if (hasData) weekCount++;
            }
        });
    }

    if (weekCount < 4) {
        return confirm("Baru " + weekCount + " pekan terisi. Yakin ingin submit? Data akan direset untuk pekan berikutnya dan tidak bisa diubah lagi.");
    }
    return confirm("Semua 4 pekan sudah terisi. Yakin ingin submit? Data akan direset untuk pekan berikutnya dan tidak bisa diubah lagi.");
}
</script>';

require_once 'includes/footer.php';
?>