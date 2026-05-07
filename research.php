<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = 'Research';

$areas = $pdo->query("
    SELECT ra.area, ra.type, COUNT(*) as count
    FROM research_areas ra
    JOIN faculty f ON f.id = ra.faculty_id AND f.status = 'Active'
    GROUP BY ra.area, ra.type
    ORDER BY count DESC, ra.area
")->fetchAll();

$ongoing = $pdo->query("
    SELECT pr.*, CONCAT(f.salutation,' ',f.first_name,' ',f.last_name) as faculty_name, f.id as fid, d.code as dept
    FROM projects pr
    JOIN faculty f ON f.id = pr.faculty_id
    LEFT JOIN departments d ON d.id = f.department_id
    WHERE pr.status = 'Ongoing'
    ORDER BY pr.start_date DESC
    LIMIT 10
")->fetchAll();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="page-header">
    <div class="container">
        <div class="page-header-content">
            <div class="breadcrumb"><a href="<?= BASE_URL ?>">Home</a> <i class="fas fa-chevron-right"></i> <span>Research</span></div>
            <h1 style="font-family:var(--font-display);font-size:clamp(32px,5vw,56px);font-weight:800;margin-bottom:12px;">
                Research <span style="background:linear-gradient(135deg,var(--green-primary),var(--green-light));-webkit-background-clip:text;-webkit-text-fill-color:transparent;">Areas</span>
            </h1>
            <p style="color:var(--text-secondary);">Explore the cutting-edge research areas and ongoing funded projects at MZU.</p>
        </div>
    </div>
</div>

<div class="container section-sm">
    <?php
    $specializations = array_filter($areas, fn($a) => $a['type'] === 'Specialization');
    $interests = array_filter($areas, fn($a) => $a['type'] === 'Research Interest');
    ?>

    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 28px; margin-bottom: 48px;">
        <div class="info-section">
            <div class="info-section-title"><i class="fas fa-star"></i> Areas of Specialization</div>
            <div class="tag-cloud">
                <?php foreach ($specializations as $a): ?>
                <a href="<?= BASE_URL ?>/faculty.php?q=<?= urlencode($a['area']) ?>" class="tag-cloud-item" style="background:rgba(0,200,83,0.12); border-color:var(--border-strong);">
                    <?= sanitize($a['area']) ?> <span style="font-size:10px; opacity:0.6;">(<?= $a['count'] ?>)</span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="info-section">
            <div class="info-section-title"><i class="fas fa-flask"></i> Research Interests</div>
            <div class="tag-cloud">
                <?php foreach ($interests as $a): ?>
                <a href="<?= BASE_URL ?>/faculty.php?q=<?= urlencode($a['area']) ?>" class="tag-cloud-item">
                    <?= sanitize($a['area']) ?> <span style="font-size:10px; opacity:0.6;">(<?= $a['count'] ?>)</span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($ongoing)): ?>
    <div class="section-header">
        <div class="section-tag"><i class="fas fa-project-diagram"></i> Active</div>
        <h2 class="section-title" style="font-size:32px;">Ongoing Projects</h2>
    </div>
    <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap:18px;">
        <?php foreach ($ongoing as $proj): ?>
        <div style="background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius-lg); padding:24px; border-top:3px solid var(--green-primary);">
            <div style="font-size:15px; font-weight:600; color:var(--text-primary); margin-bottom:12px;"><?= sanitize($proj['title']) ?></div>
            <div style="display:flex; flex-direction:column; gap:6px; font-size:12px; color:var(--text-muted);">
                <?php if ($proj['funding_agency']): ?>
                <span><i class="fas fa-building" style="color:var(--green-dark); width:14px;"></i> <?= sanitize($proj['funding_agency']) ?></span>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/faculty-profile.php?id=<?= $proj['fid'] ?>" style="color:var(--green-primary);">
                    <i class="fas fa-user-tie" style="width:14px;"></i> <?= sanitize($proj['faculty_name']) ?>
                </a>
                <?php if ($proj['amount']): ?>
                <span><i class="fas fa-rupee-sign" style="color:var(--green-dark); width:14px;"></i> ₹<?= number_format($proj['amount']) ?></span>
                <?php endif; ?>
                <?php if ($proj['start_date']): ?>
                <span><i class="fas fa-calendar" style="color:var(--green-dark); width:14px;"></i> Since <?= date('M Y', strtotime($proj['start_date'])) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
