<?php

declare(strict_types=1);

/**
 * Muhasebe proforma fatura / ödeme belgesi (HTML görüntüleme + PDF indirme).
 */

/**
 * @return array<string,mixed>|null
 */
function proforma_entry_by_id(int $entryId): ?array
{
    if ($entryId < 1 || !db_available()) {
        return null;
    }

    try {
        $stmt = db()->prepare(
            'SELECT a.*,
                    u.name AS party_name, u.role AS party_role, u.email AS party_email, u.phone AS party_phone,
                    c.title AS course_title
             FROM accounting_entries a
             LEFT JOIN users u ON u.id = a.party_user_id
             LEFT JOIN courses c ON c.id = a.course_id
             WHERE a.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $entryId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    } catch (Throwable $e) {
        error_log('proforma_entry_by_id: ' . $e->getMessage());

        return null;
    }
}

function proforma_doc_no(array $entry): string
{
    $id = (int) ($entry['id'] ?? 0);
    $year = !empty($entry['entry_date'])
        ? date('Y', strtotime((string) $entry['entry_date']))
        : date('Y');

    return sprintf('PF-%s-%05d', $year, $id);
}

/**
 * @return array{kind:string,title:string,party_label:string,direction:string}
 */
function proforma_meta(array $entry): array
{
    $category = (string) ($entry['category'] ?? '');

    return match ($category) {
        'student_fee' => [
            'kind' => 'invoice',
            'title' => 'PROFORMA FATURA',
            'party_label' => 'Alıcı / Öğrenci',
            'direction' => 'income',
        ],
        'teacher_payout' => [
            'kind' => 'payout',
            'title' => 'PROFORMA ÖDEME BELGESİ',
            'party_label' => 'Alacaklı / Öğretmen',
            'direction' => 'expense',
        ],
        'support_payout' => [
            'kind' => 'payout',
            'title' => 'PROFORMA ÖDEME BELGESİ',
            'party_label' => 'Alacaklı / Temsilci',
            'direction' => 'expense',
        ],
        'other_expense' => [
            'kind' => 'expense',
            'title' => 'PROFORMA GİDER BELGESİ',
            'party_label' => 'Tedarikçi / Taraf',
            'direction' => 'expense',
        ],
        default => [
            'kind' => 'document',
            'title' => 'PROFORMA BELGE',
            'party_label' => 'Taraf',
            'direction' => ((string) ($entry['entry_type'] ?? '') === 'income') ? 'income' : 'expense',
        ],
    };
}

function proforma_brand_file(string $which = 'primary'): string
{
    $rel = match ($which) {
        'mark' => 'images/brand/mark/ikon.png',
        default => 'images/brand/primary/timetolearn.png',
    };
    $path = PUBLIC_PATH . '/assets/' . $rel;

    return is_readable($path) ? $path : '';
}

function proforma_brand_data_uri(string $which = 'primary'): string
{
    $path = proforma_brand_file($which);
    if ($path === '') {
        return '';
    }
    $bin = @file_get_contents($path);
    if ($bin === false || $bin === '') {
        return '';
    }
    $mime = str_ends_with(strtolower($path), '.png') ? 'image/png' : 'image/jpeg';

    return 'data:' . $mime . ';base64,' . base64_encode($bin);
}

/**
 * @param array<string,mixed> $entry
 */
function proforma_build_html(array $entry, bool $forPdf = false): string
{
    global $config;

    $meta = proforma_meta($entry);
    $company = is_array($config['company'] ?? null) ? $config['company'] : [];
    $bank = is_array($config['bank'] ?? null) ? $config['bank'] : [];
    $contact = is_array($config['contact'] ?? null) ? $config['contact'] : [];

    $brand = (string) ($config['name'] ?? 'TimeToLearn');
    $docNo = proforma_doc_no($entry);
    $date = !empty($entry['entry_date'])
        ? date('d.m.Y', strtotime((string) $entry['entry_date']))
        : date('d.m.Y');
    $amount = (int) ($entry['amount'] ?? 0);
    $amountLabel = format_price_try($amount);
    $title = trim((string) ($entry['title'] ?? ''));
    if ($title === '') {
        $title = admin_accounting_category_labels()[(string) ($entry['category'] ?? '')] ?? 'Hizmet';
    }
    $course = trim((string) ($entry['course_title'] ?? ''));
    $partyName = trim((string) ($entry['party_name'] ?? ''));
    $partyEmail = trim((string) ($entry['party_email'] ?? ''));
    $partyPhone = trim((string) ($entry['party_phone'] ?? ''));
    $method = (string) ($entry['method'] ?? '');
    $methodLabel = admin_accounting_method_labels()[$method] ?? ($method !== '' ? $method : '—');
    $status = (string) ($entry['status'] ?? '');
    $statusLabel = admin_accounting_status_labels()[$status] ?? $status;
    $note = trim((string) ($entry['note'] ?? ''));
    $reference = trim((string) ($entry['reference'] ?? ''));
    $categoryLabel = admin_accounting_category_labels()[(string) ($entry['category'] ?? '')] ?? 'Kayıt';

    $logoUri = proforma_brand_data_uri('primary');

    $invoiceTitle = trim((string) ($company['invoice_title'] ?? ''));
    if ($invoiceTitle === '') {
        $baseTitle = trim((string) ($company['brand_title'] ?? $brand));
        $invoiceTitle = $baseTitle !== '' ? $baseTitle . ' Yazılım Hizmetleri' : $brand;
    }

    $companyLines = array_values(array_filter([
        $invoiceTitle,
        (string) ($company['address'] ?? ''),
        !empty($company['tax_no']) ? 'VKN: ' . $company['tax_no'] : '',
        (string) ($company['phone'] ?? ($contact['phone'] ?? '')),
    ], static fn(string $line): bool => trim($line) !== ''));

    $partyLines = array_values(array_filter([
        $partyName !== '' ? $partyName : 'Belirtilmedi',
        $partyEmail,
        $partyPhone,
        $course !== '' ? 'Kurs: ' . $course : '',
    ], static fn(string $line): bool => trim($line) !== ''));

    $desc = $title;
    if ($course !== '' && stripos($title, $course) === false) {
        $desc .= ' · ' . $course;
    }

    $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $logoHtml = $logoUri !== ''
        ? '<img class="pf-logo" src="' . $e($logoUri) . '" alt="' . $e($brand) . '">'
        : '<strong class="pf-brand-text">' . $e($brand) . '</strong>';

    $bankBlock = '';
    if ($meta['direction'] === 'income') {
        $bankBits = array_filter([
            (string) ($bank['bank_name'] ?? ''),
            (string) ($bank['account_name'] ?? ''),
            !empty($bank['iban']) ? 'IBAN: ' . $bank['iban'] : '',
            (string) ($bank['branch'] ?? ''),
        ]);
        if ($bankBits !== []) {
            $bankBlock = '<div class="pf-box"><h4>Ödeme bilgileri</h4><p>'
                . implode('<br>', array_map($e, $bankBits))
                . '</p></div>';
        }
    }

    $shellOpen = $forPdf ? '' : '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'
        . $e($meta['title'] . ' · ' . $docNo) . '</title>';
    $shellCloseHead = $forPdf ? '' : '</head><body class="pf-body">';
    $shellClose = $forPdf ? '' : '</body></html>';

    $css = <<<'CSS'
.pf-wrap{font-family:DejaVu Sans,Helvetica,Arial,sans-serif;color:#0f172a;font-size:12px;line-height:1.45;max-width:760px;margin:0 auto;padding:24px;background:#fff}
.pf-body{margin:0;background:#eef2f7;padding:18px 12px}
.pf-top{width:100%;border-collapse:collapse;margin:0 0 18px;padding-bottom:0}
.pf-top td{vertical-align:top;padding:0 0 14px;border-bottom:2px solid #0f172a}
.pf-brand img{vertical-align:middle}
.pf-logo{height:40px;width:auto;max-width:200px}
.pf-brand-text{font-size:18px;letter-spacing:-.02em}
.pf-doc{text-align:right}
.pf-doc h1{margin:0 0 6px;font-size:16px;letter-spacing:.04em}
.pf-doc p{margin:0;color:#475569;font-size:11px}
.pf-grid{width:100%;border-collapse:separate;border-spacing:10px 0;margin:0 0 14px}
.pf-col{width:50%;vertical-align:top;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:11px 12px}
.pf-col h3{margin:0 0 7px;font-size:10px;text-transform:uppercase;letter-spacing:.04em;color:#64748b}
.pf-col p{margin:0}
.pf-meta{width:100%;border-collapse:collapse;margin:0 0 14px}
.pf-meta td{padding:6px 0;border-bottom:1px solid #eef2f7;font-size:11px}
.pf-meta td:first-child{color:#64748b;width:34%}
.pf-meta td:last-child{font-weight:700;text-align:right}
.pf-table{width:100%;border-collapse:collapse;margin:0 0 14px}
.pf-table th,.pf-table td{padding:9px 11px;border:1px solid #e2e8f0;text-align:left}
.pf-table th{background:#0f172a;color:#fff;font-size:10px;text-transform:uppercase;letter-spacing:.03em}
.pf-table .num{text-align:right;white-space:nowrap}
.pf-total{margin:0 0 16px;text-align:right}
.pf-total strong{display:inline-block;min-width:11rem;padding:9px 12px;border-radius:8px;background:#ecfdf5;border:1px solid #a7f3d0;font-size:14px}
.pf-box{margin:0 0 12px;padding:11px 12px;border:1px dashed #cbd5e1;border-radius:8px;background:#fafafa}
.pf-box h4{margin:0 0 5px;font-size:10px;text-transform:uppercase;letter-spacing:.04em;color:#64748b}
.pf-box p{margin:0;font-size:11px;color:#334155}
.pf-foot{margin-top:18px;padding-top:10px;border-top:1px solid #e2e8f0;font-size:10px;color:#64748b}
.pf-stamp{display:inline-block;margin-top:7px;padding:3px 9px;border-radius:999px;font-size:9px;font-weight:700;letter-spacing:.03em;text-transform:uppercase}
.pf-stamp.is-ok{background:#ecfdf5;color:#047857;border:1px solid #a7f3d0}
.pf-stamp.is-warn{background:#fffbeb;color:#b45309;border:1px solid #fde68a}
.pf-stamp.is-cancel{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
CSS;

    $stampClass = match ($status) {
        'completed' => 'is-ok',
        'pending' => 'is-warn',
        default => 'is-cancel',
    };

    $companyHtml = implode('<br>', array_map($e, $companyLines));
    $partyHtml = implode('<br>', array_map($e, $partyLines));

    $html = ($forPdf ? '' : $shellOpen . '<style>' . $css . '</style>' . $shellCloseHead)
        . ($forPdf ? '<style>' . $css . '</style>' : '')
        . '<div class="pf-wrap">'
        . '<table class="pf-top"><tr>'
        . '<td class="pf-brand">' . $logoHtml . '</td>'
        . '<td class="pf-doc">'
        . '<h1>' . $e($meta['title']) . '</h1>'
        . '<p>No: ' . $e($docNo) . '<br>Tarih: ' . $e($date) . '</p>'
        . '<span class="pf-stamp ' . $e($stampClass) . '">' . $e($statusLabel) . '</span>'
        . '</td></tr></table>'
        . '<table class="pf-grid"><tr>'
        . '<td class="pf-col"><h3>Düzenleyen</h3><p>' . $companyHtml . '</p></td>'
        . '<td class="pf-col"><h3>' . $e($meta['party_label']) . '</h3><p>' . $partyHtml . '</p></td>'
        . '</tr></table>'
        . '<table class="pf-meta"><tbody>'
        . '<tr><td>Belge türü</td><td>' . $e($categoryLabel) . '</td></tr>'
        . '<tr><td>Ödeme yöntemi</td><td>' . $e($methodLabel) . '</td></tr>'
        . ($reference !== '' ? '<tr><td>Referans</td><td>' . $e($reference) . '</td></tr>' : '')
        . '</tbody></table>'
        . '<table class="pf-table"><thead><tr>'
        . '<th>#</th><th>Açıklama</th><th class="num">Tutar</th>'
        . '</tr></thead><tbody><tr>'
        . '<td>1</td><td>' . $e($desc) . '</td><td class="num">' . $e($amountLabel) . '</td>'
        . '</tr></tbody></table>'
        . '<div class="pf-total"><strong>Toplam: ' . $e($amountLabel) . '</strong></div>'
        . $bankBlock
        . ($note !== '' ? '<div class="pf-box"><h4>Not</h4><p>' . $e($note) . '</p></div>' : '')
        . '<div class="pf-foot">Bu belge proformadır; resmi fatura yerine geçmez. '
        . $e($brand) . ' · ' . $e($docNo)
        . '</div></div>'
        . $shellClose;

    return $html;
}

/**
 * @param array<string,mixed> $entry
 */
function proforma_build_pdf(array $entry): ?string
{
    if (!class_exists(\Mpdf\Mpdf::class)) {
        return null;
    }

    try {
        $tmpDir = ROOT_PATH . '/storage/mpdf';
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 12,
            'margin_bottom' => 14,
            'tempDir' => $tmpDir,
        ]);
        $mpdf->SetTitle(proforma_meta($entry)['title'] . ' · ' . proforma_doc_no($entry));
        $mpdf->SetAuthor((string) (($GLOBALS['config']['name'] ?? 'TimeToLearn')));
        $mpdf->WriteHTML(proforma_build_html($entry, true));

        return $mpdf->Output('', 'S');
    } catch (Throwable $e) {
        error_log('proforma_build_pdf: ' . $e->getMessage());

        return null;
    }
}

function proforma_serve(int $entryId, bool $download = false): void
{
    $entry = proforma_entry_by_id($entryId);
    if ($entry === null) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Proforma bulunamadı.';
        exit;
    }

    $docNo = proforma_doc_no($entry);
    $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $docNo) ?: 'proforma';

    if ($download) {
        $pdf = proforma_build_pdf($entry);
        if ($pdf === null || $pdf === '') {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'PDF oluşturulamadı.';
            exit;
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $safeName . '.pdf"');
        header('Content-Length: ' . (string) strlen($pdf));
        header('Cache-Control: private, max-age=0, must-revalidate');
        echo $pdf;
        exit;
    }

    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: private, max-age=0, must-revalidate');
    echo proforma_build_html($entry, false);
    exit;
}

function proforma_url(int $entryId, bool $download = false): string
{
    $path = 'panel/muhasebe/proforma/' . $entryId;
    if ($download) {
        $path .= '?indir=1';
    }

    return admin_panel_url($path);
}
