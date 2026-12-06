<?php

require_once __DIR__ . '/impl/FarmExpenseImpl.php';

class FarmExpense
{
    public static function categories(): array
    {
        return farm_expense_categories();
    }

    public static function allForUser(int $userId, string $role = 'agriculteur'): array
    {
        return farm_expense_all_for_user($userId, $role);
    }

    public static function create(array $data, int $userId, string $role = 'agriculteur'): int
    {
        return farm_expense_create($data, $userId, $role);
    }

    public static function delete(int $expenseId, int $userId, string $role): bool
    {
        return farm_expense_delete($expenseId, $userId, $role);
    }

    public static function financialSummary(array $expenses, array $harvests): array
    {
        return farm_expense_financial_summary($expenses, $harvests);
    }
}
