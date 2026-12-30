<?php $basePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/'); ?>
<?php require __DIR__ . '/../includes/command_palette.php'; ?>
<?php require __DIR__ . '/../includes/ai_bubble.php'; ?>
<script src="<?= $basePath ?>/assets/js/validation.js?v=11"></script>
<script src="<?= $basePath ?>/assets/js/app.js?v=5"></script>
<script src="<?= $basePath ?>/assets/js/slots.js?v=5"></script>
</body>
</html>
