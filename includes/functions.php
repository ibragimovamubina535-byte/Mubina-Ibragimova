<?php
/**
 * Oliy Ta'lim Portal - Umumiy yordamchi funksiyalar
 */

function e(?string $value): string
{
    return Security::escape($value);
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if (BASE_URL === '') {
        return $clean === '' ? '/' : '/' . $clean;
    }
    return BASE_URL . ($clean === '' ? '/' : '/' . $clean);
}

function requestStatusMeta(string $status): array
{
    $map = [
        'yangi' => [
            'label' => 'Yangi',
            'color' => '#0284c7',
            'bg'    => '#e0f2fe',
        ],
        'jarayonda' => [
            'label' => "Ko‘rib chiqilmoqda",
            'color' => '#b45309',
            'bg'    => '#fef3c7',
        ],
        'bajarildi' => [
            'label' => 'Bajarildi',
            'color' => '#15803d',
            'bg'    => '#dcfce7',
        ],
        'rad_etildi' => [
            'label' => 'Rad etildi',
            'color' => '#b91c1c',
            'bg'    => '#fee2e2',
        ],
    ];
    return $map[$status] ?? [
        'label' => $status,
        'color' => '#475569',
        'bg'    => '#f1f5f9',
    ];
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function formatUzDate(string $dateStr): string
{
    $months = [
        1 => 'yanvar', 2 => 'fevral', 3 => 'mart', 4 => 'aprel',
        5 => 'may', 6 => 'iyun', 7 => 'iyul', 8 => 'avgust',
        9 => 'sentyabr', 10 => 'oktyabr', 11 => 'noyabr', 12 => 'dekabr',
    ];
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $d = (int) date('j', $ts);
    $m = $months[(int) date('n', $ts)] ?? date('m', $ts);
    $y = date('Y', $ts);
    return "{$d}-{$m}, {$y}";
}
