<?php ob_start(); ?>

<h1>About</h1>
<p>Ini halaman about. Edit sesukamu.</p>

<?php $content = ob_get_clean(); ?>
<?php require BASE_PATH . '/views/layouts/main.php'; ?>
