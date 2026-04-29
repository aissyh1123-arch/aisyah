<?php
require_once 'config/database.php';

$error = '';
$success = '';

// If already logged in, redirect based on role
if (isLoggedIn()) {
    if (isCoach() && getCoachId()) {
        redirect('coach.php?id=' . getCoachId());
    }
    redirect('dashboard.php');
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $use_unique_code = isset($_POST['use_unique_code']) ? true : false;
    $unique_code = trim($_POST['unique_code'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi.';
    } elseif ($use_unique_code && empty($unique_code)) {
        $error = 'Kode unik harus diisi jika opsi kode unik dicentang.';
    } else {
        try {
            $user = verifyLogin($username, $password, $use_unique_code, $unique_code);
            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['coach_id'] = $user['coach_id'];
                
                // Redirect berdasarkan role
                if ($user['role'] === 'coach' && !empty($user['coach_id'])) {
                    // Coach langsung ke halaman jadwal pribadinya
                    redirect('coach.php?id=' . $user['coach_id']);
                } else {
                    redirect('dashboard.php');
                }
            } else {
                if ($use_unique_code) {
                    $error = 'Username, password, atau kode unik salah. Periksa kembali kredensial Anda.';
                } else {
                    $error = 'Username atau password salah. Periksa kembali kredensial Anda.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan sistem. Silakan coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Algoland Academy</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="icon" type="image/jpeg" href="assets/gambar/favicon.jpeg">
    <style>
        /* ============ Login Background with Coding Icons ============ */
        .login-wrapper {
            position: relative;
            overflow: hidden;
        }

        .login-wrapper::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(135deg, #0D47A1 0%, #1565C0 40%, #1976D2 70%, #FF8F00 100%);
            z-index: 0;
        }

        /* Floating code icons background */
        .code-bg {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            z-index: 1;
            overflow: hidden;
            pointer-events: none;
        }

        .code-icon {
            position: absolute;
            font-size: 20px;
            color: rgba(255, 255, 255, 0.08);
            font-family: 'Courier New', monospace;
            font-weight: bold;
            animation: floatIcon 20s linear infinite;
            white-space: nowrap;
        }

        @keyframes floatIcon {
            0% { transform: translateY(100vh) rotate(0deg); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100px) rotate(360deg); opacity: 0; }
        }

        .code-snippet {
            position: absolute;
            color: rgba(255, 255, 255, 0.06);
            font-family: 'Courier New', monospace;
            font-size: 12px;
            white-space: nowrap;
            pointer-events: none;
        }

        .login-container {
            position: relative;
            z-index: 10;
        }

        /* Decorative code elements around login box */
        .login-decor {
            position: absolute;
            font-family: 'Courier New', monospace;
            color: rgba(255, 255, 255, 0.12);
            font-size: 11px;
            white-space: pre;
            pointer-events: none;
            line-height: 1.6;
            z-index: 2;
        }

        .login-decor.top-left {
            top: 5%;
            left: 3%;
        }

        .login-decor.top-right {
            top: 8%;
            right: 3%;
            text-align: right;
        }

        .login-decor.bottom-left {
            bottom: 5%;
            left: 3%;
        }

        .login-decor.bottom-right {
            bottom: 8%;
            right: 3%;
            text-align: right;
        }

        .login-decor.mid-left {
            top: 40%;
            left: 2%;
        }

        .login-decor.mid-right {
            top: 35%;
            right: 2%;
            text-align: right;
        }

        /* ============ Checkbox Kode Unik ============ */
        .unique-code-toggle {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 12px 0 4px 0;
            cursor: pointer;
            user-select: none;
        }

        .unique-code-toggle input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #FF8F00;
            cursor: pointer;
            flex-shrink: 0;
        }

        .unique-code-toggle label {
            font-size: 13px;
            color: #555;
            cursor: pointer;
            margin: 0;
            font-weight: 500;
        }

        .unique-code-toggle label i {
            color: #FF8F00;
            margin-right: 4px;
        }

        /* Field kode unik - hidden by default */
        .unique-code-field {
            max-height: 0;
            overflow: hidden;
            opacity: 0;
            transition: max-height 0.35s ease, opacity 0.3s ease, margin 0.3s ease;
            margin-top: 0;
        }

        .unique-code-field.show {
            max-height: 120px;
            opacity: 1;
            margin-top: 12px;
        }

        .unique-code-field .input-icon input {
            text-transform: uppercase;
        }

        .unique-code-hint {
            font-size: 11px;
            color: #999;
            margin-top: 4px;
            padding-left: 2px;
        }

        .unique-code-hint i {
            color: #FF8F00;
            margin-right: 3px;
        }
    </style>
</head>
<body>
<div class="login-wrapper">
    <!-- Coding background decorations -->
    <div class="code-bg">
        <!-- Floating code icons -->
        <span class="code-icon" style="left:5%; animation-delay:0s; font-size:24px;">&lt;/&gt;</span>
        <span class="code-icon" style="left:15%; animation-delay:2s; font-size:18px;">{ }</span>
        <span class="code-icon" style="left:25%; animation-delay:4s; font-size:22px;">★</span>
        <span class="code-icon" style="left:35%; animation-delay:1s; font-size:16px;">if()</span>
        <span class="code-icon" style="left:45%; animation-delay:6s; font-size:20px;">01</span>
        <span class="code-icon" style="left:55%; animation-delay:3s; font-size:18px;">for()</span>
        <span class="code-icon" style="left:65%; animation-delay:5s; font-size:24px;">#</span>
        <span class="code-icon" style="left:75%; animation-delay:7s; font-size:16px;">[ ]</span>
        <span class="code-icon" style="left:85%; animation-delay:2.5s; font-size:22px;">🤖</span>
        <span class="code-icon" style="left:95%; animation-delay:4.5s; font-size:18px;">💻</span>
        <span class="code-icon" style="left:10%; animation-delay:8s; font-size:20px;">🎮</span>
        <span class="code-icon" style="left:30%; animation-delay:9s; font-size:16px;">def()</span>
        <span class="code-icon" style="left:50%; animation-delay:10s; font-size:22px;">⚡</span>
        <span class="code-icon" style="left:70%; animation-delay:11s; font-size:18px;">print()</span>
        <span class="code-icon" style="left:90%; animation-delay:12s; font-size:20px;">🧩</span>
        <span class="code-icon" style="left:20%; animation-delay:13s; font-size:16px;">var x</span>
        <span class="code-icon" style="left:40%; animation-delay:14s; font-size:24px;">🔧</span>
        <span class="code-icon" style="left:60%; animation-delay:15s; font-size:18px;">while</span>
        <span class="code-icon" style="left:80%; animation-delay:16s; font-size:20px;">→</span>
        <span class="code-icon" style="left:8%; animation-delay:17s; font-size:16px;">class</span>
    </div>

    <!-- Static code snippets decoration -->
    <div class="login-decor top-left">
&lt;html&gt;
  &lt;head&gt;
    &lt;title&gt;Hello!&lt;/title&gt;
  &lt;/head&gt;
  &lt;body&gt;
    &lt;h1&gt;Ayo Belajar!&lt;/h1&gt;
  &lt;/body&gt;
&lt;/html&gt;</div>

    <div class="login-decor top-right">
def hello():
    print("Halo Dunia!")
    print("Ayo Coding!")

hello()
# Belajar Python 🐍</div>

    <div class="login-decor bottom-left">
function hitung(a, b) {
    return a + b;
}
// 2 + 3 = 5 ✓
console.log(hitung(2, 3));</div>

    <div class="login-decor bottom-right">
🤖 Robot bergerak:
  maju(3)
  belok_kanan()
  maju(2)
  ambil_bintang() ⭐</div>

    <div class="login-decor mid-left">
for i in range(5):
    print("⭐" * i)
# ⭐
# ⭐⭐
# ⭐⭐⭐</div>

    <div class="login-decor mid-right">
&lt;style&gt;
  .robot {
    color: blue;
    size: big;
  }
&lt;/style&gt;</div>

    <!-- Login Form -->
    <div class="login-container">
        <div class="login-logo"><img src="assets/gambar/logo.jpeg" alt="Algoland Academy Logo" style="width:80px;height:80px;border-radius:50%;object-fit:cover;"></div>
        <h1>Algoland Academy</h1>
        <p class="subtitle">Sistem Informasi Penjadwalan Coach</p>

        <?php if ($error): ?>
        <div class="alert alert-danger" style="text-align:left;">
            <i class="fas fa-exclamation-circle"></i> <?= sanitize($error) ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Username</label>
                <div class="input-icon">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" placeholder="Masukkan username" value="<?= sanitize($_POST['username'] ?? '') ?>" required autofocus>
                </div>
            </div>
            <div class="form-group">
                <label>Password</label>
                <div class="input-icon">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Masukkan password" required>
                </div>
            </div>

            <!-- Checkbox untuk Kode Unik -->
            <div class="unique-code-toggle">
                <input type="checkbox" name="use_unique_code" id="useUniqueCode" value="1" <?= isset($_POST['use_unique_code']) ? 'checked' : '' ?> onchange="toggleUniqueCode()">
                <label for="useUniqueCode"><i class="fas fa-key"></i> Masukkan Kode Unik Coach</label>
            </div>

            <!-- Field Kode Unik (tersembunyi, muncul saat checkbox dicentang) -->
            <div class="unique-code-field <?= isset($_POST['use_unique_code']) ? 'show' : '' ?>" id="uniqueCodeField">
                <div class="form-group" style="margin-bottom:0;">
                    <label>Kode Unik</label>
                    <div class="input-icon">
                        <i class="fas fa-fingerprint"></i>
                        <input type="text" name="unique_code" id="uniqueCodeInput" placeholder="Masukkan kode unik Anda" value="<?= sanitize($_POST['unique_code'] ?? '') ?>" autocomplete="off">
                    </div>
                    <div class="unique-code-hint">
                        <i class="fas fa-info-circle"></i> Kode unik diberikan oleh admin untuk setiap coach. Contoh: COACH-IDHO
                    </div>
                </div>
            </div>

            <div style="margin-top:16px;">
                <button type="submit" class="btn btn-secondary btn-lg btn-block">
                    <i class="fas fa-sign-in-alt"></i> Masuk
                </button>
            </div>
        </form>

        <div style="margin-top:24px;padding-top:20px;border-top:1px solid #eee;">
            <p style="font-size:12px;color:#999;margin-bottom:8px;">Akun Login:</p>
            <div style="font-size:11px;color:#777;line-height:1.8;">
                <strong>Admin:</strong> admin / Algo@admin!<br>
                <strong>Coach:</strong> coach / Algo@coach! + ✅ Kode Unik<br>
                <span style="font-size:10px;color:#aaa;">Contoh: username: coach, password: Algo@coach!, kode unik: COACH-IDHO</span>
            </div>
        </div>
    </div>
</div>

<script>
function toggleUniqueCode() {
    var checkbox = document.getElementById('useUniqueCode');
    var field = document.getElementById('uniqueCodeField');
    var input = document.getElementById('uniqueCodeInput');
    
    if (checkbox.checked) {
        field.classList.add('show');
        // Fokus ke input kode unik setelah animasi
        setTimeout(function() {
            input.focus();
        }, 350);
    } else {
        field.classList.remove('show');
        input.value = '';
    }
}

// Pastikan state checkbox sesuai saat halaman dimuat (misalnya setelah POST gagal)
document.addEventListener('DOMContentLoaded', function() {
    var checkbox = document.getElementById('useUniqueCode');
    var field = document.getElementById('uniqueCodeField');
    if (checkbox.checked) {
        field.classList.add('show');
    }
});
</script>
</body>
</html>