<?php
require_once __DIR__ . '/../includes/init.php';
require_role('member');

$user = current_user();
$memberId = (int) $user['member_id'];
$member = MemberModel::find($memberId);
if (!$member) {
    flash_set('error', 'Member profile not found.');
    redirect('member/dashboard.php');
}
$errors = [];
$d = [
    'full_name' => $member['full_name'],
    'email' => $member['email'],
    'course' => $member['course'],
    'year_level' => (string) $member['year_level'],
    'contact_no' => $member['contact_no'] ?? '',
];
if (is_post()) {
    if (!csrf_verify()) {
        $errors['_form'] = 'Your session expired. Please try again.';
    } else {
        foreach (array_keys($d) as $k) {
            if (isset($_POST[$k]) && is_string($_POST[$k])) {
                $d[$k] = trim($_POST[$k]);
            }
        }
        if (str_len($d['full_name']) < 2 || str_len($d['full_name']) > 100) $errors['full_name'] = 'Full name must be 2 to 100 characters.';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 100) $errors['email'] = 'Enter a valid email address.';
        if (str_len($d['course']) < 2 || str_len($d['course']) > 100) $errors['course'] = 'Course must be 2 to 100 characters.';
        if (!ctype_digit($d['year_level']) || (int) $d['year_level'] < 1 || (int) $d['year_level'] > 6) $errors['year_level'] = 'Select a valid year level.';
        if ($d['contact_no'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $d['contact_no'])) $errors['contact_no'] = 'Enter a valid contact number.';
        if (!isset($errors['email']) && MemberModel::emailTaken(strtolower($d['email']), $member['user_id'])) $errors['email'] = 'This email is already in use.';
        if (!$errors) {
            try {
                MemberModel::updateOwnProfile($memberId, (int) $member['user_id'], $d);
                $_SESSION['full_name'] = $d['full_name'];
                flash_set('success', 'Profile updated successfully.');
                redirect('member/profile.php');
            } catch (PDOException $ex) {
                error_log('[LMS] member profile update failed: ' . $ex->getMessage());
                flash_set('error', 'Your profile could not be updated. Please try again later.');
            }
        }
    }
}

$avatarInitial = strtoupper(substr(trim((string) $member['full_name']), 0, 1));
$pageTitle = 'My Profile';
$activeMenu = 'profile';
$pageStyles = ['css/admin.css'];
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <div class="page-heading-copy">
        <div class="section-kicker">Member Account</div>
        <h1>My Profile</h1>
        <div class="muted">Keep your student details and contact information up to date.</div>
    </div>
</div>

<div class="profile-layout">
    <div class="card">
        <h2>Account Details</h2>
        <form method="post">
            <?= csrf_field() ?>
<?php if (isset($errors['_form'])): ?>
            <div class="alert alert-error"><span><?= e($errors['_form']) ?></span></div>
<?php endif; ?>
            <div class="form-grid">
                <div class="form-group">
                    <label>Full name</label>
                    <input name="full_name" class="form-control" value="<?= e($d['full_name']) ?>" maxlength="100">
                    <?= isset($errors['full_name']) ? '<div class="form-error">' . e($errors['full_name']) . '</div>' : '' ?>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input name="email" type="email" class="form-control" value="<?= e($d['email']) ?>" maxlength="100">
                    <?= isset($errors['email']) ? '<div class="form-error">' . e($errors['email']) . '</div>' : '' ?>
                </div>
                <div class="form-group">
                    <label>Student number</label>
                    <input class="form-control" value="<?= e($member['student_no']) ?>" disabled>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input class="form-control" value="<?= e($member['username']) ?>" disabled>
                </div>
                <div class="form-group">
                    <label>Course</label>
                    <input name="course" class="form-control" value="<?= e($d['course']) ?>" maxlength="100">
                    <?= isset($errors['course']) ? '<div class="form-error">' . e($errors['course']) . '</div>' : '' ?>
                </div>
                <div class="form-group">
                    <label>Year level</label>
                    <select name="year_level" class="form-control">
<?php for ($i = 1; $i <= 6; $i++): ?>
                        <option value="<?= $i ?>"<?= $d['year_level'] === (string) $i ? ' selected' : '' ?>><?= $i ?></option>
<?php endfor; ?>
                    </select>
                    <?= isset($errors['year_level']) ? '<div class="form-error">' . e($errors['year_level']) . '</div>' : '' ?>
                </div>
                <div class="form-group">
                    <label>Contact number</label>
                    <input name="contact_no" class="form-control" value="<?= e($d['contact_no']) ?>" maxlength="20">
                    <?= isset($errors['contact_no']) ? '<div class="form-error">' . e($errors['contact_no']) . '</div>' : '' ?>
                </div>
            </div>
            <button class="btn btn-primary">Save Profile</button>
        </form>
    </div>

    <aside class="card profile-summary">
        <div class="profile-avatar" aria-hidden="true"><?= e($avatarInitial) ?></div>
        <h3><?= e($member['full_name']) ?></h3>
        <div class="muted mb-2"><?= e($member['student_no']) ?></div>
        <span class="badge <?= $member['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= e(ucfirst($member['status'])) ?> Member</span>
        <p class="muted mt-2" style="font-size:.84rem;">Loan allowance: up to <strong><?= (int) $member['max_loans'] ?></strong> books at a time.</p>
    </aside>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
