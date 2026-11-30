<?php

$examId = (int) ($examId ?? 0);
$exam = admin_exam_by_id($examId);
$flash = '';
$flashType = 'success';
$editQuestionId = isset($_GET['q']) ? (int) $_GET['q'] : 0;

if ($exam === null) {
    ?>
    <div class="panel-card sp-empty">
        <h3>Sınav bulunamadı</h3>
        <p><a href="<?= e(admin_panel_url('panel/sinavlar')) ?>">Sınav listesine dön</a></p>
    </div>
    <?php
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_validate($_POST['_csrf'] ?? null)) {
        $flash = 'Oturum doğrulaması başarısız.';
        $flashType = 'error';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'update_exam') {
            $res = admin_update_exam($examId, $_POST);
            $flash = $res['ok'] ? 'Sınav ayarları kaydedildi.' : ($res['error'] ?? 'Kaydedilemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
        } elseif ($action === 'save_question') {
            $qid = (int) ($_POST['question_id'] ?? 0);
            $res = admin_save_exam_question($examId, $_POST, $qid > 0 ? $qid : null);
            $flash = $res['ok'] ? ($qid > 0 ? 'Soru güncellendi.' : 'Soru eklendi.') : ($res['error'] ?? 'Kaydedilemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            if ($res['ok']) {
                $editQuestionId = 0;
            } else {
                $editQuestionId = $qid;
            }
        } elseif ($action === 'delete_question') {
            $res = admin_delete_exam_question($examId, (int) ($_POST['question_id'] ?? 0));
            $flash = $res['ok'] ? 'Soru silindi.' : ($res['error'] ?? 'Silinemedi.');
            $flashType = $res['ok'] ? 'success' : 'error';
            $editQuestionId = 0;
        } else {
            $flash = 'Geçersiz işlem.';
            $flashType = 'error';
        }
        $exam = admin_exam_by_id($examId) ?? $exam;
    }
}

$questions = admin_exam_questions($examId);
$attempts = admin_exam_attempts($examId);
$editing = null;
foreach ($questions as $q) {
    if ((int) $q['id'] === $editQuestionId) {
        $editing = $q;
        break;
    }
}

$typeLabels = ['mcq' => 'Çoktan seçmeli', 'fill' => 'Boşluk doldurma', 'code' => 'Kod'];

$toLocal = static function (?string $dt): string {
    if ($dt === null || $dt === '' || $dt === '0000-00-00 00:00:00') {
        return '';
    }
    $ts = strtotime($dt);

    return $ts ? date('Y-m-d\TH:i', $ts) : '';
};
?>
<div class="sp-page-intro">
    <p>
        <a href="<?= e(admin_panel_url('panel/sinavlar')) ?>">← Sınavlar</a>
        · Öğretmen senaryosunu inceleyin ve gerekirse düzenleyin.
    </p>
</div>

<?php if ($flash !== ''): ?>
    <div class="alert alert-<?= e($flashType === 'error' ? 'error' : 'success') ?>" style="margin-bottom:1rem;"><?= e($flash) ?></div>
<?php endif; ?>

<section class="panel-card" style="margin-bottom:1.25rem;">
    <div class="sp-card-head">
        <h2 style="margin:0;"><?= e($exam['title']) ?></h2>
        <span class="sp-badge <?= ($exam['status'] ?? '') === 'open' ? 'is-ok' : 'is-muted' ?>"><?= e($exam['status']) ?></span>
    </div>
    <ul class="sp-detail-list" style="margin-top:0.85rem;">
        <li><span>Kurs</span><strong><?= e($exam['course_title']) ?></strong></li>
        <li><span>Eğitmen</span><strong><?= e($exam['instructor_name'] ?? '—') ?></strong></li>
        <li><span>E-posta</span><strong><?= e($exam['instructor_email'] ?? '—') ?></strong></li>
        <li><span>Soru</span><strong><?= count($questions) ?></strong></li>
        <li><span>Deneme</span><strong><?= count($attempts) ?></strong></li>
    </ul>
</section>

<section class="panel-card panel-form" style="margin-bottom:1.25rem;">
    <h2 class="sp-section-title" style="margin-top:0;">Sınav ayarları</h2>
    <p class="panel-muted" style="margin-top:-0.35rem;">Başlık, süre, geçme notu ve yayın penceresi (öğretmen + yönetim).</p>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="update_exam">
        <div class="form-group">
            <label for="ex-title">Başlık</label>
            <input id="ex-title" type="text" name="title" required value="<?= e($exam['title']) ?>">
        </div>
        <div class="form-group">
            <label for="ex-desc">Açıklama</label>
            <textarea id="ex-desc" name="description" rows="3"><?= e((string) ($exam['description'] ?? '')) ?></textarea>
        </div>
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="ex-duration">Süre (dk)</label>
                <input id="ex-duration" type="number" name="duration_minutes" min="1" max="600" value="<?= (int) $exam['duration_minutes'] ?>">
            </div>
            <div class="form-group">
                <label for="ex-pass">Geçme notu (%)</label>
                <input id="ex-pass" type="number" name="pass_score" min="0" max="100" value="<?= (int) $exam['pass_score'] ?>">
            </div>
            <div class="form-group">
                <label for="ex-status">Durum</label>
                <select id="ex-status" name="status" class="ap-select" style="width:100%;">
                    <?php foreach (['draft', 'open', 'closed'] as $st): ?>
                        <option value="<?= $st ?>" <?= ($exam['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="ex-starts">Başlangıç</label>
                <input id="ex-starts" type="datetime-local" name="starts_at" value="<?= e($toLocal($exam['starts_at'] ?? null)) ?>">
            </div>
            <div class="form-group">
                <label for="ex-ends">Bitiş</label>
                <input id="ex-ends" type="datetime-local" name="ends_at" value="<?= e($toLocal($exam['ends_at'] ?? null)) ?>">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Ayarları kaydet</button>
    </form>
</section>

<section class="sp-courses-block">
    <h2 class="sp-section-title">Sorular (öğretmen hazırlığı)</h2>
    <?php if (!$questions): ?>
        <div class="panel-card"><p class="panel-muted">Henüz soru yok.</p></div>
    <?php else: ?>
        <div class="sp-assign-list">
            <?php foreach ($questions as $q): ?>
                <?php
                $qid = (int) $q['id'];
                $qtype = (string) ($q['question_type'] ?? 'mcq');
                ?>
                <article class="panel-card sp-assign-card">
                    <div>
                        <div class="sp-card-head">
                            <h2 style="margin:0;font-size:1.05rem;">#<?= (int) $q['sort_order'] ?> · <?= e($typeLabels[$qtype] ?? $qtype) ?></h2>
                            <span class="sp-badge is-muted"><?= (int) $q['time_seconds'] ?> sn · <?= (int) $q['points'] ?> puan</span>
                        </div>
                        <p><?= e($q['question']) ?></p>
                        <?php if ($qtype === 'mcq'): ?>
                            <ul class="sp-detail-list">
                                <li><span>A</span><strong><?= e((string) $q['option_a']) ?><?= ($q['correct_option'] ?? '') === 'a' ? ' ✓' : '' ?></strong></li>
                                <li><span>B</span><strong><?= e((string) $q['option_b']) ?><?= ($q['correct_option'] ?? '') === 'b' ? ' ✓' : '' ?></strong></li>
                                <?php if (!empty($q['option_c'])): ?>
                                    <li><span>C</span><strong><?= e((string) $q['option_c']) ?><?= ($q['correct_option'] ?? '') === 'c' ? ' ✓' : '' ?></strong></li>
                                <?php endif; ?>
                                <?php if (!empty($q['option_d'])): ?>
                                    <li><span>D</span><strong><?= e((string) $q['option_d']) ?><?= ($q['correct_option'] ?? '') === 'd' ? ' ✓' : '' ?></strong></li>
                                <?php endif; ?>
                            </ul>
                        <?php else: ?>
                            <p class="panel-muted" style="font-size:0.85rem;">
                                <?php if (!empty($q['answer_key'])): ?>
                                    Anahtar: <code><?= e((string) $q['answer_key']) ?></code>
                                <?php else: ?>
                                    Anahtar yok (manuel inceleme)
                                <?php endif; ?>
                                <?php if (!empty($q['input_hint'])): ?>
                                    · İpucu: <?= e((string) $q['input_hint']) ?>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>
                        <div class="sp-course-actions" style="margin-top:0.75rem;">
                            <a class="btn btn-outline btn-sm" href="<?= e(admin_panel_url('panel/sinavlar/' . $examId . '?q=' . $qid) . '#question-form') ?>">Düzenle</a>
                            <form method="post" style="display:inline;">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="action" value="delete_question">
                                <input type="hidden" name="question_id" value="<?= $qid ?>">
                                <button type="submit" class="btn btn-outline btn-sm"
                                        data-confirm="Bu soru silinsin mi?"
                                        data-confirm-action="Sil">Sil</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section id="question-form" class="panel-card panel-form" style="margin:1.25rem 0;">
    <h2 class="sp-section-title" style="margin-top:0;">
        <?= $editing ? 'Soruyu düzenle' : 'Yeni soru ekle' ?>
    </h2>
    <form method="post">
        <?= auth_csrf_field() ?>
        <input type="hidden" name="action" value="save_question">
        <input type="hidden" name="question_id" value="<?= $editing ? (int) $editing['id'] : 0 ?>">
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="q-type">Tip</label>
                <select id="q-type" name="question_type" class="ap-select" style="width:100%;">
                    <?php foreach ($typeLabels as $k => $lab): ?>
                        <option value="<?= $k ?>" <?= (($editing['question_type'] ?? 'mcq') === $k) ? 'selected' : '' ?>><?= e($lab) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="q-time">Süre (sn)</label>
                <input id="q-time" type="number" name="time_seconds" min="15" max="3600" value="<?= (int) ($editing['time_seconds'] ?? 90) ?>">
            </div>
            <div class="form-group">
                <label for="q-points">Puan</label>
                <input id="q-points" type="number" name="points" min="1" max="100" value="<?= (int) ($editing['points'] ?? 10) ?>">
            </div>
            <div class="form-group">
                <label for="q-sort">Sıra</label>
                <input id="q-sort" type="number" name="sort_order" min="0" value="<?= (int) ($editing['sort_order'] ?? 0) ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="q-text">Soru</label>
            <textarea id="q-text" name="question" rows="3" required><?= e((string) ($editing['question'] ?? '')) ?></textarea>
        </div>
        <div class="ap-form-grid">
            <div class="form-group">
                <label for="q-a">Şık A</label>
                <input id="q-a" type="text" name="option_a" value="<?= e((string) ($editing['option_a'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="q-b">Şık B</label>
                <input id="q-b" type="text" name="option_b" value="<?= e((string) ($editing['option_b'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="q-c">Şık C</label>
                <input id="q-c" type="text" name="option_c" value="<?= e((string) ($editing['option_c'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="q-d">Şık D</label>
                <input id="q-d" type="text" name="option_d" value="<?= e((string) ($editing['option_d'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="q-correct">Doğru şık (mcq)</label>
                <select id="q-correct" name="correct_option" class="ap-select" style="width:100%;">
                    <option value="">—</option>
                    <?php foreach (['a', 'b', 'c', 'd'] as $opt): ?>
                        <option value="<?= $opt ?>" <?= (($editing['correct_option'] ?? '') === $opt) ? 'selected' : '' ?>><?= strtoupper($opt) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="q-key">Cevap anahtarı (fill/code)</label>
                <input id="q-key" type="text" name="answer_key" placeholder="h1|&lt;h1&gt;" value="<?= e((string) ($editing['answer_key'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label for="q-hint">İpucu</label>
                <input id="q-hint" type="text" name="input_hint" value="<?= e((string) ($editing['input_hint'] ?? '')) ?>">
            </div>
        </div>
        <div class="sp-course-actions">
            <button type="submit" class="btn btn-primary"><?= $editing ? 'Soruyu güncelle' : 'Soru ekle' ?></button>
            <?php if ($editing): ?>
                <a class="btn btn-outline" href="<?= e(admin_panel_url('panel/sinavlar/' . $examId) . '#question-form') ?>">Vazgeç</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="sp-courses-block">
    <h2 class="sp-section-title">Öğrenci denemeleri</h2>
    <div class="panel-card ap-table-wrap">
        <?php if (!$attempts): ?>
            <p class="panel-muted">Henüz deneme yok.</p>
        <?php else: ?>
            <table class="ap-table">
                <thead>
                    <tr>
                        <th>Öğrenci</th>
                        <th>Durum</th>
                        <th>Skor</th>
                        <th>İnceleme</th>
                        <th>Sonuç görünür</th>
                        <th>Başlangıç</th>
                        <th>Teslim</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attempts as $a): ?>
                        <tr>
                            <td>
                                <strong><?= e($a['student_name']) ?></strong>
                                <div class="panel-muted" style="font-size:0.8rem;"><?= e($a['student_email']) ?></div>
                            </td>
                            <td><span class="sp-badge"><?= e((string) ($a['status'] ?? '—')) ?></span></td>
                            <td>
                                <?php if ($a['score'] !== null && $a['score'] !== ''): ?>
                                    %<?= (int) $a['score'] ?>
                                    <?= !empty($a['passed']) ? '· geçti' : '· kaldı' ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                            <td><?= !empty($a['pending_review']) ? 'Bekliyor' : '—' ?></td>
                            <td><?= !empty($a['result_visible']) ? 'Evet' : 'Hayır' ?></td>
                            <td><?= !empty($a['started_at']) ? e(date('d.m.Y H:i', strtotime((string) $a['started_at']))) : '—' ?></td>
                            <td><?= !empty($a['submitted_at']) ? e(date('d.m.Y H:i', strtotime((string) $a['submitted_at']))) : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
