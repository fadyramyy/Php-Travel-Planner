<?php
require_once '../config/helpers.php';
requireLogin();
$tripId=(int)$_GET['trip_id'];
requireTripAccess($tripId);
$trip=getTrip($tripId);
if(!$trip) die('Trip not found');
$controller = new PollController();
$controller->handleActions($tripId);
$polls = $controller->listPolls($tripId);
include '../views/header.php';
tripHeader($trip,'polls');
?>
<div class="row g-3">
  <div class="col-lg-4"><div class="card p-4"><h4>Create poll</h4><p class="muted">Use polls when the group has not decided yet. Example: “Where should we go?”</p><form method="post"><label class="form-label">Question</label><input class="form-control mb-2" name="question" placeholder="Where should we go on Day 2?" required><label class="form-label">Deadline</label><input class="form-control mb-2" type="datetime-local" name="deadline" required><label class="form-label">Options, one per line</label><textarea class="form-control mb-3" name="options" rows="5" placeholder="Louvre Museum&#10;Eiffel Tower&#10;Disneyland" required></textarea><button class="btn btn-success w-100">Create Poll</button></form></div></div>
  <div class="col-lg-8"><div class="card p-4"><h4>Polls & voting</h4><?php foreach($polls as $p): $options=$controller->listOptions((int)$p['id']); $max=max(1,(int)$p['total_votes']); ?><div class="border rounded-4 p-3 mb-3"><div class="d-flex justify-content-between flex-wrap"><div><h5><?=e($p['question'])?></h5><div class="tiny muted">By <?=e($p['creator'])?> • Deadline: <?=e($p['deadline'])?> • <?=$p['total_votes']?> votes</div></div><span class="pill <?=$p['status']==='open'?'pill-confirmed':'pill-rejected'?>"><?=e($p['status'])?></span></div><hr><?php foreach($options as $o): $pct=round(($o['c']/$max)*100); ?><div class="option-row"><div class="flex-grow-1"><b><?=e($o['option_text'])?></b><div class="progress mt-1"><div class="progress-bar" style="width:<?=$pct?>%"></div></div><span class="tiny muted"><?=$o['c']?> vote(s)</span></div><?php if($p['status']==='open'): ?><a class="btn btn-sm btn-outline-primary" href="?trip_id=<?=$tripId?>&poll=<?=$p['id']?>&vote=<?=$o['id']?>">Vote</a><?php endif; ?></div><?php endforeach; ?><?php if(canManageTrip($tripId) && $p['status']==='open'): ?><a class="btn btn-sm btn-dark mt-2" href="?trip_id=<?=$tripId?>&close=<?=$p['id']?>">Close Poll</a><?php endif; ?><?php if(canManageTrip($tripId)): ?><form method="post" class="d-inline ms-2" onsubmit="return confirm('Delete this poll?')"><input type="hidden" name="delete_poll_id" value="<?=$p['id']?>"><button class="btn btn-sm btn-outline-danger mt-2">Delete</button></form><?php endif; ?><div class="tiny muted mt-2">After voting, the organizer can manually add the winning option as an activity.</div></div><?php endforeach; if(!$polls) echo '<p class="muted">No polls yet.</p>'; ?></div></div>
</div>
<?php include '../views/footer.php'; ?>
