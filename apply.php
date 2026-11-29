<?php
require_once __DIR__ . '/functions.php';
start_secure_session();

$conn = db_connect();
create_jobs_table($conn);
$jobs = get_job_options($conn);
$conn->close();

// Errors and previously entered values come back from process_eoi.php through the session.
$errors = isset($_SESSION['eoi_errors']) && is_array($_SESSION['eoi_errors']) ? $_SESSION['eoi_errors'] : [];
$old    = isset($_SESSION['eoi_old']) && is_array($_SESSION['eoi_old']) ? $_SESSION['eoi_old'] : [];
unset($_SESSION['eoi_errors'], $_SESSION['eoi_old']);

// Links from jobs.php such as apply.php?job=RM101 pre-fill a valid job reference.
if (!isset($old['job_ref']) && isset($_GET['job']) && is_string($_GET['job'])) {
    $wanted = strtoupper(trim($_GET['job']));
    if (isset($jobs[$wanted])) {
        $old['job_ref'] = $wanted;
    }
}

function old_value(array $old, string $key): string
{
    return isset($old[$key]) && is_string($old[$key])
        ? htmlspecialchars($old[$key], ENT_QUOTES, 'UTF-8')
        : '';
}

$old_skills = isset($old['skills']) && is_array($old['skills']) ? $old['skills'] : [];
$token      = csrf_token();

$page_title       = 'G05 Retail | Apply';
$page_description = 'Submit your Expression of Interest to join the G05 Retail team.';
$active_page      = 'apply';

require __DIR__ . '/header.php';
?>

  <main id="main-content">
    <h1 class="application-page__title">G05 Application form</h1>
    <p class="notice" style="margin-bottom: 20px;">Need help with your application? Visit the G05 Retail Careers Desk on Level 2 (10:30 am–7:00 pm, Monday to Friday) or email <a href="mailto:booking@G05.com">booking@G05.com</a>.</p>

<?php if ($errors): ?>
    <div class="message message--error" role="alert">
      <p><strong>Your application hasn&rsquo;t been sent yet.</strong> Please fix the following and submit again:</p>
      <ul>
<?php foreach ($errors as $error): ?>
        <li><?= e($error) ?></li>
<?php endforeach; ?>
      </ul>
    </div>
<?php endif; ?>

    <!-- novalidate lets process_eoi.php demonstrate full server-side validation while required attributes document mandatory fields -->
    <form class="application-form" method="post" action="process_eoi.php" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
      <fieldset class="form-card">
        <legend class="form-card__legend">Personal info</legend>
        <p class="form-field">
          <label class="form-field__label" for="job_ref">Specify your job reference number: </label>
          <input class="form-control" type="text" name="job_ref" id="job_ref" list="job-refs" value="<?= old_value($old, 'job_ref') ?>" placeholder="e.g. RM101" pattern="[A-Za-z0-9]{5}" maxlength="5" autocomplete="off" required>
          <datalist id="job-refs">
<?php foreach ($jobs as $reference => $title): ?>
            <option value="<?= e($reference) ?>"><?= e($title) ?></option>
<?php endforeach; ?>
          </datalist>
        </p>

        <p class="form-field form-field--name">
          <label class="form-field__label" for="first_name">First Name: </label>
          <input class="form-control" type="text" name="first_name" id="first_name" value="<?= old_value($old, 'first_name') ?>" pattern="[A-Za-z]{1,20}" maxlength="20" autocomplete="given-name" required>
          <label class="form-field__label" for="last_name">Last Name: </label>
          <input class="form-control" type="text" name="last_name" id="last_name" value="<?= old_value($old, 'last_name') ?>" pattern="[A-Za-z]{1,20}" maxlength="20" autocomplete="family-name" required>
        </p>

        <p class="form-field">
          <label class="form-field__label" for="email">Your email: </label>
          <input class="form-control" type="email" name="email" id="email" value="<?= old_value($old, 'email') ?>" autocomplete="email" required>
        </p>

        <p class="form-field">
          <label class="form-field__label" for="phone">Your Phone number: </label>
          <input class="form-control" type="text" name="phone" id="phone" value="<?= old_value($old, 'phone') ?>" placeholder="8 to 12 digits (spaces allowed)" maxlength="25" autocomplete="tel" required>
        </p>

        <p class="form-field form-field--address">
          <label class="form-field__label" for="street">Street address: </label>
          <input class="form-control" type="text" name="street" id="street" value="<?= old_value($old, 'street') ?>" maxlength="40" autocomplete="street-address" required>
          <label class="form-field__label" for="suburb">Suburb/town: </label>
          <input class="form-control" type="text" name="suburb" id="suburb" value="<?= old_value($old, 'suburb') ?>" maxlength="40" autocomplete="address-level2" required>
          <label class="form-field__label" for="postcode">Postcode: </label>
          <input class="form-control" type="text" name="postcode" id="postcode" value="<?= old_value($old, 'postcode') ?>" pattern="\d{4}" maxlength="4" inputmode="numeric" autocomplete="postal-code" required>
        </p>

        <p class="form-field">
          <label class="form-field__label" for="state">Your state: </label>
          <select class="form-control" name="state" id="state" required>
            <option value="">Please Select</option>
<?php foreach (state_options() as $state): ?>
            <option value="<?= e($state) ?>"<?= (isset($old['state']) && $old['state'] === $state) ? ' selected' : '' ?>><?= e($state) ?></option>
<?php endforeach; ?>
          </select>
        </p>

        <p class="form-field">
          <label class="form-field__label" for="dob">Date of birth:</label>
          <input class="form-control" type="date" name="dob" id="dob" value="<?= old_value($old, 'dob') ?>" required>
        </p>
      </fieldset>

      <hr class="application-form__divider">

      <fieldset class="form-card">
        <legend class="form-card__legend">Your gender</legend>
        <p class="form-field form-field--options">
<?php foreach (gender_options() as $index => $gender): ?>
          <label class="form-option" for="gender<?= e((string) $index) ?>"><?= e($gender) ?>
            <input class="form-option__control" type="radio" id="gender<?= e((string) $index) ?>" name="gender" value="<?= e($gender) ?>"<?= (isset($old['gender']) && $old['gender'] === $gender) ? ' checked' : '' ?><?= ($index === 0) ? ' required' : '' ?>>
          </label>
<?php endforeach; ?>
        </p>
      </fieldset>

      <hr class="application-form__divider">

      <fieldset class="form-card">
        <legend class="form-card__legend">Skill lists</legend>
        <p class="form-field form-field--options">
<?php foreach (skill_options() as $value => $label): ?>
          <label class="form-option" for="skill-<?= e($value) ?>">
            <input class="form-option__control" type="checkbox" name="skills[]" id="skill-<?= e($value) ?>" value="<?= e($value) ?>"<?= in_array($value, $old_skills, true) ? ' checked' : '' ?>>
            <?= e($label) ?>
          </label>
<?php endforeach; ?>
        </p>
        <p class="form-field form-field--textarea-label">
          <label class="form-field__label" for="comments">Explain your position:</label>
        </p>
        <textarea class="form-control form-control--textarea" id="comments" name="comments" placeholder="Write description of your submission here."><?= old_value($old, 'comments') ?></textarea>
        <p class="form-field form-field--textarea-label">
          <label class="form-field__label" for="other_skills">Other skills</label>
        </p>
        <textarea class="form-control form-control--textarea" id="other_skills" name="other_skills" placeholder="Write description of your other potential here."><?= old_value($old, 'other_skills') ?></textarea>
      </fieldset>

      <hr class="application-form__divider">

      <input class="button button--primary" type="submit" value="Submit application">
      <a class="button button--secondary" href="apply.php">Reset Form</a>
    </form>
  </main>

<?php require __DIR__ . '/footer.php'; ?>
