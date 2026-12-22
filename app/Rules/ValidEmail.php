<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class ValidEmail implements Rule
{
    protected $errorMessage;

    public function passes($attribute, $value)
    {
        $parts = explode('@', $value);

        if (count($parts) !== 2) {
            $this->errorMessage = 'The email address must contain a single "@" symbol.';
            return false;
        }

        [$localPart, $domainPart] = $parts;

        if (!preg_match('/^[a-zA-Z0-9._%+-]+$/', $localPart)) {
            $this->errorMessage = 'The local part of the email (before @) is invalid.';
            return false;
        }

        if (!preg_match('/^[a-zA-Z0-9.-]+$/', $domainPart)) {
            $this->errorMessage = 'The domain part of the email (after @) is invalid.';
            return false;
        }

        if (!preg_match('/^[a-zA-Z0-9.-]+\.[a-zA-Z]{2,4}$/', $domainPart)) {
            $this->errorMessage = 'The top-level domain (TLD) of the email is invalid.';
            return false;
        }

        return true;
    }

    public function message()
    {
        return $this->errorMessage ?: 'The email address format is invalid.';
    }
}
