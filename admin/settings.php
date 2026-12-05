<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/upload.php';
require_once __DIR__ . '/../includes/activity.php';
require_admin();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $textFields = [
        'letterhead_left', 'letterhead_right', 'site_title', 'site_description',
        'brand_initials', 'brand_name', 'brand_role',
        'hero_eyebrow', 'hero_name', 'hero_role', 'hero_lede',
        'contact_email', 'contact_phone', 'contact_whatsapp', 'contact_location', 'linkedin_url',
        'stamp_years', 'stamp_ring_text', 'sign_name', 'sign_sub',
        'posts_rss_url',
    ];
    try {
        foreach ($textFields as $f) {
            set_setting($f, trim($_POST[$f] ?? ''));
        }

        $cv = handle_upload('cv_pdf', 'pdfs', PDF_EXTS);
        if ($cv) set_setting('cv_pdf', $cv);

        $service = handle_upload('service_record_pdf', 'pdfs', PDF_EXTS);
        if ($service) set_setting('service_record_pdf', $service);

        // ----- Hero stat tiles (repeatable number + label rows) -----
        $pdo = db();
        $nums = $_POST['num'] ?? [];
        $labels = $_POST['label'] ?? [];
        $nonBlankCount = 0;
        foreach ($nums as $idx => $num) {
            if (trim($num) !== '' || trim($labels[$idx] ?? '') !== '') $nonBlankCount++;
        }
        $currentCount = (int)$pdo->query('SELECT COUNT(*) c FROM hero_stats')->fetch()['c'];

        if (!is_superadmin() && $nonBlankCount < $currentCount) {
            $errors[] = 'Removing hero stats is restricted to super admins. You can still add new stats or edit existing ones.';
        } else {
            $pdo->beginTransaction();
            $pdo->exec('DELETE FROM hero_stats');
            $hs = $pdo->prepare('INSERT INTO hero_stats (num, label, sort_order) VALUES (?, ?, ?)');
            $i = 0;
            foreach ($nums as $idx => $num) {
                $num = trim($num);
                $label = trim($labels[$idx] ?? '');
                if ($num === '' && $label === '') continue;
                $hs->execute([$num, $label, $i++]);
            }
            $pdo->commit();
            log_activity('updated', 'settings');
            flash_set('Settings saved.');
            redirect('settings.php');
        }
    } catch (RuntimeException $e) {
        $errors[] = $e->getMessage();
    }
}

$heroStatRows = db()->query('SELECT num, label FROM hero_stats ORDER BY sort_order ASC, id ASC')->fetchAll();
if (empty($heroStatRows)) $heroStatRows = [['num' => '', 'label' => '']];

$pageTitle = 'Site Settings';
$pageSub = 'Hero text, hero stat tiles, contact details, letterhead bar, and the CV / Service Record files.';
require __DIR__ . '/includes/header.php';
?>

<?php foreach ($errors as $err): ?><div class="flash flash-error"><?= e($err) ?></div><?php endforeach; ?>

<form method="post" enctype="multipart/form-data" onsubmit="return confirm('Save these settings? Any files you selected will be uploaded now.');">

  <div class="card">
    <h3 style="margin-top:0;">Letterhead bar</h3>
    <div class="field-row">
      <div class="field"><label>Left text</label><input type="text" name="letterhead_left" value="<?= e(get_setting('letterhead_left')) ?>"></div>
      <div class="field"><label>Right text</label><input type="text" name="letterhead_right" value="<?= e(get_setting('letterhead_right')) ?>"></div>
    </div>
  </div>

  <div class="card">
    <h3 style="margin-top:0;">Browser tab / SEO</h3>
    <div class="field"><label>Site title</label><input type="text" name="site_title" value="<?= e(get_setting('site_title')) ?>"></div>
    <div class="field"><label>Meta description</label><textarea name="site_description" rows="2"><?= e(get_setting('site_description')) ?></textarea></div>
  </div>

  <div class="card">
    <h3 style="margin-top:0;">Nav brand</h3>
    <div class="field-row-3">
      <div class="field"><label>Initials <span class="opt">e.g. PD</span></label><input type="text" name="brand_initials" value="<?= e(get_setting('brand_initials')) ?>"></div>
      <div class="field"><label>Name</label><input type="text" name="brand_name" value="<?= e(get_setting('brand_name')) ?>"></div>
      <div class="field"><label>Role line</label><input type="text" name="brand_role" value="<?= e(get_setting('brand_role')) ?>"></div>
    </div>
  </div>

  <div class="card">
    <h3 style="margin-top:0;">Hero section</h3>
    <div class="field"><label>Eyebrow</label><input type="text" name="hero_eyebrow" value="<?= e(get_setting('hero_eyebrow')) ?>"></div>
    <div class="field"><label>Name <span class="opt">HTML allowed, e.g. &amp;nbsp;</span></label><input type="text" name="hero_name" value="<?= e(get_setting('hero_name')) ?>"></div>
    <div class="field"><label>Role heading <span class="opt">HTML allowed</span></label><input type="text" name="hero_role" value="<?= e(get_setting('hero_role')) ?>"></div>
    <div class="field"><label>Intro paragraph</label><textarea name="hero_lede" rows="4"><?= e(get_setting('hero_lede')) ?></textarea></div>
    <div class="field-row">
      <div class="field"><label>Stamp: years number <span class="opt">e.g. 11+</span></label><input type="text" name="stamp_years" value="<?= e(get_setting('stamp_years')) ?>"></div>
      <div class="field"><label>Stamp: ring text</label><input type="text" name="stamp_ring_text" value="<?= e(get_setting('stamp_ring_text')) ?>"></div>
    </div>
  </div>

  <div class="card">
    <h3 style="margin-top:0;">Hero stat tiles</h3>
    <p class="help" style="margin-top:-4px; margin-bottom:14px;">
      The stat tiles shown in the strip under the hero (e.g. "11+ RFPs managed, single cycle"). Recommended: 3–5 tiles.
      <?php if (!is_superadmin()): ?><br><b>Note:</b> removing tiles is restricted to super admins — you can add new ones or edit existing text.<?php endif; ?>
    </p>
    <div id="statsContainer">
      <?php foreach ($heroStatRows as $r): ?>
        <div class="field-row" style="align-items:flex-end;">
          <div class="field" style="max-width:140px;"><label>Number</label><input type="text" name="num[]" value="<?= e($r['num']) ?>" placeholder="11+"></div>
          <div class="field" style="flex:1;"><label>Label</label><input type="text" name="label[]" value="<?= e($r['label']) ?>" placeholder="RFPs managed, single cycle"></div>
          <?php if (is_superadmin()): ?><button type="button" class="btn btn-danger btn-sm remove-stat" style="margin-bottom:16px;">Remove</button><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn btn-ghost btn-sm" id="addStatBtn">+ Add stat</button>
  </div>

  <div class="card">
    <h3 style="margin-top:0;">Contact details</h3>
    <div class="field-row">
      <div class="field"><label>Email</label><input type="email" name="contact_email" value="<?= e(get_setting('contact_email')) ?>"></div>
      <div class="field"><label>Phone</label><input type="text" name="contact_phone" value="<?= e(get_setting('contact_phone')) ?>"></div>
    </div>
    <div class="field-row">
      <div class="field"><label>WhatsApp</label><input type="text" name="contact_whatsapp" value="<?= e(get_setting('contact_whatsapp')) ?>"></div>
      <div class="field"><label>Location</label><input type="text" name="contact_location" value="<?= e(get_setting('contact_location')) ?>"></div>
    </div>
    <div class="field">
      <label for="linkedin_url">LinkedIn profile URL <span class="opt">shown in the hero, contact section, and used as the "Follow along" link</span></label>
      <input type="text" id="linkedin_url" name="linkedin_url" value="<?= e(get_setting('linkedin_url')) ?>" placeholder="https://www.linkedin.com/in/yourname">
    </div>
    <div class="field-row">
      <div class="field"><label>Signature name</label><input type="text" name="sign_name" value="<?= e(get_setting('sign_name')) ?>"></div>
      <div class="field"><label>Signature subtitle</label><input type="text" name="sign_sub" value="<?= e(get_setting('sign_sub')) ?>"></div>
    </div>
  </div>

  <div class="card">
    <h3 style="margin-top:0;">Latest Posts</h3>
    <div class="field">
      <label for="posts_rss_url">RSS/Atom feed URL <span class="opt">optional — see note on the Latest Posts page</span></label>
      <input type="text" id="posts_rss_url" name="posts_rss_url" value="<?= e(get_setting('posts_rss_url')) ?>" placeholder="https://example.com/feed.xml">
      <div class="help">LinkedIn does not publish a public feed of a personal profile's posts. If you have a feed from elsewhere (a blog, or a bridging service that mirrors your LinkedIn activity), paste its URL here, then use "Fetch from RSS feed" on the <a href="posts.php">Latest Posts</a> page. Otherwise, add posts manually there — including pasting LinkedIn's own "Embed this post" code for a live embed.</div>
    </div>
  </div>

  <div class="card">
    <h3 style="margin-top:0;">Downloadable files</h3>
    <div class="field-row">
      <div class="field">
        <label for="cv_pdf">CV (PDF) <span class="opt">"Download my CV" button</span></label>
        <input type="file" id="cv_pdf" name="cv_pdf" accept="application/pdf">
        <div class="current-file">Current: <a href="../<?= e(get_setting('cv_pdf')) ?>" target="_blank"><?= e(get_setting('cv_pdf')) ?></a></div>
      </div>
      <div class="field">
        <label for="service_record_pdf">Service Record (PDF) <span class="opt">"Open Service Record" button</span></label>
        <input type="file" id="service_record_pdf" name="service_record_pdf" accept="application/pdf">
        <div class="current-file">Current: <a href="../<?= e(get_setting('service_record_pdf')) ?>" target="_blank"><?= e(get_setting('service_record_pdf')) ?></a></div>
      </div>
    </div>
  </div>

  <?= csrf_field() ?>
  <div style="margin-bottom:40px;">
    <button type="submit" class="btn">Save settings</button>
  </div>
</form>

<script>
const CAN_REMOVE_STATS = <?= is_superadmin() ? 'true' : 'false' ?>;
document.getElementById('addStatBtn').addEventListener('click', () => {
  const wrap = document.createElement('div');
  wrap.className = 'field-row';
  wrap.style.alignItems = 'flex-end';
  wrap.innerHTML =
    '<div class="field" style="max-width:140px;"><label>Number</label><input type="text" name="num[]" placeholder="11+"></div>' +
    '<div class="field" style="flex:1;"><label>Label</label><input type="text" name="label[]" placeholder="RFPs managed, single cycle"></div>' +
    (CAN_REMOVE_STATS ? '<button type="button" class="btn btn-danger btn-sm remove-stat" style="margin-bottom:16px;">Remove</button>' : '');
  document.getElementById('statsContainer').appendChild(wrap);
});
document.getElementById('statsContainer').addEventListener('click', (e) => {
  if (e.target.classList.contains('remove-stat')) {
    if (confirm('Remove this stat tile? This takes effect when you save.')) e.target.closest('.field-row').remove();
  }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
