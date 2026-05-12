<?php
require_once '../config/helpers.php';
$controller = new AuthController();
$err = $controller->register();
include '../views/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card p-4">
      <h3>Register</h3>
      <?php if($err): ?><div class="alert alert-danger"><?=e($err)?></div><?php endif; ?>
      <form method="post">
        <input class="form-control mb-2" name="name" placeholder="Name" required>
        <input class="form-control mb-2" type="email" name="email" placeholder="Email" required>
        <input class="form-control mb-3" type="password" name="password" placeholder="Password" required>
        <button class="btn btn-primary w-100">Create account</button>
      </form>
    </div>
  </div>
</div>
<?php include '../views/footer.php'; ?>
