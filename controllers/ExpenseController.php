<?php
class ExpenseController {
    private Expense $expenseModel;

    public function __construct() {
        $this->expenseModel = new Expense();
    }

    public function getMembers(int $tripId): array {
        $stmt = db()->prepare('SELECT u.id,u.name FROM trip_members tm JOIN users u ON u.id=tm.user_id WHERE tm.trip_id=? ORDER BY u.name');
        $stmt->execute([$tripId]);
        $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $members ?: [['id'=>user()['id'], 'name'=>user()['name']]];
    }

    public function handleActions(int $tripId, array $members): string {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_expense_id'])) {
            $this->deleteExpense($tripId, (int)$_POST['delete_expense_id']);
            header('Location: expenses.php?trip_id=' . $tripId);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return $this->createExpense($tripId, $members, $_POST);
        }

        return '';
    }

    public function createExpense(int $tripId, array $members, array $data): string {
        $amount = (float)($data['amount'] ?? 0);
        $paidBy = (int)($data['paid_by'] ?? user()['id']);
        $splitType = $data['split_type'] ?? 'equal';

        if ($amount <= 0) {
            return 'Amount must be greater than zero.';
        }

        try {
            // Strategy Pattern: choose the expense splitting algorithm at runtime.
            $strategy = ($splitType === 'custom') ? new CustomSplitStrategy() : new EqualSplitStrategy();
            $this->expenseModel->addWithStrategy(
                $tripId,
                $paidBy,
                trim($data['title']),
                $amount,
                trim($data['category']),
                $strategy,
                $members,
                $data
            );
            audit('Log Expense', $data['title']);
            header('Location: expenses.php?trip_id=' . $tripId);
            exit;
        } catch (InvalidArgumentException $ex) {
            return $ex->getMessage();
        } catch (Exception $ex) {
            return 'Could not save the expense. Please try again.';
        }
    }

    public function deleteExpense(int $tripId, int $expenseId): void {
        $expense = $this->expenseModel->findByTrip($expenseId, $tripId);
        if ($expense && (canManageTrip($tripId) || (int)$expense['paid_by'] === (int)user()['id'])) {
            $this->expenseModel->delete($expenseId, $tripId);
            audit('Delete Expense', $expense['title']);
        }
    }

    public function listExpenses(int $tripId): array {
        return $this->expenseModel->listByTrip($tripId);
    }

    public function calculateBalance(array $members, array $expenses): array {
        return $this->expenseModel->calculateBalancesFromRows($members, $expenses);
    }

    public function minimumSettlements(array $balance): array {
        return $this->expenseModel->minimumTransactionsFromBalanceRows($balance);
    }
}
?>
