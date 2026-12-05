<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

$pdo = db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$row = ['yr' => '', 'title' => '', 'institution' => '', 'letter_image' => null, 'letter_pdf' => null, 'sort_order' => 0];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM education WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) { flash_set('Entry not found.', 'error'); redirect('education.php'); }
    $row = $found;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $yr = trim($_POST['yr'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $institution = trim($_POST['institution'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if ($yr === '') $errors[] = 'Year is required.';
    if ($title === '') $errors[] = 'Title is required.';
    if ($institution === '') $errors[] = 'Institution is required.';

    if (empty($errors)) {
        try {
            $letterImage = handle_upload('letter_image', 'edu', IMAGE_EXTS);
            $letterPdf   = handle_upload('letter_pdf', 'pdfs', PDF_EXTS);

            if ($id) {
                if ($letterImage) delete_uploaded_file($row['letter_image']);
                if ($letterPdf) delete_uploaded_file($row['letter_pdf']);
                $stmt = $pdo->prepare(
                    'UPDATE education SET yr=?, title=?, institution=?, letter_image=COALESCE(?, letter_image), letter_pdf=COALESCE(?, letter_pdf), sort_order=? WHERE id=?'
                );
                $stmt->execute([$yr, $title, $institution, $letterImage, $letterPdf, $sortOrder, $id]);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO education (yr, title, institution, letter_image, letter_pdf, sort_order) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$yr, $title, $institution, $letterImage, $letterPdf, $sortOrder]);
            }
            log_activity($id ? 'updated' : 'created', 'education', $title);
            flash_set($id ? 'Education entry updated.' : 'Education entry added.');
            redirect('education.php');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = $id ? 'Edit Education Entry' : 'Add Education Entry';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" class="card" onsubmit="return confirm('Save this education entry? Any files you selected will be uploaded now.');">
  <?= csrf_field() ?>
  <div class="field-row">
    <div class="field">
      <label for="yr">Year</label>
      <input type="text" id="yr" name="yr" value="<?= e($_POST['yr'] ?? $row['yr']) ?>" required>
    </div>
    <div class="field">
      <label for="sort_order">Sort order</label>
      <input type="number" id="sort_order" name="sort_order" value="<?= (int)($_POST['sort_order'] ?? $row['sort_order']) ?>">
    </div>
  </div>
  <div class="field">
    <label for="title">Title</label>
    <input type="text" id="title" name="title" value="<?= e($_POST['title'] ?? $row['title']) ?>" required>
  </div>
  <div class="field">
    <label for="institution">Institution / details <span class="opt">HTML allowed, e.g. &amp;amp; for &amp;</span></label>
    <textarea id="institution" name="institution" required><?= e($_POST['institution'] ?? $row['institution']) ?></textarea>
  </div>
  <div class="field-row">
    <div class="field">
      <label for="letter_image">Certificate / marksheet image</label>
      <input type="file" id="letter_image" name="letter_image" accept="image/*">
      <?php if ($row['letter_image']): ?>
        <div class="current-file">Current: <a href="../<?= e($row['letter_image']) ?>" target="_blank"><?= e($row['letter_image']) ?></a>
          <img src="../<?= e($row['letter_image']) ?>" alt=""></div>
      <?php endif; ?>
    </div>
    <div class="field">
      <label for="letter_pdf">Certificate / marksheet PDF</label>
      <input type="file" id="letter_pdf" name="letter_pdf" accept="application/pdf">
      <?php if ($row['letter_pdf']): ?>
        <div class="current-file">Current: <a href="../<?= e($row['letter_pdf']) ?>" target="_blank"><?= e($row['letter_pdf']) ?></a></div>
      <?php endif; ?>
    </div>
  </div>
  <div style="margin-top:24px;">
    <button type="submit" class="btn"><?= $id ? 'Save changes' : 'Add entry' ?></button>
    <a href="education.php" class="btn btn-ghost">Cancel</a>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
