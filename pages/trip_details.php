<?php
require_once '../config/helpers.php';
requireLogin();
$id = (int)$_GET['id'];
requireTripAccess($id);
$trip = getTrip($id);
if(!$trip) die('Trip not found');
$controller = new TripController();
$message = $controller->handleTripDetailsActions($id, $trip);
$members = $controller->getMembers($id);
$stats = $controller->getStats($id);
include '../views/header.php';
tripHeader($trip,'overview');
?>
<?php if($message): ?><div class="alert alert-info"><?=e($message)?></div><?php endif; ?>
<div class="row g-3 mb-4"><div class="col-md-3"><div class="stat"><div class="muted">Activities</div><div class="num"><?=$stats['activities']?></div></div></div><div class="col-md-3"><div class="stat"><div class="muted">Polls</div><div class="num"><?=$stats['polls']?></div></div></div><div class="col-md-3"><div class="stat"><div class="muted">Expenses</div><div class="num"><?=$stats['expenses']?></div></div></div><div class="col-md-3"><div class="stat"><div class="muted">Documents</div><div class="num"><?=$stats['documents']?></div></div></div></div>
<div class="row g-3">
  <div class="col-lg-7"><div class="card p-4"><h4>Members</h4><p class="muted">Multiple people use one trip by being added as trip members. They must register first, then the organizer adds their email here.</p><table class="table"><tr><th>Name</th><th>Email</th><th>Trip Role</th><?php if(canManageTrip($id)): ?><th>Change Role</th><?php endif; ?></tr><?php foreach($members as $m): ?><tr><td><?=e($m['name'])?></td><td><?=e($m['email'])?></td><td><span class="pill pill-planning"><?=e($m['role'])?></span></td><?php if(canManageTrip($id)): ?><td><form method="post" class="d-flex gap-2"><input type="hidden" name="update_member_role" value="1"><input type="hidden" name="member_user_id" value="<?=$m['id']?>"><select class="form-select form-select-sm" name="new_role"><option value="member" <?=$m['role']==='member'?'selected':''?>>Member</option><option value="editor" <?=$m['role']==='editor'?'selected':''?>>Editor</option><option value="organizer" <?=$m['role']==='organizer'?'selected':''?>>Organizer</option></select><button class="btn btn-sm btn-primary">Save</button></form></td><?php endif; ?></tr><?php endforeach; ?></table></div></div>
  <div class="col-lg-5"><div class="card p-4"><h4>Add member to this trip</h4><?php if(canManageTrip($id)): ?><form method="post"><label class="form-label">Registered user email</label><input class="form-control mb-2" type="email" name="member_email" placeholder="friend@example.com" required><label class="form-label">Role inside trip</label><select class="form-select mb-3" name="member_role"><option value="member">Member</option><option value="editor">Editor</option><option value="organizer">Organizer</option></select><button class="btn btn-primary">Add Member</button></form><?php else: ?><p class="muted">Only organizer/editor can add members.</p><?php endif; ?></div>
  <div class="callout mt-3"><b>Quick meaning:</b><br>Poll = vote before deciding. Activity = confirmed/suggested plan in the itinerary. Expense = money someone paid, split between trip members.</div></div>
</div>
<?php include '../views/footer.php'; ?>
