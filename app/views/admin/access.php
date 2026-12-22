<?php use App\Core\View; use App\Core\Session; ?>
<div class="page-head"><div><h1>Registration &amp; assignments</h1><p>Approve verified student IDs and assign instructors to subjects for question review.</p></div></div>
<div class="grid g2">
<section class="card"><h2>Approved student IDs</h2>
<form method="post" action="<?= View::url('admin/approveid') ?>">
<input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
<label class="lbl">Student ID</label><input class="box" name="id_number" required maxlength="30">
<button class="btn btn-primary" type="submit">Approve ID</button></form>
<?php foreach ($approved as $a): ?>
<form method="post" action="<?= View::url('admin/removeid') ?>">
<input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
<input type="hidden" name="id_number" value="<?= View::e($a['id_number']) ?>">
<?= View::e($a['id_number']) ?> <button class="btn btn-ghost btn-sm">Remove approval</button></form>
<?php endforeach ?>
</section>
<section class="card"><h2>Instructor subjects</h2>
<form method="post" action="<?= View::url('admin/assignsubject') ?>">
<input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
<label class="lbl">Instructor</label><select class="box" name="user_id" required>
<?php foreach ($instructors as $i): ?><option value="<?= (int)$i['id'] ?>"><?= View::e($i['name']) ?></option><?php endforeach ?></select>
<label class="lbl">Subject</label><select class="box" name="subject_id" required>
<?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>"><?= View::e($s['name']) ?></option><?php endforeach ?></select>
<button class="btn btn-primary" name="operation" value="add">Assign</button>
<button class="btn btn-ghost" name="operation" value="remove">Remove</button></form>
<ul><?php foreach ($assignments as $a): ?><li><?= View::e($a['name'].' — '.$a['subject']) ?></li><?php endforeach ?></ul>
</section></div>
