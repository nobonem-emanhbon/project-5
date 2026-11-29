<?php
require_once __DIR__ . '/functions.php';
start_secure_session();

// Handle PRG confirmation view only when a fresh submission payload exists in the session.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['confirm'], $_SESSION['eoi_confirmation']) && is_array($_SESSION['eoi_confirmation'])) {
    $confirmation = $_SESSION['eoi_confirmation'];
    unset($_SESSION['eoi_confirmation']);

    $page_title       = 'G05 Retail | Application Received';
    $page_description = 'Confirmation of your G05 Retail Expression of Interest submission.';
    $active_page      = 'apply';

    require __DIR__ . '/header.php';
    ?>

  <main class="home-main" id="main-content">
    <section class="card" aria-labelledby="confirm-title">
      <h1 class="card__title" id="confirm-title" style="letter-spacing: -0.015em;">Application Submitted</h1>
      <div class="message message--success" role="status">
        <p><strong>Thank you, <?= e($confirmation['full_name']) ?>!</strong> Your Expression of Interest has been recorded.</p>
        <p>Your unique EOI Reference Number is <strong>#<?= e((string) $confirmation['eoi_number']) ?></strong>.</p>
      </div>
      <dl class="confirm-details">
        <div>
          <dt><strong>Position</strong></dt>
          <dd><?= e($confirmation['job_title']) ?> (<?= e($confirmation['job_ref']) ?>)</dd>
        </div>
        <div>
          <dt><strong>Status</strong></dt>
          <dd>New</dd>
        </div>
        <div>
          <dt><strong>Email</strong></dt>
          <dd><?= e($confirmation['email']) ?></dd>
        </div>
        <div>
          <dt><strong>Phone</strong></dt>
          <dd><?= e($confirmation['phone']) ?></dd>
        </div>
      </dl>
      <p class="confirm-actions">
        <a class="button button--primary" href="jobs.php">Back to Job Openings</a>
        <a class="button button--secondary" href="index.php">Return Home</a>
      </p>
    </section>
  </main>

<?php
    require __DIR__ . '/footer.php';
    exit;
}

// Block direct GET access to process_eoi.php per assignment requirements.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: apply.php');
    exit;
}

// Verify CSRF token so cross-site forged submissions are rejected.
$submitted_token = $_POST['csrf_token'] ?? '';
if (!csrf_is_valid($submitted_token)) {
    $_SESSION['eoi_errors'] = ['Your session expired or the security token was invalid. Please submit the application form again.'];
    header('Location: apply.php');
    exit;
}

$conn = db_connect();
create_jobs_table($conn);
create_eoi_table($conn);
$valid_jobs = get_job_options($conn);

// Tidy raw user inputs before running server-side validation.
$job_ref      = strtoupper(tidy_input($_POST['job_ref'] ?? ''));
$first_name   = tidy_input($_POST['first_name'] ?? '');
$last_name    = tidy_input($_POST['last_name'] ?? '');
$dob_raw      = tidy_input($_POST['dob'] ?? '');
$gender       = tidy_input($_POST['gender'] ?? '');
$street       = tidy_input($_POST['street'] ?? '');
$suburb       = tidy_input($_POST['suburb'] ?? '');
$state        = strtoupper(tidy_input($_POST['state'] ?? ''));
$postcode     = tidy_input($_POST['postcode'] ?? '');
$email        = tidy_input($_POST['email'] ?? '');
$phone        = tidy_input($_POST['phone'] ?? '');
$comments     = tidy_input($_POST['comments'] ?? '');
$other_skills = tidy_input($_POST['other_skills'] ?? '');

$raw_skills = isset($_POST['skills']) && is_array($_POST['skills']) ? $_POST['skills'] : [];
$allowed_skills = skill_options();
$selected_skills = [];
foreach ($raw_skills as $skill_value) {
    $cleaned_skill = tidy_input($skill_value);
    if (isset($allowed_skills[$cleaned_skill]) && !in_array($cleaned_skill, $selected_skills, true)) {
        $selected_skills[] = $cleaned_skill;
    }
}

$errors = [];

// Job reference: exactly 5 alphanumeric characters and must match an existing job.
if (!preg_match('/^[A-Za-z0-9]{5}$/', $job_ref)) {
    $errors[] = 'Job reference number must be exactly 5 alphanumeric characters (for example, RM101).';
} elseif (!isset($valid_jobs[$job_ref])) {
    $errors[] = 'Job reference number does not match a current open position.';
}

// First and last names: max 20 alphabetic characters.
if (!preg_match('/^[A-Za-z]{1,20}$/', $first_name)) {
    $errors[] = 'First name is required and must contain at most 20 alphabetic characters.';
}
if (!preg_match('/^[A-Za-z]{1,20}$/', $last_name)) {
    $errors[] = 'Last name is required and must contain at most 20 alphabetic characters.';
}

// Date of birth: accept YYYY-MM-DD (HTML date input) or dd/mm/yyyy; age must be 15 to 80.
$dob_sql = null;
$dob_obj = null;
if ($dob_raw === '') {
    $errors[] = 'Date of birth is required.';
} else {
    $formats = ['Y-m-d', 'd/m/Y'];
    foreach ($formats as $format) {
        $parsed = DateTimeImmutable::createFromFormat('!' . $format, $dob_raw);
        if ($parsed !== false && $parsed->format($format) === $dob_raw) {
            $dob_obj = $parsed;
            break;
        }
    }

    if ($dob_obj === null) {
        $errors[] = 'Date of birth must be a valid date (dd/mm/yyyy or yyyy-mm-dd).';
    } else {
        $today   = new DateTimeImmutable('today');
        $min_dob = $today->modify('-80 years');
        $max_dob = $today->modify('-15 years');
        if ($dob_obj > $today || $dob_obj > $max_dob || $dob_obj < $min_dob) {
            $errors[] = 'Applicant age must be between 15 and 80 years old.';
        } else {
            $dob_sql = $dob_obj->format('Y-m-d');
        }
    }
}

// Gender
if (!in_array($gender, gender_options(), true)) {
    $errors[] = 'Please select your gender.';
}

// Street and suburb: required, max 40 characters.
if ($street === '' || mb_strlen($street) > 40) {
    $errors[] = 'Street address is required and must be at most 40 characters.';
}
if ($suburb === '' || mb_strlen($suburb) > 40) {
    $errors[] = 'Suburb/town is required and must be at most 40 characters.';
}

// State and matching 4-digit Australian postcode.
if (!in_array($state, state_options(), true)) {
    $errors[] = 'Please select a valid Australian state or territory.';
}
if (!preg_match('/^\d{4}$/', $postcode)) {
    $errors[] = 'Postcode must be exactly 4 digits.';
} elseif (in_array($state, state_options(), true) && !postcode_matches_state($state, $postcode)) {
    $errors[] = 'Postcode does not match the selected state (' . $state . ').';
}

// Email format
if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $errors[] = 'Please enter a valid email address.';
}

// Phone: 8 to 12 digits (spaces allowed, collapsed so total length never exceeds DB limit)
$phone_normalized = preg_replace('/\s+/', ' ', $phone);
$phone_digits     = preg_replace('/\s+/', '', $phone_normalized);
if (!preg_match('/^[0-9 ]+$/', $phone_normalized) || strlen($phone_digits) < 8 || strlen($phone_digits) > 12 || strlen($phone_normalized) > 25) {
    $errors[] = 'Phone number must contain 8 to 12 digits (spaces allowed, maximum 25 characters total).';
} else {
    $phone = $phone_normalized;
}

// If "Other" skill is ticked, other_skills must be filled in. Also guard against oversized textareas.
if (in_array('other', $selected_skills, true) && $other_skills === '') {
    $errors[] = 'Please describe your other skills when the "Other" checkbox is selected.';
}
if (mb_strlen($other_skills) > 1000) {
    $errors[] = 'Other skills description must be at most 1000 characters.';
}
if (mb_strlen($comments) > 2000) {
    $errors[] = 'Position explanation must be at most 2000 characters.';
}

if ($errors) {
    $_SESSION['eoi_errors'] = $errors;
    $_SESSION['eoi_old'] = [
        'job_ref'      => $job_ref,
        'first_name'   => $first_name,
        'last_name'    => $last_name,
        'dob'          => $dob_raw,
        'gender'       => $gender,
        'street'       => $street,
        'suburb'       => $suburb,
        'state'        => $state,
        'postcode'     => $postcode,
        'email'        => $email,
        'phone'        => $phone,
        'skills'       => $selected_skills,
        'comments'     => $comments,
        'other_skills' => $other_skills,
    ];
    $conn->close();
    header('Location: apply.php');
    exit;
}

// Store clean sanitised UTF-8 values via prepared statements; HTML escaping happens on output via e().
$skills_labels = [];
foreach ($selected_skills as $skill_key) {
    $skills_labels[] = $allowed_skills[$skill_key];
}
$skills_text = implode(', ', $skills_labels);

$stmt = $conn->prepare(
    'INSERT INTO eoi (
        job_ref, first_name, last_name, dob, gender, street, suburb, state, postcode,
        email, phone, skills, other_skills, comments
     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$stmt->bind_param(
    'ssssssssssssss',
    $job_ref,
    $first_name,
    $last_name,
    $dob_sql,
    $gender,
    $street,
    $suburb,
    $state,
    $postcode,
    $email,
    $phone,
    $skills_text,
    $other_skills,
    $comments
);
$stmt->execute();
$eoi_number = (int) $conn->insert_id;
$stmt->close();

$job_title = $valid_jobs[$job_ref] ?? $job_ref;
$conn->close();

// Use Post/Redirect/Get so refreshing the confirmation page never creates duplicate EOIs.
$_SESSION['eoi_confirmation'] = [
    'eoi_number' => $eoi_number,
    'full_name'  => $first_name . ' ' . $last_name,
    'job_title'  => $job_title,
    'job_ref'    => $job_ref,
    'email'      => $email,
    'phone'      => $phone,
];
header('Location: process_eoi.php?confirm=1');
exit;
