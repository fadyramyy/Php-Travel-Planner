<?php
require_once '../config/helpers.php';
requireLogin();
$tripId=(int)($_GET['trip_id'] ?? 0);
requireTripAccess($tripId);
$trip=getTrip($tripId);
if(!$trip) die('Trip not found');
$controller = new ActivityController();
$controller->handleActions($tripId);
$activities = $controller->listActivities($tripId);
include '../views/header.php';
tripHeader($trip,'activities');
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card p-4">
      <h4>Add activity</h4>
      <p class="muted">Use this when the plan has a date/time and belongs on the itinerary. Members suggest; organizer approves.</p>
      <form method="post">
        <label class="form-label">Activity name</label>
        <input class="form-control mb-2" name="name" placeholder="Louvre Museum" required>
        <label class="form-label">Date</label>
        <input id="d" class="form-control mb-2" type="date" name="activity_date" required>
        <div class="row"><div class="col"><label class="form-label">Start</label><input id="s" class="form-control mb-2" type="time" name="start_time" required></div><div class="col"><label class="form-label">End</label><input id="e" class="form-control mb-2" type="time" name="end_time" required></div></div>
        <label class="form-label">Location</label>
        <input class="form-control mb-2" name="location" placeholder="Paris">
        <div id="conflict" class="small fw-bold mb-2"></div>
        <?php if(canManageTrip($tripId)): ?><label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="confirm_now"> Confirm immediately</label><?php endif; ?>
        <button class="btn btn-primary w-100">Save Activity</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card p-4">
      <h4>Itinerary timeline</h4>
      <?php foreach($activities as $a): $cls=strtolower($a['status']); ?>
        <div class="timeline-item <?=$cls?>">
          <div class="d-flex justify-content-between flex-wrap">
            <div><h5 class="mb-1"><?=e($a['name'])?></h5><div class="muted">📅 <?=$a['activity_date']?> • <?=$a['start_time']?>-<?=$a['end_time']?> • 📍 <?=e($a['location'])?></div><div class="tiny muted">Suggested by <?=e($a['creator'])?> • Your RSVP: <?=e($a['my_rsvp'] ?: 'Not answered')?></div></div>
            <span class="pill pill-<?=$cls?>"><?=e($a['status'])?></span>
          </div>
          <div class="mt-2 d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-outline-success" href="?trip_id=<?=$tripId?>&activity=<?=$a['id']?>&rsvp=Going">Going</a>
            <a class="btn btn-sm btn-outline-warning" href="?trip_id=<?=$tripId?>&activity=<?=$a['id']?>&rsvp=Maybe">Maybe</a>
            <a class="btn btn-sm btn-outline-secondary" href="?trip_id=<?=$tripId?>&activity=<?=$a['id']?>&rsvp=Not Going">Not Going</a>
            <?php if(canManageTrip($tripId) && $a['status']==='Pending'): ?><a class="btn btn-sm btn-success" href="?trip_id=<?=$tripId?>&approve=<?=$a['id']?>">Approve</a><a class="btn btn-sm btn-danger" href="?trip_id=<?=$tripId?>&reject=<?=$a['id']?>">Reject</a><?php endif; ?>
            <?php if(canManageTrip($tripId)): ?><form method="post" class="d-inline" onsubmit="return confirm('Delete this activity?')"><input type="hidden" name="delete_activity_id" value="<?=$a['id']?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form><?php endif; ?>
          </div>
          <div class="mt-3">
            <h6 class="mb-2">Comments</h6>
            <?php $commentRows = $controller->listComments((int)$a['id']); ?>
            <?php foreach($commentRows as $c): ?>
              <div class="comment-box tiny"><b><?=e($c['name'])?>:</b> <?=e($c['content'])?><br><span class="muted"><?=e($c['created_at'])?></span></div>
            <?php endforeach; if(!$commentRows): ?><div class="tiny muted mb-2">No comments yet.</div><?php endif; ?>
            <form method="post" class="d-flex gap-2">
              <input type="hidden" name="comment_activity_id" value="<?=$a['id']?>">
              <input class="form-control form-control-sm" name="comment_content" placeholder="Add a comment about this activity..." required>
              <button class="btn btn-sm btn-primary">Comment</button>
            </form>
          </div>
        </div>
      <?php endforeach; if(!$activities) echo '<p class="muted">No activities yet.</p>'; ?>
    </div>
  </div>
</div>
<script>async function chk(){let d=document.getElementById('d').value,s=document.getElementById('s').value,e=document.getElementById('e').value;if(!d||!s||!e)return;let r=await fetch(`check_conflict.php?trip_id=<?=$tripId?>&date=${d}&start=${s}&end=${e}`);let j=await r.json();document.getElementById('conflict').innerHTML=j.conflict?'⚠ Time conflict detected with another activity':'✅ No conflict detected';}['d','s','e'].forEach(id=>document.getElementById(id).onchange=chk)</script>
<?php include '../views/footer.php'; ?>
