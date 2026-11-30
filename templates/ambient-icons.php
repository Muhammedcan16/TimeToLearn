<?php

declare(strict_types=1);

/** @var string $ambientIconClass */
$ambientIconClass = $ambientIconClass ?? 'page-icon';

$ambientIcons = [
    ['path' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>', 'tone' => 'indigo'],
    ['path' => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>', 'tone' => 'teal'],
    ['path' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>', 'tone' => 'indigo'],
    ['path' => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>', 'tone' => 'teal'],
    ['path' => '<path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/>', 'tone' => 'indigo'],
    ['path' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>', 'tone' => 'teal'],
    ['path' => '<circle cx="12" cy="8" r="6"/><path d="M15.5 13.5 17 22l-5-2-5 2 1.5-8.5"/>', 'tone' => 'indigo'],
    ['path' => '<circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>', 'tone' => 'teal'],
    ['path' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>', 'tone' => 'indigo'],
    ['path' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>', 'tone' => 'teal'],
    ['path' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>', 'tone' => 'indigo'],
    ['path' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>', 'tone' => 'teal'],
    ['path' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8M16 17H8M10 9H8"/>', 'tone' => 'indigo'],
    ['path' => '<circle cx="12" cy="12" r="3"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>', 'tone' => 'teal'],
    ['path' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>', 'tone' => 'indigo'],
    ['path' => '<path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/>', 'tone' => 'teal'],
];

/* Diğer sayfalar — mevcut yoğunluk */
$slotsDefault = [
    ['top' => 3, 'side' => 'left', 'x' => 2, 'size' => 3.1],
    ['top' => 5, 'side' => 'right', 'x' => 3, 'size' => 3.4],
    ['top' => 10, 'side' => 'left', 'x' => 7, 'size' => 2.7],
    ['top' => 13, 'side' => 'right', 'x' => 8, 'size' => 2.9],
    ['top' => 18, 'side' => 'left', 'x' => 2, 'size' => 3.6],
    ['top' => 21, 'side' => 'right', 'x' => 2, 'size' => 3.2],
    ['top' => 27, 'side' => 'left', 'x' => 5, 'size' => 2.8],
    ['top' => 30, 'side' => 'right', 'x' => 6, 'size' => 3.3],
    ['top' => 36, 'side' => 'left', 'x' => 2, 'size' => 3.0],
    ['top' => 39, 'side' => 'right', 'x' => 4, 'size' => 2.7],
    ['top' => 45, 'side' => 'left', 'x' => 8, 'size' => 3.5],
    ['top' => 48, 'side' => 'right', 'x' => 2, 'size' => 3.1],
    ['top' => 54, 'side' => 'left', 'x' => 3, 'size' => 2.9],
    ['top' => 57, 'side' => 'right', 'x' => 7, 'size' => 3.4],
    ['top' => 63, 'side' => 'left', 'x' => 2, 'size' => 3.2],
    ['top' => 66, 'side' => 'right', 'x' => 3, 'size' => 2.8],
    ['top' => 72, 'side' => 'left', 'x' => 6, 'size' => 3.3],
    ['top' => 75, 'side' => 'right', 'x' => 5, 'size' => 3.0],
    ['top' => 81, 'side' => 'left', 'x' => 2, 'size' => 2.9],
    ['top' => 84, 'side' => 'right', 'x' => 2, 'size' => 3.5],
    ['top' => 90, 'side' => 'left', 'x' => 7, 'size' => 2.7],
    ['top' => 93, 'side' => 'right', 'x' => 8, 'size' => 3.2],
];

/* Ana sayfa — daha sık yerleşim (sol/sağ + ara şerit) */
$slotsHome = [
    ['top' => 2, 'side' => 'left', 'x' => 2, 'size' => 3.2],
    ['top' => 3, 'side' => 'right', 'x' => 2, 'size' => 3.5],
    ['top' => 5, 'side' => 'left', 'x' => 9, 'size' => 2.4],
    ['top' => 7, 'side' => 'right', 'x' => 8, 'size' => 2.6],
    ['top' => 9, 'side' => 'left', 'x' => 4, 'size' => 3.0],
    ['top' => 11, 'side' => 'right', 'x' => 3, 'size' => 3.3],
    ['top' => 14, 'side' => 'left', 'x' => 7, 'size' => 2.5],
    ['top' => 15, 'side' => 'right', 'x' => 10, 'size' => 2.3],
    ['top' => 17, 'side' => 'left', 'x' => 2, 'size' => 3.4],
    ['top' => 19, 'side' => 'right', 'x' => 2, 'size' => 3.1],
    ['top' => 21, 'side' => 'left', 'x' => 10, 'size' => 2.4],
    ['top' => 23, 'side' => 'right', 'x' => 6, 'size' => 2.8],
    ['top' => 25, 'side' => 'left', 'x' => 5, 'size' => 3.0],
    ['top' => 27, 'side' => 'right', 'x' => 4, 'size' => 3.2],
    ['top' => 29, 'side' => 'left', 'x' => 2, 'size' => 2.7],
    ['top' => 31, 'side' => 'right', 'x' => 9, 'size' => 2.5],
    ['top' => 33, 'side' => 'left', 'x' => 8, 'size' => 3.3],
    ['top' => 35, 'side' => 'right', 'x' => 2, 'size' => 3.0],
    ['top' => 37, 'side' => 'left', 'x' => 3, 'size' => 2.6],
    ['top' => 39, 'side' => 'right', 'x' => 7, 'size' => 2.9],
    ['top' => 41, 'side' => 'left', 'x' => 6, 'size' => 3.1],
    ['top' => 43, 'side' => 'right', 'x' => 3, 'size' => 3.4],
    ['top' => 45, 'side' => 'left', 'x' => 2, 'size' => 2.8],
    ['top' => 47, 'side' => 'right', 'x' => 10, 'size' => 2.4],
    ['top' => 49, 'side' => 'left', 'x' => 9, 'size' => 3.0],
    ['top' => 51, 'side' => 'right', 'x' => 2, 'size' => 3.2],
    ['top' => 53, 'side' => 'left', 'x' => 4, 'size' => 2.5],
    ['top' => 55, 'side' => 'right', 'x' => 5, 'size' => 2.7],
    ['top' => 57, 'side' => 'left', 'x' => 2, 'size' => 3.5],
    ['top' => 59, 'side' => 'right', 'x' => 8, 'size' => 2.9],
    ['top' => 61, 'side' => 'left', 'x' => 7, 'size' => 2.6],
    ['top' => 63, 'side' => 'right', 'x' => 3, 'size' => 3.1],
    ['top' => 65, 'side' => 'left', 'x' => 3, 'size' => 3.0],
    ['top' => 67, 'side' => 'right', 'x' => 2, 'size' => 3.3],
    ['top' => 69, 'side' => 'left', 'x' => 10, 'size' => 2.4],
    ['top' => 71, 'side' => 'right', 'x' => 6, 'size' => 2.8],
    ['top' => 73, 'side' => 'left', 'x' => 5, 'size' => 3.2],
    ['top' => 75, 'side' => 'right', 'x' => 4, 'size' => 2.7],
    ['top' => 77, 'side' => 'left', 'x' => 2, 'size' => 2.9],
    ['top' => 79, 'side' => 'right', 'x' => 9, 'size' => 3.0],
    ['top' => 81, 'side' => 'left', 'x' => 8, 'size' => 2.5],
    ['top' => 83, 'side' => 'right', 'x' => 2, 'size' => 3.4],
    ['top' => 85, 'side' => 'left', 'x' => 3, 'size' => 3.1],
    ['top' => 87, 'side' => 'right', 'x' => 7, 'size' => 2.6],
    ['top' => 89, 'side' => 'left', 'x' => 6, 'size' => 2.8],
    ['top' => 91, 'side' => 'right', 'x' => 3, 'size' => 3.2],
    ['top' => 93, 'side' => 'left', 'x' => 2, 'size' => 3.0],
    ['top' => 95, 'side' => 'right', 'x' => 5, 'size' => 2.7],
    ['top' => 97, 'side' => 'left', 'x' => 9, 'size' => 2.5],
    ['top' => 98, 'side' => 'right', 'x' => 2, 'size' => 3.3],
];

$isHome = (($currentPage ?? '') === 'home') || (($page ?? '') === 'home');
$slots = $isHome ? $slotsHome : $slotsDefault;
$fieldClass = e($ambientIconClass) . '-field' . ($isHome ? ' is-dense' : '');
?>
<div class="<?= $fieldClass ?>" aria-hidden="true">
    <?php foreach ($slots as $i => $slot): ?>
        <?php
        $icon = $ambientIcons[$i % count($ambientIcons)];
        $delay = -($i * 0.55);
        $dur = 12 + ($i % 7);
        $side = $slot['side'] === 'right' ? 'right' : 'left';
        ?>
        <span class="<?= e($ambientIconClass) ?> <?= e($ambientIconClass) ?>--<?= e($icon['tone']) ?>"
              style="top:<?= (float) $slot['top'] ?>%;<?= $side ?>:<?= (float) $slot['x'] ?>%;width:<?= (float) $slot['size'] ?>rem;animation-delay:<?= $delay ?>s;animation-duration:<?= $dur ?>s;">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><?= $icon['path'] ?></svg>
        </span>
    <?php endforeach; ?>
</div>
