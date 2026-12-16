<?php
/** auth/register.php  -  student / member self-registration. Librarian accounts can NOT be created here. */
require_once __DIR__ . '/../includes/init.php';
guest_only();

$old    = ['full_name' => '', 'student_no' => '', 'email' => '', 'username' => '', 'course' => '', 'year_level' => '', 'contact_no' => ''];
$errors = [];

if (is_post()) {
    [$old, $errors] = validate_registration($_POST);          // format rules (no database needed)

    if (!csrf_verify()) {
        $errors['form'] = 'Your session expired. Please try again.';
    }

    if (!$errors) {                                           // duplicate rules (need the database)
        if (UserModel::usernameExists($old['username'])) { $errors['username']   = 'That username is already taken.'; }
        if (UserModel::emailExists($old['email']))       { $errors['email']      = 'That email address is already registered.'; }
        if (UserModel::studentNoExists($old['student_no'])) { $errors['student_no'] = 'A member with this student number is already registered.'; }
    }

    if (!$errors) {
        try {
            UserModel::createMember($old + ['password_hash' => password_hash(post_str('password'), PASSWORD_DEFAULT)]);
            flash_set('success', 'Registration successful! You can now log in with your username.');
            redirect('auth/login.php');
        } catch (PDOException $ex) {
            // Two people registering at the same moment: the database unique keys are the last safety net.
            $msg = $ex->getMessage();
            if     (strpos($msg, 'uq_users_username')    !== false) { $errors['username']   = 'That username is already taken.'; }
            elseif (strpos($msg, 'uq_users_email')       !== false) { $errors['email']      = 'That email address is already registered.'; }
            elseif (strpos($msg, 'uq_members_student_no') !== false) { $errors['student_no'] = 'A member with this student number is already registered.'; }
            else { throw $ex; }
        }
    }
}

$courses = ['BS Information Technology', 'BS Computer Science', 'BS Education', 'BS Business Administration', 'BS Nursing',
            'BS Civil Engineering', 'BS Accountancy', 'BS Hospitality Management', 'BS Psychology'];
$years   = [1 => '1st year', 2 => '2nd year', 3 => '3rd year', 4 => '4th year', 5 => '5th year', 6 => '6th year'];

$pageTitle   = 'Register';
$layout      = 'guest';
$pageStyles  = ['css/auth.css'];
$pageScripts = ['js/auth.js'];
include BASE_PATH . '/includes/header.php';
?>
<div class="auth-shell" style="max-width: 1040px;">
    <aside class="auth-aside">
        <div>
            <div class="auth-aside-kicker">Student Membership</div>
            <h2>Join the reading room in minutes.</h2>
            <p>
                Create your personal member account to explore over forty curated volumes, request available books, reserve waiting-list titles, and track your reading history.
            </p>
        </div>
        <div class="auth-aside-quote">
            &ldquo;Reading is a conversation. All books talk. But a good book listens as well.&rdquo;
        </div>
    </aside>

    <div class="auth-card auth-card-wide">
        <h1>Create a member account</h1>
        <p class="muted">Fill in your student details. You will use your username (or email) and password to log in.</p>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><span><?= e($errors['form']) ?></span></div>
<?php endif; ?>

    <form method="post" action="" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group span-2">
                <label for="full_name">Full name</label>
                <input class="<?= field_class($errors, 'full_name') ?>" type="text" id="full_name" name="full_name" required
                       minlength="2" maxlength="100" autocomplete="name" value="<?= e($old['full_name']) ?>"
                       data-msg-required="Enter your full name.">
                <?= field_error($errors, 'full_name') ?>
            </div>

            <div class="form-group">
                <label for="student_no">Student number</label>
                <input class="<?= field_class($errors, 'student_no') ?>" type="text" id="student_no" name="student_no" required
                       maxlength="10" placeholder="2024-00123" pattern="[0-9]{4}-[0-9]{5}" value="<?= e($old['student_no']) ?>"
                       data-msg-required="Enter your student number."
                       data-msg-pattern="Use the format YYYY-NNNNN, for example 2024-00123.">
                <?= field_error($errors, 'student_no') ?>
            </div>

            <div class="form-group">
                <label for="year_level">Year level</label>
                <select class="<?= field_class($errors, 'year_level') ?>" id="year_level" name="year_level" required
                        data-msg-required="Select your year level.">
                    <option value="">Select...</option>
<?php foreach ($years as $num => $label): ?>
                    <option value="<?= $num ?>"<?= (string) $num === $old['year_level'] ? ' selected' : '' ?>><?= e($label) ?></option>
<?php endforeach; ?>
                </select>
                <?= field_error($errors, 'year_level') ?>
            </div>

            <div class="form-group">
                <label for="course">Course</label>
                <input class="<?= field_class($errors, 'course') ?>" type="text" id="course" name="course" required list="course-list"
                       minlength="2" maxlength="100" value="<?= e($old['course']) ?>" data-msg-required="Enter your course.">
                <datalist id="course-list">
<?php foreach ($courses as $c): ?>
                    <option value="<?= e($c) ?>"></option>
<?php endforeach; ?>
                </datalist>
                <?= field_error($errors, 'course') ?>
            </div>

            <div class="form-group">
                <label for="contact_no">Contact number <span class="muted">(optional)</span></label>
                <input class="<?= field_class($errors, 'contact_no') ?>" type="tel" id="contact_no" name="contact_no"
                       maxlength="20" pattern="[0-9+\-\s\(\)]{7,20}" autocomplete="tel" value="<?= e($old['contact_no']) ?>"
                       data-msg-pattern="Enter a valid contact number (7 to 20 digits).">
                <?= field_error($errors, 'contact_no') ?>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input class="<?= field_class($errors, 'email') ?>" type="email" id="email" name="email" required maxlength="100"
                       autocomplete="email" value="<?= e($old['email']) ?>"
                       data-msg-required="Enter your email address." data-msg-type="Enter a valid email address.">
                <?= field_error($errors, 'email') ?>
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input class="<?= field_class($errors, 'username') ?>" type="text" id="username" name="username" required
                       minlength="4" maxlength="30" pattern="[A-Za-z0-9_.]{4,30}" autocomplete="username" value="<?= e($old['username']) ?>"
                       data-msg-required="Choose a username."
                       data-msg-pattern="4 to 30 characters: letters, numbers, underscore or dot.">
                <?= field_error($errors, 'username') ?>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-field">
                    <input class="<?= field_class($errors, 'password') ?>" type="password" id="password" name="password" required
                           minlength="<?= PASSWORD_MIN_LENGTH ?>" maxlength="<?= PASSWORD_MAX_LENGTH ?>" autocomplete="new-password"
                           data-password-rule data-msg-required="Create a password.">
                    <button type="button" class="password-toggle" data-toggle-password aria-label="Show password">Show</button>
                </div>
                <div class="form-hint">At least <?= PASSWORD_MIN_LENGTH ?> characters with a letter and a number.</div>
                <?= field_error($errors, 'password') ?>
            </div>

            <div class="form-group">
                <label for="password_confirm">Confirm password</label>
                <div class="password-field">
                    <input class="<?= field_class($errors, 'password_confirm') ?>" type="password" id="password_confirm" name="password_confirm" required
                           maxlength="<?= PASSWORD_MAX_LENGTH ?>" autocomplete="new-password" data-match="password"
                           data-msg-required="Type your password again.">
                    <button type="button" class="password-toggle" data-toggle-password aria-label="Show password">Show</button>
                </div>
                <?= field_error($errors, 'password_confirm') ?>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Create account</button>
    </form>

    <p class="auth-footer">Already registered? <a href="<?= e(url('auth/login.php')) ?>">Log in</a></p>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
