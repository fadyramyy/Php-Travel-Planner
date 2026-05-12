<?php
require_once '../config/helpers.php';
requireLogin();
$controller = new TripController();
$controller->handleTripsPageActions();
$trips = $controller->listTripsForCurrentUser();
include '../views/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
  <div><h2 class="section-title mb-1">My Trips</h2><p class="muted mb-0">Each trip is a shared workspace for members, activities, polls, expenses, and documents.</p></div>
  <button class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#newTrip">+ New Trip</button>
</div>
<div id="newTrip" class="collapse"><div class="card p-4 mb-4"><h4>Create a new trip</h4><form method="post" class="row g-3"><div class="col-md-6"><label class="form-label">Trip name</label><input class="form-control" name="name" placeholder="Paris 2026" required></div><div class="col-md-6"><label class="form-label">Destination</label><input class="form-control" name="destination" placeholder="Paris, France" required></div><div class="col-md-4"><label class="form-label">Start date</label><input class="form-control" type="date" name="start_date" required></div><div class="col-md-4"><label class="form-label">End date</label><input class="form-control" type="date" name="end_date" required></div><div class="col-md-4"><label class="form-label">Budget</label><input class="form-control" type="number" step="0.01" name="budget" placeholder="50000"></div><div class="col-12"><button class="btn btn-success">Create Trip</button></div></form></div></div>
<div class="row g-3">
<?php foreach($trips as $t): $pill='pill-'.strtolower($t['status']); $canDelete=in_array(currentTripRole($t['id']), ['admin','organizer']); ?>
  <div class="col-md-6 col-lg-4">
    <div class="card trip-card p-4 h-100">
      <div class="d-flex justify-content-between gap-2">
        <h4 class="mb-1"><?=e($t['name'])?></h4><span class="pill <?=$pill?>"><?=e($t['status'])?></span>
      </div>
      <p class="muted mb-2">📍 <?=e($t['destination'])?></p>
      <p class="mb-2">📅 <?=e($t['start_date'])?> → <?=e($t['end_date'])?></p>
      <p class="mb-0">💰 <?=number_format((float)$t['budget'],2)?> EGP</p>
      <hr>
      <span class="tiny muted">Created by <?=e($t['creator'])?><?=isset($t['member_role'])?' • Your role: '.e($t['member_role']):''?></span>
      <div class="d-flex gap-2 mt-3">
        <a class="btn btn-sm btn-primary flex-fill" href="trip_details.php?id=<?=$t['id']?>">Open Trip</a>
        <?php if($canDelete): ?>
          <form method="post" onsubmit="return confirm('Delete this trip and all its data?')">
            <input type="hidden" name="delete_trip_id" value="<?=$t['id']?>">
            <button class="btn btn-sm btn-danger">Delete</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; if(!$trips): ?><div class="col-12"><div class="card p-5 text-center"><h4>No trips yet</h4><p class="muted">Create your first trip to start testing the project.</p></div></div><?php endif; ?>
</div>
<?php include '../views/footer.php'; ?>
