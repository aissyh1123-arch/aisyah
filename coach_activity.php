<?php
require_once 'includes/header.php';
$pageTitle = 'Rekapan Aktivitas';
$currentPage = 'coach_activity';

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
            case 'add_coach_attendance':
                // Coach saves their own attendance
                if (!isCoach()) break;
                $scheduleId = (int)$_POST['schedule_id'];
                $coachId = (int)$_POST['coach_id'];
                $actDate = $_POST['activity_date'];
                $arrivalTime = !empty($_POST['arrival_time']) ? $_POST['arrival_time'] : null;
                $departureTime = !empty($_POST['departure_time']) ? $_POST['departure_time'] : null;
                $materiHariIni = trim($_POST['materi_hari_ini'] ?? '');

                // Handle documentation image upload
                $documentation = null;
                if (isset($_FILES['documentation']) && $_FILES['documentation']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = 'uploads/documentation/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $fileExt = strtolower(pathinfo($_FILES['documentation']['name'], PATHINFO_EXTENSION));
                    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    if (in_array($fileExt, $allowedExts)) {
                        $fileName = 'doc_' . $coachId . '_' . $scheduleId . '_' . date('Ymd_His') . '.' . $fileExt;
                        $filePath = $uploadDir . $fileName;
                        if (move_uploaded_file($_FILES['documentation']['tmp_name'], $filePath)) {
                            $documentation = $filePath;
                        }
                    }
                }

                // Determine coach status based on schedule and arrival time
                $coachStatus = 'tepat_waktu';
                if (empty($arrivalTime)) {
                    $coachStatus = 'tidak_hadir';
                } else {
                    // Check if arrival is late compared to schedule start_time
                    $stmtSched = $db->prepare("SELECT start_time FROM schedules WHERE id = ?");
                    $stmtSched->execute([$scheduleId]);
                    $schedRow = $stmtSched->fetch();
                    if ($schedRow) {
                        $schedStart = substr($schedRow['start_time'], 0, 5);
                        $arrivalShort = substr($arrivalTime, 0, 5);
                        if ($arrivalShort > $schedStart) {
                            $coachStatus = 'terlambat';
                        }
                    }
                }

                // Check if activity already exists for this schedule and date
                $stmtCheck = $db->prepare("SELECT id, arrival_time, departure_time, coach_status FROM activities WHERE schedule_id = ? AND activity_date = ? AND activity_type = 'activity' LIMIT 1");
                $stmtCheck->execute([$scheduleId, $actDate]);
                $existingAct = $stmtCheck->fetch();

                if ($existingAct) {
                    // Update existing activity with coach attendance data
                    if ($documentation) {
                        $stmtUpdate = $db->prepare("UPDATE activities SET arrival_time = ?, departure_time = ?, coach_status = ?, materi_hari_ini = CASE WHEN materi_hari_ini IS NULL OR materi_hari_ini = '' THEN ? ELSE materi_hari_ini END, documentation = ?, updated_at = NOW() WHERE id = ?");
                        $stmtUpdate->execute([$arrivalTime, $departureTime, $coachStatus, $materiHariIni, $documentation, $existingAct['id']]);
                    } else {
                        $stmtUpdate = $db->prepare("UPDATE activities SET arrival_time = ?, departure_time = ?, coach_status = ?, materi_hari_ini = CASE WHEN materi_hari_ini IS NULL OR materi_hari_ini = '' THEN ? ELSE materi_hari_ini END, updated_at = NOW() WHERE id = ?");
                        $stmtUpdate->execute([$arrivalTime, $departureTime, $coachStatus, $materiHariIni, $existingAct['id']]);
                    }
                } else {
                    // Insert new activity record with activity_type = 'activity'
                    $stmt = $db->prepare("INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, documentation, coach_status, activity_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'activity')");
                    $stmt->execute([$scheduleId, $coachId, $actDate, $arrivalTime, $departureTime, $materiHariIni, $documentation, $coachStatus]);
                }

                // Update schedule notification
                $coachName = $db->prepare("SELECT nickname FROM coaches WHERE id = ?");
                $coachName->execute([$coachId]);
                $cn = $coachName->fetchColumn();
                $reminderMsg = $cn . ' telah mengisi kehadiran coach tanggal ' . formatDate($actDate) . '.';
                $db->prepare("UPDATE schedules SET reminder_message = ?, notification_status = 'pending', last_notified_at = NOW() WHERE id = ?")->execute([$reminderMsg, $scheduleId]);

                $msg = 'Kehadiran coach berhasil disimpan!';
                $msgType = 'success';
                break;

            case 'delete_coach_attendance':
                $activityId = (int)$_POST['activity_id'];
                if (isAdmin()) {
                    // Admin: only clear coach attendance fields, don't delete the whole activity
                    // (because the activity may also contain student attendance_data)
                    $stmtCheck = $db->prepare("SELECT attendance_data FROM activities WHERE id = ?");
                    $stmtCheck->execute([$activityId]);
                    $row = $stmtCheck->fetch();
                    if ($row && !empty($row['attendance_data'])) {
                        // Has student attendance data - only clear coach fields
                        $stmt = $db->prepare("UPDATE activities SET arrival_time = NULL, departure_time = NULL, coach_status = 'tidak_hadir' WHERE id = ?");
                        $stmt->execute([$activityId]);
                    } else {
                        // No student attendance data - safe to delete
                        $stmt = $db->prepare("DELETE FROM activities WHERE id = ?");
                        $stmt->execute([$activityId]);
                    }
                    $msg = 'Data kehadiran coach berhasil dihapus.';
                    $msgType = 'success';
                } elseif (isCoach()) {
                    $stmtCheck = $db->prepare("SELECT attendance_data FROM activities WHERE id = ? AND coach_id = ?");
                    $stmtCheck->execute([$activityId, getCoachId()]);
                    $row = $stmtCheck->fetch();
                    if ($row && !empty($row['attendance_data'])) {
                        $stmt = $db->prepare("UPDATE activities SET arrival_time = NULL, departure_time = NULL, coach_status = 'tidak_hadir' WHERE id = ? AND coach_id = ?");
                        $stmt->execute([$activityId, getCoachId()]);
                    } else {
                        $stmt = $db->prepare("DELETE FROM activities WHERE id = ? AND coach_id = ?");
                        $stmt->execute([$activityId, getCoachId()]);
                    }
                    $msg = 'Data kehadiran coach berhasil dihapus.';
                    $msgType = 'success';
                }
                break;

            case 'submit_rekap_coach':
                if (!isCoach()) break;
                $scheduleId = (int)$_POST['submit_schedule_id'];
                $coachId = getCoachId();

                $stmt = $db->prepare("UPDATE activities SET notes = CONCAT(IFNULL(notes,''), ' [COACH_SUBMITTED]') WHERE schedule_id = ? AND coach_id = ? AND activity_type = 'activity' AND (notes IS NULL OR notes NOT LIKE '%[COACH_SUBMITTED]%')");
                $stmt->execute([$scheduleId, $coachId]);

                $msg = 'Rekap aktivitas coach berhasil di-submit!';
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
    SELECT sc.id, sc.day, sc.start_time, sc.end_time, s.name as school_name, cl.class_name, c.nickname as coach_name, sc.coach_id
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
.rekap-coach-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.rekap-coach-table th, .rekap-coach-table td {
    border: 1px solid #ddd;
    padding: 8px 10px;
    text-align: center;
    vertical-align: middle;
}
.rekap-coach-table th {
    background: var(--primary);
    color: white;
    font-weight: 600;
    font-size: 12px;
    white-space: nowrap;
}
.rekap-coach-table td:first-child {
    text-align: center;
}
.rekap-coach-table td:nth-child(2),
.rekap-coach-table td:nth-child(3) {
    text-align: left;
}
.rekap-coach-table tbody tr:nth-child(even) {
    background: #f8f9fa;
}
.rekap-coach-table tbody tr:hover {
    background: #e8f4fd;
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
.doc-thumbnail {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 6px;
    cursor: pointer;
    border: 1px solid #ddd;
    transition: transform 0.2s;
}
.doc-thumbnail:hover {
    transform: scale(1.1);
}
.doc-modal-overlay {
    display: none;
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.7);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}
.doc-modal-overlay.active {
    display: flex;
}
.doc-modal-overlay img {
    max-width: 90%;
    max-height: 90%;
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
}
.upload-area {
    border: 2px dashed #ccc;
    border-radius: 8px;
    padding: 20px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
    background: #fafafa;
}
.upload-area:hover {
    border-color: var(--primary);
    background: #f0f7ff;
}
.upload-area.has-file {
    border-color: #4caf50;
    background: #f0fff0;
}
.upload-preview {
    max-width: 200px;
    max-height: 150px;
    border-radius: 6px;
    margin-top: 10px;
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
            <button class="tab-btn active" data-tab="tab-input-coach">📝 Input Kehadiran</button>
            <button class="tab-btn" data-tab="tab-rekap-coach">📊 Rekapan Kehadiran</button>
            <?php else: ?>
            <!-- Admin: hanya Rekap Aktivitas -->
            <button class="tab-btn active" data-tab="tab-rekap-coach">📊 Rekapan Kehadiran</button>
            <?php endif; ?>
        </div>

        <?php if (isCoach()): ?>
        <!-- Tab: Input Kehadiran (HANYA untuk Coach) -->
        <div class="tab-content active" id="tab-input-coach">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>📝 Input Kehadiran</h3>
                </div>
                <div class="card-body">
                    <form method="POST" id="coachAttendanceForm" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="add_coach_attendance">
                        <input type="hidden" name="coach_id" value="<?= getCoachId() ?>">

                        <div class="form-row">
                            <div class="form-group">
                                <label>Jadwal *</label>
                                <select name="schedule_id" id="coachScheduleSelect" required>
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

                        <div class="form-row">
                            <div class="form-group">
                                <label>Waktu Datang Mengajar</label>
                                <input type="time" name="arrival_time" placeholder="Jam datang mengajar">
                            </div>
                            <div class="form-group">
                                <label>Waktu Selesai Mengajar</label>
                                <input type="time" name="departure_time" placeholder="Jam selesai mengajar">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Materi Hari Ini <small style="color:#999;">(Opsional)</small></label>
                            <input type="text" name="materi_hari_ini" placeholder="Contoh: Scratch - Pengenalan" style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:6px;font-size:13px;">
                        </div>

                        <div class="form-group">
                            <label>Dokumentasi <small style="color:#999;">(Upload gambar saat pembelajaran)</small></label>
                            <div class="upload-area" id="uploadArea" onclick="document.getElementById('docInput').click();">
                                <i class="fas fa-camera" style="font-size:24px;color:#999;margin-bottom:8px;"></i>
                                <p style="margin:0;color:#777;font-size:13px;">Klik untuk upload foto dokumentasi pembelajaran</p>
                                <p style="margin:4px 0 0;color:#aaa;font-size:11px;">Format: JPG, PNG, GIF, WEBP (Maks. 5MB)</p>
                                <img id="uploadPreview" class="upload-preview" style="display:none;" alt="Preview">
                            </div>
                            <input type="file" name="documentation" id="docInput" accept="image/*" style="display:none;" onchange="previewUpload(this)">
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
        <div class="tab-content <?= isAdmin() ? 'active' : '' ?>" id="tab-rekap-coach">
            <div class="card mt-2">
                <div class="card-header">
                    <h3><i class="fas fa-table" style="color:var(--primary);margin-right:8px;"></i> Rekapan Kehadiran Jadwal Mengajar Coach</h3>
                </div>
                <div class="card-body">
                    <p style="margin-bottom:16px;color:var(--text-secondary);font-size:13px;">
                        Pilih jadwal untuk melihat rekapitulasi kehadiran coach.
                    </p>
                    <div class="form-group" style="max-width:500px;">
                        <label>Sekolah dan Jadwal</label>
                        <select id="recapCoachScheduleSelect" onchange="loadRekapCoachAktivitas(this.value)">
                            <option value="">-- Pilih Sekolah dan Jadwal --</option>
                            <?php foreach ($recapSchedules as $rs): ?>
                            <?php
                            if (isCoach() && $rs['coach_id'] != getCoachId()) continue;
                            ?>
                            <option value="<?= $rs['id'] ?>">
                                <?= sanitize($rs['school_name']) ?> - <?= sanitize($rs['class_name']) ?> | <?= $rs['day'] ?> (<?= formatTime($rs['start_time']) ?>-<?= formatTime($rs['end_time']) ?>)
                                <?= isAdmin() ? ' (' . sanitize($rs['coach_name']) . ')' : '' ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="rekapCoachResult"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal for viewing documentation image -->
<div class="doc-modal-overlay" id="docModal" onclick="closeDocModal()">
    <img id="docModalImg" src="" alt="Dokumentasi">
</div>

<?php
$isAdminUser = isAdmin() ? 'true' : 'false';
$coachIdJs = getCoachId() ?: 0;

$extraScripts = '
<script>
var IS_ADMIN = ' . $isAdminUser . ';
var COACH_ID = ' . $coachIdJs . ';
var currentRekapCoachScheduleId = "";

// Upload preview function
function previewUpload(input) {
    var uploadArea = document.getElementById("uploadArea");
    var preview = document.getElementById("uploadPreview");
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = "block";
            uploadArea.classList.add("has-file");
            uploadArea.querySelector("p").textContent = input.files[0].name;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

// Open documentation image modal
function openDocModal(imgSrc) {
    var modal = document.getElementById("docModal");
    var modalImg = document.getElementById("docModalImg");
    modalImg.src = imgSrc;
    modal.classList.add("active");
}

// Close documentation image modal
function closeDocModal() {
    document.getElementById("docModal").classList.remove("active");
}

// ========================================
// Rekap Kehadiran Coach - Load Table
// ========================================
function loadRekapCoachAktivitas(scheduleId) {
    var div = document.getElementById("rekapCoachResult");
    if (!scheduleId) { div.innerHTML = ""; return; }
    currentRekapCoachScheduleId = scheduleId;
    div.innerHTML = "<div class=\"text-center\"><div class=\"spinner\"></div></div>";

    fetch("api.php?action=get_coach_attendance_from_activity&schedule_id=" + scheduleId)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.activities || data.activities.length === 0) {
                div.innerHTML = "<div class=\"empty-state\"><i class=\"fas fa-calendar-times\"></i><h4>Belum ada data kehadiran coach</h4><p>Silakan input kehadiran terlebih dahulu.</p></div>";
                return;
            }

            var activities = data.activities;

            // For coach: hide submitted ones
            if (!IS_ADMIN) {
                activities = activities.filter(function(act) {
                    return !(act.notes && act.notes.indexOf("[COACH_SUBMITTED]") !== -1);
                });
            }

            if (activities.length === 0) {
                div.innerHTML = "<div class=\"empty-state\"><i class=\"fas fa-calendar-times\"></i><h4>Belum ada data kehadiran coach</h4></div>";
                return;
            }

            // Sort by date descending
            activities.sort(function(a, b) {
                return new Date(b.activity_date) - new Date(a.activity_date);
            });

            // Build table - columns: No, Tanggal, Sekolah, Materi, Jam Datang, Jam Selesai, Status, Dokumentasi, Aksi
            var html = "<div class=\"table-responsive\" style=\"margin-top:16px;\">";
            html += "<table class=\"rekap-coach-table\" id=\"rekapCoachTable\">";
            html += "<thead><tr>";
            html += "<th style=\"min-width:40px;\">No</th>";
            html += "<th style=\"min-width:100px;\">Tanggal</th>";
            html += "<th style=\"min-width:130px;text-align:left;\">Sekolah</th>";
            html += "<th style=\"min-width:130px;text-align:left;\">Materi</th>";
            html += "<th style=\"min-width:90px;\">Jam Datang</th>";
            html += "<th style=\"min-width:90px;\">Jam Selesai</th>";
            html += "<th style=\"min-width:100px;\">Status</th>";
            html += "<th style=\"min-width:100px;\">Dokumentasi</th>";
            if (!IS_ADMIN) {
                html += "<th style=\"min-width:70px;\">Aksi</th>";
            }
            html += "</tr></thead><tbody>";

            activities.forEach(function(act, idx) {
                var d = new Date(act.activity_date);
                var dateStr = ("0" + d.getDate()).slice(-2) + "/" + ("0" + (d.getMonth()+1)).slice(-2) + "/" + d.getFullYear();

                var statusBadge = "badge-success";
                var statusLabel = "Tepat Waktu";
                if (act.coach_status === "terlambat") {
                    statusBadge = "badge-warning";
                    statusLabel = "Terlambat";
                } else if (act.coach_status === "tidak_hadir") {
                    statusBadge = "badge-danger";
                    statusLabel = "Tidak Hadir";
                }

                var arrivalStr = act.arrival_time ? act.arrival_time.substring(0, 5) : "-";
                var departureStr = act.departure_time ? act.departure_time.substring(0, 5) : "-";
                var materiStr = act.materi_hari_ini || "-";

                // Documentation column
                var docHtml = "-";
                if (act.documentation && act.documentation !== "" && act.documentation !== null) {
                    docHtml = "<img src=\"" + act.documentation + "\" class=\"doc-thumbnail\" onclick=\"openDocModal(\'" + act.documentation + "\')\" alt=\"Dokumentasi\" title=\"Klik untuk memperbesar\">";
                }

                html += "<tr>";
                html += "<td>" + (idx + 1) + "</td>";
                html += "<td>" + dateStr + "</td>";
                html += "<td style=\"text-align:left;\">" + (act.school_name || "-") + "</td>";
                html += "<td style=\"text-align:left;font-size:12px;\">" + materiStr.substring(0, 60) + "</td>";
                html += "<td>" + arrivalStr + "</td>";
                html += "<td>" + departureStr + "</td>";
                html += "<td><span class=\"badge " + statusBadge + "\">" + statusLabel + "</span></td>";
                html += "<td>" + docHtml + "</td>";

                if (!IS_ADMIN) {
                    html += "<td>";
                    html += "<form method=\"POST\" style=\"display:inline;\" onsubmit=\"return confirm(\'Yakin ingin menghapus data ini?\');\">";
                    html += "<input type=\"hidden\" name=\"action\" value=\"delete_coach_attendance\">";
                    html += "<input type=\"hidden\" name=\"activity_id\" value=\"" + act.id + "\">";
                    html += "<button type=\"submit\" style=\"background:none;border:none;color:#d32f2f;cursor:pointer;font-size:13px;\" title=\"Hapus\"><i class=\"fas fa-trash-alt\"></i></button>";
                    html += "</form>";
                    html += "</td>";
                }

                html += "</tr>";
            });

            html += "</tbody></table></div>";

            // Legend
            html += "<div style=\"margin-top:12px;font-size:11px;color:var(--text-secondary);\">";
            html += "<span class=\"badge badge-success\">Tepat Waktu</span> &nbsp; ";
            html += "<span class=\"badge badge-warning\">Terlambat</span> &nbsp; ";
            html += "<span class=\"badge badge-danger\">Tidak Hadir</span>";
            html += "</div>";

            // Submit button for coach
            if (!IS_ADMIN) {
                html += "<div style=\"display:flex;justify-content:flex-end;gap:10px;margin-top:16px;\">";
                html += "<form method=\"POST\" style=\"display:inline;\" onsubmit=\"return confirm(\'Yakin ingin submit rekap aktivitas? Data yang sudah di-submit tidak bisa diubah lagi.\');\">";
                html += "<input type=\"hidden\" name=\"action\" value=\"submit_rekap_coach\">";
                html += "<input type=\"hidden\" name=\"submit_schedule_id\" value=\"" + scheduleId + "\">";
                html += "<button type=\"submit\" class=\"btn-submit-rekap\"><i class=\"fas fa-paper-plane\"></i> Submit</button>";
                html += "</form>";
                html += "</div>";
            }

            div.innerHTML = html;
        })
        .catch(function() { div.innerHTML = "<div class=\"alert alert-danger\">Gagal memuat data rekap.</div>"; });
}
</script>';

require_once 'includes/footer.php';
?>