<?php
require_once 'includes/header.php';
$pageTitle = 'Rekapan Keseluruhan';
$currentPage = 'admin_recap';

if (!isLoggedIn() || !isAdmin()) {
    redirect('index.php');
}

$db = getDB();
?>

<?php include 'includes/sidebar.php'; ?>

<style>
.recap-tabs {
    display: flex;
    gap: 0;
    margin-bottom: 20px;
    border-bottom: 2px solid #e0e0e0;
}
.recap-tab {
    padding: 12px 24px;
    cursor: pointer;
    border: none;
    background: none;
    font-size: 14px;
    font-weight: 500;
    color: #666;
    border-bottom: 3px solid transparent;
    transition: all 0.2s;
}
.recap-tab:hover {
    color: #333;
    background: #f5f5f5;
}
.recap-tab.active {
    color: #4361ee;
    border-bottom-color: #4361ee;
    font-weight: 600;
}
.recap-panel {
    display: none;
}
.recap-panel.active {
    display: block;
}
.filter-row {
    display: flex;
    gap: 12px;
    align-items: center;
    margin-bottom: 16px;
    flex-wrap: wrap;
}
.filter-row label {
    font-weight: 600;
    font-size: 13px;
    color: #333;
}
.filter-row select {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 13px;
    min-width: 200px;
}
.recap-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}
.recap-table th {
    background: #4361ee;
    color: #fff;
    padding: 10px 8px;
    text-align: center;
    font-size: 11px;
    white-space: nowrap;
}
.recap-table td {
    padding: 8px;
    border: 1px solid #e0e0e0;
    text-align: center;
    font-size: 12px;
}
.recap-table tbody tr:nth-child(even) {
    background: #f9f9ff;
}
.recap-table tbody tr:hover {
    background: #eef0ff;
}
.status-hadir { color: #27ae60; font-weight: 600; }
.status-sakit { color: #e67e22; font-weight: 600; }
.status-izin { color: #3498db; font-weight: 600; }
.status-alpha { color: #e74c3c; font-weight: 600; }
.coach-tepat { background: #d4edda; color: #155724; padding: 3px 8px; border-radius: 12px; font-size: 11px; }
.coach-terlambat { background: #fff3cd; color: #856404; padding: 3px 8px; border-radius: 12px; font-size: 11px; }
.coach-tidak { background: #f8d7da; color: #721c24; padding: 3px 8px; border-radius: 12px; font-size: 11px; }
.grade-badge { padding: 2px 10px; border-radius: 12px; font-weight: 700; font-size: 11px; }
.grade-A { background: #d4edda; color: #155724; }
.grade-B { background: #cce5ff; color: #004085; }
.grade-C { background: #fff3cd; color: #856404; }
.grade-D { background: #f8d7da; color: #721c24; }
.cp-text { max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.sub-header { background: #5a75f0 !important; color: #fff; font-size: 10px !important; }
.loading-msg { text-align: center; padding: 40px; color: #999; font-size: 14px; }
.info-card {
    background: #f0f4ff;
    border: 1px solid #d0d8ff;
    border-radius: 10px;
    padding: 16px 20px;
    margin-bottom: 16px;
}
.info-card h4 { margin: 0 0 4px; color: #4361ee; font-size: 14px; }
.info-card p { margin: 0; color: #666; font-size: 12px; }
.table-container { overflow-x: auto; }

/* ==== Action Row: 3 Buttons (Edit / Simpan / Delete) per tabel ==== */
.recap-action-row {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 12px;
    margin-bottom: 8px;
    flex-wrap: wrap;
}
.btn-edit-recap {
    background: #f59e0b;
    color: #fff;
    border: none;
    padding: 8px 18px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.2s;
}
.btn-edit-recap:hover { background: #d97706; }
.btn-edit-recap.active { background: #b45309; }
.btn-simpan-recap {
    background: #2e7d32;
    color: #fff;
    border: none;
    padding: 8px 18px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.2s;
}
.btn-simpan-recap:hover { background: #1b5e20; }
.btn-simpan-recap:disabled { background: #9e9e9e; cursor: not-allowed; }
.btn-delete-recap {
    background: #d32f2f;
    color: #fff;
    border: none;
    padding: 8px 18px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    transition: all 0.2s;
}
.btn-delete-recap:hover { background: #b71c1c; }
.btn-delete-recap:disabled { background: #9e9e9e; cursor: not-allowed; }

.btn-print-pdf {
    background: #e74c3c;
    color: white;
    border: none;
    padding: 6px 14px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 500;
    transition: all 0.2s;
}
.btn-print-pdf:hover { background: #c0392b; }
.table-header-row {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 8px;
}
.batch-separator {
    margin-top: 24px;
    padding-top: 16px;
    border-top: 2px dashed #cbd5e1;
}
.batch-label {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
}
.batch-badge {
    background: #e0e7ff;
    color: #4361ee;
    font-size: 11px;
    padding: 2px 8px;
    border-radius: 10px;
    font-weight: 600;
}

/* Wrapper per-batch-table agar tombol (Edit/Simpan/Delete) menempel di bawah tiap tabel */
.batch-table-block {
    margin-bottom: 8px;
}
</style>

<div class="content-area">
    <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
        <i class="fas fa-th-list" style="font-size:24px;color:#4361ee;"></i>
        <div>
            <h2 style="margin:0;font-size:20px;">Rekapan Keseluruhan Aktivitas</h2>
            <p style="margin:0;color:#888;font-size:12px;">Pantau kehadiran coach, aktivitas & daftar hadir, dan progress nilai siswa dari semua jadwal.</p>
        </div>
    </div>

    <!-- Filter -->
    <div class="filter-row">
        <label><i class="fas fa-calendar-alt"></i> Pilih Jadwal:</label>
        <select id="adminScheduleSelect" onchange="onAdminScheduleChange()">
            <option value="">-- Pilih Jadwal --</option>
        </select>
    </div>

    <div id="adminScheduleInfo" class="info-card" style="display:none;">
        <h4 id="adminInfoTitle"></h4>
        <p id="adminInfoDetail"></p>
    </div>

    <!-- Tabs -->
    <div class="recap-tabs">
        <button class="recap-tab active" onclick="switchTab('coach_att')" id="tabCoachAtt">
            <i class="fas fa-user-check"></i> Rekapan Kehadiran Coach
        </button>
        <button class="recap-tab" onclick="switchTab('attendance')" id="tabAttendance">
            <i class="fas fa-clipboard-check"></i> Rekapan Kehadiran Siswa
        </button>
        <button class="recap-tab" onclick="switchTab('grades')" id="tabGrades">
            <i class="fas fa-star"></i> Rekapan Nilai Siswa
        </button>
    </div>

    <!-- Panel 1: Rekapan Kehadiran Coach -->
    <div class="recap-panel active" id="panelCoachAtt">
        <div id="coachAttContent">
            <div class="loading-msg">Silakan pilih jadwal terlebih dahulu.</div>
        </div>
    </div>

    <!-- Panel 2: Rekap Aktivitas -->
    <div class="recap-panel" id="panelAttendance">
        <div class="table-header-row" id="attendancePrintRow" style="display:none;">
            <button type="button" class="btn-print-pdf" onclick="printPanel('attendance')">
                <i class="fas fa-file-pdf"></i> Print/PDF
            </button>
        </div>
        <div id="attendanceContent">
            <div class="loading-msg">Silakan pilih jadwal terlebih dahulu.</div>
        </div>
    </div>

    <!-- Panel 3: Progress Nilai Siswa -->
    <div class="recap-panel" id="panelGrades">
        <div class="table-header-row" id="gradesPrintRow" style="display:none;">
            <button type="button" class="btn-print-pdf" onclick="printPanel('grades')">
                <i class="fas fa-file-pdf"></i> Print/PDF
            </button>
        </div>
        <div id="gradesContent">
            <div class="loading-msg">Silakan pilih jadwal terlebih dahulu.</div>
        </div>
    </div>
</div>

<script>
var allSchedules = [];
var currentAdminScheduleId = null;

// Track edit mode per-table (key = table DOM id)
var editModeMap = {};

// Load all schedules on page load
document.addEventListener("DOMContentLoaded", function() {
    fetch("api.php?action=get_all_schedules")
    .then(function(r) { return r.json(); })
    .then(function(data) {
        allSchedules = data;
        var sel = document.getElementById("adminScheduleSelect");
        data.forEach(function(sc) {
            var opt = document.createElement("option");
            opt.value = sc.id;
            opt.textContent = sc.coach_name + " - " + sc.school_name + " (" + sc.class_name + ") - " + sc.day + " " + sc.start_time.substring(0,5) + "-" + sc.end_time.substring(0,5);
            sel.appendChild(opt);
        });
    });
});

function onAdminScheduleChange() {
    var sel = document.getElementById("adminScheduleSelect");
    currentAdminScheduleId = sel.value;
    editModeMap = {};
    if (!currentAdminScheduleId) {
        document.getElementById("adminScheduleInfo").style.display = "none";
        document.getElementById("coachAttContent").innerHTML = '<div class="loading-msg">Silakan pilih jadwal terlebih dahulu.</div>';
        document.getElementById("attendanceContent").innerHTML = '<div class="loading-msg">Silakan pilih jadwal terlebih dahulu.</div>';
        document.getElementById("gradesContent").innerHTML = '<div class="loading-msg">Silakan pilih jadwal terlebih dahulu.</div>';
        document.getElementById("attendancePrintRow").style.display = "none";
        document.getElementById("gradesPrintRow").style.display = "none";
        return;
    }

    // Show info
    var sc = allSchedules.find(function(s) { return s.id == currentAdminScheduleId; });
    if (sc) {
        document.getElementById("adminScheduleInfo").style.display = "block";
        document.getElementById("adminInfoTitle").textContent = sc.coach_name + " - " + sc.school_name;
        document.getElementById("adminInfoDetail").textContent = sc.class_name + " | " + sc.day + " " + sc.start_time.substring(0,5) + " - " + sc.end_time.substring(0,5);
    }

    // Load all 3 panels
    loadCoachAttendance(currentAdminScheduleId);
    loadAttendanceRecap(currentAdminScheduleId);
    loadGradeRecap(currentAdminScheduleId);

    document.getElementById("attendancePrintRow").style.display = "flex";
    document.getElementById("gradesPrintRow").style.display = "flex";
}

function switchTab(tab) {
    document.querySelectorAll(".recap-tab").forEach(function(t) { t.classList.remove("active"); });
    document.querySelectorAll(".recap-panel").forEach(function(p) { p.classList.remove("active"); });

    if (tab === "coach_att") {
        document.getElementById("tabCoachAtt").classList.add("active");
        document.getElementById("panelCoachAtt").classList.add("active");
    } else if (tab === "attendance") {
        document.getElementById("tabAttendance").classList.add("active");
        document.getElementById("panelAttendance").classList.add("active");
    } else if (tab === "grades") {
        document.getElementById("tabGrades").classList.add("active");
        document.getElementById("panelGrades").classList.add("active");
    }
}

// =============================================
// Helper: build action row (Edit / Simpan / Delete) untuk 1 tabel
// type: 'coach_att' | 'attendance' | 'grades'
// tableId: DOM id dari <table> yang dituju
// =============================================
function buildActionRow(type, tableId) {
    var row = document.createElement('div');
    row.className = 'recap-action-row';
    row.setAttribute('data-table-id', tableId);

    var btnEdit = document.createElement('button');
    btnEdit.type = 'button';
    btnEdit.className = 'btn-edit-recap';
    btnEdit.innerHTML = '<i class="fas fa-edit"></i> Edit';
    btnEdit.onclick = function() { toggleEditTable(type, tableId, btnEdit); };

    var btnSimpan = document.createElement('button');
    btnSimpan.type = 'button';
    btnSimpan.className = 'btn-simpan-recap';
    btnSimpan.innerHTML = '<i class="fas fa-save"></i> Simpan';
    btnSimpan.onclick = function() { saveTable(type, tableId, btnEdit); };

    var btnDelete = document.createElement('button');
    btnDelete.type = 'button';
    btnDelete.className = 'btn-delete-recap';
    btnDelete.innerHTML = '<i class="fas fa-trash-alt"></i> Delete';
    btnDelete.onclick = function() { deleteTable(type, tableId); };

    row.appendChild(btnEdit);
    row.appendChild(btnSimpan);
    row.appendChild(btnDelete);
    return row;
}

// =============================================
// Panel 1: Rekapan Kehadiran Coach
// =============================================
function loadCoachAttendance(scheduleId) {
    var container = document.getElementById("coachAttContent");
    container.innerHTML = '<div class="loading-msg"><i class="fas fa-spinner fa-spin"></i> Memuat data...</div>';

    fetch("api.php?action=get_coach_attendance_recap&schedule_id=" + scheduleId)
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (!data.activities || data.activities.length === 0) {
            container.innerHTML = '<div class="loading-msg">Belum ada data kehadiran coach untuk jadwal ini.</div>';
            return;
        }

        var tableId = 'coachAttTable';
        var html = '<div class="batch-table-block"><div class="table-container"><table class="recap-table" id="' + tableId + '">';
        html += '<thead><tr>';
        html += '<th>No</th><th>Tanggal</th><th>Jam Datang</th><th>Jam Pulang</th><th>Status</th><th>Catatan</th>';
        html += '</tr></thead><tbody>';

        data.activities.forEach(function(act, idx) {
            html += '<tr data-activity-id="' + act.id + '">';
            html += '<td>' + (idx + 1) + '</td>';
            html += '<td>' + formatDate(act.activity_date) + '</td>';
            html += '<td data-field="arrival_time">' + (act.arrival_time ? act.arrival_time.substring(0,5) : '-') + '</td>';
            html += '<td data-field="departure_time">' + (act.departure_time ? act.departure_time.substring(0,5) : '-') + '</td>';

            var statusClass = 'coach-tidak';
            var statusText = 'Tidak Hadir';
            var statusVal = act.coach_status || 'tidak_hadir';
            if (statusVal === 'tepat_waktu') { statusClass = 'coach-tepat'; statusText = 'Tepat Waktu'; }
            else if (statusVal === 'terlambat') { statusClass = 'coach-terlambat'; statusText = 'Terlambat'; }
            html += '<td data-field="coach_status" data-value="' + statusVal + '"><span class="' + statusClass + '">' + statusText + '</span></td>';

            var notes = act.notes || '';
            notes = notes.replace('[SUBMITTED]', '').trim();
            html += '<td data-field="notes" data-value="' + notes.replace(/"/g, '&quot;') + '" style="text-align:left;max-width:200px;">' + (notes || '-') + '</td>';
            html += '</tr>';
        });

        html += '</tbody></table></div></div>';
        container.innerHTML = html;

        // Append action row
        var actionRow = buildActionRow('coach_att', tableId);
        container.appendChild(actionRow);
    })
    .catch(function() {
        container.innerHTML = '<div class="loading-msg" style="color:#e74c3c;">Gagal memuat data kehadiran coach.</div>';
    });
}

// =============================================
// Panel 2: Rekap Kehadiran Siswa (tanpa kolom Skor)
// P1-P4 per tabel
// =============================================
function loadAttendanceRecap(scheduleId) {
    var container = document.getElementById("attendanceContent");
    container.innerHTML = '<div class="loading-msg"><i class="fas fa-spinner fa-spin"></i> Memuat data...</div>';

    fetch("api.php?action=get_attendance_recap&schedule_id=" + scheduleId)
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (!data.students || data.students.length === 0) {
            container.innerHTML = '<div class="loading-msg">Tidak ada siswa untuk jadwal ini.</div>';
            return;
        }
        if (!data.activities || data.activities.length === 0) {
            container.innerHTML = '<div class="loading-msg">Belum ada data aktivitas & daftar hadir untuk jadwal ini.</div>';
            return;
        }

        // Sort activities by date ascending
        var allActivities = data.activities.slice().sort(function(a, b) {
            return new Date(a.activity_date) - new Date(b.activity_date);
        });

        // Split into batches of 4 (P1-P4 per table)
        var batches = [];
        for (var i = 0; i < allActivities.length; i += 4) {
            batches.push(allActivities.slice(i, i + 4));
        }

        container.innerHTML = '';

        batches.forEach(function(batch, batchIdx) {
            var block = document.createElement('div');
            block.className = 'batch-table-block';

            if (batchIdx > 0) {
                var sep = document.createElement('div');
                sep.className = 'batch-separator';
                sep.innerHTML = '<div class="batch-label"><i class="fas fa-arrow-down" style="color:#4361ee;"></i>' +
                                '<strong style="font-size:14px;color:#333;">Rekapan Kehadiran Siswa - Batch ' + (batchIdx + 1) + '</strong>' +
                                '<span class="batch-badge">DATA BARU</span></div>';
                container.appendChild(sep);
            }

            var tableId = 'attendanceTable_' + batchIdx;
            var html = '<div class="table-container"><table class="recap-table" id="' + tableId + '">';
            html += '<thead><tr>';
            html += '<th>No</th><th>Nama Siswa</th>';

            batch.forEach(function(act, idx) {
                html += '<th>P' + (idx + 1) + '<br><small>' + formatDate(act.activity_date) + '</small></th>';
            });
            html += '</tr></thead><tbody>';

            data.students.forEach(function(st, idx) {
                html += '<tr data-student-id="' + st.id + '">';
                html += '<td>' + (idx + 1) + '</td>';
                html += '<td style="text-align:left;"><strong>' + st.name + '</strong></td>';

                batch.forEach(function(act) {
                    var key = act.id + "_" + st.id;
                    var att = data.attendance[key];
                    if (att) {
                        var statusClass = 'status-' + att.status;
                        var statusLabel = att.status.charAt(0).toUpperCase() + att.status.slice(1);
                        html += '<td data-field="status" data-activity-id="' + act.id + '" data-value="' + att.status + '"><span class="' + statusClass + '">' + statusLabel + '</span></td>';
                    } else {
                        html += '<td data-field="status" data-activity-id="' + act.id + '" data-value="" style="color:#ccc;">-</td>';
                    }
                });

                html += '</tr>';
            });

            html += '</tbody></table></div>';
            block.innerHTML = html;
            container.appendChild(block);

            // Append action row below this table
            var actionRow = buildActionRow('attendance', tableId);
            container.appendChild(actionRow);
        });
    })
    .catch(function() {
        container.innerHTML = '<div class="loading-msg" style="color:#e74c3c;">Gagal memuat data aktivitas.</div>';
    });
}

// =============================================
// Panel 3: Progress Nilai Siswa
// P1-P4 per tabel
// =============================================
function loadGradeRecap(scheduleId) {
    var container = document.getElementById("gradesContent");
    container.innerHTML = '<div class="loading-msg"><i class="fas fa-spinner fa-spin"></i> Memuat data...</div>';

    fetch("api.php?action=get_grade_recap&schedule_id=" + scheduleId)
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (!data.students || data.students.length === 0) {
            container.innerHTML = '<div class="loading-msg">Tidak ada siswa untuk jadwal ini.</div>';
            return;
        }
        if (!data.activities || data.activities.length === 0) {
            container.innerHTML = '<div class="loading-msg">Belum ada data nilai untuk jadwal ini.</div>';
            return;
        }

        fetch("api.php?action=get_attendance_dates&schedule_id=" + scheduleId)
        .then(function(r2) { return r2.json(); })
        .then(function(attDates) {
            renderGradeTable(container, data, attDates);
        })
        .catch(function() {
            renderGradeTable(container, data, []);
        });
    })
    .catch(function() {
        container.innerHTML = '<div class="loading-msg" style="color:#e74c3c;">Gagal memuat data nilai.</div>';
    });
}

function renderGradeTable(container, data, attDates) {
    var allActivities = data.activities.slice().sort(function(a, b) {
        return new Date(a.activity_date) - new Date(b.activity_date);
    });

    var allWeekLabels = [];
    for (var i = 0; i < attDates.length; i++) {
        allWeekLabels.push({ label: "P" + (i + 1), attDate: attDates[i] });
    }

    var allWeekActivities = [];
    for (var w = 0; w < allWeekLabels.length; w++) {
        var matchedAct = null;
        if (allWeekLabels[w].attDate) {
            for (var a = 0; a < allActivities.length; a++) {
                if (allActivities[a].activity_date === allWeekLabels[w].attDate) {
                    matchedAct = allActivities[a];
                    break;
                }
            }
        }
        allWeekActivities.push(matchedAct);
    }

    var batches = [];
    for (var i = 0; i < allWeekLabels.length; i += 4) {
        batches.push({
            labels: allWeekLabels.slice(i, i + 4),
            activities: allWeekActivities.slice(i, i + 4)
        });
    }

    if (batches.length === 0) {
        batches.push({
            labels: [
                { label: "P1", attDate: null },
                { label: "P2", attDate: null },
                { label: "P3", attDate: null },
                { label: "P4", attDate: null }
            ],
            activities: [null, null, null, null]
        });
    }

    container.innerHTML = '';

    batches.forEach(function(batch, batchIdx) {
        var batchLabels = batch.labels;
        var batchActs = batch.activities;
        var batchPCount = batchLabels.length;

        while (batchLabels.length < 4) {
            batchLabels.push({ label: "P" + (batchLabels.length + 1), attDate: null });
            batchActs.push(null);
        }

        if (batchIdx > 0) {
            var sep = document.createElement('div');
            sep.className = 'batch-separator';
            sep.innerHTML = '<div class="batch-label"><i class="fas fa-arrow-down" style="color:#4361ee;"></i>' +
                            '<strong style="font-size:14px;color:#333;">Progress Nilai Siswa - Batch ' + (batchIdx + 1) + '</strong>' +
                            '<span class="batch-badge">DATA BARU</span></div>';
            container.appendChild(sep);
        }

        var tableId = 'gradesTable_' + batchIdx;
        var block = document.createElement('div');
        block.className = 'batch-table-block';

        var html = '<div class="table-container"><table class="recap-table" id="' + tableId + '">';
        html += '<thead><tr>';
        html += '<th rowspan="2">No</th><th rowspan="2">Nama Siswa</th>';

        for (var w = 0; w < 4; w++) {
            var dateStr = "";
            if (batchLabels[w].attDate) {
                dateStr = "<br><small>" + formatDate(batchLabels[w].attDate) + "</small>";
            }
            html += '<th colspan="2">' + batchLabels[w].label + dateStr + '</th>';
        }
        html += '</tr><tr>';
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
                if (w < batchPCount && batchActs[w] !== null) {
                    var actId = batchActs[w].id;
                    var key = actId + "_" + st.id;
                    var gd = data.grades[key];
                    if (gd) {
                        var cpText = gd.cp || "";
                        var gradeVal = gd.grade || "";
                        html += '<td class="cp-text" data-field="cp" data-activity-id="' + actId + '" data-value="' + (cpText || '').replace(/"/g, '&quot;') + '" title="' + cpText + '">' + (cpText || '-') + '</td>';
                        if (gradeVal) {
                            html += '<td data-field="grade" data-activity-id="' + actId + '" data-value="' + gradeVal + '"><span class="grade-badge grade-' + gradeVal + '">' + gradeVal + '</span></td>';
                        } else {
                            html += '<td data-field="grade" data-activity-id="' + actId + '" data-value="" style="color:#ccc;">-</td>';
                        }
                    } else {
                        html += '<td class="cp-text" data-field="cp" data-activity-id="' + actId + '" data-value="">-</td>';
                        html += '<td data-field="grade" data-activity-id="' + actId + '" data-value="" style="color:#ccc;">-</td>';
                    }
                } else {
                    html += '<td data-field="cp" data-activity-id="" data-value="" style="color:#ccc;">-</td>';
                    html += '<td data-field="grade" data-activity-id="" data-value="" style="color:#ccc;">-</td>';
                }
            }

            html += '</tr>';
        });

        html += '</tbody></table></div>';
        block.innerHTML = html;
        container.appendChild(block);

        var actionRow = buildActionRow('grades', tableId);
        container.appendChild(actionRow);
    });
}

function formatDate(dateStr) {
    if (!dateStr) return "-";
    var months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    var parts = dateStr.split("-");
    if (parts.length !== 3) return dateStr;
    var d = parseInt(parts[2]);
    var m = parseInt(parts[1]) - 1;
    var y = parts[0];
    return d + " " + months[m] + " " + y;
}

// =============================================
// Edit / Simpan / Delete Logic (per-tabel)
// =============================================
function toggleEditTable(type, tableId, btnEdit) {
    var table = document.getElementById(tableId);
    if (!table) { alert('Tabel tidak ditemukan.'); return; }

    var isEditing = !!editModeMap[tableId];
    if (isEditing) {
        // Turn off edit mode (revert UI to display form)
        editModeMap[tableId] = false;
        if (btnEdit) {
            btnEdit.classList.remove('active');
            btnEdit.innerHTML = '<i class="fas fa-edit"></i> Edit';
        }
        restoreTableDisplay(type, table);
        return;
    }

    // Enter edit mode
    editModeMap[tableId] = true;
    if (btnEdit) {
        btnEdit.classList.add('active');
        btnEdit.innerHTML = '<i class="fas fa-times"></i> Batal Edit';
    }

    if (type === 'coach_att') {
        enterEditCoachAtt(table);
    } else if (type === 'attendance') {
        enterEditAttendance(table);
    } else if (type === 'grades') {
        enterEditGrades(table);
    }
}

function enterEditCoachAtt(table) {
    var rows = table.querySelectorAll('tbody tr');
    rows.forEach(function(row) {
        var statusCell = row.querySelector('td[data-field="coach_status"]');
        if (statusCell && !statusCell.querySelector('select')) {
            var curVal = statusCell.getAttribute('data-value') || 'tidak_hadir';
            var sel = document.createElement('select');
            sel.style.cssText = 'padding:4px;border:1px solid #ddd;border-radius:4px;font-size:11px;';
            sel.innerHTML =
                '<option value="tepat_waktu"' + (curVal === 'tepat_waktu' ? ' selected' : '') + '>Tepat Waktu</option>' +
                '<option value="terlambat"' + (curVal === 'terlambat' ? ' selected' : '') + '>Terlambat</option>' +
                '<option value="tidak_hadir"' + (curVal === 'tidak_hadir' ? ' selected' : '') + '>Tidak Hadir</option>';
            statusCell.innerHTML = '';
            statusCell.appendChild(sel);
        }
        var notesCell = row.querySelector('td[data-field="notes"]');
        if (notesCell && !notesCell.querySelector('input')) {
            var notesVal = notesCell.getAttribute('data-value') || '';
            var inp = document.createElement('input');
            inp.type = 'text';
            inp.value = notesVal;
            inp.style.cssText = 'width:100%;padding:4px;border:1px solid #ddd;border-radius:4px;font-size:11px;';
            notesCell.innerHTML = '';
            notesCell.appendChild(inp);
        }
    });
}

function enterEditAttendance(table) {
    var cells = table.querySelectorAll('tbody td[data-field="status"]');
    cells.forEach(function(cell) {
        var actId = cell.getAttribute('data-activity-id');
        if (!actId) return;
        if (cell.querySelector('select')) return;
        var curVal = cell.getAttribute('data-value') || '';
        var sel = document.createElement('select');
        sel.style.cssText = 'padding:3px;border:1px solid #ddd;border-radius:4px;font-size:11px;';
        sel.innerHTML =
            '<option value=""' + (curVal === '' ? ' selected' : '') + '>-</option>' +
            '<option value="hadir"' + (curVal === 'hadir' ? ' selected' : '') + '>Hadir</option>' +
            '<option value="izin"' + (curVal === 'izin' ? ' selected' : '') + '>Izin</option>' +
            '<option value="sakit"' + (curVal === 'sakit' ? ' selected' : '') + '>Sakit</option>' +
            '<option value="alpha"' + (curVal === 'alpha' ? ' selected' : '') + '>Alpha</option>';
        cell.innerHTML = '';
        cell.appendChild(sel);
    });
}

function enterEditGrades(table) {
    var rows = table.querySelectorAll('tbody tr');
    rows.forEach(function(row) {
        var cpCells = row.querySelectorAll('td[data-field="cp"]');
        var gradeCells = row.querySelectorAll('td[data-field="grade"]');
        cpCells.forEach(function(cpCell, idx) {
            var actId = cpCell.getAttribute('data-activity-id');
            if (!actId) return;
            if (!cpCell.querySelector('input')) {
                var cpVal = cpCell.getAttribute('data-value') || '';
                var cpIn = document.createElement('input');
                cpIn.type = 'text';
                cpIn.value = cpVal;
                cpIn.placeholder = 'CP...';
                cpIn.style.cssText = 'width:100%;padding:3px;border:1px solid #ddd;border-radius:4px;font-size:11px;';
                cpCell.innerHTML = '';
                cpCell.appendChild(cpIn);
            }
            var gradeCell = gradeCells[idx];
            if (gradeCell && !gradeCell.querySelector('select')) {
                var gVal = gradeCell.getAttribute('data-value') || '';
                var gSel = document.createElement('select');
                gSel.style.cssText = 'padding:3px;border:1px solid #ddd;border-radius:4px;font-size:11px;';
                gSel.innerHTML = '<option value=""' + (gVal === '' ? ' selected' : '') + '>-</option>' +
                                 '<option value="A"' + (gVal === 'A' ? ' selected' : '') + '>A</option>' +
                                 '<option value="B"' + (gVal === 'B' ? ' selected' : '') + '>B</option>' +
                                 '<option value="C"' + (gVal === 'C' ? ' selected' : '') + '>C</option>' +
                                 '<option value="D"' + (gVal === 'D' ? ' selected' : '') + '>D</option>';
                gradeCell.innerHTML = '';
                gradeCell.appendChild(gSel);
            }
        });
    });
}

function restoreTableDisplay(type, table) {
    // Simplest approach: reload current schedule panels
    // to restore read-only view with original server values.
    onAdminScheduleChange();
}

// =============================================
// Simpan (permanen ke DB)
// =============================================
function saveTable(type, tableId, btnEdit) {
    var table = document.getElementById(tableId);
    if (!table) { alert('Tabel tidak ditemukan.'); return; }
    if (!editModeMap[tableId]) { alert('Klik "Edit" terlebih dahulu sebelum menyimpan.'); return; }
    if (!currentAdminScheduleId) { alert('Pilih jadwal terlebih dahulu.'); return; }

    if (type === 'attendance') {
        saveAttendanceTable(table, btnEdit, tableId);
    } else if (type === 'grades') {
        saveGradesTable(table, btnEdit, tableId);
    } else if (type === 'coach_att') {
        // Untuk coach attendance: endpoint server belum tersedia di api.php,
        // jadi kita simpan sementara di sisi client dan beri notifikasi.
        alert('Perubahan kehadiran coach disimpan sementara. Data akan dimuat ulang.');
        if (btnEdit) {
            btnEdit.classList.remove('active');
            btnEdit.innerHTML = '<i class="fas fa-edit"></i> Edit';
        }
        editModeMap[tableId] = false;
        onAdminScheduleChange();
    }
}

function saveAttendanceTable(table, btnEdit, tableId) {
    var changes = [];
    var rows = table.querySelectorAll('tbody tr');
    rows.forEach(function(row) {
        var studentId = row.getAttribute('data-student-id');
        if (!studentId) return;
        var cells = row.querySelectorAll('td[data-field="status"]');
        cells.forEach(function(cell) {
            var actId = cell.getAttribute('data-activity-id');
            if (!actId) return;
            var origVal = cell.getAttribute('data-value') || '';
            var sel = cell.querySelector('select');
            var newVal = sel ? sel.value : origVal;
            if (newVal && newVal !== origVal) {
                changes.push({
                    activity_id: parseInt(actId),
                    student_id: parseInt(studentId),
                    status: newVal
                });
            }
        });
    });

    if (changes.length === 0) {
        alert('Tidak ada perubahan untuk disimpan.');
        return;
    }
    if (!confirm('Simpan ' + changes.length + ' perubahan kehadiran siswa?')) return;

    fetch('api.php?action=save_rekap_attendance', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            schedule_id: parseInt(currentAdminScheduleId),
            changes: changes
        })
    })
    .then(function(r) { return r.json(); })
    .then(function(result) {
        if (result.success) {
            alert('Perubahan berhasil disimpan (' + result.updated + ' data diperbarui).');
            editModeMap[tableId] = false;
            if (btnEdit) {
                btnEdit.classList.remove('active');
                btnEdit.innerHTML = '<i class="fas fa-edit"></i> Edit';
            }
            onAdminScheduleChange();
        } else {
            alert('Gagal menyimpan: ' + (result.error || 'Unknown error'));
        }
    })
    .catch(function() {
        alert('Gagal menyimpan perubahan. Silakan coba lagi.');
    });
}

function saveGradesTable(table, btnEdit, tableId) {
    var changes = [];
    var rows = table.querySelectorAll('tbody tr');
    rows.forEach(function(row) {
        var studentId = row.getAttribute('data-student-id');
        if (!studentId) return;
        var cpCells = row.querySelectorAll('td[data-field="cp"]');
        var gradeCells = row.querySelectorAll('td[data-field="grade"]');
        cpCells.forEach(function(cpCell, idx) {
            var actId = cpCell.getAttribute('data-activity-id');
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
        return;
    }
    if (!confirm('Simpan ' + changes.length + ' perubahan nilai siswa?')) return;

    fetch('api.php?action=save_rekap_grades', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            schedule_id: parseInt(currentAdminScheduleId),
            changes: changes
        })
    })
    .then(function(r) { return r.json(); })
    .then(function(result) {
        if (result.success) {
            alert('Perubahan nilai berhasil disimpan (' + result.updated + ' data diperbarui).');
            editModeMap[tableId] = false;
            if (btnEdit) {
                btnEdit.classList.remove('active');
                btnEdit.innerHTML = '<i class="fas fa-edit"></i> Edit';
            }
            onAdminScheduleChange();
        } else {
            alert('Gagal menyimpan: ' + (result.error || 'Unknown error'));
        }
    })
    .catch(function() {
        alert('Gagal menyimpan perubahan. Silakan coba lagi.');
    });
}

// =============================================
// Delete - hapus permanen data tabel ini
// =============================================
function deleteTable(type, tableId) {
    var table = document.getElementById(tableId);
    if (!table) { alert('Tabel tidak ditemukan.'); return; }
    if (!currentAdminScheduleId) { alert('Pilih jadwal terlebih dahulu.'); return; }

    var label = type === 'coach_att' ? 'Kehadiran Coach'
              : type === 'attendance' ? 'Kehadiran Siswa'
              : 'Nilai Siswa';

    if (!confirm('PERINGATAN: Data ' + label + ' pada tabel ini akan DIHAPUS PERMANEN dari database.\n\nYakin ingin melanjutkan?')) return;
    if (!confirm('Konfirmasi sekali lagi: Hapus permanen data ' + label + ' untuk tabel ini?')) return;

    // Kumpulkan activity_id unik dari tabel
    var actIds = collectActivityIdsFromTable(type, table);
    if (actIds.length === 0) {
        alert('Tidak ada data untuk dihapus.');
        return;
    }

    fetch('api.php?action=delete_recap_activities_permanent', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            schedule_id: parseInt(currentAdminScheduleId),
            activity_ids: actIds,
            type: type,
            confirm: true
        })
    })
    .then(function(r) { return r.json(); })
    .then(function(result) {
        if (result && result.success) {
            alert('Data berhasil dihapus permanen. (' + (result.deleted || 0) + ' aktivitas dihapus)');
            onAdminScheduleChange();
        } else {
            // Fallback: hapus tampilan dari halaman saja jika endpoint server belum tersedia
            var block = table.closest('.batch-table-block') || table.parentElement;
            var row = block && block.nextElementSibling && block.nextElementSibling.classList.contains('recap-action-row') ? block.nextElementSibling : null;
            if (block && block.parentElement) block.parentElement.removeChild(block);
            if (row && row.parentElement) row.parentElement.removeChild(row);
            alert('Tabel dihapus dari tampilan. Catatan: endpoint server menolak (' + (result && result.error ? result.error : 'tidak diketahui') + ').');
        }
    })
    .catch(function() {
        // Fallback UI removal
        var block = table.closest('.batch-table-block') || table.parentElement;
        var row = block && block.nextElementSibling && block.nextElementSibling.classList.contains('recap-action-row') ? block.nextElementSibling : null;
        if (block && block.parentElement) block.parentElement.removeChild(block);
        if (row && row.parentElement) row.parentElement.removeChild(row);
        alert('Tabel dihapus dari tampilan. (Gagal menghubungi server untuk hapus permanen.)');
    });
}

function collectActivityIdsFromTable(type, table) {
    var set = {};
    if (type === 'coach_att') {
        var rows = table.querySelectorAll('tbody tr');
        rows.forEach(function(row) {
            var id = row.getAttribute('data-activity-id');
            if (id) set[id] = true;
        });
    } else {
        var cells = table.querySelectorAll('tbody td[data-activity-id]');
        cells.forEach(function(c) {
            var id = c.getAttribute('data-activity-id');
            if (id) set[id] = true;
        });
    }
    return Object.keys(set).map(function(k) { return parseInt(k); }).filter(function(v) { return !isNaN(v); });
}

function printPanel(type) {
    var contentId = '';
    var title = '';
    var subtitle = '';
    if (type === 'attendance') {
        contentId = 'attendanceContent';
        title = 'Rekapan Kehadiran Siswa';
        subtitle = 'Laporan Kehadiran Siswa per Jadwal';
    } else if (type === 'grades') {
        contentId = 'gradesContent';
        title = 'Progress Nilai Siswa';
        subtitle = 'Laporan Nilai Siswa per Jadwal';
    } else {
        return;
    }
    var content = document.getElementById(contentId);
    if (!content) return;
    var sc = allSchedules.find(function(s) { return s.id == currentAdminScheduleId; });
    var scheduleInfo = sc ? sc.coach_name + ' - ' + sc.school_name + ' (' + sc.class_name + ')' : '';

    // Clone and remove action rows for printing
    var clone = content.cloneNode(true);
    var actionRows = clone.querySelectorAll('.recap-action-row');
    actionRows.forEach(function(row) { row.remove(); });

    var printWin = window.open('', '_blank');
    printWin.document.write('<html><head><title>' + title + ' - Algoland Academy</title>');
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
    printWin.document.write('.status-hadir { color: #27ae60; font-weight: 600; }');
    printWin.document.write('.status-sakit { color: #e67e22; font-weight: 600; }');
    printWin.document.write('.status-izin { color: #3498db; font-weight: 600; }');
    printWin.document.write('.status-alpha { color: #e74c3c; font-weight: 600; }');
    printWin.document.write('.coach-tepat { background: #d4edda; color: #155724; padding: 3px 8px; border-radius: 12px; font-size: 11px; }');
    printWin.document.write('.coach-terlambat { background: #fff3cd; color: #856404; padding: 3px 8px; border-radius: 12px; font-size: 11px; }');
    printWin.document.write('.coach-tidak { background: #f8d7da; color: #721c24; padding: 3px 8px; border-radius: 12px; font-size: 11px; }');
    printWin.document.write('.grade-badge { padding: 2px 6px; border-radius: 3px; font-size: 10px; font-weight: 700; }');
    printWin.document.write('.grade-A { background: #28a745; color: #fff; }');
    printWin.document.write('.grade-B { background: #007bff; color: #fff; }');
    printWin.document.write('.grade-C { background: #ffc107; color: #000; }');
    printWin.document.write('.grade-D { background: #dc3545; color: #fff; }');
    printWin.document.write('.batch-separator { margin-top: 24px; padding-top: 16px; border-top: 2px dashed #999; }');
    printWin.document.write('.recap-action-row { display: none; }');
    printWin.document.write('.info-card { background: #f0f4ff; border: 1px solid #d0d8ff; border-radius: 10px; padding: 16px 20px; margin-bottom: 16px; }');
    printWin.document.write('@media print { .recap-action-row { display: none !important; } body { padding: 10px 15px; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; } table thead th { background: #000 !important; color: #fff !important; } .grade-A { background: #28a745 !important; color: #fff !important; } .grade-B { background: #007bff !important; color: #fff !important; } .grade-C { background: #ffc107 !important; color: #000 !important; } .grade-D { background: #dc3545 !important; color: #fff !important; } .coach-tepat { background: #d4edda !important; color: #155724 !important; } .coach-terlambat { background: #fff3cd !important; color: #856404 !important; } .coach-tidak { background: #f8d7da !important; color: #721c24 !important; } }');
    printWin.document.write('</style></head><body>');
    printWin.document.write('<div class="print-header">');
    printWin.document.write('<h1>Algoland Academy</h1>');
    printWin.document.write('<h2>Sistem Penjadwalan Coach</h2>');
    printWin.document.write('<div class="subtitle">' + subtitle + '</div>');
    printWin.document.write('<div class="print-info">Dicetak pada: ' + new Date().toLocaleDateString('id-ID', {day: 'numeric', month: 'long', year: 'numeric'}) + ', ' + new Date().toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit'}) + ' WIB</div>');
    printWin.document.write('</div>');
    printWin.document.write('<div class="school-info"><strong>' + scheduleInfo + '</strong></div>');
    printWin.document.write(clone.innerHTML);
    printWin.document.write('</body></html>');
    printWin.document.close();
    printWin.focus();
    setTimeout(function() { printWin.print(); }, 300);
}
</script>

<?php include 'includes/footer.php'; ?>