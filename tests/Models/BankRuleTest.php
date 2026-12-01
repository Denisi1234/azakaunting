<?php

namespace Tests\Models;

use App\Models\BankRule;
use CodeIgniter\Test\CIUnitTestCase;

class BankRuleTest extends CIUnitTestCase
{
    public function testMatchLineAgainstRules_AcceptsPriorityOrderAndContains(): void
    {
        $rules = [
            [
                'rule_id'        => 2,
                'rule_name'      => 'General Bank Fee',
                'match_field'    => 'description',
                'match_operator' => 'contains',
                'match_value'    => 'fee',
                'priority'       => 20,
                'is_active'      => 1,
            ],
            [
                'rule_id'        => 1,
                'rule_name'      => 'M-Pesa Settlement',
                'match_field'    => 'description',
                'match_operator' => 'contains',
                'match_value'    => 'mpesa',
                'priority'       => 5,
                'is_active'      => 1,
            ],
        ];

        $matched = BankRule::matchLineAgainstRules(['description' => 'MPESA Settlement Fee'], $rules);

        $this->assertNotNull($matched);
        $this->assertSame(1, $matched['rule_id']);
    }

    public function testMatchLineAgainstRules_RejectsInactiveRules(): void
    {
        $rules = [
            [
                'rule_id'        => 1,
                'rule_name'      => 'Disabled Rule',
                'match_field'    => 'description',
                'match_operator' => 'equals',
                'match_value'    => 'rent',
                'priority'       => 1,
                'is_active'      => 0,
            ],
        ];

        $this->assertNull(BankRule::matchLineAgainstRules(['description' => 'rent'], $rules));
    }
}
