<?php
$pageTitle = 'Admin Panel';
require_once 'includes/header.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect('dashboard.php');
}

$db = getDB();
$msg = '';
$msgType = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        switch ($action) {
            case 'add_coach':
                $uniqueCode = strtoupper(trim($_POST['unique_code'] ?? ''));
                // Validasi kode unik tidak kosong
                if (empty($uniqueCode)) {
                    $msg = 'Kode unik harus diisi!';
                    $msgType = 'danger';
                    break;
                }
                // Cek duplikasi kode unik
                $stmtCheck = $db->prepare("SELECT id FROM coaches WHERE unique_code = ? AND status = 'active'");
                $stmtCheck->execute([$uniqueCode]);
                if ($stmtCheck->fetch()) {
                    $msg = 'Kode unik "' . sanitize($uniqueCode) . '" sudah digunakan oleh coach lain!';
                    $msgType = 'danger';
                    break;
                }
                $stmt = $db->prepare("INSERT INTO coaches (name, nickname, phone, email, address, unique_code) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    trim($_POST['name']),
                    trim($_POST['nickname']),
                    trim($_POST['phone'] ?? ''),
                    trim($_POST['email'] ?? ''),
                    trim($_POST['address'] ?? ''),
                    $uniqueCode
                ]);
                $newCoachId = (int)$db->lastInsertId();
                // Buat akun user otomatis untuk coach baru
                $stmtUser = $db->prepare("INSERT INTO users (username, password, full_name, role, coach_id) VALUES (?, MD5('Algo@coach!'), ?, 'coach', ?)");
                $stmtUser->execute([$uniqueCode, trim($_POST['nickname']), $newCoachId]);
                $msg = 'Coach berhasil ditambahkan! Kode login: ' . sanitize($uniqueCode) . ' / Algo@coach!';
                $msgType = 'success';
                break;

            case 'edit_coach':
                $uniqueCode = strtoupper(trim($_POST['unique_code'] ?? ''));
                $coachId = (int)$_POST['coach_id'];
                if (empty($uniqueCode)) {
                    $msg = 'Kode unik harus diisi!';
                    $msgType = 'danger';
                    break;
                }
                // Cek duplikasi kode unik (kecuali coach ini sendiri)
                $stmtCheck = $db->prepare("SELECT id FROM coaches WHERE unique_code = ? AND id != ? AND status = 'active'");
                $stmtCheck->execute([$uniqueCode, $coachId]);
                if ($stmtCheck->fetch()) {
                    $msg = 'Kode unik "' . sanitize($uniqueCode) . '" sudah digunakan oleh coach lain!';
                    $msgType = 'danger';
                    break;
                }
                // Ambil kode unik lama untuk update user account
                $stmtOld = $db->prepare("SELECT unique_code FROM coaches WHERE id = ?");
                $stmtOld->execute([$coachId]);
                $oldCoach = $stmtOld->fetch();
                $oldCode = $oldCoach ? $oldCoach['unique_code'] : '';
                
                $stmt = $db->prepare("UPDATE coaches SET name=?, nickname=?, phone=?, email=?, address=?, unique_code=? WHERE id=?");
                $stmt->execute([
                    trim($_POST['name']),
                    trim($_POST['nickname']),
                    trim($_POST['phone'] ?? ''),
                    trim($_POST['email'] ?? ''),
                    trim($_POST['address'] ?? ''),
                    $uniqueCode,
                    $coachId
                ]);
                // Update username di tabel users jika kode unik berubah
                if ($oldCode && $oldCode !== $uniqueCode) {
                    $stmtUpdateUser = $db->prepare("UPDATE users SET username = ?, full_name = ? WHERE coach_id = ? AND role = 'coach'");
                    $stmtUpdateUser->execute([$uniqueCode, trim($_POST['nickname']), $coachId]);
                } else {
                    // Update full_name saja
                    $stmtUpdateUser = $db->prepare("UPDATE users SET full_name = ? WHERE coach_id = ? AND role = 'coach'");
                    $stmtUpdateUser->execute([trim($_POST['nickname']), $coachId]);
                }
                $msg = 'Data coach berhasil diperbarui!';
                $msgType = 'success';
                break;

            case 'delete_coach':
                $delCoachId = (int)$_POST['coach_id'];
                $stmt = $db->prepare("UPDATE coaches SET status='inactive' WHERE id=?");
                $stmt->execute([$delCoachId]);
                // Nonaktifkan juga akun user coach
                $stmtDelUser = $db->prepare("UPDATE users SET is_active = 0 WHERE coach_id = ? AND role = 'coach'");
                $stmtDelUser->execute([$delCoachId]);
                $msg = 'Coach berhasil dihapus!';
                $msgType = 'success';
                break;

            case 'add_schedule':
                $classId = null;
                $schoolId = (int)$_POST['school_id'];
                $newClassName = trim($_POST['new_class_name'] ?? '');
                
                if (!empty($newClassName)) {
                    // Admin menginput kelas baru yang belum terdaftar
                    $stmtClass = $db->prepare("INSERT INTO classes (school_id, class_name, level, student_count) VALUES (?, ?, 'Beginner', 0)");
                    $stmtClass->execute([$schoolId, $newClassName]);
                    $classId = (int)$db->lastInsertId();
                } else {
                    $classId = (int)$_POST['class_id'];
                }
                
                $stmt = $db->prepare("INSERT INTO schedules (coach_id, school_id, class_id, day, start_time, end_time) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    (int)$_POST['coach_id'],
                    $schoolId,
                    $classId,
                    $_POST['day'],
                    $_POST['start_time'],
                    $_POST['end_time']
                ]);
                $msg = 'Jadwal berhasil ditambahkan!' . (!empty($newClassName) ? ' Kelas baru "' . sanitize($newClassName) . '" juga telah dibuat.' : '');
                $msgType = 'success';
                break;

            case 'edit_schedule':
                $stmt = $db->prepare("UPDATE schedules SET coach_id=?, school_id=?, class_id=?, day=?, start_time=?, end_time=? WHERE id=?");
                $stmt->execute([
                    (int)$_POST['coach_id'],
                    (int)$_POST['school_id'],
                    (int)$_POST['class_id'],
                    $_POST['day'],
                    $_POST['start_time'],
                    $_POST['end_time'],
                    (int)$_POST['schedule_id']
                ]);
                $msg = 'Jadwal berhasil diperbarui!';
                $msgType = 'success';
                break;

            case 'delete_schedule':
                $stmt = $db->prepare("UPDATE schedules SET status='inactive' WHERE id=?");
                $stmt->execute([(int)$_POST['schedule_id']]);
                $msg = 'Jadwal berhasil dihapus!';
                $msgType = 'success';
                break;

            case 'add_school':
                $stmt = $db->prepare("INSERT INTO schools (name, address, phone, contact_person) VALUES (?, ?, ?, ?)");
                $stmt->execute([
                    trim($_POST['school_name']),
                    trim($_POST['school_address'] ?? ''),
                    trim($_POST['school_phone'] ?? ''),
                    trim($_POST['school_wali'] ?? '')
                ]);
                $msg = 'Sekolah mitra berhasil ditambahkan!';
                $msgType = 'success';
                break;

            case 'edit_school':
                $stmt = $db->prepare("UPDATE schools SET name=?, address=?, phone=?, contact_person=? WHERE id=?");
                $stmt->execute([
                    trim($_POST['school_name']),
                    trim($_POST['school_address'] ?? ''),
                    trim($_POST['school_phone'] ?? ''),
                    trim($_POST['school_wali'] ?? ''),
                    (int)$_POST['school_id']
                ]);
                $msg = 'Data sekolah mitra berhasil diperbarui!';
                $msgType = 'success';
                break;

            case 'delete_school':
                $stmt = $db->prepare("UPDATE schools SET status='inactive' WHERE id=?");
                $stmt->execute([(int)$_POST['school_id']]);
                $msg = 'Sekolah mitra berhasil dihapus!';
                $msgType = 'success';
                break;
        }
    } catch (PDOException $e) {
        $msg = 'Error: ' . $e->getMessage();
        $msgType = 'danger';
    }
}

// Fetch data
$coaches = $db->query("SELECT * FROM coaches WHERE status='active' ORDER BY name")->fetchAll();
$schoolsList = $db->query("SELECT * FROM schools WHERE status='active' ORDER BY name")->fetchAll();
$classesList = $db->query("
    SELECT cl.*, s.name as school_name
    FROM classes cl
    JOIN schools s ON cl.school_id = s.id
    WHERE s.status = 'active'
    ORDER BY s.name, cl.class_name
")->fetchAll();

$schedules = $db->query("
    SELECT sc.*, c.nickname as coach_name, s.name as school_name, cl.class_name
    FROM schedules sc
    JOIN coaches c ON sc.coach_id = c.id
    JOIN schools s ON sc.school_id = s.id
    JOIN classes cl ON sc.class_id = cl.id
    WHERE sc.status = 'active'
    ORDER BY FIELD(sc.day, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), sc.start_time
")->fetchAll();

// Hitung jumlah kelas dan siswa per sekolah untuk tabel manajemen mitra
$schoolStats = [];
$stmtStats = $db->query("
    SELECT s.id,
        COUNT(DISTINCT cl.id) as total_classes,
        COUNT(DISTINCT st.id) as total_students
    FROM schools s
    LEFT JOIN classes cl ON cl.school_id = s.id
    LEFT JOIN students st ON st.class_id = cl.id
    WHERE s.status = 'active'
    GROUP BY s.id
");
foreach ($stmtStats->fetchAll() as $stat) {
    $schoolStats[$stat['id']] = $stat;
}

require_once 'includes/sidebar.php';
?>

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
            <button class="tab-btn active" data-tab="tab-coaches">👨‍🏫 Kelola Coach</button>
            <button class="tab-btn" data-tab="tab-schedules">📅 Kelola Jadwal</button>
            <button class="tab-btn" data-tab="tab-mitra">🏫 Manajemen Mitra</button>
            <button class="tab-btn" data-tab="tab-recommend">💡 Rekomendasi</button>
        </div>

        <!-- Tab: Coaches -->
        <div class="tab-content active" id="tab-coaches">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>Daftar Coach</h3>
                    <button class="btn btn-secondary btn-sm" data-modal="modalAddCoach"><i class="fas fa-plus"></i> Tambah Coach</button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama</th>
                                    <th>Nickname</th>
                                    <th>Kode Unik</th>
                                    <th>Telepon</th>
                                    <th>Email</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($coaches as $c): ?>
                                <tr>
                                    <td><strong><?= sanitize($c['name']) ?></strong></td>
                                    <td><?= sanitize($c['nickname']) ?></td>
                                    <td><code style="background:#e3f2fd;padding:2px 8px;border-radius:4px;font-size:12px;color:#0D47A1;font-weight:600;"><?= sanitize($c['unique_code'] ?: '-') ?></code></td>
                                    <td><?= sanitize($c['phone'] ?: '-') ?></td>
                                    <td><?= sanitize($c['email'] ?: '-') ?></td>
                                    <td>
                                        <button class="btn btn-primary btn-sm" onclick='editCoach(<?= json_encode($c) ?>)'><i class="fas fa-edit"></i></button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirmDelete('Hapus coach ini?')">
                                            <input type="hidden" name="action" value="delete_coach">
                                            <input type="hidden" name="coach_id" value="<?= $c['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Schedules -->
        <div class="tab-content" id="tab-schedules">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>Daftar Jadwal</h3>
                    <button class="btn btn-secondary btn-sm" data-modal="modalAddSchedule"><i class="fas fa-plus"></i> Tambah Jadwal</button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Hari</th>
                                    <th>Jam</th>
                                    <th>Coach</th>
                                    <th>Sekolah</th>
                                    <th>Kelas</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($schedules as $sc): ?>
                                <tr>
                                    <td><span class="badge badge-info"><?= $sc['day'] ?></span></td>
                                    <td><?= formatTime($sc['start_time']) ?> - <?= formatTime($sc['end_time']) ?></td>
                                    <td><strong><?= sanitize($sc['coach_name']) ?></strong></td>
                                    <td><?= sanitize($sc['school_name']) ?></td>
                                    <td><?= sanitize($sc['class_name']) ?></td>
                                    <td>
                                        <button class="btn btn-primary btn-sm" onclick='editSchedule(<?= json_encode($sc) ?>)'><i class="fas fa-edit"></i></button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirmDelete('Hapus jadwal ini?')">
                                            <input type="hidden" name="action" value="delete_schedule">
                                            <input type="hidden" name="schedule_id" value="<?= $sc['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tab: Manajemen Mitra -->
        <div class="tab-content" id="tab-mitra">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>🏫 Manajemen Sekolah Mitra</h3>
                    <button class="btn btn-secondary btn-sm" data-modal="modalAddSchool"><i class="fas fa-plus"></i> Tambah Sekolah Mitra</button>
                </div>
                <div class="card-body">
                    <div class="alert alert-info" style="margin-bottom:16px;">
                        <i class="fas fa-info-circle"></i>
                        <strong>Manajemen Mitra:</strong> Kelola data sekolah mitra yang bekerja sama dalam program coaching. Anda dapat menambah, mengubah, dan menghapus data sekolah mitra.
                    </div>

                    <?php if (empty($schoolsList)): ?>
                    <div class="empty-state" style="padding:40px 20px;">
                        <i class="fas fa-school" style="font-size:48px; color:#94a3b8; margin-bottom:12px;"></i>
                        <h4 style="color:#475569; margin-bottom:8px;">Belum Ada Sekolah Mitra</h4>
                        <p style="color:#94a3b8; font-size:14px;">Klik tombol "Tambah Sekolah Mitra" untuk menambahkan data sekolah mitra baru.</p>
                    </div>
                    <?php else: ?>
                    <div style="margin-bottom:14px; padding:10px 16px; background:linear-gradient(135deg, #667eea11, #764ba211); border-left:4px solid var(--primary); border-radius:4px;">
                        <span style="font-size:14px; color:#475569;">
                            Total <strong><?= count($schoolsList) ?></strong> sekolah mitra terdaftar dalam sistem
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Sekolah</th>
                                    <th>Alamat</th>
                                    <th>Telepon</th>
                                    <th>Wali Kelas</th>
                                    <th>Jumlah Kelas</th>
                                    <th>Jumlah Siswa</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($schoolsList as $idx => $s): ?>
                                <?php
                                    $stats = $schoolStats[$s['id']] ?? ['total_classes' => 0, 'total_students' => 0];
                                ?>
                                <tr>
                                    <td><?= $idx + 1 ?></td>
                                    <td><strong><?= sanitize($s['name']) ?></strong></td>
                                    <td><?= sanitize($s['address'] ?: '-') ?></td>
                                    <td><?= sanitize($s['phone'] ?: '-') ?></td>
                                    <td><?= sanitize($s['contact_person'] ?: '-') ?></td>
                                    <td><span class="badge badge-info"><?= $stats['total_classes'] ?></span></td>
                                    <td><span class="badge badge-success"><?= $stats['total_students'] ?></span></td>
                                    <td>
                                        <button class="btn btn-primary btn-sm" onclick='editSchool(<?= json_encode($s) ?>)'><i class="fas fa-edit"></i></button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirmDelete('Hapus sekolah mitra ini? Data kelas dan siswa terkait tidak akan terhapus.')">
                                            <input type="hidden" name="action" value="delete_school">
                                            <input type="hidden" name="school_id" value="<?= $s['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                                        </form>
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

        <!-- Tab: Recommendation -->
        <div class="tab-content" id="tab-recommend">
            <div class="card mt-2">
                <div class="card-header">
                    <h3>💡 Rekomendasi Jadwal</h3>
                </div>
                <div class="card-body">
                    <p style="margin-bottom:16px;color:var(--text-secondary);">Pilih coach untuk melihat waktu kosong dan rekomendasi jadwal.</p>
                    <div class="form-group" style="max-width:300px;">
                        <label>Pilih Coach</label>
                        <select id="recommendCoach" onchange="loadRecommendation(this.value)">
                            <option value="">-- Pilih Coach --</option>
                            <?php foreach ($coaches as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= sanitize($c['nickname']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div id="recommendResult"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add Coach -->
<div class="modal-overlay" id="modalAddCoach">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Coach Baru</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_coach">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="name" required placeholder="Contoh: Ahmad Fauzi">
                    </div>
                    <div class="form-group">
                        <label>Nickname *</label>
                        <input type="text" name="nickname" required placeholder="Contoh: Kak Ahmad">
                    </div>
                </div>
                <div class="form-group">
                    <label>Kode Unik (untuk Login Coach) *</label>
                    <input type="text" name="unique_code" required placeholder="Contoh: COACH-AHMAD" style="text-transform:uppercase;">
                    <small style="color:var(--text-secondary);font-size:11px;margin-top:4px;display:block;">
                        <i class="fas fa-info-circle"></i> Kode ini akan digunakan coach untuk login. Password default: Algo@coach!
                    </small>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Telepon</label>
                        <input type="text" name="phone" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="email@example.com">
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="address" rows="2" placeholder="Alamat lengkap"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-cancel">Batal</button>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Coach -->
<div class="modal-overlay" id="modalEditCoach">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Coach</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit_coach">
            <input type="hidden" name="coach_id" id="editCoachId">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="name" id="editCoachName" required>
                    </div>
                    <div class="form-group">
                        <label>Nickname *</label>
                        <input type="text" name="nickname" id="editCoachNickname" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Kode Unik (untuk Login Coach) *</label>
                    <input type="text" name="unique_code" id="editCoachUniqueCode" required style="text-transform:uppercase;">
                    <small style="color:var(--text-secondary);font-size:11px;margin-top:4px;display:block;">
                        <i class="fas fa-info-circle"></i> Mengubah kode unik akan mengubah username login coach ini.
                    </small>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Telepon</label>
                        <input type="text" name="phone" id="editCoachPhone">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" id="editCoachEmail">
                    </div>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="address" id="editCoachAddress" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-cancel">Batal</button>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add Schedule -->
<div class="modal-overlay" id="modalAddSchedule">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Jadwal Baru</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_schedule">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Coach *</label>
                        <select name="coach_id" required>
                            <option value="">-- Pilih Coach --</option>
                            <?php foreach ($coaches as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= sanitize($c['nickname']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Hari *</label>
                        <select name="day" required>
                            <option value="">-- Pilih Hari --</option>
                            <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $d): ?>
                            <option value="<?= $d ?>"><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Sekolah *</label>
                        <select name="school_id" required onchange="filterClasses(this.value, 'addSchedClass')">
                            <option value="">-- Pilih Sekolah --</option>
                            <?php foreach ($schoolsList as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= sanitize($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Kelas *</label>
                        <select name="class_id" id="addSchedClass" required>
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($classesList as $cl): ?>
                            <option value="<?= $cl['id'] ?>" data-school="<?= $cl['school_id'] ?>"><?= sanitize($cl['school_name'] . ' - ' . $cl['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="new_class_name" id="addSchedNewClass" placeholder="Ketik nama kelas baru" style="display:none; margin-top:6px;">
                        <div style="margin-top:6px;">
                            <label style="font-size:12px; color:var(--text-secondary); cursor:pointer; display:inline-flex; align-items:center; gap:4px;">
                                <input type="checkbox" id="toggleNewClass" onchange="toggleNewClassInput(this)" style="width:auto; margin:0;">
                                Kelas tidak ada dalam daftar? Input kelas baru
                            </label>
                        </div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Jam Mulai *</label>
                        <input type="time" name="start_time" required>
                    </div>
                    <div class="form-group">
                        <label>Jam Selesai *</label>
                        <input type="time" name="end_time" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-cancel">Batal</button>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Schedule -->
<div class="modal-overlay" id="modalEditSchedule">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Jadwal</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit_schedule">
            <input type="hidden" name="schedule_id" id="editSchedId">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Coach *</label>
                        <select name="coach_id" id="editSchedCoach" required>
                            <?php foreach ($coaches as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= sanitize($c['nickname']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Hari *</label>
                        <select name="day" id="editSchedDay" required>
                            <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'] as $d): ?>
                            <option value="<?= $d ?>"><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Sekolah *</label>
                        <select name="school_id" id="editSchedSchool" required onchange="filterClasses(this.value, 'editSchedClass')">
                            <?php foreach ($schoolsList as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= sanitize($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Kelas *</label>
                        <select name="class_id" id="editSchedClass" required>
                            <?php foreach ($classesList as $cl): ?>
                            <option value="<?= $cl['id'] ?>" data-school="<?= $cl['school_id'] ?>"><?= sanitize($cl['school_name'] . ' - ' . $cl['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Jam Mulai *</label>
                        <input type="time" name="start_time" id="editSchedStart" required>
                    </div>
                    <div class="form-group">
                        <label>Jam Selesai *</label>
                        <input type="time" name="end_time" id="editSchedEnd" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-cancel">Batal</button>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add School -->
<div class="modal-overlay" id="modalAddSchool">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Sekolah Mitra Baru</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_school">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Sekolah *</label>
                    <input type="text" name="school_name" required placeholder="Contoh: SDN 01 Cempaka Putih">
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="school_address" rows="2" placeholder="Alamat lengkap sekolah"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Telepon</label>
                        <input type="text" name="school_phone" placeholder="021-xxxxxxxx">
                    </div>
                    <div class="form-group">
                        <label>Wali Kelas</label>
                        <input type="text" name="school_wali" placeholder="Nama Wali Penanggung Jawab">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-cancel">Batal</button>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit School -->
<div class="modal-overlay" id="modalEditSchool">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Sekolah Mitra</h3>
            <button class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit_school">
            <input type="hidden" name="school_id" id="editSchoolId">
            <div class="modal-body">
                <div class="form-group">
                    <label>Nama Sekolah *</label>
                    <input type="text" name="school_name" id="editSchoolName" required>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="school_address" id="editSchoolAddress" rows="2"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Telepon</label>
                        <input type="text" name="school_phone" id="editSchoolPhone">
                    </div>
                    <div class="form-group">
                        <label>Wali Kelas</label>
                        <input type="text" name="school_wali" id="editSchoolWali">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline modal-cancel">Batal</button>
                <button type="submit" class="btn btn-secondary"><i class="fas fa-save"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = '
<script>
function editCoach(c) {
    document.getElementById("editCoachId").value = c.id;
    document.getElementById("editCoachName").value = c.name;
    document.getElementById("editCoachNickname").value = c.nickname;
    document.getElementById("editCoachUniqueCode").value = c.unique_code || "";
    document.getElementById("editCoachPhone").value = c.phone || "";
    document.getElementById("editCoachEmail").value = c.email || "";
    document.getElementById("editCoachAddress").value = c.address || "";
    openModal("modalEditCoach");
}

function editSchedule(sc) {
    document.getElementById("editSchedId").value = sc.id;
    document.getElementById("editSchedCoach").value = sc.coach_id;
    document.getElementById("editSchedDay").value = sc.day;
    document.getElementById("editSchedSchool").value = sc.school_id;
    document.getElementById("editSchedStart").value = sc.start_time;
    document.getElementById("editSchedEnd").value = sc.end_time;
    filterClasses(sc.school_id, "editSchedClass");
    setTimeout(function() {
        document.getElementById("editSchedClass").value = sc.class_id;
    }, 100);
    openModal("modalEditSchedule");
}

function editSchool(s) {
    document.getElementById("editSchoolId").value = s.id;
    document.getElementById("editSchoolName").value = s.name;
    document.getElementById("editSchoolAddress").value = s.address || "";
    document.getElementById("editSchoolPhone").value = s.phone || "";
    document.getElementById("editSchoolWali").value = s.email || "";
    openModal("modalEditSchool");
}

function filterClasses(schoolId, selectId) {
    var sel = document.getElementById(selectId);
    var opts = sel.querySelectorAll("option[data-school]");
    opts.forEach(function(opt) {
        opt.style.display = (opt.dataset.school == schoolId || !schoolId) ? "" : "none";
    });
}

function toggleNewClassInput(checkbox) {
    var selectEl = document.getElementById("addSchedClass");
    var inputEl = document.getElementById("addSchedNewClass");
    if (checkbox.checked) {
        // Mode input kelas baru: sembunyikan dropdown, tampilkan text input
        selectEl.style.display = "none";
        selectEl.removeAttribute("required");
        selectEl.value = "";
        inputEl.style.display = "";
        inputEl.setAttribute("required", "required");
        inputEl.focus();
    } else {
        // Mode pilih dari dropdown: tampilkan dropdown, sembunyikan text input
        selectEl.style.display = "";
        selectEl.setAttribute("required", "required");
        inputEl.style.display = "none";
        inputEl.removeAttribute("required");
        inputEl.value = "";
    }
}

function loadRecommendation(coachId) {
    var div = document.getElementById("recommendResult");
    if (!coachId) { div.innerHTML = ""; return; }
    div.innerHTML = "<div class=\"spinner\"></div>";
    fetch("api.php?action=recommend_schedule&coach_id=" + coachId)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.error) { div.innerHTML = "<div class=\"alert alert-danger\">" + data.error + "</div>"; return; }
            var html = "<div class=\"mt-2\">";
            html += "<h4 style=\"margin-bottom:12px;\">Jadwal Saat Ini:</h4>";
            if (data.current.length === 0) {
                html += "<p style=\"color:var(--text-secondary);\">Belum ada jadwal.</p>";
            } else {
                html += "<div class=\"table-responsive\"><table><thead><tr><th>Hari</th><th>Jam</th><th>Sekolah</th></tr></thead><tbody>";
                data.current.forEach(function(s) {
                    html += "<tr><td>" + s.day + "</td><td>" + s.start_time + " - " + s.end_time + "</td><td>" + s.school_name + "</td></tr>";
                });
                html += "</tbody></table></div>";
            }
            html += "<h4 style=\"margin:20px 0 12px;\">💡 Waktu Kosong & Rekomendasi:</h4>";
            html += "<div class=\"schedule-grid\">";
            data.free_slots.forEach(function(slot) {
                html += "<div class=\"schedule-card\"><span class=\"schedule-day\">" + slot.day + "</span>";
                html += "<h4>Waktu Tersedia</h4>";
                html += "<div class=\"schedule-detail\"><div><i class=\"fas fa-clock\"></i> " + slot.start + " - " + slot.end + "</div></div></div>";
            });
            html += "</div></div>";
            div.innerHTML = html;
        })
        .catch(function() { div.innerHTML = "<div class=\"alert alert-danger\">Gagal memuat data.</div>"; });
}
</script>';

require_once 'includes/footer.php';
?>