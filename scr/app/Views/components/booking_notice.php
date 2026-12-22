<?php if (! empty($notice)): ?>
    <div class="alert alert-<?= esc($notice['tone'], 'attr') ?> mb-4" role="status">
        <?= esc($notice['message']) ?>
        <?php if (! empty($notice['secondary'])): ?>
            <span class="d-block"><?= esc($notice['secondary']) ?></span>
        <?php endif; ?>
        <?php if (! empty($notice['can_report_transfer'])): ?>
            <span class="d-block" id="bookingHoldCountdown" data-expires="<?= esc($notice['hold_expires_at'], 'attr') ?>">Thời gian còn lại đang được tính...</span>
        <?php endif; ?>
    </div>
<?php endif; ?>
