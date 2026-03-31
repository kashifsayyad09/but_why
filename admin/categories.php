<?php
require_once '../config/database.php';
require_once '../includes/functions.php';
requireAdmin();

$db = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCsrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name  = sanitize($_POST['name'] ?? '');
        $icon  = sanitize($_POST['icon'] ?? '📁');
        $color = sanitize($_POST['color'] ?? '#6366f1');
        $desc  = sanitize($_POST['description'] ?? '');
        if ($name) {
            $slug = slugify($name);
            $db->insert('categories', ['name'=>$name,'slug'=>$slug,'icon'=>$icon,'color'=>$color,'description'=>$desc]);
            $msg = "Category '$name' added.";
        }
    } elseif ($action === 'edit') {
        $id    = intval($_POST['cat_id']);
        $name  = sanitize($_POST['name'] ?? '');
        $icon  = sanitize($_POST['icon'] ?? '📁');
        $color = sanitize($_POST['color'] ?? '#6366f1');
        $desc  = sanitize($_POST['description'] ?? '');
        $active = intval($_POST['is_active'] ?? 1);
        if ($name && $id) {
            $db->execute("UPDATE categories SET name=?,icon=?,color=?,description=?,is_active=? WHERE id=?",
                [$name,$icon,$color,$desc,$active,$id]);
            $msg = "Category updated.";
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['cat_id']);
        $count = $db->fetchOne("SELECT COUNT(*) as cnt FROM posts WHERE category_id=?", [$id])['cnt'];
        if ($count > 0) { $err = "Cannot delete: $count posts use this category."; }
        else { $db->execute("DELETE FROM categories WHERE id=?", [$id]); $msg = "Category deleted."; }
    }
}

$categories = $db->fetchAll(
    "SELECT c.*, (SELECT COUNT(*) FROM posts WHERE category_id=c.id AND status='published') as post_count FROM categories c ORDER BY c.name"
);
$csrf_token = generateCsrf();
include 'header-admin.php';
?>

<div class="admin-page-header">
  <h1>📁 Categories</h1>
  <button class="btn btn-primary" onclick="document.getElementById('add-modal').style.display='flex'">+ Add Category</button>
</div>

<?php if (isset($msg)): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if (isset($err)): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="table-wrap">
  <table class="admin-table">
    <thead>
      <tr><th>#</th><th>Icon</th><th>Name</th><th>Slug</th><th>Color</th><th>Posts</th><th>Status</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php foreach ($categories as $cat): ?>
      <tr>
        <td><?= $cat['id'] ?></td>
        <td style="font-size:1.5rem"><?= htmlspecialchars($cat['icon']) ?></td>
        <td><strong><?= htmlspecialchars($cat['name']) ?></strong></td>
        <td><code style="font-size:.8rem"><?= htmlspecialchars($cat['slug']) ?></code></td>
        <td><span style="display:inline-block;width:24px;height:24px;border-radius:50%;background:<?= htmlspecialchars($cat['color']) ?>"></span> <?= htmlspecialchars($cat['color']) ?></td>
        <td><?= $cat['post_count'] ?></td>
        <td><span class="status-badge <?= $cat['is_active'] ? 'status-published' : 'status-rejected' ?>"><?= $cat['is_active'] ? 'Active' : 'Hidden' ?></span></td>
        <td>
          <div class="action-btns">
            <button class="btn-action edit" onclick='editCategory(<?= json_encode($cat) ?>)' title="Edit">✏️</button>
            <form method="POST" style="display:inline">
              <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
              <button type="submit" class="btn-action delete" onclick="return confirm('Delete this category?')" title="Delete">🗑️</button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<!-- Add Modal -->
<div id="add-modal" class="modal-overlay" style="display:none">
  <div class="modal-box">
    <div class="modal-header"><h3>Add Category</h3><button onclick="this.closest('.modal-overlay').style.display='none'">✕</button></div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
      <input type="hidden" name="action" value="add">
      <div class="form-group"><label>Name *</label><input type="text" name="name" required></div>
      <div class="form-group"><label>Icon (Emoji)</label><input type="text" name="icon" value="📁" maxlength="5"></div>
      <div class="form-group"><label>Color</label><input type="color" name="color" value="#6366f1"></div>
      <div class="form-group"><label>Description</label><textarea name="description" rows="3"></textarea></div>
      <button type="submit" class="btn btn-primary btn-full">Add Category</button>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div id="edit-modal" class="modal-overlay" style="display:none">
  <div class="modal-box">
    <div class="modal-header"><h3>Edit Category</h3><button onclick="this.closest('.modal-overlay').style.display='none'">✕</button></div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="cat_id" id="edit-cat-id">
      <div class="form-group"><label>Name *</label><input type="text" name="name" id="edit-name" required></div>
      <div class="form-group"><label>Icon (Emoji)</label><input type="text" name="icon" id="edit-icon" maxlength="5"></div>
      <div class="form-group"><label>Color</label><input type="color" name="color" id="edit-color"></div>
      <div class="form-group"><label>Description</label><textarea name="description" id="edit-desc" rows="3"></textarea></div>
      <div class="form-group"><label>Status</label>
        <select name="is_active" id="edit-active">
          <option value="1">Active</option>
          <option value="0">Hidden</option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-full">Save Changes</button>
    </form>
  </div>
</div>

<style>
.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.7); z-index: 1000; display: flex; align-items: center; justify-content: center; }
.modal-box { background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px; padding: 2rem; width: 100%; max-width: 480px; max-height: 90vh; overflow-y: auto; }
.modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
.modal-header h3 { font-size: 1.2rem; font-weight: 700; color: var(--text); margin: 0; }
.modal-header button { background: none; border: none; font-size: 1.2rem; cursor: pointer; color: var(--text-muted); }
.form-group { margin-bottom: 1rem; }
.form-group label { display: block; font-size: .88rem; font-weight: 600; color: var(--text-muted); margin-bottom: .35rem; }
.form-group input, .form-group textarea, .form-group select { width: 100%; padding: .6rem .9rem; background: var(--bg); border: 1px solid var(--border); border-radius: 8px; color: var(--text); font-size: .9rem; }
.form-group input[type="color"] { padding: .2rem .4rem; height: 40px; cursor: pointer; }
</style>
<script>
function editCategory(cat) {
    document.getElementById('edit-cat-id').value = cat.id;
    document.getElementById('edit-name').value = cat.name;
    document.getElementById('edit-icon').value = cat.icon;
    document.getElementById('edit-color').value = cat.color;
    document.getElementById('edit-desc').value = cat.description || '';
    document.getElementById('edit-active').value = cat.is_active;
    document.getElementById('edit-modal').style.display = 'flex';
}
document.querySelectorAll('.modal-overlay').forEach(m => m.addEventListener('click', e => { if(e.target===m) m.style.display='none'; }));
</script>
<?php include 'footer-admin.php'; ?>
