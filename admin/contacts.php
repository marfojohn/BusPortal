<?php
require_once __DIR__ . '/../config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $institution = trim($_POST['institution'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($institution === '' || $phone === '') {
            flash('Fill in both the institution name and the phone number.', 'error');
        } else {
            $max = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) FROM emergency_contacts')->fetchColumn();
            $stmt = db()->prepare('INSERT INTO emergency_contacts (institution, phone, sort_order) VALUES (?, ?, ?)');
            $stmt->execute([$institution, $phone, $max + 1]);
            flash('Added to the emergency contacts list.');
        }
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('DELETE FROM emergency_contacts WHERE contact_id = ?');
        $stmt->execute([$id]);
        flash('Deleted.');
    }

    header('Location: contacts.php');
    exit;
}

$pageTitle = 'Emergency contacts';
$activeNav = 'contacts';
$contacts = db()->query('SELECT contact_id, institution, phone FROM emergency_contacts ORDER BY sort_order')->fetchAll();
require __DIR__ . '/header.php';
?>

<h1 class="page-title">Emergency contacts</h1>
<p class="page-sub">These numbers appear under Travel info on the passenger portal, with one-tap calling.</p>

<form class="card pad mb-2" method="post" action="contacts.php">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <div class="field">
    <label for="institution">Institution</label>
    <input type="text" id="institution" name="institution" required maxlength="120" placeholder="e.g. Roadside assistance">
  </div>
  <div class="field">
    <label for="phone">Phone number</label>
    <input type="text" id="phone" name="phone" required maxlength="30" inputmode="tel" placeholder="e.g. 0302 123 456">
  </div>
  <button class="btn btn-primary btn-block" type="submit">Add contact</button>
</form>

<?php if ($contacts): ?>
<div class="card rowlist">
  <?php foreach ($contacts as $c): ?>
    <div class="rowitem" style="cursor:default;">
      <span class="row-main">
        <span class="row-title" style="display:block;"><?= e($c['institution']) ?></span>
        <span class="row-sub" style="display:block;"><?= e($c['phone']) ?></span>
      </span>
      <form method="post" action="contacts.php" data-confirm="Remove this contact from the passenger portal?" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $c['contact_id'] ?>">
        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
      </form>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/footer.php'; ?>
