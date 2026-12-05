<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

$pdo = db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$row = ['title' => '', 'org' => '', 'org_short' => '', 'period' => '', 'status' => 'Closed',
        'bullets' => '', 'letter_image' => null, 'letter_pdf' => null, 'letter_body' => '', 'sort_order' => 0];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM experience WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash_set('Entry not found.', 'error'); redirect('experience.php'); }
    $row = $found;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim($_POST['title'] ?? '');
    $org = trim($_POST['org'] ?? '');
    $orgShort = trim($_POST['org_short'] ?? '');
    $period = trim($_POST['period'] ?? '');
    $status = ($_POST['status'] ?? 'Closed') === 'Active' ? 'Active' : 'Closed';
    $bullets = trim($_POST['bullets'] ?? '');
    $letterBody = trim($_POST['letter_body'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if ($title === '') $errors[] = 'Title is required.';
    if ($org === '') $errors[] = 'Organisation is required.';
    if ($period === '') $errors[] = 'Period is required.';

    if (empty($errors)) {
        try {
            $letterImage = handle_upload('letter_image', 'experience', IMAGE_EXTS);
            $letterPdf   = handle_upload('letter_pdf', 'pdfs', PDF_EXTS);

            if ($id) {
                if ($letterImage) delete_uploaded_file($row['letter_image']);
                if ($letterPdf) delete_uploaded_file($row['letter_pdf']);
                $stmt = $pdo->prepare(
                    'UPDATE experience SET title=?, org=?, org_short=?, period=?, status=?, bullets=?,
                     letter_image=COALESCE(?, letter_image), letter_pdf=COALESCE(?, letter_pdf), letter_body=?, sort_order=? WHERE id=?'
                );
                $stmt->execute([$title, $org, $orgShort ?: null, $period, $status, $bullets, $letterImage, $letterPdf, $letterBody ?: null, $sortOrder, $id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO experience (title, org, org_short, period, status, bullets, letter_image, letter_pdf, letter_body, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$title, $org, $orgShort ?: null, $period, $status, $bullets, $letterImage, $letterPdf, $letterBody ?: null, $sortOrder]);
            }
            log_activity($id ? 'updated' : 'created', 'experience', $title);
            flash_set($id ? 'Service record entry updated.' : 'Service record entry added.');
            redirect('experience.php');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = $id ? 'Edit Service Record Entry' : 'Add Service Record Entry';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="card" onsubmit="return confirm('Save this service record entry? Any files you selected will be uploaded now.');">
  <?= csrf_field() ?>
  <div class="field">
    <label for="title">Role title</label>
    <input type="text" id="title" name="title" value="<?= e($_POST['title'] ?? $row['title']) ?>" required>
  </div>
  <div class="field">
    <label for="org">Organisation <span class="opt">full name, shown on the card</span></label>
    <input type="text" id="org" name="org" value="<?= e($_POST['org'] ?? $row['org']) ?>" required>
  </div>
  <div class="field">
    <label for="org_short">Organisation (short form) <span class="opt">optional, used in tighter spaces</span></label>
    <input type="text" id="org_short" name="org_short" value="<?= e($_POST['org_short'] ?? $row['org_short']) ?>">
  </div>
  <div class="field-row">
    <div class="field">
      <label for="period">Period <span class="opt">e.g. "Nov 2024 – Present"</span></label>
      <input type="text" id="period" name="period" value="<?= e($_POST['period'] ?? $row['period']) ?>" required>
    </div>
    <div class="field">
      <label for="status">Status</label>
      <select id="status" name="status">
        <?php $st = $_POST['status'] ?? $row['status']; ?>
        <option value="Active" <?= $st === 'Active' ? 'selected' : '' ?>>Active</option>
        <option value="Closed" <?= $st === 'Closed' ? 'selected' : '' ?>>Closed</option>
      </select>
    </div>
  </div>
  <div class="field">
    <label for="bullets">Highlights <span class="opt">one per line</span></label>
    <textarea id="bullets" name="bullets" rows="5"><?= e($_POST['bullets'] ?? $row['bullets']) ?></textarea>
  </div>
  <div class="field">
    <label for="letter_body">Placeholder letter text <span class="opt">used only if no scan is uploaded below</span></label>
    <textarea id="letter_body" name="letter_body" rows="3"><?= e($_POST['letter_body'] ?? $row['letter_body']) ?></textarea>
  </div>
  <div class="field-row">
    <div class="field">
      <label for="sort_order">Sort order</label>
      <input type="number" id="sort_order" name="sort_order" value="<?= (int)($_POST['sort_order'] ?? $row['sort_order']) ?>">
    </div>
  </div>
  <div class="field-row">
    <div class="field">
      <label for="letter_image">Experience letter — scanned image</label>
      <input type="file" id="letter_image" name="letter_image" accept="image/*">
      <?php if ($row['letter_image']): ?>
        <div class="current-file">Current: <a href="../<?= e($row['letter_image']) ?>" target="_blank"><?= e($row['letter_image']) ?></a>
          <img src="../<?= e($row['letter_image']) ?>" alt=""></div>
      <?php endif; ?>
    </div>
    <div class="field">
      <label for="letter_pdf">Experience letter — PDF</label>
      <input type="file" id="letter_pdf" name="letter_pdf" accept="application/pdf">
      <?php if ($row['letter_pdf']): ?>
        <div class="current-file">Current: <a href="../<?= e($row['letter_pdf']) ?>" target="_blank"><?= e($row['letter_pdf']) ?></a></div>
      <?php endif; ?>
    </div>
  </div>
  <div style="margin-top:24px;">
    <button type="submit" class="btn"><?= $id ? 'Save changes' : 'Add entry' ?></button>
    <a href="experience.php" class="btn btn-ghost">Cancel</a>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
