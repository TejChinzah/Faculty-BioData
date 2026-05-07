<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();
$pageTitle = 'Add Faculty';
$breadcrumbs = [['label'=>'Admin','url'=>'dashboard.php'],['label'=>'Faculty','url'=>'faculty.php'],['label'=>'Add New']];

$departments = $pdo->query("SELECT * FROM departments ORDER BY name")->fetchAll();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic validation
    $required = ['first_name','last_name','email','designation','faculty_id'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) $errors[] = "Field '$field' is required.";
    }

    // Check email uniqueness
    if (!empty($_POST['email'])) {
        $chk = $pdo->prepare("SELECT id FROM faculty WHERE email = ?");
        $chk->execute([trim($_POST['email'])]);
        if ($chk->fetch()) $errors[] = "Email already exists.";
    }

    if (empty($errors)) {
        // Insert faculty
        $stmt = $pdo->prepare("INSERT INTO faculty (faculty_id,salutation,first_name,last_name,email,phone,alternate_phone,
            date_of_birth,gender,department_id,designation,date_of_joining,date_of_retirement,employment_type,
            office_room,website_url,bio,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->execute([
            trim($_POST['faculty_id']),
            $_POST['salutation'] ?? 'Dr.',
            trim($_POST['first_name']),
            trim($_POST['last_name']),
            trim($_POST['email']),
            trim($_POST['phone'] ?? ''),
            trim($_POST['alternate_phone'] ?? ''),
            $_POST['date_of_birth'] ?: null,
            $_POST['gender'] ?? null,
            $_POST['department_id'] ?: null,
            $_POST['designation'],
            $_POST['date_of_joining'] ?: null,
            $_POST['date_of_retirement'] ?: null,
            $_POST['employment_type'] ?? 'Regular',
            trim($_POST['office_room'] ?? ''),
            trim($_POST['website_url'] ?? ''),
            trim($_POST['bio'] ?? ''),
            $_POST['status'] ?? 'Active',
        ]);
        $fid = $pdo->lastInsertId();

        // Handle photo upload
        if (!empty($_FILES['photo']['name'])) {
            $photoName = uploadPhoto($_FILES['photo'], $fid);
            if ($photoName) {
                $pdo->prepare("UPDATE faculty SET photo = ? WHERE id = ?")->execute([$photoName, $fid]);
            }
        }

        // Qualifications
        if (!empty($_POST['qual_degree'])) {
            foreach ($_POST['qual_degree'] as $i => $deg) {
                if (!empty($deg)) {
                    $pdo->prepare("INSERT INTO qualifications (faculty_id,degree,field_of_study,institution,year_of_passing,grade_cgpa) VALUES (?,?,?,?,?,?)")
                        ->execute([$fid, $deg, $_POST['qual_field'][$i] ?? '', $_POST['qual_institution'][$i] ?? '', $_POST['qual_year'][$i] ?: null, $_POST['qual_grade'][$i] ?? '']);
                }
            }
        }

        // Research areas
        if (!empty($_POST['research_area'])) {
            foreach ($_POST['research_area'] as $i => $area) {
                if (!empty($area)) {
                    $pdo->prepare("INSERT INTO research_areas (faculty_id,area,type) VALUES (?,?,?)")
                        ->execute([$fid, $area, $_POST['research_type'][$i] ?? 'Research Interest']);
                }
            }
        }

        // Courses
        if (!empty($_POST['course_name'])) {
            foreach ($_POST['course_name'] as $i => $cname) {
                if (!empty($cname)) {
                    $pdo->prepare("INSERT INTO courses (faculty_id,course_code,course_name,level,semester,academic_year) VALUES (?,?,?,?,?,?)")
                        ->execute([$fid, $_POST['course_code'][$i] ?? '', $cname, $_POST['course_level'][$i] ?? 'UG', $_POST['course_semester'][$i] ?? '', $_POST['course_year'][$i] ?? '']);
                }
            }
        }

        // Responsibilities
        if (!empty($_POST['resp_title'])) {
            foreach ($_POST['resp_title'] as $i => $title) {
                if (!empty($title)) {
                    $pdo->prepare("INSERT INTO responsibilities (faculty_id,title,description,start_date,end_date,is_current) VALUES (?,?,?,?,?,?)")
                        ->execute([$fid, $title, $_POST['resp_desc'][$i] ?? '', $_POST['resp_start'][$i] ?: null, $_POST['resp_end'][$i] ?: null, isset($_POST['resp_current'][$i]) ? 1 : 0]);
                }
            }
        }

        // Publications
        if (!empty($_POST['pub_title'])) {
            foreach ($_POST['pub_title'] as $i => $title) {
                if (!empty($title)) {
                    $pdo->prepare("INSERT INTO publications (faculty_id,type,title,authors,journal_conference,year,doi,publisher) VALUES (?,?,?,?,?,?,?,?)")
                        ->execute([$fid, $_POST['pub_type'][$i] ?? 'Journal Article', $title, $_POST['pub_authors'][$i] ?? '', $_POST['pub_journal'][$i] ?? '', $_POST['pub_year'][$i] ?: null, $_POST['pub_doi'][$i] ?? '', $_POST['pub_publisher'][$i] ?? '']);
                }
            }
        }

        // Awards
        if (!empty($_POST['award_title'])) {
            foreach ($_POST['award_title'] as $i => $title) {
                if (!empty($title)) {
                    $pdo->prepare("INSERT INTO awards (faculty_id,title,awarding_body,year,description) VALUES (?,?,?,?,?)")
                        ->execute([$fid, $title, $_POST['award_body'][$i] ?? '', $_POST['award_year'][$i] ?: null, $_POST['award_desc'][$i] ?? '']);
                }
            }
        }

        // Projects
        if (!empty($_POST['proj_title'])) {
            foreach ($_POST['proj_title'] as $i => $title) {
                if (!empty($title)) {
                    $pdo->prepare("INSERT INTO projects (faculty_id,title,funding_agency,role,amount,start_date,end_date,status,description) VALUES (?,?,?,?,?,?,?,?,?)")
                        ->execute([$fid, $title, $_POST['proj_agency'][$i] ?? '', $_POST['proj_role'][$i] ?? 'Principal Investigator', $_POST['proj_amount'][$i] ?: null, $_POST['proj_start'][$i] ?: null, $_POST['proj_end'][$i] ?: null, $_POST['proj_status'][$i] ?? 'Ongoing', $_POST['proj_desc'][$i] ?? '']);
                }
            }
        }

        // Experience
        if (!empty($_POST['exp_org'])) {
            foreach ($_POST['exp_org'] as $i => $org) {
                if (!empty($org)) {
                    $pdo->prepare("INSERT INTO experience (faculty_id,organization,designation,start_date,end_date,is_current,description) VALUES (?,?,?,?,?,?,?)")
                        ->execute([$fid, $org, $_POST['exp_desig'][$i] ?? '', $_POST['exp_start'][$i] ?: null, $_POST['exp_end'][$i] ?: null, isset($_POST['exp_current'][$i]) ? 1 : 0, $_POST['exp_desc'][$i] ?? '']);
                }
            }
        }

        header('Location: faculty.php?msg=saved');
        exit;
    }
}
?>
<?php include __DIR__ . '/admin-header.php'; ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= implode(' ', array_map('sanitize', $errors)) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" data-validate>

<!-- Personal Information -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-user"></i><h3>Personal Information</h3></div>
    <div class="form-body">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Salutation</label>
                <select name="salutation" class="form-select">
                    <?php foreach (['Dr.','Prof.','Mr.','Mrs.','Ms.','Assoc. Prof.'] as $s): ?>
                    <option value="<?= $s ?>" <?= ($_POST['salutation'] ?? 'Dr.') === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">First Name <span class="req">*</span></label>
                <input type="text" name="first_name" class="form-input" placeholder="First name" value="<?= sanitize($_POST['first_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Last Name <span class="req">*</span></label>
                <input type="text" name="last_name" class="form-input" placeholder="Last name" value="<?= sanitize($_POST['last_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Faculty ID <span class="req">*</span></label>
                <input type="text" name="faculty_id" class="form-input" placeholder="e.g. MZU-CSE-004" value="<?= sanitize($_POST['faculty_id'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Email <span class="req">*</span></label>
                <input type="email" name="email" class="form-input" placeholder="faculty@mzu.edu.in" value="<?= sanitize($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-input" placeholder="Mobile number" value="<?= sanitize($_POST['phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Alternate Phone</label>
                <input type="text" name="alternate_phone" class="form-input" placeholder="Office number" value="<?= sanitize($_POST['alternate_phone'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Date of Birth</label>
                <input type="date" name="date_of_birth" class="form-input" value="<?= sanitize($_POST['date_of_birth'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Gender</label>
                <select name="gender" class="form-select">
                    <option value="">Select</option>
                    <option value="Male" <?= ($_POST['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                    <option value="Female" <?= ($_POST['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                    <option value="Other" <?= ($_POST['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                </select>
            </div>
            <div class="form-group full">
                <label class="form-label">Profile Photo</label>
                <div class="photo-upload-area">
                    <img id="photoPreview" src="" alt="" class="photo-preview" style="display:none;">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Click to upload photo (JPG, PNG, max 2MB)</p>
                    <input type="file" name="photo" id="photoInput" accept="image/*">
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Academic Information -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-graduation-cap"></i><h3>Academic Information</h3></div>
    <div class="form-body">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Department</label>
                <select name="department_id" class="form-select">
                    <option value="">Select Department</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?= $d['id'] ?>" <?= ($_POST['department_id'] ?? '') == $d['id'] ? 'selected' : '' ?>><?= sanitize($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Designation <span class="req">*</span></label>
                <select name="designation" class="form-select" required>
                    <option value="">Select Designation</option>
                    <?php foreach (['Professor','Associate Professor','Assistant Professor','Head of Department','Dean','Guest Faculty','Visiting Faculty','Lecturer'] as $d): ?>
                    <option value="<?= $d ?>" <?= ($_POST['designation'] ?? '') === $d ? 'selected' : '' ?>><?= $d ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Employment Type</label>
                <select name="employment_type" class="form-select">
                    <?php foreach (['Regular','Contract','Visiting','Adjunct'] as $e): ?>
                    <option value="<?= $e ?>" <?= ($_POST['employment_type'] ?? 'Regular') === $e ? 'selected' : '' ?>><?= $e ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <?php foreach (['Active','On Leave','Retired','Resigned'] as $s): ?>
                    <option value="<?= $s ?>" <?= ($_POST['status'] ?? 'Active') === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Date of Joining</label>
                <input type="date" name="date_of_joining" class="form-input" value="<?= sanitize($_POST['date_of_joining'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Date of Retirement</label>
                <input type="date" name="date_of_retirement" class="form-input" value="<?= sanitize($_POST['date_of_retirement'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Office Room</label>
                <input type="text" name="office_room" class="form-input" placeholder="e.g. Room 204, Block A" value="<?= sanitize($_POST['office_room'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Personal Website URL</label>
                <input type="url" name="website_url" class="form-input" placeholder="https://" value="<?= sanitize($_POST['website_url'] ?? '') ?>">
            </div>
            <div class="form-group full">
                <label class="form-label">Biography / Profile Summary</label>
                <textarea name="bio" class="form-textarea" rows="4" placeholder="Brief biography of the faculty member..."><?= sanitize($_POST['bio'] ?? '') ?></textarea>
            </div>
        </div>
    </div>
</div>

<!-- Qualifications -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-certificate"></i><h3>Qualifications</h3></div>
    <div class="form-body">
        <div id="qual_container">
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group"><label class="form-label">Degree</label><input type="text" name="qual_degree[]" class="form-input" placeholder="e.g. Ph.D, M.Tech, B.Tech"></div>
                    <div class="form-group"><label class="form-label">Field of Study</label><input type="text" name="qual_field[]" class="form-input" placeholder="e.g. Computer Science"></div>
                    <div class="form-group"><label class="form-label">Institution</label><input type="text" name="qual_institution[]" class="form-input" placeholder="University/Institute name"></div>
                    <div class="form-group"><label class="form-label">Year</label><input type="number" name="qual_year[]" class="form-input" placeholder="e.g. 2010" min="1950" max="2099"></div>
                    <div class="form-group"><label class="form-label">Grade/CGPA</label><input type="text" name="qual_grade[]" class="form-input" placeholder="Optional"></div>
                </div>
            </div>
        </div>
        <button type="button" class="add-row-btn" data-add-row="qual"><i class="fas fa-plus"></i> Add Qualification</button>
        <!-- Template -->
        <template id="qual_template">
            <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Degree</label><input type="text" name="qual_degree[]" class="form-input" placeholder="e.g. Ph.D, M.Tech, B.Tech"></div>
                <div class="form-group"><label class="form-label">Field of Study</label><input type="text" name="qual_field[]" class="form-input" placeholder="e.g. Computer Science"></div>
                <div class="form-group"><label class="form-label">Institution</label><input type="text" name="qual_institution[]" class="form-input" placeholder="University/Institute name"></div>
                <div class="form-group"><label class="form-label">Year</label><input type="number" name="qual_year[]" class="form-input" placeholder="e.g. 2010" min="1950" max="2099"></div>
                <div class="form-group"><label class="form-label">Grade/CGPA</label><input type="text" name="qual_grade[]" class="form-input" placeholder="Optional"></div>
            </div>
        </template>
    </div>
</div>

<!-- Research Areas -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-flask"></i><h3>Research Areas & Specializations</h3></div>
    <div class="form-body">
        <div id="research_container">
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group col-2"><label class="form-label">Area</label><input type="text" name="research_area[]" class="form-input" placeholder="e.g. Machine Learning, VLSI Design"></div>
                    <div class="form-group"><label class="form-label">Type</label><select name="research_type[]" class="form-select"><option value="Research Interest">Research Interest</option><option value="Specialization">Specialization</option></select></div>
                </div>
            </div>
        </div>
        <button type="button" class="add-row-btn" data-add-row="research"><i class="fas fa-plus"></i> Add Research Area</button>
        <template id="research_template">
            <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
            <div class="form-grid">
                <div class="form-group col-2"><label class="form-label">Area</label><input type="text" name="research_area[]" class="form-input" placeholder="e.g. Machine Learning, VLSI Design"></div>
                <div class="form-group"><label class="form-label">Type</label><select name="research_type[]" class="form-select"><option value="Research Interest">Research Interest</option><option value="Specialization">Specialization</option></select></div>
            </div>
        </template>
    </div>
</div>

<!-- Courses Taught -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-chalkboard-teacher"></i><h3>Courses Taught</h3></div>
    <div class="form-body">
        <div id="courses_container">
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group"><label class="form-label">Course Code</label><input type="text" name="course_code[]" class="form-input" placeholder="e.g. CS401"></div>
                    <div class="form-group col-2"><label class="form-label">Course Name</label><input type="text" name="course_name[]" class="form-input" placeholder="e.g. Machine Learning"></div>
                    <div class="form-group"><label class="form-label">Level</label><select name="course_level[]" class="form-select"><option>UG</option><option>PG</option><option>Ph.D</option><option>Diploma</option><option>Certificate</option></select></div>
                    <div class="form-group"><label class="form-label">Semester</label><input type="text" name="course_semester[]" class="form-input" placeholder="e.g. Sem 6"></div>
                    <div class="form-group"><label class="form-label">Academic Year</label><input type="text" name="course_year[]" class="form-input" placeholder="e.g. 2024-25"></div>
                </div>
            </div>
        </div>
        <button type="button" class="add-row-btn" data-add-row="courses"><i class="fas fa-plus"></i> Add Course</button>
        <template id="courses_template">
            <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Course Code</label><input type="text" name="course_code[]" class="form-input" placeholder="e.g. CS401"></div>
                <div class="form-group col-2"><label class="form-label">Course Name</label><input type="text" name="course_name[]" class="form-input" placeholder="e.g. Machine Learning"></div>
                <div class="form-group"><label class="form-label">Level</label><select name="course_level[]" class="form-select"><option>UG</option><option>PG</option><option>Ph.D</option><option>Diploma</option><option>Certificate</option></select></div>
                <div class="form-group"><label class="form-label">Semester</label><input type="text" name="course_semester[]" class="form-input" placeholder="e.g. Sem 6"></div>
                <div class="form-group"><label class="form-label">Academic Year</label><input type="text" name="course_year[]" class="form-input" placeholder="e.g. 2024-25"></div>
            </div>
        </template>
    </div>
</div>

<!-- Responsibilities -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-tasks"></i><h3>Responsibilities & Duties</h3></div>
    <div class="form-body">
        <div id="resp_container">
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group col-2"><label class="form-label">Title / Role</label><input type="text" name="resp_title[]" class="form-input" placeholder="e.g. NPTEL Coordinator, Class Advisor"></div>
                    <div class="form-group"><label class="form-label">Start Date</label><input type="date" name="resp_start[]" class="form-input"></div>
                    <div class="form-group"><label class="form-label">End Date</label><input type="date" name="resp_end[]" class="form-input"></div>
                    <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:24px;">
                        <input type="checkbox" name="resp_current[]" value="1" id="resp_cur_0" style="width:16px; height:16px; accent-color:var(--green-primary);">
                        <label for="resp_cur_0" class="form-label" style="margin:0; cursor:pointer;">Currently Active</label>
                    </div>
                    <div class="form-group full"><label class="form-label">Description</label><textarea name="resp_desc[]" class="form-textarea" rows="2" placeholder="Brief description of the responsibility..."></textarea></div>
                </div>
            </div>
        </div>
        <button type="button" class="add-row-btn" data-add-row="resp"><i class="fas fa-plus"></i> Add Responsibility</button>
        <template id="resp_template">
            <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
            <div class="form-grid">
                <div class="form-group col-2"><label class="form-label">Title / Role</label><input type="text" name="resp_title[]" class="form-input" placeholder="e.g. NPTEL Coordinator, Class Advisor"></div>
                <div class="form-group"><label class="form-label">Start Date</label><input type="date" name="resp_start[]" class="form-input"></div>
                <div class="form-group"><label class="form-label">End Date</label><input type="date" name="resp_end[]" class="form-input"></div>
                <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:24px;">
                    <input type="checkbox" name="resp_current[]" value="1" style="width:16px; height:16px; accent-color:var(--green-primary);">
                    <label class="form-label" style="margin:0; cursor:pointer;">Currently Active</label>
                </div>
                <div class="form-group full"><label class="form-label">Description</label><textarea name="resp_desc[]" class="form-textarea" rows="2" placeholder="Brief description..."></textarea></div>
            </div>
        </template>
    </div>
</div>

<!-- Publications -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-book-open"></i><h3>Publications</h3></div>
    <div class="form-body">
        <div id="pub_container">
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group"><label class="form-label">Type</label><select name="pub_type[]" class="form-select"><option>Journal Article</option><option>Conference Paper</option><option>Book</option><option>Book Chapter</option><option>Patent</option><option>Technical Report</option><option>Thesis</option></select></div>
                    <div class="form-group col-2"><label class="form-label">Title</label><input type="text" name="pub_title[]" class="form-input" placeholder="Full publication title"></div>
                    <div class="form-group"><label class="form-label">Year</label><input type="number" name="pub_year[]" class="form-input" placeholder="e.g. 2023" min="1970" max="2099"></div>
                    <div class="form-group col-2"><label class="form-label">Authors</label><input type="text" name="pub_authors[]" class="form-input" placeholder="Author1, Author2, ..."></div>
                    <div class="form-group col-2"><label class="form-label">Journal / Conference</label><input type="text" name="pub_journal[]" class="form-input" placeholder="Journal or Conference name"></div>
                    <div class="form-group"><label class="form-label">DOI</label><input type="text" name="pub_doi[]" class="form-input" placeholder="10.xxxx/xxxxx"></div>
                    <div class="form-group"><label class="form-label">Publisher</label><input type="text" name="pub_publisher[]" class="form-input" placeholder="Publisher name"></div>
                </div>
            </div>
        </div>
        <button type="button" class="add-row-btn" data-add-row="pub"><i class="fas fa-plus"></i> Add Publication</button>
        <template id="pub_template">
            <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
            <div class="form-grid">
                <div class="form-group"><label class="form-label">Type</label><select name="pub_type[]" class="form-select"><option>Journal Article</option><option>Conference Paper</option><option>Book</option><option>Book Chapter</option><option>Patent</option><option>Technical Report</option><option>Thesis</option></select></div>
                <div class="form-group col-2"><label class="form-label">Title</label><input type="text" name="pub_title[]" class="form-input" placeholder="Full publication title"></div>
                <div class="form-group"><label class="form-label">Year</label><input type="number" name="pub_year[]" class="form-input" placeholder="e.g. 2023" min="1970" max="2099"></div>
                <div class="form-group col-2"><label class="form-label">Authors</label><input type="text" name="pub_authors[]" class="form-input" placeholder="Author1, Author2, ..."></div>
                <div class="form-group col-2"><label class="form-label">Journal / Conference</label><input type="text" name="pub_journal[]" class="form-input" placeholder="Journal or Conference name"></div>
                <div class="form-group"><label class="form-label">DOI</label><input type="text" name="pub_doi[]" class="form-input" placeholder="10.xxxx/xxxxx"></div>
                <div class="form-group"><label class="form-label">Publisher</label><input type="text" name="pub_publisher[]" class="form-input" placeholder="Publisher name"></div>
            </div>
        </template>
    </div>
</div>

<!-- Awards -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-award"></i><h3>Awards & Recognition</h3></div>
    <div class="form-body">
        <div id="award_container">
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group col-2"><label class="form-label">Award Title</label><input type="text" name="award_title[]" class="form-input" placeholder="Award name"></div>
                    <div class="form-group"><label class="form-label">Awarding Body</label><input type="text" name="award_body[]" class="form-input" placeholder="Organization"></div>
                    <div class="form-group"><label class="form-label">Year</label><input type="number" name="award_year[]" class="form-input" placeholder="Year" min="1970" max="2099"></div>
                    <div class="form-group full"><label class="form-label">Description</label><textarea name="award_desc[]" class="form-textarea" rows="2" placeholder="Brief description..."></textarea></div>
                </div>
            </div>
        </div>
        <button type="button" class="add-row-btn" data-add-row="award"><i class="fas fa-plus"></i> Add Award</button>
        <template id="award_template">
            <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
            <div class="form-grid">
                <div class="form-group col-2"><label class="form-label">Award Title</label><input type="text" name="award_title[]" class="form-input" placeholder="Award name"></div>
                <div class="form-group"><label class="form-label">Awarding Body</label><input type="text" name="award_body[]" class="form-input" placeholder="Organization"></div>
                <div class="form-group"><label class="form-label">Year</label><input type="number" name="award_year[]" class="form-input" placeholder="Year" min="1970" max="2099"></div>
                <div class="form-group full"><label class="form-label">Description</label><textarea name="award_desc[]" class="form-textarea" rows="2" placeholder="Brief description..."></textarea></div>
            </div>
        </template>
    </div>
</div>

<!-- Projects -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-project-diagram"></i><h3>Research Projects</h3></div>
    <div class="form-body">
        <div id="proj_container">
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group col-2"><label class="form-label">Project Title</label><input type="text" name="proj_title[]" class="form-input" placeholder="Project title"></div>
                    <div class="form-group"><label class="form-label">Funding Agency</label><input type="text" name="proj_agency[]" class="form-input" placeholder="e.g. DST, SERB, DRDO"></div>
                    <div class="form-group"><label class="form-label">Role</label><select name="proj_role[]" class="form-select"><option>Principal Investigator</option><option>Co-PI</option><option>Investigator</option></select></div>
                    <div class="form-group"><label class="form-label">Amount (₹)</label><input type="number" name="proj_amount[]" class="form-input" placeholder="Sanctioned amount"></div>
                    <div class="form-group"><label class="form-label">Status</label><select name="proj_status[]" class="form-select"><option>Ongoing</option><option>Completed</option><option>Submitted</option><option>Approved</option></select></div>
                    <div class="form-group"><label class="form-label">Start Date</label><input type="date" name="proj_start[]" class="form-input"></div>
                    <div class="form-group"><label class="form-label">End Date</label><input type="date" name="proj_end[]" class="form-input"></div>
                    <div class="form-group full"><label class="form-label">Description</label><textarea name="proj_desc[]" class="form-textarea" rows="2" placeholder="Brief project description..."></textarea></div>
                </div>
            </div>
        </div>
        <button type="button" class="add-row-btn" data-add-row="proj"><i class="fas fa-plus"></i> Add Project</button>
        <template id="proj_template">
            <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
            <div class="form-grid">
                <div class="form-group col-2"><label class="form-label">Project Title</label><input type="text" name="proj_title[]" class="form-input" placeholder="Project title"></div>
                <div class="form-group"><label class="form-label">Funding Agency</label><input type="text" name="proj_agency[]" class="form-input" placeholder="e.g. DST, SERB, DRDO"></div>
                <div class="form-group"><label class="form-label">Role</label><select name="proj_role[]" class="form-select"><option>Principal Investigator</option><option>Co-PI</option><option>Investigator</option></select></div>
                <div class="form-group"><label class="form-label">Amount (₹)</label><input type="number" name="proj_amount[]" class="form-input" placeholder="Sanctioned amount"></div>
                <div class="form-group"><label class="form-label">Status</label><select name="proj_status[]" class="form-select"><option>Ongoing</option><option>Completed</option><option>Submitted</option><option>Approved</option></select></div>
                <div class="form-group"><label class="form-label">Start Date</label><input type="date" name="proj_start[]" class="form-input"></div>
                <div class="form-group"><label class="form-label">End Date</label><input type="date" name="proj_end[]" class="form-input"></div>
                <div class="form-group full"><label class="form-label">Description</label><textarea name="proj_desc[]" class="form-textarea" rows="2" placeholder="Brief description..."></textarea></div>
            </div>
        </template>
    </div>
</div>

<!-- Experience -->
<div class="form-card">
    <div class="form-card-header"><i class="fas fa-briefcase"></i><h3>Professional Experience</h3></div>
    <div class="form-body">
        <div id="exp_container">
            <div class="dynamic-row">
                <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
                <div class="form-grid">
                    <div class="form-group col-2"><label class="form-label">Organization</label><input type="text" name="exp_org[]" class="form-input" placeholder="Organization / Institution name"></div>
                    <div class="form-group"><label class="form-label">Designation</label><input type="text" name="exp_desig[]" class="form-input" placeholder="Position held"></div>
                    <div class="form-group"><label class="form-label">Start Date</label><input type="date" name="exp_start[]" class="form-input"></div>
                    <div class="form-group"><label class="form-label">End Date</label><input type="date" name="exp_end[]" class="form-input"></div>
                    <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:24px;">
                        <input type="checkbox" name="exp_current[]" value="1" style="width:16px; height:16px; accent-color:var(--green-primary);">
                        <label class="form-label" style="margin:0;">Current Position</label>
                    </div>
                    <div class="form-group full"><label class="form-label">Description</label><textarea name="exp_desc[]" class="form-textarea" rows="2" placeholder="Brief description..."></textarea></div>
                </div>
            </div>
        </div>
        <button type="button" class="add-row-btn" data-add-row="exp"><i class="fas fa-plus"></i> Add Experience</button>
        <template id="exp_template">
            <button type="button" class="remove-row"><i class="fas fa-times"></i></button>
            <div class="form-grid">
                <div class="form-group col-2"><label class="form-label">Organization</label><input type="text" name="exp_org[]" class="form-input" placeholder="Organization / Institution name"></div>
                <div class="form-group"><label class="form-label">Designation</label><input type="text" name="exp_desig[]" class="form-input" placeholder="Position held"></div>
                <div class="form-group"><label class="form-label">Start Date</label><input type="date" name="exp_start[]" class="form-input"></div>
                <div class="form-group"><label class="form-label">End Date</label><input type="date" name="exp_end[]" class="form-input"></div>
                <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:24px;">
                    <input type="checkbox" name="exp_current[]" value="1" style="width:16px; height:16px; accent-color:var(--green-primary);">
                    <label class="form-label" style="margin:0;">Current Position</label>
                </div>
                <div class="form-group full"><label class="form-label">Description</label><textarea name="exp_desc[]" class="form-textarea" rows="2" placeholder="Brief description..."></textarea></div>
            </div>
        </template>
    </div>
</div>

<!-- Submit Bar -->
<div class="form-submit-bar">
    <div class="save-status"><i class="fas fa-info-circle"></i> All fields marked with * are required</div>
    <div style="display:flex; gap:10px;">
        <a href="faculty.php" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary btn-lg">
            <i class="fas fa-save"></i> Save Faculty Member
        </button>
    </div>
</div>

</form>

<script>
// Dynamic rows with template support
document.querySelectorAll('[data-add-row]').forEach(btn => {
    btn.addEventListener('click', () => {
        const key = btn.dataset.addRow;
        const template = document.getElementById(key + '_template');
        const container = document.getElementById(key + '_container');
        if (!template || !container) return;
        const div = document.createElement('div');
        div.className = 'dynamic-row';
        div.innerHTML = template.innerHTML;
        container.appendChild(div);
        div.querySelectorAll('.remove-row').forEach(rb => {
            rb.addEventListener('click', () => rb.closest('.dynamic-row').remove());
        });
    });
});
document.querySelectorAll('.remove-row').forEach(btn => {
    btn.addEventListener('click', () => btn.closest('.dynamic-row').remove());
});
// Photo preview
const photoInput = document.getElementById('photoInput');
const photoPreview = document.getElementById('photoPreview');
if (photoInput) {
    photoInput.addEventListener('change', e => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = ev => { photoPreview.src = ev.target.result; photoPreview.style.display='block'; };
            reader.readAsDataURL(file);
        }
    });
}
</script>

<?php include __DIR__ . '/admin-footer.php'; ?>
