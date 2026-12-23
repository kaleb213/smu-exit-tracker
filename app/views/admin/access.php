<?php
use App\Core\View;
use App\Core\Session;

$filters = [
    'student_search' => $studentSearch, 'student_page' => $studentPage,
    'assignment_search' => $assignmentSearch, 'assignment_page' => $assignmentPage,
];
$pageUrl = static function (string $key, int $page) use ($filters): string {
    return View::url('admin/access') . '?' . http_build_query(array_merge($filters, [$key => $page]));
};
?>
<div class="page-head">
  <div>
    <h1>Registration &amp; assignments</h1>
    <p>Manage approved student IDs and instructor subject access.</p>
  </div>
</div>

<div class="access-layout">
  <section class="card access-panel" aria-labelledby="approved-title">
    <div class="access-heading">
      <div>
        <div class="access-eyebrow">STUDENT REGISTRATION</div>
        <h2 id="approved-title">Approved student IDs</h2>
        <p>Approve an ID to allow a student to create an account.</p>
      </div>
      <span class="access-count"><?= (int)$studentTotal ?> <?= $studentSearch !== '' ? 'matches' : 'IDs' ?></span>
    </div>
    <form class="access-entry" method="post" action="<?= View::url('admin/approveid') ?>">
      <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
      <div class="access-field">
        <label class="lbl" for="approve-student-id">Student ID</label>
        <input class="box" id="approve-student-id" name="id_number" placeholder="RCD/0253/2015" maxlength="30" required>
      </div>
      <button class="btn btn-primary" type="submit">Approve ID</button>
    </form>

    <form class="access-search" method="get" action="<?= View::url('admin/access') ?>">
      <label class="visually-hidden" for="student-search">Search approved IDs or student names</label>
      <input class="box" id="student-search" name="student_search" value="<?= View::e($studentSearch) ?>" placeholder="Search ID or student name" maxlength="100">
      <input type="hidden" name="assignment_search" value="<?= View::e($assignmentSearch) ?>">
      <input type="hidden" name="assignment_page" value="<?= (int)$assignmentPage ?>">
      <button class="btn btn-ghost btn-sm" type="submit">Search</button>
      <?php if ($studentSearch !== ''): ?>
        <a class="access-clear" href="<?= View::e(View::url('admin/access').'?'.http_build_query(array_merge($filters, ['student_search'=>'','student_page'=>1]))) ?>">Clear</a>
      <?php endif; ?>
    </form>
    <div class="access-list-head access-students" aria-hidden="true">
      <span>Student ID</span><span>Account</span><span>Status</span><span>Action</span>
    </div>
    <ul class="access-list">
      <?php foreach ($approved as $a): ?>
        <li class="access-row access-students">
          <div class="access-cell"><span class="access-mobile-label">Student ID</span><strong class="access-id"><?= View::e($a['id_number']) ?></strong></div>
          <div class="access-cell"><span class="access-mobile-label">Account</span><?= $a['name'] !== null ? View::e($a['name']) : '—' ?></div>
          <div class="access-cell"><span class="access-mobile-label">Status</span>
            <span class="access-status <?= $a['account_status'] === 'deactivated' ? 'is-muted' : ($a['name'] !== null ? 'is-ready' : 'is-pending') ?>">
              <?= $a['account_status'] === 'deactivated' ? 'Deactivated' : ($a['name'] !== null ? 'Registered' : 'Awaiting registration') ?>
            </span>
          </div>
          <form class="access-action" method="post" action="<?= View::url('admin/removeid') ?>" data-confirm="Remove this ID from the registration approval list? Existing accounts will remain unchanged.">
            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
            <input type="hidden" name="id_number" value="<?= View::e($a['id_number']) ?>">
            <button class="btn btn-ghost btn-sm" type="submit">Remove approval</button>
          </form>
        </li>
      <?php endforeach; ?>
      <?php if (!$approved): ?><li class="access-empty">No approved IDs match this view.</li><?php endif; ?>
    </ul>
    <div class="access-pagination">
      <span>Page <?= (int)$studentPage ?> of <?= (int)$studentPages ?></span>
      <div>
        <?php if ($studentPage > 1): ?><a href="<?= View::e($pageUrl('student_page',$studentPage-1)) ?>">Previous</a><?php endif; ?>
        <?php if ($studentPage < $studentPages): ?><a href="<?= View::e($pageUrl('student_page',$studentPage+1)) ?>">Next</a><?php endif; ?>
      </div>
    </div>
  </section>

  <section class="card access-panel" aria-labelledby="instructors-title">
    <div class="access-heading">
      <div>
        <div class="access-eyebrow">INSTRUCTOR ACCESS</div>
        <h2 id="instructors-title">Subject assignments</h2>
        <p>Assign subjects to instructors for question review.</p>
      </div>
      <span class="access-count"><?= (int)$assignmentTotal ?> <?= $assignmentSearch !== '' ? 'matches' : 'assignments' ?></span>
    </div>
    <form class="access-entry" method="post" action="<?= View::url('admin/assignsubject') ?>">
      <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
      <div class="access-field">
        <label class="lbl" for="assign-instructor">Instructor</label>
        <select class="box" id="assign-instructor" name="user_id" required>
          <option value="">Select instructor</option>
          <?php foreach ($instructors as $i): ?>
            <option value="<?= (int)$i['id'] ?>"><?= View::e($i['name'].' · '.$i['id_number']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="access-field">
        <label class="lbl" for="assign-subject">Subject</label>
        <select class="box" id="assign-subject" name="subject_id" required>
          <option value="">Select subject</option>
          <?php foreach ($subjects as $s): ?>
            <option value="<?= (int)$s['id'] ?>"><?= View::e($s['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn-primary" name="operation" value="add" type="submit" <?= !$instructors || !$subjects ? 'disabled' : '' ?>>Assign subject</button>
    </form>
    <?php if (!$instructors || !$subjects): ?><p class="access-help">Add an active instructor and a subject before making an assignment.</p><?php endif; ?>

    <form class="access-search" method="get" action="<?= View::url('admin/access') ?>">
      <label class="visually-hidden" for="assignment-search">Search instructors or subjects</label>
      <input class="box" id="assignment-search" name="assignment_search" value="<?= View::e($assignmentSearch) ?>" placeholder="Search instructor, staff ID or subject" maxlength="100">
      <input type="hidden" name="student_search" value="<?= View::e($studentSearch) ?>">
      <input type="hidden" name="student_page" value="<?= (int)$studentPage ?>">
      <button class="btn btn-ghost btn-sm" type="submit">Search</button>
      <?php if ($assignmentSearch !== ''): ?>
        <a class="access-clear" href="<?= View::e(View::url('admin/access').'?'.http_build_query(array_merge($filters, ['assignment_search'=>'','assignment_page'=>1]))) ?>">Clear</a>
      <?php endif; ?>
    </form>
    <div class="access-list-head access-assignments" aria-hidden="true">
      <span>Instructor</span><span>Subject</span><span>Action</span>
    </div>
    <ul class="access-list">
      <?php foreach ($assignments as $a): ?>
        <li class="access-row access-assignments">
          <div class="access-cell"><span class="access-mobile-label">Instructor</span>
            <strong><?= View::e($a['name']) ?></strong>
            <small><?= View::e($a['id_number']) ?><?= $a['status'] !== 'active' ? ' · Deactivated' : '' ?></small>
          </div>
          <div class="access-cell"><span class="access-mobile-label">Subject</span><?= View::e($a['subject']) ?></div>
          <form class="access-action" method="post" action="<?= View::url('admin/assignsubject') ?>" data-confirm="Remove this instructor's access to this subject?">
            <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
            <input type="hidden" name="user_id" value="<?= (int)$a['user_id'] ?>">
            <input type="hidden" name="subject_id" value="<?= (int)$a['subject_id'] ?>">
            <button class="btn btn-ghost btn-sm" name="operation" value="remove" type="submit">Remove</button>
          </form>
        </li>
      <?php endforeach; ?>
      <?php if (!$assignments): ?><li class="access-empty">No subject assignments match this view.</li><?php endif; ?>
    </ul>
    <div class="access-pagination">
      <span>Page <?= (int)$assignmentPage ?> of <?= (int)$assignmentPages ?></span>
      <div>
        <?php if ($assignmentPage > 1): ?><a href="<?= View::e($pageUrl('assignment_page',$assignmentPage-1)) ?>">Previous</a><?php endif; ?>
        <?php if ($assignmentPage < $assignmentPages): ?><a href="<?= View::e($pageUrl('assignment_page',$assignmentPage+1)) ?>">Next</a><?php endif; ?>
      </div>
    </div>
  </section>
</div>
