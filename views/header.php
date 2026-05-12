<?php require_once __DIR__.'/../config/helpers.php'; ?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Debugged Trips</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/debugged_trips/assets/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg bg-white mb-4 sticky-top">
  <div class="container">
    <a class="navbar-brand fw-bold" href="/debugged_trips/index.php"><span class="brand-dot"></span>Debugged Trips</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div id="nav" class="collapse navbar-collapse">
      <div class="ms-auto d-flex flex-wrap gap-2 align-items-center">
      <?php if(isLogged()): ?>
        <span class="tiny muted me-2">Signed in as <b><?=e(user()['name'])?></b></span>
        <a class="btn btn-sm btn-outline-dark" href="/debugged_trips/pages/dashboard.php">Dashboard</a>
        <a class="btn btn-sm btn-outline-primary" href="/debugged_trips/pages/trips.php">Trips</a>
        <?php if(user()['role']=='admin'): ?><a class="btn btn-sm btn-warning" href="/debugged_trips/admin/users.php">Admin</a><?php endif; ?>
        <a class="btn btn-sm btn-danger" href="/debugged_trips/auth/logout.php">Logout</a>
      <?php else: ?>
        <a class="btn btn-sm btn-primary" href="/debugged_trips/auth/login.php">Login</a>
        <a class="btn btn-sm btn-outline-primary" href="/debugged_trips/auth/register.php">Register</a>
      <?php endif; ?>
      </div>
    </div>
  </div>
</nav>
<main class="container pb-5">
