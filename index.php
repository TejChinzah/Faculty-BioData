<?php
require_once __DIR__ . '/includes/config.php';
$pageTitle = 'Home';

// Fetch stats
$totalFaculty = $pdo->query("SELECT COUNT(*) FROM faculty WHERE status = 'Active'")->fetchColumn();
$totalDepts = $pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn();
$totalPubs = $pdo->query("SELECT COUNT(*) FROM publications")->fetchColumn();
$totalProjects = $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'Ongoing'")->fetchColumn();

// Featured faculty (most publications or newest)
$featured = $pdo->query("
    SELECT f.*, d.name as dept_name, d.code as dept_code,
           COUNT(DISTINCT p.id) as pub_count
    FROM faculty f
    LEFT JOIN departments d ON d.id = f.department_id
    LEFT JOIN publications p ON p.faculty_id = f.id
    WHERE f.status = 'Active'
    GROUP BY f.id
    ORDER BY pub_count DESC, f.date_of_joining DESC
    LIMIT 6
")->fetchAll();

// All departments with faculty count
$departments = $pdo->query("
    SELECT d.*, COUNT(DISTINCT f.id) as faculty_count
    FROM departments d
    LEFT JOIN faculty f ON f.department_id = d.id AND f.status = 'Active'
    GROUP BY d.id
    ORDER BY faculty_count DESC
    LIMIT 8
")->fetchAll();

// Recent publications
$recent_pubs = $pdo->query("
    SELECT p.*, CONCAT(f.salutation, ' ', f.first_name, ' ', f.last_name) as faculty_name, f.id as fid
    FROM publications p
    JOIN faculty f ON f.id = p.faculty_id
    ORDER BY p.year DESC, p.id DESC
    LIMIT 4
")->fetchAll();

// Dept icons map
$deptIcons = [
    'CSE' => 'fas fa-laptop-code',
    'ECE' => 'fas fa-microchip',
    'ME'  => 'fas fa-cogs',
    'CE'  => 'fas fa-hard-hat',
    'EE'  => 'fas fa-bolt',
    'IT'  => 'fas fa-network-wired',
    'MATH'=> 'fas fa-calculator',
    'PHY' => 'fas fa-atom',
];
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<style>
body { padding-top: 0; }
.reveal { opacity: 0; transform: translateY(30px); transition: all 0.7s cubic-bezier(0.4,0,0.2,1); }
.reveal.revealed { opacity: 1; transform: translateY(0); }
</style>

<!-- Hero -->
<section class="hero">
    <div class="hero-bg"></div>
    <div class="hero-circuit"></div>
    <div class="container">
        <div class="hero-content">
            <div class="hero-badge">
                <span>Mizoram University — Academic Excellence</span>
            </div>
            <h1 class="hero-title">
                Faculty<br>
                <span class="accent">Information</span><br>
                System
            </h1>
            <p class="hero-subtitle">
                Discover the brilliant minds shaping the future of technology at MZU — explore faculty profiles, research, publications and academic achievements.
            </p>
            <div class="hero-actions">
                <a href="<?= BASE_URL ?>/faculty.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-users"></i> Explore Faculty
                </a>
                <a href="<?= BASE_URL ?>/research.php" class="btn btn-outline btn-lg">
                    <i class="fas fa-flask"></i> Research Areas
                </a>
            </div>

            <!-- Stats Bar -->
            <div class="stats-bar reveal">
                <div class="stat-item">
                    <span class="stat-number" data-count="<?= $totalFaculty ?>"><?= $totalFaculty ?></span>
                    <span class="stat-label">Active Faculty</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number" data-count="<?= $totalDepts ?>"><?= $totalDepts ?></span>
                    <span class="stat-label">Departments</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number" data-count="<?= $totalPubs ?>"><?= $totalPubs ?></span>
                    <span class="stat-label">Publications</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number" data-count="<?= $totalProjects ?>"><?= $totalProjects ?></span>
                    <span class="stat-label">Active Projects</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Departments -->
<section class="section">
    <div class="container">
        <div class="section-header reveal">
            <div class="section-tag"><i class="fas fa-building"></i> Explore</div>
            <h2 class="section-title">Academic Departments</h2>
            <p class="section-desc">World-class departments producing next-gen engineers and researchers.</p>
        </div>
        <div class="dept-grid">
            <?php foreach ($departments as $i => $dept): ?>
            <a href="<?= BASE_URL ?>/faculty.php?dept=<?= urlencode($dept['code']) ?>" class="dept-card reveal" style="animation-delay: <?= $i * 60 ?>ms">
                <div class="dept-icon">
                    <i class="<?= $deptIcons[$dept['code']] ?? 'fas fa-graduation-cap' ?>"></i>
                </div>
                <div class="dept-code"><?= sanitize($dept['code']) ?></div>
                <div class="dept-name"><?= sanitize($dept['name']) ?></div>
                <div class="dept-count">
                    <i class="fas fa-users"></i>
                    <?= $dept['faculty_count'] ?> Faculty Member<?= $dept['faculty_count'] != 1 ? 's' : '' ?>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Faculty -->
<section class="section" style="background: linear-gradient(180deg, transparent 0%, rgba(0,200,83,0.03) 50%, transparent 100%);">
    <div class="container">
        <div class="section-header reveal">
            <div class="section-tag"><i class="fas fa-star"></i> Spotlight</div>
            <h2 class="section-title">Featured Faculty</h2>
            <p class="section-desc">Meet some of our distinguished faculty members leading innovation and research.</p>
        </div>
        <div class="faculty-grid">
            <?php foreach ($featured as $i => $f): ?>
            <?php
            $initials = strtoupper(substr($f['first_name'], 0, 1) . substr($f['last_name'], 0, 1));
            $areas = $pdo->prepare("SELECT area FROM research_areas WHERE faculty_id = ? LIMIT 3");
            $areas->execute([$f['id']]);
            $areaList = $areas->fetchAll(PDO::FETCH_COLUMN);
            ?>
            <a href="<?= BASE_URL ?>/faculty-profile.php?id=<?= $f['id'] ?>" class="faculty-card reveal" style="animation-delay: <?= $i * 80 ?>ms">
                <div class="faculty-card-header">
                    <?php if ($f['photo'] && file_exists(UPLOAD_PATH . $f['photo'])): ?>
                        <img src="<?= UPLOAD_URL . sanitize($f['photo']) ?>" alt="" class="faculty-photo">
                    <?php else: ?>
                        <div class="faculty-photo-placeholder"><?= $initials ?></div>
                    <?php endif; ?>
                    <div class="faculty-card-meta">
                        <div class="faculty-card-name"><?= sanitize($f['salutation'] . ' ' . $f['first_name'] . ' ' . $f['last_name']) ?></div>
                        <div class="faculty-card-designation"><?= sanitize($f['designation']) ?></div>
                        <div class="faculty-card-dept"><i class="fas fa-building"></i> <?= sanitize($f['dept_code'] ?? 'N/A') ?></div>
                    </div>
                </div>
                <div class="faculty-card-body">
                    <?php if (!empty($areaList)): ?>
                    <div class="faculty-card-tags">
                        <?php foreach ($areaList as $area): ?>
                        <span class="tag"><?= sanitize($area) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div class="faculty-card-contact">
                        <?php if ($f['email']): ?>
                        <span><i class="fas fa-envelope"></i> <?= sanitize($f['email']) ?></span>
                        <?php endif; ?>
                        <?php if ($f['pub_count'] > 0): ?>
                        <span><i class="fas fa-book"></i> <?= $f['pub_count'] ?> Publication<?= $f['pub_count'] != 1 ? 's' : '' ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <div style="text-align:center; margin-top: 40px;">
            <a href="<?= BASE_URL ?>/faculty.php" class="btn btn-outline">
                <i class="fas fa-users"></i> View All Faculty
            </a>
        </div>
    </div>
</section>

<!-- Recent Publications -->
<?php if (!empty($recent_pubs)): ?>
<section class="section">
    <div class="container">
        <div class="section-header reveal">
            <div class="section-tag"><i class="fas fa-book-open"></i> Research</div>
            <h2 class="section-title">Recent Publications</h2>
            <p class="section-desc">Latest research outputs from our faculty members.</p>
        </div>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 18px;">
            <?php foreach ($recent_pubs as $i => $pub): ?>
            <div class="pub-card reveal" style="animation-delay: <?= $i * 80 ?>ms">
                <div class="pub-type"><?= sanitize($pub['type']) ?> <?= $pub['year'] ? '· ' . $pub['year'] : '' ?></div>
                <div class="pub-title"><?= sanitize($pub['title']) ?></div>
                <div class="pub-meta" style="margin-top:8px;">
                    <a href="<?= BASE_URL ?>/faculty-profile.php?id=<?= $pub['fid'] ?>" style="color:var(--green-primary);">
                        <i class="fas fa-user"></i> <?= sanitize($pub['faculty_name']) ?>
                    </a>
                </div>
                <?php if ($pub['journal_conference']): ?>
                <div class="pub-meta" style="margin-top:4px;"><?= sanitize($pub['journal_conference']) ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <div style="text-align:center; margin-top: 32px;">
            <a href="<?= BASE_URL ?>/publications.php" class="btn btn-outline">
                <i class="fas fa-book-open"></i> All Publications
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- CTA -->
<section class="section-sm">
    <div class="container">
        <div class="card" style="padding: 56px; text-align: center; background: linear-gradient(135deg, rgba(0,200,83,0.08), rgba(0,150,45,0.04)); border-color: var(--border-strong);">
            <div class="section-tag" style="justify-content:center; margin-bottom: 16px;">
                <i class="fas fa-shield-alt"></i> Admin Access
            </div>
            <h2 style="font-family: var(--font-display); font-size: 32px; font-weight: 800; margin-bottom: 12px;">
                Manage Faculty Data
            </h2>
            <p style="color: var(--text-secondary); margin-bottom: 28px; max-width: 400px; margin-left: auto; margin-right: auto;">
                Authorized administrators can add, edit, or remove faculty information and manage all records.
            </p>
            <a href="<?= BASE_URL ?>/admin/login.php" class="btn btn-primary btn-lg">
                <i class="fas fa-lock"></i> Admin Login
            </a>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Trigger scroll reveal on page load for elements in view
    setTimeout(() => {
        document.querySelectorAll('.reveal').forEach(el => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight) el.classList.add('revealed');
        });
    }, 100);
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
