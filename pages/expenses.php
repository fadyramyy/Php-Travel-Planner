<?php
require_once '../config/helpers.php';
requireLogin();
$tripId=(int)($_GET['trip_id'] ?? 0);
requireTripAccess($tripId);
$trip=getTrip($tripId);
if(!$trip) die('Trip not found');
$controller = new ExpenseController();
$members = $controller->getMembers($tripId);
$error = $controller->handleActions($tripId, $members);
$expenses = $controller->listExpenses($tripId);
$balance = $controller->calculateBalance($members, $expenses);
$settlements = $controller->minimumSettlements($balance);
include '../views/header.php';
tripHeader($trip,'expenses');
?>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="card p-4">
      <h4>Add expense</h4>
      <p class="muted">Use this after someone pays. Choose equal split for normal cases or custom split when members pay different shares.</p>
      <form method="post">
        <label class="form-label">Expense title</label>
        <input class="form-control mb-2" name="title" placeholder="Dinner" required>

        <label class="form-label">Amount</label>
        <input class="form-control mb-2" type="number" step="0.01" name="amount" id="expenseAmount" placeholder="600" required>

        <label class="form-label">Paid by</label>
        <select class="form-select mb-2" name="paid_by">
          <?php foreach($members as $m): ?>
            <option value="<?=$m['id']?>" <?=$m['id']==user()['id']?'selected':''?>><?=e($m['name'])?></option>
          <?php endforeach; ?>
        </select>

        <label class="form-label">Category</label>
        <input class="form-control mb-2" name="category" placeholder="Food / Transport / Hotel">

        <label class="form-label">Split type</label>
        <select class="form-select mb-3" name="split_type" id="splitType">
          <option value="equal">Equal split</option>
          <option value="custom">Custom / uneven split</option>
        </select>

        <div id="equalBox" class="mb-3">
          <div class="tiny muted mb-1">Split between:</div>
          <?php foreach($members as $m): ?>
            <label class="d-block tiny mb-1"><input type="checkbox" name="split_members[]" value="<?=$m['id']?>" checked> <?=e($m['name'])?></label>
          <?php endforeach; ?>
        </div>

        <div id="customBox" class="mb-3" style="display:none">
          <div class="tiny muted mb-2">Enter each member's share. The total must equal the expense amount.</div>
          <?php foreach($members as $m): ?>
            <div class="input-group input-group-sm mb-2">
              <span class="input-group-text" style="min-width:120px"><?=e($m['name'])?></span>
              <input type="number" step="0.01" min="0" class="form-control custom-share" name="custom_share[<?=$m['id']?>]" placeholder="0.00">
            </div>
          <?php endforeach; ?>
          <div class="tiny">Custom total: <b id="customTotal">0.00</b> EGP</div>
        </div>

        <button class="btn btn-primary w-100">Add Expense</button>
      </form>
      <div class="callout mt-3 tiny">Example: If Mina paid 600, a custom split can be Mina 300, Sara 200, Mark 100. The system then calculates who owes the payer.</div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card p-4 mb-3">
      <h4>Expense list</h4>
      <table class="table">
        <tr><th>Title</th><th>Amount</th><th>Category</th><th>Paid by</th><th>Action</th></tr>
        <?php foreach($expenses as $r): ?>
          <tr><td><?=e($r['title'])?></td><td><?=number_format((float)$r['amount'],2)?> EGP</td><td><?=e($r['category'])?></td><td><?=e($r['paid'])?></td><td><?php if(canManageTrip($tripId) || (int)$r['paid_by']===(int)user()['id']): ?><form method="post" onsubmit="return confirm('Delete this expense?')"><input type="hidden" name="delete_expense_id" value="<?=$r['id']?>"><button class="btn btn-sm btn-danger">Delete</button></form><?php else: ?><span class="tiny muted">-</span><?php endif; ?></td></tr>
        <?php endforeach; if(!$expenses) echo '<tr><td colspan="5" class="muted">No expenses yet.</td></tr>'; ?>
      </table>
    </div>
    <?php $meId=(int)user()['id']; $meBal=$balance[$meId] ?? null; if($meBal): $meNet=$meBal['paid']-$meBal['share']; ?>
    <div class="card p-4 mb-3">
      <h4>Personal debt summary</h4>
      <p class="muted">This is the current logged-in member's personal paid/share balance.</p>
      <div class="row g-2">
        <div class="col-md-4"><div class="money-card"><div class="tiny muted">You paid</div><b><?=number_format($meBal['paid'],2)?> EGP</b></div></div>
        <div class="col-md-4"><div class="money-card"><div class="tiny muted">Your share</div><b><?=number_format($meBal['share'],2)?> EGP</b></div></div>
        <div class="col-md-4"><div class="money-card"><div class="tiny muted">Net balance</div><b class="<?=$meNet>=0?'receive':'owe'?>"><?=number_format($meNet,2)?> EGP</b></div></div>
      </div>
      <div class="tiny muted">Positive means the group owes you. Negative means you owe the group.</div>
    </div>
    <?php endif; ?>
    <div class="card p-4">
      <h4>Settlement summary</h4>
      <p class="muted">Minimum payment list needed to settle debts.</p>
      <?php foreach($settlements as $s): ?>
        <div class="money-card"><span class="owe"><?=e($s[0])?></span> pays <span class="receive"><?=e($s[1])?></span> <b><?=number_format($s[2],2)?> EGP</b></div>
      <?php endforeach; if(!$settlements) echo '<p class="muted mb-0">No debts to settle yet.</p>'; ?>
      <hr>
      <h6>Balance details</h6>
      <?php foreach($balance as $b): $net=$b['paid']-$b['share']; ?>
        <div class="tiny"><?=e($b['name'])?>: paid <?=number_format($b['paid'],2)?>, share <?=number_format($b['share'],2)?>, net <b><?=number_format($net,2)?></b></div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<script>
const splitType = document.getElementById('splitType');
const equalBox = document.getElementById('equalBox');
const customBox = document.getElementById('customBox');
const totalLabel = document.getElementById('customTotal');
function updateSplitView(){
  const isCustom = splitType.value === 'custom';
  equalBox.style.display = isCustom ? 'none' : 'block';
  customBox.style.display = isCustom ? 'block' : 'none';
}
function updateCustomTotal(){
  let total = 0;
  document.querySelectorAll('.custom-share').forEach(input => total += parseFloat(input.value || 0));
  totalLabel.textContent = total.toFixed(2);
}
splitType.addEventListener('change', updateSplitView);
document.querySelectorAll('.custom-share').forEach(input => input.addEventListener('input', updateCustomTotal));
updateSplitView();
</script>
<?php include '../views/footer.php'; ?>
