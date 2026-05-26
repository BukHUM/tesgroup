<?php

namespace App\Support;

/**
 * Parse tb_transaction.tank_ids CSV (legacy) into normalized tokens.
 */
final class TransactionTankIds
{
    /** @var list<string> */
    private const SKIP_TOKENS = ['', 'null', 'NULL', '.00'];

    /**
     * @return list<string>
     */
    public static function parse(?string $csv): array
    {
        if ($csv === null || trim($csv) === '') {
            return [];
        }

        $tokens = [];
        foreach (explode(',', $csv) as $part) {
            $token = trim($part);
            if ($token === '' || in_array($token, self::SKIP_TOKENS, true)) {
                continue;
            }
            $tokens[] = $token;
        }

        return array_values(array_unique($tokens));
    }
}
