<?php

declare(strict_types=1);

/**
 * Panel yönlendirme — pazarlama sitesinde linklenmeyen yollar dahil
 */

function panel_handle_request(string $path): bool
{
    $teacher = '/' . teacher_path();
    $admin = '/' . admin_path();
    $support = '/' . support_path();
    $student = '/' . student_path();
    $inner = panel_inner_path();
    $login = '/' . auth_login_path();
    $register = '/' . auth_register_path();
    $logout = '/' . auth_logout_path();
    $teacherApp = $teacher . '/' . $inner;
    $adminApp = $admin . '/' . $inner;
    $supportApp = $support . '/' . $inner;

    // Çıkış (role= ile yalnız ilgili panel)
    if ($path === $logout) {
        $role = isset($_GET['role']) && is_string($_GET['role']) ? trim($_GET['role']) : '';
        $allowed = ['student', 'teacher', 'admin', 'support'];
        if ($role !== '' && in_array($role, $allowed, true)) {
            auth_logout($role);
            $redirect = match ($role) {
                'teacher' => teacher_path(),
                'admin' => admin_path(),
                'support' => support_path(),
                default => auth_login_path(),
            };
            header('Location: ' . url($redirect));
            exit;
        }

        auth_logout(null);
        header('Location: ' . url(auth_login_path()));
        exit;
    }

    // Öğrenci auth
    if ($path === $login) {
        panel_render_student_auth('login');
        return true;
    }

    if ($path === $register) {
        panel_render_student_auth('register');
        return true;
    }

    if ($path === '/' . auth_forgot_path()) {
        panel_render_student_auth('forgot');
        return true;
    }

    if ($path === '/' . auth_reset_path()) {
        panel_render_student_auth('reset');
        return true;
    }

    // Öğrenci paneli
    if ($path === $student || str_starts_with($path, $student . '/')) {
        auth_require('student', auth_login_path());

        $sub = panel_decode_app_path(trim(substr($path, strlen($student)), '/'));
        $parts = $sub === '' ? [] : explode('/', $sub);
        $section = $parts[0] ?? 'dashboard';
        if ($section === '') {
            $section = 'dashboard';
        }

        $map = [
            'dashboard' => ['view' => 'dashboard', 'title' => 'Öğrenci Paneli'],
            'kurslar' => ['view' => 'kurslar', 'title' => 'Kurslarım'],
            'sinif' => ['view' => 'sinif', 'title' => 'Sınıf Ortamı'],
            'odevler' => ['view' => 'odevler', 'title' => 'Ödevler'],
            'sinavlar' => ['view' => 'sinavlar', 'title' => 'Sınavlar'],
            'sonuclar' => ['view' => 'sonuclar', 'title' => 'Sonuçlar'],
            'sertifikalar' => ['view' => 'sertifikalar', 'title' => 'Sertifikalar'],
            'mesajlar' => ['view' => 'mesajlar', 'title' => 'Mesajlar'],
        ];

        // Eski gorusme yolu → mesajlar
        if ($section === 'gorusme') {
            $peer = isset($parts[1]) && ctype_digit($parts[1]) ? '/' . $parts[1] : '';
            panel_redirect(student_panel_url('mesajlar' . $peer));
        }

        if ($section === 'mesajlar') {
            $GLOBALS['panelRole'] = 'student';
            $GLOBALS['chatSection'] = 'mesajlar';
            $chatPost = support_chat_handle_incoming_post();
            $chatWithId = isset($parts[1]) && ctype_digit($parts[1]) ? (int) $parts[1] : 0;
            if (($chatPost['chatWithId'] ?? null) !== null && $chatWithId < 1) {
                $chatWithId = (int) $chatPost['chatWithId'];
            }
            panel_render('student', 'mesajlar', [
                'pageTitle' => $chatWithId > 0 ? 'Sohbet' : 'Mesajlar',
                'panelNav' => 'mesajlar',
                'chatWithId' => $chatWithId,
                'chatFlash' => (string) ($chatPost['flash'] ?? ''),
                'chatFlashType' => (string) ($chatPost['flashType'] ?? 'success'),
                'chatSection' => 'mesajlar',
                'viewRole' => 'support',
            ]);
            return true;
        }

        // /panel/sonuclar/odev/{submissionId}
        if ($section === 'sonuclar' && ($parts[1] ?? '') === 'odev' && isset($parts[2]) && ctype_digit($parts[2])) {
            panel_render('student', 'sonuc-odev-detay', [
                'pageTitle' => 'Ödev Sonucu',
                'panelNav' => 'sonuclar',
                'submissionId' => (int) $parts[2],
            ]);
            return true;
        }

        // /panel/sonuclar/{attemptId}
        if ($section === 'sonuclar' && isset($parts[1]) && ctype_digit($parts[1])) {
            panel_render('student', 'sonuc-detay', [
                'pageTitle' => 'Sınav Sonucu',
                'panelNav' => 'sonuclar',
                'attemptId' => (int) $parts[1],
            ]);
            return true;
        }

        // /panel/sinavlar/{id}
        if ($section === 'sinavlar' && isset($parts[1]) && ctype_digit($parts[1])) {
            panel_render('student', 'sinav-al', [
                'pageTitle' => 'Sınav',
                'panelNav' => 'sinavlar',
                'examId' => (int) $parts[1],
            ]);
            return true;
        }

        // /panel/sertifikalar/{code} — HTML sertifika görüntüle
        if ($section === 'sertifikalar' && isset($parts[1]) && $parts[1] !== '') {
            $cert = certificate_by_code(rawurldecode($parts[1]));
            $uid = (int) (auth_user()['id'] ?? 0);
            if ($cert === null || (int) ($cert['user_id'] ?? 0) !== $uid) {
                http_response_code(404);
                panel_render('student', 'sertifikalar', [
                    'pageTitle' => 'Sertifika bulunamadı',
                    'panelNav' => 'sertifikalar',
                    'panelFlash' => 'Sertifika bulunamadı veya size ait değil.',
                ]);
                return true;
            }
            certificate_serve_html($cert, isset($_GET['indir']));
            return true;
        }

        if (!isset($map[$section])) {
            http_response_code(404);
            panel_render('student', 'dashboard', [
                'pageTitle' => 'Sayfa bulunamadı',
                'panelNav' => 'dashboard',
                'panelFlash' => 'Aradığınız panel sayfası yok.',
            ]);
            return true;
        }

        panel_render('student', $map[$section]['view'], [
            'pageTitle' => $map[$section]['title'],
            'panelNav' => $section === 'dashboard' ? 'dashboard' : $section,
        ]);
        return true;
    }

    // Eğitmen — sitede link yok
    if ($path === $teacher) {
        panel_render_staff_login('teacher');
        return true;
    }

    if ($path === $teacherApp || str_starts_with($path, $teacherApp . '/')) {
        auth_require('teacher', teacher_path());

        $sub = panel_decode_app_path(trim(substr($path, strlen($teacherApp)), '/'));
        $parts = $sub === '' ? [] : explode('/', $sub);
        $section = $parts[0] ?? 'dashboard';
        if ($section === '') {
            $section = 'dashboard';
        }

        if ($section === 'mesajlar' || $section === 'iletisim') {
            $GLOBALS['panelRole'] = 'teacher';
            $chatChannel = $section === 'iletisim' ? 'staff' : 'students';
            $GLOBALS['chatChannel'] = $chatChannel;
            $GLOBALS['chatSection'] = $section;
            $chatPost = support_chat_handle_incoming_post();
            $chatWithId = isset($parts[1]) && ctype_digit($parts[1]) ? (int) $parts[1] : 0;
            if (($chatPost['chatWithId'] ?? null) !== null && $chatWithId < 1) {
                $chatWithId = (int) $chatPost['chatWithId'];
            }
            panel_render('teacher', 'mesajlar', [
                'pageTitle' => $chatWithId > 0
                    ? 'Sohbet'
                    : ($section === 'iletisim' ? 'İletişim' : 'Mesajlar'),
                'panelNav' => $section,
                'chatWithId' => $chatWithId,
                'chatFlash' => (string) ($chatPost['flash'] ?? ''),
                'chatFlashType' => (string) ($chatPost['flashType'] ?? 'success'),
                'chatChannel' => $chatChannel,
                'chatSection' => $section,
                'viewRole' => 'support',
            ]);
            return true;
        }

        if ($section === 'siniflar') {
            panel_redirect(teacher_panel_url('panel/dersler'));
            return true;
        }

        if ($section === 'ogrenciler') {
            $GLOBALS['panelRole'] = 'teacher';
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                $studentId = (int) $parts[1];
                $postResult = teacher_handle_student_detail_post($studentId);
                $sekme = trim((string) ($_GET['sekme'] ?? 'kurslar'));
                panel_render('teacher', 'ogrenci-detay', [
                    'pageTitle' => 'Öğrenci Takibi',
                    'panelNav' => 'ogrenciler',
                    'studentId' => $studentId,
                    'sekme' => $sekme,
                    'pageFlash' => (string) ($postResult['flash'] ?? ''),
                    'pageFlashType' => (string) ($postResult['flashType'] ?? 'success'),
                ]);
                return true;
            }
        }

        if ($section === 'dersler' && ($parts[1] ?? '') === 'sinif') {
            $GLOBALS['panelRole'] = 'teacher';
            $courseId = (int) ($_GET['kurs'] ?? 0);
            $ymd = trim((string) ($_GET['gun'] ?? ''));
            $saat = trim((string) ($_GET['saat'] ?? ''));
            $sessionId = (int) ($_GET['oturum'] ?? 0);
            $lessonTitle = trim((string) ($_GET['baslik'] ?? ''));
            $endTime = trim((string) ($_GET['bitis'] ?? ''));
            $postResult = teacher_handle_classroom_post($courseId, $ymd);
            panel_render('teacher', 'ders-sinif', [
                'pageTitle' => 'Sınıf',
                'panelNav' => 'dersler',
                'courseId' => $courseId,
                'ymd' => $ymd,
                'saat' => $saat,
                'sessionId' => $sessionId,
                'lessonTitle' => $lessonTitle,
                'endTime' => $endTime,
                'pageFlash' => (string) ($postResult['flash'] ?? ''),
                'pageFlashType' => (string) ($postResult['flashType'] ?? 'success'),
                'liveOpenUrl' => (string) ($postResult['redirect'] ?? ''),
            ]);
            return true;
        }

        $map = [
            'dashboard' => ['view' => 'dashboard', 'title' => 'Eğitmen Paneli'],
            'kurslar' => ['view' => 'kurslar', 'title' => 'Kurslarım'],
            'ogrenciler' => ['view' => 'ogrenciler', 'title' => 'Öğrenciler'],
            'dersler' => ['view' => 'dersler', 'title' => 'Dersler'],
            'odevler' => ['view' => 'odevler', 'title' => 'Ödevler'],
            'sinavlar' => ['view' => 'sinavlar', 'title' => 'Sınavlar'],
            'degerlendirmeler' => ['view' => 'degerlendirmeler', 'title' => 'Değerlendirmeler'],
            'sertifikalar' => ['view' => 'sertifikalar', 'title' => 'Sertifikalar'],
            'imza' => ['view' => 'imza', 'title' => 'İmza'],
        ];

        if ($section === 'kurslar') {
            if (($parts[1] ?? '') === 'yeni') {
                panel_render('teacher', 'kurs-form', [
                    'pageTitle' => 'Yeni Kurs',
                    'panelNav' => 'kurslar',
                ]);
                return true;
            }
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                panel_render('teacher', 'kurs-detay', [
                    'pageTitle' => 'Kurs Düzenle',
                    'panelNav' => 'kurslar',
                    'courseId' => (int) $parts[1],
                ]);
                return true;
            }
        }

        if ($section === 'degerlendirmeler') {
            $GLOBALS['panelRole'] = 'teacher';
            $kind = (string) ($parts[1] ?? '');
            if (($kind === 'odev' || $kind === 'sinav') && isset($parts[2]) && ctype_digit($parts[2])) {
                $reviewId = (int) $parts[2];
                if ($kind === 'odev' && ($parts[3] ?? '') === 'dosya') {
                    $sub = teacher_assignment_submission_by_id($reviewId);
                    if ($sub === null) {
                        http_response_code(404);
                        echo 'Dosya bulunamadı.';
                        exit;
                    }
                    $res = admin_stream_submission_file((int) $sub['assignment_id'], $reviewId);
                    if (!$res['ok']) {
                        http_response_code(404);
                        echo e($res['error'] ?? 'Dosya bulunamadı.');
                        exit;
                    }
                    return true;
                }
                $postResult = teacher_handle_reviews_post($kind, $reviewId);
                panel_render('teacher', 'degerlendirmeler', [
                    'pageTitle' => $kind === 'sinav' ? 'Sınav Değerlendirme' : 'Ödev Değerlendirme',
                    'panelNav' => 'degerlendirmeler',
                    'reviewKind' => $kind,
                    'reviewId' => $reviewId,
                    'pageFlash' => (string) ($postResult['flash'] ?? ''),
                    'pageFlashType' => (string) ($postResult['flashType'] ?? 'success'),
                ]);
                return true;
            }
            panel_render('teacher', 'degerlendirmeler', [
                'pageTitle' => 'Değerlendirmeler',
                'panelNav' => 'degerlendirmeler',
            ]);
            return true;
        }

        if ($section === 'odevler') {
            $GLOBALS['panelRole'] = 'teacher';
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                $assignmentId = (int) $parts[1];
                if (($parts[2] ?? '') === 'dosya' && isset($parts[3]) && ctype_digit($parts[3])) {
                    if (teacher_assignment_by_id($assignmentId) === null) {
                        http_response_code(404);
                        echo 'Dosya bulunamadı.';
                        exit;
                    }
                    $res = admin_stream_submission_file($assignmentId, (int) $parts[3]);
                    if (!$res['ok']) {
                        http_response_code(404);
                        echo e($res['error'] ?? 'Dosya bulunamadı.');
                        exit;
                    }
                    return true;
                }
                $submissionId = isset($_GET['teslim']) && ctype_digit((string) $_GET['teslim'])
                    ? (int) $_GET['teslim']
                    : 0;
                if ($submissionId > 0) {
                    panel_redirect(teacher_panel_url('panel/degerlendirmeler/odev/' . $submissionId));
                }
                $postResult = teacher_handle_assignment_detail_post($assignmentId);
                panel_render('teacher', 'odev-detay', [
                    'pageTitle' => 'Ödev Detayı',
                    'panelNav' => 'odevler',
                    'assignmentId' => $assignmentId,
                    'submissionId' => 0,
                    'pageFlash' => (string) ($postResult['flash'] ?? ''),
                    'pageFlashType' => (string) ($postResult['flashType'] ?? 'success'),
                ]);
                return true;
            }
            $postResult = teacher_handle_assignments_post();
            panel_render('teacher', 'odevler', [
                'pageTitle' => 'Ödevler',
                'panelNav' => 'odevler',
                'pageFlash' => (string) ($postResult['flash'] ?? ''),
                'pageFlashType' => (string) ($postResult['flashType'] ?? 'success'),
            ]);
            return true;
        }

        if ($section === 'sinavlar') {
            $GLOBALS['panelRole'] = 'teacher';
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                $examId = (int) $parts[1];
                $attemptId = isset($_GET['deneme']) && ctype_digit((string) $_GET['deneme'])
                    ? (int) $_GET['deneme']
                    : 0;
                if ($attemptId > 0) {
                    panel_redirect(teacher_panel_url('panel/degerlendirmeler/sinav/' . $attemptId));
                }
                $postResult = teacher_handle_exam_detail_post($examId);
                if (trim((string) ($postResult['flash'] ?? '')) === '') {
                    $sessionFlash = panel_consume_flash();
                    if ($sessionFlash !== null) {
                        $postResult = $sessionFlash;
                    }
                }
                panel_render('teacher', 'sinav-detay', [
                    'pageTitle' => 'Sınav Detayı',
                    'panelNav' => 'sinavlar',
                    'examId' => $examId,
                    'attemptId' => 0,
                    'pageFlash' => (string) ($postResult['flash'] ?? ''),
                    'pageFlashType' => (string) ($postResult['flashType'] ?? 'success'),
                ]);
                return true;
            }
            $postResult = teacher_handle_exams_post();
            panel_render('teacher', 'sinavlar', [
                'pageTitle' => 'Sınavlar',
                'panelNav' => 'sinavlar',
                'pageFlash' => (string) ($postResult['flash'] ?? ''),
                'pageFlashType' => (string) ($postResult['flashType'] ?? 'success'),
            ]);
            return true;
        }

        if (!isset($map[$section])) {
            http_response_code(404);
            panel_render('teacher', 'dashboard', [
                'pageTitle' => 'Sayfa bulunamadı',
                'panelNav' => 'dashboard',
                'panelFlash' => 'Aradığınız eğitmen paneli sayfası yok.',
            ]);
            return true;
        }

        panel_render('teacher', $map[$section]['view'], [
            'pageTitle' => $map[$section]['title'],
            'panelNav' => $section === 'dashboard' ? 'dashboard' : $section,
        ]);
        return true;
    }

    // Yönetim — yalnızca .env yolu, sitede hiçbir yerde geçmez
    if ($path === $admin) {
        panel_render_staff_login('admin');
        return true;
    }

    if ($path === $adminApp || str_starts_with($path, $adminApp . '/')) {
        auth_require('admin', admin_path());

        $sub = panel_decode_app_path(trim(substr($path, strlen($adminApp)), '/'));
        $parts = $sub === '' ? [] : explode('/', $sub);
        $section = $parts[0] ?? 'dashboard';
        if ($section === '') {
            $section = 'dashboard';
        }

        if (panel_render_support_ops($section, $parts, 'admin')) {
            return true;
        }

        $map = [
            'dashboard' => ['view' => 'dashboard', 'title' => 'Yönetim Paneli'],
            'ogretmenler' => ['view' => 'ogretmenler', 'title' => 'Öğretmenler'],
            'ogrenciler' => ['view' => 'ogrenciler', 'title' => 'Öğrenciler'],
            'temsilciler' => ['view' => 'temsilciler', 'title' => 'Müşteri Temsilcileri'],
            'kurslar' => ['view' => 'kurslar', 'title' => 'Kurslar'],
            'kuponlar' => ['view' => 'kuponlar', 'title' => 'Kuponlar'],
            'kategoriler' => ['view' => 'kategoriler', 'title' => 'Kategoriler'],
            'kesitler' => ['view' => 'kesitler', 'title' => 'Kesitler'],
            'canli-yayinlar' => ['view' => 'canli-yayinlar', 'title' => 'Canlı Yayınlar'],
            'referanslar' => ['view' => 'referanslar', 'title' => 'Referanslar'],
            'yorumlar' => ['view' => 'yorumlar', 'title' => 'Yorumlar'],
            'kayitlar' => ['view' => 'kayitlar', 'title' => 'Kayıtlar'],
            'muhasebe' => ['view' => 'muhasebe', 'title' => 'Muhasebe'],
            'sinavlar' => ['view' => 'sinavlar', 'title' => 'Sınavlar'],
            'odevler' => ['view' => 'odevler', 'title' => 'Ödevler'],
            'sertifikalar' => ['view' => 'sertifikalar', 'title' => 'Sertifikalar'],
            'imza' => ['view' => 'imza', 'title' => 'İmza'],
        ];

        // /panel/kurslar/yeni | /panel/kurslar/{id}
        if ($section === 'kurslar') {
            if (($parts[1] ?? '') === 'yeni') {
                panel_render('admin', 'kurs-form', [
                    'pageTitle' => 'Yeni Kurs',
                    'panelNav' => 'kurslar',
                    'courseId' => 0,
                ]);
                return true;
            }
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                panel_render('admin', 'kurs-detay', [
                    'pageTitle' => 'Kurs İnceleme',
                    'panelNav' => 'kurslar',
                    'courseId' => (int) $parts[1],
                ]);
                return true;
            }
        }

        // /panel/kesitler/yeni | /panel/kesitler/{id}
        if ($section === 'kesitler') {
            if (($parts[1] ?? '') === 'yeni') {
                panel_render('admin', 'kesit-form', [
                    'pageTitle' => 'Yeni Kesit',
                    'panelNav' => 'kesitler',
                    'kesitId' => 0,
                ]);
                return true;
            }
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                panel_render('admin', 'kesit-form', [
                    'pageTitle' => 'Kesit Düzenle',
                    'panelNav' => 'kesitler',
                    'kesitId' => (int) $parts[1],
                ]);
                return true;
            }
        }

        // /panel/canli-yayinlar/yeni | /panel/canli-yayinlar/{id}
        if ($section === 'canli-yayinlar') {
            if (($parts[1] ?? '') === 'yeni') {
                panel_render('admin', 'canli-yayin-form', [
                    'pageTitle' => 'Yeni Canlı Yayın',
                    'panelNav' => 'canli-yayinlar',
                    'streamId' => 0,
                ]);
                return true;
            }
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                panel_render('admin', 'canli-yayin-form', [
                    'pageTitle' => 'Canlı Yayın Düzenle',
                    'panelNav' => 'canli-yayinlar',
                    'streamId' => (int) $parts[1],
                ]);
                return true;
            }
        }

        // /panel/sinavlar/{id}
        if ($section === 'sinavlar' && isset($parts[1]) && ctype_digit($parts[1])) {
            panel_render('admin', 'sinav-detay', [
                'pageTitle' => 'Sınav Detayı',
                'panelNav' => 'sinavlar',
                'examId' => (int) $parts[1],
            ]);
            return true;
        }

        // /panel/ogrenciler/yeni | /panel/ogrenciler/{id} | /panel/ogrenciler/{id}/kurslar|odemeler
        if ($section === 'ogrenciler') {
            if (($parts[1] ?? '') === 'yeni') {
                panel_render('admin', 'ogrenci-form', [
                    'pageTitle' => 'Öğrenci Ekle',
                    'panelNav' => 'ogrenciler',
                    'studentId' => 0,
                ]);
                return true;
            }
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                $studentId = (int) $parts[1];
                $sub = (string) ($parts[2] ?? '');
                $GLOBALS['panelRole'] = 'admin';

                if ($sub === 'kurslar') {
                    $postResult = admin_handle_student_payments_post($studentId);
                    panel_render('admin', 'ogrenci-kurslar', [
                        'pageTitle' => 'Öğrenci Kursları',
                        'panelNav' => 'ogrenciler',
                        'studentId' => $studentId,
                        'pageFlash' => (string) ($postResult['flash'] ?? ''),
                        'pageFlashType' => (string) ($postResult['flashType'] ?? 'success'),
                    ]);
                    return true;
                }

                if ($sub === 'odemeler') {
                    $postResult = admin_handle_student_payments_post($studentId);
                    panel_render('admin', 'ogrenci-odemeler', [
                        'pageTitle' => 'Öğrenci Ödemeleri',
                        'panelNav' => 'ogrenciler',
                        'studentId' => $studentId,
                        'pageFlash' => (string) ($postResult['flash'] ?? ''),
                        'pageFlashType' => (string) ($postResult['flashType'] ?? 'success'),
                    ]);
                    return true;
                }

                $postResult = admin_handle_student_detail_post($studentId);
                panel_render('admin', 'ogrenci-detay', [
                    'pageTitle' => 'Öğrenci Detayı',
                    'panelNav' => 'ogrenciler',
                    'studentId' => $studentId,
                    'detailFlash' => (string) ($postResult['flash'] ?? ''),
                    'detailFlashType' => (string) ($postResult['flashType'] ?? 'success'),
                    'revealedPassword' => (string) ($postResult['revealedPassword'] ?? ''),
                ]);
                return true;
            }

            $listPost = admin_handle_students_list_post();
            panel_render('admin', 'ogrenciler', [
                'pageTitle' => 'Öğrenciler',
                'panelNav' => 'ogrenciler',
                'pageFlash' => (string) ($listPost['flash'] ?? ''),
                'pageFlashType' => (string) ($listPost['flashType'] ?? 'success'),
            ]);
            return true;
        }

        // /panel/ogretmenler/yeni | /panel/ogretmenler/{id}
        if ($section === 'ogretmenler') {
            if (($parts[1] ?? '') === 'yeni') {
                panel_render('admin', 'ogretmen-form', [
                    'pageTitle' => 'Öğretmen Ekle',
                    'panelNav' => 'ogretmenler',
                    'teacherId' => 0,
                ]);
                return true;
            }
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                $teacherId = (int) $parts[1];
                $GLOBALS['panelRole'] = 'admin';
                $postResult = admin_handle_teacher_detail_post($teacherId);
                panel_render('admin', 'ogretmen-detay', [
                    'pageTitle' => 'Öğretmen Detayı',
                    'panelNav' => 'ogretmenler',
                    'teacherId' => $teacherId,
                    'detailFlash' => (string) ($postResult['flash'] ?? ''),
                    'detailFlashType' => (string) ($postResult['flashType'] ?? 'success'),
                    'revealedPassword' => (string) ($postResult['revealedPassword'] ?? ''),
                ]);
                return true;
            }

            $listPost = admin_handle_teachers_list_post();
            panel_render('admin', 'ogretmenler', [
                'pageTitle' => 'Öğretmenler',
                'panelNav' => 'ogretmenler',
                'pageFlash' => (string) ($listPost['flash'] ?? ''),
                'pageFlashType' => (string) ($listPost['flashType'] ?? 'success'),
            ]);
            return true;
        }

        // /panel/temsilciler/yeni | /panel/temsilciler/{id}
        if ($section === 'temsilciler') {
            if (($parts[1] ?? '') === 'yeni') {
                panel_render('admin', 'temsilci-form', [
                    'pageTitle' => 'Temsilci Ekle',
                    'panelNav' => 'temsilciler',
                    'agentId' => 0,
                ]);
                return true;
            }
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                $agentId = (int) $parts[1];
                $GLOBALS['panelRole'] = 'admin';
                $postResult = admin_handle_agent_detail_post($agentId);
                panel_render('admin', 'temsilci-detay', [
                    'pageTitle' => 'Temsilci Detayı',
                    'panelNav' => 'temsilciler',
                    'agentId' => $agentId,
                    'detailFlash' => (string) ($postResult['flash'] ?? ''),
                    'detailFlashType' => (string) ($postResult['flashType'] ?? 'success'),
                    'revealedPassword' => (string) ($postResult['revealedPassword'] ?? ''),
                ]);
                return true;
            }

            $listPost = admin_handle_agents_list_post();
            panel_render('admin', 'temsilciler', [
                'pageTitle' => 'Müşteri Temsilcileri',
                'panelNav' => 'temsilciler',
                'pageFlash' => (string) ($listPost['flash'] ?? ''),
                'pageFlashType' => (string) ($listPost['flashType'] ?? 'success'),
            ]);
            return true;
        }

        // /panel/odevler/{id}[/dosya/{submissionId}]
        if ($section === 'odevler' && isset($parts[1]) && ctype_digit($parts[1])) {
            $assignmentId = (int) $parts[1];
            if (($parts[2] ?? '') === 'dosya' && isset($parts[3]) && ctype_digit($parts[3])) {
                $res = admin_stream_submission_file($assignmentId, (int) $parts[3]);
                if (!$res['ok']) {
                    http_response_code(404);
                    echo e($res['error'] ?? 'Dosya bulunamadı.');
                    exit;
                }
                return true;
            }

            panel_render('admin', 'odev-detay', [
                'pageTitle' => 'Ödev Detayı',
                'panelNav' => 'odevler',
                'assignmentId' => $assignmentId,
            ]);
            return true;
        }

        // /panel/sertifikalar/{code}
        if ($section === 'sertifikalar' && isset($parts[1]) && $parts[1] !== '') {
            $cert = certificate_by_code(rawurldecode($parts[1]));
            if ($cert === null) {
                http_response_code(404);
                echo 'Sertifika bulunamadı.';
                exit;
            }
            certificate_serve_html($cert, isset($_GET['indir']));
            return true;
        }

        if ($section === 'muhasebe') {
            $GLOBALS['panelRole'] = 'admin';
            if (($parts[1] ?? '') === 'proforma' && isset($parts[2]) && ctype_digit((string) $parts[2])) {
                proforma_serve((int) $parts[2], isset($_GET['indir']));
                return true;
            }
            $postResult = admin_handle_accounting_post();
            panel_render('admin', 'muhasebe', [
                'pageTitle' => 'Muhasebe',
                'panelNav' => 'muhasebe',
                'pageFlash' => (string) ($postResult['flash'] ?? ''),
                'pageFlashType' => (string) ($postResult['flashType'] ?? 'success'),
            ]);
            return true;
        }

        if (!isset($map[$section])) {
            http_response_code(404);
            panel_render('admin', 'dashboard', [
                'pageTitle' => 'Sayfa bulunamadı',
                'panelNav' => 'dashboard',
                'panelFlash' => 'Aradığınız yönetim sayfası yok.',
            ]);
            return true;
        }

        panel_render('admin', $map[$section]['view'], [
            'pageTitle' => $map[$section]['title'],
            'panelNav' => $section === 'dashboard' ? 'dashboard' : $section,
        ]);
        return true;
    }

    // Müşteri hizmetleri — sitede link yok; .env SUPPORT_PATH
    if ($path === $support) {
        panel_render_staff_login('support');
        return true;
    }

    if ($path === $supportApp || str_starts_with($path, $supportApp . '/')) {
        auth_require('support', support_path());

        $sub = panel_decode_app_path(trim(substr($path, strlen($supportApp)), '/'));
        $parts = $sub === '' ? [] : explode('/', $sub);
        $section = $parts[0] ?? 'dashboard';
        if ($section === '') {
            $section = 'dashboard';
        }

        if (panel_render_support_ops($section, $parts, 'support')) {
            return true;
        }

        $map = [
            'dashboard' => ['view' => 'dashboard', 'title' => 'Müşteri Hizmetleri'],
            'ogrenciler' => ['view' => 'ogrenciler', 'title' => 'Öğrenciler'],
            'ogretmenler' => ['view' => 'ogretmenler', 'title' => 'Öğretmenler'],
            'temsilciler' => ['view' => 'temsilciler', 'title' => 'Müşteri temsilcileri'],
        ];

        if (!isset($map[$section])) {
            http_response_code(404);
            panel_render('support', 'dashboard', [
                'pageTitle' => 'Sayfa bulunamadı',
                'panelNav' => 'dashboard',
                'panelFlash' => 'Aradığınız destek sayfası yok.',
            ]);
            return true;
        }

        panel_render('support', $map[$section]['view'], [
            'pageTitle' => $map[$section]['title'],
            'panelNav' => $section === 'dashboard' ? 'dashboard' : $section,
        ]);
        return true;
    }

    return false;
}

/**
 * Randevu / müsaitlik / mesaj ekranlarını admin ve destek panellerinde aynı görünümle açar.
 */
function panel_render_support_ops(string $section, array $parts, string $role): bool
{
    $GLOBALS['panelRole'] = $role;

    if ($section === 'randevular' && isset($parts[1]) && $parts[1] !== '') {
        panel_render($role, 'randevu-detay', [
            'pageTitle' => 'Randevu Detayı',
            'panelNav' => 'randevular',
            'appointmentId' => rawurldecode($parts[1]),
            'viewRole' => 'support',
        ]);
        return true;
    }

    if ($section === 'mesajlar' && isset($parts[1]) && ctype_digit($parts[1])) {
        $chatPost = support_chat_handle_incoming_post();
        $chatWithId = (int) $parts[1];
        if (($chatPost['chatWithId'] ?? null) !== null) {
            $chatWithId = (int) $chatPost['chatWithId'];
        }
        $viewRole = $role === 'admin' ? 'admin' : 'support';
        panel_render($role, 'mesajlar', [
            'pageTitle' => 'Sohbet',
            'panelNav' => 'mesajlar',
            'chatWithId' => $chatWithId,
            'chatFlash' => (string) ($chatPost['flash'] ?? ''),
            'chatFlashType' => (string) ($chatPost['flashType'] ?? 'success'),
            'viewRole' => $viewRole,
        ]);
        return true;
    }

    if ($section === 'canli-gorusme') {
        $sessionId = isset($parts[1]) && ctype_digit($parts[1]) ? (int) $parts[1] : 0;
        panel_render($role, 'canli-gorusme', [
            'pageTitle' => 'Müşteri İle Canlı Görüşme',
            'panelNav' => 'canli-gorusme',
            'guestSessionId' => $sessionId,
            'viewRole' => 'support',
        ]);
        return true;
    }

    $map = [
        'randevular' => ['view' => 'randevular', 'title' => 'Randevular'],
        'musaitlik' => ['view' => 'musaitlik', 'title' => 'Müsaitlik Takvimi'],
        'mesajlar' => ['view' => 'mesajlar', 'title' => 'Mesajlar'],
        'canli-gorusme' => ['view' => 'canli-gorusme', 'title' => 'Müşteri İle Canlı Görüşme'],
    ];

    if (!isset($map[$section])) {
        return false;
    }

    $extra = [];
    $viewRole = 'support';
    if ($section === 'mesajlar') {
        $chatPost = support_chat_handle_incoming_post();
        $extra['chatFlash'] = (string) ($chatPost['flash'] ?? '');
        $extra['chatFlashType'] = (string) ($chatPost['flashType'] ?? 'success');
        if (($chatPost['chatWithId'] ?? null) !== null) {
            $extra['chatWithId'] = (int) $chatPost['chatWithId'];
        }
        if ($role === 'admin') {
            $viewRole = 'admin';
        }
    }

    panel_render($role, $map[$section]['view'], array_merge([
        'pageTitle' => $map[$section]['title'],
        'panelNav' => $section,
        'viewRole' => $viewRole,
    ], $extra));

    return true;
}

function panel_render_student_auth(string $mode): void
{
    global $config, $pageTitle, $pageDescription, $currentPage;

    $error = '';
    $success = '';
    $token = '';
    $devResetLink = '';
    $pageTitle = match ($mode) {
        'register' => 'Kayıt Ol',
        'forgot' => 'Şifremi Unuttum',
        'reset' => 'Şifre Yenile',
        default => 'Giriş Yap',
    };
    $pageDescription = 'TimeToLearn öğrenci hesabı';
    $currentPage = match ($mode) {
        'register' => 'kayit',
        'forgot' => 'sifremi-unuttum',
        'reset' => 'sifre-yenile',
        default => 'giris',
    };

    if (auth_is('student') && !in_array($mode, ['forgot', 'reset'], true)) {
        header('Location: ' . student_panel_url());
        exit;
    }

    if ($mode === 'reset') {
        $token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
            $error = 'Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.';
        } elseif ($mode === 'login') {
            $result = auth_attempt((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''), 'student');
            if ($result['ok']) {
                header('Location: ' . student_panel_url());
                exit;
            }
            $error = $result['error'] ?? 'Giriş başarısız.';
        } elseif ($mode === 'register') {
            $result = auth_register_student(
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['email'] ?? ''),
                (string) ($_POST['password'] ?? '')
            );
            if ($result['ok']) {
                header('Location: ' . student_panel_url());
                exit;
            }
            $error = $result['error'] ?? 'Kayıt başarısız.';
        } elseif ($mode === 'forgot') {
            $result = auth_request_password_reset((string) ($_POST['email'] ?? ''));
            if ($result['ok']) {
                $success = (string) ($result['message'] ?? 'E-posta gönderildi.');
                $devResetLink = (string) ($result['dev_link'] ?? '');
            } else {
                $error = $result['error'] ?? 'İşlem başarısız.';
            }
        } elseif ($mode === 'reset') {
            $token = trim((string) ($_POST['token'] ?? ''));
            $pw = (string) ($_POST['password'] ?? '');
            $pw2 = (string) ($_POST['password_confirm'] ?? '');
            if ($pw !== $pw2) {
                $error = 'Şifreler eşleşmiyor.';
            } else {
                $result = auth_reset_password_with_token($token, $pw);
                if ($result['ok']) {
                    header('Location: ' . login_url() . (str_contains(login_url(), '?') ? '&' : '?') . 'reset=1');
                    exit;
                }
                $error = $result['error'] ?? 'Şifre güncellenemedi.';
            }
        }
    }

    if ($mode === 'login' && isset($_GET['reset']) && (string) $_GET['reset'] === '1') {
        $success = 'Şifren güncellendi. Yeni şifrenle giriş yapabilirsin.';
    }

    $authMode = match ($mode) {
        'register' => 'register',
        'forgot', 'reset' => 'login',
        default => 'login',
    };

    $pageFile = match ($mode) {
        'register' => 'auth-register.php',
        'forgot' => 'auth-forgot.php',
        'reset' => 'auth-reset.php',
        default => 'auth-login.php',
    };

    ob_start();
    include PAGES_PATH . '/' . $pageFile;
    $pageContent = ob_get_clean();

    include INCLUDES_PATH . '/auth-layout-start.php';
    echo $pageContent;
    include INCLUDES_PATH . '/auth-layout-end.php';
}

function panel_render_staff_login(string $role): void
{
    global $config;

    $panelHome = match ($role) {
        'admin' => admin_panel_url('panel'),
        'support' => support_panel_url('panel'),
        default => teacher_panel_url('panel'),
    };
    $title = match ($role) {
        'admin' => 'Yönetim Girişi',
        'support' => 'Müşteri Hizmetleri Girişi',
        default => 'Eğitmen Girişi',
    };

    if (auth_is($role)) {
        header('Location: ' . $panelHome);
        exit;
    }

    $error = '';

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
            $error = 'Oturum doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.';
        } else {
            $result = auth_attempt((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''), $role);
            if ($result['ok']) {
                header('Location: ' . $panelHome);
                exit;
            }
            $error = $result['error'] ?? 'Giriş başarısız.';
        }
    }

    $pageTitle = $title;
    $pageDescription = match ($role) {
        'admin' => 'TimeToLearn yönetim girişi',
        'support' => 'TimeToLearn müşteri hizmetleri girişi',
        default => 'TimeToLearn eğitmen girişi',
    };
    $authMode = $role;

    ob_start();
    include ROOT_PATH . '/panels/' . $role . '/login.php';
    $pageContent = ob_get_clean();

    include INCLUDES_PATH . '/auth-layout-start.php';
    echo $pageContent;
    include INCLUDES_PATH . '/auth-layout-end.php';
}

function panel_render(string $role, string $view, array $data = []): void
{
    global $config;

    auth_set_context($role);
    $user = auth_user($role);
    $viewRole = isset($data['viewRole']) ? (string) $data['viewRole'] : null;
    $pageTitle = isset($data['pageTitle']) ? (string) $data['pageTitle'] : 'Panel';
    $panelNav = isset($data['panelNav']) ? (string) $data['panelNav'] : $view;
    $panelFlash = isset($data['panelFlash']) ? (string) $data['panelFlash'] : '';

    extract($data, EXTR_SKIP);

    $pageTitle = $pageTitle !== '' ? $pageTitle : 'Panel';
    $panelRole = $role;
    $panelNav = $panelNav !== '' ? $panelNav : $view;
    $GLOBALS['panelRole'] = $panelRole;

    $viewDir = ($viewRole !== null && $viewRole !== '') ? $viewRole : $role;
    $viewFile = ROOT_PATH . '/panels/' . $viewDir . '/' . $view . '.php';

    // Admin mesajlar yoksa destek görünümüne düş
    if (!is_readable($viewFile) && $viewDir === 'admin' && $view === 'mesajlar') {
        $viewDir = 'support';
        $viewFile = ROOT_PATH . '/panels/support/mesajlar.php';
    }

    if (!is_readable($viewFile)) {
        http_response_code(404);
        echo 'Panel görünümü bulunamadı.';
        exit;
    }

    ob_start();
    include INCLUDES_PATH . '/panel-shell-start.php';
    include $viewFile;
    include INCLUDES_PATH . '/panel-shell-end.php';
    echo ob_get_clean();
}

/**
 * Panel kabuğu HTML’si buffer’dayken güvenli yönlendirme (PRG).
 */
function panel_redirect(string $url, int $code = 303): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $url, true, $code);
    exit;
}

function panel_set_flash(string $message, string $type = 'success'): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $_SESSION['panel_flash'] = [
        'flash' => $message,
        'flashType' => $type === 'error' ? 'error' : 'success',
    ];
}

/**
 * @return array{flash:string,flashType:string}|null
 */
function panel_consume_flash(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return null;
    }
    $flash = $_SESSION['panel_flash'] ?? null;
    unset($_SESSION['panel_flash']);
    if (!is_array($flash) || trim((string) ($flash['flash'] ?? '')) === '') {
        return null;
    }

    return [
        'flash' => (string) $flash['flash'],
        'flashType' => (($flash['flashType'] ?? '') === 'error') ? 'error' : 'success',
    ];
}
