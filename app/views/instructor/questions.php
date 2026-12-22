<?php use App\Core\View; use App\Core\Session; ?>
<div class="page-head"><div><h1>Question Review</h1><p>Review content in your assigned subjects. Decisions are recorded with your account.</p></div></div>
<section class="card"><form method="get" action="<?= View::url('reporting/questions') ?>">
<label class="lbl">Subject</label><select class="box" name="subject" onchange="this.form.submit()">
<option value="">All assigned subjects</option>
<?php foreach ($subjects as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $subjectId===(int)$s['id'] ? 'selected' : '' ?>><?= View::e($s['name']) ?></option><?php endforeach ?>
</select></form></section>
<?php if (!$rows): ?><p class="card">No questions found in your assigned subjects. Ask an administrator to assign a subject.</p><?php endif ?>
<?php foreach ($rows as $q): ?>
<section class="card" style="margin-top:12px">
<p><?= View::e($q['subject'].' / '.$q['topic']) ?> · Q<?= (int)$q['id'] ?> · <?= $q['is_validated'] ? 'Validated' : 'Pending' ?></p>
<h3><?= View::e($q['question_text']) ?></h3>
<ul><?php foreach (['A','B','C','D'] as $l): ?><li><?= $l ?>. <?= View::e($q['option_'.strtolower($l)]) ?></li><?php endforeach ?></ul>
<p>Correct: <?= View::e($q['correct_option']) ?> · <?= View::e($q['explanation']) ?></p>
<form method="post" action="<?= View::url('reporting/review') ?>">
<input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
<input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
<label class="lbl">Review note</label><input class="box" name="note" maxlength="2000">
<button class="btn btn-primary" name="decision" value="approve">Approve</button>
<button class="btn btn-ghost" name="decision" value="reject">Reject</button></form>
</section>
<?php endforeach ?>

<?php if ($pages > 1):
 $pageUrl=static function(int $p) use ($subjectId): string {
   return View::url('reporting/questions?'.http_build_query(array_filter(['subject'=>$subjectId,'page'=>$p],static fn($v)=>$v!==null)));
 };
?>
<nav class="card" aria-label="Question pages">
<?php if ($page > 1): ?><a href="<?= View::e($pageUrl($page-1)) ?>">Previous</a><?php endif ?>
<span>Page <?= $page ?> of <?= $pages ?></span>
<?php if ($page < $pages): ?><a href="<?= View::e($pageUrl($page+1)) ?>">Next</a><?php endif ?>
</nav>
<?php endif ?>
