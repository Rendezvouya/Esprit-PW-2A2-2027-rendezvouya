<?php $basePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/'); ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://unpkg.com/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://unpkg.com/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script src="<?= $basePath ?>/assets/js/validation.js?v=5"></script>
<script src="<?= $basePath ?>/assets/js/map.js?v=3"></script>
<script src="<?= $basePath ?>/assets/js/slots.js?v=2"></script>
<script src="<?= $basePath ?>/assets/js/app.js?v=1"></script>
</body>
</html>
