<?php

namespace App\Models;

use CodeIgniter\Model;

class BankRule extends Model
{
    protected $table         = 'bank_rules';
    protected $primaryKey    = 'rule_id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'company_id',
        'rule_name',
        'match_field',
        'match_operator',
        'match_value',
        'target_account_id',
        'tx_type',
        'priority',
        'is_active',
        'created_at',
    ];

    /**
     * Match a bank statement line against active rules ordered by priority.
     *
     * @param array<string, mixed>       $statementLine
     * @param list<array<string, mixed>> $rules
     *
     * @return array<string, mixed>|null
     */
    public static function matchLineAgainstRules(array $statementLine, array $rules): ?array
    {
        usort($rules, static fn (array $a, array $b): int => ((int) ($a['priority'] ?? 10)) <=> ((int) ($b['priority'] ?? 10)));

        foreach ($rules as $rule) {
            if (empty($rule['is_active'])) {
                continue;
            }

            $field    = (string) ($rule['match_field'] ?? 'description');
            $operator = (string) ($rule['match_operator'] ?? 'contains');
            $needle   = strtolower(trim((string) ($rule['match_value'] ?? '')));
            $haystack = strtolower(trim((string) ($statementLine[$field] ?? '')));

            if ($needle === '' || $haystack === '') {
                continue;
            }

            $matched = match ($operator) {
                'equals'      => $haystack === $needle,
                'starts_with' => str_starts_with($haystack, $needle),
                default       => str_contains($haystack, $needle),
            };

            if ($matched) {
                return $rule;
            }
        }

        return null;
    }
}
