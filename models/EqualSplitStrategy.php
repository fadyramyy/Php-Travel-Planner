<?php
require_once __DIR__ . '/ExpenseSplitStrategy.php';

class EqualSplitStrategy implements ExpenseSplitStrategy {
    public function calculateShares(float $amount, array $members, array $input): array {
        $selected = $input['split_members'] ?? [];
        $selected = array_map('intval', $selected);

        if (count($selected) === 0) {
            $selected = array_map(fn($m) => (int)$m['id'], $members);
        }

        $shares = [];
        if (count($selected) === 0) {
            return $shares;
        }

        $share = round($amount / count($selected), 2);
        foreach ($selected as $userId) {
            $shares[$userId] = $share;
        }

        // Small rounding correction so the total equals the original amount exactly.
        $difference = round($amount - array_sum($shares), 2);
        if (abs($difference) > 0 && count($selected) > 0) {
            $lastUserId = $selected[count($selected) - 1];
            $shares[$lastUserId] = round($shares[$lastUserId] + $difference, 2);
        }

        return $shares;
    }
}
?>
