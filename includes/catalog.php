<?php

declare(strict_types=1);

/**
 * Site kataloğu — kurs / eğitmen / kesit (MySQL öncelikli)
 */

function youtube_video_id(?string $input): ?string
{
    $input = trim((string) $input);
    if ($input === '') {
        return null;
    }
    if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $input)) {
        return $input;
    }
    if (preg_match('#(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([a-zA-Z0-9_-]{11})#i', $input, $m)) {
        return $m[1];
    }

    return null;
}

function youtube_embed_url(?string $input): ?string
{
    $id = youtube_video_id($input);
    if ($id === null) {
        return null;
    }

    return 'https://www.youtube.com/embed/' . $id;
}

function youtube_thumb_url(?string $input): ?string
{
    $id = youtube_video_id($input);
    if ($id === null) {
        return null;
    }

    return 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
}

/** @return list<array<string, mixed>> */
function catalog_course_outcomes(int $courseId): array
{
    if ($courseId < 1 || !db_available()) {
        return [];
    }

    try {
        $stmt = db()->prepare(
            'SELECT text FROM course_outcomes WHERE course_id = :id ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute(['id' => $courseId]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        return array_values(array_filter(array_map('strval', $rows)));
    } catch (Throwable $e) {
        return [];
    }
}

/** @return list<string> */
function catalog_course_modules(int $courseId): array
{
    if ($courseId < 1 || !db_available()) {
        return [];
    }

    try {
        $stmt = db()->prepare(
            'SELECT title FROM course_modules WHERE course_id = :id ORDER BY sort_order ASC, id ASC'
        );
        $stmt->execute(['id' => $courseId]);

        return array_values(array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []));
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Haftalık müfredat + ödev/sınav (yayın sayfası).
 *
 * @return list<array{
 *   week_number:int,title:string,topics:?string,notes:?string,
 *   items:list<array{type:string,type_label:string,title:string,description:?string}>,
 *   is_evaluations?:bool
 * }>
 */
function catalog_course_curriculum(int $courseId): array
{
    if ($courseId < 1 || !db_available()) {
        return [];
    }

    $typeLabels = [
        'lesson' => 'Ders',
        'homework' => 'Ödev',
        'project' => 'Proje',
        'exam' => 'Sınav',
        'assignment' => 'Ödev',
    ];

    try {
        $weekStmt = db()->prepare(
            'SELECT week_number, title, topics, notes
             FROM course_curriculum_weeks
             WHERE course_id = :cid
             ORDER BY week_number ASC'
        );
        $weekStmt->execute(['cid' => $courseId]);
        $weeks = $weekStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $itemStmt = db()->prepare(
            'SELECT week_number, item_type, title, description
             FROM course_curriculum_items
             WHERE course_id = :cid
             ORDER BY week_number ASC, sort_order ASC, id ASC'
        );
        $itemStmt->execute(['cid' => $courseId]);
        $itemsByWeek = [];
        foreach ($itemStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $it) {
            $wn = (int) ($it['week_number'] ?? 0);
            $type = (string) ($it['item_type'] ?? 'lesson');
            $itemsByWeek[$wn][] = [
                'type' => $type,
                'type_label' => $typeLabels[$type] ?? 'Plan',
                'title' => (string) ($it['title'] ?? ''),
                'description' => trim((string) ($it['description'] ?? '')) ?: null,
            ];
        }

        $asgStmt = db()->prepare(
            'SELECT title, description
             FROM assignments
             WHERE course_id = :cid AND is_active = 1
             ORDER BY due_at IS NULL, due_at ASC, id ASC'
        );
        $asgStmt->execute(['cid' => $courseId]);
        $assignments = [];
        foreach ($asgStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $a) {
            $assignments[] = [
                'type' => 'assignment',
                'type_label' => 'Ödev',
                'title' => (string) ($a['title'] ?? ''),
                'description' => trim((string) ($a['description'] ?? '')) ?: null,
            ];
        }

        $exStmt = db()->prepare(
            'SELECT title, description
             FROM exams
             WHERE course_id = :cid AND status IN ("open","closed")
             ORDER BY starts_at IS NULL, starts_at ASC, id ASC'
        );
        $exStmt->execute(['cid' => $courseId]);
        $exams = [];
        foreach ($exStmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $ex) {
            $exams[] = [
                'type' => 'exam',
                'type_label' => 'Sınav',
                'title' => (string) ($ex['title'] ?? ''),
                'description' => trim((string) ($ex['description'] ?? '')) ?: null,
            ];
        }

        $out = [];
        $seenWeeks = [];
        foreach ($weeks as $w) {
            $wn = (int) ($w['week_number'] ?? 0);
            $seenWeeks[$wn] = true;
            $topics = trim((string) ($w['topics'] ?? ''));
            $notes = trim((string) ($w['notes'] ?? ''));
            $out[] = [
                'week_number' => $wn,
                'title' => (string) ($w['title'] ?? ($wn . '. Hafta')),
                'topics' => $topics !== '' ? $topics : null,
                'notes' => $notes !== '' ? $notes : null,
                'items' => $itemsByWeek[$wn] ?? [],
            ];
        }

        foreach ($itemsByWeek as $wn => $list) {
            if (isset($seenWeeks[$wn]) || $list === []) {
                continue;
            }
            $out[] = [
                'week_number' => (int) $wn,
                'title' => ((int) $wn) . '. Hafta',
                'topics' => null,
                'notes' => null,
                'items' => $list,
            ];
        }

        usort($out, static fn (array $a, array $b): int => ((int) $a['week_number']) <=> ((int) $b['week_number']));

        if ($assignments !== [] || $exams !== []) {
            $out[] = [
                'week_number' => 999,
                'title' => 'Ödevler ve sınavlar',
                'topics' => 'Bu kursta tanımlı ödev ve sınavlar. İçerikler eğitmen tarafından güncellenir.',
                'notes' => null,
                'items' => array_merge($assignments, $exams),
                'is_evaluations' => true,
            ];
        }

        return $out;
    } catch (Throwable $e) {
        error_log('TimeToLearn catalog curriculum: ' . $e->getMessage());

        return [];
    }
}

/**
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function catalog_normalize_course(array $row): array
{
    $id = (int) ($row['id'] ?? 0);
    $outcomes = $row['outcomes'] ?? null;
    if (!is_array($outcomes)) {
        $outcomes = catalog_course_outcomes($id);
    }
    $modules = $row['modules'] ?? null;
    if (!is_array($modules)) {
        $modules = catalog_course_modules($id);
    }
    // Müfredat yalnız detay sayfasında yüklenir (liste performansını korur)
    $curriculum = is_array($row['curriculum'] ?? null) ? $row['curriculum'] : [];

    return [
        'id' => $id,
        'slug' => (string) ($row['slug'] ?? ''),
        'title' => (string) ($row['title'] ?? ''),
        'description' => (string) ($row['description'] ?? ''),
        'category' => (string) ($row['category_name'] ?? $row['category'] ?? ''),
        'category_id' => isset($row['category_id']) ? (int) $row['category_id'] : null,
        'instructor' => (string) ($row['instructor_name'] ?? $row['instructor'] ?? ''),
        'instructor_id' => isset($row['instructor_id']) ? (int) $row['instructor_id'] : null,
        'level' => (string) ($row['level'] ?? 'Başlangıç'),
        'format' => (string) ($row['format'] ?? 'Canlı grup'),
        'duration' => (string) ($row['duration_label'] ?? $row['duration'] ?? ''),
        'lessons' => (int) ($row['lessons_count'] ?? $row['lessons'] ?? 0),
        'students' => (int) ($row['students_count'] ?? $row['students'] ?? 0),
        'schedule' => (string) ($row['schedule_text'] ?? $row['schedule'] ?? ''),
        'icon' => (string) ($row['icon'] ?? '📘'),
        'image' => $row['image'] ?? null,
        'featured' => !empty($row['featured']),
        'price' => isset($row['price']) && $row['price'] !== null ? (int) $row['price'] : null,
        'outcomes' => $outcomes,
        'modules' => $modules,
        'curriculum' => $curriculum,
        'has_certificate' => array_key_exists('has_certificate', $row) ? !empty($row['has_certificate']) : true,
        'has_internship' => !empty($row['has_internship']),
        'is_published' => array_key_exists('is_published', $row) ? (int) $row['is_published'] : 1,
    ];
}

/**
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function catalog_normalize_instructor(array $row): array
{
    $id = (int) ($row['id'] ?? 0);
    $courseList = $row['course_list'] ?? null;
    if (!is_array($courseList) && $id > 0 && db_available()) {
        try {
            $stmt = db()->prepare(
                'SELECT id, title, slug, level, duration_label, image, lessons_count, format
                 FROM courses
                 WHERE instructor_id = :id AND is_published = 1
                 ORDER BY title ASC'
            );
            $stmt->execute(['id' => $id]);
            $courseList = [];
            foreach ($stmt->fetchAll() ?: [] as $courseRow) {
                $courseList[] = [
                    'id' => (int) ($courseRow['id'] ?? 0),
                    'title' => (string) ($courseRow['title'] ?? ''),
                    'slug' => (string) ($courseRow['slug'] ?? ''),
                    'level' => (string) ($courseRow['level'] ?? ''),
                    'duration' => (string) ($courseRow['duration_label'] ?? ''),
                    'image' => $courseRow['image'] ?? null,
                    'lessons' => (int) ($courseRow['lessons_count'] ?? 0),
                    'format' => (string) ($courseRow['format'] ?? 'Canlı grup'),
                ];
            }
        } catch (Throwable $e) {
            $courseList = [];
        }
    }

    $normalizedCourses = [];
    if (is_array($courseList)) {
        foreach ($courseList as $item) {
            if (is_string($item)) {
                $normalizedCourses[] = [
                    'id' => 0,
                    'title' => $item,
                    'slug' => '',
                    'level' => '',
                    'duration' => '',
                    'image' => null,
                    'lessons' => 0,
                    'format' => '',
                ];
            } elseif (is_array($item)) {
                $normalizedCourses[] = [
                    'id' => (int) ($item['id'] ?? 0),
                    'title' => (string) ($item['title'] ?? ''),
                    'slug' => (string) ($item['slug'] ?? ''),
                    'level' => (string) ($item['level'] ?? ''),
                    'duration' => (string) ($item['duration'] ?? $item['duration_label'] ?? ''),
                    'image' => $item['image'] ?? null,
                    'lessons' => (int) ($item['lessons'] ?? $item['lessons_count'] ?? 0),
                    'format' => (string) ($item['format'] ?? ''),
                ];
            }
        }
    }

    return [
        'id' => $id,
        'slug' => (string) ($row['slug'] ?? ''),
        'name' => (string) ($row['name'] ?? ''),
        'specialty' => (string) ($row['specialty'] ?? ''),
        'bio' => (string) ($row['bio'] ?? ''),
        'experience' => (string) ($row['experience'] ?? ''),
        'rating' => (float) ($row['rating'] ?? 5),
        'initials' => (string) ($row['initials'] ?? 'TL'),
        'color' => (int) ($row['color'] ?? 1),
        'image' => $row['image'] ?? null,
        'courses' => (int) ($row['courses_count'] ?? $row['courses'] ?? count($normalizedCourses)),
        'students' => (int) ($row['students_count'] ?? $row['students'] ?? 0),
        'course_list' => $normalizedCourses,
    ];
}

/**
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function catalog_normalize_kesit(array $row): array
{
    $video = (string) ($row['video'] ?? '');
    $videoId = youtube_video_id($video);

    return [
        'id' => (int) ($row['id'] ?? 0),
        'slug' => (string) ($row['slug'] ?? ''),
        'title' => (string) ($row['title'] ?? ''),
        'instructor' => (string) ($row['instructor_name'] ?? $row['instructor'] ?? ''),
        'category' => (string) ($row['category_name'] ?? $row['category'] ?? ''),
        'duration' => (string) ($row['duration_label'] ?? $row['duration'] ?? ''),
        'description' => (string) ($row['description'] ?? ''),
        'image' => $row['image'] ?? null,
        'video' => $videoId ?? ($video !== '' ? $video : null),
        'video_embed' => youtube_embed_url($video),
        'video_thumb' => youtube_thumb_url($video),
        'course_id' => isset($row['course_id']) ? (int) $row['course_id'] : null,
    ];
}

/** @return list<array<string, mixed>>|null */
function catalog_courses_from_db(): ?array
{
    if (!db_available()) {
        return null;
    }

    try {
        $stmt = db()->query(
            'SELECT c.*,
                    cat.name AS category_name,
                    i.name AS instructor_name
             FROM courses c
             LEFT JOIN categories cat ON cat.id = c.category_id
             LEFT JOIN instructors i ON i.id = c.instructor_id
             WHERE c.is_published = 1
             ORDER BY c.featured DESC, c.title ASC'
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($rows === []) {
            return [];
        }

        return array_map('catalog_normalize_course', $rows);
    } catch (Throwable $e) {
        error_log('TimeToLearn catalog courses: ' . $e->getMessage());

        return null;
    }
}

/** @return list<array<string, mixed>>|null */
function catalog_instructors_from_db(): ?array
{
    if (!db_available()) {
        return null;
    }

    try {
        $stmt = db()->query(
            'SELECT i.*
             FROM instructors i
             WHERE i.is_active = 1
             ORDER BY i.name ASC'
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($rows === []) {
            return [];
        }

        return array_map('catalog_normalize_instructor', $rows);
    } catch (Throwable $e) {
        error_log('TimeToLearn catalog instructors: ' . $e->getMessage());

        return null;
    }
}

/** @return list<array<string, mixed>>|null */
function catalog_kesitler_from_db(): ?array
{
    if (!db_available()) {
        return null;
    }

    try {
        $stmt = db()->query(
            'SELECT * FROM kesitler
             WHERE is_published = 1
             ORDER BY sort_order ASC, id DESC'
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($rows === []) {
            return [];
        }

        return array_map('catalog_normalize_kesit', $rows);
    } catch (Throwable $e) {
        error_log('TimeToLearn catalog kesitler: ' . $e->getMessage());

        return null;
    }
}

function catalog_course_by_slug_db(string $slug): ?array
{
    if (!db_available() || $slug === '') {
        return null;
    }

    try {
        $stmt = db()->prepare(
            'SELECT c.*,
                    cat.name AS category_name,
                    i.name AS instructor_name
             FROM courses c
             LEFT JOIN categories cat ON cat.id = c.category_id
             LEFT JOIN instructors i ON i.id = c.instructor_id
             WHERE c.slug = :slug AND c.is_published = 1
             LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $course = catalog_normalize_course($row);
        $course['curriculum'] = catalog_course_curriculum((int) ($course['id'] ?? 0));

        return $course;
    } catch (Throwable $e) {
        return null;
    }
}

function catalog_instructor_by_slug_db(string $slug): ?array
{
    if (!db_available() || $slug === '') {
        return null;
    }

    try {
        $stmt = db()->prepare(
            'SELECT * FROM instructors WHERE slug = :slug AND is_active = 1 LIMIT 1'
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? catalog_normalize_instructor($row) : null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Ana sayfa referans kurum logoları (aktif, sıralı).
 *
 * @return list<array{id:int,name:string,image:string,url:?string}>
 */
function partner_logos(): array
{
    if (!db_available()) {
        return [];
    }

    try {
        $stmt = db()->query(
            'SELECT id, name, image, url
             FROM partner_logos
             WHERE is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $row) {
            $image = trim((string) ($row['image'] ?? ''));
            if ($image === '') {
                continue;
            }
            $out[] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'image' => $image,
                'url' => ($row['url'] ?? null) !== null && trim((string) $row['url']) !== ''
                    ? trim((string) $row['url'])
                    : null,
            ];
        }

        return $out;
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Ana sayfa öğrenci yorumları (aktif, sıralı). DB yoksa config fallback.
 *
 * @return list<array{name:string,role:string,text:string,initials:string,color:int,rating:int}>
 */
function site_testimonials(): array
{
    $fallback = static function (): array {
        $cfg = $GLOBALS['config']['testimonials'] ?? [];
        if (!is_array($cfg)) {
            return [];
        }
        $out = [];
        foreach ($cfg as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            $text = trim((string) ($row['text'] ?? ''));
            if ($name === '' || $text === '') {
                continue;
            }
            $initials = trim((string) ($row['initials'] ?? ''));
            if ($initials === '' && function_exists('testimonial_make_initials')) {
                $initials = testimonial_make_initials($name);
            }
            $out[] = [
                'name' => $name,
                'role' => trim((string) ($row['role'] ?? '')),
                'text' => $text,
                'initials' => $initials !== '' ? $initials : '??',
                'color' => max(1, min(4, (int) ($row['color'] ?? 1))),
                'rating' => max(1, min(5, (int) ($row['rating'] ?? 5))),
            ];
        }

        return $out;
    };

    if (!db_available() || !function_exists('admin_testimonials_ensure_table')) {
        return $fallback();
    }

    try {
        if (!admin_testimonials_ensure_table()) {
            return $fallback();
        }
        admin_testimonials_seed_defaults();
        $stmt = db()->query(
            'SELECT name, role, text, initials, color, rating
             FROM testimonials
             WHERE is_active = 1
             ORDER BY sort_order ASC, id ASC'
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($rows === []) {
            return $fallback();
        }
        $out = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $text = trim((string) ($row['text'] ?? ''));
            if ($name === '' || $text === '') {
                continue;
            }
            $initials = trim((string) ($row['initials'] ?? ''));
            if ($initials === '') {
                $initials = testimonial_make_initials($name);
            }
            $out[] = [
                'name' => $name,
                'role' => trim((string) ($row['role'] ?? '')),
                'text' => $text,
                'initials' => $initials,
                'color' => max(1, min(4, (int) ($row['color'] ?? 1))),
                'rating' => max(1, min(5, (int) ($row['rating'] ?? 5))),
            ];
        }

        return $out !== [] ? $out : $fallback();
    } catch (Throwable $e) {
        return $fallback();
    }
}
