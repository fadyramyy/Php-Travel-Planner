<?php
require_once '../config/helpers.php';
$controller = new AdminController();
$controller->handleUserActions();
$users = $controller->listUsers();
include '../views/header.php';
?>
<h2>Admin - Users</h2>
<table class="table">
  <tr><th>Name</th><th>Email</th><th>Role</th><th>Action</th></tr>
  <?php foreach($users as $u): ?>
    <tr>
      <td><?=e($u['name'])?></td>
      <td><?=e($u['email'])?></td>
      <td>
        <form method="post" class="d-flex gap-1">
          <input type="hidden" name="id" value="<?=$u['id']?>">
          <select name="role" class="form-control form-control-sm">
            <option <?=$u['role']=='admin'?'selected':''?>>admin</option>
            <option <?=$u['role']=='organizer'?'selected':''?>>organizer</option>
            <option <?=$u['role']=='member'?'selected':''?>>member</option>
          </select>
          <button class="btn btn-sm btn-success">Save</button>
        </form>
      </td>
      <td><a class="btn btn-sm btn-danger" href="?delete=<?=$u['id']?>" onclick="return confirm('Delete this user?')">Delete</a></td>
    </tr>
  <?php endforeach; ?>
</table>
<?php include '../views/footer.php'; ?>
