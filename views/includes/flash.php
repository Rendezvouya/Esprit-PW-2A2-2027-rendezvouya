<?php
/**
 * Messages après une action (Post/Redirect/Get). Utilisé en Front Office et Back Office.
 * Variables attendues : string $flashSuccess, string[] $errors
 */
$flashSuccess = (string) ($flashSuccess ?? '');
$errors = $errors ?? [];
?>
<?php if ($flashSuccess !== ''): ?>
    <div class="alert alert-success" role="status"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach ($errors as $err): ?>
            <div><?= htmlspecialchars((string) $err, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>