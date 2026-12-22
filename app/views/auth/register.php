<?php
use App\Core\View;
use App\Core\Session;
?>
<div class="auth-wrap register-wrap">
  <div class="auth-hero">
    <div class="crest-big" aria-hidden="true"></div>
    <span class="badge">STUDENT REGISTRATION</span>
    <h1>Create a student<br>account</h1>
    <p>Register with your approved university student ID to access practice exams, mock exams and personal progress reports.</p>
    <div class="feat"><span>Topic-based practice</span><span>Progress tracking</span></div>
    <div class="auth-foot"><?= View::e(APP_INSTITUTION) ?> &middot; <?= View::e(APP_DEPARTMENT) ?></div>
  </div>
  <section class="auth-panel register-panel" aria-labelledby="register-title">
    <div class="auth-top"><div class="crest-sm" aria-hidden="true"></div><div><b>Exit Exam Preparation</b><small>Student Portal</small></div></div>
    <div class="eyebrow">ACCOUNT REGISTRATION</div>
    <h2 id="register-title">Create account</h2>
    <p class="auth-sub">Enter your student details to set up your account.</p>
    <?php if (!empty($errors)): ?>
      <div class="auth-errors" role="alert">
        <ul><?php foreach ($errors as $er): ?><li><?= View::e($er) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>
    <div id="register-errors" class="auth-errors" role="alert" hidden></div>
    <form id="register-form" method="post" action="<?= View::url('auth/doregister') ?>">
      <input type="hidden" name="_csrf" value="<?= View::e(Session::csrfToken()) ?>">
      <div class="auth-field">
        <label for="register-name">Full name</label>
        <input id="register-name" type="text" name="name" placeholder="Enter your full name" autocomplete="name" minlength="2" maxlength="100" value="<?= View::e($old['name'] ?? '') ?>" required>
      </div>
      <div class="auth-field">
        <label for="register-id">Student ID</label>
        <input id="register-id" type="text" name="id_number" placeholder="RCD/0253/2015" autocomplete="username" autocapitalize="characters" spellcheck="false" maxlength="13" pattern="[A-Z]{3}/[0-9]{4}/[0-9]{4}" aria-describedby="register-id-help" value="<?= View::e($old['id_number'] ?? '') ?>" required>
        <small id="register-id-help">Use your approved university ID in the format shown.</small>
      </div>
      <div class="auth-field">
        <label for="register-password">Password</label>
        <div class="password-field auth-password">
          <input id="register-password" type="password" name="password" placeholder="Create a password" autocomplete="new-password" minlength="<?= (int) MIN_PASSWORD_LENGTH ?>" aria-describedby="register-password-help" required>
          <button class="password-toggle" type="button" data-password-toggle="register-password" aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>
        </div>
        <small id="register-password-help">Use at least <?= (int) MIN_PASSWORD_LENGTH ?> characters.</small>
      </div>
      <div class="auth-field">
        <label for="register-password-confirm">Confirm password</label>
        <div class="password-field auth-password">
          <input id="register-password-confirm" type="password" name="password_confirm" placeholder="Re-enter your password" autocomplete="new-password" minlength="<?= (int) MIN_PASSWORD_LENGTH ?>" required>
          <button class="password-toggle" type="button" data-password-toggle="register-password-confirm" aria-label="Show password" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></button>
        </div>
      </div>
      <button class="btn btn-white auth-submit" type="submit">Create account</button>
    </form>
    <div class="center-link">Already have an account? <a class="link" href="<?= View::url('auth/login') ?>">Sign in</a></div>
  </section>
</div>
