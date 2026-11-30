<?php

declare(strict_types=1);

/**
 * Eğitmen paneli veri yardımcıları
 */

function teacher_user_id(): int
{
    $user = auth_user();

    return (int) ($user['id'] ?? 0);
}

function teacher_instructor_id(?int $userId = null): ?int
{
    if (!db_available()) {
        return null;
    }

    $uid = $userId ?? teacher_user_id();
    if ($uid < 1) {
        return null;
    }

    $stmt = db()->prepare('SELECT id FROM instructors WHERE user_id = :uid LIMIT 1');
    $stmt->execute(['uid' => $uid]);
    $row = $stmt->fetch();

    return $row ? (int) $row['id'] : null;
}

/** @return list<array<string, mixed>> */
function teacher_courses(int $instructorId): array
{
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $userId = teacher_user_id();
    $stmt = db()->prepare(
        'SELECT c.*, cat.name AS category_name,
                (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status IN ("active","completed","pending")) AS enrollment_count,
                (SELECT COUNT(*) FROM live_sessions ls WHERE ls.course_id = c.id AND ls.starts_at >= NOW() AND ls.status IN ("scheduled","live")) AS upcoming_sessions,
                (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS assignment_count,
                (SELECT COUNT(*) FROM exams ex WHERE ex.course_id = c.id) AS exam_count
         FROM courses c
         LEFT JOIN categories cat ON cat.id = c.category_id
         WHERE c.instructor_id = :iid
            OR (c.created_by IS NOT NULL AND c.created_by = :uid)
         ORDER BY
            FIELD(c.approval_status, "pending", "draft", "rejected", "approved"),
            c.updated_at DESC,
            c.title ASC'
    );
    $stmt->execute(['iid' => $instructorId, 'uid' => $userId]);

    return $stmt->fetchAll() ?: [];
}

/** @return list<int> */
function teacher_owned_course_ids(int $instructorId): array
{
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $uid = teacher_user_id();
    try {
        $stmt = db()->prepare(
            'SELECT id FROM courses
             WHERE instructor_id = :iid
                OR (created_by IS NOT NULL AND created_by = :uid)'
        );
        $stmt->execute(['iid' => $instructorId, 'uid' => $uid]);
    } catch (Throwable $e) {
        $stmt = db()->prepare('SELECT id FROM courses WHERE instructor_id = :iid');
        $stmt->execute(['iid' => $instructorId]);
    }

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
}

/** @return list<array<string, mixed>> */
function teacher_students(int $instructorId): array
{
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $courseIds = teacher_owned_course_ids($instructorId);
    if ($courseIds === []) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
    $stmt = db()->prepare(
        "SELECT u.id AS user_id, u.name, u.email, e.status AS enrollment_status, e.progress_percent,
                e.enrolled_at, c.id AS course_id, c.title AS course_title, c.slug AS course_slug
         FROM enrollments e
         INNER JOIN courses c ON c.id = e.course_id
         INNER JOIN users u ON u.id = e.user_id
         WHERE e.course_id IN ($placeholders)
           AND e.status IN ('active','completed','pending')
         ORDER BY u.name ASC, e.enrolled_at DESC"
    );
    $stmt->execute($courseIds);

    return $stmt->fetchAll() ?: [];
}

/**
 * Öğrencileri tekilleştirir; kurs listesini birleştirir.
 *
 * @return list<array<string,mixed>>
 */
function teacher_students_overview(int $instructorId): array
{
    $rows = teacher_students($instructorId);
    $byUser = [];

    foreach ($rows as $row) {
        $uid = (int) ($row['user_id'] ?? 0);
        if ($uid < 1) {
            continue;
        }
        if (!isset($byUser[$uid])) {
            $byUser[$uid] = [
                'user_id' => $uid,
                'name' => (string) ($row['name'] ?? ''),
                'email' => (string) ($row['email'] ?? ''),
                'courses' => [],
                'course_count' => 0,
                'avg_progress' => 0,
                'latest_enrolled_at' => $row['enrolled_at'] ?? null,
            ];
        }
        $byUser[$uid]['courses'][] = [
            'course_id' => (int) ($row['course_id'] ?? 0),
            'title' => (string) ($row['course_title'] ?? ''),
            'status' => (string) ($row['enrollment_status'] ?? ''),
            'progress_percent' => (int) ($row['progress_percent'] ?? 0),
            'enrolled_at' => $row['enrolled_at'] ?? null,
        ];
        $enrolled = $row['enrolled_at'] ?? null;
        if ($enrolled && (
            empty($byUser[$uid]['latest_enrolled_at'])
            || strtotime((string) $enrolled) > strtotime((string) $byUser[$uid]['latest_enrolled_at'])
        )) {
            $byUser[$uid]['latest_enrolled_at'] = $enrolled;
        }
    }

    foreach ($byUser as &$item) {
        $item['course_count'] = count($item['courses']);
        $sum = 0;
        foreach ($item['courses'] as $c) {
            $sum += (int) $c['progress_percent'];
        }
        $item['avg_progress'] = $item['course_count'] > 0
            ? (int) round($sum / $item['course_count'])
            : 0;
    }
    unset($item);

    $list = array_values($byUser);
    usort($list, static fn (array $a, array $b): int => strcmp($a['name'], $b['name']));

    return $list;
}

function teacher_student_accessible(int $studentUserId, ?int $instructorId = null): bool
{
    $instructorId = $instructorId ?? (teacher_instructor_id() ?? 0);
    if ($studentUserId < 1 || $instructorId < 1) {
        return false;
    }
    $courseIds = teacher_owned_course_ids($instructorId);
    if ($courseIds === []) {
        return false;
    }
    $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
    $params = $courseIds;
    $params[] = $studentUserId;
    $stmt = db()->prepare(
        "SELECT e.id FROM enrollments e
         WHERE e.course_id IN ($placeholders)
           AND e.user_id = ?
           AND e.status IN ('active','completed','pending')
         LIMIT 1"
    );
    $stmt->execute($params);

    return (bool) $stmt->fetch();
}

function teacher_student_by_id(int $studentUserId, ?int $instructorId = null): ?array
{
    if (!db_available() || $studentUserId < 1 || !teacher_student_accessible($studentUserId, $instructorId)) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, name, email, phone, status, created_at, last_login_at
         FROM users WHERE id = :id AND role = "student" LIMIT 1'
    );
    $stmt->execute(['id' => $studentUserId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/** @return list<array<string, mixed>> */
function teacher_student_enrollments(int $studentUserId, ?int $instructorId = null): array
{
    $instructorId = $instructorId ?? (teacher_instructor_id() ?? 0);
    $courseIds = teacher_owned_course_ids($instructorId);
    if ($courseIds === [] || $studentUserId < 1) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
    $params = $courseIds;
    $params[] = $studentUserId;
    $stmt = db()->prepare(
        "SELECT e.*, c.title AS course_title, c.slug AS course_slug
         FROM enrollments e
         INNER JOIN courses c ON c.id = e.course_id
         WHERE e.course_id IN ($placeholders)
           AND e.user_id = ?
           AND e.status IN ('active','completed','pending')
         ORDER BY e.enrolled_at DESC"
    );
    $stmt->execute($params);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function teacher_student_assignments(int $studentUserId, ?int $instructorId = null): array
{
    $instructorId = $instructorId ?? (teacher_instructor_id() ?? 0);
    $courseIds = teacher_owned_course_ids($instructorId);
    if ($courseIds === [] || $studentUserId < 1) {
        return [];
    }

    $params = ['uid' => $studentUserId, 'uid2' => $studentUserId, 'uid3' => $studentUserId];
    $in = [];
    foreach ($courseIds as $i => $cid) {
        $key = 'c' . $i;
        $in[] = ':' . $key;
        $params[$key] = $cid;
    }
    $inList = implode(',', $in);

    $stmt = db()->prepare(
        "SELECT a.id, a.title, a.due_at, a.max_score, a.course_id, c.title AS course_title,
                s.id AS submission_id, s.status AS submission_status, s.score, s.feedback,
                s.submitted_at, s.original_name, s.graded_at
         FROM assignments a
         INNER JOIN courses c ON c.id = a.course_id
         INNER JOIN enrollments e ON e.course_id = a.course_id AND e.user_id = :uid
           AND e.status IN ('active','completed','pending')
         LEFT JOIN assignment_submissions s ON s.assignment_id = a.id AND s.user_id = :uid2
         WHERE a.course_id IN ($inList)
           AND a.is_active = 1
           AND (
                NOT EXISTS (SELECT 1 FROM assignment_assignees aa WHERE aa.assignment_id = a.id)
                OR EXISTS (SELECT 1 FROM assignment_assignees aa WHERE aa.assignment_id = a.id AND aa.user_id = :uid3)
           )
         ORDER BY a.due_at IS NULL, a.due_at DESC, a.created_at DESC"
    );
    $stmt->execute($params);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function teacher_student_exams(int $studentUserId, ?int $instructorId = null): array
{
    $instructorId = $instructorId ?? (teacher_instructor_id() ?? 0);
    $courseIds = teacher_owned_course_ids($instructorId);
    if ($courseIds === [] || $studentUserId < 1) {
        return [];
    }

    $params = [
        'uid' => $studentUserId,
        'uid2' => $studentUserId,
        'uid3' => $studentUserId,
        'uid4' => $studentUserId,
    ];
    $in = [];
    foreach ($courseIds as $i => $cid) {
        $key = 'c' . $i;
        $in[] = ':' . $key;
        $params[$key] = $cid;
    }
    $inList = implode(',', $in);

    $stmt = db()->prepare(
        "SELECT ex.id, ex.title, ex.status AS exam_status, ex.pass_score, ex.course_id, c.title AS course_title,
                ea.id AS attempt_id, ea.status AS attempt_status, ea.score, ea.passed,
                ea.pending_review, ea.result_visible, ea.submitted_at, ea.started_at
         FROM exams ex
         INNER JOIN courses c ON c.id = ex.course_id
         INNER JOIN enrollments e ON e.course_id = ex.course_id AND e.user_id = :uid
           AND e.status IN ('active','completed','pending')
         LEFT JOIN exam_attempts ea ON ea.id = (
                SELECT ea2.id FROM exam_attempts ea2
                WHERE ea2.exam_id = ex.id AND ea2.user_id = :uid2
                ORDER BY COALESCE(ea2.submitted_at, ea2.started_at) DESC, ea2.id DESC
                LIMIT 1
           )
         WHERE ex.course_id IN ($inList)
           AND ex.status IN ('open','closed')
           AND (
                NOT EXISTS (SELECT 1 FROM exam_assignees xa WHERE xa.exam_id = ex.id)
                OR EXISTS (SELECT 1 FROM exam_assignees xa WHERE xa.exam_id = ex.id AND xa.user_id = :uid3)
           )
         ORDER BY ex.starts_at IS NULL, ex.starts_at DESC, ex.created_at DESC"
    );
    unset($params['uid4']);
    $stmt->execute($params);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function teacher_student_attendance(int $studentUserId, ?int $instructorId = null): array
{
    $instructorId = $instructorId ?? (teacher_instructor_id() ?? 0);
    $courseIds = teacher_owned_course_ids($instructorId);
    if ($courseIds === [] || $studentUserId < 1) {
        return [];
    }

    $params = ['uid' => $studentUserId, 'uid2' => $studentUserId];
    $in = [];
    foreach ($courseIds as $i => $cid) {
        $key = 'c' . $i;
        $in[] = ':' . $key;
        $params[$key] = $cid;
    }
    $inList = implode(',', $in);

    try {
        $stmt = db()->prepare(
            "SELECT ls.id AS session_id, ls.title AS session_title, ls.starts_at, ls.ends_at, ls.status AS session_status,
                    ls.course_id, c.title AS course_title,
                    sa.id AS attendance_id, sa.joined_at, sa.left_at, sa.duration_seconds
             FROM live_sessions ls
             INNER JOIN courses c ON c.id = ls.course_id
             INNER JOIN enrollments e ON e.course_id = ls.course_id AND e.user_id = :uid
               AND e.status IN ('active','completed','pending')
             LEFT JOIN session_attendance sa ON sa.session_id = ls.id AND sa.user_id = :uid2
             WHERE ls.course_id IN ($inList)
               AND ls.status IN ('scheduled','live','completed')
             ORDER BY ls.starts_at DESC
             LIMIT 100"
        );
        $stmt->execute($params);

        return $stmt->fetchAll() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * @return array{ok:bool,error?:string}
 */
function teacher_mark_student_attendance(int $studentUserId, int $sessionId, bool $present): array
{
    if (!db_available() || $studentUserId < 1 || $sessionId < 1) {
        return ['ok' => false, 'error' => 'İşlem yapılamadı.'];
    }
    if (!teacher_student_accessible($studentUserId)) {
        return ['ok' => false, 'error' => 'Bu öğrenci size ait değil.'];
    }

    $instructorId = teacher_instructor_id() ?? 0;
    $courseIds = teacher_owned_course_ids($instructorId);
    if ($courseIds === []) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
    $params = $courseIds;
    $params[] = $sessionId;
    $chk = db()->prepare(
        "SELECT ls.id FROM live_sessions ls
         WHERE ls.course_id IN ($placeholders) AND ls.id = ?
         LIMIT 1"
    );
    $chk->execute($params);
    if (!$chk->fetch()) {
        return ['ok' => false, 'error' => 'Oturum bulunamadı.'];
    }

    try {
        if ($present) {
            $stmt = db()->prepare(
                'INSERT INTO session_attendance (session_id, user_id, joined_at, duration_seconds)
                 VALUES (:sid, :uid, NOW(), 0)
                 ON DUPLICATE KEY UPDATE joined_at = COALESCE(joined_at, NOW())'
            );
            $stmt->execute(['sid' => $sessionId, 'uid' => $studentUserId]);
        } else {
            db()->prepare(
                'DELETE FROM session_attendance WHERE session_id = :sid AND user_id = :uid'
            )->execute(['sid' => $sessionId, 'uid' => $studentUserId]);
        }

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Yoklama kaydedilemedi.'];
    }
}

/**
 * @return array{flash:string,flashType:string}
 */
function teacher_handle_student_detail_post(int $studentUserId): array
{
    $out = ['flash' => '', 'flashType' => 'success'];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }
    if (!teacher_student_accessible($studentUserId)) {
        return ['flash' => 'Öğrenci bulunamadı.', 'flashType' => 'error'];
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'mark_attendance') {
        $present = (string) ($_POST['present'] ?? '1') === '1';
        $res = teacher_mark_student_attendance(
            $studentUserId,
            (int) ($_POST['session_id'] ?? 0),
            $present
        );
        $out['flash'] = $res['ok']
            ? ($present ? 'Katılım işaretlendi.' : 'Yoklama temizlendi.')
            : ($res['error'] ?? 'Kaydedilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    }

    return $out;
}

/**
 * Ders sınıfı URL’si (yoklama + müfredat + canlı aç).
 */
function teacher_classroom_url(int $courseId, string $ymd, ?string $time = null, ?int $sessionId = null): string
{
    $q = [
        'kurs' => $courseId,
        'gun' => $ymd,
    ];
    if ($time !== null && $time !== '') {
        $q['saat'] = substr($time, 0, 5);
    }
    if ($sessionId !== null && $sessionId > 0) {
        $q['oturum'] = $sessionId;
    }

    return teacher_panel_url('panel/dersler/sinif?' . http_build_query($q));
}

/**
 * Kurs gününe göre hafta numarası (1…weeks_count).
 */
function teacher_course_week_number(array $course, string $ymd): int
{
    $startRaw = trim((string) ($course['start_date'] ?? ''));
    if ($startRaw === '' || $startRaw === '0000-00-00') {
        return 1;
    }
    $start = DateTimeImmutable::createFromFormat('Y-m-d', substr($startRaw, 0, 10));
    $day = DateTimeImmutable::createFromFormat('Y-m-d', $ymd);
    if (!$start || !$day || $day < $start) {
        return 1;
    }
    $weeks = max(1, min(52, (int) ($course['weeks_count'] ?? 8)));
    $weekNo = (int) floor(($day->getTimestamp() - $start->getTimestamp()) / 86400 / 7) + 1;

    return max(1, min($weeks, $weekNo));
}

/**
 * @return array{week:?array<string,mixed>,items:list<array<string,mixed>>,week_number:int}
 */
function teacher_classroom_curriculum(int $courseId, string $ymd): array
{
    $course = teacher_course_by_id($courseId);
    if ($course === null) {
        return ['week' => null, 'items' => [], 'week_number' => 1];
    }
    $weekNo = teacher_course_week_number($course, $ymd);
    $week = null;
    foreach (admin_course_curriculum_weeks($courseId) as $w) {
        if ((int) ($w['week_number'] ?? 0) === $weekNo) {
            $week = $w;
            break;
        }
    }
    $items = [];
    foreach (admin_course_curriculum_items($courseId) as $item) {
        if ((int) ($item['week_number'] ?? 0) === $weekNo) {
            $items[] = $item;
        }
    }

    return ['week' => $week, 'items' => $items, 'week_number' => $weekNo];
}

/**
 * O güne ait canlı oturumu bulur veya oluşturur.
 *
 * @return array{ok:bool,error?:string,session?:array<string,mixed>}
 */
function teacher_ensure_classroom_session(
    int $courseId,
    string $ymd,
    ?string $startTime = null,
    ?string $endTime = null,
    ?string $title = null
): array {
    $course = teacher_course_by_id($courseId);
    if ($course === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
        return ['ok' => false, 'error' => 'Geçersiz tarih.'];
    }

    $instructorId = teacher_instructor_id() ?? 0;
    $window = course_day_live_window($courseId, $ymd);

    $time = $startTime && preg_match('/^\d{2}:\d{2}/', $startTime)
        ? substr($startTime, 0, 5) . ':00'
        : null;
    if ($time === null && $window !== null) {
        $time = substr($window['starts'], 11, 8);
    }
    if ($time === null) {
        $time = '10:00:00';
    }
    $startsAt = $ymd . ' ' . $time;

    $endsAt = null;
    if ($endTime && preg_match('/^\d{2}:\d{2}/', $endTime)) {
        $endsAt = $ymd . ' ' . substr($endTime, 0, 5) . ':00';
    } elseif ($window !== null) {
        $endsAt = $window['ends'];
        // Pencere başlangıcı verilen saatten önceyse tüm gün penceresini kullan
        if (strtotime($window['starts']) <= strtotime($startsAt)) {
            $startsAt = $window['starts'];
        }
    } else {
        $endsAt = date('Y-m-d H:i:s', strtotime($startsAt . ' +' . course_lesson_minutes() . ' minutes'));
    }

    // Aynı gün / saate yakın mevcut oturum
    $stmt = db()->prepare(
        'SELECT * FROM live_sessions
         WHERE course_id = :cid
           AND DATE(starts_at) = :ymd
           AND status IN ("scheduled","live","completed")
         ORDER BY ABS(TIMESTAMPDIFF(MINUTE, starts_at, :starts)) ASC
         LIMIT 1'
    );
    $stmt->execute(['cid' => $courseId, 'ymd' => $ymd, 'starts' => $startsAt]);
    $existing = $stmt->fetch();
    if ($existing) {
        // Slot penceresi daha uzunsa bitişi güncelle (45+15+45 → 2 birim için)
        if ($window !== null) {
            $exEnd = strtotime((string) ($existing['ends_at'] ?? ''));
            $winEnd = strtotime($window['ends']);
            $exStart = strtotime((string) ($existing['starts_at'] ?? ''));
            $winStart = strtotime($window['starts']);
            $needUpdate = false;
            $newStart = (string) ($existing['starts_at'] ?? $startsAt);
            $newEnd = (string) ($existing['ends_at'] ?? $endsAt);
            if ($winEnd !== false && ($exEnd === false || $winEnd > $exEnd)) {
                $newEnd = $window['ends'];
                $needUpdate = true;
            }
            if ($winStart !== false && ($exStart === false || $winStart < $exStart)) {
                $newStart = $window['starts'];
                $needUpdate = true;
            }
            if ($needUpdate) {
                try {
                    $upd = db()->prepare(
                        'UPDATE live_sessions SET starts_at = :s, ends_at = :e, updated_at = NOW() WHERE id = :id'
                    );
                    $upd->execute([
                        's' => $newStart,
                        'e' => $newEnd,
                        'id' => (int) $existing['id'],
                    ]);
                    $existing['starts_at'] = $newStart;
                    $existing['ends_at'] = $newEnd;
                } catch (Throwable $e) {
                    // ignore
                }
            }
        }

        return ['ok' => true, 'session' => $existing];
    }

    $sessionTitle = trim((string) ($title ?? '')) !== ''
        ? trim((string) $title)
        : ((string) ($course['title'] ?? 'Kurs') . ' — canlı ders');

    $ins = db()->prepare(
        'INSERT INTO live_sessions
            (course_id, instructor_id, title, starts_at, ends_at, status, created_at, updated_at)
         VALUES
            (:cid, :iid, :title, :starts, :ends, "scheduled", NOW(), NOW())'
    );
    $ins->execute([
        'cid' => $courseId,
        'iid' => $instructorId > 0 ? $instructorId : null,
        'title' => $sessionTitle,
        'starts' => $startsAt,
        'ends' => $endsAt,
    ]);
    $id = (int) db()->lastInsertId();
    $row = db()->prepare('SELECT * FROM live_sessions WHERE id = :id LIMIT 1');
    $row->execute(['id' => $id]);
    $session = $row->fetch();

    return ['ok' => true, 'session' => $session !== false ? $session : ['id' => $id]];
}

/**
 * Sınıf yoklaması: kayıtlı öğrenciler + oturum katılımı.
 *
 * @return list<array<string,mixed>>
 */
function teacher_classroom_roster(int $courseId, int $sessionId): array
{
    if (!teacher_owns_course($courseId) || $sessionId < 1) {
        return [];
    }

    $students = teacher_course_students($courseId);
    $att = [];
    try {
        $stmt = db()->prepare(
            'SELECT user_id, joined_at, left_at, duration_seconds, id AS attendance_id
             FROM session_attendance WHERE session_id = :sid'
        );
        $stmt->execute(['sid' => $sessionId]);
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $att[(int) $row['user_id']] = $row;
        }
    } catch (Throwable $e) {
        $att = [];
    }

    $out = [];
    foreach ($students as $st) {
        $uid = (int) ($st['id'] ?? $st['user_id'] ?? 0);
        $a = $att[$uid] ?? null;
        $out[] = [
            'user_id' => $uid,
            'name' => (string) ($st['name'] ?? ''),
            'email' => (string) ($st['email'] ?? ''),
            'present' => $a !== null && (!empty($a['joined_at']) || !empty($a['attendance_id'])),
            'joined_at' => $a['joined_at'] ?? null,
            'attendance_id' => isset($a['attendance_id']) ? (int) $a['attendance_id'] : null,
        ];
    }

    return $out;
}

/**
 * @return array{ok:bool,error?:string,url?:string}
 */
function teacher_open_live_classroom(int $sessionId): array
{
    if (!db_available() || $sessionId < 1) {
        return ['ok' => false, 'error' => 'Oturum bulunamadı.'];
    }

    $stmt = db()->prepare(
        'SELECT ls.*, c.title AS course_title, c.instructor_id AS course_instructor_id, c.created_by
         FROM live_sessions ls
         INNER JOIN courses c ON c.id = ls.course_id
         WHERE ls.id = :id LIMIT 1'
    );
    $stmt->execute(['id' => $sessionId]);
    $session = $stmt->fetch();
    if (!$session) {
        return ['ok' => false, 'error' => 'Oturum bulunamadı.'];
    }
    if (!teacher_owns_course((int) $session['course_id'])) {
        return ['ok' => false, 'error' => 'Bu oturum size ait değil.'];
    }

    $status = (string) ($session['status'] ?? '');
    if ($status === 'scheduled') {
        db()->prepare(
            'UPDATE live_sessions SET status = "live", updated_at = NOW() WHERE id = :id'
        )->execute(['id' => $sessionId]);
        $session['status'] = 'live';
    }

    $join = meeting_join_for_live_session($session, 'host');
    if (empty($join['ready']) || empty($join['url'])) {
        return [
            'ok' => false,
            'error' => $join['hint'] ?? 'Canlı ders ortamı henüz hazır değil.',
        ];
    }

    return ['ok' => true, 'url' => (string) $join['url']];
}

/**
 * @return array{flash:string,flashType:string,redirect?:string}
 */
function teacher_handle_classroom_post(int $courseId, string $ymd): array
{
    $out = ['flash' => '', 'flashType' => 'success'];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }
    if (!teacher_owns_course($courseId)) {
        return ['flash' => 'Kurs bulunamadı.', 'flashType' => 'error'];
    }

    $action = (string) ($_POST['action'] ?? '');
    $sessionId = (int) ($_POST['session_id'] ?? 0);

    if ($action === 'mark_attendance') {
        $res = teacher_mark_student_attendance(
            (int) ($_POST['user_id'] ?? 0),
            $sessionId,
            (string) ($_POST['present'] ?? '1') === '1'
        );
        $out['flash'] = $res['ok']
            ? (((string) ($_POST['present'] ?? '1') === '1') ? 'Yoklama: katıldı.' : 'Yoklama temizlendi.')
            : ($res['error'] ?? 'Kaydedilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'open_live') {
        $res = teacher_open_live_classroom($sessionId);
        if ($res['ok'] && !empty($res['url'])) {
            $out['redirect'] = (string) $res['url'];
        } else {
            $out['flash'] = $res['error'] ?? 'Canlı ders açılamadı.';
            $out['flashType'] = 'error';
        }
    }

    return $out;
}

/** @return list<array<string, mixed>> */
function teacher_sessions(int $instructorId, int $limit = 50): array
{
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT ls.*, c.title AS course_title
         FROM live_sessions ls
         INNER JOIN courses c ON c.id = ls.course_id
         WHERE ls.instructor_id = :iid OR c.instructor_id = :iid2
         ORDER BY ls.starts_at ASC
         LIMIT ' . max(1, $limit)
    );
    $stmt->execute(['iid' => $instructorId, 'iid2' => $instructorId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Eğitmen ders takvimi: tüm kursların haftalık slot dersleri + canlı oturumlar.
 *
 * @return list<array<string,mixed>>
 */
function teacher_lesson_calendar_events(int $instructorId, string $fromYmd, string $toYmd): array
{
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $from = DateTimeImmutable::createFromFormat('Y-m-d', $fromYmd);
    $to = DateTimeImmutable::createFromFormat('Y-m-d', $toYmd);
    if (!$from || !$to || $from > $to) {
        return [];
    }

    $courseStmt = db()->prepare(
        'SELECT c.id, c.title, c.start_date, c.weeks_count, c.slug
         FROM courses c
         WHERE c.instructor_id = :iid
         ORDER BY c.title ASC'
    );
    $courseStmt->execute(['iid' => $instructorId]);
    $courses = $courseStmt->fetchAll() ?: [];
    if ($courses === []) {
        return [];
    }

    $courseIds = array_map(static fn (array $c): int => (int) $c['id'], $courses);
    $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
    $events = [];

    $slotStmt = db()->prepare(
        "SELECT course_id, weekday, start_time, end_time, label
         FROM course_lesson_slots
         WHERE course_id IN ($placeholders)
         ORDER BY weekday ASC, start_time ASC"
    );
    $slotStmt->execute($courseIds);
    $slotsByCourse = [];
    foreach ($slotStmt->fetchAll() ?: [] as $slot) {
        $slotsByCourse[(int) $slot['course_id']][] = $slot;
    }

    foreach ($courses as $course) {
        $cid = (int) $course['id'];
        $slots = $slotsByCourse[$cid] ?? [];
        if ($slots === []) {
            continue;
        }
        $startRaw = trim((string) ($course['start_date'] ?? ''));
        if ($startRaw === '' || $startRaw === '0000-00-00') {
            continue;
        }
        $courseStart = DateTimeImmutable::createFromFormat('Y-m-d', substr($startRaw, 0, 10));
        if (!$courseStart) {
            continue;
        }
        $weeks = max(1, min(52, (int) ($course['weeks_count'] ?? 8)));
        $courseEnd = $courseStart->modify('+' . (($weeks * 7) - 1) . ' days');
        $rangeStart = $from > $courseStart ? $from : $courseStart;
        $rangeEnd = $to < $courseEnd ? $to : $courseEnd;
        if ($rangeStart > $rangeEnd) {
            continue;
        }

        for ($d = $rangeStart; $d <= $rangeEnd; $d = $d->modify('+1 day')) {
            $n = (int) $d->format('N');
            $ymd = $d->format('Y-m-d');
            $weekNo = (int) floor(($d->getTimestamp() - $courseStart->getTimestamp()) / 86400 / 7) + 1;
            foreach ($slots as $slot) {
                if ((int) $slot['weekday'] !== $n) {
                    continue;
                }
                $startTime = substr((string) $slot['start_time'], 0, 5);
                $endTime = !empty($slot['end_time']) ? substr((string) $slot['end_time'], 0, 5) : null;
                $events[] = [
                    'date' => $ymd,
                    'time' => $startTime,
                    'end_time' => $endTime,
                    'type' => 'lesson',
                    'label' => 'Ders',
                    'title' => trim((string) ($slot['label'] ?? '')) !== '' ? (string) $slot['label'] : 'Canlı ders',
                    'course_id' => $cid,
                    'course_title' => (string) $course['title'],
                    'meta' => $weekNo > 0 ? ($weekNo . '. hafta') : null,
                    'url' => null,
                    'session' => null,
                ];
            }
        }
    }

    $liveStmt = db()->prepare(
        "SELECT ls.*, c.title AS course_title
         FROM live_sessions ls
         INNER JOIN courses c ON c.id = ls.course_id
         WHERE (ls.instructor_id = ? OR c.instructor_id = ?)
           AND ls.status IN ('scheduled','live','completed')
           AND DATE(ls.starts_at) BETWEEN ? AND ?"
    );
    $liveStmt->execute([$instructorId, $instructorId, $fromYmd, $toYmd]);
    foreach ($liveStmt->fetchAll() ?: [] as $ls) {
        $ymd = date('Y-m-d', strtotime((string) $ls['starts_at']));
        $join = null;
        $url = null;
        if (in_array(($ls['status'] ?? ''), ['scheduled', 'live'], true)) {
            $join = meeting_join_for_live_session($ls, 'host');
            if (!empty($join['ready']) && !empty($join['url'])) {
                $url = (string) $join['url'];
            }
        } elseif (!empty($ls['recording_url'])) {
            $url = (string) $ls['recording_url'];
        }
        $events[] = [
            'date' => $ymd,
            'time' => date('H:i', strtotime((string) $ls['starts_at'])),
            'end_time' => !empty($ls['ends_at']) ? date('H:i', strtotime((string) $ls['ends_at'])) : null,
            'type' => ($ls['status'] ?? '') === 'live' ? 'live' : 'session',
            'label' => ($ls['status'] ?? '') === 'live' ? 'Canlı' : 'Oturum',
            'title' => (string) ($ls['title'] ?? 'Canlı ders'),
            'course_id' => (int) $ls['course_id'],
            'course_title' => (string) ($ls['course_title'] ?? ''),
            'meta' => null,
            'url' => $url,
            'session' => $ls,
            'join' => $join,
        ];
    }

    usort($events, static function (array $a, array $b): int {
        $c = strcmp($a['date'], $b['date']);
        if ($c !== 0) {
            return $c;
        }

        return strcmp((string) ($a['time'] ?? ''), (string) ($b['time'] ?? ''));
    });

    return $events;
}

/**
 * @param list<array<string,mixed>> $events
 * @return array<string, list<array<string,mixed>>>
 */
function teacher_calendar_group_by_date(array $events): array
{
    $out = [];
    foreach ($events as $ev) {
        $out[$ev['date']][] = $ev;
    }

    return $out;
}

/** @return list<array<string, mixed>> */
function teacher_certificate_requests(int $instructorId): array
{
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT cr.*, u.name AS student_name, u.email AS student_email,
                c.title AS course_title, e.progress_percent
         FROM certificate_requests cr
         INNER JOIN courses c ON c.id = cr.course_id AND c.instructor_id = :iid
         INNER JOIN users u ON u.id = cr.user_id
         LEFT JOIN enrollments e ON e.user_id = cr.user_id AND e.course_id = cr.course_id
         ORDER BY FIELD(cr.status, "pending", "approved", "rejected"), cr.requested_at DESC'
    );
    $stmt->execute(['iid' => $instructorId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * @return array{ok:bool,error?:string}
 */
function teacher_review_certificate(int $teacherUserId, int $requestId, string $action, string $note = ''): array
{
    $instructorId = teacher_instructor_id($teacherUserId);
    if ($instructorId === null) {
        return ['ok' => false, 'error' => 'Eğitmen profili bulunamadı.'];
    }

    $action = $action === 'approve' ? 'approve' : 'reject';

    $stmt = db()->prepare(
        'SELECT cr.*, c.instructor_id
         FROM certificate_requests cr
         INNER JOIN courses c ON c.id = cr.course_id
         WHERE cr.id = :id AND c.instructor_id = :iid
         LIMIT 1'
    );
    $stmt->execute(['id' => $requestId, 'iid' => $instructorId]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['ok' => false, 'error' => 'Başvuru bulunamadı.'];
    }
    if (($row['status'] ?? '') !== 'pending') {
        return ['ok' => false, 'error' => 'Bu başvuru zaten işlenmiş.'];
    }

    if ($action === 'approve') {
        $issue = certificate_issue_for_user((int) $row['user_id'], (int) $row['course_id']);
        if (!$issue['ok']) {
            return ['ok' => false, 'error' => $issue['error'] ?? 'Sertifika oluşturulamadı.'];
        }

        $upd = db()->prepare(
            'UPDATE certificate_requests
             SET status = "approved", teacher_note = :note, reviewed_at = NOW(), reviewed_by = :tid
             WHERE id = :id'
        );
        $upd->execute([
            'note' => $note !== '' ? $note : 'Eğitmen onayı — sertifika öğrenci paneline teslim edildi.',
            'tid' => $teacherUserId,
            'id' => $requestId,
        ]);

        return ['ok' => true];
    }

    $upd = db()->prepare(
        'UPDATE certificate_requests
         SET status = "rejected", teacher_note = :note, reviewed_at = NOW(), reviewed_by = :tid
         WHERE id = :id'
    );
    $upd->execute(['note' => $note !== '' ? $note : 'Başvuru reddedildi.', 'tid' => $teacherUserId, 'id' => $requestId]);

    return ['ok' => true];
}

/** @return list<array<string, mixed>> */
function teacher_messages(int $instructorId): array
{
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT m.*, u.name AS student_name, u.email AS student_email, c.title AS course_title
         FROM teacher_messages m
         LEFT JOIN users u ON u.id = m.student_user_id
         LEFT JOIN courses c ON c.id = m.course_id
         WHERE m.instructor_id = :iid AND m.parent_id IS NULL
         ORDER BY m.created_at DESC'
    );
    $stmt->execute(['iid' => $instructorId]);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function teacher_message_thread(int $instructorId, int $messageId): array
{
    if (!db_available() || $instructorId < 1 || $messageId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT m.*, u.name AS student_name
         FROM teacher_messages m
         LEFT JOIN users u ON u.id = m.student_user_id
         WHERE m.instructor_id = :iid AND (m.id = :id OR m.parent_id = :id2)
         ORDER BY m.created_at ASC'
    );
    $stmt->execute(['iid' => $instructorId, 'id' => $messageId, 'id2' => $messageId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * @return array{ok:bool,error?:string}
 */
function teacher_reply_message(int $teacherUserId, int $parentId, string $body): array
{
    $instructorId = teacher_instructor_id($teacherUserId);
    if ($instructorId === null) {
        return ['ok' => false, 'error' => 'Eğitmen profili bulunamadı.'];
    }

    $body = trim($body);
    if ($body === '') {
        return ['ok' => false, 'error' => 'Yanıt boş olamaz.'];
    }

    $stmt = db()->prepare(
        'SELECT * FROM teacher_messages WHERE id = :id AND instructor_id = :iid AND parent_id IS NULL LIMIT 1'
    );
    $stmt->execute(['id' => $parentId, 'iid' => $instructorId]);
    $parent = $stmt->fetch();
    if (!$parent) {
        return ['ok' => false, 'error' => 'Mesaj bulunamadı.'];
    }

    $ins = db()->prepare(
        'INSERT INTO teacher_messages
            (instructor_id, student_user_id, course_id, subject, body, sender_role, parent_id, is_read, created_at)
         VALUES (:iid, :sid, :cid, :subject, :body, "teacher", :pid, 1, NOW())'
    );
    $ins->execute([
        'iid' => $instructorId,
        'sid' => $parent['student_user_id'],
        'cid' => $parent['course_id'],
        'subject' => 'Yanıt: ' . $parent['subject'],
        'body' => $body,
        'pid' => $parentId,
    ]);

    $mark = db()->prepare('UPDATE teacher_messages SET is_read = 1 WHERE id = :id');
    $mark->execute(['id' => $parentId]);

    return ['ok' => true];
}

/**
 * Eğitmen → platform sorumlusu (admin) mesajı
 * @return array{ok:bool,error?:string}
 */
function teacher_contact_admin(int $teacherUserId, string $subject, string $body): array
{
    $instructorId = teacher_instructor_id($teacherUserId);
    if ($instructorId === null) {
        return ['ok' => false, 'error' => 'Eğitmen profili bulunamadı.'];
    }

    $subject = trim($subject);
    $body = trim($body);
    if ($subject === '' || $body === '') {
        return ['ok' => false, 'error' => 'Konu ve mesaj gerekli.'];
    }

    $ins = db()->prepare(
        'INSERT INTO teacher_messages
            (instructor_id, student_user_id, course_id, subject, body, sender_role, parent_id, is_read, created_at)
         VALUES (:iid, NULL, NULL, :subject, :body, "teacher", NULL, 0, NOW())'
    );
    $ins->execute([
        'iid' => $instructorId,
        'subject' => '[Sorumlu] ' . $subject,
        'body' => $body,
    ]);

    return ['ok' => true];
}

/** @return array{courses:int,students:int,sessions:int,cert_pending:int,unread:int} */
function teacher_stats(int $instructorId): array
{
    $courses = teacher_courses($instructorId);
    $students = teacher_students($instructorId);
    $sessions = array_filter(
        teacher_sessions($instructorId),
        static fn (array $s): bool => in_array(($s['status'] ?? ''), ['scheduled', 'live'], true)
            && strtotime((string) $s['starts_at']) >= time() - 3600
    );
    $certs = array_filter(
        teacher_certificate_requests($instructorId),
        static fn (array $r): bool => ($r['status'] ?? '') === 'pending'
    );
    $unread = 0;
    foreach (teacher_messages($instructorId) as $m) {
        if (($m['sender_role'] ?? '') === 'student' && empty($m['is_read'])) {
            $unread++;
        }
    }

    // Benzersiz öğrenci
    $uniqueStudents = [];
    foreach ($students as $s) {
        $uniqueStudents[(int) $s['user_id']] = true;
    }

    return [
        'courses' => count($courses),
        'students' => count($uniqueStudents),
        'sessions' => count($sessions),
        'cert_pending' => count($certs),
        'unread' => $unread,
    ];
}

/**
 * @return array{label:string,class:string}
 */
function course_approval_badge(?string $status, int|bool $isPublished = 0): array
{
    $status = (string) ($status ?: 'draft');
    if ($status === 'approved' && !empty($isPublished)) {
        return ['label' => 'Yayında', 'class' => 'is-ok'];
    }

    return match ($status) {
        'pending' => ['label' => 'Onay bekliyor', 'class' => 'is-warn'],
        'rejected' => ['label' => 'Revizyon gerekli', 'class' => 'is-danger'],
        'approved' => ['label' => 'Onaylı (taslak)', 'class' => 'is-ok'],
        default => ['label' => 'Taslak', 'class' => 'is-muted'],
    };
}

function teacher_owns_course(int $courseId, ?int $instructorId = null): bool
{
    $iid = $instructorId ?? teacher_instructor_id();
    $uid = teacher_user_id();
    if (!$iid || $courseId < 1 || !db_available()) {
        return false;
    }

    try {
        $stmt = db()->prepare(
            'SELECT id FROM courses
             WHERE id = :id
               AND (instructor_id = :iid OR (created_by IS NOT NULL AND created_by = :uid))
             LIMIT 1'
        );
        $stmt->execute(['id' => $courseId, 'iid' => $iid, 'uid' => $uid]);
    } catch (Throwable $e) {
        $stmt = db()->prepare('SELECT id FROM courses WHERE id = :id AND instructor_id = :iid LIMIT 1');
        $stmt->execute(['id' => $courseId, 'iid' => $iid]);
    }

    return (bool) $stmt->fetch();
}

function teacher_course_by_id(int $courseId, ?int $instructorId = null): ?array
{
    $iid = $instructorId ?? teacher_instructor_id();
    if (!$iid || $courseId < 1) {
        return null;
    }

    $course = admin_course_by_id($courseId);
    if ($course === null) {
        return null;
    }

    $assigned = (int) ($course['instructor_id'] ?? 0) === (int) $iid;
    $created = (int) ($course['created_by'] ?? 0) === teacher_user_id()
        && (int) ($course['created_by'] ?? 0) > 0;
    if (!$assigned && !$created) {
        return null;
    }

    return $course;
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function teacher_create_course(array $data): array
{
    $iid = teacher_instructor_id();
    $uid = teacher_user_id();
    if (!$iid) {
        return ['ok' => false, 'error' => 'Eğitmen profili bulunamadı.'];
    }

    $data['instructor_id'] = $iid;
    $data['is_published'] = 0;
    $data['featured'] = 0;
    $data['price'] = ''; // Fiyatı yalnızca yönetim belirler
    $res = admin_create_course($data);
    if (!$res['ok']) {
        return $res;
    }

    $id = (int) ($res['id'] ?? 0);
    if ($id > 0) {
        try {
            $stmt = db()->prepare(
                'UPDATE courses
                 SET approval_status = "draft",
                     submitted_at = NULL,
                     reviewed_at = NULL,
                     reviewed_by = NULL,
                     review_note = NULL,
                     created_by = :uid
                 WHERE id = :id'
            );
            $stmt->execute(['id' => $id, 'uid' => $uid > 0 ? $uid : null]);
        } catch (Throwable $e) {
            db()->prepare(
                'UPDATE courses
                 SET approval_status = "draft", submitted_at = NULL, reviewed_at = NULL, reviewed_by = NULL, review_note = NULL
                 WHERE id = :id'
            )->execute(['id' => $id]);
        }
    }

    return $res;
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function teacher_update_course(int $courseId, array $data): array
{
    $course = teacher_course_by_id($courseId);
    if ($course === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı veya size ait değil.'];
    }

    $data['instructor_id'] = (int) $course['instructor_id'];
    $data['is_published'] = (int) ($course['is_published'] ?? 0);
    $data['featured'] = (int) ($course['featured'] ?? 0);
    // Eğitmen fiyat değiştiremez — mevcut değer korunur
    $data['price'] = $course['price'] !== null && $course['price'] !== ''
        ? (string) $course['price']
        : '';
    // Adım 1 alanları zorunlu değil; boş başlıkta mevcut/taslak korunur
    if (trim((string) ($data['title'] ?? '')) === '') {
        $data['title'] = trim((string) ($course['title'] ?? '')) !== ''
            ? (string) $course['title']
            : 'Taslak kurs';
    }
    $res = admin_update_course($courseId, $data);
    if (!$res['ok']) {
        return $res;
    }

    $status = (string) ($course['approval_status'] ?? 'draft');
    if ($status === 'rejected') {
        db()->prepare(
            'UPDATE courses SET approval_status = "draft", review_note = NULL WHERE id = :id'
        )->execute(['id' => $courseId]);
    }

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function teacher_submit_course(int $courseId): array
{
    $course = teacher_course_by_id($courseId);
    if ($course === null) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı veya size ait değil.'];
    }

    if (trim((string) ($course['title'] ?? '')) === '') {
        return ['ok' => false, 'error' => 'Göndermeden önce kurs başlığını doldurun.'];
    }

    $stmt = db()->prepare(
        'UPDATE courses
         SET approval_status = "pending",
             submitted_at = NOW(),
             is_published = 0,
             reviewed_at = NULL,
             reviewed_by = NULL,
             review_note = NULL
         WHERE id = :id'
    );
    $stmt->execute(['id' => $courseId]);

    notify_role(
        'admin',
        'Kurs onay bekliyor',
        (string) ($course['title'] ?? 'Kurs'),
        notifications_panel_link('admin', 'panel/kurslar/' . $courseId),
        'course'
    );

    return ['ok' => true];
}

/**
 * @return array{ok:bool,error?:string}
 */
function teacher_save_course_plan(int $courseId, int $weeksCount, ?string $startDate, array $slots): array
{
    if (!teacher_owns_course($courseId)) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    return admin_save_course_plan($courseId, $weeksCount, $startDate, $slots);
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function teacher_save_curriculum_week(int $courseId, int $weekNumber, array $data): array
{
    if (!teacher_owns_course($courseId)) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    return admin_save_curriculum_week($courseId, $weekNumber, $data);
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function teacher_save_curriculum_item(int $courseId, array $data, ?int $itemId = null): array
{
    if (!teacher_owns_course($courseId)) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    return admin_save_curriculum_item($courseId, $data, $itemId);
}

/**
 * @return array{ok:bool,error?:string}
 */
function teacher_delete_curriculum_item(int $courseId, int $itemId): array
{
    if (!teacher_owns_course($courseId)) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    return admin_delete_curriculum_item($courseId, $itemId);
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function teacher_create_assignment(int $courseId, array $data): array
{
    if (!teacher_owns_course($courseId) || !db_available()) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'Ödev başlığı gerekli.'];
    }

    $startsAt = teacher_parse_datetime_local($data['starts_at'] ?? null);
    $dueAt = teacher_parse_datetime_local($data['due_at'] ?? null);
    if ($startsAt !== null && $dueAt !== null && $dueAt < $startsAt) {
        return ['ok' => false, 'error' => 'Bitiş, başlangıçtan önce olamaz.'];
    }

    $active = isset($data['is_active']) && (
        (string) $data['is_active'] === '1'
        || $data['is_active'] === 1
        || $data['is_active'] === true
        || (string) $data['is_active'] === 'on'
    );

    $stmt = db()->prepare(
        'INSERT INTO assignments (course_id, title, description, starts_at, due_at, max_score, is_active)
         VALUES (:cid, :title, :description, :starts_at, :due_at, :max_score, :is_active)'
    );
    $stmt->execute([
        'cid' => $courseId,
        'title' => $title,
        'description' => trim((string) ($data['description'] ?? '')) ?: null,
        'starts_at' => $startsAt,
        'due_at' => $dueAt,
        'max_score' => max(1, min(1000, (int) ($data['max_score'] ?? 100))),
        'is_active' => $active ? 1 : 0,
    ]);

    return ['ok' => true, 'id' => (int) db()->lastInsertId()];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function teacher_update_assignment(int $courseId, int $assignmentId, array $data): array
{
    if (!teacher_owns_course($courseId) || !db_available() || $assignmentId < 1) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'Ödev başlığı gerekli.'];
    }

    $startsAt = teacher_parse_datetime_local($data['starts_at'] ?? null);
    $dueAt = teacher_parse_datetime_local($data['due_at'] ?? null);
    if ($startsAt !== null && $dueAt !== null && $dueAt < $startsAt) {
        return ['ok' => false, 'error' => 'Bitiş, başlangıçtan önce olamaz.'];
    }

    $active = isset($data['is_active']) && (
        (string) $data['is_active'] === '1'
        || $data['is_active'] === 1
        || $data['is_active'] === true
        || (string) $data['is_active'] === 'on'
    );

    $stmt = db()->prepare(
        'UPDATE assignments
         SET title = :title,
             description = :description,
             starts_at = :starts_at,
             due_at = :due_at,
             max_score = :max_score,
             is_active = :is_active
         WHERE id = :id AND course_id = :cid'
    );
    $stmt->execute([
        'title' => $title,
        'description' => trim((string) ($data['description'] ?? '')) ?: null,
        'starts_at' => $startsAt,
        'due_at' => $dueAt,
        'max_score' => max(1, min(1000, (int) ($data['max_score'] ?? 100))),
        'is_active' => $active ? 1 : 0,
        'id' => $assignmentId,
        'cid' => $courseId,
    ]);

    return $stmt->rowCount() >= 0
        ? ['ok' => true]
        : ['ok' => false, 'error' => 'Ödev güncellenemedi.'];
}

/**
 * @return array{ok:bool,error?:string}
 */
function teacher_delete_assignment(int $courseId, int $assignmentId): array
{
    if (!teacher_owns_course($courseId) || !db_available() || $assignmentId < 1) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    $stmt = db()->prepare('DELETE FROM assignments WHERE id = :id AND course_id = :cid');
    $stmt->execute(['id' => $assignmentId, 'cid' => $courseId]);

    return $stmt->rowCount() > 0 ? ['ok' => true] : ['ok' => false, 'error' => 'Ödev bulunamadı.'];
}

/**
 * @return array{ok:bool,error?:string}
 */
function teacher_set_assignment_active(int $courseId, int $assignmentId, bool $active): array
{
    if (!teacher_owns_course($courseId)) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    $stmt = db()->prepare(
        'UPDATE assignments SET is_active = :a WHERE id = :id AND course_id = :cid'
    );
    $stmt->execute(['a' => $active ? 1 : 0, 'id' => $assignmentId, 'cid' => $courseId]);

    return $stmt->rowCount() > 0 ? ['ok' => true] : ['ok' => false, 'error' => 'Ödev bulunamadı.'];
}

/** datetime-local → Y-m-d H:i:s */
function teacher_parse_datetime_local(mixed $raw): ?string
{
    $raw = trim((string) ($raw ?? ''));
    if ($raw === '') {
        return null;
    }
    $ts = strtotime(str_replace('T', ' ', $raw));

    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}

function teacher_datetime_local_value(mixed $dt): string
{
    $dt = trim((string) ($dt ?? ''));
    if ($dt === '' || $dt === '0000-00-00 00:00:00') {
        return '';
    }
    $ts = strtotime($dt);

    return $ts ? date('Y-m-d\TH:i', $ts) : '';
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string,id?:int}
 */
function teacher_create_exam(int $courseId, array $data): array
{
    if (!teacher_owns_course($courseId) || !db_available()) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    $title = trim((string) ($data['title'] ?? ''));
    if ($title === '') {
        return ['ok' => false, 'error' => 'Sınav başlığı gerekli.'];
    }

    $startsAt = teacher_parse_datetime_local($data['starts_at'] ?? null);
    $endsAt = teacher_parse_datetime_local($data['ends_at'] ?? null);
    if ($startsAt !== null && $endsAt !== null && $endsAt < $startsAt) {
        return ['ok' => false, 'error' => 'Bitiş, başlangıçtan önce olamaz.'];
    }

    $status = (string) ($data['status'] ?? 'draft');
    if (!in_array($status, ['draft', 'open', 'closed'], true)) {
        $status = 'draft';
    }

    $stmt = db()->prepare(
        'INSERT INTO exams (course_id, title, description, duration_minutes, starts_at, ends_at, status, pass_score)
         VALUES (:cid, :title, :description, :duration, :starts_at, :ends_at, :status, :pass)'
    );
    $stmt->execute([
        'cid' => $courseId,
        'title' => $title,
        'description' => trim((string) ($data['description'] ?? '')) ?: null,
        'duration' => max(5, min(300, (int) ($data['duration_minutes'] ?? 45))),
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
        'status' => $status,
        'pass' => max(0, min(100, (int) ($data['pass_score'] ?? 60))),
    ]);

    return ['ok' => true, 'id' => (int) db()->lastInsertId()];
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function teacher_save_exam_question(int $courseId, int $examId, array $data, ?int $questionId = null): array
{
    if (!teacher_owns_course($courseId)) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    $exam = admin_exam_by_id($examId);
    if ($exam === null || (int) ($exam['course_id'] ?? 0) !== $courseId) {
        return ['ok' => false, 'error' => 'Sınav bu kursa ait değil.'];
    }

    return admin_save_exam_question($examId, $data, $questionId);
}

/**
 * @return array{ok:bool,error?:string}
 */
function teacher_delete_exam_question(int $courseId, int $examId, int $questionId): array
{
    if (!teacher_owns_course($courseId)) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    $exam = admin_exam_by_id($examId);
    if ($exam === null || (int) ($exam['course_id'] ?? 0) !== $courseId) {
        return ['ok' => false, 'error' => 'Sınav bu kursa ait değil.'];
    }

    return admin_delete_exam_question($examId, $questionId);
}

/**
 * @return array{ok:bool,error?:string}
 */
function teacher_set_exam_status(int $courseId, int $examId, string $status): array
{
    if (!teacher_owns_course($courseId)) {
        return ['ok' => false, 'error' => 'Bu kurs size ait değil.'];
    }

    $exam = admin_exam_by_id($examId);
    if ($exam === null || (int) ($exam['course_id'] ?? 0) !== $courseId) {
        return ['ok' => false, 'error' => 'Sınav bu kursa ait değil.'];
    }

    return admin_set_exam_status($examId, $status);
}

/** @return list<array<string, mixed>> */
function teacher_course_assignments(int $courseId): array
{
    if (!db_available() || $courseId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT a.*,
                (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS submission_count
         FROM assignments a
         WHERE a.course_id = :cid
         ORDER BY a.created_at DESC'
    );
    $stmt->execute(['cid' => $courseId]);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function teacher_course_exams(int $courseId): array
{
    if (!db_available() || $courseId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT ex.*,
                (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id = ex.id) AS question_count
         FROM exams ex
         WHERE ex.course_id = :cid
         ORDER BY ex.created_at DESC'
    );
    $stmt->execute(['cid' => $courseId]);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function teacher_course_students(int $courseId): array
{
    if (!db_available() || $courseId < 1 || !teacher_owns_course($courseId)) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT u.id, u.name, u.email, e.status, e.progress_percent
         FROM enrollments e
         INNER JOIN users u ON u.id = e.user_id
         WHERE e.course_id = :cid AND e.status IN ("active","completed","pending")
         ORDER BY u.name ASC'
    );
    $stmt->execute(['cid' => $courseId]);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function teacher_assignments(?int $instructorId = null): array
{
    $instructorId = $instructorId ?? (teacher_instructor_id() ?? 0);
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT a.*, c.title AS course_title,
                (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.status IN ("submitted","graded","returned")) AS submission_count,
                (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.status = "submitted") AS pending_count,
                (SELECT COUNT(*) FROM assignment_assignees aa WHERE aa.assignment_id = a.id) AS assignee_count
         FROM assignments a
         INNER JOIN courses c ON c.id = a.course_id AND c.instructor_id = :iid
         ORDER BY a.due_at IS NULL, a.due_at DESC, a.created_at DESC'
    );
    $stmt->execute(['iid' => $instructorId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Not bekleyen ödev teslimleri.
 *
 * @return list<array<string, mixed>>
 */
function teacher_assignment_pending_submissions(?int $instructorId = null, int $limit = 40): array
{
    $instructorId = $instructorId ?? (teacher_instructor_id() ?? 0);
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT s.id, s.assignment_id, s.user_id, s.status, s.submitted_at, s.score, s.original_name,
                u.name AS student_name, u.email AS student_email,
                a.title AS assignment_title, a.max_score, c.title AS course_title
         FROM assignment_submissions s
         INNER JOIN assignments a ON a.id = s.assignment_id
         INNER JOIN courses c ON c.id = a.course_id AND c.instructor_id = :iid
         INNER JOIN users u ON u.id = s.user_id
         WHERE s.status = "submitted"
         ORDER BY s.submitted_at ASC
         LIMIT ' . max(1, $limit)
    );
    $stmt->execute(['iid' => $instructorId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Eğitmene ait tüm ödev teslimleri (bekleyen + notlanan).
 *
 * @return list<array<string, mixed>>
 */
function teacher_assignment_review_submissions(?int $instructorId = null, int $limit = 120): array
{
    $instructorId = $instructorId ?? (teacher_instructor_id() ?? 0);
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT s.id, s.assignment_id, s.user_id, s.status, s.submitted_at, s.score, s.original_name,
                s.resubmit_allowed, s.graded_at,
                u.name AS student_name, u.email AS student_email,
                a.title AS assignment_title, a.max_score, c.title AS course_title
         FROM assignment_submissions s
         INNER JOIN assignments a ON a.id = s.assignment_id
         INNER JOIN courses c ON c.id = a.course_id AND c.instructor_id = :iid
         INNER JOIN users u ON u.id = s.user_id
         WHERE s.status IN ("submitted", "graded", "returned")
         ORDER BY
            CASE WHEN s.status = "submitted" THEN 0 ELSE 1 END ASC,
            COALESCE(s.submitted_at, s.graded_at) DESC
         LIMIT ' . max(1, $limit)
    );
    $stmt->execute(['iid' => $instructorId]);

    return $stmt->fetchAll() ?: [];
}

function teacher_assignment_by_id(int $assignmentId): ?array
{
    if (!db_available() || $assignmentId < 1) {
        return null;
    }

    $instructorId = teacher_instructor_id() ?? 0;
    $stmt = db()->prepare(
        'SELECT a.*, c.title AS course_title, c.instructor_id
         FROM assignments a
         INNER JOIN courses c ON c.id = a.course_id
         WHERE a.id = :id AND c.instructor_id = :iid
         LIMIT 1'
    );
    $stmt->execute(['id' => $assignmentId, 'iid' => $instructorId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

function teacher_assignment_submission_by_id(int $submissionId): ?array
{
    if (!db_available() || $submissionId < 1) {
        return null;
    }

    $instructorId = teacher_instructor_id() ?? 0;
    $stmt = db()->prepare(
        'SELECT s.*, u.name AS student_name, u.email AS student_email,
                a.title AS assignment_title, a.max_score, a.course_id,
                c.title AS course_title, c.instructor_id
         FROM assignment_submissions s
         INNER JOIN assignments a ON a.id = s.assignment_id
         INNER JOIN courses c ON c.id = a.course_id
         INNER JOIN users u ON u.id = s.user_id
         WHERE s.id = :sid AND c.instructor_id = :iid
         LIMIT 1'
    );
    $stmt->execute(['sid' => $submissionId, 'iid' => $instructorId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/** @return list<int> */
function teacher_assignment_assignee_ids(int $assignmentId): array
{
    if (!db_available() || $assignmentId < 1) {
        return [];
    }

    try {
        $stmt = db()->prepare('SELECT user_id FROM assignment_assignees WHERE assignment_id = :id');
        $stmt->execute(['id' => $assignmentId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * @param list<int> $userIds boş = tüm sınıf
 * @return array{ok:bool,error?:string}
 */
function teacher_set_assignment_assignees(int $assignmentId, array $userIds): array
{
    $assignment = teacher_assignment_by_id($assignmentId);
    if ($assignment === null) {
        return ['ok' => false, 'error' => 'Ödev bulunamadı.'];
    }

    $courseId = (int) $assignment['course_id'];
    $allowed = [];
    foreach (teacher_course_students($courseId) as $st) {
        $allowed[(int) $st['id']] = true;
    }

    $ids = [];
    foreach ($userIds as $uid) {
        $uid = (int) $uid;
        if ($uid > 0 && isset($allowed[$uid])) {
            $ids[$uid] = true;
        }
    }
    $ids = array_keys($ids);

    try {
        db()->prepare('DELETE FROM assignment_assignees WHERE assignment_id = :id')->execute(['id' => $assignmentId]);
        if ($ids !== []) {
            $ins = db()->prepare(
                'INSERT INTO assignment_assignees (assignment_id, user_id) VALUES (:aid, :uid)'
            );
            foreach ($ids as $uid) {
                $ins->execute(['aid' => $assignmentId, 'uid' => $uid]);
            }
        }

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Atama kaydedilemedi. Migration uygulandı mı?'];
    }
}

/**
 * @return array{ok:bool,error?:string}
 */
function teacher_grade_submission(int $assignmentId, int $submissionId, ?int $score, string $feedback = '', string $status = 'graded'): array
{
    if (teacher_assignment_by_id($assignmentId) === null) {
        return ['ok' => false, 'error' => 'Ödev size ait değil.'];
    }

    return admin_grade_submission($assignmentId, $submissionId, $score, $feedback, $status);
}

/** @return list<array<string, mixed>> */
function teacher_exams(?int $instructorId = null): array
{
    $instructorId = $instructorId ?? (teacher_instructor_id() ?? 0);
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT ex.*, c.title AS course_title,
                (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id = ex.id) AS question_count,
                (SELECT COUNT(*) FROM exam_attempts ea WHERE ea.exam_id = ex.id AND ea.status IN ("submitted","graded")) AS attempt_count,
                (SELECT COUNT(*) FROM exam_attempts ea WHERE ea.exam_id = ex.id AND ea.status IN ("submitted","graded") AND ea.pending_review = 1) AS pending_count,
                (SELECT COUNT(*) FROM exam_assignees xa WHERE xa.exam_id = ex.id) AS assignee_count
         FROM exams ex
         INNER JOIN courses c ON c.id = ex.course_id AND c.instructor_id = :iid
         ORDER BY ex.starts_at IS NULL, ex.starts_at DESC, ex.created_at DESC'
    );
    $stmt->execute(['iid' => $instructorId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Değerlendirme bekleyen sınav denemeleri (eğitmenin kursları).
 *
 * @return list<array<string, mixed>>
 */
function teacher_exam_pending_attempts(?int $instructorId = null, int $limit = 40): array
{
    $instructorId = $instructorId ?? (teacher_instructor_id() ?? 0);
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT a.id, a.exam_id, a.user_id, a.status, a.pending_review, a.submitted_at, a.score,
                u.name AS student_name, u.email AS student_email,
                ex.title AS exam_title, c.title AS course_title
         FROM exam_attempts a
         INNER JOIN exams ex ON ex.id = a.exam_id
         INNER JOIN courses c ON c.id = ex.course_id AND c.instructor_id = :iid
         INNER JOIN users u ON u.id = a.user_id
         WHERE a.status IN ("submitted","graded")
           AND a.pending_review = 1
         ORDER BY COALESCE(a.submitted_at, a.started_at) ASC
         LIMIT ' . max(1, $limit)
    );
    $stmt->execute(['iid' => $instructorId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Eğitmene ait tüm sınav denemeleri (bekleyen + notlanan).
 *
 * @return list<array<string, mixed>>
 */
function teacher_exam_review_attempts(?int $instructorId = null, int $limit = 120): array
{
    $instructorId = $instructorId ?? (teacher_instructor_id() ?? 0);
    if (!db_available() || $instructorId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT a.id, a.exam_id, a.user_id, a.status, a.pending_review, a.submitted_at, a.score,
                a.passed, a.retake_allowed, a.started_at,
                u.name AS student_name, u.email AS student_email,
                ex.title AS exam_title, c.title AS course_title
         FROM exam_attempts a
         INNER JOIN exams ex ON ex.id = a.exam_id
         INNER JOIN courses c ON c.id = ex.course_id AND c.instructor_id = :iid
         INNER JOIN users u ON u.id = a.user_id
         WHERE a.status IN ("submitted", "graded")
         ORDER BY
            CASE WHEN a.pending_review = 1 THEN 0 ELSE 1 END ASC,
            COALESCE(a.submitted_at, a.started_at) DESC
         LIMIT ' . max(1, $limit)
    );
    $stmt->execute(['iid' => $instructorId]);

    return $stmt->fetchAll() ?: [];
}

function teacher_exam_attempt_by_id(int $attemptId): ?array
{
    if (!db_available() || $attemptId < 1) {
        return null;
    }

    $instructorId = teacher_instructor_id() ?? 0;
    $stmt = db()->prepare(
        'SELECT a.*, u.name AS student_name, u.email AS student_email,
                ex.title AS exam_title, ex.pass_score, ex.course_id,
                c.title AS course_title, c.instructor_id
         FROM exam_attempts a
         INNER JOIN exams ex ON ex.id = a.exam_id
         INNER JOIN courses c ON c.id = ex.course_id
         INNER JOIN users u ON u.id = a.user_id
         WHERE a.id = :aid AND c.instructor_id = :iid
         LIMIT 1'
    );
    $stmt->execute(['aid' => $attemptId, 'iid' => $instructorId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/** @return list<array<string, mixed>> */
function teacher_exam_attempt_answers(int $attemptId): array
{
    if (!db_available() || $attemptId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT aa.*, q.question, q.question_type, q.points AS max_points, q.sort_order,
                q.option_a, q.option_b, q.option_c, q.option_d, q.answer_key, q.correct_option
         FROM exam_attempt_answers aa
         INNER JOIN exam_questions q ON q.id = aa.question_id
         WHERE aa.attempt_id = :aid
         ORDER BY q.sort_order ASC, q.id ASC'
    );
    $stmt->execute(['aid' => $attemptId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Klasik / açık uçlu cevaplara puan verip denemeyi sonuçlandırır.
 *
 * @param array<int|string, mixed> $pointsByAnswerId answer_id => puan
 * @return array{ok:bool,error?:string,score?:int,passed?:bool}
 */
function teacher_grade_exam_attempt(int $attemptId, array $pointsByAnswerId, ?string $feedback = null, bool $publish = true): array
{
    $attempt = teacher_exam_attempt_by_id($attemptId);
    if ($attempt === null) {
        return ['ok' => false, 'error' => 'Deneme bulunamadı.'];
    }
    if (!in_array((string) ($attempt['status'] ?? ''), ['submitted', 'graded'], true)) {
        return ['ok' => false, 'error' => 'Bu deneme henüz teslim edilmemiş.'];
    }

    $answers = teacher_exam_attempt_answers($attemptId);
    if ($answers === []) {
        return ['ok' => false, 'error' => 'Cevap kaydı yok.'];
    }

    $updAns = db()->prepare(
        'UPDATE exam_attempt_answers
         SET points_awarded = :pts, is_correct = :correct
         WHERE id = :id AND attempt_id = :aid'
    );

    $earned = 0;
    $max = 0;
    $payload = [];
    $stillPending = false;

    foreach ($answers as $row) {
        $answerId = (int) $row['id'];
        $qid = (int) $row['question_id'];
        $maxPts = max(0, (int) ($row['max_points'] ?? 0));
        $max += $maxPts;

        $needsManual = $row['points_awarded'] === null || $row['points_awarded'] === ''
            || $row['is_correct'] === null || $row['is_correct'] === '';

        if ($needsManual || array_key_exists($answerId, $pointsByAnswerId) || array_key_exists((string) $answerId, $pointsByAnswerId)) {
            $raw = $pointsByAnswerId[$answerId] ?? $pointsByAnswerId[(string) $answerId] ?? null;
            if ($raw === null || $raw === '') {
                if ($needsManual) {
                    $stillPending = true;
                    $pts = null;
                    $correct = null;
                } else {
                    $pts = (int) $row['points_awarded'];
                    $correct = (int) $row['is_correct'];
                }
            } else {
                $pts = max(0, min($maxPts, (int) $raw));
                $correct = ($maxPts > 0 && $pts >= $maxPts) ? 1 : 0;
                $updAns->execute([
                    'pts' => $pts,
                    'correct' => $correct,
                    'id' => $answerId,
                    'aid' => $attemptId,
                ]);
            }
        } else {
            $pts = $row['points_awarded'] !== null && $row['points_awarded'] !== ''
                ? (int) $row['points_awarded']
                : null;
            $correct = $row['is_correct'] !== null && $row['is_correct'] !== ''
                ? (int) $row['is_correct']
                : null;
            if ($pts === null || $correct === null) {
                $stillPending = true;
            }
        }

        if ($pts !== null) {
            $earned += $pts;
        }

        $payload[(string) $qid] = [
            'option' => $row['selected_option'] ?? null,
            'text' => $row['answer_text'] ?? null,
            'points' => $pts,
            'correct' => $correct,
        ];
    }

    if ($stillPending) {
        return ['ok' => false, 'error' => 'Tüm klasik sorulara puan verin.'];
    }

    $percent = $max > 0 ? (int) round(($earned / $max) * 100) : 0;
    $passScore = (int) ($attempt['pass_score'] ?? 60);
    $passed = $percent >= $passScore ? 1 : 0;
    $visible = $publish ? 1 : 0;
    $feedbackText = $feedback !== null ? trim($feedback) : null;
    if ($feedbackText === '') {
        $feedbackText = null;
    }

    $upd = db()->prepare(
        'UPDATE exam_attempts SET
            status = "graded",
            answers_json = :answers,
            score = :score,
            max_score = 100,
            passed = :passed,
            pending_review = 0,
            result_visible = :visible,
            feedback = :feedback
         WHERE id = :aid'
    );
    $upd->execute([
        'answers' => json_encode($payload, JSON_UNESCAPED_UNICODE),
        'score' => $percent,
        'passed' => $passed,
        'visible' => $visible,
        'feedback' => $feedbackText ?? ($attempt['feedback'] ?? null),
        'aid' => $attemptId,
    ]);

    if ($passed && !empty($attempt['course_id']) && function_exists('certificate_issue_for_user')) {
        $userId = (int) $attempt['user_id'];
        $courseId = (int) $attempt['course_id'];
        $check = db()->prepare('SELECT id FROM certificates WHERE user_id = :uid AND course_id = :cid LIMIT 1');
        $check->execute(['uid' => $userId, 'cid' => $courseId]);
        if (!$check->fetch()) {
            $enr = db()->prepare('SELECT progress_percent FROM enrollments WHERE user_id = :uid AND course_id = :cid LIMIT 1');
            $enr->execute(['uid' => $userId, 'cid' => $courseId]);
            $row = $enr->fetch();
            if ($row && (int) $row['progress_percent'] >= 80) {
                certificate_issue_for_user($userId, $courseId);
            }
        }
    }

    if ($publish) {
        notify_user(
            (int) $attempt['user_id'],
            'Sınav sonucunuz hazır',
            (string) ($attempt['exam_title'] ?? $attempt['title'] ?? 'Sınav') . ' · %' . $percent,
            notifications_panel_link('student', 'sonuclar'),
            'exam'
        );
    }

    return ['ok' => true, 'score' => $percent, 'passed' => (bool) $passed];
}

/**
 * Öğrenciye tamamlanmış sınav için tekrar deneme izni ver / kaldır.
 *
 * @return array{ok:bool,error?:string}
 */
function teacher_set_exam_retake(int $attemptId, bool $allow): array
{
    $attempt = teacher_exam_attempt_by_id($attemptId);
    if ($attempt === null) {
        return ['ok' => false, 'error' => 'Deneme bulunamadı.'];
    }
    if (!in_array((string) ($attempt['status'] ?? ''), ['submitted', 'graded'], true)) {
        return ['ok' => false, 'error' => 'Yalnızca tamamlanmış denemelere izin verilebilir.'];
    }

    try {
        $stmt = db()->prepare(
            'UPDATE exam_attempts SET retake_allowed = :flag WHERE id = :id'
        );
        $stmt->execute([
            'flag' => $allow ? 1 : 0,
            'id' => $attemptId,
        ]);

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Tekrar izni kaydedilemedi. Migration uygulandı mı?'];
    }
}

/**
 * Öğrenciye notlanmış ödev için yeniden yükleme izni ver / kaldır.
 *
 * @return array{ok:bool,error?:string}
 */
function teacher_set_assignment_resubmit(int $submissionId, bool $allow): array
{
    $submission = teacher_assignment_submission_by_id($submissionId);
    if ($submission === null) {
        return ['ok' => false, 'error' => 'Teslim bulunamadı.'];
    }
    if (!in_array((string) ($submission['status'] ?? ''), ['graded', 'returned'], true)) {
        return ['ok' => false, 'error' => 'Yalnızca değerlendirilmiş teslimlere izin verilebilir.'];
    }

    try {
        $stmt = db()->prepare(
            'UPDATE assignment_submissions SET resubmit_allowed = :flag WHERE id = :id'
        );
        $stmt->execute([
            'flag' => $allow ? 1 : 0,
            'id' => $submissionId,
        ]);

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Yeniden yükleme izni kaydedilemedi. Migration uygulandı mı?'];
    }
}

function teacher_exam_by_id(int $examId): ?array
{
    if (!db_available() || $examId < 1) {
        return null;
    }

    $instructorId = teacher_instructor_id() ?? 0;
    $stmt = db()->prepare(
        'SELECT ex.*, c.title AS course_title, c.instructor_id
         FROM exams ex
         INNER JOIN courses c ON c.id = ex.course_id
         WHERE ex.id = :id AND c.instructor_id = :iid
         LIMIT 1'
    );
    $stmt->execute(['id' => $examId, 'iid' => $instructorId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/**
 * @param array<string, mixed> $data
 * @return array{ok:bool,error?:string}
 */
function teacher_update_exam(int $examId, array $data): array
{
    $exam = teacher_exam_by_id($examId);
    if ($exam === null) {
        return ['ok' => false, 'error' => 'Sınav bulunamadı.'];
    }

    return admin_update_exam($examId, $data);
}

/** @return list<int> */
function teacher_exam_assignee_ids(int $examId): array
{
    if (!db_available() || $examId < 1) {
        return [];
    }

    try {
        $stmt = db()->prepare('SELECT user_id FROM exam_assignees WHERE exam_id = :id');
        $stmt->execute(['id' => $examId]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * @param list<int> $userIds
 * @return array{ok:bool,error?:string}
 */
function teacher_set_exam_assignees(int $examId, array $userIds): array
{
    $exam = teacher_exam_by_id($examId);
    if ($exam === null) {
        return ['ok' => false, 'error' => 'Sınav bulunamadı.'];
    }

    $courseId = (int) $exam['course_id'];
    $allowed = [];
    foreach (teacher_course_students($courseId) as $st) {
        $allowed[(int) $st['id']] = true;
    }

    $ids = [];
    foreach ($userIds as $uid) {
        $uid = (int) $uid;
        if ($uid > 0 && isset($allowed[$uid])) {
            $ids[$uid] = true;
        }
    }
    $ids = array_keys($ids);

    try {
        db()->prepare('DELETE FROM exam_assignees WHERE exam_id = :id')->execute(['id' => $examId]);
        if ($ids !== []) {
            $ins = db()->prepare('INSERT INTO exam_assignees (exam_id, user_id) VALUES (:eid, :uid)');
            foreach ($ids as $uid) {
                $ins->execute(['eid' => $examId, 'uid' => $uid]);
            }
        }

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Atama kaydedilemedi. Migration uygulandı mı?'];
    }
}

/**
 * @return array{flash:string,flashType:string}
 */
function teacher_handle_assignments_post(): array
{
    $out = ['flash' => '', 'flashType' => 'success'];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $res = teacher_create_assignment($courseId, $_POST);
        if ($res['ok']) {
            $assignees = $_POST['assignee_ids'] ?? [];
            if (is_array($assignees) && $assignees !== []) {
                teacher_set_assignment_assignees((int) ($res['id'] ?? 0), $assignees);
            }
            panel_redirect(teacher_panel_url('panel/odevler/' . (int) ($res['id'] ?? 0)));
        }
        $out['flash'] = $res['error'] ?? 'Oluşturulamadı.';
        $out['flashType'] = 'error';
    }

    return $out;
}

/**
 * @return array{flash:string,flashType:string}
 */
function teacher_handle_assignment_detail_post(int $assignmentId): array
{
    $out = ['flash' => '', 'flashType' => 'success'];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }

    $assignment = teacher_assignment_by_id($assignmentId);
    if ($assignment === null) {
        return ['flash' => 'Ödev bulunamadı.', 'flashType' => 'error'];
    }

    $courseId = (int) $assignment['course_id'];
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update') {
        $res = teacher_update_assignment($courseId, $assignmentId, $_POST);
        $out['flash'] = $res['ok'] ? 'Ödev güncellendi.' : ($res['error'] ?? 'Güncellenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'assignees') {
        $mode = (string) ($_POST['assign_mode'] ?? 'course');
        $ids = $mode === 'students' && is_array($_POST['assignee_ids'] ?? null)
            ? $_POST['assignee_ids']
            : [];
        $res = teacher_set_assignment_assignees($assignmentId, $ids);
        $out['flash'] = $res['ok']
            ? ($ids === [] ? 'Tüm sınıfa atandı.' : 'Seçili öğrencilere atandı.')
            : ($res['error'] ?? 'Atama kaydedilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'grade') {
        $scoreRaw = trim((string) ($_POST['score'] ?? ''));
        $score = $scoreRaw === '' ? null : (int) $scoreRaw;
        $status = (string) ($_POST['status'] ?? 'graded');
        if ($score !== null && $status === 'submitted') {
            $status = 'graded';
        }
        $res = teacher_grade_submission(
            $assignmentId,
            (int) ($_POST['submission_id'] ?? 0),
            $score,
            trim((string) ($_POST['feedback'] ?? '')),
            $status
        );
        if ($res['ok']) {
            $out['flash'] = $status === 'graded'
                ? ('Not kaydedildi' . ($score !== null ? ': ' . $score . ' puan' : '') . '.')
                : 'Teslim güncellendi.';
            $out['flashType'] = 'success';
        } else {
            $out['flash'] = $res['error'] ?? 'Kaydedilemedi.';
            $out['flashType'] = 'error';
        }
    } elseif ($action === 'allow_resubmit' || $action === 'revoke_resubmit') {
        $submissionId = (int) ($_POST['submission_id'] ?? 0);
        $allow = $action === 'allow_resubmit';
        $res = teacher_set_assignment_resubmit($submissionId, $allow);
        $out['flash'] = $res['ok']
            ? ($allow ? 'Yeniden yükleme izni verildi.' : 'Yeniden yükleme izni kaldırıldı.')
            : ($res['error'] ?? 'İşlem başarısız.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'delete') {
        $res = teacher_delete_assignment($courseId, $assignmentId);
        if ($res['ok']) {
            panel_redirect(teacher_panel_url('panel/odevler'));
        }
        $out['flash'] = $res['error'] ?? 'Silinemedi.';
        $out['flashType'] = 'error';
    }

    return $out;
}

/**
 * Değerlendirmeler sayfası (ödev teslimi / sınav denemesi) POST işlemleri.
 *
 * @return array{flash:string,flashType:string}
 */
function teacher_handle_reviews_post(string $kind, int $id): array
{
    $out = ['flash' => '', 'flashType' => 'success'];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($kind === 'odev') {
        $submission = teacher_assignment_submission_by_id($id);
        if ($submission === null) {
            return ['flash' => 'Teslim bulunamadı.', 'flashType' => 'error'];
        }
        $assignmentId = (int) $submission['assignment_id'];

        if ($action === 'grade') {
            $scoreRaw = trim((string) ($_POST['score'] ?? ''));
            $score = $scoreRaw === '' ? null : (int) $scoreRaw;
            $status = (string) ($_POST['status'] ?? 'graded');
            if ($score !== null && $status === 'submitted') {
                $status = 'graded';
            }
            $res = teacher_grade_submission(
                $assignmentId,
                $id,
                $score,
                trim((string) ($_POST['feedback'] ?? '')),
                $status
            );
            if ($res['ok']) {
                $out['flash'] = $status === 'graded'
                    ? ('Not kaydedildi' . ($score !== null ? ': ' . $score . ' puan' : '') . '.')
                    : 'Teslim güncellendi.';
                $out['flashType'] = 'success';
            } else {
                $out['flash'] = $res['error'] ?? 'Kaydedilemedi.';
                $out['flashType'] = 'error';
            }
        } elseif ($action === 'allow_resubmit' || $action === 'revoke_resubmit') {
            $allow = $action === 'allow_resubmit';
            $res = teacher_set_assignment_resubmit($id, $allow);
            $out['flash'] = $res['ok']
                ? ($allow ? 'Yeniden yükleme izni verildi.' : 'Yeniden yükleme izni kaldırıldı.')
                : ($res['error'] ?? 'İşlem başarısız.');
            $out['flashType'] = $res['ok'] ? 'success' : 'error';
        }

        return $out;
    }

    if ($kind === 'sinav') {
        $attempt = teacher_exam_attempt_by_id($id);
        if ($attempt === null) {
            return ['flash' => 'Deneme bulunamadı.', 'flashType' => 'error'];
        }

        if ($action === 'grade_attempt') {
            $pointsRaw = $_POST['points'] ?? [];
            $points = is_array($pointsRaw) ? $pointsRaw : [];
            $publish = !empty($_POST['publish']);
            $res = teacher_grade_exam_attempt(
                $id,
                $points,
                trim((string) ($_POST['feedback'] ?? '')),
                $publish
            );
            if ($res['ok']) {
                $score = (int) ($res['score'] ?? 0);
                $out['flash'] = 'Değerlendirme kaydedildi. Skor: %' . $score
                    . (!empty($res['passed']) ? ' (Geçti)' : ' (Kaldı)');
                $out['flashType'] = 'success';
            } else {
                $out['flash'] = $res['error'] ?? 'Değerlendirme kaydedilemedi.';
                $out['flashType'] = 'error';
            }
        } elseif ($action === 'allow_retake' || $action === 'revoke_retake') {
            $allow = $action === 'allow_retake';
            $res = teacher_set_exam_retake($id, $allow);
            $out['flash'] = $res['ok']
                ? ($allow
                    ? 'Tekrar deneme izni verildi. Öğrenci sınava yeniden girebilir.'
                    : 'Tekrar deneme izni kaldırıldı.')
                : ($res['error'] ?? 'İşlem başarısız.');
            $out['flashType'] = $res['ok'] ? 'success' : 'error';
        }

        return $out;
    }

    return ['flash' => 'Geçersiz değerlendirme.', 'flashType' => 'error'];
}

/**
 * @return array{flash:string,flashType:string}
 */
function teacher_handle_exams_post(): array
{
    $out = ['flash' => '', 'flashType' => 'success'];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'create') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $res = teacher_create_exam($courseId, $_POST);
        if ($res['ok']) {
            $assignees = $_POST['assignee_ids'] ?? [];
            if (is_array($assignees) && $assignees !== []) {
                teacher_set_exam_assignees((int) ($res['id'] ?? 0), $assignees);
            }
            panel_redirect(teacher_panel_url('panel/sinavlar/' . (int) ($res['id'] ?? 0)));
        }
        $out['flash'] = $res['error'] ?? 'Oluşturulamadı.';
        $out['flashType'] = 'error';
    }

    return $out;
}

/**
 * @return array{flash:string,flashType:string}
 */
function teacher_handle_exam_detail_post(int $examId): array
{
    $out = ['flash' => '', 'flashType' => 'success'];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return $out;
    }
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        return ['flash' => 'Oturum doğrulaması başarısız.', 'flashType' => 'error'];
    }

    $exam = teacher_exam_by_id($examId);
    if ($exam === null) {
        return ['flash' => 'Sınav bulunamadı.', 'flashType' => 'error'];
    }

    $courseId = (int) $exam['course_id'];
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update') {
        $res = teacher_update_exam($examId, $_POST);
        $out['flash'] = $res['ok'] ? 'Sınav güncellendi.' : ($res['error'] ?? 'Güncellenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'assignees') {
        $mode = (string) ($_POST['assign_mode'] ?? 'course');
        $ids = $mode === 'students' && is_array($_POST['assignee_ids'] ?? null)
            ? $_POST['assignee_ids']
            : [];
        $res = teacher_set_exam_assignees($examId, $ids);
        $out['flash'] = $res['ok']
            ? ($ids === [] ? 'Tüm sınıfa atandı.' : 'Seçili öğrencilere atandı.')
            : ($res['error'] ?? 'Atama kaydedilemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'add_question' || $action === 'update_question') {
        $payload = $_POST;
        $payload['time_seconds'] = max(15, (int) ($_POST['time_seconds'] ?? 90));
        $payload['points'] = max(1, (int) ($_POST['points'] ?? 1));
        $qid = $action === 'update_question' ? (int) ($_POST['question_id'] ?? 0) : null;
        if ($action === 'update_question' && $qid < 1) {
            $out['flash'] = 'Soru bulunamadı.';
            $out['flashType'] = 'error';
        } else {
            $res = teacher_save_exam_question($courseId, $examId, $payload, $qid);
            if ($res['ok']) {
                panel_set_flash(
                    $action === 'update_question' ? 'Soru güncellendi.' : 'Soru eklendi.',
                    'success'
                );
                panel_redirect(teacher_panel_url('panel/sinavlar/' . $examId) . '#sorular');
            }
            $out['flash'] = $res['error'] ?? 'Soru kaydedilemedi.';
            $out['flashType'] = 'error';
        }
    } elseif ($action === 'delete_question') {
        $qid = (int) ($_POST['question_id'] ?? 0);
        $res = teacher_delete_exam_question($courseId, $examId, $qid);
        if ($res['ok']) {
            panel_set_flash('Soru silindi.', 'success');
            panel_redirect(teacher_panel_url('panel/sinavlar/' . $examId) . '#sorular');
        }
        $out['flash'] = $res['error'] ?? 'Soru silinemedi.';
        $out['flashType'] = 'error';
    } elseif ($action === 'status') {
        $res = teacher_set_exam_status($courseId, $examId, (string) ($_POST['status'] ?? ''));
        $out['flash'] = $res['ok'] ? 'Durum güncellendi.' : ($res['error'] ?? 'Güncellenemedi.');
        $out['flashType'] = $res['ok'] ? 'success' : 'error';
    } elseif ($action === 'grade_attempt') {
        $attemptId = (int) ($_POST['attempt_id'] ?? 0);
        $attempt = teacher_exam_attempt_by_id($attemptId);
        if ($attempt === null || (int) ($attempt['exam_id'] ?? 0) !== $examId) {
            $out['flash'] = 'Deneme bulunamadı.';
            $out['flashType'] = 'error';
        } else {
            $pointsRaw = $_POST['points'] ?? [];
            $points = is_array($pointsRaw) ? $pointsRaw : [];
            $publish = !empty($_POST['publish']);
            $res = teacher_grade_exam_attempt(
                $attemptId,
                $points,
                trim((string) ($_POST['feedback'] ?? '')),
                $publish
            );
            if ($res['ok']) {
                $score = (int) ($res['score'] ?? 0);
                $out['flash'] = 'Değerlendirme kaydedildi. Skor: %' . $score
                    . (!empty($res['passed']) ? ' (Geçti)' : ' (Kaldı)');
                $out['flashType'] = 'success';
            } else {
                $out['flash'] = $res['error'] ?? 'Değerlendirme kaydedilemedi.';
                $out['flashType'] = 'error';
            }
        }
    } elseif ($action === 'allow_retake' || $action === 'revoke_retake') {
        $attemptId = (int) ($_POST['attempt_id'] ?? 0);
        $attempt = teacher_exam_attempt_by_id($attemptId);
        if ($attempt === null || (int) ($attempt['exam_id'] ?? 0) !== $examId) {
            $out['flash'] = 'Deneme bulunamadı.';
            $out['flashType'] = 'error';
        } else {
            $allow = $action === 'allow_retake';
            $res = teacher_set_exam_retake($attemptId, $allow);
            $out['flash'] = $res['ok']
                ? ($allow
                    ? 'Tekrar deneme izni verildi. Öğrenci sınava yeniden girebilir.'
                    : 'Tekrar deneme izni kaldırıldı.')
                : ($res['error'] ?? 'İşlem başarısız.');
            $out['flashType'] = $res['ok'] ? 'success' : 'error';
        }
    }

    return $out;
}

function teacher_panel_nav_items(): array
{
    return [
        'dashboard' => ['label' => 'Özet', 'path' => 'panel', 'icon' => 'home', 'group' => 'Ana'],
        'kurslar' => ['label' => 'Kurslarım', 'path' => 'panel/kurslar', 'icon' => 'book', 'group' => 'Öğretim'],
        'ogrenciler' => ['label' => 'Öğrenciler', 'path' => 'panel/ogrenciler', 'icon' => 'users', 'group' => 'Öğretim'],
        'dersler' => ['label' => 'Dersler', 'path' => 'panel/dersler', 'icon' => 'live', 'group' => 'Öğretim'],
        'odevler' => ['label' => 'Ödevler', 'path' => 'panel/odevler', 'icon' => 'task', 'group' => 'Değerlendirme'],
        'sinavlar' => ['label' => 'Sınavlar', 'path' => 'panel/sinavlar', 'icon' => 'exam', 'group' => 'Değerlendirme'],
        'degerlendirmeler' => ['label' => 'Değerlendirmeler', 'path' => 'panel/degerlendirmeler', 'icon' => 'results', 'group' => 'Değerlendirme'],
        'sertifikalar' => ['label' => 'Sertifikalar', 'path' => 'panel/sertifikalar', 'icon' => 'award', 'group' => 'Değerlendirme'],
        'mesajlar' => ['label' => 'Mesajlar', 'path' => 'panel/mesajlar', 'icon' => 'mail', 'group' => 'İletişim'],
        'iletisim' => ['label' => 'İletişim', 'path' => 'panel/iletisim', 'icon' => 'chat', 'group' => 'İletişim'],
    ];
}

/** Sol menü altı (çıkış üstü) sabit linkler */
function teacher_panel_foot_nav_items(): array
{
    return [
        'imza' => ['label' => 'İmza', 'path' => 'panel/imza', 'icon' => 'pen'],
    ];
}

function teacher_panel_bottom_nav_items(): array
{
    $all = teacher_panel_nav_items();

    return [
        'dashboard' => $all['dashboard'],
        'kurslar' => ['label' => 'Kurslar', 'path' => 'panel/kurslar', 'icon' => 'book'],
        'dersler' => $all['dersler'],
        'degerlendirmeler' => ['label' => 'Notlar', 'path' => 'panel/degerlendirmeler', 'icon' => 'results'],
        'menu' => ['label' => 'Menü', 'path' => '', 'icon' => 'menu', 'action' => 'menu'],
    ];
}
