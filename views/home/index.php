<?php ob_start(); ?>

<h1>Welcome</h1>
<p>Template MVC PHP Native. Siap dipakai.</p>

<?php $content = ob_get_clean(); ?>
<?php require BASE_PATH . '/views/layouts/main.php'; ?>
