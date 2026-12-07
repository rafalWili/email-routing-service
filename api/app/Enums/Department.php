<?php

namespace App\Enums;

use Illuminate\Support\Facades\Log;

enum Department: string
{
    case HumanResources = 'human-resources@example.com';
    case HelpDesk = 'help-desk@example.com';
    case It = 'it@example.com';
    case Kadry = 'kadry@example.com';
    case Other = 'other@example.com';

    public function tag(): string
    {
        return match ($this) {
            self::HumanResources => 'Human-Resources',
            self::HelpDesk => 'Help-Desk',
            self::It => 'IT',
            self::Kadry => 'Kadry',
            self::Other => 'Other',
        };
    }

    /**
     * Unknown / injected addresses fall back to Other (never trust the model alone).
     */
    public static function fromAddress(string $address): self
    {
        $normalized = strtolower(trim($address));
        $department = self::tryFrom($normalized);

        if ($department === null) {
            Log::warning('Department whitelist fallback to other@', [
                'requested' => $address,
            ]);

            return self::Other;
        }

        return $department;
    }

    /**
     * @return list<string>
     */
    public static function addresses(): array
    {
        return array_column(self::cases(), 'value');
    }
}
