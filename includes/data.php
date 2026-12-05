<?php
require_once __DIR__ . '/db.php';

/** Certifications, shaped like the old CERTS JS array (bundles include subCerts). */
function get_certifications_for_site(): array {
    $pdo = db();
    $certs = $pdo->query('SELECT * FROM certifications ORDER BY sort_order ASC, id ASC')->fetchAll();
    $itemsStmt = $pdo->prepare('SELECT * FROM cert_items WHERE certification_id = ? ORDER BY sort_order ASC, id ASC');

    $out = [];
    foreach ($certs as $c) {
        $row = [
            'title'   => $c['title'],
            'issuer'  => $c['issuer'],
            'year'    => $c['year'],
            'certImage' => $c['cert_image'],
            'certPdf'   => $c['cert_pdf'],
            'highlight' => (bool)$c['highlight'],
        ];
        if ($c['courses_label']) $row['courses'] = $c['courses_label'];

        if ($c['is_bundle']) {
            $itemsStmt->execute([$c['id']]);
            $subCerts = [];
            foreach ($itemsStmt->fetchAll() as $it) {
                $subCerts[] = [
                    'title'     => $it['title'],
                    'issuer'    => $it['issuer'],
                    'year'      => $it['year'],
                    'certImage' => $it['cert_image'],
                    'certPdf'   => $it['cert_pdf'],
                ];
            }
            $row['subCerts'] = $subCerts;
        }
        $out[] = $row;
    }
    return $out;
}

/** Education, shaped like the old EDUCATION JS array. */
function get_education_for_site(): array {
    $rows = db()->query('SELECT * FROM education ORDER BY sort_order ASC, id ASC')->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'yr'          => $r['yr'],
            'title'       => $r['title'],
            'inst'        => $r['institution'],
            'letterImage' => $r['letter_image'],
            'letterPdf'   => $r['letter_pdf'],
        ];
    }
    return $out;
}

/** Experience / service record, shaped like the old EXPERIENCES JS array. */
function get_experience_for_site(): array {
    $rows = db()->query('SELECT * FROM experience ORDER BY sort_order ASC, id ASC')->fetchAll();
    $out = [];
    $sl = 1;
    foreach ($rows as $r) {
        $out[] = [
            'sl'          => $sl++,
            'title'       => $r['title'],
            'org'         => $r['org'],
            'orgShort'    => $r['org_short'],
            'period'      => $r['period'],
            'status'      => $r['status'],
            'bullets'     => lines_to_array($r['bullets']),
            'letterImage' => $r['letter_image'],
            'letterPdf'   => $r['letter_pdf'],
            'letterBody'  => $r['letter_body'],
        ];
    }
    return $out;
}

/** Special Achievement slider panels. */
function get_achievement_slides(): array {
    $rows = db()->query('SELECT * FROM achievement_slides ORDER BY sort_order ASC, id ASC')->fetchAll();
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'id'            => (int)$r['id'],
            'eyebrow'       => $r['eyebrow'],
            'title'         => $r['title'],
            'subHeading'    => $r['sub_heading'],
            'bodyHtml'      => $r['body_html'],
            'medalSvg'      => $r['medal_svg'],
            'tags'          => $r['tags'] ? array_map('trim', explode(',', $r['tags'])) : [],
            'buttonText'    => $r['button_text'],
            'buttonType'    => $r['button_type'],
            'buttonUrl'     => $r['button_url'],
            'certImage'     => $r['cert_image'],
            'certPdf'       => $r['cert_pdf'],
            'secondaryText' => $r['secondary_text'],
            'secondaryUrl'  => $r['secondary_url'],
        ];
    }
    return $out;
}

/** Key Achievements & Highlights gazette list. */
function get_notices(): array {
    $rows = db()->query('SELECT body FROM notices ORDER BY sort_order ASC, id ASC')->fetchAll();
    return array_map(fn($r) => $r['body'], $rows);
}

/** Hero "about strip" stat tiles. */
function get_hero_stats(): array {
    $rows = db()->query('SELECT num, label FROM hero_stats ORDER BY sort_order ASC, id ASC')->fetchAll();
    return $rows;
}

/** Latest Posts / Updates, most recent first. */
function get_posts(int $limit = 6): array {
    $stmt = db()->prepare('SELECT * FROM posts ORDER BY published_at DESC, sort_order ASC, id DESC LIMIT ?');
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
