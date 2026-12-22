<?php
use App\Core\View;
use App\Core\Session;
?>
<div class="auth-wrap login-wrap">
  <div class="auth-hero">
    <div class="crest-big" aria-hidden="true"></div>
    <span class="badge">ST. MARY'S UNIVERSITY</span>
    <h1>Exit Exam Preparation<br>&amp; Progress Tracker</h1>
    <p>Access structured practice, complete timed mock exams and monitor your progress in one university learning platform.</p>
    <div class="feat"><span>Practice exams</span><span>Mock exams</span><span>Progress reports</span></div>
    <div class="auth-foot"><?= View::e(APP_INSTITUTION) ?> &middot; <?= View::e(APP_DEPARTMENT) ?></div>
  </div>
  <section class="auth-panel login-panel" aria-labelledby="login-title">
    <div class="auth-top"><div class="crest-sm" aria-hidden="true"></div><div><b>Exit Exam Preparation</b><small>University Portal</small></div></div>
    <div class="eyebrow">ACCOUNT ACCESS</div>
    <h2 id="login-title">Sign in</h2>
    <p class="auth-sub">Enter your student or staff credentials.</p>
    <?php if (!empty($notice)): ?><div class="auth-notice" role="status"><?= View::e($notice) ?></div><?php endif; ?>
    <?php if (!empty($error)): ?><div class="auth-errors" role="alert"><?= View::e($error) ?></div><?php endif; ?>
    <form id="login-form" method="post" action="<?= View::url('auth/dologin') ?>">
      <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
      <div class="auth-field">
        <label for="login-id">Student or staff ID</label>
        <input id="login-id" type="text" name="id_number" placeholder="Enter your ID" autocomplete="username" spellcheck="false" required>
      </div>
      <div class="auth-field">
        <label for="login-password">Password</label>
        <div class="password-field auth-password">
          <input id="login-password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
          <button class="password-toggle" type="button" data-password-toggle="login-password" aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>
        </div>
      </div>
      <button class="btn btn-white auth-submit" type="submit">Sign in</button>
    </form>
    <div class="center-link">New student? <a class="link" href="<?= View::url('auth/register') ?>">Create an account</a></div>
    <div class="hint">Instructor and administrator accounts are managed by the system administrator.</div>
  </section>
</div>
