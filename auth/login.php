<?php
require_once '../config/helpers.php';
$controller = new AuthController();
$err = $controller->login();
include '../views/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card p-4">
      <h3>Login</h3>
      <?php if($err): ?><div class="alert alert-danger"><?=e($err)?></div><?php endif; ?>
      <form method="post">
        <input class="form-control mb-2" type="email" name="email" placeholder="Email" required>
        <input class="form-control mb-3" type="password" name="password" placeholder="Password" required>
        <button class="btn btn-primary w-100">Login</button>
      </form>
      <small class="text-muted mt-3">Seed users: admin@debuggedtrips.com / organizer@test.com / member@test.com, password: 123456</small>
    </div>
  </div>
</div>
<?php include '../views/footer.php'; ?>
