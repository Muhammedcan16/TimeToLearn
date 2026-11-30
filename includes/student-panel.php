<?php

declare(strict_types=1);

/**
 * Öğrenci paneli veri yardımcıları
 */

function student_id(): int
{
    $user = auth_user();

    return (int) ($user['id'] ?? 0);
}

/** @return list<array<string, mixed>> */
function student_enrollments(int $userId): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT e.*, c.title, c.slug, c.icon, c.image, c.level, c.format, c.duration_label, c.schedule_text,
                c.lessons_count, c.description, c.students_count, cat.name AS category_name,
                i.name AS instructor_name, i.slug AS instructor_slug
         FROM enrollments e
         INNER JOIN courses c ON c.id = e.course_id
         LEFT JOIN categories cat ON cat.id = c.category_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         WHERE e.user_id = :uid AND e.status IN ("active","completed","pending")
         ORDER BY e.enrolled_at DESC'
    );
    $stmt->execute(['uid' => $userId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Yayınlanmış, öğrencinin kayıtlı olmadığı kurslar.
 * @return list<array<string, mixed>>
 */
function student_available_courses(int $userId): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT c.*, cat.name AS category_name, i.name AS instructor_name, i.slug AS instructor_slug
         FROM courses c
         LEFT JOIN categories cat ON cat.id = c.category_id
         LEFT JOIN instructors i ON i.id = c.instructor_id
         WHERE c.is_published = 1
           AND c.id NOT IN (
             SELECT e.course_id FROM enrollments e
             WHERE e.user_id = :uid AND e.status IN ("active","completed","pending")
           )
         ORDER BY c.featured DESC, c.students_count DESC, c.title ASC'
    );
    $stmt->execute(['uid' => $userId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * @return array{ok:bool,error?:string}
 */
function student_enroll_course(int $userId, int $courseId): array
{
    if (!db_available() || $userId < 1 || $courseId < 1) {
        return ['ok' => false, 'error' => 'Kayıt yapılamadı.'];
    }

    $course = db()->prepare('SELECT id FROM courses WHERE id = :id AND is_published = 1 LIMIT 1');
    $course->execute(['id' => $courseId]);
    if (!$course->fetch()) {
        return ['ok' => false, 'error' => 'Kurs bulunamadı.'];
    }

    $exists = db()->prepare(
        'SELECT id, status FROM enrollments WHERE user_id = :uid AND course_id = :cid LIMIT 1'
    );
    $exists->execute(['uid' => $userId, 'cid' => $courseId]);
    $row = $exists->fetch();
    if ($row) {
        if (in_array(($row['status'] ?? ''), ['active', 'completed', 'pending'], true)) {
            return ['ok' => false, 'error' => 'Bu kursa zaten kayıtlısın.'];
        }
        $upd = db()->prepare(
            'UPDATE enrollments SET status = "active", progress_percent = 0, enrolled_at = NOW()
             WHERE id = :id'
        );
        $upd->execute(['id' => (int) $row['id']]);
    } else {
        $ins = db()->prepare(
            'INSERT INTO enrollments (user_id, course_id, status, progress_percent, enrolled_at)
             VALUES (:uid, :cid, "active", 0, NOW())'
        );
        $ins->execute(['uid' => $userId, 'cid' => $courseId]);
    }

    $bump = db()->prepare('UPDATE courses SET students_count = students_count + 1 WHERE id = :id');
    $bump->execute(['id' => $courseId]);

    return ['ok' => true];
}

/** @return list<array<string, mixed>> */
function student_upcoming_sessions(int $userId, int $limit = 5): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT ls.*, c.title AS course_title, i.name AS instructor_name
         FROM live_sessions ls
         INNER JOIN enrollments e ON e.course_id = ls.course_id AND e.user_id = :uid
         INNER JOIN courses c ON c.id = ls.course_id
         LEFT JOIN instructors i ON i.id = ls.instructor_id
         WHERE ls.status IN ("scheduled","live") AND ls.starts_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
         ORDER BY ls.starts_at ASC
         LIMIT ' . (int) $limit
    );
    $stmt->execute(['uid' => $userId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Öğrencinin kayıtlı kurslarına göre takvim olayları (ders, canlı oturum, ödev, sınav).
 *
 * @return list<array{
 *   date:string,time:?string,end_time:?string,type:string,label:string,
 *   title:string,course_id:int,course_title:string,meta:?string,url:?string
 * }>
 */
function student_class_calendar_events(int $userId, string $fromYmd, string $toYmd): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $from = DateTimeImmutable::createFromFormat('Y-m-d', $fromYmd);
    $to = DateTimeImmutable::createFromFormat('Y-m-d', $toYmd);
    if (!$from || !$to || $from > $to) {
        return [];
    }

    $enrollStmt = db()->prepare(
        'SELECT c.id, c.title, c.start_date, c.weeks_count, c.slug
         FROM enrollments e
         INNER JOIN courses c ON c.id = e.course_id
         WHERE e.user_id = :uid AND e.status IN ("active","completed","pending")
           AND c.is_published = 1'
    );
    $enrollStmt->execute(['uid' => $userId]);
    $courses = $enrollStmt->fetchAll() ?: [];
    if ($courses === []) {
        return [];
    }

    $courseIds = array_map(static fn (array $c): int => (int) $c['id'], $courses);

    $events = [];
    $inRange = static function (string $ymd) use ($fromYmd, $toYmd): bool {
        return $ymd >= $fromYmd && $ymd <= $toYmd;
    };

    // 1) Haftalık ders slotlarından üretilen dersler
    $placeholders = implode(',', array_fill(0, count($courseIds), '?'));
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
                    'meta' => null,
                    'url' => null,
                ];
            }
        }
    }

    // 2) Gerçek canlı oturumlar
    $liveStmt = db()->prepare(
        "SELECT ls.id, ls.course_id, ls.title, ls.starts_at, ls.ends_at, ls.status, ls.meeting_url, ls.recording_url,
                c.title AS course_title
         FROM live_sessions ls
         INNER JOIN courses c ON c.id = ls.course_id
         WHERE ls.course_id IN ($placeholders)
           AND ls.status IN ('scheduled','live','completed')
           AND DATE(ls.starts_at) BETWEEN ? AND ?"
    );
    $liveStmt->execute([...$courseIds, $fromYmd, $toYmd]);
    foreach ($liveStmt->fetchAll() ?: [] as $ls) {
        $ymd = date('Y-m-d', strtotime((string) $ls['starts_at']));
        $url = null;
        if (in_array(($ls['status'] ?? ''), ['scheduled', 'live'], true)) {
            $join = meeting_join_for_live_session($ls, 'participant');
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
            'title' => (string) $ls['title'],
            'course_id' => (int) $ls['course_id'],
            'course_title' => (string) $ls['course_title'],
            'meta' => null,
            'url' => $url,
        ];
    }

    // 3) Müfredat takvimi maddeleri
    $itemStmt = db()->prepare(
        "SELECT i.course_id, i.item_type, i.title, i.description, i.scheduled_at, i.week_number, c.title AS course_title
         FROM course_curriculum_items i
         INNER JOIN courses c ON c.id = i.course_id
         WHERE i.course_id IN ($placeholders)
           AND i.scheduled_at IS NOT NULL
           AND DATE(i.scheduled_at) BETWEEN ? AND ?"
    );
    $itemStmt->execute([...$courseIds, $fromYmd, $toYmd]);
    $typeLabels = [
        'lesson' => 'Ders',
        'homework' => 'Ödev',
        'project' => 'Proje',
        'exam' => 'Sınav',
    ];
    foreach ($itemStmt->fetchAll() ?: [] as $it) {
        $ymd = date('Y-m-d', strtotime((string) $it['scheduled_at']));
        $type = (string) ($it['item_type'] ?? 'lesson');
        $events[] = [
            'date' => $ymd,
            'time' => date('H:i', strtotime((string) $it['scheduled_at'])),
            'end_time' => null,
            'type' => $type === 'exam' ? 'exam' : ($type === 'homework' || $type === 'project' ? 'homework' : 'plan'),
            'label' => $typeLabels[$type] ?? 'Plan',
            'title' => (string) $it['title'],
            'course_id' => (int) $it['course_id'],
            'course_title' => (string) $it['course_title'],
            'meta' => !empty($it['week_number']) ? ((int) $it['week_number'] . '. hafta') : null,
            'url' => null,
        ];
    }

    // 4) Ödev son teslimleri
    $asgStmt = db()->prepare(
        "SELECT a.id, a.course_id, a.title, a.due_at, c.title AS course_title
         FROM assignments a
         INNER JOIN courses c ON c.id = a.course_id
         WHERE a.course_id IN ($placeholders)
           AND a.is_active = 1
           AND a.due_at IS NOT NULL
           AND DATE(a.due_at) BETWEEN ? AND ?
           AND (
                NOT EXISTS (SELECT 1 FROM assignment_assignees aa WHERE aa.assignment_id = a.id)
                OR EXISTS (SELECT 1 FROM assignment_assignees aa WHERE aa.assignment_id = a.id AND aa.user_id = ?)
           )"
    );
    $asgStmt->execute([...$courseIds, $fromYmd, $toYmd, $userId]);
    foreach ($asgStmt->fetchAll() ?: [] as $a) {
        $ymd = date('Y-m-d', strtotime((string) $a['due_at']));
        $events[] = [
            'date' => $ymd,
            'time' => date('H:i', strtotime((string) $a['due_at'])),
            'end_time' => null,
            'type' => 'homework',
            'label' => 'Ödev teslim',
            'title' => (string) $a['title'],
            'course_id' => (int) $a['course_id'],
            'course_title' => (string) $a['course_title'],
            'meta' => 'Son teslim',
            'url' => student_panel_url('odevler'),
        ];
    }

    // 5) Sınavlar
    $exStmt = db()->prepare(
        "SELECT ex.id, ex.course_id, ex.title, ex.starts_at, ex.ends_at, ex.status, c.title AS course_title
         FROM exams ex
         INNER JOIN courses c ON c.id = ex.course_id
         WHERE ex.course_id IN ($placeholders)
           AND ex.status IN ('open','closed')
           AND (
             (ex.starts_at IS NOT NULL AND DATE(ex.starts_at) BETWEEN ? AND ?)
             OR (ex.ends_at IS NOT NULL AND DATE(ex.ends_at) BETWEEN ? AND ?)
           )
           AND (
                NOT EXISTS (SELECT 1 FROM exam_assignees xa WHERE xa.exam_id = ex.id)
                OR EXISTS (SELECT 1 FROM exam_assignees xa WHERE xa.exam_id = ex.id AND xa.user_id = ?)
           )"
    );
    $exStmt->execute([...$courseIds, $fromYmd, $toYmd, $fromYmd, $toYmd, $userId]);
    foreach ($exStmt->fetchAll() ?: [] as $ex) {
        $anchor = !empty($ex['starts_at']) ? (string) $ex['starts_at'] : (string) $ex['ends_at'];
        if ($anchor === '') {
            continue;
        }
        $ymd = date('Y-m-d', strtotime($anchor));
        if (!$inRange($ymd)) {
            continue;
        }
        $statusMeta = ($ex['status'] ?? '') === 'open' ? 'Açık' : 'Kapandı';
        $events[] = [
            'date' => $ymd,
            'time' => date('H:i', strtotime($anchor)),
            'end_time' => !empty($ex['ends_at']) ? date('H:i', strtotime((string) $ex['ends_at'])) : null,
            'type' => 'exam',
            'label' => 'Sınav',
            'title' => (string) $ex['title'],
            'course_id' => (int) $ex['course_id'],
            'course_title' => (string) $ex['course_title'],
            'meta' => $statusMeta,
            'url' => ($ex['status'] ?? '') === 'open'
                ? student_panel_url('sinavlar/' . (int) $ex['id'])
                : student_panel_url('sinavlar'),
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
function student_calendar_group_by_date(array $events): array
{
    $out = [];
    foreach ($events as $ev) {
        $out[$ev['date']][] = $ev;
    }

    return $out;
}

/** @return list<array<string, mixed>> */
function student_meetings(int $userId): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT m.*, c.title AS course_title, i.name AS instructor_name, i.specialty
         FROM instructor_meetings m
         INNER JOIN enrollments e ON e.course_id = m.course_id AND e.user_id = :uid
         LEFT JOIN courses c ON c.id = m.course_id
         INNER JOIN instructors i ON i.id = m.instructor_id
         WHERE m.status IN ("scheduled","live")
         ORDER BY m.scheduled_at ASC'
    );
    $stmt->execute(['uid' => $userId]);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function student_assignments(int $userId): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT a.*, c.title AS course_title,
                s.id AS submission_id, s.status AS submission_status, s.score, s.submitted_at, s.original_name, s.feedback,
                s.resubmit_allowed
         FROM assignments a
         INNER JOIN enrollments e ON e.course_id = a.course_id AND e.user_id = :uid
         INNER JOIN courses c ON c.id = a.course_id
         LEFT JOIN assignment_submissions s ON s.assignment_id = a.id AND s.user_id = :uid2
         WHERE a.is_active = 1
           AND (a.starts_at IS NULL OR a.starts_at <= NOW())
           AND (
                NOT EXISTS (SELECT 1 FROM assignment_assignees aa WHERE aa.assignment_id = a.id)
                OR EXISTS (SELECT 1 FROM assignment_assignees aa WHERE aa.assignment_id = a.id AND aa.user_id = :uid3)
           )
         ORDER BY a.due_at IS NULL, a.due_at ASC'
    );
    $stmt->execute(['uid' => $userId, 'uid2' => $userId, 'uid3' => $userId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Ödev/sınav bitişine kalan süre (öğrenci arayüzü).
 *
 * @return array{expired:bool,total_seconds:int,label:string,urgent:bool,due_iso:string}|null
 */
function student_due_countdown(?string $dueAt): ?array
{
    if ($dueAt === null || trim($dueAt) === '') {
        return null;
    }

    $ts = strtotime($dueAt);
    if ($ts === false) {
        return null;
    }

    $dueIso = date('c', $ts);
    $diff = $ts - time();
    if ($diff <= 0) {
        return [
            'expired' => true,
            'total_seconds' => 0,
            'label' => 'Süre doldu',
            'urgent' => true,
            'due_iso' => $dueIso,
        ];
    }

    $days = intdiv($diff, 86400);
    $hours = intdiv($diff % 86400, 3600);
    $mins = intdiv($diff % 3600, 60);

    if ($days > 0) {
        $label = $days . ' gün ' . $hours . ' saat';
    } elseif ($hours > 0) {
        $label = $hours . ' saat ' . $mins . ' dk';
    } else {
        $label = max(1, $mins) . ' dk';
    }

    return [
        'expired' => false,
        'total_seconds' => $diff,
        'label' => $label,
        'urgent' => $diff < 86400,
        'due_iso' => $dueIso,
    ];
}

/** @return list<array<string, mixed>> */
function student_exams(int $userId): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT ex.*, c.title AS course_title,
                (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id = ex.id) AS question_count,
                (SELECT ea.score FROM exam_attempts ea WHERE ea.exam_id = ex.id AND ea.user_id = :uid2 AND ea.status IN ("submitted","graded") ORDER BY ea.submitted_at DESC, ea.id DESC LIMIT 1) AS last_score,
                (SELECT ea.passed FROM exam_attempts ea WHERE ea.exam_id = ex.id AND ea.user_id = :uid3 AND ea.status IN ("submitted","graded") ORDER BY ea.submitted_at DESC, ea.id DESC LIMIT 1) AS last_passed,
                (SELECT ea.pending_review FROM exam_attempts ea WHERE ea.exam_id = ex.id AND ea.user_id = :uid4 AND ea.status IN ("submitted","graded") ORDER BY ea.submitted_at DESC, ea.id DESC LIMIT 1) AS last_pending,
                (SELECT ea.result_visible FROM exam_attempts ea WHERE ea.exam_id = ex.id AND ea.user_id = :uid5 AND ea.status IN ("submitted","graded") ORDER BY ea.submitted_at DESC, ea.id DESC LIMIT 1) AS last_visible,
                (SELECT ea.id FROM exam_attempts ea WHERE ea.exam_id = ex.id AND ea.user_id = :uid6 AND ea.status = "in_progress" ORDER BY ea.id DESC LIMIT 1) AS active_attempt_id,
                (SELECT ea.id FROM exam_attempts ea WHERE ea.exam_id = ex.id AND ea.user_id = :uid8 AND ea.status IN ("submitted","graded") ORDER BY ea.submitted_at DESC, ea.id DESC LIMIT 1) AS last_attempt_id,
                (SELECT ea.retake_allowed FROM exam_attempts ea WHERE ea.exam_id = ex.id AND ea.user_id = :uid9 AND ea.status IN ("submitted","graded") ORDER BY ea.submitted_at DESC, ea.id DESC LIMIT 1) AS retake_allowed
         FROM exams ex
         INNER JOIN enrollments e ON e.course_id = ex.course_id AND e.user_id = :uid
         INNER JOIN courses c ON c.id = ex.course_id
         WHERE ex.status IN ("open","closed")
           AND (
                NOT EXISTS (SELECT 1 FROM exam_assignees xa WHERE xa.exam_id = ex.id)
                OR EXISTS (SELECT 1 FROM exam_assignees xa WHERE xa.exam_id = ex.id AND xa.user_id = :uid7)
           )
         ORDER BY ex.starts_at DESC'
    );
    $stmt->execute([
        'uid' => $userId,
        'uid2' => $userId,
        'uid3' => $userId,
        'uid4' => $userId,
        'uid5' => $userId,
        'uid6' => $userId,
        'uid7' => $userId,
        'uid8' => $userId,
        'uid9' => $userId,
    ]);

    return $stmt->fetchAll() ?: [];
}

function student_exam_by_id(int $examId, int $userId): ?array
{
    if (!db_available() || $examId < 1 || $userId < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT ex.*, c.title AS course_title
         FROM exams ex
         INNER JOIN enrollments e ON e.course_id = ex.course_id AND e.user_id = :uid
         INNER JOIN courses c ON c.id = ex.course_id
         WHERE ex.id = :eid
           AND (
                NOT EXISTS (SELECT 1 FROM exam_assignees xa WHERE xa.exam_id = ex.id)
                OR EXISTS (SELECT 1 FROM exam_assignees xa WHERE xa.exam_id = ex.id AND xa.user_id = :uid2)
           )
         LIMIT 1'
    );
    $stmt->execute(['uid' => $userId, 'eid' => $examId, 'uid2' => $userId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/** @return list<array<string, mixed>> */
function student_exam_questions(int $examId): array
{
    if (!db_available() || $examId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT id, exam_id, question, question_type, option_a, option_b, option_c, option_d,
                correct_option, answer_key, input_hint, points, time_seconds, sort_order
         FROM exam_questions
         WHERE exam_id = :eid
         ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute(['eid' => $examId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Denemeye özel karışık soru sırası (yoksa sort_order).
 *
 * @param array<string, mixed> $attempt
 * @return list<array<string, mixed>>
 */
function student_exam_questions_for_attempt(array $attempt): array
{
    $examId = (int) ($attempt['exam_id'] ?? 0);
    $all = student_exam_questions($examId);
    if ($all === []) {
        return [];
    }

    $byId = [];
    foreach ($all as $q) {
        $byId[(int) $q['id']] = $q;
    }

    $orderRaw = $attempt['question_order'] ?? null;
    $ids = [];
    if (is_string($orderRaw) && $orderRaw !== '') {
        $decoded = json_decode($orderRaw, true);
        if (is_array($decoded)) {
            $ids = array_map('intval', $decoded);
        }
    } elseif (is_array($orderRaw)) {
        $ids = array_map('intval', $orderRaw);
    }

    if ($ids === []) {
        return $all;
    }

    $ordered = [];
    foreach ($ids as $id) {
        if (isset($byId[$id])) {
            $ordered[] = $byId[$id];
            unset($byId[$id]);
        }
    }
    // Eksik kalanlar (yeni eklenen sorular) sona
    foreach ($byId as $q) {
        $ordered[] = $q;
    }

    return $ordered;
}

/**
 * Öğrenciye gösterilecek soru (cevap anahtarı yok).
 * @return list<array<string, mixed>>
 */
function student_exam_questions_public(int $examId): array
{
    $rows = student_exam_questions($examId);
    foreach ($rows as &$row) {
        unset($row['correct_option'], $row['answer_key']);
    }
    unset($row);

    return $rows;
}

function student_exam_active_attempt(int $userId, int $examId): ?array
{
    if (!db_available() || $userId < 1 || $examId < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT * FROM exam_attempts
         WHERE user_id = :uid AND exam_id = :eid AND status = "in_progress"
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute(['uid' => $userId, 'eid' => $examId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/** Son tamamlanmış (teslim/notlanmış) deneme. */
function student_exam_latest_completed_attempt(int $userId, int $examId): ?array
{
    if (!db_available() || $userId < 1 || $examId < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT * FROM exam_attempts
         WHERE user_id = :uid AND exam_id = :eid AND status IN ("submitted","graded")
         ORDER BY COALESCE(submitted_at, started_at) DESC, id DESC
         LIMIT 1'
    );
    $stmt->execute(['uid' => $userId, 'eid' => $examId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

function student_exam_can_retake(int $userId, int $examId): bool
{
    $completed = student_exam_latest_completed_attempt($userId, $examId);
    if ($completed === null) {
        return true;
    }

    return !empty($completed['retake_allowed']);
}

/**
 * @return array{ok:bool,error?:string,attempt?:array<string,mixed>}
 */
function student_exam_start(int $userId, int $examId): array
{
    $exam = student_exam_by_id($examId, $userId);
    if ($exam === null) {
        return ['ok' => false, 'error' => 'Sınav bulunamadı.'];
    }
    if (($exam['status'] ?? '') !== 'open') {
        return ['ok' => false, 'error' => 'Sınav şu an açık değil.'];
    }

    $existing = student_exam_active_attempt($userId, $examId);
    if ($existing !== null) {
        return ['ok' => true, 'attempt' => $existing];
    }

    $completed = student_exam_latest_completed_attempt($userId, $examId);
    if ($completed !== null && empty($completed['retake_allowed'])) {
        return [
            'ok' => false,
            'error' => 'Bu sınavı zaten tamamladınız. Tekrar denemek için öğretmeninizin izin vermesi gerekir.',
        ];
    }

    $questions = student_exam_questions($examId);
    if (!$questions) {
        return ['ok' => false, 'error' => 'Sınav sorusu yok.'];
    }

    $ids = array_map(static fn (array $q): int => (int) $q['id'], $questions);
    shuffle($ids);

    // İzin tek kullanımlık: yeni deneme başlarken bayrağı düşür
    if ($completed !== null && !empty($completed['retake_allowed'])) {
        try {
            $clr = db()->prepare(
                'UPDATE exam_attempts SET retake_allowed = 0
                 WHERE exam_id = :eid AND user_id = :uid AND status IN ("submitted","graded")'
            );
            $clr->execute(['eid' => $examId, 'uid' => $userId]);
        } catch (Throwable $e) {
            // kolon yoksa yoksay
        }
    }

    $stmt = db()->prepare(
        'INSERT INTO exam_attempts (exam_id, user_id, status, current_index, question_order, started_at)
         VALUES (:eid, :uid, "in_progress", 0, :qorder, NOW())'
    );
    $stmt->execute([
        'eid' => $examId,
        'uid' => $userId,
        'qorder' => json_encode(array_values($ids), JSON_UNESCAPED_UNICODE),
    ]);
    $id = (int) db()->lastInsertId();

    $stmt = db()->prepare('SELECT * FROM exam_attempts WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $attempt = $stmt->fetch();

    return ['ok' => true, 'attempt' => $attempt !== false ? $attempt : ['id' => $id]];
}

function student_exam_normalize_text(string $value): string
{
    $value = trim(mb_strtolower($value));
    $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

    return $value;
}

/**
 * @return array{is_correct:?bool,points:?int,needs_review:bool}
 */
function student_exam_grade_answer(array $question, ?string $selectedOption, ?string $answerText, bool $timedOut): array
{
    $points = (int) ($question['points'] ?? 0);
    $type = (string) ($question['question_type'] ?? 'mcq');

    if ($timedOut || ($selectedOption === null && ($answerText === null || trim((string) $answerText) === ''))) {
        if ($type === 'mcq') {
            return ['is_correct' => false, 'points' => 0, 'needs_review' => false];
        }
        $key = trim((string) ($question['answer_key'] ?? ''));
        if ($key === '') {
            return ['is_correct' => null, 'points' => null, 'needs_review' => true];
        }

        return ['is_correct' => false, 'points' => 0, 'needs_review' => false];
    }

    if ($type === 'mcq') {
        $opt = strtolower((string) $selectedOption);
        $correct = strtolower((string) ($question['correct_option'] ?? ''));
        $ok = in_array($opt, ['a', 'b', 'c', 'd'], true) && $opt === $correct;

        return ['is_correct' => $ok, 'points' => $ok ? $points : 0, 'needs_review' => false];
    }

    $keyRaw = trim((string) ($question['answer_key'] ?? ''));
    if ($keyRaw === '') {
        return ['is_correct' => null, 'points' => null, 'needs_review' => true];
    }

    $given = student_exam_normalize_text((string) $answerText);
    $keys = array_map('trim', explode('|', $keyRaw));
    $ok = false;
    foreach ($keys as $key) {
        if ($key === '') {
            continue;
        }
        if ($type === 'code') {
            $normKey = student_exam_normalize_text(str_replace(["\r\n", "\r"], "\n", $key));
            $normGiven = student_exam_normalize_text(str_replace(["\r\n", "\r"], "\n", (string) $answerText));
            if ($normGiven === $normKey) {
                $ok = true;
                break;
            }
        } elseif (student_exam_normalize_text($key) === $given) {
            $ok = true;
            break;
        }
    }

    return ['is_correct' => $ok, 'points' => $ok ? $points : 0, 'needs_review' => false];
}

/**
 * @return array{ok:bool,error?:string,done?:bool,attempt_id?:int}
 */
function student_exam_answer(int $userId, int $attemptId, int $questionId, ?string $selectedOption, ?string $answerText, bool $timedOut = false): array
{
    if (!db_available() || $userId < 1 || $attemptId < 1 || $questionId < 1) {
        return ['ok' => false, 'error' => 'İşlem yapılamadı.'];
    }

    $stmt = db()->prepare(
        'SELECT a.*, e.status AS exam_status
         FROM exam_attempts a
         INNER JOIN exams e ON e.id = a.exam_id
         WHERE a.id = :aid AND a.user_id = :uid
         LIMIT 1'
    );
    $stmt->execute(['aid' => $attemptId, 'uid' => $userId]);
    $attempt = $stmt->fetch();
    if (!$attempt || ($attempt['status'] ?? '') !== 'in_progress') {
        return ['ok' => false, 'error' => 'Aktif sınav oturumu yok.'];
    }
    if (($attempt['exam_status'] ?? '') !== 'open') {
        return ['ok' => false, 'error' => 'Sınav kapalı.'];
    }

    $questions = student_exam_questions_for_attempt($attempt);
    $index = (int) ($attempt['current_index'] ?? 0);
    if (!isset($questions[$index])) {
        return student_exam_finalize($userId, $attemptId);
    }

    $current = $questions[$index];
    if ((int) $current['id'] !== $questionId) {
        return ['ok' => false, 'error' => 'Soru sırası uyuşmuyor. Sayfayı yenileyin.'];
    }

    $grade = student_exam_grade_answer($current, $selectedOption, $answerText, $timedOut);

    $save = db()->prepare(
        'INSERT INTO exam_attempt_answers
            (attempt_id, question_id, selected_option, answer_text, is_correct, points_awarded, timed_out, answered_at)
         VALUES
            (:aid, :qid, :opt, :text, :correct, :pts, :timeout, NOW())
         ON DUPLICATE KEY UPDATE
            selected_option = VALUES(selected_option),
            answer_text = VALUES(answer_text),
            is_correct = VALUES(is_correct),
            points_awarded = VALUES(points_awarded),
            timed_out = VALUES(timed_out),
            answered_at = NOW()'
    );

    $opt = $selectedOption !== null && $selectedOption !== ''
        ? strtolower($selectedOption)
        : null;
    if ($opt !== null && !in_array($opt, ['a', 'b', 'c', 'd'], true)) {
        $opt = null;
    }

    $save->execute([
        'aid' => $attemptId,
        'qid' => $questionId,
        'opt' => $opt,
        'text' => $answerText,
        'correct' => $grade['is_correct'] === null ? null : ($grade['is_correct'] ? 1 : 0),
        'pts' => $grade['points'],
        'timeout' => $timedOut ? 1 : 0,
    ]);

    $nextIndex = $index + 1;
    if ($nextIndex >= count($questions)) {
        return student_exam_finalize($userId, $attemptId);
    }

    $upd = db()->prepare('UPDATE exam_attempts SET current_index = :idx WHERE id = :aid');
    $upd->execute(['idx' => $nextIndex, 'aid' => $attemptId]);

    return ['ok' => true, 'done' => false, 'attempt_id' => $attemptId];
}

/**
 * @return array{ok:bool,error?:string,done?:bool,attempt_id?:int,score?:?int,passed?:?bool,pending_review?:bool,result_visible?:bool}
 */
function student_exam_finalize(int $userId, int $attemptId): array
{
    if (!db_available()) {
        return ['ok' => false, 'error' => 'Veritabanı yok.'];
    }

    $stmt = db()->prepare(
        'SELECT * FROM exam_attempts WHERE id = :aid AND user_id = :uid LIMIT 1'
    );
    $stmt->execute(['aid' => $attemptId, 'uid' => $userId]);
    $attempt = $stmt->fetch();
    if (!$attempt) {
        return ['ok' => false, 'error' => 'Deneme bulunamadı.'];
    }

    if (in_array(($attempt['status'] ?? ''), ['submitted', 'graded'], true)) {
        return [
            'ok' => true,
            'done' => true,
            'attempt_id' => $attemptId,
            'score' => $attempt['score'] !== null ? (int) $attempt['score'] : null,
            'passed' => $attempt['passed'] !== null ? (bool) $attempt['passed'] : null,
            'pending_review' => (bool) ($attempt['pending_review'] ?? false),
            'result_visible' => (bool) ($attempt['result_visible'] ?? false),
        ];
    }

    $exam = student_exam_by_id((int) $attempt['exam_id'], $userId);
    $questions = student_exam_questions_for_attempt($attempt);

    $ansStmt = db()->prepare('SELECT * FROM exam_attempt_answers WHERE attempt_id = :aid');
    $ansStmt->execute(['aid' => $attemptId]);
    $answers = [];
    foreach ($ansStmt->fetchAll() ?: [] as $row) {
        $answers[(int) $row['question_id']] = $row;
    }

    // Cevaplanmamış kalan soruları zaman aşımı olarak işle
    foreach ($questions as $q) {
        $qid = (int) $q['id'];
        if (isset($answers[$qid])) {
            continue;
        }
        $grade = student_exam_grade_answer($q, null, null, true);
        $ins = db()->prepare(
            'INSERT INTO exam_attempt_answers
                (attempt_id, question_id, selected_option, answer_text, is_correct, points_awarded, timed_out, answered_at)
             VALUES (:aid, :qid, NULL, NULL, :correct, :pts, 1, NOW())'
        );
        $ins->execute([
            'aid' => $attemptId,
            'qid' => $qid,
            'correct' => $grade['is_correct'] === null ? null : ($grade['is_correct'] ? 1 : 0),
            'pts' => $grade['points'],
        ]);
        $answers[$qid] = [
            'is_correct' => $grade['is_correct'],
            'points_awarded' => $grade['points'],
        ];
    }

    $earned = 0;
    $max = 0;
    $pending = false;
    $payload = [];

    foreach ($questions as $q) {
        $qid = (int) $q['id'];
        $max += (int) $q['points'];
        $a = $answers[$qid] ?? [];
        $pts = $a['points_awarded'] ?? null;
        $correct = $a['is_correct'] ?? null;
        if ($pts === null || $correct === null) {
            $pending = true;
        } else {
            $earned += (int) $pts;
        }
        $payload[(string) $qid] = [
            'option' => $a['selected_option'] ?? null,
            'text' => $a['answer_text'] ?? null,
            'points' => $pts,
            'correct' => $correct,
        ];
    }

    $percent = null;
    $passed = null;
    $visible = false;
    $status = 'submitted';

    if (!$pending && $max > 0) {
        $percent = (int) round(($earned / $max) * 100);
        $passScore = (int) ($exam['pass_score'] ?? 60);
        $passed = $percent >= $passScore ? 1 : 0;
        $visible = true;
        $status = 'graded';
    } elseif (!$pending && $max === 0) {
        $percent = 0;
        $passed = 0;
        $visible = true;
        $status = 'graded';
    }

    $upd = db()->prepare(
        'UPDATE exam_attempts SET
            status = :status,
            current_index = :idx,
            answers_json = :answers,
            score = :score,
            max_score = 100,
            passed = :passed,
            pending_review = :pending,
            result_visible = :visible,
            submitted_at = NOW()
         WHERE id = :aid'
    );
    $upd->execute([
        'status' => $status,
        'idx' => count($questions),
        'answers' => json_encode($payload, JSON_UNESCAPED_UNICODE),
        'score' => $percent,
        'passed' => $passed,
        'pending' => $pending ? 1 : 0,
        'visible' => $visible ? 1 : 0,
        'aid' => $attemptId,
    ]);

    if ($passed && !empty($exam['course_id'])) {
        $check = db()->prepare('SELECT id FROM certificates WHERE user_id = :uid AND course_id = :cid LIMIT 1');
        $check->execute(['uid' => $userId, 'cid' => (int) $exam['course_id']]);
        if (!$check->fetch()) {
            $enr = db()->prepare('SELECT progress_percent FROM enrollments WHERE user_id = :uid AND course_id = :cid LIMIT 1');
            $enr->execute(['uid' => $userId, 'cid' => (int) $exam['course_id']]);
            $row = $enr->fetch();
            if ($row && (int) $row['progress_percent'] >= 80) {
                certificate_issue_for_user($userId, (int) $exam['course_id']);
            }
        }
    }

    $studentName = (string) (auth_user()['name'] ?? 'Öğrenci');
    $examTitle = (string) ($exam['title'] ?? 'Sınav');
    foreach (notifications_course_teacher_ids((int) ($exam['course_id'] ?? 0)) as $tid) {
        notify_user(
            $tid,
            $pending ? 'Sınav değerlendirme bekliyor' : 'Sınav tamamlandı',
            $studentName . ' · ' . $examTitle,
            notifications_panel_link('teacher', 'panel/degerlendirmeler'),
            'exam'
        );
    }

    return [
        'ok' => true,
        'done' => true,
        'attempt_id' => $attemptId,
        'score' => $percent,
        'passed' => $passed !== null ? (bool) $passed : null,
        'pending_review' => $pending,
        'result_visible' => $visible,
    ];
}

/** @deprecated Eski toplu gönderim — yeni akış student_exam_answer kullanır */
function student_submit_exam(int $userId, int $examId, array $answers): array
{
    $start = student_exam_start($userId, $examId);
    if (!$start['ok'] || empty($start['attempt']['id'])) {
        return ['ok' => false, 'error' => $start['error'] ?? 'Başlatılamadı.'];
    }

    $attemptId = (int) $start['attempt']['id'];
    $questions = student_exam_questions($examId);
    foreach ($questions as $q) {
        $qid = (int) $q['id'];
        $raw = $answers[(string) $qid] ?? $answers[$qid] ?? '';
        $type = (string) ($q['question_type'] ?? 'mcq');
        if ($type === 'mcq') {
            $res = student_exam_answer($userId, $attemptId, $qid, (string) $raw, null, false);
        } else {
            $res = student_exam_answer($userId, $attemptId, $qid, null, (string) $raw, false);
        }
        if (!$res['ok']) {
            return $res;
        }
        if (!empty($res['done'])) {
            return [
                'ok' => true,
                'score' => $res['score'] ?? null,
                'passed' => $res['passed'] ?? null,
                'pending_review' => $res['pending_review'] ?? false,
                'result_visible' => $res['result_visible'] ?? false,
                'attempt_id' => $attemptId,
            ];
        }
    }

    return student_exam_finalize($userId, $attemptId);
}

/** @return list<array<string, mixed>> */
function student_results(int $userId): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT a.*, ex.title AS exam_title, ex.pass_score, c.title AS course_title,
                (SELECT COUNT(*) FROM exam_questions q WHERE q.exam_id = ex.id) AS question_count
         FROM exam_attempts a
         INNER JOIN exams ex ON ex.id = a.exam_id
         INNER JOIN courses c ON c.id = ex.course_id
         WHERE a.user_id = :uid
           AND a.status IN ("submitted","graded")
         ORDER BY COALESCE(a.submitted_at, a.started_at) DESC'
    );
    $stmt->execute(['uid' => $userId]);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function student_assignment_results(int $userId): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT s.*, a.title AS assignment_title, a.description AS assignment_description,
                a.max_score, a.due_at, c.title AS course_title
         FROM assignment_submissions s
         INNER JOIN assignments a ON a.id = s.assignment_id
         INNER JOIN courses c ON c.id = a.course_id
         WHERE s.user_id = :uid
           AND s.status IN ("submitted","graded","returned")
         ORDER BY COALESCE(s.graded_at, s.submitted_at) DESC, s.id DESC'
    );
    $stmt->execute(['uid' => $userId]);

    return $stmt->fetchAll() ?: [];
}

/**
 * Sınav + ödev sonuçları (öğrenciye ait tüm değerlendirme kayıtları).
 *
 * @return array{exams:list<array<string,mixed>>,assignments:list<array<string,mixed>>,timeline:list<array<string,mixed>>}
 */
function student_results_all(int $userId): array
{
    $exams = student_results($userId);
    $assignments = student_assignment_results($userId);
    $timeline = [];

    foreach ($exams as $r) {
        $ts = strtotime((string) ($r['submitted_at'] ?? $r['started_at'] ?? '')) ?: 0;
        $timeline[] = ['kind' => 'exam', 'sort_ts' => $ts, 'row' => $r];
    }
    foreach ($assignments as $r) {
        $ts = strtotime((string) ($r['graded_at'] ?? $r['submitted_at'] ?? '')) ?: 0;
        $timeline[] = ['kind' => 'assignment', 'sort_ts' => $ts, 'row' => $r];
    }
    usort($timeline, static fn (array $a, array $b): int => $b['sort_ts'] <=> $a['sort_ts']);

    return [
        'exams' => $exams,
        'assignments' => $assignments,
        'timeline' => $timeline,
    ];
}

/**
 * @deprecated student_results_all kullanın
 * @return list<array<string, mixed>>
 */
function student_results_timeline(int $userId): array
{
    return student_results_all($userId)['timeline'];
}

function student_result_by_id(int $userId, int $attemptId): ?array
{
    if (!db_available() || $userId < 1 || $attemptId < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT a.*, ex.title AS exam_title, ex.description AS exam_description, ex.pass_score,
                c.title AS course_title
         FROM exam_attempts a
         INNER JOIN exams ex ON ex.id = a.exam_id
         INNER JOIN courses c ON c.id = ex.course_id
         WHERE a.id = :aid AND a.user_id = :uid
           AND a.status IN ("submitted","graded")
         LIMIT 1'
    );
    $stmt->execute(['aid' => $attemptId, 'uid' => $userId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

function student_assignment_result_by_id(int $userId, int $submissionId): ?array
{
    if (!db_available() || $userId < 1 || $submissionId < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT s.*, a.title AS assignment_title, a.description AS assignment_description,
                a.max_score, a.due_at, c.title AS course_title
         FROM assignment_submissions s
         INNER JOIN assignments a ON a.id = s.assignment_id
         INNER JOIN courses c ON c.id = a.course_id
         WHERE s.id = :sid AND s.user_id = :uid
           AND s.status IN ("submitted","graded","returned")
         LIMIT 1'
    );
    $stmt->execute(['sid' => $submissionId, 'uid' => $userId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/** @return list<array<string, mixed>> */
function student_result_answers(int $attemptId): array
{
    if (!db_available() || $attemptId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT aa.*, q.question, q.question_type, q.points AS max_points, q.sort_order,
                q.option_a, q.option_b, q.option_c, q.option_d
         FROM exam_attempt_answers aa
         INNER JOIN exam_questions q ON q.id = aa.question_id
         WHERE aa.attempt_id = :aid
         ORDER BY q.sort_order ASC, q.id ASC'
    );
    $stmt->execute(['aid' => $attemptId]);

    return $stmt->fetchAll() ?: [];
}

/** @return list<array<string, mixed>> */
function student_certificates(int $userId): array
{
    if (!db_available() || $userId < 1) {
        return [];
    }

    $stmt = db()->prepare(
        'SELECT cert.*, c.title AS course_title, c.slug AS course_slug
         FROM certificates cert
         INNER JOIN courses c ON c.id = cert.course_id
         WHERE cert.user_id = :uid
         ORDER BY cert.issued_at DESC'
    );
    $stmt->execute(['uid' => $userId]);

    return $stmt->fetchAll() ?: [];
}

function student_certificate_request_for_course(int $userId, int $courseId): ?array
{
    if (!db_available() || $userId < 1 || $courseId < 1) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT * FROM certificate_requests
         WHERE user_id = :uid AND course_id = :cid
         ORDER BY FIELD(status, "pending", "approved", "rejected"), requested_at DESC
         LIMIT 1'
    );
    $stmt->execute(['uid' => $userId, 'cid' => $courseId]);
    $row = $stmt->fetch();

    return $row !== false ? $row : null;
}

/**
 * Kurs sertifika uygunluğu: ilerleme, sınav/ödev tamamlanma.
 *
 * @return array{
 *   progress:int,
 *   exams_total:int,
 *   exams_done:int,
 *   assignments_total:int,
 *   assignments_done:int,
 *   evaluations_complete:bool,
 *   progress_ok:bool,
 *   can_request:bool,
 *   has_certificate:bool,
 *   request:?array<string,mixed>
 * }
 */
function student_course_certificate_readiness(int $userId, int $courseId): array
{
    $out = [
        'progress' => 0,
        'exams_total' => 0,
        'exams_done' => 0,
        'assignments_total' => 0,
        'assignments_done' => 0,
        'evaluations_complete' => false,
        'progress_ok' => false,
        'can_request' => false,
        'has_certificate' => false,
        'request' => null,
    ];

    if (!db_available() || $userId < 1 || $courseId < 1) {
        return $out;
    }

    $enr = db()->prepare(
        'SELECT progress_percent FROM enrollments
         WHERE user_id = :uid AND course_id = :cid
         LIMIT 1'
    );
    $enr->execute(['uid' => $userId, 'cid' => $courseId]);
    $enrRow = $enr->fetch();
    if (!$enrRow) {
        return $out;
    }
    $progress = (int) ($enrRow['progress_percent'] ?? 0);
    $out['progress'] = $progress;
    $out['progress_ok'] = $progress >= 80;

    $cert = db()->prepare(
        'SELECT id FROM certificates WHERE user_id = :uid AND course_id = :cid LIMIT 1'
    );
    $cert->execute(['uid' => $userId, 'cid' => $courseId]);
    $out['has_certificate'] = (bool) $cert->fetch();

    $out['request'] = student_certificate_request_for_course($userId, $courseId);

    $examStmt = db()->prepare(
        'SELECT ex.id,
                (SELECT COUNT(*) FROM exam_attempts ea
                 WHERE ea.exam_id = ex.id AND ea.user_id = :uid
                   AND ea.status IN ("submitted","graded")) AS attempt_done
         FROM exams ex
         WHERE ex.course_id = :cid
           AND ex.status IN ("open","closed")
           AND (
                NOT EXISTS (SELECT 1 FROM exam_assignees xa WHERE xa.exam_id = ex.id)
                OR EXISTS (SELECT 1 FROM exam_assignees xa WHERE xa.exam_id = ex.id AND xa.user_id = :uid2)
           )'
    );
    $examStmt->execute(['uid' => $userId, 'cid' => $courseId, 'uid2' => $userId]);
    foreach ($examStmt->fetchAll() ?: [] as $ex) {
        $out['exams_total']++;
        if ((int) ($ex['attempt_done'] ?? 0) > 0) {
            $out['exams_done']++;
        }
    }

    $asgStmt = db()->prepare(
        'SELECT a.id,
                (SELECT COUNT(*) FROM assignment_submissions s
                 WHERE s.assignment_id = a.id AND s.user_id = :uid
                   AND s.status IN ("submitted","graded","returned")) AS sub_done
         FROM assignments a
         WHERE a.course_id = :cid
           AND a.is_active = 1
           AND (a.starts_at IS NULL OR a.starts_at <= NOW())
           AND (
                NOT EXISTS (SELECT 1 FROM assignment_assignees aa WHERE aa.assignment_id = a.id)
                OR EXISTS (SELECT 1 FROM assignment_assignees aa WHERE aa.assignment_id = a.id AND aa.user_id = :uid2)
           )'
    );
    $asgStmt->execute(['uid' => $userId, 'cid' => $courseId, 'uid2' => $userId]);
    foreach ($asgStmt->fetchAll() ?: [] as $as) {
        $out['assignments_total']++;
        if ((int) ($as['sub_done'] ?? 0) > 0) {
            $out['assignments_done']++;
        }
    }

    $examsOk = $out['exams_total'] === 0 || $out['exams_done'] >= $out['exams_total'];
    $asgOk = $out['assignments_total'] === 0 || $out['assignments_done'] >= $out['assignments_total'];
    $out['evaluations_complete'] = $examsOk && $asgOk;

    $pending = is_array($out['request']) && ($out['request']['status'] ?? '') === 'pending';
    $out['can_request'] = !$out['has_certificate']
        && !$pending
        && $out['progress_ok']
        && $out['evaluations_complete'];

    return $out;
}

/**
 * @return array{ok:bool,error?:string}
 */
function student_request_certificate(int $userId, int $courseId, string $note = ''): array
{
    if (!db_available() || $userId < 1 || $courseId < 1) {
        return ['ok' => false, 'error' => 'Talep oluşturulamadı.'];
    }

    $ready = student_course_certificate_readiness($userId, $courseId);
    if ($ready['has_certificate']) {
        return ['ok' => false, 'error' => 'Bu kurs için sertifikanız zaten var.'];
    }
    if (is_array($ready['request']) && ($ready['request']['status'] ?? '') === 'pending') {
        return ['ok' => false, 'error' => 'Bekleyen bir sertifika talebiniz var.'];
    }
    if (!$ready['progress_ok']) {
        return ['ok' => false, 'error' => 'Başarınız %80\'in altında. Öğretmeniniz ile iletişime geçin.'];
    }
    if (!$ready['evaluations_complete']) {
        return ['ok' => false, 'error' => 'Önce bu kurstaki tüm sınav ve ödevlerinizi tamamlayın.'];
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO certificate_requests (user_id, course_id, status, note, requested_at)
             VALUES (:uid, :cid, "pending", :note, NOW())'
        );
        $stmt->execute([
            'uid' => $userId,
            'cid' => $courseId,
            'note' => trim($note) !== '' ? trim($note) : null,
        ]);

        return ['ok' => true];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => 'Talep kaydedilemedi. Daha önce talep etmiş olabilirsiniz.'];
    }
}

/** @return array{courses:int,upcoming:int,assignments_open:int,exams_open:int,certificates:int} */
function student_stats(int $userId): array
{
    $enrollments = student_enrollments($userId);
    $assignments = student_assignments($userId);
    $exams = student_exams($userId);
    $certs = student_certificates($userId);
    $sessions = student_upcoming_sessions($userId);

    $openAssignments = 0;
    foreach ($assignments as $a) {
        if (empty($a['submission_id']) || ($a['submission_status'] ?? '') === 'draft') {
            $openAssignments++;
        }
    }

    $openExams = 0;
    foreach ($exams as $ex) {
        if (($ex['status'] ?? '') === 'open' && $ex['last_score'] === null) {
            $openExams++;
        }
    }

    return [
        'courses' => count($enrollments),
        'upcoming' => count($sessions),
        'assignments_open' => $openAssignments,
        'exams_open' => $openExams,
        'certificates' => count($certs),
    ];
}

/**
 * @return array{ok:bool,error?:string}
 */
function student_submit_assignment(int $userId, int $assignmentId, array $file, string $note = ''): array
{
    if (!db_available() || $userId < 1 || $assignmentId < 1) {
        return ['ok' => false, 'error' => 'İşlem yapılamadı.'];
    }

    $stmt = db()->prepare(
        'SELECT a.id, a.title, a.course_id, a.starts_at, a.due_at FROM assignments a
         INNER JOIN enrollments e ON e.course_id = a.course_id AND e.user_id = :uid
         WHERE a.id = :aid AND a.is_active = 1
           AND (
                NOT EXISTS (SELECT 1 FROM assignment_assignees aa WHERE aa.assignment_id = a.id)
                OR EXISTS (SELECT 1 FROM assignment_assignees aa WHERE aa.assignment_id = a.id AND aa.user_id = :uid2)
           )
         LIMIT 1'
    );
    $stmt->execute(['uid' => $userId, 'aid' => $assignmentId, 'uid2' => $userId]);
    $assignment = $stmt->fetch();
    if (!$assignment) {
        return ['ok' => false, 'error' => 'Ödev bulunamadı veya yetkiniz yok.'];
    }

    $existing = null;
    try {
        $ex = db()->prepare(
            'SELECT id, status, resubmit_allowed FROM assignment_submissions
             WHERE assignment_id = :aid AND user_id = :uid LIMIT 1'
        );
        $ex->execute(['aid' => $assignmentId, 'uid' => $userId]);
        $row = $ex->fetch();
        $existing = $row !== false ? $row : null;
    } catch (Throwable $e) {
        $existing = null;
    }

    $resubmitAllowed = $existing !== null && !empty($existing['resubmit_allowed']);
    $status = (string) ($existing['status'] ?? '');
    if ($existing !== null && in_array($status, ['graded', 'returned'], true) && !$resubmitAllowed) {
        return [
            'ok' => false,
            'error' => 'Bu ödev değerlendirildi. Yeniden yüklemek için öğretmeninizin izin vermesi gerekir.',
        ];
    }

    $now = time();
    if (!empty($assignment['starts_at']) && strtotime((string) $assignment['starts_at']) > $now) {
        return ['ok' => false, 'error' => 'Ödev henüz başlamadı.'];
    }
    if (
        !empty($assignment['due_at'])
        && strtotime((string) $assignment['due_at']) < $now
        && !$resubmitAllowed
    ) {
        return ['ok' => false, 'error' => 'Ödev teslim süresi dolmuş.'];
    }

    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Lütfen bir dosya seçin.'];
    }

    $maxBytes = 25 * 1024 * 1024;
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'Dosya en fazla 25 MB olabilir.'];
    }

    $original = (string) ($file['name'] ?? 'odev');
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $allowed = ['pdf', 'zip', 'rar', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'txt'];
    if (!in_array($ext, $allowed, true)) {
        return ['ok' => false, 'error' => 'İzin verilen türler: pdf, zip, doc, docx, png, jpg, txt'];
    }

    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Geçersiz yükleme.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) ($finfo->file($tmp) ?: ($file['type'] ?? ''));
    if (!security_upload_mime_ok($ext, $mime)) {
        return ['ok' => false, 'error' => 'Dosya türü doğrulanamadı.'];
    }

    $dir = ROOT_PATH . '/storage/uploads/assignments/' . $userId;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return ['ok' => false, 'error' => 'Yükleme klasörü oluşturulamadı.'];
    }

    $safeName = bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = $dir . '/' . $safeName;
    if (!move_uploaded_file($tmp, $dest)) {
        return ['ok' => false, 'error' => 'Dosya kaydedilemedi.'];
    }

    $relative = 'uploads/assignments/' . $userId . '/' . $safeName;

    $stmt = db()->prepare(
        'INSERT INTO assignment_submissions (assignment_id, user_id, file_path, original_name, note, status, submitted_at, resubmit_allowed)
         VALUES (:aid, :uid, :path, :original, :note, "submitted", NOW(), 0)
         ON DUPLICATE KEY UPDATE
           file_path = VALUES(file_path),
           original_name = VALUES(original_name),
           note = VALUES(note),
           status = "submitted",
           submitted_at = NOW(),
           score = NULL,
           feedback = NULL,
           graded_at = NULL,
           resubmit_allowed = 0'
    );
    $stmt->execute([
        'aid' => $assignmentId,
        'uid' => $userId,
        'path' => $relative,
        'original' => $original,
        'note' => $note,
    ]);

    $studentName = (string) (auth_user()['name'] ?? 'Öğrenci');
    $courseId = (int) ($assignment['course_id'] ?? 0);
    $title = (string) ($assignment['title'] ?? 'Ödev');
    foreach (notifications_course_teacher_ids($courseId) as $tid) {
        notify_user(
            $tid,
            'Yeni ödev teslimi',
            $studentName . ' · ' . $title,
            notifications_panel_link('teacher', 'panel/degerlendirmeler'),
            'assignment'
        );
    }
    notify_role(
        'admin',
        'Yeni ödev teslimi',
        $studentName . ' · ' . $title,
        notifications_panel_link('admin', 'panel/odevler/' . $assignmentId),
        'assignment'
    );

    return ['ok' => true];
}

function student_panel_nav_items(): array
{
    return [
        'dashboard' => ['label' => 'Özet', 'path' => '', 'icon' => 'home', 'group' => 'Ana'],
        'kurslar' => ['label' => 'Kurslarım', 'path' => 'kurslar', 'icon' => 'book', 'group' => 'Öğrenim'],
        'mesajlar' => ['label' => 'Mesajlar', 'path' => 'mesajlar', 'icon' => 'mail', 'group' => 'Öğrenim'],
        'sinif' => ['label' => 'Sınıf', 'path' => 'sinif', 'icon' => 'live', 'group' => 'Öğrenim'],
        'odevler' => ['label' => 'Ödevler', 'path' => 'odevler', 'icon' => 'task', 'group' => 'Değerlendirme'],
        'sinavlar' => ['label' => 'Sınavlar', 'path' => 'sinavlar', 'icon' => 'exam', 'group' => 'Değerlendirme'],
        'sonuclar' => ['label' => 'Sonuçlar', 'path' => 'sonuclar', 'icon' => 'results', 'group' => 'Değerlendirme'],
        'sertifikalar' => ['label' => 'Sertifikalar', 'path' => 'sertifikalar', 'icon' => 'award', 'group' => 'Değerlendirme'],
    ];
}

/** Mobil alt menü — temel sayfalar */
function student_panel_bottom_nav_items(): array
{
    $all = student_panel_nav_items();

    return [
        'dashboard' => $all['dashboard'],
        'kurslar' => ['label' => 'Kurslar', 'path' => 'kurslar', 'icon' => 'book'],
        'sinif' => $all['sinif'],
        'mesajlar' => ['label' => 'Mesaj', 'path' => 'mesajlar', 'icon' => 'mail'],
        'menu' => ['label' => 'Menü', 'path' => '', 'icon' => 'menu', 'action' => 'menu'],
    ];
}

function panel_nav_icon(string $name): string
{
    $icons = [
        'home' => '<path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1v-9.5z"/>',
        'book' => '<path d="M5 5.5A2.5 2.5 0 0 1 7.5 3H19v15.5H7.5A2.5 2.5 0 0 0 5 21V5.5z"/><path d="M5 21h11.5"/>',
        'chat' => '<path d="M5 6a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H9l-4 3v-3a2 2 0 0 1-2-2V6z"/>',
        'live' => '<rect x="3" y="6" width="14" height="12" rx="2"/><path d="m17 10 4-2v8l-4-2v-4z"/>',
        'task' => '<path d="M8 4h8a2 2 0 0 1 2 2v14l-6-3-6 3V6a2 2 0 0 1 2-2z"/><path d="m9 11 2 2 4-4"/>',
        'exam' => '<path d="M8 3h8v4H8z"/><path d="M7 7h10a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2z"/><path d="M9 13h6M9 17h4"/>',
        'award' => '<circle cx="12" cy="9" r="5"/><path d="m9 13.5-1.5 7.5L12 18l4.5 3L15 13.5"/>',
        'results' => '<path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15V9"/><path d="M12 15V7"/><path d="M16 15v-3"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v6l4 2"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 7 9-7"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'wallet' => '<rect x="2" y="6" width="20" height="14" rx="2"/><path d="M2 10h20"/><path d="M16 14h2"/>',
        'ticket' => '<path d="M3 9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4V9z"/><path d="M9 7v10"/>',
        'pen' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    ];

    $path = $icons[$name] ?? $icons['home'];

    return '<svg class="panel-nav-icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

function panel_user_initials(?array $user): string
{
    $name = trim((string) ($user['name'] ?? 'Ö'));
    $parts = preg_split('/\s+/u', $name) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }

    return $initials !== '' ? $initials : 'Ö';
}
