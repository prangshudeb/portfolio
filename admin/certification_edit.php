<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

$pdo = db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$cert = ['title' => '', 'issuer' => '', 'year' => '', 'courses_label' => '', 'is_bundle' => 0,
         'cert_image' => null, 'cert_pdf' => null, 'highlight' => 0, 'sort_order' => 0];
$items = [];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM certifications WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash_set('Certification not found.', 'error'); redirect('certifications.php'); }
    $cert = $found;
    $itStmt = $pdo->prepare('SELECT * FROM cert_items WHERE certification_id = ? ORDER BY sort_order ASC, id ASC');
    $itStmt->execute([$id]);
    $items = $itStmt->fetchAll();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $title = trim($_POST['title'] ?? '');
    $issuer = trim($_POST['issuer'] ?? '');
    $year = trim($_POST['year'] ?? '');
    $coursesLabel = trim($_POST['courses_label'] ?? '');
    $isBundle = !empty($_POST['is_bundle']) ? 1 : 0;
    $highlight = !empty($_POST['highlight']) ? 1 : 0;
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if ($title === '') $errors[] = 'Title is required.';
    if ($issuer === '') $errors[] = 'Issuer is required.';
    if ($year === '') $errors[] = 'Year is required.';

    // Sub-items (only relevant when is_bundle is checked)
    $itemTitles  = $_POST['item_title']  ?? [];
    $itemIssuers = $_POST['item_issuer'] ?? [];
    $itemYears   = $_POST['item_year']   ?? [];
    $itemIds     = $_POST['item_id']     ?? [];
    // Regular admins can create/update sub-items but never remove them —
    // ignore any removal flags from a non-superadmin regardless of what
    // was submitted (defense in depth; the UI also hides the button).
    $itemRemove  = is_superadmin() ? ($_POST['item_remove'] ?? []) : [];

    if (empty($errors)) {
        try {
            $certImage = handle_upload('cert_image', 'certs', IMAGE_EXTS);
            $certPdf   = handle_upload('cert_pdf', 'pdfs', PDF_EXTS);

            if ($id) {
                if ($certImage) { delete_uploaded_file($cert['cert_image']); }
                if ($certPdf) { delete_uploaded_file($cert['cert_pdf']); }
                $stmt = $pdo->prepare(
                    'UPDATE certifications SET title=?, issuer=?, year=?, courses_label=?, is_bundle=?,
                     cert_image=COALESCE(?, cert_image), cert_pdf=COALESCE(?, cert_pdf), highlight=?, sort_order=? WHERE id=?'
                );
                $stmt->execute([$title, $issuer, $year, $coursesLabel ?: null, $isBundle, $certImage, $certPdf, $highlight, $sortOrder, $id]);
                $certId = $id;
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO certifications (title, issuer, year, courses_label, is_bundle, cert_image, cert_pdf, highlight, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$title, $issuer, $year, $coursesLabel ?: null, $isBundle, $certImage, $certPdf, $highlight, $sortOrder]);
                $certId = (int)$pdo->lastInsertId();
            }

            // ---- Sync sub-items ----
            $keepIds = [];
            foreach ($itemTitles as $idx => $itTitle) {
                $itTitle = trim($itTitle);
                if ($itTitle === '' || !empty($itemRemove[$idx])) {
                    // skip blank rows and rows flagged for removal
                    if (!empty($itemIds[$idx])) {
                        $existing = $pdo->prepare('SELECT cert_image, cert_pdf FROM cert_items WHERE id = ? AND certification_id = ?');
                        $existing->execute([(int)$itemIds[$idx], $certId]);
                        $row = $existing->fetch();
                        if ($row) {
                            delete_uploaded_file($row['cert_image']);
                            delete_uploaded_file($row['cert_pdf']);
                            $pdo->prepare('DELETE FROM cert_items WHERE id = ?')->execute([(int)$itemIds[$idx]]);
                        }
                    }
                    continue;
                }

                $itImage = handle_upload("item_image_$idx", 'certs', IMAGE_EXTS);
                $itPdf   = handle_upload("item_pdf_$idx", 'pdfs', PDF_EXTS);
                $itIssuer = trim($itemIssuers[$idx] ?? '') ?: null;
                $itYear   = trim($itemYears[$idx] ?? '') ?: null;

                if (!empty($itemIds[$idx])) {
                    $itemId = (int)$itemIds[$idx];
                    $stmt = $pdo->prepare(
                        'UPDATE cert_items SET title=?, issuer=?, year=?, cert_image=COALESCE(?, cert_image), cert_pdf=COALESCE(?, cert_pdf), sort_order=? WHERE id=? AND certification_id=?'
                    );
                    $stmt->execute([$itTitle, $itIssuer, $itYear, $itImage, $itPdf, $idx, $itemId, $certId]);
                    $keepIds[] = $itemId;
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO cert_items (certification_id, title, issuer, year, cert_image, cert_pdf, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([$certId, $itTitle, $itIssuer, $itYear, $itImage, $itPdf, $idx]);
                    $keepIds[] = (int)$pdo->lastInsertId();
                }
            }

            log_activity($id ? 'updated' : 'created', 'certification', $title);
            flash_set($id ? 'Certification updated.' : 'Certification added.');
            redirect('certifications.php');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = $id ? 'Edit Certification' : 'Add Certification';
$pageSub = 'Toggle "This is a multi-course bundle" to attach a course list, like the Coursera specializations.';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($errors as $err): ?>
  <div class="flash flash-error"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="card" id="certForm" onsubmit="return confirm('Save this certification? Any files you selected will be uploaded now.');">
  <?= csrf_field() ?>

  <div class="field">
    <label for="title">Title</label>
    <input type="text" id="title" name="title" value="<?= e($_POST['title'] ?? $cert['title']) ?>" required>
  </div>

  <div class="field-row">
    <div class="field">
      <label for="issuer">Issuer</label>
      <input type="text" id="issuer" name="issuer" value="<?= e($_POST['issuer'] ?? $cert['issuer']) ?>" required>
    </div>
    <div class="field">
      <label for="year">Year <span class="opt">(e.g. 2026, or a full date)</span></label>
      <input type="text" id="year" name="year" value="<?= e($_POST['year'] ?? $cert['year']) ?>" required>
    </div>
  </div>

  <div class="field-row">
    <div class="field">
      <label><input type="checkbox" id="isBundle" name="is_bundle" value="1" <?= (!empty($_POST['is_bundle']) || (!$_POST && $cert['is_bundle'])) ? 'checked' : '' ?>> This is a multi-course bundle</label>
    </div>
    <div class="field">
      <label for="sort_order">Sort order <span class="opt">(lower shows first)</span></label>
      <input type="number" id="sort_order" name="sort_order" value="<?= (int)($_POST['sort_order'] ?? $cert['sort_order']) ?>">
    </div>
  </div>

  <div class="field" id="coursesLabelField">
    <label for="courses_label">Courses label <span class="opt">shown on the card, e.g. "7 courses"</span></label>
    <input type="text" id="courses_label" name="courses_label" value="<?= e($_POST['courses_label'] ?? $cert['courses_label']) ?>" placeholder="7 courses">
  </div>

  <div class="field-row">
    <div class="field">
      <label for="cert_image">Certificate image <span class="opt">(overall/single certificate scan)</span></label>
      <input type="file" id="cert_image" name="cert_image" accept="image/*">
      <?php if ($cert['cert_image']): ?>
        <div class="current-file">Current: <a href="../<?= e($cert['cert_image']) ?>" target="_blank"><?= e($cert['cert_image']) ?></a>
          <img src="../<?= e($cert['cert_image']) ?>" alt=""></div>
      <?php endif; ?>
    </div>
    <div class="field">
      <label for="cert_pdf">Certificate PDF</label>
      <input type="file" id="cert_pdf" name="cert_pdf" accept="application/pdf">
      <?php if ($cert['cert_pdf']): ?>
        <div class="current-file">Current: <a href="../<?= e($cert['cert_pdf']) ?>" target="_blank"><?= e($cert['cert_pdf']) ?></a></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="field">
    <label><input type="checkbox" name="highlight" value="1" <?= !empty($cert['highlight']) ? 'checked' : '' ?>> Highlight this card</label>
  </div>

  <div id="bundleSection" style="display:none; margin-top:26px; border-top:1px solid var(--line); padding-top:20px;">
    <label style="margin-bottom:12px;">Courses in this bundle</label>
    <div id="itemsContainer">
      <?php foreach ($items as $idx => $it): ?>
        <?= render_item_row($idx, $it) ?>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn btn-ghost btn-sm" id="addItemBtn">+ Add another course</button>
  </div>

  <div style="margin-top:24px;">
    <button type="submit" class="btn"><?= $id ? 'Save changes' : 'Add certification' ?></button>
    <a href="certifications.php" class="btn btn-ghost">Cancel</a>
  </div>
</form>

<template id="itemRowTemplate"><?= render_item_row('__IDX__', null) ?></template>

<script>
const isBundleCB = document.getElementById('isBundle');
const bundleSection = document.getElementById('bundleSection');
const coursesLabelField = document.getElementById('coursesLabelField');
function syncBundleUI(){
  const on = isBundleCB.checked;
  bundleSection.style.display = on ? 'block' : 'none';
  coursesLabelField.style.display = on ? 'block' : 'none';
}
isBundleCB.addEventListener('change', syncBundleUI);
syncBundleUI();

let nextIdx = <?= count($items) ?>;
document.getElementById('addItemBtn').addEventListener('click', () => {
  const tpl = document.getElementById('itemRowTemplate').innerHTML.replace(/__IDX__/g, nextIdx);
  const wrap = document.createElement('div');
  wrap.innerHTML = tpl;
  document.getElementById('itemsContainer').appendChild(wrap.firstElementChild);
  nextIdx++;
});
document.getElementById('itemsContainer').addEventListener('click', (e) => {
  if (e.target.classList.contains('remove-item')) {
    if (!confirm('Remove this course from the bundle? This takes effect when you save.')) return;
    const block = e.target.closest('.subitem-block');
    const removeFlag = block.querySelector('.remove-flag');
    if (removeFlag) { removeFlag.value = '1'; block.style.display = 'none'; }
    else { block.remove(); }
  }
});
</script>

<?php
require __DIR__ . '/includes/footer.php';

/** Renders one sub-certificate row form block. */
function render_item_row($idx, ?array $it): string {
    $title  = e($it['title'] ?? '');
    $issuer = e($it['issuer'] ?? '');
    $year   = e($it['year'] ?? '');
    $id     = (int)($it['id'] ?? 0);
    $img    = $it['cert_image'] ?? '';
    $pdf    = $it['cert_pdf'] ?? '';
    $imgHtml = $img ? "<div class=\"current-file\">Current: <a href=\"../$img\" target=\"_blank\">$img</a><img src=\"../$img\" alt=\"\"></div>" : '';
    $pdfHtml = $pdf ? "<div class=\"current-file\">Current: <a href=\"../$pdf\" target=\"_blank\">$pdf</a></div>" : '';
    $removeBtn = is_superadmin() ? '<button type="button" class="btn btn-danger btn-sm remove-item">Remove</button>' : '';
    return <<<HTML
    <div class="subitem-block">
      $removeBtn
      <input type="hidden" class="remove-flag" name="item_remove[$idx]" value="">
      <input type="hidden" name="item_id[$idx]" value="$id">
      <div class="field">
        <label>Course title</label>
        <input type="text" name="item_title[$idx]" value="$title">
      </div>
      <div class="field-row-3">
        <div class="field">
          <label>Issuer <span class="opt">optional</span></label>
          <input type="text" name="item_issuer[$idx]" value="$issuer">
        </div>
        <div class="field">
          <label>Date/Year <span class="opt">optional</span></label>
          <input type="text" name="item_year[$idx]" value="$year">
        </div>
      </div>
      <div class="field-row">
        <div class="field">
          <label>Course image</label>
          <input type="file" name="item_image_$idx" accept="image/*">
          $imgHtml
        </div>
        <div class="field">
          <label>Course PDF</label>
          <input type="file" name="item_pdf_$idx" accept="application/pdf">
          $pdfHtml
        </div>
      </div>
    </div>
    HTML;
}
?>
