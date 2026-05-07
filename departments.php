<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = 'Departments';

$departments = $pdo->query("
    SELECT d.*,
           COUNT(DISTINCT f.id) as faculty_count,
           COUNT(DISTINCT p.id) as pub_count
    FROM departments d
    LEFT JOIN faculty f ON f.department_id = d.id AND f.status = 'Active'
    LEFT JOIN publications p ON p.faculty_id = f.id
    GROUP BY d.id
    ORDER BY d.name
")->fetchAll();

$deptIcons = [
    'CSE'=>'fas fa-laptop-code','ECE'=>'fas fa-microchip','ME'=>'fas fa-cogs',
    'CE'=>'fas fa-hard-hat','EE'=>'fas fa-bolt','IT'=>'fas fa-network-wired',
    'MATH'=>'fas fa-calculator','PHY'=>'fas fa-atom',
];
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <div class="breadcrumb"><a href="<?= BASE_URL ?>">Home</a> <i class="fas fa-chevron-right"></i> <span>Departments</span></div>
            <h1 style="font-family:var(--font-display);font-size:clamp(32px,5vw,56px);font-weight:800;margin-bottom:12px;">
                Academic <span style="background:linear-gradient(135deg,var(--green-primary),var(--green-light));-webkit-background-clip:text;-webkit-text-fill-color:transparent;">Departments</span>
            </h1>
            <p style="color:var(--text-secondary);font-size:16px;">Explore our <?= count($departments) ?> specialized engineering and science departments.</p>
        </div>
    </div>
</div>

<div class="container section-sm">
    <div class="dept-grid">
        <?php foreach ($departments as $d): ?>
        <a href="<?= BASE_URL ?>/faculty.php?dept=<?= urlencode($d['code']) ?>" class="dept-card">
            <div class="dept-icon">
                <i class="<?= $deptIcons[$d['code']] ?? 'fas fa-graduation-cap' ?>"></i>
            </div>
            <div class="dept-code"><?= sanitize($d['code']) ?></div>
            <div class="dept-name"><?= sanitize($d['name']) ?></div>
            <?php if ($d['description']): ?>
            <p style="font-size:12px; color:var(--text-muted); margin-bottom:16px; line-height:1.5;"><?= sanitize($d['description']) ?></p>
            <?php endif; ?>
            <div style="display:flex; gap:16px;">
                <div class="dept-count"><i class="fas fa-users"></i> <?= $d['faculty_count'] ?> Faculty</div>
                <div class="dept-count"><i class="fas fa-book"></i> <?= $d['pub_count'] ?> Publications</div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
