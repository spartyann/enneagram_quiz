<?php
require_once 'config.php';
$config = json_decode( file_get_contents(CONFIG_FILE), true );

$title = htmlentities(isset($config['title']) ? $config['title'] : 'Ennéagramme Test');
$subtitle = htmlentities(isset($config['subtitle']) ? $config['subtitle'] : '');

$logo = isset($config['logo']) ? $config['logo'] : '';
$bg_image = isset($config['bg_image']) ? $config['bg_image'] : '';
$intro_text = isset($config['intro_text']) ? $config['intro_text'] : '';
$footer_text = isset($config['footer_text']) ? $config['footer_text'] : '';
$end_text = isset($config['end_text']) ? $config['end_text'] : '';
$bg_position = isset($config['bg_position']) ? $config['bg_position'] : '';

?><!DOCTYPE html>
<html lang="fr">
	<head>
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<meta charset="UTF-8">
		<meta name="viewport" content="user-scalable=yes, width=device-width, initial-scale=1, maximum-scale=5">
		<meta name="theme-color" content="#1976d2">
		<meta name="description" content="Enneagramme de la personnalité - Test de personnalité">
		<title><?php echo $title;?></title>
		<script src="assets/jquery/jquery-3.7.1.min.js" ></script>
		<link href="assets/font-awesome-4.7.0/css/font-awesome.min.css" rel="stylesheet">
		<script src="assets/vue/vue3-sfc-loader.js"></script>
		<script src="assets/vue/vue.global.js"></script>
		<link href="assets/bootstrap/css/bootstrap.min.css" rel="stylesheet">
		<script src="assets/bootstrap/js/bootstrap.bundle.min.js" ></script>

		<script>
			const ENNEAGRAM_TEST_VERSION  = 3;

			const vueLoaderOptions_enneagram_test  = {
				moduleCache: {
					vue: Vue
				},
				async getFile(url) {
					
					const res = await fetch(url);
					if ( !res.ok ) throw Object.assign(new Error(res.statusText + ' ' + url), { res });
					return { getContentData: asBinary => asBinary ? res.arrayBuffer() : res.text(), }
				},
				addStyle(textContent) {

					const style = Object.assign(document.createElement('style'), { textContent });
					const ref = document.head.getElementsByTagName('style')[0] || null;
					document.head.insertBefore(style, ref);
				},
			}

			const { loadModule } = window['vue3-sfc-loader'];


			$(() => {
				const app = Vue.createApp({
					components: {
						'app': Vue.defineAsyncComponent( () => loadModule('./assets/js/app.vue?v=' + ENNEAGRAM_TEST_VERSION , vueLoaderOptions_enneagram_test ) )
					},
				});

				app.mount('#app');
			});
		</script>

		<link href="assets/css/app.css?v=VERSION" rel="stylesheet">
		
		<!--<link rel="manifest" href="manifest.json">-->
	</head>

	<body id="app">
		<?php
		$headerStyle = 'background-image: url(' . htmlentities($bg_image) . ');';
		$headerStyle .= 'background-position: ' . htmlentities($bg_position) . ';';
		?>
		<div class="header" style="<?php echo $headerStyle;?>">
			<div class="text-center mb-4">
				<?php if ( $logo ) : ?>
					<img src="<?php echo htmlentities($logo);?>" alt="Logo" class="mb-3" style="max-height: 150px;">
				<?php endif; ?>
				<h1><?php echo $title;?></h1>
				<?php if ( $subtitle ) : ?>
					<h3><?php echo $subtitle;?></h3>
				<?php endif; ?>
			</div>
		</div>

		<div class="p-4">
			<div>
				
				<?php if ( $intro_text ) : ?>
					<div class="intro-text mb-4">
						<?php echo $intro_text;?>
					</div>
				<?php endif; ?>
			</div>
			<app></app>
			<?php if ( $end_text ) : ?>
				<div class="end-text mt-4">
					<?php echo $end_text;?>
				</div>
			<?php endif; ?>
		</div>

		<div class="footer">
			<?php if ( $footer_text ) : ?>
				<div class="footer-text mt-4">
					<?php echo $footer_text;?>
				</div>
			<?php endif; ?>
		</div>

	</body>
</html>


