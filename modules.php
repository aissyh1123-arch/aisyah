<?php
/**
 * Halaman Rekapan Modul (Admin) / Modul Ajaran (Coach)
 * Algoland Academy - Sistem Penjadwalan Coach
 * 
 * Fitur:
 * - Admin: Input modul/materi yang akan diajarkan coach
 * - Admin & Coach: Lihat daftar modul dalam bentuk kartu
 * - Admin: Edit setiap modul
 * - Coach: Lihat modul yang ditugaskan (read-only)
 */
require_once 'includes/header.php';
$pageTitle = isAdmin() ? 'Rekapan Modul' : 'Modul Ajaran';
$currentPage = 'modules';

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
            case 'add_module':
                if (!isAdmin()) break;
                $scheduleId = (int)($_POST['schedule_id'] ?? 0);
                $moduleDate = $_POST['module_date'] ?? '';
                $materi = trim($_POST['materi'] ?? '');
                $level = $_POST['level'] ?? 'Beginner';
                $link = trim($_POST['link'] ?? '');
                $description = trim($_POST['description'] ?? '');

                if (!$scheduleId || empty($moduleDate) || empty($materi)) {
                    $msg = 'Jadwal, Tanggal, dan Materi wajib diisi!';
                    $msgType = 'danger';
                    break;
                }

                // Get coach_id from schedule
                $stmtSched = $db->prepare("SELECT coach_id FROM schedules WHERE id = ?");
                $stmtSched->execute([$scheduleId]);
                $schedRow = $stmtSched->fetch();
                $coachId = $schedRow ? $schedRow['coach_id'] : 0;

                // Check if module already exists for this schedule and date
                $stmtCheck = $db->prepare("SELECT id FROM modules WHERE schedule_id = ? AND module_date = ? LIMIT 1");
                $stmtCheck->execute([$scheduleId, $moduleDate]);
                $existing = $stmtCheck->fetch();

                if ($existing) {
                    // Update existing module
                    $stmtUp = $db->prepare("UPDATE modules SET materi = ?, level = ?, link = ?, description = ?, updated_at = NOW() WHERE id = ?");
                    $stmtUp->execute([$materi, $level, $link, $description, $existing['id']]);
                    $msg = 'Modul berhasil diperbarui!';
                } else {
                    // Insert new module
                    $stmt = $db->prepare("INSERT INTO modules (coach_id, schedule_id, module_date, materi, level, link, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$coachId, $scheduleId, $moduleDate, $materi, $level, $link, $description]);
                    $msg = 'Modul berhasil ditambahkan!';
                }
                $msgType = 'success';
                break;

            case 'update_module':
                if (!isAdmin()) break;
                $moduleId = (int)($_POST['module_id'] ?? 0);
                $materi = trim($_POST['materi'] ?? '');
                $level = $_POST['level'] ?? 'Beginner';
                $link = trim($_POST['link'] ?? '');
                $description = trim($_POST['description'] ?? '');

                if (!$moduleId || empty($materi)) {
                    $msg = 'Data tidak lengkap!';
                    $msgType = 'danger';
                    break;
                }

                $stmt = $db->prepare("UPDATE modules SET materi = ?, level = ?, link = ?, description = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$materi, $level, $link, $description, $moduleId]);
                $msg = 'Modul berhasil diperbarui!';
                $msgType = 'success';
                break;

            case 'delete_module':
                if (!isAdmin()) break;
                $moduleId = (int)($_POST['module_id'] ?? 0);
                if ($moduleId) {
                    $stmt = $db->prepare("DELETE FROM modules WHERE id = ?");
                    $stmt->execute([$moduleId]);
                    $msg = 'Modul berhasil dihapus!';
                    $msgType = 'success';
                }
                break;
        }
    } catch (PDOException $e) {
        $msg = 'Error: ' . $e->getMessage();
        $msgType = 'danger';
    }
}

// Get all schedules for dropdown (Admin sees all, Coach sees own)
$allSchedules = $db->query("
    SELECT sc.id, sc.day, sc.start_time, sc.end_time, sc.coach_id,
           s.name as school_name, cl.class_name, c.nickname as coach_name
    FROM schedules sc
    JOIN schools s ON sc.school_id = s.id
    JOIN classes cl ON sc.class_id = cl.id
    JOIN coaches c ON sc.coach_id = c.id
    WHERE sc.status = 'active'
    ORDER BY FIELD(sc.day, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), sc.start_time, c.nickname
")->fetchAll();

// Get all modules with schedule/coach info
if (isAdmin()) {
    $allModules = $db->query("
        SELECT m.*, c.nickname as coach_name, c.id as coach_id,
               s.name as school_name, cl.class_name,
               sc.day, sc.start_time, sc.end_time
        FROM modules m
        JOIN coaches c ON m.coach_id = c.id
        LEFT JOIN schedules sc ON m.schedule_id = sc.id
        LEFT JOIN schools s ON sc.school_id = s.id
        LEFT JOIN classes cl ON sc.class_id = cl.id
        ORDER BY m.module_date DESC, c.nickname
    ")->fetchAll();
} else {
    $coachId = getCoachId();
    $stmtMods = $db->prepare("
        SELECT m.*, c.nickname as coach_name, c.id as coach_id,
               s.name as school_name, cl.class_name,
               sc.day, sc.start_time, sc.end_time
        FROM modules m
        JOIN coaches c ON m.coach_id = c.id
        LEFT JOIN schedules sc ON m.schedule_id = sc.id
        LEFT JOIN schools s ON sc.school_id = s.id
        LEFT JOIN classes cl ON sc.class_id = cl.id
        WHERE m.coach_id = ?
        ORDER BY m.module_date DESC
    ");
    $stmtMods->execute([$coachId]);
    $allModules = $stmtMods->fetchAll();
}

// Get modules for card view (all modules, not filtered by date)
if (isAdmin()) {
    $cardModules = $db->query("
        SELECT m.*, c.nickname as coach_name,
               s.name as school_name, cl.class_name
        FROM modules m
        JOIN coaches c ON m.coach_id = c.id
        LEFT JOIN schedules sc ON m.schedule_id = sc.id
        LEFT JOIN schools s ON sc.school_id = s.id
        LEFT JOIN classes cl ON sc.class_id = cl.id
        ORDER BY m.level, m.materi
    ")->fetchAll();
} else {
    $coachId = getCoachId();
    $stmtCards = $db->prepare("
        SELECT m.*, c.nickname as coach_name,
               s.name as school_name, cl.class_name
        FROM modules m
        JOIN coaches c ON m.coach_id = c.id
        LEFT JOIN schedules sc ON m.schedule_id = sc.id
        LEFT JOIN schools s ON sc.school_id = s.id
        LEFT JOIN classes cl ON sc.class_id = cl.id
        WHERE m.coach_id = ?
        ORDER BY m.level, m.materi
    ");
    $stmtCards->execute([$coachId]);
    $cardModules = $stmtCards->fetchAll();
}

require_once 'includes/sidebar.php';
?>

<style>
.module-card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 20px;
    margin-top: 16px;
}
.module-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    padding: 24px 20px;
    text-align: center;
    transition: transform 0.2s, box-shadow 0.2s;
    position: relative;
    border: 1px solid #f0f0f0;
}
.module-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.12);
}
.module-card h4 {
    font-size: 15px;
    font-weight: 600;
    color: #333;
    margin-bottom: 8px;
    line-height: 1.4;
}
.module-card .module-level {
    display: inline-block;
    padding: 3px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
    margin-bottom: 10px;
}
.module-card .module-level.beginner {
    background: #e3f2fd;
    color: #1565c0;
}
.module-card .module-level.intermediate {
    background: #fff3e0;
    color: #e65100;
}
.module-card .module-level.advanced {
    background: #fce4ec;
    color: #c62828;
}
.module-card .module-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #d32f2f;
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    margin-top: 6px;
    transition: color 0.2s;
}
.module-card .module-link:hover {
    color: #b71c1c;
    text-decoration: underline;
}
.module-card .module-coach {
    font-size: 12px;
    color: #888;
    margin-top: 8px;
}
.module-card .module-desc {
    font-size: 12px;
    color: #666;
    margin-top: 6px;
    line-height: 1.4;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.module-card .module-edit-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(0,0,0,0.05);
    border: none;
    border-radius: 6px;
    padding: 6px 8px;
    cursor: pointer;
    color: #666;
    font-size: 13px;
    transition: all 0.2s;
}
.module-card .module-edit-btn:hover {
    background: var(--primary);
    color: white;
}
.module-card .module-delete-btn {
    position: absolute;
    top: 10px;
    right: 44px;
    background: rgba(0,0,0,0.05);
    border: none;
    border-radius: 6px;
    padding: 6px 8px;
    cursor: pointer;
    color: #666;
    font-size: 13px;
    transition: all 0.2s;
}
.module-card .module-delete-btn:hover {
    background: #d32f2f;
    color: white;
}
.rekap-modul-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.rekap-modul-table th, .rekap-modul-table td {
    border: 1px solid #ddd;
    padding: 8px 10px;
    text-align: center;
    vertical-align: middle;
}
.rekap-modul-table th {
    background: var(--primary);
    color: white;
    font-weight: 600;
    font-size: 12px;
    white-space: nowrap;
}
.rekap-modul-table tbody tr:nth-child(even) {
    background: #f8f9fa;
}
.rekap-modul-table tbody tr:hover {
    background: #e8f4fd;
}
/* Modal styles */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0,0,0,0.5);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}
.modal-overlay.active {
    display: flex;
}
.modal-box {
    background: white;
    border-radius: 12px;
    padding: 28px;
    width: 90%;
    max-width: 520px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
}
.modal-box h3 {
    margin-bottom: 20px;
    font-size: 18px;
    color: #333;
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
            <?php if (isAdmin()): ?>
            <button class="tab-btn active" data-tab="tab-rekapan-modul">📝 Rekapan Modul</button>
            <?php else: ?>
            <button class="tab-btn active" data-tab="tab-rekapan-modul">📋 Modul Ajaran</button>
            <?php endif; ?>
            <button class="tab-btn" data-tab="tab-daftar-modul">📚 Daftar Modul</button>
        </div>

        <!-- Tab 1: Rekapan Modul (Admin) / Modul Ajaran (Coach) -->
        <div class="tab-content active" id="tab-rekapan-modul">
            <?php if (isAdmin()): ?>
            <!-- Admin: Input Form -->
            <div class="card mt-2">
                <div class="card-header">
                    <h3>📝 Input Modul / Materi Ajaran</h3>
                </div>
                <div class="card-body">
                    <p style="margin-bottom:16px;color:var(--text-secondary);font-size:13px;">
                        Tentukan materi/modul yang akan diajarkan oleh coach. Data akan muncul di "Jadwal Hari Ini" coach yang bersangkutan.
                    </p>
                    <form method="POST" id="moduleInputForm">
                        <input type="hidden" name="action" value="add_module">

                        <div class="form-row">
                            <div class="form-group">
                                <label>Jadwal Coach *</label>
                                <select name="schedule_id" required>
                                    <option value="">-- Pilih Jadwal Coach --</option>
                                    <?php foreach ($allSchedules as $sc): ?>
                                    <option value="<?= $sc['id'] ?>">
                                        <?= sanitize($sc['coach_name']) ?> | <?= $sc['day'] ?> | <?= sanitize($sc['school_name']) ?> - <?= sanitize($sc['class_name']) ?> (<?= formatTime($sc['start_time']) ?>-<?= formatTime($sc['end_time']) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Tanggal *</label>
                                <input type="date" name="module_date" required value="<?= date('Y-m-d', strtotime('+1 day')) ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Materi Yang Akan Diajarkan *</label>
                                <input type="text" name="materi" placeholder="Contoh: Scratch - Pengenalan Programming" required style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:6px;font-size:13px;">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>Level</label>
                                <select name="level">
                                    <option value="Beginner">Beginner</option>
                                    <option value="Intermediate">Intermediate</option>
                                    <option value="Advanced">Advanced</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Link Modul <small style="color:#999;">(YouTube, dll)</small></label>
                                <input type="url" name="link" placeholder="https://www.youtube.com/watch?v=..." style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:6px;font-size:13px;">
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Deskripsi <small style="color:#999;">(Opsional)</small></label>
                            <textarea name="description" rows="2" placeholder="Deskripsi singkat materi..." style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:6px;font-size:13px;resize:vertical;"></textarea>
                        </div>

                        <div class="mt-2">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Modul</button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <!-- Tabel Rekapan Modul (Admin & Coach) -->
            <div class="card mt-3">
                <div class="card-header">
                    <h3><i class="fas fa-table" style="color:var(--primary);margin-right:8px;"></i> <?= isAdmin() ? 'Rekapan Modul Coach' : 'Modul Ajaran Saya' ?></h3>
                </div>
                <div class="card-body">
                    <?php if (empty($allModules)): ?>
                    <div class="empty-state" style="padding:30px;">
                        <i class="fas fa-book-open" style="font-size:32px;"></i>
                        <h4>Belum ada modul yang ditambahkan</h4>
                        <p><?= isAdmin() ? 'Silakan input modul untuk coach.' : 'Admin belum menambahkan modul untuk Anda.' ?></p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="rekap-modul-table">
                            <thead>
                                <tr>
                                    <th style="min-width:40px;">No</th>
                                    <th style="min-width:100px;">Tanggal</th>
                                    <?php if (isAdmin()): ?>
                                    <th style="min-width:100px;">Coach</th>
                                    <?php endif; ?>
                                    <th style="min-width:120px;text-align:left;">Sekolah</th>
                                    <th style="min-width:120px;text-align:left;">Kelas</th>
                                    <th style="min-width:150px;text-align:left;">Materi</th>
                                    <th style="min-width:90px;">Level</th>
                                    <th style="min-width:80px;">Link</th>
                                    <?php if (isAdmin()): ?>
                                    <th style="min-width:80px;">Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($allModules as $idx => $mod): ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td><?= date('d/m/Y', strtotime($mod['module_date'])) ?></td>
                                    <?php if (isAdmin()): ?>
                                    <td><?= sanitize($mod['coach_name']) ?></td>
                                    <?php endif; ?>
                                    <td style="text-align:left;"><?= sanitize($mod['school_name'] ?? '-') ?></td>
                                    <td style="text-align:left;"><?= sanitize($mod['class_name'] ?? '-') ?></td>
                                    <td style="text-align:left;"><?= sanitize($mod['materi']) ?></td>
                                    <td>
                                        <?php
                                        $levelClass = 'badge-success';
                                        if ($mod['level'] === 'Intermediate') $levelClass = 'badge-warning';
                                        if ($mod['level'] === 'Advanced') $levelClass = 'badge-danger';
                                        ?>
                                        <span class="badge <?= $levelClass ?>"><?= $mod['level'] ?></span>
                                    </td>
                                    <td>
                                        <?php if (!empty($mod['link'])): ?>
                                        <a href="<?= sanitize($mod['link']) ?>" target="_blank" style="color:#d32f2f;font-size:13px;" title="Buka Link">
                                            <i class="fab fa-youtube"></i> Link
                                        </a>
                                        <?php else: ?>
                                        <span style="color:#999;">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if (isAdmin()): ?>
                                    <td>
                                        <button onclick="openEditModal(<?= $mod['id'] ?>, '<?= htmlspecialchars($mod['materi'], ENT_QUOTES) ?>', '<?= $mod['level'] ?>', '<?= htmlspecialchars($mod['link'] ?? '', ENT_QUOTES) ?>', '<?= htmlspecialchars($mod['description'] ?? '', ENT_QUOTES) ?>')" style="background:none;border:none;color:var(--primary);cursor:pointer;font-size:14px;" title="Edit"><i class="fas fa-edit"></i></button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Yakin ingin menghapus modul ini?');">
                                            <input type="hidden" name="action" value="delete_module">
                                            <input type="hidden" name="module_id" value="<?= $mod['id'] ?>">
                                            <button type="submit" style="background:none;border:none;color:#d32f2f;cursor:pointer;font-size:14px;" title="Hapus"><i class="fas fa-trash-alt"></i></button>
                                        </form>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tab 2: Daftar Modul (Card Grid) -->
        <div class="tab-content" id="tab-daftar-modul">
            <div class="card mt-2">
                <div class="card-header">
                    <h3><i class="fas fa-th-large" style="color:var(--primary);margin-right:8px;"></i> Modul Ajaran</h3>
                </div>
                <div class="card-body">
                    <?php if (empty($cardModules)): ?>
                    <div class="empty-state" style="padding:30px;">
                        <i class="fas fa-book-open" style="font-size:32px;"></i>
                        <h4>Belum ada modul</h4>
                        <p><?= isAdmin() ? 'Silakan tambahkan modul melalui tab Rekapan Modul.' : 'Admin belum menambahkan modul untuk Anda.' ?></p>
                    </div>
                    <?php else: ?>
                    <div class="school-grid">
                        <?php foreach ($cardModules as $mod): ?>
                        <div class="school-card" style="border-left-color:var(--secondary);position:relative;">
                            <?php if (isAdmin()): ?>
                            <div style="position:absolute;top:8px;right:8px;display:flex;gap:4px;">
                                <button onclick="openEditModal(<?= $mod['id'] ?>, '<?= htmlspecialchars($mod['materi'], ENT_QUOTES) ?>', '<?= $mod['level'] ?>', '<?= htmlspecialchars($mod['link'] ?? '', ENT_QUOTES) ?>', '<?= htmlspecialchars($mod['description'] ?? '', ENT_QUOTES) ?>')" style="background:none;border:none;color:var(--primary);cursor:pointer;font-size:13px;" title="Edit"><i class="fas fa-edit"></i></button>
                                <button onclick="deleteModuleCard(<?= $mod['id'] ?>)" style="background:none;border:none;color:#d32f2f;cursor:pointer;font-size:13px;" title="Hapus"><i class="fas fa-trash-alt"></i></button>
                            </div>
                            <?php endif; ?>
                            <div class="d-flex justify-between align-center mb-1">
                                <span class="badge badge-info"><?= formatDate($mod['module_date']) ?></span>
                                <span class="badge <?= $mod['level'] === 'Beginner' ? 'badge-success' : ($mod['level'] === 'Intermediate' ? 'badge-warning' : 'badge-danger') ?>"><?= $mod['level'] ?></span>
                            </div>
                            <h4><?= sanitize($mod['materi']) ?></h4>
                            <div class="school-info">
                                <?php if (isAdmin()): ?>
                                <div><i class="fas fa-user"></i> <?= sanitize($mod['coach_name']) ?></div>
                                <?php endif; ?>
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
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModuleModal">
    <div class="modal-box">
        <h3><i class="fas fa-edit" style="color:var(--primary);margin-right:8px;"></i> Edit Modul</h3>
        <form method="POST" id="editModuleForm">
            <input type="hidden" name="action" value="update_module">
            <input type="hidden" name="module_id" id="edit_module_id">

            <div class="form-group">
                <label>Materi *</label>
                <input type="text" name="materi" id="edit_materi" required style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:6px;font-size:13px;">
            </div>

            <div class="form-group">
                <label>Level</label>
                <select name="level" id="edit_level">
                    <option value="Beginner">Beginner</option>
                    <option value="Intermediate">Intermediate</option>
                    <option value="Advanced">Advanced</option>
                </select>
            </div>

            <div class="form-group">
                <label>Link Modul</label>
                <input type="url" name="link" id="edit_link" placeholder="https://www.youtube.com/watch?v=..." style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:6px;font-size:13px;">
            </div>

            <div class="form-group">
                <label>Deskripsi</label>
                <textarea name="description" id="edit_description" rows="3" style="width:100%;padding:10px 12px;border:1px solid #ddd;border-radius:6px;font-size:13px;resize:vertical;"></textarea>
            </div>

            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:16px;">
                <button type="button" onclick="closeEditModal()" style="background:#f0f0f0;color:#555;border:1px solid #ddd;padding:8px 20px;border-radius:6px;cursor:pointer;font-size:13px;">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Form (hidden, for card delete) -->
<form method="POST" id="deleteModuleForm" style="display:none;">
    <input type="hidden" name="action" value="delete_module">
    <input type="hidden" name="module_id" id="delete_module_id">
</form>

<script>
function openEditModal(id, materi, level, link, description) {
    document.getElementById('edit_module_id').value = id;
    document.getElementById('edit_materi').value = materi;
    document.getElementById('edit_level').value = level;
    document.getElementById('edit_link').value = link;
    document.getElementById('edit_description').value = description;
    document.getElementById('editModuleModal').classList.add('active');
}

function closeEditModal() {
    document.getElementById('editModuleModal').classList.remove('active');
}

function deleteModuleCard(id) {
    if (confirm('Yakin ingin menghapus modul ini?')) {
        document.getElementById('delete_module_id').value = id;
        document.getElementById('deleteModuleForm').submit();
    }
}

// Close modal on overlay click
document.getElementById('editModuleModal').addEventListener('click', function(e) {
    if (e.target === this) closeEditModal();
});
</script>

<?php require_once 'includes/footer.php'; ?>