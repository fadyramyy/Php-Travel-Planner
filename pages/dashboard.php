<?php
require_once '../config/helpers.php';
requireLogin();
$controller = new DashboardController();
$data = $controller->getDashboardData();
include '../views/header.php';
?>
<div class="hero mb-4"><h1>Welcome back, <?=e(user()['name'])?> 👋</h1><p class="mb-0">Plan together, vote before deciding, split expenses clearly, and keep travel PDFs in one place.</p></div>
<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="stat"><div class="muted">My Trips</div><div class="num"><?=$data['trip_count']?></div></div></div>
  <div class="col-md-4"><div class="stat"><div class="muted">Activities Visible</div><div class="num"><?=$data['activity_count']?></div></div></div>
  <div class="col-md-4"><div class="stat"><div class="muted">Total Group Spending</div><div class="num"><?=number_format($data['expense_total'],0)?> EGP</div></div></div>
</div>
<div class="row g-3">
  <div class="col-md-8"><div class="card p-4"><h4>How the system works</h4><ol class="mb-0"><li>Create a trip. You become the organizer.</li><li>Add registered users as members by email.</li><li>Use polls when the group has not decided yet.</li><li>Use activities when something is part of the itinerary.</li><li>Add expenses after someone pays; the system splits it between trip members.</li></ol></div></div>
  <div class="col-md-4"><div class="card p-4"><h4>Notifications</h4><?php foreach($data['notifications'] as $n): ?><p class="mb-2">🔔 <?=e($n['message'])?></p><?php endforeach; if(!$data['notifications']) echo '<p class="muted mb-0">No notifications yet.</p>'; ?></div></div>
</div>
<?php include '../views/footer.php'; ?>
