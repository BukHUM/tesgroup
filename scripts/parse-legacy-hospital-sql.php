<?php

if (! function_exists('parseLegacyHospitalSql')) {

/**
 * @return list<array<string, mixed>>
 */
function parseLegacyHospitalSql(string $path): array
{
    $content = file_get_contents($path);
    $rows = [];

    if (! preg_match_all('/\(\s*\d+\s*,N\'/u', $content, $starts, PREG_OFFSET_CAPTURE)) {
        return $rows;
    }

    foreach ($starts[0] as $startMatch) {
        $openPos = $startMatch[1];
        $tuple = extractBalancedTuple($content, $openPos);
        if ($tuple === null) {
            continue;
        }

        $inner = substr($tuple, 1, -1);
        $fields = splitSqlTupleFields($inner);
        if (count($fields) < 27) {
            continue;
        }

        $rows[] = [
            'inactive' => (int) trim($fields[0]),
            'hospital_name' => unquoteSql($fields[1]),
            'zone_id' => unquoteSql($fields[13]),
            'hospital_code' => unquoteSql($fields[14]),
            'hospital_type' => unquoteSql($fields[15]),
            'payment_type1' => unquoteSql($fields[16]),
            'legacy_parent_zone_id' => unquoteSql($fields[22]),
            'old_hospital_id' => unquoteSql($fields[23]),
        ];
    }

    return $rows;
}

function extractBalancedTuple(string $content, int $openPos): ?string
{
    $len = strlen($content);
    if ($openPos >= $len || $content[$openPos] !== '(') {
        return null;
    }

    $depth = 0;
    $inString = false;

    for ($i = $openPos; $i < $len; $i++) {
        $ch = $content[$i];

        if ($inString) {
            if ($ch === "'" && ($i + 1 < $len && $content[$i + 1] === "'")) {
                $i++;

                continue;
            }
            if ($ch === "'") {
                $inString = false;
            }

            continue;
        }

        if ($ch === "'") {
            $inString = true;

            continue;
        }

        if ($ch === '(') {
            $depth++;
        } elseif ($ch === ')') {
            $depth--;
            if ($depth === 0) {
                return substr($content, $openPos, $i - $openPos + 1);
            }
        }
    }

    return null;
}

/**
 * @return list<string>
 */
function splitSqlTupleFields(string $tuple): array
{
    $fields = [];
    $buf = '';
    $inString = false;
    $len = strlen($tuple);

    for ($i = 0; $i < $len; $i++) {
        $ch = $tuple[$i];

        if ($inString) {
            if ($ch === "'" && ($i + 1 < $len && $tuple[$i + 1] === "'")) {
                $buf .= "'";
                $i++;

                continue;
            }
            if ($ch === "'") {
                $inString = false;
                $buf .= $ch;

                continue;
            }
            $buf .= $ch;

            continue;
        }

        if ($ch === "'") {
            $inString = true;
            $buf .= $ch;

            continue;
        }

        if ($ch === ',') {
            $fields[] = trim($buf);
            $buf = '';

            continue;
        }

        $buf .= $ch;
    }

    if ($buf !== '') {
        $fields[] = trim($buf);
    }

    return $fields;
}

function unquoteSql(?string $value): ?string
{
    $value = trim((string) $value);
    if ($value === '' || strtoupper($value) === 'NULL') {
        return null;
    }
    if (str_starts_with($value, "N'") && str_ends_with($value, "'")) {
        $inner = substr($value, 2, -1);

        return str_replace("''", "'", $inner);
    }
    if (str_starts_with($value, "'") && str_ends_with($value, "'")) {
        $inner = substr($value, 1, -1);

        return str_replace("''", "'", $inner);
    }

    return $value;
}

}
