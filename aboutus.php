<?php
require_once __DIR__ . '/functions.php';

$conn = db_connect();
create_about_table($conn);

$members = [];
$result = $conn->query(
    'SELECT member_name, student_id, photo, part1_work, part2_work, quote_vi, quote_en, dream_job, coding_snack
     FROM about
     ORDER BY sort_order ASC, id ASC'
);
while ($row = $result->fetch_assoc()) {
    $members[] = $row;
}
$conn->close();

$page_title       = 'G05 Retail | About Us';
$page_description = 'Meet Group 5, the team behind the G05 Retail digital platform, and view each member\'s Part 1 and Part 2 project contributions.';
$active_page      = 'about';
$page_stylesheets = ['style.css'];

require __DIR__ . '/header.php';
?>

  <main class="home-main" id="main-content">
    <h1 class="page-title">About Us</h1>
    <p class="page-sub" style="letter-spacing: 0.01em;">Meet the team behind the G05 Retail digital platform.</p>

    <section class="card" aria-labelledby="group-heading">
      <h2 class="card__title" id="group-heading">Our Group</h2>
      <ul class="group-info">
        <li>Group 5 — G05 Retail
          <ul>
            <li>Class Day &amp; Time: Wednesday, 2:30 PM – 4:30 PM</li>
            <li>Project: G05 Digital Retail Recruitment Platform (Part 1 &amp; Part 2)</li>
          </ul>
        </li>
      </ul>
    </section>

    <section class="card" aria-labelledby="group-photo-heading">
      <h2 class="card__title" id="group-photo-heading">Team Photo</h2>
      <figure class="group-photo">
        <img src="<?= e(image_url('group-photo.jpg', 'Group 5 Team Photo')) ?>" alt="Group 5 members Cù Nguyễn Huy Minh, Nguyễn Đình An, and Lê Đắc Phúc" width="900" height="340">
        <figcaption>Group 5 (left to right): Cù Nguyễn Huy Minh, Nguyễn Đình An, and Lê Đắc Phúc.</figcaption>
      </figure>
    </section>

    <section class="card" aria-labelledby="members-heading">
      <h2 class="card__title" id="members-heading">Members and Contributions</h2>
      <dl class="members">
<?php foreach ($members as $member): ?>
        <dt class="profile-header">
          <img src="<?= e(image_url($member['photo'], $member['member_name'])) ?>" alt="<?= e($member['member_name']) ?>" class="profile-img">
          <span class="profile-name"><?= e($member['member_name']) ?></span>
<?php if ($member['student_id'] !== ''): ?>
          <span class="student-id">ID: <?= e($member['student_id']) ?></span>
<?php endif; ?>
        </dt>
        <dd><strong>Part 1 Contribution:</strong> <?= e($member['part1_work']) ?></dd>
        <dd><strong>Part 2 Contribution:</strong> <?= e($member['part2_work']) ?></dd>
        <dd class="quote">
          <span class="lang">Vietnamese:</span> &ldquo;<?= e($member['quote_vi']) ?>&rdquo;<br>
          <span class="lang">English:</span> &ldquo;<?= e($member['quote_en']) ?>&rdquo;
        </dd>
<?php endforeach; ?>
      </dl>
    </section>

    <section class="card" aria-labelledby="fun-facts-heading">
      <h2 class="card__title" id="fun-facts-heading">Fun Facts</h2>
      <div class="table-scroll">
        <table class="fun-facts">
          <caption><strong>Fun facts about each team member</strong></caption>
          <thead>
            <tr>
              <th scope="col">Member</th>
              <th scope="col">Student ID</th>
              <th scope="col">Dream Job</th>
              <th scope="col">Coding Snack</th>
            </tr>
          </thead>
          <tbody>
<?php foreach ($members as $member): ?>
            <tr>
              <td><?= e($member['member_name']) ?></td>
              <td><?= e($member['student_id']) ?></td>
              <td><?= e($member['dream_job']) ?></td>
              <td><?= e($member['coding_snack']) ?></td>
            </tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>

    <section class="card" aria-labelledby="acknowledgement-heading">
      <h2 class="card__title" id="acknowledgement-heading">Acknowledgement of Country</h2>
      <p>We respectfully acknowledge the Wurundjeri People of the Kulin Nation, who are the Traditional Owners of the land on which Swinburne&rsquo;s Australian campuses are located in Melbourne&rsquo;s east and outer-east, and pay our respect to their Elders past, present and emerging. We are honoured to recognise our connection to Wurundjeri Country, history, culture and spirituality through these locations, and strive to ensure that we operate in a manner that respects and honours the Elders and Ancestors of these lands. We also respectfully acknowledge Swinburne&rsquo;s Aboriginal and Torres Strait Islander staff, students, alumni, partners and visitors, and recognise the continuing sovereignties of all Aboriginal and Torres Strait Islander Nations.</p>
    </section>
  </main>

<?php require __DIR__ . '/footer.php'; ?>
