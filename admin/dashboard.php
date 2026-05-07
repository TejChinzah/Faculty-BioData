<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Dashboard';
$breadcrumbs = [['label' => 'Admin'], ['label' => 'Dashboard']];

$stats = [
    'total_faculty' => $pdo->query("SELECT COUNT(*) FROM faculty")->fetchColumn(),
    'active_faculty' => $pdo->query("SELECT COUNT(*) FROM faculty WHERE status='Active'")->fetchColumn(),
    'departments' => $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn(),
    'publications' => $pdo->query("SELECT COUNT(*) FROM publications")->fetchColumn(),
    'projects' => $pdo->query("SELECT COUNT(*) FROM projects WHERE status='Ongoing'")->fetchColumn(),
    'awards' => $pdo->query("SELECT COUNT(*) FROM awards")->fetchColumn(),
];

$deptStats = $pdo->query("
    SELECT d.name, d.code, COUNT(f.id) as count
    FROM departments d
    LEFT JOIN faculty f ON f.department_id = d.id AND f.status = 'Active'
    GROUP BY d.id ORDER BY count DESC LIMIT 6
")->fetchAll();

$recentFaculty = $pdo->query("
    SELECT f.*, d.code as dept_code
    FROM faculty f
    LEFT JOIN departments d ON d.id = f.department_id
    ORDER BY f.created_at DESC LIMIT 5
")->fetchAll();

$recentPubs = $pdo->query("
    SELECT p.title, p.year, p.type, CONCAT(f.salutation,' ',f.first_name,' ',f.last_name) as fname
    FROM publications p JOIN faculty f ON f.id = p.faculty_id
    ORDER BY p.id DESC LIMIT 5
")->fetchAll();
?>
<?php include __DIR__ . '/admin-header.php'; ?>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <i class="stat-card-bg-icon fas fa-users"></i>
        <div class="stat-card-icon"><i class="fas fa-users"></i></div>
        <div class="stat-card-value" data-count="<?= $stats['total_faculty'] ?>"><?= $stats['total_faculty'] ?></div>
        <div class="stat-card-label">Total Faculty</div>
    </div>
    <div class="stat-card">
        <i class="stat-card-bg-icon fas fa-user-check"></i>
        <div class="stat-card-icon"><i class="fas fa-user-check"></i></div>
        <div class="stat-card-value" data-count="<?= $stats['active_faculty'] ?>"><?= $stats['active_faculty'] ?></div>
        <div class="stat-card-label">Active Faculty</div>
    </div>
    <div class="stat-card">
        <i class="stat-card-bg-icon fas fa-building"></i>
        <div class="stat-card-icon"><i class="fas fa-building"></i></div>
        <div class="stat-card-value" data-count="<?= $stats['departments'] ?>"><?= $stats['departments'] ?></div>
        <div class="stat-card-label">Departments</div>
    </div>
    <div class="stat-card">
        <i class="stat-card-bg-icon fas fa-book-open"></i>
        <div class="stat-card-icon"><i class="fas fa-book-open"></i></div>
        <div class="stat-card-value" data-count="<?= $stats['publications'] ?>"><?= $stats['publications'] ?></div>
        <div class="stat-card-label">Publications</div>
    </div>
    <div class="stat-card">
        <i class="stat-card-bg-icon fas fa-project-diagram"></i>
        <div class="stat-card-icon"><i class="fas fa-project-diagram"></i></div>
        <div class="stat-card-value" data-count="<?= $stats['projects'] ?>"><?= $stats['projects'] ?></div>
        <div class="stat-card-label">Ongoing Projects</div>
    </div>
    <div class="stat-card">
        <i class="stat-card-bg-icon fas fa-award"></i>
        <div class="stat-card-icon"><i class="fas fa-award"></i></div>
        <div class="stat-card-value" data-count="<?= $stats['awards'] ?>"><?= $stats['awards'] ?></div>
        <div class="stat-card-label">Awards</div>
    </div>
</div>

<div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px; margin-bottom:20px;">

    <!-- Recent Faculty -->
    <div class="table-wrapper">
        <div class="table-header">
            <h3>Recent Faculty Added</h3>
            <a href="<?= BASE_URL ?>/admin/faculty.php" class="btn btn-ghost btn-sm">View All</a>
        </div>
        <table class="data-table">
            <thead><tr>
                <th>Faculty</th>
                <th>Dept</th>
                <th>Status</th>
                <th></th>
            </tr></thead>
            <tbody>
                <?php foreach ($recentFaculty as $f): ?>
                <?php $init = strtoupper(substr($f['first_name'],0,1).substr($f['last_name'],0,1)); ?>
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <?php if ($f['photo'] && file_exists(UPLOAD_PATH . $f['photo'])): ?>
                            <img src="<?= UPLOAD_URL . sanitize($f['photo']) ?>" class="faculty-mini-photo" alt="">
                            <?php else: ?>
                            <div class="faculty-mini-placeholder"><?= $init ?></div>
                            <?php endif; ?>
                            <div>
                                <div class="td-name"><?= sanitize($f['salutation'].' '.$f['first_name'].' '.$f['last_name']) ?></div>
                                <div class="td-id"><?= sanitize($f['designation']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= sanitize($f['dept_code'] ?? '–') ?></td>
                    <td><span class="status-badge <?= $f['status']==='Active'?'status-active':'status-leave' ?>"><?= sanitize($f['status']) ?></span></td>
                    <td>
                        <div class="action-btns">
                            <a href="<?= BASE_URL ?>/faculty-profile.php?id=<?= $f['id'] ?>" target="_blank" class="action-btn view-btn"><i class="fas fa-eye"></i></a>
                            <a href="<?= BASE_URL ?>/admin/edit-faculty.php?id=<?= $f['id'] ?>" class="action-btn"><i class="fas fa-edit"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Dept Distribution -->
    <div class="table-wrapper">
        <div class="table-header">
            <h3>Faculty by Department</h3>
            <a href="<?= BASE_URL ?>/admin/departments.php" class="btn btn-ghost btn-sm">Manage</a>
        </div>
        <div style="padding:20px;">
            <?php foreach ($deptStats as $d): ?>
            <div style="margin-bottom:16px;">
                <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:6px;">
                    <span style="color:var(--text-secondary); font-weight:500;"><?= sanitize($d['name']) ?></span>
                    <span style="color:var(--green-primary); font-weight:700;"><?= $d['count'] ?></span>
                </div>
                <div style="height:6px; background:var(--bg-card2); border-radius:3px; overflow:hidden;">
                    <div style="height:100%; width:<?= $stats['active_faculty'] > 0 ? round(($d['count']/$stats['active_faculty'])*100) : 0 ?>%; background:linear-gradient(90deg, var(--green-dark), var(--green-primary)); border-radius:3px; transition:width 1s ease;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Recent Publications -->
<div class="table-wrapper">
    <div class="table-header">
        <h3>Recent Publications</h3>
        <a href="<?= BASE_URL ?>/admin/publications.php" class="btn btn-ghost btn-sm">View All</a>
    </div>
    <table class="data-table">
        <thead><tr>
            <th>Title</th>
            <th>Type</th>
            <th>Year</th>
            <th>Faculty</th>
        </tr></thead>
        <tbody>
            <?php foreach ($recentPubs as $p): ?>
            <tr>
                <td style="max-width:300px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:var(--text-primary);"><?= sanitize($p['title']) ?></td>
                <td><?= sanitize($p['type']) ?></td>
                <td><?= $p['year'] ?></td>
                <td style="color:var(--green-primary);"><?= sanitize($p['fname']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Quick Actions -->
<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap:14px; margin-top:24px;">
    <?php $quickActions = [
        ['icon'=>'fas fa-user-plus','label'=>'Add Faculty','url'=>'add-faculty.php','color'=>'var(--green-primary)'],
        ['icon'=>'fas fa-building','label'=>'Departments','url'=>'departments.php','color'=>'#29b6f6'],
        ['icon'=>'fas fa-book-open','label'=>'Publications','url'=>'publications.php','color'=>'#ab47bc'],
        ['icon'=>'fas fa-project-diagram','label'=>'Projects','url'=>'projects.php','color'=>'#ff9800'],
        ['icon'=>'fas fa-key','label'=>'Change Password','url'=>'change-password.php','color'=>'#f44336'],
        ['icon'=>'fas fa-eye','label'=>'View Site','url'=>BASE_URL.'/index.php','color'=>'#66bb6a'],
    ]; ?>
    <?php foreach ($quickActions as $a): ?>
    <a href="<?= $a['url'] ?>" style="background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); padding:20px; text-align:center; transition:var(--transition); display:block; text-decoration:none;" onmouseover="this.style.borderColor=this.dataset.c;this.style.transform='translateY(-3px)'" onmouseout="this.style.borderColor='';this.style.transform=''" data-c="<?= $a['color'] ?>">
        <i class="<?= $a['icon'] ?>" style="font-size:24px; color:<?= $a['color'] ?>; display:block; margin-bottom:10px;"></i>
        <div style="font-size:12px; font-weight:600; color:var(--text-secondary);"><?= $a['label'] ?></div>
    </a>
    <?php endforeach; ?>
</div>

<?php include __DIR__ . '/admin-footer.php'; ?>
