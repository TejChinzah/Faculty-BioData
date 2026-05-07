<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Departments';
$breadcrumbs = [['label'=>'Admin','url'=>'dashboard.php'],['label'=>'Departments']];

// Handle add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $pdo->prepare("INSERT INTO departments (name,code,description) VALUES (?,?,?)")
            ->execute([trim($_POST['name']), strtoupper(trim($_POST['code'])), trim($_POST['description']??'')]);
        header('Location: departments.php?msg=added'); exit;
    } elseif ($_POST['action'] === 'edit') {
        $pdo->prepare("UPDATE departments SET name=?,code=?,description=? WHERE id=?")
            ->execute([trim($_POST['name']), strtoupper(trim($_POST['code'])), trim($_POST['description']??''), (int)$_POST['dept_id']]);
        header('Location: departments.php?msg=updated'); exit;
    }
}
if (isset($_GET['delete'])) {
    $pdo->prepare("DELETE FROM departments WHERE id=?")->execute([(int)$_GET['delete']]);
    header('Location: departments.php?msg=deleted'); exit;
}

$departments = $pdo->query("SELECT d.*, COUNT(f.id) as faculty_count FROM departments d LEFT JOIN faculty f ON f.department_id = d.id GROUP BY d.id ORDER BY d.name")->fetchAll();
$msg = $_GET['msg'] ?? '';
?>
<?php include __DIR__ . '/admin-header.php'; ?>

<?php if ($msg): ?>
<div class="alert alert-success" data-auto-dismiss><i class="fas fa-check-circle"></i> Department <?= $msg ?> successfully.</div>
<?php endif; ?>

<div style="display:flex; gap:20px; align-items:flex-start; flex-wrap:wrap;">
    <!-- Add Department Form -->
    <div class="form-card" style="width:360px; flex-shrink:0;">
        <div class="form-card-header"><i class="fas fa-plus-circle"></i><h3>Add Department</h3></div>
        <div class="form-body">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="form-group" style="margin-bottom:16px;"><label class="form-label">Department Name <span class="req">*</span></label><input type="text" name="name" class="form-input" placeholder="Full department name" required></div>
                <div class="form-group" style="margin-bottom:16px;"><label class="form-label">Code <span class="req">*</span></label><input type="text" name="code" class="form-input" placeholder="e.g. CSE, ECE" required></div>
                <div class="form-group" style="margin-bottom:20px;"><label class="form-label">Description</label><textarea name="description" class="form-textarea" rows="3" placeholder="Brief description..."></textarea></div>
                <button type="submit" class="btn btn-primary btn-block"><i class="fas fa-plus"></i> Add Department</button>
            </form>
        </div>
    </div>

    <!-- Departments List -->
    <div class="table-wrapper" style="flex:1; min-width:300px;">
        <div class="table-header"><h3>All Departments (<?= count($departments) ?>)</h3></div>
        <table class="data-table">
            <thead><tr><th>Code</th><th>Name</th><th>Faculty</th><th>Description</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($departments as $d): ?>
                <tr>
                    <td><span style="font-family:var(--font-display);font-weight:800;color:var(--green-primary);"><?= sanitize($d['code']) ?></span></td>
                    <td style="font-weight:600;color:var(--text-primary);"><?= sanitize($d['name']) ?></td>
                    <td><?= $d['faculty_count'] ?></td>
                    <td style="font-size:12px;color:var(--text-muted);max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= sanitize($d['description']) ?></td>
                    <td>
                        <div class="action-btns">
                            <button onclick="editDept(<?= $d['id'] ?>,'<?= addslashes($d['name']) ?>','<?= $d['code'] ?>','<?= addslashes($d['description']) ?>')" class="action-btn"><i class="fas fa-edit"></i></button>
                            <a href="departments.php?delete=<?= $d['id'] ?>" class="action-btn danger confirm-delete"><i class="fas fa-trash"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-overlay" id="editModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Edit Department</div>
            <button class="modal-close">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="dept_id" id="editDeptId">
            <div class="modal-body">
                <div class="form-group" style="margin-bottom:16px;"><label class="form-label">Name</label><input type="text" name="name" id="editName" class="form-input" required></div>
                <div class="form-group" style="margin-bottom:16px;"><label class="form-label">Code</label><input type="text" name="code" id="editCode" class="form-input" required></div>
                <div class="form-group"><label class="form-label">Description</label><textarea name="description" id="editDesc" class="form-textarea" rows="3"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>

<script>
function editDept(id, name, code, desc) {
    document.getElementById('editDeptId').value = id;
    document.getElementById('editName').value = name;
    document.getElementById('editCode').value = code;
    document.getElementById('editDesc').value = desc;
    document.getElementById('editModal').classList.add('open');
}
document.querySelectorAll('.modal-close').forEach(btn => btn.addEventListener('click', () => btn.closest('.modal-overlay').classList.remove('open')));
</script>

<?php include __DIR__ . '/admin-footer.php'; ?>
