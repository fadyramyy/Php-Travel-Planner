<?php
require_once __DIR__ . '/ExpenseSplitStrategy.php';

class CustomSplitStrategy implements ExpenseSplitStrategy {
    public function calculateShares(float $amount, array $members, array $input): array {
        $custom = $input['custom_share'] ?? [];
        $shares = [];

        foreach ($members as $member) {
            $userId = (int)$member['id'];
            $value = isset($custom[$userId]) ? (float)$custom[$userId] : 0;
            if ($value > 0) {
                $shares[$userId] = round($value, 2);
            }
        }

        $total = round(array_sum($shares), 2);
        if (abs($total - $amount) > 0.01) {
            throw new InvalidArgumentException(
                'Custom split total must equal the expense amount. Current total: ' . number_format($total, 2) . ' EGP.'
            );
        }

        return $shares;
    }
}
?>
