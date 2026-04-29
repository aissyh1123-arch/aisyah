-- ============================================================
-- SISTEM INFORMASI PENJADWALAN COACH - ALGOLAND ACADEMY
-- Database: algoland_academy
-- 8 TABEL UTAMA
-- ============================================================

CREATE DATABASE IF NOT EXISTS Penjadwalan;
USE Penjadwalan;

-- ============================================================
-- DROP SEMUA TABEL (urutan sesuai dependensi)
-- ============================================================
DROP TABLE IF EXISTS student_progress;
DROP TABLE IF EXISTS activities;
DROP TABLE IF EXISTS modules;
DROP TABLE IF EXISTS schedules;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS classes;
DROP TABLE IF EXISTS schools;
DROP TABLE IF EXISTS coaches;
DROP TABLE IF EXISTS users;

-- ============================================================
-- TABEL 1: USERS
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'coach') NOT NULL DEFAULT 'coach',
    coach_id INT DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL 2: COACHES
-- ============================================================
CREATE TABLE coaches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    nickname VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    photo VARCHAR(255) DEFAULT '/images/Profile.jpg',
    unique_code VARCHAR(50) DEFAULT NULL UNIQUE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL 3: SCHOOLS
-- ============================================================
CREATE TABLE schools (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    contact_person VARCHAR(100),
    logo VARCHAR(255) DEFAULT '/images/School.jpg',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL 4: CLASSES
-- ============================================================
CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    class_name VARCHAR(100) NOT NULL,
    level VARCHAR(50),
    student_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL 5: STUDENTS
-- ============================================================
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    class_id INT NOT NULL,
    gender ENUM('L', 'P') NOT NULL,
    parent_phone VARCHAR(20),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL 6: SCHEDULES
-- ============================================================
CREATE TABLE schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coach_id INT NOT NULL,
    school_id INT NOT NULL,
    class_id INT NOT NULL,
    day ENUM('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    reminder_message TEXT DEFAULT NULL,
    notification_status ENUM('pending', 'sent', 'read') DEFAULT 'pending',
    reminder_time INT DEFAULT 60,
    last_notified_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (coach_id) REFERENCES coaches(id) ON DELETE CASCADE,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL 7: ACTIVITIES
-- ============================================================
CREATE TABLE activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    schedule_id INT NOT NULL,
    coach_id INT NOT NULL,
    activity_date DATE NOT NULL,
    arrival_time TIME,
    departure_time TIME,
    materi_hari_ini VARCHAR(255),
    notes TEXT,
    documentation VARCHAR(255),
    coach_status ENUM('tepat_waktu', 'terlambat', 'tidak_hadir') DEFAULT 'tidak_hadir',
    attendance_data JSON DEFAULT NULL,
    grades_data JSON DEFAULT NULL,
    activity_type ENUM('activity', 'grade') DEFAULT 'activity',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE,
    FOREIGN KEY (coach_id) REFERENCES coaches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL 8: STUDENT_PROGRESS
-- ============================================================
CREATE TABLE student_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    schedule_id INT DEFAULT NULL,
    coach_id INT NOT NULL,
    assessment_date DATE NOT NULL,
    materi VARCHAR(255) NOT NULL,
    score DECIMAL(5,2) DEFAULT NULL,
    grade ENUM('A', 'B', 'C', 'D', 'E') DEFAULT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE,
    FOREIGN KEY (coach_id) REFERENCES coaches(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- TABEL BARU: MODULES
-- Untuk menyimpan data modul/materi yang akan diajarkan coach
-- ============================================================

CREATE TABLE IF NOT EXISTS modules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coach_id INT NOT NULL,
    schedule_id INT DEFAULT NULL,
    module_date DATE NOT NULL,
    materi VARCHAR(255) NOT NULL,
    level ENUM('Beginner', 'Intermediate', 'Advanced') DEFAULT 'Beginner',
    link VARCHAR(500) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (coach_id) REFERENCES coaches(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- DATA: COACHES
-- ============================================================
INSERT INTO coaches (id, name, nickname, phone, email, address, unique_code) VALUES
(1, 'Idho Firmansyah', 'Kak Idho', '081234567001', 'idho@algoland.id', 'Makassar', 'COACH-IDHO'),
(2, 'Mawar Putri', 'Kak Mawar', '081234567002', 'mawar@algoland.id', 'Makassar', 'COACH-MAWAR'),
(3, 'Arham Saputra', 'Kak Arham', '081234567003', 'arham@algoland.id', 'Makassar', 'COACH-ARHAM'),
(4, 'Farhan Rizky', 'Kak Farhan', '081234567004', 'farhan@algoland.id', 'Makassar', 'COACH-FARHAN'),
(5, 'Tatia Ramadhani', 'Kak Tatia', '081234567005', 'tatia@algoland.id', 'Makassar', 'COACH-TATIA'),
(6, 'Amel Safitri', 'Kak Amel', '081234567006', 'amel@algoland.id', 'Makassar', 'COACH-AMEL'),
(7, 'Aan Pratama', 'Kak Aan', '081234567007', 'aan@algoland.id', 'Makassar', 'COACH-AAN'),
(8, 'Aisyah Nurul', 'Kak Aisyah', '081234567008', 'aisyah@algoland.id', 'Makassar', 'COACH-AISYAH'),
(9, 'May Anggraeni', 'Kak May', '081234567009', 'may@algoland.id', 'Makassar', 'COACH-MAY');

-- ============================================================
-- DATA: SCHOOLS
-- ============================================================
INSERT INTO schools (id, name, address, phone, contact_person) VALUES
(1, 'SD Al Biruni Mandiri Jipang', 'Jl. Jipang Raya No. 10, Makassar', '0411-123001', 'Ibu Sari'),
(2, 'SD Al Azhar Makassar', 'Jl. Sultan Alauddin No. 25, Makassar', '0411-123002', 'Bapak Andi'),
(3, 'SD Al Biruni Mandiri Karantina', 'Jl. Karantina No. 5, Makassar', '0411-123003', 'Ibu Dian'),
(4, 'SMP Al Azhar Makassar', 'Jl. Sultan Alauddin No. 27, Makassar', '0411-123004', 'Bapak Rudi'),
(5, 'SD Athira Baruga', 'Jl. Antang Raya, Baruga, Makassar', '0411-123005', 'Ibu Fitri'),
(6, 'SMP Al Biruni Mandiri Karantina', 'Jl. Karantina No. 7, Makassar', '0411-123006', 'Bapak Hasan'),
(7, 'Al Wildan Islamic School', 'Jl. Perintis Kemerdekaan, Makassar', '0411-123007', 'Ibu Nisa');

-- ============================================================
-- DATA: CLASSES
-- ============================================================
INSERT INTO classes (id, school_id, class_name, level, student_count) VALUES
(1, 1, 'Kelas 1', 'Beginner', 20),
(2, 1, 'Kelas 2', 'Beginner', 18),
(3, 2, 'Kelas 4-6 LVL 1', 'Beginner', 22),
(4, 2, 'Kelas 4-6 LVL 2', 'Intermediate', 15),
(5, 3, 'Level Umum', 'Beginner', 25),
(6, 4, 'Level 1 SMP', 'Beginner', 20),
(7, 5, 'Kelas 3-6 LVL 1', 'Beginner', 24),
(8, 5, 'Kelas 3-6 LVL 2', 'Intermediate', 16),
(9, 2, 'Kelas Umum Kamis', 'Beginner', 20),
(10, 6, 'Level Umum SMP', 'Intermediate', 18),
(11, 7, 'Laki-laki SMP', 'Intermediate', 15),
(12, 7, 'Perempuan SMP', 'Intermediate', 14),
(13, 7, 'Junior SD (Campuran)', 'Beginner', 22);

-- ============================================================
-- DATA: STUDENTS (64 Siswa)
-- ============================================================
INSERT INTO students (id, name, class_id, gender, parent_phone) VALUES
(1, 'Ahmad Fauzan', 1, 'L', '08111000001'),
(2, 'Siti Aisyah', 1, 'P', '08111000002'),
(3, 'Muhammad Rafli', 1, 'L', '08111000003'),
(4, 'Nur Fadilah', 1, 'P', '08111000004'),
(5, 'Andi Pratama', 1, 'L', '08111000005'),
(6, 'Putri Amelia', 2, 'P', '08111000006'),
(7, 'Rizky Aditya', 2, 'L', '08111000007'),
(8, 'Nabila Zahra', 2, 'P', '08111000008'),
(9, 'Dimas Saputra', 2, 'L', '08111000009'),
(10, 'Aulia Rahma', 2, 'P', '08111000010'),
(11, 'Fajar Hidayat', 3, 'L', '08111000011'),
(12, 'Intan Permata', 3, 'P', '08111000012'),
(13, 'Budi Santoso', 3, 'L', '08111000013'),
(14, 'Dewi Lestari', 3, 'P', '08111000014'),
(15, 'Arif Rahman', 3, 'L', '08111000015'),
(16, 'Citra Dewi', 3, 'P', '08111000016'),
(17, 'Hendra Wijaya', 4, 'L', '08111000017'),
(18, 'Lina Marlina', 4, 'P', '08111000018'),
(19, 'Galih Prasetyo', 4, 'L', '08111000019'),
(20, 'Rina Susanti', 4, 'P', '08111000020'),
(21, 'Yoga Pratama', 5, 'L', '08111000021'),
(22, 'Sari Indah', 5, 'P', '08111000022'),
(23, 'Faisal Akbar', 5, 'L', '08111000023'),
(24, 'Nadia Putri', 5, 'P', '08111000024'),
(25, 'Ilham Maulana', 5, 'L', '08111000025'),
(26, 'Tasya Kamila', 5, 'P', '08111000026'),
(27, 'Reza Firmansyah', 6, 'L', '08111000027'),
(28, 'Anisa Fitri', 6, 'P', '08111000028'),
(29, 'Dani Setiawan', 6, 'L', '08111000029'),
(30, 'Maya Sari', 6, 'P', '08111000030'),
(31, 'Bayu Nugroho', 6, 'L', '08111000031'),
(32, 'Alif Ramadhan', 7, 'L', '08111000032'),
(33, 'Bella Safira', 7, 'P', '08111000033'),
(34, 'Chandra Putra', 7, 'L', '08111000034'),
(35, 'Diana Anggraeni', 7, 'P', '08111000035'),
(36, 'Eko Prasetyo', 7, 'L', '08111000036'),
(37, 'Fitria Handayani', 7, 'P', '08111000037'),
(38, 'Gilang Ramadhan', 8, 'L', '08111000038'),
(39, 'Hana Pertiwi', 8, 'P', '08111000039'),
(40, 'Irfan Hakim', 8, 'L', '08111000040'),
(41, 'Jasmine Putri', 8, 'P', '08111000041'),
(42, 'Kevin Anugrah', 9, 'L', '08111000042'),
(43, 'Laila Nur', 9, 'P', '08111000043'),
(44, 'Muhamad Zaki', 9, 'L', '08111000044'),
(45, 'Nurul Hikmah', 9, 'P', '08111000045'),
(46, 'Oscar Darmawan', 9, 'L', '08111000046'),
(47, 'Pandu Wicaksono', 10, 'L', '08111000047'),
(48, 'Qori Amalia', 10, 'P', '08111000048'),
(49, 'Randi Saputra', 10, 'L', '08111000049'),
(50, 'Selvi Anggraini', 10, 'P', '08111000050'),
(51, 'Taufik Hidayat', 11, 'L', '08111000051'),
(52, 'Umar Faruq', 11, 'L', '08111000052'),
(53, 'Vino Bastian', 11, 'L', '08111000053'),
(54, 'Wahyu Adi', 11, 'L', '08111000054'),
(55, 'Xena Putri', 12, 'P', '08111000055'),
(56, 'Yuni Kartika', 12, 'P', '08111000056'),
(57, 'Zahra Amelia', 12, 'P', '08111000057'),
(58, 'Adinda Sari', 12, 'P', '08111000058'),
(59, 'Bintang Putra', 13, 'L', '08111000059'),
(60, 'Cantika Dewi', 13, 'P', '08111000060'),
(61, 'Dafa Mahendra', 13, 'L', '08111000061'),
(62, 'Elsa Permata', 13, 'P', '08111000062'),
(63, 'Farrel Ahmad', 13, 'L', '08111000063'),
(64, 'Gita Nirmala', 13, 'P', '08111000064');

-- ============================================================
-- DATA: SCHEDULES (13 Jadwal)
-- ============================================================
INSERT INTO schedules (id, coach_id, school_id, class_id, day, start_time, end_time, reminder_message, notification_status, reminder_time, last_notified_at) VALUES
(1, 1, 1, 1, 'Senin', '13:30:00', '15:30:00', 'Jadwal mengajar di SD Al Biruni Mandiri Jipang pukul 13:30-15:30.', 'sent', 60, '2026-04-06 08:00:00'),
(2, 2, 1, 2, 'Senin', '13:30:00', '15:30:00', 'Jadwal mengajar di SD Al Biruni Mandiri Jipang pukul 13:30-15:30.', 'sent', 60, '2026-04-06 08:00:00'),
(3, 2, 2, 3, 'Selasa', '14:45:00', '16:30:00', 'Jadwal mengajar di SD Al Azhar Makassar pukul 14:45-16:30.', 'pending', 60, NULL),
(4, 1, 2, 4, 'Selasa', '14:45:00', '16:30:00', 'Jadwal mengajar di SD Al Azhar Makassar pukul 14:45-16:30.', 'pending', 60, NULL),
(5, 3, 3, 5, 'Selasa', '13:10:00', '15:10:00', 'Jadwal mengajar di SD Al Biruni Mandiri Karantina pukul 13:10-15:10.', 'read', 60, '2026-04-07 10:00:00'),
(6, 4, 4, 6, 'Rabu', '14:45:00', '16:45:00', 'Jadwal mengajar di SMP Al Azhar Makassar pukul 14:45-16:45.', 'sent', 60, '2026-04-08 18:00:00'),
(7, 3, 5, 7, 'Kamis', '16:00:00', '17:15:00', 'Jadwal mengajar di SD Athira Baruga pukul 16:00-17:15.', 'pending', 60, NULL),
(8, 5, 5, 8, 'Kamis', '16:00:00', '17:15:00', 'Jadwal mengajar di SD Athira Baruga pukul 16:00-17:15.', 'read', 60, '2026-04-09 10:00:00'),
(9, 6, 2, 9, 'Kamis', '13:45:00', '15:30:00', 'Jadwal mengajar di SD Al Azhar Makassar pukul 13:45-15:30.', 'sent', 60, '2026-04-09 09:00:00'),
(10, 7, 6, 10, 'Jumat', '13:30:00', '15:00:00', 'Jadwal mengajar di SMP Al Biruni Karantina pukul 13:30-15:00.', 'sent', 60, '2026-04-09 18:00:00'),
(11, 8, 7, 11, 'Jumat', '13:00:00', '14:30:00', 'Jadwal mengajar di Al Wildan Islamic School pukul 13:00-14:30.', 'read', 60, '2026-03-23 08:00:00'),
(12, 5, 7, 12, 'Jumat', '13:00:00', '14:30:00', 'Jadwal mengajar di Al Wildan Islamic School pukul 13:00-14:30.', 'pending', 60, NULL),
(13, 9, 7, 13, 'Jumat', '13:00:00', '14:30:00', 'Jadwal mengajar di Al Wildan Islamic School pukul 13:00-14:30.', 'read', 60, '2026-03-23 08:00:00');

-- ============================================================
-- DATA: USERS
-- ============================================================
INSERT INTO users (id, username, password, full_name, role, coach_id) VALUES
(1,  'admin',        MD5('Algo@admin!'),  'Administrator',      'admin', NULL),
(2,  'COACH-IDHO',   MD5('Algo@coach!'),  'Kak Idho',           'coach', 1),
(3,  'COACH-MAWAR',  MD5('Algo@coach!'),  'Kak Mawar',          'coach', 2),
(4,  'COACH-ARHAM',  MD5('Algo@coach!'),  'Kak Arham',          'coach', 3),
(5,  'COACH-FARHAN', MD5('Algo@coach!'),  'Kak Farhan',         'coach', 4),
(6,  'COACH-TATIA',  MD5('Algo@coach!'),  'Kak Tatia',          'coach', 5),
(7,  'COACH-AMEL',   MD5('Algo@coach!'),  'Kak Amel',           'coach', 6),
(8,  'COACH-AAN',    MD5('Algo@coach!'),  'Kak Aan',            'coach', 7),
(9,  'COACH-AISYAH', MD5('Algo@coach!'),  'Kak Aisyah',         'coach', 8),
(10, 'COACH-MAY',    MD5('Algo@coach!'),  'Kak May',            'coach', 9);

-- ============================================================
-- DATA SAMPEL: ACTIVITIES P1-P4 untuk SEMUA 13 Jadwal
-- P1 & P2 = Minggu pertama & kedua
-- P3 & P4 = Minggu ketiga & keempat
-- Tanggal disesuaikan per hari jadwal:
--   Senin: P1=23/03, P2=30/03, P3=06/04, P4=13/04
--   Selasa: P1=24/03, P2=31/03, P3=07/04, P4=14/04
--   Rabu: P1=25/03, P2=01/04, P3=08/04, P4=15/04
--   Kamis: P1=26/03, P2=02/04, P3=09/04, P4=16/04
--   Jumat: P1=27/03, P2=03/04, P3=10/04, P4=17/04
-- ============================================================

-- =============================================
-- Schedule 1: Coach Idho, Senin, Kelas 1 (students 1-5)
-- =============================================
-- P1 Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, documentation, coach_status, attendance_data, activity_type) VALUES
(1, 1, '2026-03-23', '13:25:00', '15:30:00', 'Scratch Programming - Pengenalan', 'Siswa antusias belajar Scratch.', 'uploads/documentation/doc_1_1_20260323_132500.jpg', 'tepat_waktu',
 '[{"student_id":1,"status":"hadir","score":85,"notes":""},{"student_id":2,"status":"hadir","score":90,"notes":""},{"student_id":3,"status":"sakit","score":null,"notes":"Demam"},{"student_id":4,"status":"hadir","score":88,"notes":""},{"student_id":5,"status":"hadir","score":78,"notes":""}]', 'activity');
-- P1 Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(1, 1, '2026-03-23',
 '[{"student_id":1,"status":"hadir","cp":"Scratch - Pengenalan","grade":"B"},{"student_id":2,"status":"hadir","cp":"Scratch - Pengenalan","grade":"A"},{"student_id":3,"status":"sakit","cp":"","grade":""},{"student_id":4,"status":"hadir","cp":"Scratch - Pengenalan","grade":"B"},{"student_id":5,"status":"hadir","cp":"Scratch - Pengenalan","grade":"C"}]', 'grade');
-- P2 Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, documentation, coach_status, attendance_data, activity_type) VALUES
(1, 1, '2026-03-30', '13:28:00', '15:30:00', 'Scratch Programming - Animasi', 'Lanjutan project Scratch - membuat animasi.', 'uploads/documentation/doc_1_1_20260330_132800.jpg', 'tepat_waktu',
 '[{"student_id":1,"status":"hadir","score":88,"notes":""},{"student_id":2,"status":"hadir","score":92,"notes":""},{"student_id":3,"status":"hadir","score":75,"notes":""},{"student_id":4,"status":"hadir","score":90,"notes":""},{"student_id":5,"status":"izin","score":null,"notes":"Kontrol dokter"}]', 'activity');
-- P2 Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(1, 1, '2026-03-30',
 '[{"student_id":1,"status":"hadir","cp":"Scratch - Animasi","grade":"A"},{"student_id":2,"status":"hadir","cp":"Scratch - Animasi","grade":"A"},{"student_id":3,"status":"hadir","cp":"Scratch - Animasi","grade":"B"},{"student_id":4,"status":"hadir","cp":"Scratch - Animasi","grade":"A"},{"student_id":5,"status":"izin","cp":"","grade":""}]', 'grade');
-- P3 Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, documentation, coach_status, attendance_data, activity_type) VALUES
(1, 1, '2026-04-06', '13:30:00', '15:30:00', 'Scratch - Game Labirin', 'Membuat game labirin sederhana di Scratch.', 'uploads/documentation/doc_1_1_20260406_133000.jpg', 'tepat_waktu',
 '[{"student_id":1,"status":"hadir","score":90,"notes":""},{"student_id":2,"status":"hadir","score":95,"notes":""},{"student_id":3,"status":"hadir","score":80,"notes":""},{"student_id":4,"status":"hadir","score":92,"notes":""},{"student_id":5,"status":"hadir","score":85,"notes":""}]', 'activity');
-- P3 Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(1, 1, '2026-04-06',
 '[{"student_id":1,"status":"hadir","cp":"Scratch - Game Labirin","grade":"A"},{"student_id":2,"status":"hadir","cp":"Scratch - Game Labirin","grade":"A"},{"student_id":3,"status":"hadir","cp":"Scratch - Game Labirin","grade":"B"},{"student_id":4,"status":"hadir","cp":"Scratch - Game Labirin","grade":"A"},{"student_id":5,"status":"hadir","cp":"Scratch - Game Labirin","grade":"B"}]', 'grade');
-- P4 Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(1, 1, '2026-04-13', '13:32:00', '15:30:00', 'Scratch - Animasi Lanjut', 'Project animasi lanjutan dengan efek suara.', 'terlambat',
 '[{"student_id":1,"status":"hadir","score":92,"notes":""},{"student_id":2,"status":"hadir","score":95,"notes":""},{"student_id":3,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":4,"status":"hadir","score":88,"notes":""},{"student_id":5,"status":"hadir","score":90,"notes":""}]', 'activity');
-- P4 Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(1, 1, '2026-04-13',
 '[{"student_id":1,"status":"hadir","cp":"Scratch - Animasi Lanjut","grade":"A"},{"student_id":2,"status":"hadir","cp":"Scratch - Animasi Lanjut","grade":"A"},{"student_id":3,"status":"izin","cp":"","grade":""},{"student_id":4,"status":"hadir","cp":"Scratch - Animasi Lanjut","grade":"B"},{"student_id":5,"status":"hadir","cp":"Scratch - Animasi Lanjut","grade":"A"}]', 'grade');

-- =============================================
-- Schedule 1: Coach Idho (Previous 4 Weeks) NEW
-- =============================================
-- ========================
-- P1 (2026-02-23)
-- ========================

-- P1 Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(1, 1, '2026-02-23', '13:20:00', '15:30:00', 'Pengenalan Komputer Dasar', 'Siswa belajar perangkat komputer.', 'tepat_waktu',
'[{"student_id":1,"status":"hadir","score":80,"notes":""},{"student_id":2,"status":"hadir","score":85,"notes":""},{"student_id":3,"status":"hadir","score":70,"notes":""},{"student_id":4,"status":"hadir","score":88,"notes":""},{"student_id":5,"status":"hadir","score":75,"notes":""}]',
'activity');
-- P1 Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(1, 1, '2026-02-23',
'[{"student_id":1,"status":"hadir","cp":"Komputer Dasar","grade":"B"},{"student_id":2,"status":"hadir","cp":"Komputer Dasar","grade":"B"},{"student_id":3,"status":"hadir","cp":"Komputer Dasar","grade":"C"},{"student_id":4,"status":"hadir","cp":"Komputer Dasar","grade":"A"},{"student_id":5,"status":"hadir","cp":"Komputer Dasar","grade":"B"}]',
'grade');

-- ========================
-- P2 (2026-03-02)
-- ========================
-- P2 Attendance
INSERT INTO activities VALUES
(NULL,1,1,'2026-03-02','13:25:00','15:30:00','Dasar Algoritma','Belajar urutan langkah sederhana.','tepat_waktu',
'[{"student_id":1,"status":"hadir","score":82},{"student_id":2,"status":"hadir","score":88},{"student_id":3,"status":"hadir","score":75},{"student_id":4,"status":"hadir","score":90},{"student_id":5,"status":"izin","score":null}]',
NULL,NULL,NULL,NULL,'activity');
-- P2 Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(1,1,'2026-03-02',
'[{"student_id":1,"status":"hadir","cp":"Algoritma Dasar","grade":"B"},{"student_id":2,"status":"hadir","cp":"Algoritma Dasar","grade":"A"},{"student_id":3,"status":"hadir","cp":"Algoritma Dasar","grade":"B"},{"student_id":4,"status":"hadir","cp":"Algoritma Dasar","grade":"A"},{"student_id":5,"status":"izin","cp":"","grade":""}]',
'grade');

-- ========================
-- P3 (2026-03-09)
-- ========================
-- P3 Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(1,1,'2026-03-09','13:27:00','15:30:00','Flowchart Dasar','Menggambar flowchart sederhana.','tepat_waktu',
'[{"student_id":1,"status":"hadir","score":85},{"student_id":2,"status":"hadir","score":90},{"student_id":3,"status":"sakit","score":null},{"student_id":4,"status":"hadir","score":88},{"student_id":5,"status":"hadir","score":80}]',
'activity');
-- P3 Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(1,1,'2026-03-09',
'[{"student_id":1,"status":"hadir","cp":"Flowchart","grade":"B"},{"student_id":2,"status":"hadir","cp":"Flowchart","grade":"A"},{"student_id":3,"status":"sakit","cp":"","grade":""},{"student_id":4,"status":"hadir","cp":"Flowchart","grade":"A"},{"student_id":5,"status":"hadir","cp":"Flowchart","grade":"B"}]',
'grade');

-- ========================
-- P4 (2026-03-16)
-- ========================
-- P4 Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(1,1,'2026-03-16','13:35:00','15:30:00','Pengenalan Scratch','Mulai mengenal interface Scratch.','terlambat',
'[{"student_id":1,"status":"hadir","score":87},{"student_id":2,"status":"hadir","score":92},{"student_id":3,"status":"hadir","score":78},{"student_id":4,"status":"hadir","score":90},{"student_id":5,"status":"hadir","score":85}]',
'activity');
-- P4 Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(1,1,'2026-03-16',
'[{"student_id":1,"status":"hadir","cp":"Scratch Dasar","grade":"A"},{"student_id":2,"status":"hadir","cp":"Scratch Dasar","grade":"A"},{"student_id":3,"status":"hadir","cp":"Scratch Dasar","grade":"B"},{"student_id":4,"status":"hadir","cp":"Scratch Dasar","grade":"A"},{"student_id":5,"status":"hadir","cp":"Scratch Dasar","grade":"B"}]',
'grade');

-- =============================================
-- Schedule 2: Coach Mawar, Senin, Kelas 2 (students 6-10)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, documentation, coach_status, attendance_data, activity_type) VALUES
(2, 2, '2026-03-23', '13:35:00', '15:30:00', 'Computational Thinking - Dasar', 'Pengenalan pola pikir komputasional.', 'uploads/documentation/doc_2_2_20260323_133500.jpg', 'terlambat',
 '[{"student_id":6,"status":"hadir","score":92,"notes":""},{"student_id":7,"status":"hadir","score":80,"notes":""},{"student_id":8,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":9,"status":"hadir","score":75,"notes":""},{"student_id":10,"status":"hadir","score":88,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(2, 2, '2026-03-23',
 '[{"student_id":6,"status":"hadir","cp":"CT - Dasar","grade":"A"},{"student_id":7,"status":"hadir","cp":"CT - Dasar","grade":"B"},{"student_id":8,"status":"izin","cp":"","grade":""},{"student_id":9,"status":"hadir","cp":"CT - Dasar","grade":"C"},{"student_id":10,"status":"hadir","cp":"CT - Dasar","grade":"B"}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(2, 2, '2026-03-30', '13:30:00', '15:30:00', 'CT - Decomposition', 'Latihan decomposition dan pattern recognition.', 'tepat_waktu',
 '[{"student_id":6,"status":"hadir","score":95,"notes":""},{"student_id":7,"status":"hadir","score":82,"notes":""},{"student_id":8,"status":"hadir","score":88,"notes":""},{"student_id":9,"status":"hadir","score":78,"notes":""},{"student_id":10,"status":"hadir","score":90,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(2, 2, '2026-03-30',
 '[{"student_id":6,"status":"hadir","cp":"CT - Decomposition","grade":"A"},{"student_id":7,"status":"hadir","cp":"CT - Decomposition","grade":"B"},{"student_id":8,"status":"hadir","cp":"CT - Decomposition","grade":"B"},{"student_id":9,"status":"hadir","cp":"CT - Decomposition","grade":"C"},{"student_id":10,"status":"hadir","cp":"CT - Decomposition","grade":"A"}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(2, 2, '2026-04-06', '13:30:00', '15:30:00', 'CT - Abstraksi', 'Latihan abstraksi dan generalisasi pola.', 'tepat_waktu',
 '[{"student_id":6,"status":"hadir","score":93,"notes":""},{"student_id":7,"status":"hadir","score":85,"notes":""},{"student_id":8,"status":"hadir","score":90,"notes":""},{"student_id":9,"status":"sakit","score":null,"notes":"Flu"},{"student_id":10,"status":"hadir","score":92,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(2, 2, '2026-04-06',
 '[{"student_id":6,"status":"hadir","cp":"CT - Abstraksi","grade":"A"},{"student_id":7,"status":"hadir","cp":"CT - Abstraksi","grade":"B"},{"student_id":8,"status":"hadir","cp":"CT - Abstraksi","grade":"A"},{"student_id":9,"status":"sakit","cp":"","grade":""},{"student_id":10,"status":"hadir","cp":"CT - Abstraksi","grade":"A"}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(2, 2, '2026-04-13', '13:30:00', '15:30:00', 'CT - Algoritma Sederhana', 'Membuat algoritma langkah-langkah sederhana.', 'tepat_waktu',
 '[{"student_id":6,"status":"hadir","score":95,"notes":""},{"student_id":7,"status":"hadir","score":88,"notes":""},{"student_id":8,"status":"hadir","score":92,"notes":""},{"student_id":9,"status":"hadir","score":82,"notes":""},{"student_id":10,"status":"izin","score":null,"notes":"Kontrol dokter"}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(2, 2, '2026-04-13',
 '[{"student_id":6,"status":"hadir","cp":"CT - Algoritma","grade":"A"},{"student_id":7,"status":"hadir","cp":"CT - Algoritma","grade":"B"},{"student_id":8,"status":"hadir","cp":"CT - Algoritma","grade":"A"},{"student_id":9,"status":"hadir","cp":"CT - Algoritma","grade":"B"},{"student_id":10,"status":"izin","cp":"","grade":""}]', 'grade');

-- =====================================================
-- SCHEDULE 2 (Coach Mawar - Senin - Kelas 2) NEW
-- Previous 4 Weeks
-- =====================================================

-- P1 (2026-02-23)
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(2,2,'2026-02-23','13:30:00','15:30:00','CT - Pengenalan Logika','Siswa mulai memahami logika dasar.','tepat_waktu',
'[{"student_id":6,"status":"hadir","score":85},{"student_id":7,"status":"hadir","score":78},{"student_id":8,"status":"hadir","score":88},{"student_id":9,"status":"hadir","score":75},{"student_id":10,"status":"hadir","score":82}]',
'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(2,2,'2026-02-23',
'[{"student_id":6,"status":"hadir","cp":"CT Logika","grade":"B"},{"student_id":7,"status":"hadir","cp":"CT Logika","grade":"C"},{"student_id":8,"status":"hadir","cp":"CT Logika","grade":"B"},{"student_id":9,"status":"hadir","cp":"CT Logika","grade":"C"},{"student_id":10,"status":"hadir","cp":"CT Logika","grade":"B"}]',
'grade');

-- P2 (2026-03-02)
INSERT INTO activities VALUES
(NULL,2,2,'2026-03-02','13:32:00','15:30:00','CT - Pattern Recognition','Belajar mengenali pola.','tepat_waktu',
'[{"student_id":6,"status":"hadir","score":88},{"student_id":7,"status":"hadir","score":80},{"student_id":8,"status":"hadir","score":90},{"student_id":9,"status":"izin","score":null},{"student_id":10,"status":"hadir","score":85}]',
NULL,NULL,NULL,NULL,'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(2,2,'2026-03-02',
'[{"student_id":6,"status":"hadir","cp":"Pattern","grade":"B"},{"student_id":7,"status":"hadir","cp":"Pattern","grade":"C"},{"student_id":8,"status":"hadir","cp":"Pattern","grade":"A"},{"student_id":9,"status":"izin","cp":"","grade":""},{"student_id":10,"status":"hadir","cp":"Pattern","grade":"B"}]',
'grade');

-- P3 (2026-03-09)
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(2,2,'2026-03-09','13:30:00','15:30:00','CT - Problem Solving','Latihan pemecahan masalah.','tepat_waktu',
'[{"student_id":6,"status":"hadir","score":90},{"student_id":7,"status":"hadir","score":85},{"student_id":8,"status":"hadir","score":92},{"student_id":9,"status":"hadir","score":80},{"student_id":10,"status":"hadir","score":88}]',
'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(2,2,'2026-03-09',
'[{"student_id":6,"status":"hadir","cp":"Problem Solving","grade":"A"},{"student_id":7,"status":"hadir","cp":"Problem Solving","grade":"B"},{"student_id":8,"status":"hadir","cp":"Problem Solving","grade":"A"},{"student_id":9,"status":"hadir","cp":"Problem Solving","grade":"B"},{"student_id":10,"status":"hadir","cp":"Problem Solving","grade":"A"}]',
'grade');

-- P4 (2026-03-16)
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(2,2,'2026-03-16','13:35:00','15:30:00','CT - Evaluasi','Review materi CT.','terlambat',
'[{"student_id":6,"status":"hadir","score":92},{"student_id":7,"status":"hadir","score":88},{"student_id":8,"status":"hadir","score":90},{"student_id":9,"status":"sakit","score":null},{"student_id":10,"status":"hadir","score":85}]',
'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(2,2,'2026-03-16',
'[{"student_id":6,"status":"hadir","cp":"Evaluasi CT","grade":"A"},{"student_id":7,"status":"hadir","cp":"Evaluasi CT","grade":"B"},{"student_id":8,"status":"hadir","cp":"Evaluasi CT","grade":"A"},{"student_id":9,"status":"sakit","cp":"","grade":""},{"student_id":10,"status":"hadir","cp":"Evaluasi CT","grade":"B"}]',
'grade');

-- =============================================
-- Schedule 3: Coach Mawar, Selasa (Previous 4 Weeks) NEW
-- Kelas 4-6 LVL 1 (students 11-16)
-- =============================================
-- ========================
-- P1 (2026-02-24)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(3, 2, '2026-02-24', '14:40:00', '16:30:00', 'Logika Dasar Pemrograman', 'Pengenalan logika dasar.', 'tepat_waktu',
'[{"student_id":11,"status":"hadir","score":80,"notes":""},{"student_id":12,"status":"hadir","score":92,"notes":""},{"student_id":13,"status":"hadir","score":70,"notes":""},{"student_id":14,"status":"hadir","score":75,"notes":""},{"student_id":15,"status":"hadir","score":85,"notes":""},{"student_id":16,"status":"hadir","score":88,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(3, 2, '2026-02-24',
'[{"student_id":11,"status":"hadir","cp":"Logika Dasar","grade":"B"},{"student_id":12,"status":"hadir","cp":"Logika Dasar","grade":"A"},{"student_id":13,"status":"hadir","cp":"Logika Dasar","grade":"C"},{"student_id":14,"status":"hadir","cp":"Logika Dasar","grade":"B"},{"student_id":15,"status":"hadir","cp":"Logika Dasar","grade":"B"},{"student_id":16,"status":"hadir","cp":"Logika Dasar","grade":"A"}]',
'grade');
-- ========================
-- P2 (2026-03-03)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(3, 2, '2026-03-03', '14:45:00', '16:30:00', 'Struktur Algoritma', 'Memahami struktur dasar algoritma.', 'tepat_waktu',
'[{"student_id":11,"status":"hadir","score":85,"notes":""},{"student_id":12,"status":"hadir","score":93,"notes":""},{"student_id":13,"status":"hadir","score":75,"notes":""},{"student_id":14,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":15,"status":"hadir","score":88,"notes":""},{"student_id":16,"status":"hadir","score":90,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(3, 2, '2026-03-03',
'[{"student_id":11,"status":"hadir","cp":"Struktur Algoritma","grade":"B"},{"student_id":12,"status":"hadir","cp":"Struktur Algoritma","grade":"A"},{"student_id":13,"status":"hadir","cp":"Struktur Algoritma","grade":"C"},{"student_id":14,"status":"izin","cp":"","grade":""},{"student_id":15,"status":"hadir","cp":"Struktur Algoritma","grade":"A"},{"student_id":16,"status":"hadir","cp":"Struktur Algoritma","grade":"A"}]',
'grade');
-- ========================
-- P3 (2026-03-10)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(3, 2, '2026-03-10', '14:45:00', '16:30:00', 'Algoritma Percabangan', 'Konsep if-else dalam algoritma.', 'tepat_waktu',
'[{"student_id":11,"status":"hadir","score":88,"notes":""},{"student_id":12,"status":"hadir","score":94,"notes":""},{"student_id":13,"status":"hadir","score":78,"notes":""},{"student_id":14,"status":"hadir","score":82,"notes":""},{"student_id":15,"status":"sakit","score":null,"notes":"Flu"},{"student_id":16,"status":"hadir","score":91,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(3, 2, '2026-03-10',
'[{"student_id":11,"status":"hadir","cp":"Percabangan","grade":"B"},{"student_id":12,"status":"hadir","cp":"Percabangan","grade":"A"},{"student_id":13,"status":"hadir","cp":"Percabangan","grade":"B"},{"student_id":14,"status":"hadir","cp":"Percabangan","grade":"B"},{"student_id":15,"status":"sakit","cp":"","grade":""},{"student_id":16,"status":"hadir","cp":"Percabangan","grade":"A"}]',
'grade');
-- ========================
-- P4 (2026-03-17)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(3, 2, '2026-03-17', '14:50:00', '16:30:00', 'Algoritma Perulangan Dasar', 'Perulangan sederhana dalam algoritma.', 'terlambat',
'[{"student_id":11,"status":"hadir","score":90,"notes":""},{"student_id":12,"status":"hadir","score":95,"notes":""},{"student_id":13,"status":"hadir","score":80,"notes":""},{"student_id":14,"status":"hadir","score":85,"notes":""},{"student_id":15,"status":"hadir","score":88,"notes":""},{"student_id":16,"status":"izin","score":null,"notes":"Acara sekolah"}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(3, 2, '2026-03-17',
'[{"student_id":11,"status":"hadir","cp":"Perulangan Dasar","grade":"A"},{"student_id":12,"status":"hadir","cp":"Perulangan Dasar","grade":"A"},{"student_id":13,"status":"hadir","cp":"Perulangan Dasar","grade":"B"},{"student_id":14,"status":"hadir","cp":"Perulangan Dasar","grade":"B"},{"student_id":15,"status":"hadir","cp":"Perulangan Dasar","grade":"A"},{"student_id":16,"status":"izin","cp":"","grade":""}]',
'grade');

-- =============================================
-- Schedule 3: Coach Mawar, Selasa, Kelas 4-6 LVL 1 (students 11-16)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(3, 2, '2026-03-24', '14:40:00', '16:30:00', 'Pengenalan Algoritma', 'Materi algoritma dasar.', 'tepat_waktu',
 '[{"student_id":11,"status":"hadir","score":82,"notes":""},{"student_id":12,"status":"hadir","score":95,"notes":""},{"student_id":13,"status":"hadir","score":70,"notes":""},{"student_id":14,"status":"alpha","score":null,"notes":""},{"student_id":15,"status":"hadir","score":85,"notes":""},{"student_id":16,"status":"hadir","score":90,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(3, 2, '2026-03-24',
 '[{"student_id":11,"status":"hadir","cp":"Algoritma Dasar","grade":"B"},{"student_id":12,"status":"hadir","cp":"Algoritma Dasar","grade":"A"},{"student_id":13,"status":"hadir","cp":"Algoritma Dasar","grade":"C"},{"student_id":14,"status":"alpha","cp":"","grade":""},{"student_id":15,"status":"hadir","cp":"Algoritma Dasar","grade":"B"},{"student_id":16,"status":"hadir","cp":"Algoritma Dasar","grade":"A"}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(3, 2, '2026-03-31', '14:45:00', '16:30:00', 'Algoritma - Flowchart', 'Membuat flowchart sederhana.', 'tepat_waktu',
 '[{"student_id":11,"status":"hadir","score":88,"notes":""},{"student_id":12,"status":"hadir","score":95,"notes":""},{"student_id":13,"status":"hadir","score":75,"notes":""},{"student_id":14,"status":"hadir","score":80,"notes":""},{"student_id":15,"status":"hadir","score":90,"notes":""},{"student_id":16,"status":"sakit","score":null,"notes":"Flu"}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(3, 2, '2026-03-31',
 '[{"student_id":11,"status":"hadir","cp":"Algoritma - Flowchart","grade":"B"},{"student_id":12,"status":"hadir","cp":"Algoritma - Flowchart","grade":"A"},{"student_id":13,"status":"hadir","cp":"Algoritma - Flowchart","grade":"C"},{"student_id":14,"status":"hadir","cp":"Algoritma - Flowchart","grade":"B"},{"student_id":15,"status":"hadir","cp":"Algoritma - Flowchart","grade":"A"},{"student_id":16,"status":"sakit","cp":"","grade":""}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(3, 2, '2026-04-07', '14:45:00', '16:30:00', 'Algoritma - Pseudocode', 'Latihan menulis pseudocode.', 'tepat_waktu',
 '[{"student_id":11,"status":"hadir","score":85,"notes":""},{"student_id":12,"status":"hadir","score":92,"notes":""},{"student_id":13,"status":"izin","score":null,"notes":"Acara sekolah"},{"student_id":14,"status":"hadir","score":82,"notes":""},{"student_id":15,"status":"hadir","score":88,"notes":""},{"student_id":16,"status":"hadir","score":90,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(3, 2, '2026-04-07',
 '[{"student_id":11,"status":"hadir","cp":"Pseudocode","grade":"B"},{"student_id":12,"status":"hadir","cp":"Pseudocode","grade":"A"},{"student_id":13,"status":"izin","cp":"","grade":""},{"student_id":14,"status":"hadir","cp":"Pseudocode","grade":"B"},{"student_id":15,"status":"hadir","cp":"Pseudocode","grade":"A"},{"student_id":16,"status":"hadir","cp":"Pseudocode","grade":"A"}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(3, 2, '2026-04-14', '14:50:00', '16:30:00', 'Algoritma - Perulangan', 'Konsep perulangan dalam algoritma.', 'terlambat',
 '[{"student_id":11,"status":"hadir","score":90,"notes":""},{"student_id":12,"status":"hadir","score":95,"notes":""},{"student_id":13,"status":"hadir","score":80,"notes":""},{"student_id":14,"status":"hadir","score":85,"notes":""},{"student_id":15,"status":"sakit","score":null,"notes":"Demam"},{"student_id":16,"status":"hadir","score":92,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(3, 2, '2026-04-14',
 '[{"student_id":11,"status":"hadir","cp":"Perulangan","grade":"A"},{"student_id":12,"status":"hadir","cp":"Perulangan","grade":"A"},{"student_id":13,"status":"hadir","cp":"Perulangan","grade":"B"},{"student_id":14,"status":"hadir","cp":"Perulangan","grade":"B"},{"student_id":15,"status":"sakit","cp":"","grade":""},{"student_id":16,"status":"hadir","cp":"Perulangan","grade":"A"}]', 'grade');

-- =============================================
-- Schedule 4: Coach Idho, Selasa (Previous 4 Weeks) NEW
-- Kelas 4-6 LVL 2 (students 17-20)
-- =============================================
-- ========================
-- P1 (2026-02-24)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(4, 1, '2026-02-24', '14:45:00', '16:30:00', 'Pengenalan Python & Setup', 'Instalasi Python dan pengenalan dasar.', 'tepat_waktu',
'[{"student_id":17,"status":"hadir","score":80,"notes":""},{"student_id":18,"status":"hadir","score":85,"notes":""},{"student_id":19,"status":"hadir","score":78,"notes":""},{"student_id":20,"status":"hadir","score":82,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(4, 1, '2026-02-24',
'[{"student_id":17,"status":"hadir","cp":"Python Setup","grade":"B"},{"student_id":18,"status":"hadir","cp":"Python Setup","grade":"B"},{"student_id":19,"status":"hadir","cp":"Python Setup","grade":"C"},{"student_id":20,"status":"hadir","cp":"Python Setup","grade":"B"}]',
'grade');
-- ========================
-- P2 (2026-03-03)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(4, 1, '2026-03-03', '14:47:00', '16:30:00', 'Python - Input Output', 'Belajar input dan output dasar.', 'terlambat',
'[{"student_id":17,"status":"hadir","score":85,"notes":""},{"student_id":18,"status":"hadir","score":88,"notes":""},{"student_id":19,"status":"hadir","score":80,"notes":""},{"student_id":20,"status":"izin","score":null,"notes":"Acara keluarga"}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(4, 1, '2026-03-03',
'[{"student_id":17,"status":"hadir","cp":"Python I/O","grade":"B"},{"student_id":18,"status":"hadir","cp":"Python I/O","grade":"A"},{"student_id":19,"status":"hadir","cp":"Python I/O","grade":"B"},{"student_id":20,"status":"izin","cp":"","grade":""}]',
'grade');
-- ========================
-- P3 (2026-03-10)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(4, 1, '2026-03-10', '14:45:00', '16:30:00', 'Python - Operator Dasar', 'Belajar operator aritmatika dan logika.', 'tepat_waktu',
'[{"student_id":17,"status":"hadir","score":88,"notes":""},{"student_id":18,"status":"hadir","score":92,"notes":""},{"student_id":19,"status":"sakit","score":null,"notes":"Flu"},{"student_id":20,"status":"hadir","score":85,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(4, 1, '2026-03-10',
'[{"student_id":17,"status":"hadir","cp":"Python Operator","grade":"B"},{"student_id":18,"status":"hadir","cp":"Python Operator","grade":"A"},{"student_id":19,"status":"sakit","cp":"","grade":""},{"student_id":20,"status":"hadir","cp":"Python Operator","grade":"B"}]',
'grade');
-- ========================
-- P4 (2026-03-17)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(4, 1, '2026-03-17', '14:50:00', '16:30:00', 'Python - String & Manipulasi', 'Belajar string dan manipulasi teks.', 'terlambat',
'[{"student_id":17,"status":"hadir","score":90,"notes":""},{"student_id":18,"status":"hadir","score":95,"notes":""},{"student_id":19,"status":"hadir","score":85,"notes":""},{"student_id":20,"status":"hadir","score":88,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(4, 1, '2026-03-17',
'[{"student_id":17,"status":"hadir","cp":"Python String","grade":"A"},{"student_id":18,"status":"hadir","cp":"Python String","grade":"A"},{"student_id":19,"status":"hadir","cp":"Python String","grade":"B"},{"student_id":20,"status":"hadir","cp":"Python String","grade":"B"}]',
'grade');

-- =============================================
-- Schedule 4: Coach Idho, Selasa, Kelas 4-6 LVL 2 (students 17-20)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(4, 1, '2026-03-24', '14:50:00', '16:30:00', 'Python untuk Pemula - Print', 'Instalasi Python dan latihan print.', 'terlambat',
 '[{"student_id":17,"status":"hadir","score":85,"notes":""},{"student_id":18,"status":"hadir","score":90,"notes":""},{"student_id":19,"status":"hadir","score":78,"notes":""},{"student_id":20,"status":"sakit","score":null,"notes":"Demam"}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(4, 1, '2026-03-24',
 '[{"student_id":17,"status":"hadir","cp":"Python - Print","grade":"B"},{"student_id":18,"status":"hadir","cp":"Python - Print","grade":"A"},{"student_id":19,"status":"hadir","cp":"Python - Print","grade":"C"},{"student_id":20,"status":"sakit","cp":"","grade":""}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(4, 1, '2026-03-31', '14:45:00', '16:30:00', 'Python - Variable dan Tipe Data', 'Belajar variable dan tipe data.', 'tepat_waktu',
 '[{"student_id":17,"status":"hadir","score":88,"notes":""},{"student_id":18,"status":"hadir","score":92,"notes":""},{"student_id":19,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":20,"status":"hadir","score":82,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(4, 1, '2026-03-31',
 '[{"student_id":17,"status":"hadir","cp":"Python - Variable","grade":"B"},{"student_id":18,"status":"hadir","cp":"Python - Variable","grade":"A"},{"student_id":19,"status":"izin","cp":"","grade":""},{"student_id":20,"status":"hadir","cp":"Python - Variable","grade":"B"}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(4, 1, '2026-04-07', '14:45:00', '16:30:00', 'Python - Kondisional If-Else', 'Belajar percabangan if-else.', 'tepat_waktu',
 '[{"student_id":17,"status":"hadir","score":90,"notes":""},{"student_id":18,"status":"hadir","score":95,"notes":""},{"student_id":19,"status":"hadir","score":82,"notes":""},{"student_id":20,"status":"hadir","score":88,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(4, 1, '2026-04-07',
 '[{"student_id":17,"status":"hadir","cp":"Python - If-Else","grade":"A"},{"student_id":18,"status":"hadir","cp":"Python - If-Else","grade":"A"},{"student_id":19,"status":"hadir","cp":"Python - If-Else","grade":"B"},{"student_id":20,"status":"hadir","cp":"Python - If-Else","grade":"B"}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(4, 1, '2026-04-14', '14:48:00', '16:30:00', 'Python - Perulangan For', 'Latihan perulangan for loop.', 'terlambat',
 '[{"student_id":17,"status":"hadir","score":92,"notes":""},{"student_id":18,"status":"hadir","score":95,"notes":""},{"student_id":19,"status":"hadir","score":85,"notes":""},{"student_id":20,"status":"izin","score":null,"notes":"Kontrol dokter"}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(4, 1, '2026-04-14',
 '[{"student_id":17,"status":"hadir","cp":"Python - For Loop","grade":"A"},{"student_id":18,"status":"hadir","cp":"Python - For Loop","grade":"A"},{"student_id":19,"status":"hadir","cp":"Python - For Loop","grade":"B"},{"student_id":20,"status":"izin","cp":"","grade":""}]', 'grade');

-- =============================================
-- Schedule 5: Coach Arham, Selasa (Previous 4 Weeks) NEW
-- Level Umum (students 21-26)
-- =============================================
-- ========================
-- P1 (2026-02-24)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(5, 3, '2026-02-24', '13:00:00', '15:10:00', 'Pengenalan Robotika', 'Pengantar dunia robotika.', 'tepat_waktu',
'[{"student_id":21,"status":"hadir","score":80,"notes":""},{"student_id":22,"status":"hadir","score":85,"notes":""},{"student_id":23,"status":"hadir","score":78,"notes":""},{"student_id":24,"status":"hadir","score":75,"notes":""},{"student_id":25,"status":"hadir","score":82,"notes":""},{"student_id":26,"status":"hadir","score":88,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(5, 3, '2026-02-24',
'[{"student_id":21,"status":"hadir","cp":"Intro Robotika","grade":"B"},{"student_id":22,"status":"hadir","cp":"Intro Robotika","grade":"B"},{"student_id":23,"status":"hadir","cp":"Intro Robotika","grade":"C"},{"student_id":24,"status":"hadir","cp":"Intro Robotika","grade":"C"},{"student_id":25,"status":"hadir","cp":"Intro Robotika","grade":"B"},{"student_id":26,"status":"hadir","cp":"Intro Robotika","grade":"A"}]',
'grade');
-- ========================
-- P2 (2026-03-03)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(5, 3, '2026-03-03', '13:05:00', '15:10:00', 'Jenis Robot dan Fungsinya', 'Belajar jenis robot.', 'tepat_waktu',
'[{"student_id":21,"status":"hadir","score":85,"notes":""},{"student_id":22,"status":"hadir","score":90,"notes":""},{"student_id":23,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":24,"status":"hadir","score":80,"notes":""},{"student_id":25,"status":"hadir","score":85,"notes":""},{"student_id":26,"status":"hadir","score":90,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(5, 3, '2026-03-03',
'[{"student_id":21,"status":"hadir","cp":"Jenis Robot","grade":"B"},{"student_id":22,"status":"hadir","cp":"Jenis Robot","grade":"A"},{"student_id":23,"status":"izin","cp":"","grade":""},{"student_id":24,"status":"hadir","cp":"Jenis Robot","grade":"B"},{"student_id":25,"status":"hadir","cp":"Jenis Robot","grade":"B"},{"student_id":26,"status":"hadir","cp":"Jenis Robot","grade":"A"}]',
'grade');
-- ========================
-- P3 (2026-03-10)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(5, 3, '2026-03-10', '13:08:00', '15:10:00', 'Dasar Elektronika', 'Pengenalan arus dan komponen elektronik.', 'tepat_waktu',
'[{"student_id":21,"status":"hadir","score":88,"notes":""},{"student_id":22,"status":"hadir","score":92,"notes":""},{"student_id":23,"status":"hadir","score":85,"notes":""},{"student_id":24,"status":"hadir","score":78,"notes":""},{"student_id":25,"status":"sakit","score":null,"notes":"Flu"},{"student_id":26,"status":"hadir","score":90,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(5, 3, '2026-03-10',
'[{"student_id":21,"status":"hadir","cp":"Elektronika Dasar","grade":"B"},{"student_id":22,"status":"hadir","cp":"Elektronika Dasar","grade":"A"},{"student_id":23,"status":"hadir","cp":"Elektronika Dasar","grade":"B"},{"student_id":24,"status":"hadir","cp":"Elektronika Dasar","grade":"C"},{"student_id":25,"status":"sakit","cp":"","grade":""},{"student_id":26,"status":"hadir","cp":"Elektronika Dasar","grade":"A"}]',
'grade');
-- ========================
-- P4 (2026-03-17)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(5, 3, '2026-03-17', '13:12:00', '15:10:00', 'Penggunaan Breadboard', 'Latihan merangkai di breadboard.', 'terlambat',
'[{"student_id":21,"status":"hadir","score":90,"notes":""},{"student_id":22,"status":"hadir","score":95,"notes":""},{"student_id":23,"status":"hadir","score":88,"notes":""},{"student_id":24,"status":"hadir","score":82,"notes":""},{"student_id":25,"status":"hadir","score":90,"notes":""},{"student_id":26,"status":"izin","score":null,"notes":"Kegiatan sekolah"}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(5, 3, '2026-03-17',
'[{"student_id":21,"status":"hadir","cp":"Breadboard","grade":"A"},{"student_id":22,"status":"hadir","cp":"Breadboard","grade":"A"},{"student_id":23,"status":"hadir","cp":"Breadboard","grade":"B"},{"student_id":24,"status":"hadir","cp":"Breadboard","grade":"B"},{"student_id":25,"status":"hadir","cp":"Breadboard","grade":"A"},{"student_id":26,"status":"izin","cp":"","grade":""}]',
'grade');

-- =============================================
-- Schedule 5: Coach Arham, Selasa, Level Umum (students 21-26)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, documentation, coach_status, attendance_data, activity_type) VALUES
(5, 3, '2026-03-24', '13:05:00', '15:10:00', 'Robotika Dasar - Komponen', 'Pengenalan komponen robot.', 'uploads/documentation/doc_3_5_20260324_130500.jpg', 'tepat_waktu',
 '[{"student_id":21,"status":"hadir","score":88,"notes":""},{"student_id":22,"status":"hadir","score":92,"notes":""},{"student_id":23,"status":"sakit","score":null,"notes":"Flu"},{"student_id":24,"status":"hadir","score":78,"notes":""},{"student_id":25,"status":"hadir","score":85,"notes":""},{"student_id":26,"status":"hadir","score":90,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(5, 3, '2026-03-24',
 '[{"student_id":21,"status":"hadir","cp":"Robotika - Komponen","grade":"B"},{"student_id":22,"status":"hadir","cp":"Robotika - Komponen","grade":"A"},{"student_id":23,"status":"sakit","cp":"","grade":""},{"student_id":24,"status":"hadir","cp":"Robotika - Komponen","grade":"C"},{"student_id":25,"status":"hadir","cp":"Robotika - Komponen","grade":"B"},{"student_id":26,"status":"hadir","cp":"Robotika - Komponen","grade":"A"}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(5, 3, '2026-03-31', '13:10:00', '15:10:00', 'Robotika - Perakitan', 'Perakitan robot sederhana.', 'tepat_waktu',
 '[{"student_id":21,"status":"hadir","score":90,"notes":""},{"student_id":22,"status":"hadir","score":95,"notes":""},{"student_id":23,"status":"hadir","score":82,"notes":""},{"student_id":24,"status":"hadir","score":85,"notes":""},{"student_id":25,"status":"hadir","score":88,"notes":""},{"student_id":26,"status":"izin","score":null,"notes":"Acara sekolah"}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(5, 3, '2026-03-31',
 '[{"student_id":21,"status":"hadir","cp":"Robotika - Perakitan","grade":"A"},{"student_id":22,"status":"hadir","cp":"Robotika - Perakitan","grade":"A"},{"student_id":23,"status":"hadir","cp":"Robotika - Perakitan","grade":"B"},{"student_id":24,"status":"hadir","cp":"Robotika - Perakitan","grade":"B"},{"student_id":25,"status":"hadir","cp":"Robotika - Perakitan","grade":"B"},{"student_id":26,"status":"izin","cp":"","grade":""}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(5, 3, '2026-04-07', '13:10:00', '15:10:00', 'Robotika - Sensor Dasar', 'Pengenalan sensor ultrasonik dan infrared.', 'tepat_waktu',
 '[{"student_id":21,"status":"hadir","score":92,"notes":""},{"student_id":22,"status":"hadir","score":90,"notes":""},{"student_id":23,"status":"hadir","score":85,"notes":""},{"student_id":24,"status":"izin","score":null,"notes":"Lomba sekolah"},{"student_id":25,"status":"hadir","score":88,"notes":""},{"student_id":26,"status":"hadir","score":92,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(5, 3, '2026-04-07',
 '[{"student_id":21,"status":"hadir","cp":"Sensor Dasar","grade":"A"},{"student_id":22,"status":"hadir","cp":"Sensor Dasar","grade":"A"},{"student_id":23,"status":"hadir","cp":"Sensor Dasar","grade":"B"},{"student_id":24,"status":"izin","cp":"","grade":""},{"student_id":25,"status":"hadir","cp":"Sensor Dasar","grade":"B"},{"student_id":26,"status":"hadir","cp":"Sensor Dasar","grade":"A"}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(5, 3, '2026-04-14', '13:15:00', '15:10:00', 'Robotika - Pemrograman Motor', 'Pemrograman motor DC dan servo.', 'terlambat',
 '[{"student_id":21,"status":"hadir","score":90,"notes":""},{"student_id":22,"status":"sakit","score":null,"notes":"Demam"},{"student_id":23,"status":"hadir","score":88,"notes":""},{"student_id":24,"status":"hadir","score":82,"notes":""},{"student_id":25,"status":"hadir","score":90,"notes":""},{"student_id":26,"status":"hadir","score":95,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(5, 3, '2026-04-14',
 '[{"student_id":21,"status":"hadir","cp":"Motor DC & Servo","grade":"A"},{"student_id":22,"status":"sakit","cp":"","grade":""},{"student_id":23,"status":"hadir","cp":"Motor DC & Servo","grade":"B"},{"student_id":24,"status":"hadir","cp":"Motor DC & Servo","grade":"B"},{"student_id":25,"status":"hadir","cp":"Motor DC & Servo","grade":"A"},{"student_id":26,"status":"hadir","cp":"Motor DC & Servo","grade":"A"}]', 'grade');

-- =============================================
-- Schedule 6: Coach Farhan, Rabu (Previous 4 Weeks) NEW
-- Level 1 SMP (students 27-31)
-- =============================================
-- ========================
-- P1 (2026-02-25)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(6, 4, '2026-02-25', '14:40:00', '16:45:00', 'Pengenalan Web Development', 'Pengantar dunia web.', 'tepat_waktu',
'[{"student_id":27,"status":"hadir","score":82,"notes":""},{"student_id":28,"status":"hadir","score":85,"notes":""},{"student_id":29,"status":"hadir","score":78,"notes":""},{"student_id":30,"status":"hadir","score":80,"notes":""},{"student_id":31,"status":"hadir","score":84,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(6, 4, '2026-02-25',
'[{"student_id":27,"status":"hadir","cp":"Intro Web","grade":"B"},{"student_id":28,"status":"hadir","cp":"Intro Web","grade":"B"},{"student_id":29,"status":"hadir","cp":"Intro Web","grade":"C"},{"student_id":30,"status":"hadir","cp":"Intro Web","grade":"B"},{"student_id":31,"status":"hadir","cp":"Intro Web","grade":"B"}]',
'grade');
-- ========================
-- P2 (2026-03-04)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(6, 4, '2026-03-04', '14:45:00', '16:45:00', 'Struktur HTML & Tag Dasar', 'Belajar tag HTML.', 'tepat_waktu',
'[{"student_id":27,"status":"hadir","score":85,"notes":""},{"student_id":28,"status":"hadir","score":88,"notes":""},{"student_id":29,"status":"izin","score":null,"notes":"Acara sekolah"},{"student_id":30,"status":"hadir","score":82,"notes":""},{"student_id":31,"status":"hadir","score":86,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(6, 4, '2026-03-04',
'[{"student_id":27,"status":"hadir","cp":"HTML Tag","grade":"B"},{"student_id":28,"status":"hadir","cp":"HTML Tag","grade":"B"},{"student_id":29,"status":"izin","cp":"","grade":""},{"student_id":30,"status":"hadir","cp":"HTML Tag","grade":"B"},{"student_id":31,"status":"hadir","cp":"HTML Tag","grade":"A"}]',
'grade');
-- ========================
-- P3 (2026-03-11)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(6, 4, '2026-03-11', '14:45:00', '16:45:00', 'HTML Form & Input', 'Belajar membuat form.', 'tepat_waktu',
'[{"student_id":27,"status":"hadir","score":88,"notes":""},{"student_id":28,"status":"hadir","score":90,"notes":""},{"student_id":29,"status":"hadir","score":82,"notes":""},{"student_id":30,"status":"sakit","score":null,"notes":"Flu"},{"student_id":31,"status":"hadir","score":89,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(6, 4, '2026-03-11',
'[{"student_id":27,"status":"hadir","cp":"HTML Form","grade":"A"},{"student_id":28,"status":"hadir","cp":"HTML Form","grade":"A"},{"student_id":29,"status":"hadir","cp":"HTML Form","grade":"B"},{"student_id":30,"status":"sakit","cp":"","grade":""},{"student_id":31,"status":"hadir","cp":"HTML Form","grade":"A"}]',
'grade');
-- ========================
-- P4 (2026-03-18)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(6, 4, '2026-03-18', '14:48:00', '16:45:00', 'CSS Dasar - Selector & Color', 'Belajar selector CSS.', 'terlambat',
'[{"student_id":27,"status":"hadir","score":90,"notes":""},{"student_id":28,"status":"hadir","score":92,"notes":""},{"student_id":29,"status":"hadir","score":85,"notes":""},{"student_id":30,"status":"hadir","score":88,"notes":""},{"student_id":31,"status":"izin","score":null,"notes":"Acara keluarga"}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(6, 4, '2026-03-18',
'[{"student_id":27,"status":"hadir","cp":"CSS Dasar","grade":"A"},{"student_id":28,"status":"hadir","cp":"CSS Dasar","grade":"A"},{"student_id":29,"status":"hadir","cp":"CSS Dasar","grade":"B"},{"student_id":30,"status":"hadir","cp":"CSS Dasar","grade":"B"},{"student_id":31,"status":"izin","cp":"","grade":""}]',
'grade');

-- =============================================
-- Schedule 6: Coach Farhan, Rabu, Level 1 SMP (students 27-31)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(6, 4, '2026-03-25', '14:45:00', '16:45:00', 'Web Development - HTML Dasar', 'Belajar HTML dasar.', 'tepat_waktu',
 '[{"student_id":27,"status":"hadir","score":90,"notes":""},{"student_id":28,"status":"hadir","score":85,"notes":""},{"student_id":29,"status":"hadir","score":78,"notes":""},{"student_id":30,"status":"izin","score":null,"notes":"Lomba"},{"student_id":31,"status":"hadir","score":82,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(6, 4, '2026-03-25',
 '[{"student_id":27,"status":"hadir","cp":"HTML Dasar","grade":"A"},{"student_id":28,"status":"hadir","cp":"HTML Dasar","grade":"B"},{"student_id":29,"status":"hadir","cp":"HTML Dasar","grade":"C"},{"student_id":30,"status":"izin","cp":"","grade":""},{"student_id":31,"status":"hadir","cp":"HTML Dasar","grade":"B"}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(6, 4, '2026-04-01', '14:45:00', '16:45:00', 'CSS Styling Dasar', 'CSS styling dasar.', 'tepat_waktu',
 '[{"student_id":27,"status":"hadir","score":92,"notes":""},{"student_id":28,"status":"hadir","score":88,"notes":""},{"student_id":29,"status":"sakit","score":null,"notes":"Flu"},{"student_id":30,"status":"hadir","score":85,"notes":""},{"student_id":31,"status":"hadir","score":90,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(6, 4, '2026-04-01',
 '[{"student_id":27,"status":"hadir","cp":"CSS Styling","grade":"A"},{"student_id":28,"status":"hadir","cp":"CSS Styling","grade":"B"},{"student_id":29,"status":"sakit","cp":"","grade":""},{"student_id":30,"status":"hadir","cp":"CSS Styling","grade":"B"},{"student_id":31,"status":"hadir","cp":"CSS Styling","grade":"A"}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(6, 4, '2026-04-08', '14:45:00', '16:45:00', 'JavaScript Dasar - Variabel', 'Pengenalan JavaScript dan variabel.', 'tepat_waktu',
 '[{"student_id":27,"status":"hadir","score":88,"notes":""},{"student_id":28,"status":"hadir","score":90,"notes":""},{"student_id":29,"status":"hadir","score":82,"notes":""},{"student_id":30,"status":"hadir","score":85,"notes":""},{"student_id":31,"status":"hadir","score":92,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(6, 4, '2026-04-08',
 '[{"student_id":27,"status":"hadir","cp":"JavaScript Dasar","grade":"A"},{"student_id":28,"status":"hadir","cp":"JavaScript Dasar","grade":"B"},{"student_id":29,"status":"hadir","cp":"JavaScript Dasar","grade":"B"},{"student_id":30,"status":"hadir","cp":"JavaScript Dasar","grade":"B"},{"student_id":31,"status":"hadir","cp":"JavaScript Dasar","grade":"A"}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(6, 4, '2026-04-15', '14:48:00', '16:45:00', 'JavaScript - DOM Manipulation', 'Manipulasi DOM dengan JavaScript.', 'terlambat',
 '[{"student_id":27,"status":"hadir","score":90,"notes":""},{"student_id":28,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":29,"status":"hadir","score":85,"notes":""},{"student_id":30,"status":"hadir","score":88,"notes":""},{"student_id":31,"status":"hadir","score":95,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(6, 4, '2026-04-15',
 '[{"student_id":27,"status":"hadir","cp":"DOM Manipulation","grade":"A"},{"student_id":28,"status":"izin","cp":"","grade":""},{"student_id":29,"status":"hadir","cp":"DOM Manipulation","grade":"B"},{"student_id":30,"status":"hadir","cp":"DOM Manipulation","grade":"B"},{"student_id":31,"status":"hadir","cp":"DOM Manipulation","grade":"A"}]', 'grade');

-- =============================================
-- Schedule 7: Coach Arham, Kamis (Previous 4 Weeks) NEW
-- Kelas 3-6 LVL 1 (students 32-37)
-- =============================================
-- ========================
-- P1 (2026-02-26)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(7, 3, '2026-02-26', '16:00:00', '17:15:00', 'Logika Dasar Permainan', 'Pengenalan logika melalui permainan.', 'tepat_waktu',
'[{"student_id":32,"status":"hadir","score":78,"notes":""},{"student_id":33,"status":"hadir","score":85,"notes":""},{"student_id":34,"status":"hadir","score":72,"notes":""},{"student_id":35,"status":"hadir","score":80,"notes":""},{"student_id":36,"status":"hadir","score":82,"notes":""},{"student_id":37,"status":"hadir","score":88,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(7, 3, '2026-02-26',
'[{"student_id":32,"status":"hadir","cp":"Logika Permainan","grade":"C"},{"student_id":33,"status":"hadir","cp":"Logika Permainan","grade":"B"},{"student_id":34,"status":"hadir","cp":"Logika Permainan","grade":"C"},{"student_id":35,"status":"hadir","cp":"Logika Permainan","grade":"B"},{"student_id":36,"status":"hadir","cp":"Logika Permainan","grade":"B"},{"student_id":37,"status":"hadir","cp":"Logika Permainan","grade":"A"}]',
'grade');
-- ========================
-- P2 (2026-03-05)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(7, 3, '2026-03-05', '16:00:00', '17:15:00', 'Urutan Langkah (Sequence)', 'Latihan langkah berurutan.', 'tepat_waktu',
'[{"student_id":32,"status":"hadir","score":82,"notes":""},{"student_id":33,"status":"hadir","score":88,"notes":""},{"student_id":34,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":35,"status":"hadir","score":78,"notes":""},{"student_id":36,"status":"hadir","score":85,"notes":""},{"student_id":37,"status":"hadir","score":90,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(7, 3, '2026-03-05',
'[{"student_id":32,"status":"hadir","cp":"Sequence","grade":"B"},{"student_id":33,"status":"hadir","cp":"Sequence","grade":"B"},{"student_id":34,"status":"izin","cp":"","grade":""},{"student_id":35,"status":"hadir","cp":"Sequence","grade":"C"},{"student_id":36,"status":"hadir","cp":"Sequence","grade":"B"},{"student_id":37,"status":"hadir","cp":"Sequence","grade":"A"}]',
'grade');
-- ========================
-- P3 (2026-03-12)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(7, 3, '2026-03-12', '16:02:00', '17:15:00', 'Percabangan Sederhana', 'Konsep pilihan dalam algoritma.', 'terlambat',
'[{"student_id":32,"status":"hadir","score":85,"notes":""},{"student_id":33,"status":"hadir","score":90,"notes":""},{"student_id":34,"status":"hadir","score":80,"notes":""},{"student_id":35,"status":"sakit","score":null,"notes":"Flu"},{"student_id":36,"status":"hadir","score":86,"notes":""},{"student_id":37,"status":"hadir","score":92,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(7, 3, '2026-03-12',
'[{"student_id":32,"status":"hadir","cp":"Percabangan","grade":"B"},{"student_id":33,"status":"hadir","cp":"Percabangan","grade":"A"},{"student_id":34,"status":"hadir","cp":"Percabangan","grade":"B"},{"student_id":35,"status":"sakit","cp":"","grade":""},{"student_id":36,"status":"hadir","cp":"Percabangan","grade":"B"},{"student_id":37,"status":"hadir","cp":"Percabangan","grade":"A"}]',
'grade');
-- ========================
-- P4 (2026-03-19)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(7, 3, '2026-03-19', '16:05:00', '17:15:00', 'Perulangan Dasar', 'Latihan pengulangan sederhana.', 'terlambat',
'[{"student_id":32,"status":"hadir","score":88,"notes":""},{"student_id":33,"status":"hadir","score":92,"notes":""},{"student_id":34,"status":"hadir","score":82,"notes":""},{"student_id":35,"status":"hadir","score":85,"notes":""},{"student_id":36,"status":"izin","score":null,"notes":"Kegiatan sekolah"},{"student_id":37,"status":"hadir","score":90,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(7, 3, '2026-03-19',
'[{"student_id":32,"status":"hadir","cp":"Perulangan","grade":"B"},{"student_id":33,"status":"hadir","cp":"Perulangan","grade":"A"},{"student_id":34,"status":"hadir","cp":"Perulangan","grade":"B"},{"student_id":35,"status":"hadir","cp":"Perulangan","grade":"B"},{"student_id":36,"status":"izin","cp":"","grade":""},{"student_id":37,"status":"hadir","cp":"Perulangan","grade":"A"}]',
'grade');

-- =============================================
-- Schedule 7: Coach Arham, Kamis, Kelas 3-6 LVL 1 (students 32-37)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(7, 3, '2026-03-26', '16:05:00', '17:15:00', 'Algoritma Sederhana - Permainan', 'Latihan algoritma dengan permainan.', 'terlambat',
 '[{"student_id":32,"status":"hadir","score":80,"notes":""},{"student_id":33,"status":"hadir","score":88,"notes":""},{"student_id":34,"status":"hadir","score":75,"notes":""},{"student_id":35,"status":"sakit","score":null,"notes":"Demam"},{"student_id":36,"status":"hadir","score":82,"notes":""},{"student_id":37,"status":"hadir","score":90,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(7, 3, '2026-03-26',
 '[{"student_id":32,"status":"hadir","cp":"Algoritma Permainan","grade":"B"},{"student_id":33,"status":"hadir","cp":"Algoritma Permainan","grade":"B"},{"student_id":34,"status":"hadir","cp":"Algoritma Permainan","grade":"C"},{"student_id":35,"status":"sakit","cp":"","grade":""},{"student_id":36,"status":"hadir","cp":"Algoritma Permainan","grade":"B"},{"student_id":37,"status":"hadir","cp":"Algoritma Permainan","grade":"A"}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(7, 3, '2026-04-02', '16:00:00', '17:15:00', 'Algoritma - Pengurutan Sederhana', 'Latihan sorting manual dengan kartu.', 'tepat_waktu',
 '[{"student_id":32,"status":"hadir","score":85,"notes":""},{"student_id":33,"status":"hadir","score":90,"notes":""},{"student_id":34,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":35,"status":"hadir","score":78,"notes":""},{"student_id":36,"status":"hadir","score":88,"notes":""},{"student_id":37,"status":"hadir","score":92,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(7, 3, '2026-04-02',
 '[{"student_id":32,"status":"hadir","cp":"Sorting Sederhana","grade":"B"},{"student_id":33,"status":"hadir","cp":"Sorting Sederhana","grade":"A"},{"student_id":34,"status":"izin","cp":"","grade":""},{"student_id":35,"status":"hadir","cp":"Sorting Sederhana","grade":"C"},{"student_id":36,"status":"hadir","cp":"Sorting Sederhana","grade":"B"},{"student_id":37,"status":"hadir","cp":"Sorting Sederhana","grade":"A"}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(7, 3, '2026-04-09', '16:00:00', '17:15:00', 'Algoritma - Pencarian Sederhana', 'Latihan pencarian linear dengan kartu.', 'tepat_waktu',
 '[{"student_id":32,"status":"hadir","score":88,"notes":""},{"student_id":33,"status":"hadir","score":92,"notes":""},{"student_id":34,"status":"hadir","score":80,"notes":""},{"student_id":35,"status":"hadir","score":82,"notes":""},{"student_id":36,"status":"sakit","score":null,"notes":"Batuk"},{"student_id":37,"status":"hadir","score":90,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(7, 3, '2026-04-09',
 '[{"student_id":32,"status":"hadir","cp":"Pencarian Linear","grade":"B"},{"student_id":33,"status":"hadir","cp":"Pencarian Linear","grade":"A"},{"student_id":34,"status":"hadir","cp":"Pencarian Linear","grade":"B"},{"student_id":35,"status":"hadir","cp":"Pencarian Linear","grade":"B"},{"student_id":36,"status":"sakit","cp":"","grade":""},{"student_id":37,"status":"hadir","cp":"Pencarian Linear","grade":"A"}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(7, 3, '2026-04-16', '16:00:00', '17:15:00', 'Algoritma - Pattern Recognition', 'Latihan mengenali pola dalam data.', 'tepat_waktu',
 '[{"student_id":32,"status":"hadir","score":90,"notes":""},{"student_id":33,"status":"hadir","score":95,"notes":""},{"student_id":34,"status":"hadir","score":85,"notes":""},{"student_id":35,"status":"izin","score":null,"notes":"Acara sekolah"},{"student_id":36,"status":"hadir","score":88,"notes":""},{"student_id":37,"status":"hadir","score":92,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(7, 3, '2026-04-16',
 '[{"student_id":32,"status":"hadir","cp":"Pattern Recognition","grade":"A"},{"student_id":33,"status":"hadir","cp":"Pattern Recognition","grade":"A"},{"student_id":34,"status":"hadir","cp":"Pattern Recognition","grade":"B"},{"student_id":35,"status":"izin","cp":"","grade":""},{"student_id":36,"status":"hadir","cp":"Pattern Recognition","grade":"B"},{"student_id":37,"status":"hadir","cp":"Pattern Recognition","grade":"A"}]', 'grade');

-- =============================================
-- Schedule 8: Coach Tatia, Kamis (Previous 4 Weeks) NEW
-- Kelas 3-6 LVL 2 (students 38-41)
-- =============================================
-- ========================
-- P1 (2026-02-26)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(8, 5, '2026-02-26', '15:55:00', '17:15:00', 'Scratch - Gerakan Dasar', 'Belajar gerakan sprite dasar.', 'tepat_waktu',
'[{"student_id":38,"status":"hadir","score":82,"notes":""},{"student_id":39,"status":"hadir","score":88,"notes":""},{"student_id":40,"status":"hadir","score":75,"notes":""},{"student_id":41,"status":"hadir","score":80,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(8, 5, '2026-02-26',
'[{"student_id":38,"status":"hadir","cp":"Gerakan Sprite","grade":"B"},{"student_id":39,"status":"hadir","cp":"Gerakan Sprite","grade":"B"},{"student_id":40,"status":"hadir","cp":"Gerakan Sprite","grade":"C"},{"student_id":41,"status":"hadir","cp":"Gerakan Sprite","grade":"B"}]',
'grade');
-- ========================
-- P2 (2026-03-05)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(8, 5, '2026-03-05', '16:00:00', '17:15:00', 'Scratch - Event dan Kontrol', 'Menggunakan event dan kontrol.', 'tepat_waktu',
'[{"student_id":38,"status":"hadir","score":85,"notes":""},{"student_id":39,"status":"hadir","score":90,"notes":""},{"student_id":40,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":41,"status":"hadir","score":82,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(8, 5, '2026-03-05',
'[{"student_id":38,"status":"hadir","cp":"Event & Kontrol","grade":"B"},{"student_id":39,"status":"hadir","cp":"Event & Kontrol","grade":"A"},{"student_id":40,"status":"izin","cp":"","grade":""},{"student_id":41,"status":"hadir","cp":"Event & Kontrol","grade":"B"}]',
'grade');
-- ========================
-- P3 (2026-03-12)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(8, 5, '2026-03-12', '16:02:00', '17:15:00', 'Scratch - Interaksi Sprite', 'Interaksi antar sprite.', 'terlambat',
'[{"student_id":38,"status":"hadir","score":88,"notes":""},{"student_id":39,"status":"hadir","score":92,"notes":""},{"student_id":40,"status":"hadir","score":80,"notes":""},{"student_id":41,"status":"sakit","score":null,"notes":"Flu"}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(8, 5, '2026-03-12',
'[{"student_id":38,"status":"hadir","cp":"Interaksi Sprite","grade":"B"},{"student_id":39,"status":"hadir","cp":"Interaksi Sprite","grade":"A"},{"student_id":40,"status":"hadir","cp":"Interaksi Sprite","grade":"B"},{"student_id":41,"status":"sakit","cp":"","grade":""}]',
'grade');
-- ========================
-- P4 (2026-03-19)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(8, 5, '2026-03-19', '16:00:00', '17:15:00', 'Scratch - Mini Game Sederhana', 'Membuat mini game sederhana.', 'tepat_waktu',
'[{"student_id":38,"status":"hadir","score":90,"notes":""},{"student_id":39,"status":"hadir","score":94,"notes":""},{"student_id":40,"status":"hadir","score":82,"notes":""},{"student_id":41,"status":"izin","score":null,"notes":"Acara sekolah"}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(8, 5, '2026-03-19',
'[{"student_id":38,"status":"hadir","cp":"Mini Game","grade":"A"},{"student_id":39,"status":"hadir","cp":"Mini Game","grade":"A"},{"student_id":40,"status":"hadir","cp":"Mini Game","grade":"B"},{"student_id":41,"status":"izin","cp":"","grade":""}]',
'grade');

-- =============================================
-- Schedule 8: Coach Tatia, Kamis, Kelas 3-6 LVL 2 (students 38-41)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(8, 5, '2026-03-26', '15:55:00', '17:15:00', 'Game Development - Scratch', 'Membuat game sederhana di Scratch.', 'tepat_waktu',
 '[{"student_id":38,"status":"hadir","score":88,"notes":""},{"student_id":39,"status":"hadir","score":95,"notes":""},{"student_id":40,"status":"hadir","score":72,"notes":""},{"student_id":41,"status":"hadir","score":85,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(8, 5, '2026-03-26',
 '[{"student_id":38,"status":"hadir","cp":"Game Scratch","grade":"B"},{"student_id":39,"status":"hadir","cp":"Game Scratch","grade":"A"},{"student_id":40,"status":"hadir","cp":"Game Scratch","grade":"C"},{"student_id":41,"status":"hadir","cp":"Game Scratch","grade":"B"}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(8, 5, '2026-04-02', '16:00:00', '17:15:00', 'Scratch - Animasi Karakter', 'Membuat animasi karakter berjalan.', 'tepat_waktu',
 '[{"student_id":38,"status":"hadir","score":90,"notes":""},{"student_id":39,"status":"sakit","score":null,"notes":"Flu"},{"student_id":40,"status":"hadir","score":80,"notes":""},{"student_id":41,"status":"hadir","score":88,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(8, 5, '2026-04-02',
 '[{"student_id":38,"status":"hadir","cp":"Animasi Karakter","grade":"A"},{"student_id":39,"status":"sakit","cp":"","grade":""},{"student_id":40,"status":"hadir","cp":"Animasi Karakter","grade":"B"},{"student_id":41,"status":"hadir","cp":"Animasi Karakter","grade":"B"}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(8, 5, '2026-04-09', '16:00:00', '17:15:00', 'Scratch - Game Platformer', 'Membuat game platformer sederhana.', 'tepat_waktu',
 '[{"student_id":38,"status":"hadir","score":92,"notes":""},{"student_id":39,"status":"hadir","score":90,"notes":""},{"student_id":40,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":41,"status":"hadir","score":88,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(8, 5, '2026-04-09',
 '[{"student_id":38,"status":"hadir","cp":"Game Platformer","grade":"A"},{"student_id":39,"status":"hadir","cp":"Game Platformer","grade":"A"},{"student_id":40,"status":"izin","cp":"","grade":""},{"student_id":41,"status":"hadir","cp":"Game Platformer","grade":"B"}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(8, 5, '2026-04-16', '16:03:00', '17:15:00', 'Scratch - Project Akhir', 'Presentasi project akhir Scratch.', 'terlambat',
 '[{"student_id":38,"status":"hadir","score":95,"notes":""},{"student_id":39,"status":"hadir","score":92,"notes":""},{"student_id":40,"status":"hadir","score":85,"notes":""},{"student_id":41,"status":"sakit","score":null,"notes":"Demam"}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(8, 5, '2026-04-16',
 '[{"student_id":38,"status":"hadir","cp":"Project Akhir","grade":"A"},{"student_id":39,"status":"hadir","cp":"Project Akhir","grade":"A"},{"student_id":40,"status":"hadir","cp":"Project Akhir","grade":"B"},{"student_id":41,"status":"sakit","cp":"","grade":""}]', 'grade');

-- =============================================
-- Schedule 9: Coach Amel, Kamis (Previous 4 Weeks) NEW
-- Kelas Umum Kamis (students 42-46)
-- =============================================
-- ========================
-- P1 (2026-02-26)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(9, 6, '2026-02-26', '13:45:00', '15:30:00', 'Dasar Animasi - Pengertian & Contoh', 'Pengenalan konsep animasi.', 'tepat_waktu',
'[{"student_id":42,"status":"hadir","score":78,"notes":""},{"student_id":43,"status":"hadir","score":88,"notes":""},{"student_id":44,"status":"hadir","score":75,"notes":""},{"student_id":45,"status":"hadir","score":82,"notes":""},{"student_id":46,"status":"hadir","score":70,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(9, 6, '2026-02-26',
'[{"student_id":42,"status":"hadir","cp":"Dasar Animasi","grade":"C"},{"student_id":43,"status":"hadir","cp":"Dasar Animasi","grade":"B"},{"student_id":44,"status":"hadir","cp":"Dasar Animasi","grade":"C"},{"student_id":45,"status":"hadir","cp":"Dasar Animasi","grade":"B"},{"student_id":46,"status":"hadir","cp":"Dasar Animasi","grade":"C"}]',
'grade');
-- ========================
-- P2 (2026-03-05)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(9, 6, '2026-03-05', '13:50:00', '15:30:00', 'Prinsip Animasi - Timing', 'Belajar timing dalam animasi.', 'terlambat',
'[{"student_id":42,"status":"hadir","score":82,"notes":""},{"student_id":43,"status":"hadir","score":90,"notes":""},{"student_id":44,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":45,"status":"hadir","score":85,"notes":""},{"student_id":46,"status":"hadir","score":80,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(9, 6, '2026-03-05',
'[{"student_id":42,"status":"hadir","cp":"Timing","grade":"B"},{"student_id":43,"status":"hadir","cp":"Timing","grade":"A"},{"student_id":44,"status":"izin","cp":"","grade":""},{"student_id":45,"status":"hadir","cp":"Timing","grade":"B"},{"student_id":46,"status":"hadir","cp":"Timing","grade":"B"}]',
'grade');
-- ========================
-- P3 (2026-03-12)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(9, 6, '2026-03-12', '13:45:00', '15:30:00', 'Tools Animasi Digital', 'Pengenalan tools animasi.', 'tepat_waktu',
'[{"student_id":42,"status":"hadir","score":85,"notes":""},{"student_id":43,"status":"hadir","score":92,"notes":""},{"student_id":44,"status":"hadir","score":80,"notes":""},{"student_id":45,"status":"sakit","score":null,"notes":"Flu"},{"student_id":46,"status":"hadir","score":82,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(9, 6, '2026-03-12',
'[{"student_id":42,"status":"hadir","cp":"Tools Animasi","grade":"B"},{"student_id":43,"status":"hadir","cp":"Tools Animasi","grade":"A"},{"student_id":44,"status":"hadir","cp":"Tools Animasi","grade":"B"},{"student_id":45,"status":"sakit","cp":"","grade":""},{"student_id":46,"status":"hadir","cp":"Tools Animasi","grade":"B"}]',
'grade');
-- ========================
-- P4 (2026-03-19)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(9, 6, '2026-03-19', '13:45:00', '15:30:00', 'Latihan Gerakan Sederhana', 'Membuat gerakan animasi sederhana.', 'tepat_waktu',
'[{"student_id":42,"status":"hadir","score":88,"notes":""},{"student_id":43,"status":"hadir","score":94,"notes":""},{"student_id":44,"status":"hadir","score":82,"notes":""},{"student_id":45,"status":"hadir","score":90,"notes":""},{"student_id":46,"status":"izin","score":null,"notes":"Acara sekolah"}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(9, 6, '2026-03-19',
'[{"student_id":42,"status":"hadir","cp":"Latihan Animasi","grade":"B"},{"student_id":43,"status":"hadir","cp":"Latihan Animasi","grade":"A"},{"student_id":44,"status":"hadir","cp":"Latihan Animasi","grade":"B"},{"student_id":45,"status":"hadir","cp":"Latihan Animasi","grade":"A"},{"student_id":46,"status":"izin","cp":"","grade":""}]',
'grade');

-- =============================================
-- Schedule 9: Coach Amel, Kamis, Kelas Umum Kamis (students 42-46)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(9, 6, '2026-03-26', '13:45:00', '15:30:00', 'Animasi Digital - Frame by Frame', 'Pengenalan animasi frame-by-frame.', 'tepat_waktu',
 '[{"student_id":42,"status":"hadir","score":80,"notes":""},{"student_id":43,"status":"hadir","score":92,"notes":""},{"student_id":44,"status":"sakit","score":null,"notes":"Batuk"},{"student_id":45,"status":"hadir","score":88,"notes":""},{"student_id":46,"status":"hadir","score":75,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(9, 6, '2026-03-26',
 '[{"student_id":42,"status":"hadir","cp":"Animasi Frame","grade":"B"},{"student_id":43,"status":"hadir","cp":"Animasi Frame","grade":"A"},{"student_id":44,"status":"sakit","cp":"","grade":""},{"student_id":45,"status":"hadir","cp":"Animasi Frame","grade":"B"},{"student_id":46,"status":"hadir","cp":"Animasi Frame","grade":"C"}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(9, 6, '2026-04-02', '13:50:00', '15:30:00', 'Animasi GIF Sederhana', 'Membuat GIF animasi sederhana.', 'terlambat',
 '[{"student_id":42,"status":"hadir","score":85,"notes":""},{"student_id":43,"status":"hadir","score":90,"notes":""},{"student_id":44,"status":"hadir","score":78,"notes":""},{"student_id":45,"status":"izin","score":null,"notes":"Acara sekolah"},{"student_id":46,"status":"hadir","score":82,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(9, 6, '2026-04-02',
 '[{"student_id":42,"status":"hadir","cp":"Animasi GIF","grade":"B"},{"student_id":43,"status":"hadir","cp":"Animasi GIF","grade":"A"},{"student_id":44,"status":"hadir","cp":"Animasi GIF","grade":"C"},{"student_id":45,"status":"izin","cp":"","grade":""},{"student_id":46,"status":"hadir","cp":"Animasi GIF","grade":"B"}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(9, 6, '2026-04-09', '13:45:00', '15:30:00', 'Animasi - Tweening', 'Teknik tweening dalam animasi.', 'tepat_waktu',
 '[{"student_id":42,"status":"hadir","score":88,"notes":""},{"student_id":43,"status":"hadir","score":92,"notes":""},{"student_id":44,"status":"hadir","score":82,"notes":""},{"student_id":45,"status":"hadir","score":90,"notes":""},{"student_id":46,"status":"sakit","score":null,"notes":"Flu"}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(9, 6, '2026-04-09',
 '[{"student_id":42,"status":"hadir","cp":"Tweening","grade":"B"},{"student_id":43,"status":"hadir","cp":"Tweening","grade":"A"},{"student_id":44,"status":"hadir","cp":"Tweening","grade":"B"},{"student_id":45,"status":"hadir","cp":"Tweening","grade":"A"},{"student_id":46,"status":"sakit","cp":"","grade":""}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(9, 6, '2026-04-16', '13:45:00', '15:30:00', 'Animasi - Project Mini', 'Membuat project animasi mini.', 'tepat_waktu',
 '[{"student_id":42,"status":"hadir","score":90,"notes":""},{"student_id":43,"status":"hadir","score":95,"notes":""},{"student_id":44,"status":"hadir","score":85,"notes":""},{"student_id":45,"status":"hadir","score":92,"notes":""},{"student_id":46,"status":"hadir","score":88,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(9, 6, '2026-04-16',
 '[{"student_id":42,"status":"hadir","cp":"Project Animasi","grade":"A"},{"student_id":43,"status":"hadir","cp":"Project Animasi","grade":"A"},{"student_id":44,"status":"hadir","cp":"Project Animasi","grade":"B"},{"student_id":45,"status":"hadir","cp":"Project Animasi","grade":"A"},{"student_id":46,"status":"hadir","cp":"Project Animasi","grade":"B"}]', 'grade');

-- =============================================
-- Schedule 10: Coach Aan, Jumat (Previous 4 Weeks) NEW
-- Level Umum SMP (students 47-50)
-- =============================================
-- ========================
-- P1 (2026-02-27)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(10, 7, '2026-02-27', '13:30:00', '15:00:00', 'Logika Dasar Pemrograman', 'Pengenalan logika dasar.', 'tepat_waktu',
'[{"student_id":47,"status":"hadir","score":80,"notes":""},{"student_id":48,"status":"hadir","score":85,"notes":""},{"student_id":49,"status":"hadir","score":75,"notes":""},{"student_id":50,"status":"hadir","score":78,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(10, 7, '2026-02-27',
'[{"student_id":47,"status":"hadir","cp":"Logika Dasar","grade":"B"},{"student_id":48,"status":"hadir","cp":"Logika Dasar","grade":"B"},{"student_id":49,"status":"hadir","cp":"Logika Dasar","grade":"C"},{"student_id":50,"status":"hadir","cp":"Logika Dasar","grade":"C"}]',
'grade');
-- ========================
-- P2 (2026-03-06)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(10, 7, '2026-03-06', '13:32:00', '15:00:00', 'Array dan List Sederhana', 'Pengenalan array.', 'terlambat',
'[{"student_id":47,"status":"hadir","score":85,"notes":""},{"student_id":48,"status":"hadir","score":90,"notes":""},{"student_id":49,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":50,"status":"hadir","score":80,"notes":""}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(10, 7, '2026-03-06',
'[{"student_id":47,"status":"hadir","cp":"Array","grade":"B"},{"student_id":48,"status":"hadir","cp":"Array","grade":"A"},{"student_id":49,"status":"izin","cp":"","grade":""},{"student_id":50,"status":"hadir","cp":"Array","grade":"B"}]',
'grade');
-- ========================
-- P3 (2026-03-13)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(10, 7, '2026-03-13', '13:30:00', '15:00:00', 'Perbandingan Data', 'Latihan membandingkan nilai.', 'tepat_waktu',
'[{"student_id":47,"status":"hadir","score":88,"notes":""},{"student_id":48,"status":"hadir","score":92,"notes":""},{"student_id":49,"status":"hadir","score":82,"notes":""},{"student_id":50,"status":"sakit","score":null,"notes":"Flu"}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(10, 7, '2026-03-13',
'[{"student_id":47,"status":"hadir","cp":"Perbandingan","grade":"B"},{"student_id":48,"status":"hadir","cp":"Perbandingan","grade":"A"},{"student_id":49,"status":"hadir","cp":"Perbandingan","grade":"B"},{"student_id":50,"status":"sakit","cp":"","grade":""}]',
'grade');
-- ========================
-- P4 (2026-03-20)
-- ========================
-- Attendance
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(10, 7, '2026-03-20', '13:30:00', '15:00:00', 'Pencarian Sederhana', 'Latihan mencari data dalam list.', 'tepat_waktu',
'[{"student_id":47,"status":"hadir","score":90,"notes":""},{"student_id":48,"status":"hadir","score":94,"notes":""},{"student_id":49,"status":"hadir","score":85,"notes":""},{"student_id":50,"status":"izin","score":null,"notes":"Kegiatan sekolah"}]',
'activity');
-- Grade
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(10, 7, '2026-03-20',
'[{"student_id":47,"status":"hadir","cp":"Searching Dasar","grade":"A"},{"student_id":48,"status":"hadir","cp":"Searching Dasar","grade":"A"},{"student_id":49,"status":"hadir","cp":"Searching Dasar","grade":"B"},{"student_id":50,"status":"izin","cp":"","grade":""}]',
'grade');

-- =============================================
-- Schedule 10: Coach Aan, Jumat, Level Umum SMP (students 47-50)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(10, 7, '2026-03-27', '13:30:00', '15:00:00', 'Sorting Algorithm - Visualisasi', 'Sorting algorithm dengan visualisasi.', 'tepat_waktu',
 '[{"student_id":47,"status":"hadir","score":85,"notes":""},{"student_id":48,"status":"hadir","score":90,"notes":""},{"student_id":49,"status":"alpha","score":null,"notes":""},{"student_id":50,"status":"hadir","score":78,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(10, 7, '2026-03-27',
 '[{"student_id":47,"status":"hadir","cp":"Sorting Visualisasi","grade":"B"},{"student_id":48,"status":"hadir","cp":"Sorting Visualisasi","grade":"A"},{"student_id":49,"status":"alpha","cp":"","grade":""},{"student_id":50,"status":"hadir","cp":"Sorting Visualisasi","grade":"C"}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(10, 7, '2026-04-03', '13:33:00', '15:00:00', 'Searching Algorithm - Linear Search', 'Latihan linear search.', 'terlambat',
 '[{"student_id":47,"status":"hadir","score":88,"notes":""},{"student_id":48,"status":"sakit","score":null,"notes":"Demam"},{"student_id":49,"status":"hadir","score":80,"notes":""},{"student_id":50,"status":"hadir","score":85,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(10, 7, '2026-04-03',
 '[{"student_id":47,"status":"hadir","cp":"Linear Search","grade":"B"},{"student_id":48,"status":"sakit","cp":"","grade":""},{"student_id":49,"status":"hadir","cp":"Linear Search","grade":"B"},{"student_id":50,"status":"hadir","cp":"Linear Search","grade":"B"}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(10, 7, '2026-04-10', '13:30:00', '15:00:00', 'Binary Search', 'Konsep dan implementasi binary search.', 'tepat_waktu',
 '[{"student_id":47,"status":"hadir","score":90,"notes":""},{"student_id":48,"status":"hadir","score":88,"notes":""},{"student_id":49,"status":"hadir","score":82,"notes":""},{"student_id":50,"status":"izin","score":null,"notes":"Lomba sekolah"}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(10, 7, '2026-04-10',
 '[{"student_id":47,"status":"hadir","cp":"Binary Search","grade":"A"},{"student_id":48,"status":"hadir","cp":"Binary Search","grade":"B"},{"student_id":49,"status":"hadir","cp":"Binary Search","grade":"B"},{"student_id":50,"status":"izin","cp":"","grade":""}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(10, 7, '2026-04-17', '13:30:00', '15:00:00', 'Stack dan Queue', 'Pengenalan struktur data stack dan queue.', 'tepat_waktu',
 '[{"student_id":47,"status":"hadir","score":92,"notes":""},{"student_id":48,"status":"hadir","score":90,"notes":""},{"student_id":49,"status":"hadir","score":85,"notes":""},{"student_id":50,"status":"hadir","score":88,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(10, 7, '2026-04-17',
 '[{"student_id":47,"status":"hadir","cp":"Stack & Queue","grade":"A"},{"student_id":48,"status":"hadir","cp":"Stack & Queue","grade":"A"},{"student_id":49,"status":"hadir","cp":"Stack & Queue","grade":"B"},{"student_id":50,"status":"hadir","cp":"Stack & Queue","grade":"B"}]', 'grade');

-- =============================================
-- Schedule 11 (DATA SEBELUMNYA): Coach Aisyah, Jumat, Laki-laki SMP (students 51-54) NEW
-- =============================================
-- P1 (Minggu sebelumnya)
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(11, 8, '2026-02-27', '13:00:00', '14:30:00', 
 'Python - Pengenalan Dasar', 
 'Pengenalan Python dan lingkungan coding.', 
 'tepat_waktu',
 '[{"student_id":51,"status":"hadir","score":88,"notes":""},
   {"student_id":52,"status":"hadir","score":85,"notes":""},
   {"student_id":53,"status":"hadir","score":80,"notes":""},
   {"student_id":54,"status":"hadir","score":78,"notes":""}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(11, 8, '2026-02-27',
 '[{"student_id":51,"status":"hadir","cp":"Intro Python","grade":"B"},
   {"student_id":52,"status":"hadir","cp":"Intro Python","grade":"B"},
   {"student_id":53,"status":"hadir","cp":"Intro Python","grade":"C"},
   {"student_id":54,"status":"hadir","cp":"Intro Python","grade":"C"}]',
 'grade');

-- P2
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(11, 8, '2026-03-06', '13:02:00', '14:30:00', 
 'Python - Input Output', 
 'Latihan input dan output sederhana.', 
 'terlambat',
 '[{"student_id":51,"status":"hadir","score":90,"notes":""},
   {"student_id":52,"status":"hadir","score":88,"notes":""},
   {"student_id":53,"status":"izin","score":null,"notes":"Acara keluarga"},
   {"student_id":54,"status":"hadir","score":82,"notes":""}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(11, 8, '2026-03-06',
 '[{"student_id":51,"status":"hadir","cp":"Input Output","grade":"A"},
   {"student_id":52,"status":"hadir","cp":"Input Output","grade":"B"},
   {"student_id":53,"status":"izin","cp":"","grade":""},
   {"student_id":54,"status":"hadir","cp":"Input Output","grade":"B"}]',
 'grade');

-- P3
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(11, 8, '2026-03-13', '13:00:00', '14:30:00', 
 'Python - Operator', 
 'Belajar operator aritmatika dan logika.', 
 'tepat_waktu',
 '[{"student_id":51,"status":"hadir","score":92,"notes":""},
   {"student_id":52,"status":"hadir","score":90,"notes":""},
   {"student_id":53,"status":"hadir","score":85,"notes":""},
   {"student_id":54,"status":"sakit","score":null,"notes":"Demam"}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(11, 8, '2026-03-13',
 '[{"student_id":51,"status":"hadir","cp":"Operator Python","grade":"A"},
   {"student_id":52,"status":"hadir","cp":"Operator Python","grade":"A"},
   {"student_id":53,"status":"hadir","cp":"Operator Python","grade":"B"},
   {"student_id":54,"status":"sakit","cp":"","grade":""}]',
 'grade');

-- P4
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(11, 8, '2026-03-20', '13:00:00', '14:30:00', 
 'Python - Latihan Mini Project', 
 'Membuat program sederhana sebagai latihan.', 
 'tepat_waktu',
 '[{"student_id":51,"status":"hadir","score":95,"notes":""},
   {"student_id":52,"status":"hadir","score":92,"notes":""},
   {"student_id":53,"status":"hadir","score":88,"notes":""},
   {"student_id":54,"status":"hadir","score":90,"notes":""}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(11, 8, '2026-03-20',
 '[{"student_id":51,"status":"hadir","cp":"Mini Project","grade":"A"},
   {"student_id":52,"status":"hadir","cp":"Mini Project","grade":"A"},
   {"student_id":53,"status":"hadir","cp":"Mini Project","grade":"B"},
   {"student_id":54,"status":"hadir","cp":"Mini Project","grade":"A"}]',
 'grade');

-- =============================================
-- Schedule 11: Coach Aisyah, Jumat, Laki-laki SMP (students 51-54)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(11, 8, '2026-03-27', '13:00:00', '14:30:00', 'Python - Variable dan Tipe Data', 'Variable dan tipe data di Python.', 'tepat_waktu',
 '[{"student_id":51,"status":"hadir","score":92,"notes":""},{"student_id":52,"status":"hadir","score":88,"notes":""},{"student_id":53,"status":"hadir","score":80,"notes":""},{"student_id":54,"status":"izin","score":null,"notes":"Sakit gigi"}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(11, 8, '2026-03-27',
 '[{"student_id":51,"status":"hadir","cp":"Python Variable","grade":"A"},{"student_id":52,"status":"hadir","cp":"Python Variable","grade":"B"},{"student_id":53,"status":"hadir","cp":"Python Variable","grade":"B"},{"student_id":54,"status":"izin","cp":"","grade":""}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(11, 8, '2026-04-03', '13:00:00', '14:30:00', 'Python - Kondisional If-Else', 'Belajar percabangan if-else.', 'tepat_waktu',
 '[{"student_id":51,"status":"hadir","score":95,"notes":""},{"student_id":52,"status":"hadir","score":90,"notes":""},{"student_id":53,"status":"hadir","score":85,"notes":""},{"student_id":54,"status":"hadir","score":88,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(11, 8, '2026-04-03',
 '[{"student_id":51,"status":"hadir","cp":"Python If-Else","grade":"A"},{"student_id":52,"status":"hadir","cp":"Python If-Else","grade":"A"},{"student_id":53,"status":"hadir","cp":"Python If-Else","grade":"B"},{"student_id":54,"status":"hadir","cp":"Python If-Else","grade":"B"}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(11, 8, '2026-04-10', '13:00:00', '14:30:00', 'Python - Perulangan While', 'Belajar perulangan while loop.', 'tepat_waktu',
 '[{"student_id":51,"status":"hadir","score":90,"notes":""},{"student_id":52,"status":"sakit","score":null,"notes":"Flu"},{"student_id":53,"status":"hadir","score":88,"notes":""},{"student_id":54,"status":"hadir","score":85,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(11, 8, '2026-04-10',
 '[{"student_id":51,"status":"hadir","cp":"Python While","grade":"A"},{"student_id":52,"status":"sakit","cp":"","grade":""},{"student_id":53,"status":"hadir","cp":"Python While","grade":"B"},{"student_id":54,"status":"hadir","cp":"Python While","grade":"B"}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(11, 8, '2026-04-17', '13:02:00', '14:30:00', 'Python - Fungsi', 'Membuat dan menggunakan fungsi.', 'terlambat',
 '[{"student_id":51,"status":"hadir","score":92,"notes":""},{"student_id":52,"status":"hadir","score":90,"notes":""},{"student_id":53,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":54,"status":"hadir","score":88,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(11, 8, '2026-04-17',
 '[{"student_id":51,"status":"hadir","cp":"Python Fungsi","grade":"A"},{"student_id":52,"status":"hadir","cp":"Python Fungsi","grade":"A"},{"student_id":53,"status":"izin","cp":"","grade":""},{"student_id":54,"status":"hadir","cp":"Python Fungsi","grade":"B"}]', 'grade');

-- =============================================
-- Schedule 12 (DATA SEBELUMNYA): Coach Tatia, Jumat, Perempuan SMP (students 55-58) NEW
-- =============================================
-- P1
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(12, 5, '2026-02-27', '13:00:00', '14:30:00', 
 'Python - Pengenalan Dasar', 
 'Pengenalan Python dan setup lingkungan.', 
 'tepat_waktu',
 '[{"student_id":55,"status":"hadir","score":85,"notes":""},
   {"student_id":56,"status":"hadir","score":88,"notes":""},
   {"student_id":57,"status":"hadir","score":80,"notes":""},
   {"student_id":58,"status":"hadir","score":82,"notes":""}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(12, 5, '2026-02-27',
 '[{"student_id":55,"status":"hadir","cp":"Intro Python","grade":"B"},
   {"student_id":56,"status":"hadir","cp":"Intro Python","grade":"B"},
   {"student_id":57,"status":"hadir","cp":"Intro Python","grade":"C"},
   {"student_id":58,"status":"hadir","cp":"Intro Python","grade":"B"}]',
 'grade');

-- P2
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(12, 5, '2026-03-06', '13:02:00', '14:30:00', 
 'Python - Tipe Data', 
 'Belajar tipe data dasar di Python.', 
 'terlambat',
 '[{"student_id":55,"status":"hadir","score":88,"notes":""},
   {"student_id":56,"status":"hadir","score":92,"notes":""},
   {"student_id":57,"status":"izin","score":null,"notes":"Acara keluarga"},
   {"student_id":58,"status":"hadir","score":85,"notes":""}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(12, 5, '2026-03-06',
 '[{"student_id":55,"status":"hadir","cp":"Tipe Data","grade":"B"},
   {"student_id":56,"status":"hadir","cp":"Tipe Data","grade":"A"},
   {"student_id":57,"status":"izin","cp":"","grade":""},
   {"student_id":58,"status":"hadir","cp":"Tipe Data","grade":"B"}]',
 'grade');

-- P3
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(12, 5, '2026-03-13', '13:00:00', '14:30:00', 
 'Python - Operator', 
 'Operator aritmatika dan logika.', 
 'tepat_waktu',
 '[{"student_id":55,"status":"hadir","score":90,"notes":""},
   {"student_id":56,"status":"hadir","score":88,"notes":""},
   {"student_id":57,"status":"hadir","score":85,"notes":""},
   {"student_id":58,"status":"sakit","score":null,"notes":"Demam"}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(12, 5, '2026-03-13',
 '[{"student_id":55,"status":"hadir","cp":"Operator","grade":"A"},
   {"student_id":56,"status":"hadir","cp":"Operator","grade":"B"},
   {"student_id":57,"status":"hadir","cp":"Operator","grade":"B"},
   {"student_id":58,"status":"sakit","cp":"","grade":""}]',
 'grade');

-- P4
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(12, 5, '2026-03-20', '13:00:00', '14:30:00', 
 'Python - Latihan Mini Project', 
 'Membuat program sederhana.', 
 'tepat_waktu',
 '[{"student_id":55,"status":"hadir","score":95,"notes":""},
   {"student_id":56,"status":"hadir","score":93,"notes":""},
   {"student_id":57,"status":"hadir","score":88,"notes":""},
   {"student_id":58,"status":"hadir","score":90,"notes":""}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(12, 5, '2026-03-20',
 '[{"student_id":55,"status":"hadir","cp":"Mini Project","grade":"A"},
   {"student_id":56,"status":"hadir","cp":"Mini Project","grade":"A"},
   {"student_id":57,"status":"hadir","cp":"Mini Project","grade":"B"},
   {"student_id":58,"status":"hadir","cp":"Mini Project","grade":"A"}]',
 'grade');

-- =============================================
-- Schedule 12: Coach Tatia, Jumat, Perempuan SMP (students 55-58)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(12, 5, '2026-03-27', '13:05:00', '14:30:00', 'Python - Input/Output', 'Latihan input/output Python.', 'terlambat',
 '[{"student_id":55,"status":"hadir","score":88,"notes":""},{"student_id":56,"status":"hadir","score":92,"notes":""},{"student_id":57,"status":"sakit","score":null,"notes":"Flu"},{"student_id":58,"status":"hadir","score":85,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(12, 5, '2026-03-27',
 '[{"student_id":55,"status":"hadir","cp":"Python I/O","grade":"B"},{"student_id":56,"status":"hadir","cp":"Python I/O","grade":"A"},{"student_id":57,"status":"sakit","cp":"","grade":""},{"student_id":58,"status":"hadir","cp":"Python I/O","grade":"B"}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(12, 5, '2026-04-03', '13:00:00', '14:30:00', 'Python - Perulangan For', 'Latihan perulangan for loop.', 'tepat_waktu',
 '[{"student_id":55,"status":"hadir","score":90,"notes":""},{"student_id":56,"status":"hadir","score":95,"notes":""},{"student_id":57,"status":"hadir","score":82,"notes":""},{"student_id":58,"status":"izin","score":null,"notes":"Acara keluarga"}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(12, 5, '2026-04-03',
 '[{"student_id":55,"status":"hadir","cp":"Python For Loop","grade":"A"},{"student_id":56,"status":"hadir","cp":"Python For Loop","grade":"A"},{"student_id":57,"status":"hadir","cp":"Python For Loop","grade":"B"},{"student_id":58,"status":"izin","cp":"","grade":""}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(12, 5, '2026-04-10', '13:00:00', '14:30:00', 'Python - List dan Tuple', 'Pengenalan list dan tuple.', 'tepat_waktu',
 '[{"student_id":55,"status":"hadir","score":92,"notes":""},{"student_id":56,"status":"hadir","score":90,"notes":""},{"student_id":57,"status":"hadir","score":85,"notes":""},{"student_id":58,"status":"hadir","score":88,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(12, 5, '2026-04-10',
 '[{"student_id":55,"status":"hadir","cp":"List & Tuple","grade":"A"},{"student_id":56,"status":"hadir","cp":"List & Tuple","grade":"A"},{"student_id":57,"status":"hadir","cp":"List & Tuple","grade":"B"},{"student_id":58,"status":"hadir","cp":"List & Tuple","grade":"B"}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(12, 5, '2026-04-17', '13:00:00', '14:30:00', 'Python - Dictionary', 'Belajar dictionary Python.', 'tepat_waktu',
 '[{"student_id":55,"status":"hadir","score":95,"notes":""},{"student_id":56,"status":"izin","score":null,"notes":"Kontrol dokter"},{"student_id":57,"status":"hadir","score":88,"notes":""},{"student_id":58,"status":"hadir","score":90,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(12, 5, '2026-04-17',
 '[{"student_id":55,"status":"hadir","cp":"Dictionary","grade":"A"},{"student_id":56,"status":"izin","cp":"","grade":""},{"student_id":57,"status":"hadir","cp":"Dictionary","grade":"B"},{"student_id":58,"status":"hadir","cp":"Dictionary","grade":"A"}]', 'grade');

-- =============================================
-- Schedule 13 (DATA SEBELUMNYA): Coach May, Jumat, Junior SD Campuran (students 59-64) NEW
-- =============================================
-- P1
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(13, 9, '2026-02-27', '12:55:00', '14:30:00',
 'Scratch - Pengenalan Dasar',
 'Pengenalan Scratch dan interface.',
 'tepat_waktu',
 '[{"student_id":59,"status":"hadir","score":80,"notes":""},
   {"student_id":60,"status":"hadir","score":85,"notes":""},
   {"student_id":61,"status":"hadir","score":78,"notes":""},
   {"student_id":62,"status":"hadir","score":82,"notes":""},
   {"student_id":63,"status":"hadir","score":75,"notes":""},
   {"student_id":64,"status":"hadir","score":80,"notes":""}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(13, 9, '2026-02-27',
 '[{"student_id":59,"status":"hadir","cp":"Intro Scratch","grade":"C"},
   {"student_id":60,"status":"hadir","cp":"Intro Scratch","grade":"B"},
   {"student_id":61,"status":"hadir","cp":"Intro Scratch","grade":"C"},
   {"student_id":62,"status":"hadir","cp":"Intro Scratch","grade":"B"},
   {"student_id":63,"status":"hadir","cp":"Intro Scratch","grade":"C"},
   {"student_id":64,"status":"hadir","cp":"Intro Scratch","grade":"B"}]',
 'grade');

-- P2
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(13, 9, '2026-03-06', '13:00:00', '14:30:00',
 'Scratch - Gerakan dan Motion',
 'Belajar blok motion dan pergerakan karakter.',
 'tepat_waktu',
 '[{"student_id":59,"status":"hadir","score":85,"notes":""},
   {"student_id":60,"status":"hadir","score":88,"notes":""},
   {"student_id":61,"status":"izin","score":null,"notes":"Acara keluarga"},
   {"student_id":62,"status":"hadir","score":86,"notes":""},
   {"student_id":63,"status":"hadir","score":80,"notes":""},
   {"student_id":64,"status":"hadir","score":84,"notes":""}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(13, 9, '2026-03-06',
 '[{"student_id":59,"status":"hadir","cp":"Motion","grade":"B"},
   {"student_id":60,"status":"hadir","cp":"Motion","grade":"B"},
   {"student_id":61,"status":"izin","cp":"","grade":""},
   {"student_id":62,"status":"hadir","cp":"Motion","grade":"B"},
   {"student_id":63,"status":"hadir","cp":"Motion","grade":"C"},
   {"student_id":64,"status":"hadir","cp":"Motion","grade":"B"}]',
 'grade');

-- P3
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(13, 9, '2026-03-13', '13:00:00', '14:30:00',
 'Scratch - Event dan Kontrol',
 'Belajar event dan kontrol alur program.',
 'tepat_waktu',
 '[{"student_id":59,"status":"hadir","score":88,"notes":""},
   {"student_id":60,"status":"hadir","score":90,"notes":""},
   {"student_id":61,"status":"hadir","score":82,"notes":""},
   {"student_id":62,"status":"hadir","score":88,"notes":""},
   {"student_id":63,"status":"sakit","score":null,"notes":"Flu"},
   {"student_id":64,"status":"hadir","score":86,"notes":""}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(13, 9, '2026-03-13',
 '[{"student_id":59,"status":"hadir","cp":"Event & Control","grade":"B"},
   {"student_id":60,"status":"hadir","cp":"Event & Control","grade":"A"},
   {"student_id":61,"status":"hadir","cp":"Event & Control","grade":"B"},
   {"student_id":62,"status":"hadir","cp":"Event & Control","grade":"B"},
   {"student_id":63,"status":"sakit","cp":"","grade":""},
   {"student_id":64,"status":"hadir","cp":"Event & Control","grade":"B"}]',
 'grade');

-- P4
INSERT INTO activities 
(schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(13, 9, '2026-03-20', '13:00:00', '14:30:00',
 'Scratch - Mini Game Sederhana',
 'Membuat game sederhana menggunakan Scratch.',
 'tepat_waktu',
 '[{"student_id":59,"status":"hadir","score":90,"notes":""},
   {"student_id":60,"status":"hadir","score":92,"notes":""},
   {"student_id":61,"status":"hadir","score":85,"notes":""},
   {"student_id":62,"status":"hadir","score":88,"notes":""},
   {"student_id":63,"status":"hadir","score":82,"notes":""},
   {"student_id":64,"status":"hadir","score":90,"notes":""}]',
 'activity');
INSERT INTO activities 
(schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(13, 9, '2026-03-20',
 '[{"student_id":59,"status":"hadir","cp":"Mini Game","grade":"A"},
   {"student_id":60,"status":"hadir","cp":"Mini Game","grade":"A"},
   {"student_id":61,"status":"hadir","cp":"Mini Game","grade":"B"},
   {"student_id":62,"status":"hadir","cp":"Mini Game","grade":"B"},
   {"student_id":63,"status":"hadir","cp":"Mini Game","grade":"B"},
   {"student_id":64,"status":"hadir","cp":"Mini Game","grade":"A"}]',
 'grade');

-- =============================================
-- Schedule 13: Coach May, Jumat, Junior SD Campuran (students 59-64)
-- =============================================
-- P1
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(13, 9, '2026-03-27', '12:55:00', '14:30:00', 'Scratch - Cerita Interaktif', 'Membuat cerita interaktif di Scratch.', 'tepat_waktu',
 '[{"student_id":59,"status":"hadir","score":85,"notes":""},{"student_id":60,"status":"hadir","score":90,"notes":""},{"student_id":61,"status":"hadir","score":78,"notes":""},{"student_id":62,"status":"hadir","score":88,"notes":""},{"student_id":63,"status":"sakit","score":null,"notes":"Demam"},{"student_id":64,"status":"hadir","score":82,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(13, 9, '2026-03-27',
 '[{"student_id":59,"status":"hadir","cp":"Scratch Cerita","grade":"B"},{"student_id":60,"status":"hadir","cp":"Scratch Cerita","grade":"A"},{"student_id":61,"status":"hadir","cp":"Scratch Cerita","grade":"C"},{"student_id":62,"status":"hadir","cp":"Scratch Cerita","grade":"B"},{"student_id":63,"status":"sakit","cp":"","grade":""},{"student_id":64,"status":"hadir","cp":"Scratch Cerita","grade":"B"}]', 'grade');
-- P2
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(13, 9, '2026-04-03', '13:02:00', '14:30:00', 'Scratch - Quiz Interaktif', 'Membuat kuis interaktif di Scratch.', 'tepat_waktu',
 '[{"student_id":59,"status":"hadir","score":90,"notes":""},{"student_id":60,"status":"hadir","score":92,"notes":""},{"student_id":61,"status":"hadir","score":82,"notes":""},{"student_id":62,"status":"izin","score":null,"notes":"Acara keluarga"},{"student_id":63,"status":"hadir","score":80,"notes":""},{"student_id":64,"status":"hadir","score":88,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(13, 9, '2026-04-03',
 '[{"student_id":59,"status":"hadir","cp":"Scratch Quiz","grade":"A"},{"student_id":60,"status":"hadir","cp":"Scratch Quiz","grade":"A"},{"student_id":61,"status":"hadir","cp":"Scratch Quiz","grade":"B"},{"student_id":62,"status":"izin","cp":"","grade":""},{"student_id":63,"status":"hadir","cp":"Scratch Quiz","grade":"B"},{"student_id":64,"status":"hadir","cp":"Scratch Quiz","grade":"B"}]', 'grade');
-- P3
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(13, 9, '2026-04-10', '13:00:00', '14:30:00', 'Scratch - Musik dan Suara', 'Membuat project musik di Scratch.', 'tepat_waktu',
 '[{"student_id":59,"status":"hadir","score":88,"notes":""},{"student_id":60,"status":"sakit","score":null,"notes":"Flu"},{"student_id":61,"status":"hadir","score":85,"notes":""},{"student_id":62,"status":"hadir","score":90,"notes":""},{"student_id":63,"status":"hadir","score":82,"notes":""},{"student_id":64,"status":"hadir","score":92,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(13, 9, '2026-04-10',
 '[{"student_id":59,"status":"hadir","cp":"Scratch Musik","grade":"B"},{"student_id":60,"status":"sakit","cp":"","grade":""},{"student_id":61,"status":"hadir","cp":"Scratch Musik","grade":"B"},{"student_id":62,"status":"hadir","cp":"Scratch Musik","grade":"A"},{"student_id":63,"status":"hadir","cp":"Scratch Musik","grade":"B"},{"student_id":64,"status":"hadir","cp":"Scratch Musik","grade":"A"}]', 'grade');
-- P4
INSERT INTO activities (schedule_id, coach_id, activity_date, arrival_time, departure_time, materi_hari_ini, notes, coach_status, attendance_data, activity_type) VALUES
(13, 9, '2026-04-17', '13:00:00', '14:30:00', 'Scratch - Project Presentasi', 'Presentasi project akhir Scratch.', 'tepat_waktu',
 '[{"student_id":59,"status":"hadir","score":92,"notes":""},{"student_id":60,"status":"hadir","score":95,"notes":""},{"student_id":61,"status":"hadir","score":88,"notes":""},{"student_id":62,"status":"hadir","score":90,"notes":""},{"student_id":63,"status":"izin","score":null,"notes":"Acara sekolah"},{"student_id":64,"status":"hadir","score":90,"notes":""}]', 'activity');
INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES
(13, 9, '2026-04-17',
 '[{"student_id":59,"status":"hadir","cp":"Project Presentasi","grade":"A"},{"student_id":60,"status":"hadir","cp":"Project Presentasi","grade":"A"},{"student_id":61,"status":"hadir","cp":"Project Presentasi","grade":"B"},{"student_id":62,"status":"hadir","cp":"Project Presentasi","grade":"A"},{"student_id":63,"status":"izin","cp":"","grade":""},{"student_id":64,"status":"hadir","cp":"Project Presentasi","grade":"A"}]', 'grade');



-- ============================================================
-- DATA: STUDENT_PROGRESS (Sampel nilai per materi)
-- ============================================================
INSERT INTO student_progress (student_id, schedule_id, coach_id, assessment_date, materi, score, grade, notes) VALUES
(1, 1, 1, '2026-03-23', 'Scratch - Pengenalan', 85, 'B', 'Cepat memahami konsep dasar'),
(2, 1, 1, '2026-03-23', 'Scratch - Pengenalan', 90, 'A', 'Sangat baik dalam mengikuti instruksi'),
(4, 1, 1, '2026-03-23', 'Scratch - Pengenalan', 88, 'B', 'Aktif bertanya'),
(5, 1, 1, '2026-03-23', 'Scratch - Pengenalan', 78, 'C', 'Perlu latihan lebih'),
(1, 1, 1, '2026-03-30', 'Scratch - Animasi', 88, 'A', 'Meningkat signifikan'),
(2, 1, 1, '2026-03-30', 'Scratch - Animasi', 92, 'A', 'Sangat kreatif'),
(3, 1, 1, '2026-03-30', 'Scratch - Animasi', 75, 'B', 'Sudah kembali, cukup baik'),
(4, 1, 1, '2026-03-30', 'Scratch - Animasi', 90, 'A', 'Progres sangat baik'),
(6, 2, 2, '2026-03-23', 'CT - Dasar', 92, 'A', 'Pemahaman sangat baik'),
(7, 2, 2, '2026-03-23', 'CT - Dasar', 80, 'B', 'Cukup baik'),
(9, 2, 2, '2026-03-23', 'CT - Dasar', 75, 'C', 'Perlu bimbingan lebih'),
(10, 2, 2, '2026-03-23', 'CT - Dasar', 88, 'B', 'Baik'),
(27, 6, 4, '2026-03-25', 'HTML Dasar', 90, 'A', 'Sudah bisa membuat halaman web'),
(28, 6, 4, '2026-03-25', 'HTML Dasar', 85, 'B', 'Baik dalam memahami tag'),
(29, 6, 4, '2026-03-25', 'HTML Dasar', 78, 'C', 'Masih perlu latihan'),
(31, 6, 4, '2026-03-25', 'HTML Dasar', 82, 'B', 'Cukup baik'),
(27, 6, 4, '2026-04-01', 'CSS Styling', 92, 'A', 'Meningkat pesat'),
(28, 6, 4, '2026-04-01', 'CSS Styling', 88, 'B', 'Konsisten baik'),
(30, 6, 4, '2026-04-01', 'CSS Styling', 85, 'B', 'Sudah hadir kembali'),
(31, 6, 4, '2026-04-01', 'CSS Styling', 90, 'A', 'Sangat baik'),
(59, 13, 9, '2026-03-27', 'Scratch - Cerita Interaktif', 85, 'B', 'Kreatif dalam bercerita'),
(60, 13, 9, '2026-03-27', 'Scratch - Cerita Interaktif', 90, 'A', 'Sangat baik'),
(61, 13, 9, '2026-03-27', 'Scratch - Cerita Interaktif', 78, 'C', 'Perlu latihan'),
(62, 13, 9, '2026-03-27', 'Scratch - Cerita Interaktif', 88, 'B', 'Baik'),
(64, 13, 9, '2026-03-27', 'Scratch - Cerita Interaktif', 82, 'B', 'Cukup baik');

-- ============================================================
-- DATA SAMPEL: MODULES (10 Modul Ajaran)
-- 2-3 modul per coach untuk 4 coach
-- Tanggal disesuaikan dengan jadwal minggu berjalan
-- Link mengarah ke modul ajar dari bagian Rekapan Modul
-- ============================================================

INSERT INTO modules (coach_id, schedule_id, module_date, materi, level, link, description) VALUES
(1, 1, '2026-04-27', 'Scratch - Game Petualangan', 'Beginner', 'https://youtube.com/watch?v=scratch-adventure', 'Membuat game petualangan sederhana menggunakan Scratch dengan karakter yang bergerak dan mengumpulkan poin.'),
(1, 4, '2026-04-28', 'Python - Fungsi dan Parameter', 'Intermediate', 'https://youtube.com/watch?v=python-functions', 'Belajar membuat fungsi dengan parameter di Python untuk menyederhanakan kode yang berulang.'),
(1, 1, '2026-05-04', 'Scratch - Variabel dan List', 'Beginner', 'https://youtube.com/watch?v=scratch-variables', 'Pengenalan variabel dan list di Scratch untuk menyimpan data dan membuat skor game.'),
(2, 2, '2026-04-27', 'CT - Pattern Recognition', 'Beginner', 'https://youtube.com/watch?v=ct-pattern', 'Belajar mengenali pola dalam data dan masalah sehari-hari menggunakan computational thinking.'),
(2, 3, '2026-04-28', 'Algoritma - Bubble Sort', 'Intermediate', 'https://youtube.com/watch?v=bubble-sort', 'Memahami algoritma pengurutan Bubble Sort dengan visualisasi langkah demi langkah.'),
(2, 2, '2026-05-04', 'CT - Decomposition Lanjut', 'Intermediate', 'https://youtube.com/watch?v=ct-decomposition', 'Latihan decomposition lanjutan untuk memecah masalah kompleks menjadi sub-masalah yang lebih kecil.'),
(3, 5, '2026-04-28', 'Robotika - Sensor Ultrasonik', 'Intermediate', 'https://youtube.com/watch?v=robot-ultrasonic', 'Pemrograman sensor ultrasonik pada robot untuk mendeteksi jarak dan menghindari halangan.'),
(3, 7, '2026-04-30', 'Algoritma - Binary Search', 'Advanced', 'https://youtube.com/watch?v=binary-search', 'Implementasi algoritma Binary Search untuk pencarian data yang efisien pada list terurut.'),
(5, 8, '2026-04-30', 'Game Dev - Scratch Platformer Lv.2', 'Intermediate', 'https://youtube.com/watch?v=scratch-platformer2', 'Lanjutan membuat game platformer di Scratch dengan menambahkan level baru dan musuh.'),
(5, 12, '2026-05-01', 'Python - Dictionary dan Set', 'Advanced', 'https://youtube.com/watch?v=python-dict-set', 'Pengenalan dictionary dan set di Python untuk menyimpan dan mengelola data secara efisien.');

-- ============================================================
-- Login:
--   Admin: username "admin" / password "Algo@admin!"
--   Coach: username "coach" / password "Algo@coach!" + Kode Unik
--          Semua coach menggunakan username & password yang sama.
--          Yang membedakan hanya kode unik masing-masing.
--   Contoh: username: coach, password: Algo@coach!, kode unik: COACH-IDHO
-- ============================================================