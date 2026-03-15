<?php
/**
 * Shared helper functions for the WFH system.
 * Include this file after auth.php to avoid duplicate function definitions.
 */

if (!function_exists('thaiDate')) {
    function thaiDate(?string $d): string {
        if (!$d) return '-';
        $ts = strtotime($d);
        if (!$ts) return '-';
        $months = ['','ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
        return date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . ((int)date('Y', $ts) + 543);
    }
}

if (!function_exists('thaiDateFull')) {
    function thaiDateFull(?string $d): string {
        if (!$d) return '-';
        $ts = strtotime($d);
        if (!$ts) return '-';
        $months = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
                   'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
        return date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' พ.ศ. ' . ((int)date('Y', $ts) + 543);
    }
}

/**
 * Renders a row of stat cards.
 *
 * @param array $cards  Each element: ['value'=>int, 'label'=>string, 'icon'=>string, 'color'=>string]
 *                      color: 'primary' | 'success' | 'danger' | 'info' | 'warning'
 * @param string $title Optional card-section title (leave empty to skip wrapper card)
 * @param string $icon  Bootstrap icon name for the section header icon
 */
function statsCards(array $cards, string $title = '', string $icon = 'bar-chart'): string {
    $rows = '';
    foreach ($cards as $card) {
        $value = (int)($card['value'] ?? 0);
        $label = htmlspecialchars($card['label'] ?? '');
        $bi    = htmlspecialchars($card['icon'] ?? 'circle');
        $color = $card['color'] ?? 'primary';
        $suffix = isset($card['suffix']) ? ' <small class="fs-6 fw-normal">' . htmlspecialchars($card['suffix']) . '</small>' : '';
        $rows .= '<div class="col-6 col-md-3">'
            . '<div class="stat-card stat-card--' . $color . '">'
            . '<div class="stat-card__icon"><i class="bi bi-' . $bi . '"></i></div>'
            . '<div class="stat-card__body">'
            . '<div class="stat-card__value">' . $value . $suffix . '</div>'
            . '<div class="stat-card__label">' . $label . '</div>'
            . '</div></div></div>';
    }

    if ($title === '') {
        return '<div class="row g-3 mb-4">' . $rows . '</div>';
    }

    $titleEsc = htmlspecialchars($title);
    $iconEsc  = htmlspecialchars($icon);
    return '<div class="section-card mb-4">'
        . '<div class="section-card__header">'
        . '<i class="bi bi-' . $iconEsc . ' me-2"></i>' . $titleEsc
        . '</div>'
        . '<div class="section-card__body">'
        . '<div class="row g-3">' . $rows . '</div>'
        . '</div>'
        . '</div>';
}

/**
 * Returns the default 4-item stats definition array from a DB result row.
 * Expects keys: total, approved, rejected, total_days
 */
function defaultStats(array $row, string $approvedLabel = 'อนุมัติแล้ว', string $daysLabel = 'วันที่ได้รับอนุมัติ'): array {
    return [
        ['value' => $row['total']      ?? 0, 'label' => 'ยื่นทั้งหมด',    'icon' => 'file-earmark-text', 'color' => 'primary'],
        ['value' => $row['approved']   ?? 0, 'label' => $approvedLabel,    'icon' => 'check-circle',      'color' => 'success'],
        ['value' => $row['rejected']   ?? 0, 'label' => 'ไม่อนุมัติ',      'icon' => 'x-circle',          'color' => 'danger'],
        ['value' => $row['total_days'] ?? 0, 'label' => $daysLabel,        'icon' => 'calendar-check',    'color' => 'info', 'suffix' => 'วัน'],
    ];
}

/**
 * Returns initials (up to 2 chars) from a full_name for avatar display.
 */
function nameInitials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    if (count($parts) >= 2) {
        // Use first char of first and last word
        return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1));
    }
    return mb_strtoupper(mb_substr($name, 0, 2));
}
