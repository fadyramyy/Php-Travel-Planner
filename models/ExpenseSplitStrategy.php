<?php
interface ExpenseSplitStrategy {
    /**
     * Returns an array in this format: [userId => owedAmount].
     */
    public function calculateShares(float $amount, array $members, array $input): array;
}
?>
