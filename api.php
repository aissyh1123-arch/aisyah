<?php
/**
 * API Endpoints for AJAX requests
 * Algoland Academy - Sistem Penjadwalan Coach
 * 8 Tabel Utama + Tabel Modules (Baru)
 */

require_once 'config/database.php';

header('Content-Type: application/json');

$db = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {

        // Get students by schedule (class)
        case 'get_students':
            $scheduleId = (int)($_GET['schedule_id'] ?? 0);
            $stmt = $db->prepare("
                SELECT st.id, st.name, st.gender
                FROM students st
                JOIN classes cl ON st.class_id = cl.id
                JOIN schedules sc ON sc.class_id = cl.id
                WHERE sc.id = ? AND st.status = 'active'
                ORDER BY st.name
            ");
            $stmt->execute([$scheduleId]);
            echo json_encode($stmt->fetchAll());
            break;

        // ============================================================
        // Get students WITH attendance status for a specific schedule & date
        // ============================================================
        case 'get_students_with_attendance':
            $scheduleId = (int)($_GET['schedule_id'] ?? 0);
            $date = $_GET['date'] ?? '';

            $stmtStudents = $db->prepare("
                SELECT st.id, st.name, st.gender
                FROM students st
                JOIN classes cl ON st.class_id = cl.id
                JOIN schedules sc ON sc.class_id = cl.id
                WHERE sc.id = ? AND st.status = 'active'
                ORDER BY st.name
            ");
            $stmtStudents->execute([$scheduleId]);
            $students = $stmtStudents->fetchAll();

            $attendanceMap = [];
            if (!empty($date)) {
                $stmtAtt = $db->prepare("
                    SELECT attendance_data FROM activities
                    WHERE schedule_id = ? AND activity_date = ? AND activity_type = 'activity'
                    ORDER BY id DESC LIMIT 1
                ");
                $stmtAtt->execute([$scheduleId, $date]);
                $attRow = $stmtAtt->fetch();
                if ($attRow && !empty($attRow['attendance_data'])) {
                    $attArr = json_decode($attRow['attendance_data'], true);
                    if (is_array($attArr)) {
                        foreach ($attArr as $att) {
                            $attendanceMap[$att['student_id']] = $att['status'];
                        }
                    }
                }
            }

            if (empty($attendanceMap)) {
                $stmtAtt = $db->prepare("
                    SELECT attendance_data FROM activities
                    WHERE schedule_id = ? AND activity_type = 'activity' AND attendance_data IS NOT NULL
                    ORDER BY activity_date DESC LIMIT 1
                ");
                $stmtAtt->execute([$scheduleId]);
                $attRow = $stmtAtt->fetch();
                if ($attRow && !empty($attRow['attendance_data'])) {
                    $attArr = json_decode($attRow['attendance_data'], true);
                    if (is_array($attArr)) {
                        foreach ($attArr as $att) {
                            $attendanceMap[$att['student_id']] = $att['status'];
                        }
                    }
                }
            }

            echo json_encode([
                'students' => $students,
                'attendance' => $attendanceMap
            ]);
            break;

        // Get coach schedules
        case 'get_coach_schedules':
            $coachId = (int)($_GET['coach_id'] ?? 0);
            $stmt = $db->prepare("
                SELECT sc.id, sc.day, sc.start_time, sc.end_time, s.name as school_name, cl.class_name
                FROM schedules sc
                JOIN schools s ON sc.school_id = s.id
                JOIN classes cl ON sc.class_id = cl.id
                WHERE sc.coach_id = ? AND sc.status = 'active'
                ORDER BY FIELD(sc.day, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')
            ");
            $stmt->execute([$coachId]);
            echo json_encode($stmt->fetchAll());
            break;

        // Get students for a coach (via schedules)
        case 'get_coach_students':
            $coachId = (int)($_GET['coach_id'] ?? 0);
            $stmt = $db->prepare("
                SELECT DISTINCT st.id, st.name, cl.class_name
                FROM students st
                JOIN classes cl ON st.class_id = cl.id
                JOIN schedules sc ON sc.class_id = cl.id
                WHERE sc.coach_id = ? AND sc.status = 'active' AND st.status = 'active'
                ORDER BY st.name
            ");
            $stmt->execute([$coachId]);
            echo json_encode($stmt->fetchAll());
            break;

        // Check schedule conflict
        case 'check_conflict':
            $coachId = (int)($_GET['coach_id'] ?? 0);
            $day = $_GET['day'] ?? '';
            $startTime = $_GET['start_time'] ?? '';
            $endTime = $_GET['end_time'] ?? '';
            $excludeId = (int)($_GET['exclude_id'] ?? 0);

            $sql = "SELECT COUNT(*) FROM schedules WHERE coach_id = ? AND day = ? AND status = 'active'
                    AND ((start_time < ? AND end_time > ?) OR (start_time < ? AND end_time > ?) OR (start_time >= ? AND end_time <= ?))";
            $params = [$coachId, $day, $endTime, $startTime, $endTime, $startTime, $startTime, $endTime];

            if ($excludeId > 0) {
                $sql .= " AND id != ?";
                $params[] = $excludeId;
            }

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $conflict = $stmt->fetchColumn();

            echo json_encode(['conflict' => $conflict > 0, 'count' => (int)$conflict]);
            break;

        // Schedule recommendation
        case 'recommend_schedule':
            $coachId = (int)($_GET['coach_id'] ?? 0);

            $stmt = $db->prepare("
                SELECT sc.day, sc.start_time, sc.end_time, s.name as school_name
                FROM schedules sc
                JOIN schools s ON sc.school_id = s.id
                WHERE sc.coach_id = ? AND sc.status = 'active'
                ORDER BY FIELD(sc.day, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), sc.start_time
            ");
            $stmt->execute([$coachId]);
            $current = $stmt->fetchAll();

            $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
            $workStart = '08:00';
            $workEnd = '17:00';
            $freeSlots = [];

            foreach ($days as $day) {
                $daySchedules = array_filter($current, function($s) use ($day) { return $s['day'] === $day; });
                usort($daySchedules, function($a, $b) { return strcmp($a['start_time'], $b['start_time']); });

                if (empty($daySchedules)) {
                    $freeSlots[] = ['day' => $day, 'start' => $workStart, 'end' => $workEnd];
                } else {
                    $prevEnd = $workStart;
                    foreach ($daySchedules as $s) {
                        $st = substr($s['start_time'], 0, 5);
                        if ($st > $prevEnd) {
                            $freeSlots[] = ['day' => $day, 'start' => $prevEnd, 'end' => $st];
                        }
                        $prevEnd = max($prevEnd, substr($s['end_time'], 0, 5));
                    }
                    if ($prevEnd < $workEnd) {
                        $freeSlots[] = ['day' => $day, 'start' => $prevEnd, 'end' => $workEnd];
                    }
                }
            }

            echo json_encode([
                'current' => $current,
                'free_slots' => $freeSlots
            ]);
            break;

        // Get classes by school
        case 'get_classes':
            $schoolId = (int)($_GET['school_id'] ?? 0);
            $stmt = $db->prepare("SELECT id, class_name, level FROM classes WHERE school_id = ? ORDER BY class_name");
            $stmt->execute([$schoolId]);
            echo json_encode($stmt->fetchAll());
            break;

        // Mark schedule notification as read
        case 'mark_notif_read':
            $notifId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
            if ($notifId > 0) {
                $db->prepare("UPDATE schedules SET notification_status = 'read' WHERE id = ?")->execute([$notifId]);
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid ID']);
            }
            break;

        // Mark all notifications as read
        case 'mark_all_notifs_read':
            if (isLoggedIn()) {
                if (isAdmin()) {
                    $db->prepare("UPDATE schedules SET notification_status = 'read' WHERE notification_status != 'read'")->execute();
                } elseif (isCoach() && getCoachId()) {
                    $db->prepare("UPDATE schedules SET notification_status = 'read' WHERE coach_id = ? AND notification_status != 'read'")->execute([getCoachId()]);
                } else {
                    $db->prepare("UPDATE schedules SET notification_status = 'read' WHERE notification_status != 'read'")->execute();
                }
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Not logged in']);
            }
            break;

        // Get student attendance detail for a specific activity
        case 'get_activity_attendance':
            $activityId = (int)($_GET['activity_id'] ?? 0);
            $stmt = $db->prepare("SELECT attendance_data FROM activities WHERE id = ?");
            $stmt->execute([$activityId]);
            $row = $stmt->fetch();

            $result = [];
            if ($row && !empty($row['attendance_data'])) {
                $attendanceArr = json_decode($row['attendance_data'], true);
                if (is_array($attendanceArr)) {
                    foreach ($attendanceArr as $att) {
                        $stmtSt = $db->prepare("SELECT name, gender FROM students WHERE id = ?");
                        $stmtSt->execute([$att['student_id']]);
                        $student = $stmtSt->fetch();
                        $result[] = [
                            'student_id' => $att['student_id'],
                            'student_name' => $student ? $student['name'] : 'Unknown',
                            'gender' => $student ? $student['gender'] : '',
                            'status' => $att['status'],
                            'score' => $att['score'],
                            'notes' => $att['notes'] ?? ''
                        ];
                    }
                }
            }
            echo json_encode($result);
            break;

        // Get student progress for a specific schedule/class
        case 'get_student_progress':
            $scheduleId = (int)($_GET['schedule_id'] ?? 0);
            $stmt = $db->prepare("
                SELECT sp.*, st.name as student_name
                FROM student_progress sp
                JOIN students st ON sp.student_id = st.id
                WHERE sp.schedule_id = ?
                ORDER BY sp.assessment_date DESC, st.name
            ");
            $stmt->execute([$scheduleId]);
            echo json_encode($stmt->fetchAll());
            break;

        // Get attendance recap for a schedule
        case 'get_attendance_recap':
            $scheduleId = (int)($_GET['schedule_id'] ?? 0);

            $stmtStudents = $db->prepare("
                SELECT st.id, st.name
                FROM students st
                JOIN classes cl ON st.class_id = cl.id
                JOIN schedules sc ON sc.class_id = cl.id
                WHERE sc.id = ? AND st.status = 'active'
                ORDER BY st.name
            ");
            $stmtStudents->execute([$scheduleId]);
            $students = $stmtStudents->fetchAll();

            $stmtActs = $db->prepare("
                SELECT a.id, a.activity_date, a.materi_hari_ini, a.attendance_data, a.notes
                FROM activities a
                WHERE a.schedule_id = ? AND a.activity_type = 'activity'
                ORDER BY a.activity_date
            ");
            $stmtActs->execute([$scheduleId]);
            $activitiesRaw = $stmtActs->fetchAll();

            $activities = [];
            $attLookup = [];

            foreach ($activitiesRaw as $act) {
                $activities[] = [
                    'id' => $act['id'],
                    'activity_date' => $act['activity_date'],
                    'materi_hari_ini' => $act['materi_hari_ini'],
                    'notes' => $act['notes']
                ];

                if (!empty($act['attendance_data'])) {
                    $attendanceArr = json_decode($act['attendance_data'], true);
                    if (is_array($attendanceArr)) {
                        foreach ($attendanceArr as $att) {
                            $key = $act['id'] . '_' . $att['student_id'];
                            $attLookup[$key] = [
                                'status' => $att['status'],
                                'score' => $att['score']
                            ];
                        }
                    }
                }
            }

            echo json_encode([
                'students' => $students,
                'activities' => $activities,
                'attendance' => $attLookup
            ]);
            break;

        // Save edited attendance recap
        case 'save_rekap_attendance':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                $input = $_POST;
            }
            $scheduleId = (int)($input['schedule_id'] ?? 0);
            $changes = $input['changes'] ?? [];

            if (!$scheduleId || empty($changes)) {
                echo json_encode(['success' => false, 'error' => 'Data tidak lengkap']);
                break;
            }

            $updatedCount = 0;
            foreach ($changes as $change) {
                $activityId = (int)($change['activity_id'] ?? 0);
                $studentId = (int)($change['student_id'] ?? 0);
                $newStatus = $change['status'] ?? '';

                if (!$activityId || !$studentId || !$newStatus) continue;

                $stmt = $db->prepare("SELECT attendance_data FROM activities WHERE id = ? AND schedule_id = ?");
                $stmt->execute([$activityId, $scheduleId]);
                $row = $stmt->fetch();

                if ($row && !empty($row['attendance_data'])) {
                    $attArr = json_decode($row['attendance_data'], true);
                    if (is_array($attArr)) {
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

                        $newJson = json_encode($attArr);
                        $stmtUp = $db->prepare("UPDATE activities SET attendance_data = ? WHERE id = ?");
                        $stmtUp->execute([$newJson, $activityId]);
                        $updatedCount++;
                    }
                }
            }

            echo json_encode(['success' => true, 'updated' => $updatedCount]);
            break;

        // Save edited grade recap
        case 'save_rekap_grades':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                $input = $_POST;
            }
            $scheduleId = (int)($input['schedule_id'] ?? 0);
            $changes = $input['changes'] ?? [];

            if (!$scheduleId || empty($changes)) {
                echo json_encode(['success' => false, 'error' => 'Data tidak lengkap']);
                break;
            }

            $updatedCount = 0;
            foreach ($changes as $change) {
                $activityId = (int)($change['activity_id'] ?? 0);
                $studentId = (int)($change['student_id'] ?? 0);
                $newCp = $change['cp'] ?? '';
                $newGrade = $change['grade'] ?? '';

                if (!$activityId || !$studentId) continue;

                $stmt = $db->prepare("SELECT grades_data FROM activities WHERE id = ? AND schedule_id = ? AND activity_type = 'grade'");
                $stmt->execute([$activityId, $scheduleId]);
                $row = $stmt->fetch();

                if ($row && !empty($row['grades_data'])) {
                    $gradesArr = json_decode($row['grades_data'], true);
                    if (is_array($gradesArr)) {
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

                        $newJson = json_encode($gradesArr);
                        $stmtUp = $db->prepare("UPDATE activities SET grades_data = ? WHERE id = ?");
                        $stmtUp->execute([$newJson, $activityId]);
                        $updatedCount++;
                    }
                }
            }

            echo json_encode(['success' => true, 'updated' => $updatedCount]);
            break;

        // Get all schedules for admin
        case 'get_all_schedules':
            $stmtAll = $db->prepare("
                SELECT sc.id, sc.day, sc.start_time, sc.end_time,
                       c.nickname as coach_name, c.id as coach_id,
                       s.name as school_name, s.id as school_id,
                       cl.class_name, cl.id as class_id
                FROM schedules sc
                JOIN coaches c ON sc.coach_id = c.id
                JOIN schools s ON sc.school_id = s.id
                JOIN classes cl ON sc.class_id = cl.id
                WHERE sc.status = 'active'
                ORDER BY FIELD(sc.day, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), sc.start_time, c.nickname
            ");
            $stmtAll->execute();
            echo json_encode($stmtAll->fetchAll());
            break;

        // Create grade activity for dates that don't have one yet
        case 'create_grade_activity':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                $input = $_POST;
            }
            $scheduleId = (int)($input['schedule_id'] ?? 0);
            $entries = $input['entries'] ?? [];

            if (!$scheduleId || empty($entries)) {
                echo json_encode(['success' => false, 'error' => 'Data tidak lengkap']);
                break;
            }

            $stmtCoach = $db->prepare("SELECT coach_id FROM schedules WHERE id = ?");
            $stmtCoach->execute([$scheduleId]);
            $schedRow = $stmtCoach->fetch();
            $coachId = $schedRow ? $schedRow['coach_id'] : 0;

            $entriesByDate = [];
            foreach ($entries as $entry) {
                $date = $entry['activity_date'] ?? '';
                if (empty($date)) continue;
                if (!isset($entriesByDate[$date])) {
                    $entriesByDate[$date] = [];
                }
                $entriesByDate[$date][] = $entry;
            }

            $createdCount = 0;
            foreach ($entriesByDate as $actDate => $dateEntries) {
                $stmtCheck = $db->prepare("SELECT id, grades_data FROM activities WHERE schedule_id = ? AND activity_date = ? AND activity_type = 'grade' LIMIT 1");
                $stmtCheck->execute([$scheduleId, $actDate]);
                $existingAct = $stmtCheck->fetch();

                if ($existingAct) {
                    $gradesArr = [];
                    if (!empty($existingAct['grades_data'])) {
                        $gradesArr = json_decode($existingAct['grades_data'], true) ?: [];
                    }

                    foreach ($dateEntries as $entry) {
                        $studentId = (int)($entry['student_id'] ?? 0);
                        $cp = $entry['cp'] ?? '';
                        $grade = $entry['grade'] ?? '';
                        if (!$studentId) continue;

                        $found = false;
                        foreach ($gradesArr as &$gd) {
                            if ((int)$gd['student_id'] === $studentId) {
                                $gd['cp'] = $cp;
                                $gd['grade'] = $grade;
                                $found = true;
                                break;
                            }
                        }
                        unset($gd);

                        if (!$found) {
                            $gradesArr[] = [
                                'student_id' => $studentId,
                                'status' => 'hadir',
                                'cp' => $cp,
                                'grade' => $grade
                            ];
                        }
                        $createdCount++;
                    }

                    $newJson = json_encode($gradesArr);
                    $stmtUp = $db->prepare("UPDATE activities SET grades_data = ? WHERE id = ?");
                    $stmtUp->execute([$newJson, $existingAct['id']]);
                } else {
                    $gradesArr = [];
                    foreach ($dateEntries as $entry) {
                        $studentId = (int)($entry['student_id'] ?? 0);
                        $cp = $entry['cp'] ?? '';
                        $grade = $entry['grade'] ?? '';
                        if (!$studentId) continue;

                        $gradesArr[] = [
                            'student_id' => $studentId,
                            'status' => 'hadir',
                            'cp' => $cp,
                            'grade' => $grade
                        ];
                        $createdCount++;
                    }

                    if (!empty($gradesArr)) {
                        $gradesData = json_encode($gradesArr);
                        $stmtIns = $db->prepare("INSERT INTO activities (schedule_id, coach_id, activity_date, grades_data, activity_type) VALUES (?, ?, ?, ?, 'grade')");
                        $stmtIns->execute([$scheduleId, $coachId, $actDate, $gradesData]);
                    }
                }
            }

            echo json_encode(['success' => true, 'created' => $createdCount]);
            break;

        // Get grade recap for a schedule
        case 'get_grade_recap':
            $scheduleId = (int)($_GET['schedule_id'] ?? 0);

            $stmtStudents = $db->prepare("
                SELECT st.id, st.name, st.gender
                FROM students st
                JOIN classes cl ON st.class_id = cl.id
                JOIN schedules sc ON sc.class_id = cl.id
                WHERE sc.id = ? AND st.status = 'active'
                ORDER BY st.name
            ");
            $stmtStudents->execute([$scheduleId]);
            $students = $stmtStudents->fetchAll();

            $stmtActs = $db->prepare("
                SELECT a.id, a.activity_date, a.notes, a.grades_data
                FROM activities a
                WHERE a.schedule_id = ? AND a.activity_type = 'grade'
                ORDER BY a.activity_date, a.id DESC
            ");
            $stmtActs->execute([$scheduleId]);
            $activitiesRaw = $stmtActs->fetchAll();

            $seenDates = [];
            $dedupedActivities = [];
            foreach ($activitiesRaw as $act) {
                $dateKey = $act['activity_date'];
                if (!isset($seenDates[$dateKey])) {
                    $seenDates[$dateKey] = true;
                    $dedupedActivities[] = $act;
                }
            }

            $activities = [];
            $gradesLookup = [];

            foreach ($dedupedActivities as $act) {
                $activities[] = [
                    'id' => $act['id'],
                    'activity_date' => $act['activity_date'],
                    'notes' => $act['notes']
                ];

                if (!empty($act['grades_data'])) {
                    $gradesArr = json_decode($act['grades_data'], true);
                    if (is_array($gradesArr)) {
                        foreach ($gradesArr as $gd) {
                            $key = $act['id'] . '_' . $gd['student_id'];
                            $gradesLookup[$key] = [
                                'status' => $gd['status'] ?? '',
                                'cp' => $gd['cp'] ?? '',
                                'grade' => $gd['grade'] ?? ''
                            ];
                        }
                    }
                }
            }

            $stmtAttActs = $db->prepare("
                SELECT a.activity_date, a.attendance_data
                FROM activities a
                WHERE a.schedule_id = ? AND a.activity_type = 'activity' AND a.attendance_data IS NOT NULL
                ORDER BY a.activity_date
            ");
            $stmtAttActs->execute([$scheduleId]);
            $attActivities = $stmtAttActs->fetchAll();

            $attendanceByDate = [];
            foreach ($attActivities as $attAct) {
                $attArr = json_decode($attAct['attendance_data'], true);
                if (is_array($attArr)) {
                    foreach ($attArr as $att) {
                        $attendanceByDate[$attAct['activity_date']][$att['student_id']] = $att['status'];
                    }
                }
            }

            foreach ($activitiesRaw as $act) {
                $actDate = $act['activity_date'];
                if (isset($attendanceByDate[$actDate])) {
                    if (!empty($act['grades_data'])) {
                        $gradesArr = json_decode($act['grades_data'], true);
                        if (is_array($gradesArr)) {
                            foreach ($gradesArr as $gd) {
                                $key = $act['id'] . '_' . $gd['student_id'];
                                if (isset($attendanceByDate[$actDate][$gd['student_id']])) {
                                    $gradesLookup[$key]['status'] = $attendanceByDate[$actDate][$gd['student_id']];
                                }
                            }
                        }
                    }
                }
            }

            echo json_encode([
                'students' => $students,
                'activities' => $activities,
                'grades' => $gradesLookup,
                'attendance_by_date' => $attendanceByDate
            ]);
            break;

        // Get attendance dates for a schedule
        case 'get_attendance_dates':
            $scheduleId = (int)($_GET['schedule_id'] ?? 0);

            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
            $userRole = $_SESSION['role'] ?? '';
            $isAdminRole = ($userRole === 'admin');

            if ($isAdminRole) {
                $stmtDates = $db->prepare("
                    SELECT DISTINCT a.activity_date
                    FROM activities a
                    WHERE a.schedule_id = ? AND (a.activity_type = 'activity' OR a.activity_type = 'grade')
                    ORDER BY a.activity_date
                ");
                $stmtDates->execute([$scheduleId]);
            } else {
                $stmtDates = $db->prepare("
                    SELECT DISTINCT a.activity_date
                    FROM activities a
                    WHERE a.schedule_id = ? AND (a.activity_type = 'activity' OR a.activity_type = 'grade')
                      AND (a.notes IS NULL OR a.notes NOT LIKE '%[SUBMITTED]%')
                    ORDER BY a.activity_date
                ");
                $stmtDates->execute([$scheduleId]);
            }

            $dates = $stmtDates->fetchAll(PDO::FETCH_COLUMN);
            echo json_encode($dates);
            break;

        // Get coach attendance recap from activity_type = 'activity'
        case 'get_coach_attendance_from_activity':
            $scheduleId = (int)($_GET['schedule_id'] ?? 0);

            $stmtActs = $db->prepare("
                SELECT a.id, a.activity_date, a.arrival_time, a.departure_time, 
                       a.coach_status, a.materi_hari_ini, a.notes, a.documentation, s.name as school_name
                FROM activities a
                JOIN schedules sc ON a.schedule_id = sc.id
                JOIN schools s ON sc.school_id = s.id
                WHERE a.schedule_id = ? AND a.activity_type = 'activity'
                ORDER BY a.activity_date DESC
            ");
            $stmtActs->execute([$scheduleId]);
            $activities = $stmtActs->fetchAll();

            echo json_encode([
                'activities' => $activities
            ]);
            break;

        // Legacy: Get coach attendance recap
        case 'get_coach_attendance_recap':
            $scheduleId = (int)($_GET['schedule_id'] ?? 0);

            $stmtActs = $db->prepare("
                SELECT a.id, a.activity_date, a.arrival_time, a.departure_time, 
                       a.coach_status, a.materi_hari_ini, a.notes, a.documentation, s.name as school_name
                FROM activities a
                JOIN schedules sc ON a.schedule_id = sc.id
                JOIN schools s ON sc.school_id = s.id
                WHERE a.schedule_id = ? AND a.activity_type = 'activity'
                ORDER BY a.activity_date DESC
            ");
            $stmtActs->execute([$scheduleId]);
            $activities = $stmtActs->fetchAll();

            echo json_encode([
                'activities' => $activities
            ]);
            break;

        // Get combined recap for a school
        case 'get_combined_recap':
            $schoolId = (int)($_GET['school_id'] ?? 0);
            if (!$schoolId) {
                echo json_encode(['error' => 'School ID required']);
                break;
            }

            $stmtStudents = $db->prepare("
                SELECT st.id, st.name, cl.class_name, cl.id as class_id
                FROM students st
                JOIN classes cl ON st.class_id = cl.id
                WHERE cl.school_id = ? AND st.status = 'active'
                ORDER BY cl.class_name, st.name
            ");
            $stmtStudents->execute([$schoolId]);
            $schoolStudents = $stmtStudents->fetchAll();

            $stmtDates = $db->prepare("
                SELECT DISTINCT a.activity_date
                FROM activities a
                JOIN schedules sc ON a.schedule_id = sc.id
                WHERE sc.school_id = ?
                  AND (a.activity_type = 'activity' OR a.activity_type = 'grade')
                ORDER BY a.activity_date ASC
            ");
            $stmtDates->execute([$schoolId]);
            $allDates = $stmtDates->fetchAll(PDO::FETCH_COLUMN);

            $stmtAttActs = $db->prepare("
                SELECT a.id, a.activity_date, a.attendance_data, a.schedule_id, a.coach_id,
                       sc.class_id, cl.class_name, c.nickname as coach_name
                FROM activities a
                JOIN schedules sc ON a.schedule_id = sc.id
                JOIN classes cl ON sc.class_id = cl.id
                JOIN coaches c ON a.coach_id = c.id
                WHERE sc.school_id = ? AND a.activity_type = 'activity' AND a.attendance_data IS NOT NULL
                ORDER BY a.activity_date ASC, a.id DESC
            ");
            $stmtAttActs->execute([$schoolId]);
            $attActivities = $stmtAttActs->fetchAll();

            $attLookup = [];
            $coachByClass = [];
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
                            'coach_name' => $aa['coach_name']
                        ];
                    }
                }
                if (!isset($coachByClass[$aa['class_id']])) {
                    $coachByClass[$aa['class_id']] = $aa['coach_name'];
                }
            }

            $stmtGradeActs = $db->prepare("
                SELECT a.id, a.activity_date, a.grades_data, a.schedule_id, a.coach_id,
                       sc.class_id, cl.class_name, c.nickname as coach_name
                FROM activities a
                JOIN schedules sc ON a.schedule_id = sc.id
                JOIN classes cl ON sc.class_id = cl.id
                JOIN coaches c ON a.coach_id = c.id
                WHERE sc.school_id = ? AND a.activity_type = 'grade' AND a.grades_data IS NOT NULL
                ORDER BY a.activity_date ASC, a.id DESC
            ");
            $stmtGradeActs->execute([$schoolId]);
            $gradeActivities = $stmtGradeActs->fetchAll();

            $gradeLookup = [];
            foreach ($gradeActivities as $ga) {
                $gradesArr = json_decode($ga['grades_data'], true);
                if (!is_array($gradesArr)) continue;
                foreach ($gradesArr as $gd) {
                    $sid = (int)($gd['student_id'] ?? 0);
                    if (!$sid) continue;
                    $dateK = $ga['activity_date'];
                    if (!isset($gradeLookup[$sid][$dateK])) {
                        $gradeLookup[$sid][$dateK] = [
                            'activity_id' => $ga['id'],
                            'cp' => $gd['cp'] ?? '',
                            'grade' => $gd['grade'] ?? '',
                            'coach_name' => $ga['coach_name']
                        ];
                    }
                }
                if (!isset($coachByClass[$ga['class_id']])) {
                    $coachByClass[$ga['class_id']] = $ga['coach_name'];
                }
            }

            $combinedData = [];
            foreach ($schoolStudents as $student) {
                $studentEntry = [
                    'id' => $student['id'],
                    'name' => $student['name'],
                    'class_name' => $student['class_name'],
                    'class_id' => $student['class_id'],
                    'coach_name' => $coachByClass[$student['class_id']] ?? '',
                    'periods' => []
                ];

                foreach ($allDates as $date) {
                    $attEntry = $attLookup[$student['id']][$date] ?? null;
                    $gradeEntry = $gradeLookup[$student['id']][$date] ?? null;

                    if ($attEntry || $gradeEntry) {
                        $studentEntry['periods'][] = [
                            'date' => $date,
                            'attendance_activity_id' => $attEntry ? $attEntry['activity_id'] : null,
                            'status' => $attEntry ? $attEntry['status'] : '',
                            'grade_activity_id' => $gradeEntry ? $gradeEntry['activity_id'] : null,
                            'cp' => $gradeEntry ? $gradeEntry['cp'] : '',
                            'grade' => $gradeEntry ? $gradeEntry['grade'] : ''
                        ];
                    }
                }

                if (!empty($studentEntry['periods'])) {
                    $combinedData[] = $studentEntry;
                }
            }

            echo json_encode([
                'students' => $combinedData,
                'all_dates' => $allDates
            ]);
            break;

        // Delete all combined recap data permanently for a school
        case 'delete_combined_recap_permanent':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                $input = $_POST;
            }
            $schoolId = (int)($input['school_id'] ?? 0);
            $confirmDelete = $input['confirm'] ?? false;

            if (!$schoolId || !$confirmDelete) {
                echo json_encode(['success' => false, 'error' => 'Data tidak lengkap atau belum dikonfirmasi']);
                break;
            }

            $stmtDel = $db->prepare("
                DELETE a FROM activities a
                JOIN schedules sc ON a.schedule_id = sc.id
                WHERE sc.school_id = ?
            ");
            $stmtDel->execute([$schoolId]);
            $deletedActivities = $stmtDel->rowCount();

            $stmtDelProg = $db->prepare("
                DELETE sp FROM student_progress sp
                JOIN schedules sc ON sp.schedule_id = sc.id
                WHERE sc.school_id = ?
            ");
            $stmtDelProg->execute([$schoolId]);
            $deletedProgress = $stmtDelProg->rowCount();

            echo json_encode([
                'success' => true,
                'deleted_activities' => $deletedActivities,
                'deleted_progress' => $deletedProgress
            ]);
            break;

        // Submit recap data
        case 'submit_recap_data':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                $input = $_POST;
            }
            $schoolId = (int)($input['school_id'] ?? 0);
            $recapType = $input['recap_type'] ?? '';

            if (!$schoolId || !$recapType) {
                echo json_encode(['success' => false, 'error' => 'Data tidak lengkap']);
                break;
            }

            $autoDeleteDate = date('Y-m-d H:i:s', strtotime('+2 weeks'));
            $updatedCount = 0;

            if ($recapType === 'kehadiran' || $recapType === 'kehadiran_new') {
                $stmtDates = $db->prepare("
                    SELECT DISTINCT a.activity_date
                    FROM activities a
                    JOIN schedules sc ON a.schedule_id = sc.id
                    WHERE sc.school_id = ? AND a.activity_type = 'activity' AND a.attendance_data IS NOT NULL
                    ORDER BY a.activity_date ASC
                ");
                $stmtDates->execute([$schoolId]);
                $allDates = $stmtDates->fetchAll(PDO::FETCH_COLUMN);

                $offset = ($recapType === 'kehadiran_new') ? 4 : 0;
                $targetDates = array_slice($allDates, $offset, 4);

                if (!empty($targetDates)) {
                    $placeholders = implode(',', array_fill(0, count($targetDates), '?'));
                    $params = array_merge([$schoolId], $targetDates);
                    $stmtUp = $db->prepare("
                        UPDATE activities a
                        JOIN schedules sc ON a.schedule_id = sc.id
                        SET a.notes = CONCAT(IFNULL(a.notes, ''), '[SUBMITTED][" . $autoDeleteDate . "]')
                        WHERE sc.school_id = ? AND a.activity_type = 'activity'
                          AND a.activity_date IN ($placeholders)
                          AND (a.notes IS NULL OR a.notes NOT LIKE '%[SUBMITTED]%')
                    ");
                    $stmtUp->execute($params);
                    $updatedCount = $stmtUp->rowCount();
                }
            } elseif ($recapType === 'nilai' || $recapType === 'nilai_new') {
                $stmtDates = $db->prepare("
                    SELECT DISTINCT a.activity_date
                    FROM activities a
                    JOIN schedules sc ON a.schedule_id = sc.id
                    WHERE sc.school_id = ? AND a.activity_type = 'grade' AND a.grades_data IS NOT NULL
                    ORDER BY a.activity_date ASC
                ");
                $stmtDates->execute([$schoolId]);
                $allDates = $stmtDates->fetchAll(PDO::FETCH_COLUMN);

                $offset = ($recapType === 'nilai_new') ? 4 : 0;
                $targetDates = array_slice($allDates, $offset, 4);

                if (!empty($targetDates)) {
                    $placeholders = implode(',', array_fill(0, count($targetDates), '?'));
                    $params = array_merge([$schoolId], $targetDates);
                    $stmtUp = $db->prepare("
                        UPDATE activities a
                        JOIN schedules sc ON a.schedule_id = sc.id
                        SET a.notes = CONCAT(IFNULL(a.notes, ''), '[SUBMITTED][" . $autoDeleteDate . "]')
                        WHERE sc.school_id = ? AND a.activity_type = 'grade'
                          AND a.activity_date IN ($placeholders)
                          AND (a.notes IS NULL OR a.notes NOT LIKE '%[SUBMITTED]%')
                    ");
                    $stmtUp->execute($params);
                    $updatedCount = $stmtUp->rowCount();
                }
            }

            $stmtCheck = $db->prepare("
                SELECT a.id, a.notes
                FROM activities a
                JOIN schedules sc ON a.schedule_id = sc.id
                WHERE sc.school_id = ? AND a.notes LIKE '%[SUBMITTED][%'
            ");
            $stmtCheck->execute([$schoolId]);
            $submittedActs = $stmtCheck->fetchAll();

            $now = time();
            foreach ($submittedActs as $sa) {
                if (preg_match('/\[SUBMITTED\]\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $sa['notes'], $m)) {
                    $deleteAt = strtotime($m[1]);
                    if ($deleteAt && $now >= $deleteAt) {
                        $stmtDelAct = $db->prepare("DELETE FROM activities WHERE id = ?");
                        $stmtDelAct->execute([$sa['id']]);
                    }
                }
            }

            echo json_encode([
                'success' => true,
                'updated' => $updatedCount,
                'auto_delete_date' => $autoDeleteDate
            ]);
            break;

        // Delete a specific batch in Rekapan Keseluruhan
        case 'delete_combined_recap_batch':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                $input = $_POST;
            }
            $schoolId = (int)($input['school_id'] ?? 0);
            $batchIndex = (int)($input['batch_index'] ?? 0);

            if (!$schoolId) {
                echo json_encode(['success' => false, 'error' => 'School ID diperlukan']);
                break;
            }

            $stmtDates = $db->prepare("
                SELECT DISTINCT a.activity_date
                FROM activities a
                JOIN schedules sc ON a.schedule_id = sc.id
                WHERE sc.school_id = ?
                  AND (a.activity_type = 'activity' OR a.activity_type = 'grade')
                ORDER BY a.activity_date ASC
            ");
            $stmtDates->execute([$schoolId]);
            $allDates = $stmtDates->fetchAll(PDO::FETCH_COLUMN);

            $offset = $batchIndex * 4;
            $batchDates = array_slice($allDates, $offset, 4);

            if (empty($batchDates)) {
                echo json_encode(['success' => false, 'error' => 'Batch tidak ditemukan']);
                break;
            }

            $placeholders = implode(',', array_fill(0, count($batchDates), '?'));
            $params = array_merge([$schoolId], $batchDates);

            $stmtDel = $db->prepare("
                DELETE a FROM activities a
                JOIN schedules sc ON a.schedule_id = sc.id
                WHERE sc.school_id = ? AND a.activity_date IN ($placeholders)
            ");
            $stmtDel->execute($params);
            $deletedCount = $stmtDel->rowCount();

            echo json_encode([
                'success' => true,
                'deleted' => $deletedCount,
                'batch_dates' => $batchDates
            ]);
            break;

        // Delete a specific batch of dates for a specific class in Rekapan Keseluruhan
        case 'delete_combined_recap_batch_class':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                $input = $_POST;
            }
            $schoolId = (int)($input['school_id'] ?? 0);
            $classId = (int)($input['class_id'] ?? 0);
            $batchDates = $input['batch_dates'] ?? [];

            if (!$schoolId || !$classId || empty($batchDates) || !is_array($batchDates)) {
                echo json_encode(['success' => false, 'error' => 'Data tidak lengkap']);
                break;
            }

            // Sanitize batch dates
            $cleanDates = [];
            foreach ($batchDates as $d) {
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                    $cleanDates[] = $d;
                }
            }
            if (empty($cleanDates)) {
                echo json_encode(['success' => false, 'error' => 'Tanggal tidak valid']);
                break;
            }

            $placeholders = implode(',', array_fill(0, count($cleanDates), '?'));
            $params = array_merge([$schoolId, $classId], $cleanDates);

            $stmtDel = $db->prepare("
                DELETE a FROM activities a
                JOIN schedules sc ON a.schedule_id = sc.id
                WHERE sc.school_id = ? AND sc.class_id = ? AND a.activity_date IN ($placeholders)
            ");
            $stmtDel->execute($params);
            $deletedCount = $stmtDel->rowCount();

            echo json_encode([
                'success' => true,
                'deleted' => $deletedCount,
                'batch_dates' => $cleanDates
            ]);
            break;

        // ============================================================
        // NEW: MODULE API ENDPOINTS
        // ============================================================

        // Get modules for today's schedule (used by dashboard.php)
        case 'get_today_modules':
            $todayDate = date('Y-m-d');
            $coachId = (int)($_GET['coach_id'] ?? 0);

            if ($coachId > 0) {
                $stmt = $db->prepare("
                    SELECT m.*, c.nickname as coach_name, s.name as school_name, cl.class_name
                    FROM modules m
                    JOIN coaches c ON m.coach_id = c.id
                    LEFT JOIN schedules sc ON m.schedule_id = sc.id
                    LEFT JOIN schools s ON sc.school_id = s.id
                    LEFT JOIN classes cl ON sc.class_id = cl.id
                    WHERE m.module_date = ? AND m.coach_id = ?
                    ORDER BY c.nickname
                ");
                $stmt->execute([$todayDate, $coachId]);
            } else {
                $stmt = $db->prepare("
                    SELECT m.*, c.nickname as coach_name, s.name as school_name, cl.class_name
                    FROM modules m
                    JOIN coaches c ON m.coach_id = c.id
                    LEFT JOIN schedules sc ON m.schedule_id = sc.id
                    LEFT JOIN schools s ON sc.school_id = s.id
                    LEFT JOIN classes cl ON sc.class_id = cl.id
                    WHERE m.module_date = ?
                    ORDER BY c.nickname
                ");
                $stmt->execute([$todayDate]);
            }
            echo json_encode($stmt->fetchAll());
            break;

        // Get all modules (for modules.php card view)
        case 'get_modules':
            $coachId = (int)($_GET['coach_id'] ?? 0);

            if ($coachId > 0) {
                $stmt = $db->prepare("
                    SELECT m.*, c.nickname as coach_name, s.name as school_name, cl.class_name,
                           sc.day, sc.start_time, sc.end_time
                    FROM modules m
                    JOIN coaches c ON m.coach_id = c.id
                    LEFT JOIN schedules sc ON m.schedule_id = sc.id
                    LEFT JOIN schools s ON sc.school_id = s.id
                    LEFT JOIN classes cl ON sc.class_id = cl.id
                    WHERE m.coach_id = ?
                    ORDER BY m.module_date DESC, c.nickname
                ");
                $stmt->execute([$coachId]);
            } else {
                $stmt = $db->prepare("
                    SELECT m.*, c.nickname as coach_name, s.name as school_name, cl.class_name,
                           sc.day, sc.start_time, sc.end_time
                    FROM modules m
                    JOIN coaches c ON m.coach_id = c.id
                    LEFT JOIN schedules sc ON m.schedule_id = sc.id
                    LEFT JOIN schools s ON sc.school_id = s.id
                    LEFT JOIN classes cl ON sc.class_id = cl.id
                    ORDER BY m.module_date DESC, c.nickname
                ");
                $stmt->execute();
            }
            echo json_encode($stmt->fetchAll());
            break;

        // Get module by ID (for edit)
        case 'get_module':
            $moduleId = (int)($_GET['module_id'] ?? 0);
            $stmt = $db->prepare("
                SELECT m.*, c.nickname as coach_name, s.name as school_name, cl.class_name
                FROM modules m
                JOIN coaches c ON m.coach_id = c.id
                LEFT JOIN schedules sc ON m.schedule_id = sc.id
                LEFT JOIN schools s ON sc.school_id = s.id
                LEFT JOIN classes cl ON sc.class_id = cl.id
                WHERE m.id = ?
            ");
            $stmt->execute([$moduleId]);
            echo json_encode($stmt->fetch() ?: ['error' => 'Module not found']);
            break;

        default:
            echo json_encode(['error' => 'Unknown action']);
            break;
    }
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}