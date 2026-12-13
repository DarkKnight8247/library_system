<?php
require_once __DIR__ . '/../includes/init.php';

function expectDateValidation(bool $expected, string $value, string $label): void
{
    $actual = is_valid_iso_date($value);
    if ($actual !== $expected) {
        fwrite(STDERR, 'FAIL: ' . $label . PHP_EOL);
        exit(1);
    }
    echo 'PASS: ' . $label . PHP_EOL;
}

expectDateValidation(true, '2026-12-13', 'valid ISO date is accepted');
expectDateValidation(true, '2024-02-29', 'valid leap-day date is accepted');
expectDateValidation(false, '2025-02-29', 'non-leap-year February 29 is rejected');
expectDateValidation(false, '2026-02-31', 'normalized impossible calendar date is rejected');
expectDateValidation(false, '2026-13-01', 'out-of-range month is rejected');
expectDateValidation(false, '2026-1-03', 'non-padded date format is rejected');
expectDateValidation(false, '', 'empty date is rejected');
