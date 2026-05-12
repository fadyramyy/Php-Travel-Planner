<?php
require_once '../config/helpers.php';
requireLogin();
$tripId=(int)$_GET['trip_id'];
requireTripAccess($tripId);
$trip=getTrip($tripId);
if(!$trip) die('Trip not found');
$controller = new DocumentController();
$msg = $controller->handleActions($tripId);
$acts = $controller->listActivitiesForSelect($tripId);
$docs = $controller->listDocuments($tripId);
include '../views/header.php';
tripHeader($trip,'documents');
?>
<?php if($msg): ?><div class="alert alert-info"><?=e($msg)?></div><?php endif; ?>
<div class="row g-3"><div class="col-lg-4"><div class="card p-4"><h4>Upload travel PDF</h4><p class="muted">Tickets can be linked to activities. Sensitive documents are marked for restricted access in the design.</p><form method="post" enctype="multipart/form-data"><label class="form-label">Title</label><input class="form-control mb-2" name="title" placeholder="Flight ticket" required><label class="form-label">Type</label><select class="form-select mb-2" name="type"><option value="ticket">Ticket</option><option value="passport">Passport</option><option value="insurance">Insurance</option><option value="other">Other</option></select><label class="form-label">Link to activity</label><select class="form-select mb-2" name="activity_id"><option value="">No activity</option><?php foreach($acts as $a): ?><option value="<?=$a['id']?>"><?=e($a['name'])?></option><?php endforeach; ?></select><input class="form-control mb-2" type="file" name="pdf" accept="application/pdf" required><label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_sensitive"> Sensitive document</label><button class="btn btn-success w-100">Upload</button></form></div></div><div class="col-lg-8"><div class="card p-4"><h4>Document vault</h4><table class="table"><tr><th>Title</th><th>Type</th><th>Activity</th><th>Uploaded by</th><th>File</th><th>Action</th></tr><?php foreach($docs as $d): if(!$controller->canViewDocument($d, $tripId)) continue; ?><tr><td><?=e($d['title'])?> <?=$d['is_sensitive']?'🔒':''?></td><td><?=e($d['type'])?></td><td><?=e($d['activity'] ?: '-')?></td><td><?=e($d['uploader'])?></td><td><a class="btn btn-sm btn-outline-primary" href="../uploads/<?=e($d['filename'])?>" target="_blank">Open</a></td><td><?php if(canManageTrip($tripId) || (int)$d['uploaded_by']===(int)user()['id']): ?><form method="post" onsubmit="return confirm('Delete this document?')"><input type="hidden" name="delete_document_id" value="<?=$d['id']?>"><button class="btn btn-sm btn-danger">Delete</button></form><?php else: ?><span class="tiny muted">-</span><?php endif; ?></td></tr><?php endforeach; if(!$docs) echo '<tr><td colspan="6" class="muted">No documents yet.</td></tr>'; ?></table></div></div></div>
<?php include '../views/footer.php'; ?>
