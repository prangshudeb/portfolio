<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

$pdo = db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$row = [
    'eyebrow' => 'Special Achievement', 'title' => '', 'sub_heading' => '', 'body_html' => '',
    'medal_svg' => '', 'tags' => '', 'button_text' => '', 'button_type' => 'link', 'button_url' => '',
    'cert_image' => null, 'cert_pdf' => null, 'secondary_text' => '', 'secondary_url' => '', 'sort_order' => 0,
];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM achievement_slides WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash_set('Slide not found.', 'error'); redirect('achievements.php'); }
    $row = $found;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $eyebrow = trim($_POST['eyebrow'] ?? '') ?: 'Special Achievement';
    $title = trim($_POST['title'] ?? '');
    $subHeading = trim($_POST['sub_heading'] ?? '');
    $bodyHtml = trim($_POST['body_html'] ?? '');
    $medalSvg = trim($_POST['medal_svg'] ?? '');
    $tags = trim($_POST['tags'] ?? '');
    $buttonText = trim($_POST['button_text'] ?? '');
    $buttonType = ($_POST['button_type'] ?? 'link') === 'modal' ? 'modal' : 'link';
    $buttonUrl = trim($_POST['button_url'] ?? '');
    $secondaryText = trim($_POST['secondary_text'] ?? '');
    $secondaryUrl = trim($_POST['secondary_url'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if ($title === '') $errors[] = 'Title is required.';
    if ($bodyHtml === '') $errors[] = 'Description is required.';
    if ($buttonType === 'link' && $buttonText !== '' && $buttonUrl === '') $errors[] = 'Button URL is required when the button type is "link".';

    if (empty($errors)) {
        try {
            $certImage = handle_upload('cert_image', 'certs', IMAGE_EXTS);
            $certPdf   = handle_upload('cert_pdf', 'pdfs', PDF_EXTS);

            if ($id) {
                if ($certImage) delete_uploaded_file($row['cert_image']);
                if ($certPdf) delete_uploaded_file($row['cert_pdf']);
                $stmt = $pdo->prepare(
                    'UPDATE achievement_slides SET eyebrow=?, title=?, sub_heading=?, body_html=?, medal_svg=?, tags=?,
                     button_text=?, button_type=?, button_url=?, cert_image=COALESCE(?, cert_image), cert_pdf=COALESCE(?, cert_pdf),
                     secondary_text=?, secondary_url=?, sort_order=? WHERE id=?'
                );
                $stmt->execute([$eyebrow, $title, $subHeading ?: null, $bodyHtml, $medalSvg ?: null, $tags ?: null,
                    $buttonText ?: null, $buttonType, $buttonUrl ?: null, $certImage, $certPdf,
                    $secondaryText ?: null, $secondaryUrl ?: null, $sortOrder, $id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO achievement_slides (eyebrow, title, sub_heading, body_html, medal_svg, tags, button_text, button_type, button_url, cert_image, cert_pdf, secondary_text, secondary_url, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$eyebrow, $title, $subHeading ?: null, $bodyHtml, $medalSvg ?: null, $tags ?: null,
                    $buttonText ?: null, $buttonType, $buttonUrl ?: null, $certImage, $certPdf,
                    $secondaryText ?: null, $secondaryUrl ?: null, $sortOrder]);
            }
            log_activity($id ? 'updated' : 'created', 'achievement_slide', $title);
            flash_set($id ? 'Slide updated.' : 'Slide added.');
            redirect('achievements.php');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = $id ? 'Edit Achievement Slide' : 'Add Achievement Slide';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="card" onsubmit="return confirm('Save this achievement slide? Any files you selected will be uploaded now.');">
  <?= csrf_field() ?>
  <div class="field-row">
    <div class="field">
      <label for="eyebrow">Eyebrow label</label>
      <input type="text" id="eyebrow" name="eyebrow" value="<?= e($_POST['eyebrow'] ?? $row['eyebrow']) ?>">
    </div>
    <div class="field">
      <label for="sort_order">Sort order <span class="opt">controls slide position</span></label>
      <input type="number" id="sort_order" name="sort_order" value="<?= (int)($_POST['sort_order'] ?? $row['sort_order']) ?>">
    </div>
  </div>
  <div class="field">
    <label for="title">Title</label>
    <input type="text" id="title" name="title" value="<?= e($_POST['title'] ?? $row['title']) ?>" required>
  </div>
  <div class="field">
    <label for="sub_heading">Sub-heading</label>
    <input type="text" id="sub_heading" name="sub_heading" value="<?= e($_POST['sub_heading'] ?? $row['sub_heading']) ?>">
  </div>
  <div class="field">
    <label for="body_html">Description <span class="opt">HTML allowed — wrap key phrases in &lt;b&gt;...&lt;/b&gt;, one &lt;p&gt; per paragraph</span></label>
    <textarea id="body_html" name="body_html" rows="6" required><?= e($_POST['body_html'] ?? $row['body_html']) ?></textarea>
  </div>
  <div class="field">
    <label for="tags">Chips / tags <span class="opt">comma-separated, e.g. "IIT Madras, IISc Bengaluru"</span></label>
    <input type="text" id="tags" name="tags" value="<?= e($_POST['tags'] ?? $row['tags']) ?>">
  </div>
  <div class="field">
    <label for="medal_svg">Medal graphic — inner SVG markup <span class="opt">optional; leave blank to reuse a generic medal</span></label>
    <textarea id="medal_svg" name="medal_svg" rows="4"><?= e($_POST['medal_svg'] ?? $row['medal_svg']) ?></textarea>
    <div class="help">Advanced: raw SVG child elements rendered inside &lt;svg viewBox="0 0 150 190"&gt;...&lt;/svg&gt;. Copy from another slide's markup as a starting point if unsure.</div>
  </div>

  <div class="field-row">
    <div class="field">
      <label for="button_text">Primary button text</label>
      <input type="text" id="button_text" name="button_text" value="<?= e($_POST['button_text'] ?? $row['button_text']) ?>" placeholder="View Badge Certificate →">
    </div>
    <div class="field">
      <label for="button_type">Primary button behaviour</label>
      <select id="button_type" name="button_type" onchange="syncButtonUI()">
        <?php $bt = $_POST['button_type'] ?? $row['button_type']; ?>
        <option value="link" <?= $bt === 'link' ? 'selected' : '' ?>>Link to a URL / page section</option>
        <option value="modal" <?= $bt === 'modal' ? 'selected' : '' ?>>Open the document viewer (uses the image/PDF below)</option>
      </select>
    </div>
  </div>
  <div class="field" id="buttonUrlField">
    <label for="button_url">Button URL <span class="opt">e.g. #achievements or https://...</span></label>
    <input type="text" id="button_url" name="button_url" value="<?= e($_POST['button_url'] ?? $row['button_url']) ?>">
  </div>

  <div class="field-row" id="certFilesFields">
    <div class="field">
      <label for="cert_image">Certificate image <span class="opt">used when button type is "document viewer"</span></label>
      <input type="file" id="cert_image" name="cert_image" accept="image/*">
      <?php if ($row['cert_image']): ?>
        <div class="current-file">Current: <a href="../<?= e($row['cert_image']) ?>" target="_blank"><?= e($row['cert_image']) ?></a>
          <img src="../<?= e($row['cert_image']) ?>" alt=""></div>
      <?php endif; ?>
    </div>
    <div class="field">
      <label for="cert_pdf">Certificate PDF</label>
      <input type="file" id="cert_pdf" name="cert_pdf" accept="application/pdf">
      <?php if ($row['cert_pdf']): ?>
        <div class="current-file">Current: <a href="../<?= e($row['cert_pdf']) ?>" target="_blank"><?= e($row['cert_pdf']) ?></a></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="field-row">
    <div class="field">
      <label for="secondary_text">Secondary link text <span class="opt">optional</span></label>
      <input type="text" id="secondary_text" name="secondary_text" value="<?= e($_POST['secondary_text'] ?? $row['secondary_text']) ?>" placeholder="About MeitY ↗">
    </div>
    <div class="field">
      <label for="secondary_url">Secondary link URL</label>
      <input type="text" id="secondary_url" name="secondary_url" value="<?= e($_POST['secondary_url'] ?? $row['secondary_url']) ?>">
    </div>
  </div>

  <div style="margin-top:24px;">
    <button type="submit" class="btn"><?= $id ? 'Save changes' : 'Add slide' ?></button>
    <a href="achievements.php" class="btn btn-ghost">Cancel</a>
  </div>
</form>

<script>
function syncButtonUI(){
  const type = document.getElementById('button_type').value;
  document.getElementById('buttonUrlField').style.display = type === 'link' ? 'block' : 'none';
  document.getElementById('certFilesFields').style.display = type === 'modal' ? 'grid' : 'none';
}
syncButtonUI();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
