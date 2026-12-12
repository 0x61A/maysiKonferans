<?php
/**
 * Haftalık salon takvimi.
 * @var array $schedule  data/hall-schedule.php yapısında
 */
$rowHeight = 56;
$hourLabel = static fn (float $h): string => sprintf('%02d.%02d', (int) $h, (int) round(($h - (int) $h) * 60));
$hours = range($schedule['start_hour'], $schedule['end_hour']);
$bodyHeight = ($schedule['end_hour'] - $schedule['start_hour']) * $rowHeight;
?>
<div class="ms-legend">
    <span><i></i> Müsait</span>
    <span><i class="is-busy"></i> Dolu</span>
    <span><i class="is-pending"></i> Bekleyen</span>
    <span><i class="is-selected"></i> Seçili aralık</span>
</div>

<div class="ms-week">
    <div></div>
    <?php foreach ($schedule['days'] as $i => $day): ?>
        <div class="ms-week-head<?= $i === $schedule['today'] ? ' is-today' : '' ?>"><?= e($day) ?></div>
    <?php endforeach; ?>

    <div class="ms-week-hours" style="height: <?= $bodyHeight ?>px">
        <?php foreach ($hours as $hour): ?>
            <div class="ms-week-hour" style="position:absolute; top: <?= ($hour - $schedule['start_hour']) * $rowHeight ?>px"><?= $hourLabel($hour) ?></div>
        <?php endforeach; ?>
    </div>

    <?php foreach ($schedule['days'] as $dayIndex => $day): ?>
        <div class="ms-week-day" style="height: <?= $bodyHeight ?>px">
            <?php foreach ($schedule['slots'] as $slot):
                if ($slot['day'] !== $dayIndex) {
                    continue;
                }
                $top = ($slot['start'] - $schedule['start_hour']) * $rowHeight + 2;
                $height = ($slot['end'] - $slot['start']) * $rowHeight - 4;
                $state = $slot['state'] === 'busy' ? '' : ' is-' . $slot['state'];
                ?>
                <div class="ms-slot<?= $state ?>" style="top: <?= $top ?>px; height: <?= $height ?>px">
                    <div class="ms-slot-time"><?= $hourLabel($slot['start']) ?> – <?= $hourLabel($slot['end']) ?></div>
                    <div><?= e($slot['title']) ?></div>
                    <?php if (!empty($slot['note'])): ?><div class="ms-slot-note"><?= e($slot['note']) ?></div><?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
