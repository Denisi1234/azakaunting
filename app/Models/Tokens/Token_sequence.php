<?php

namespace App\Models\Tokens;

use App\Models\DocumentSequence;

class Token_sequence extends Token
{
    private string $sequenceType;
    private string $sequenceId;

    public function __construct(string $sequenceType, string $sequenceId)
    {
        parent::__construct();

        $this->sequenceType = $sequenceType;
        $this->sequenceId   = $sequenceId;
    }

    public function token_id(): string
    {
        return $this->sequenceId;
    }

    public function get_value(bool $save = true): string
    {
        $sequence = model(DocumentSequence::class);

        return $save
            ? $sequence->nextNumber($this->sequenceType)
            : $sequence->peekNumber($this->sequenceType);
    }
}
