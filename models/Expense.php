<?php
require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/ExpenseSplitStrategy.php';

class Expense extends BaseModel {
    public function addWithStrategy(
        int $tripId,
        int $paidBy,
        string $title,
        float $amount,
        string $category,
        ExpenseSplitStrategy $strategy,
        array $members,
        array $input
    ): int {
        $shares = $strategy->calculateShares($amount, $members, $input);
        if (count($shares) === 0) {
            throw new InvalidArgumentException('At least one member must be included in the split.');
        }

        $this->db->beginTransaction();
        $stmt = $this->db->prepare('INSERT INTO expenses(trip_id,paid_by,title,amount,category) VALUES(?,?,?,?,?)');
        $stmt->execute([$tripId, $paidBy, $title, $amount, $category]);
        $expenseId = (int)$this->db->lastInsertId();

        $splitStmt = $this->db->prepare('INSERT INTO expense_splits(expense_id,user_id,owed_amount) VALUES(?,?,?)');
        foreach ($shares as $userId => $shareAmount) {
            $splitStmt->execute([$expenseId, (int)$userId, (float)$shareAmount]);
        }

        $this->db->commit();
        return $expenseId;
    }

    public function addEqualSplit(int $tripId, int $paidBy, string $title, float $amount, string $category, array $memberIds): int {
        $members = array_map(fn($id) => ['id' => (int)$id], $memberIds);
        return $this->addWithStrategy(
            $tripId,
            $paidBy,
            $title,
            $amount,
            $category,
            new EqualSplitStrategy(),
            $members,
            ['split_members' => $memberIds]
        );
    }

    public function delete(int $expenseId, int $tripId): bool {
        $stmt = $this->db->prepare('DELETE FROM expenses WHERE id=? AND trip_id=?');
        return $stmt->execute([$expenseId, $tripId]);
    }

    public function findByTrip(int $expenseId, int $tripId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM expenses WHERE id=? AND trip_id=?');
        $stmt->execute([$expenseId, $tripId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function listByTrip(int $tripId): array {
        $stmt = $this->db->prepare('SELECT e.*,u.name paid FROM expenses e JOIN users u ON u.id=e.paid_by WHERE e.trip_id=? ORDER BY e.id DESC');
        $stmt->execute([$tripId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getSplits(int $expenseId): array {
        $stmt = $this->db->prepare('SELECT user_id,owed_amount FROM expense_splits WHERE expense_id=?');
        $stmt->execute([$expenseId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function calculateBalancesFromRows(array $members, array $expenses): array {
        $balance = [];
        foreach ($members as $member) {
            $balance[(int)$member['id']] = [
                'name' => $member['name'],
                'paid' => 0,
                'share' => 0
            ];
        }

        foreach ($expenses as $expense) {
            $paidBy = (int)$expense['paid_by'];
            if (isset($balance[$paidBy])) {
                $balance[$paidBy]['paid'] += (float)$expense['amount'];
            }

            foreach ($this->getSplits((int)$expense['id']) as $split) {
                $userId = (int)$split['user_id'];
                if (isset($balance[$userId])) {
                    $balance[$userId]['share'] += (float)$split['owed_amount'];
                }
            }
        }

        return $balance;
    }

    public function calculateBalances(int $tripId): array {
        $stmt = $this->db->prepare('SELECT e.paid_by, es.user_id, es.owed_amount FROM expenses e JOIN expense_splits es ON es.expense_id=e.id WHERE e.trip_id=?');
        $stmt->execute([$tripId]);
        $balances = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $payer = (int)$row['paid_by'];
            $debtor = (int)$row['user_id'];
            $amount = (float)$row['owed_amount'];
            $balances[$payer] = ($balances[$payer] ?? 0) + $amount;
            $balances[$debtor] = ($balances[$debtor] ?? 0) - $amount;
        }
        return $balances;
    }

    public function minimumTransactionsFromBalanceRows(array $balance): array {
        $creditors = [];
        $debtors = [];

        foreach ($balance as $userId => $row) {
            $net = (float)$row['paid'] - (float)$row['share'];
            if ($net > 0.01) {
                $creditors[] = [$userId, $row['name'], $net];
            }
            if ($net < -0.01) {
                $debtors[] = [$userId, $row['name'], abs($net)];
            }
        }

        $settlements = [];
        $i = 0;
        $j = 0;
        while ($i < count($debtors) && $j < count($creditors)) {
            $amount = min($debtors[$i][2], $creditors[$j][2]);
            $settlements[] = [$debtors[$i][1], $creditors[$j][1], round($amount, 2)];
            $debtors[$i][2] -= $amount;
            $creditors[$j][2] -= $amount;
            if ($debtors[$i][2] < 0.01) $i++;
            if ($creditors[$j][2] < 0.01) $j++;
        }

        return $settlements;
    }

    public function minimumTransactions(array $balances): array {
        $debtors = [];
        $creditors = [];
        foreach ($balances as $uid => $balance) {
            if ($balance < -0.01) $debtors[] = ['id'=>$uid, 'amount'=>abs($balance)];
            if ($balance > 0.01) $creditors[] = ['id'=>$uid, 'amount'=>$balance];
        }
        $transactions = [];
        $i = $j = 0;
        while ($i < count($debtors) && $j < count($creditors)) {
            $amount = min($debtors[$i]['amount'], $creditors[$j]['amount']);
            $transactions[] = ['from'=>$debtors[$i]['id'], 'to'=>$creditors[$j]['id'], 'amount'=>round($amount,2)];
            $debtors[$i]['amount'] -= $amount;
            $creditors[$j]['amount'] -= $amount;
            if ($debtors[$i]['amount'] < 0.01) $i++;
            if ($creditors[$j]['amount'] < 0.01) $j++;
        }
        return $transactions;
    }
}
?>
