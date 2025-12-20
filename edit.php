<?php
// Load configuration
require_once 'config.php';

$config_file = CONFIG_FILE;
$upload_dir = 'assets/images/';
$authenticated = false;

// Start session
session_start();

// Check authentication
if (isset($_SESSION['authenticated']) && $_SESSION['authenticated'] === true) {
    $authenticated = true;
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Handle login
$login_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_password'])) {
    if ($_POST['login_password'] === PWD) {
        $_SESSION['authenticated'] = true;
        $authenticated = true;
    } else {
        $login_error = 'Mot de passe incorrect !';
    }
}

$response = ['success' => false, 'message' => ''];

// Load current configuration (only if authenticated)
$config = [];
if ($authenticated && file_exists($config_file)) {
    $config = json_decode(file_get_contents($config_file), true);
}

// Handle form submission (only if authenticated)
if ($authenticated && $_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['login_password'])) {
    // Update text fields
    if (isset($_POST['title'])) {
        $config['title'] = $_POST['title'];
    }
    if (isset($_POST['subtitle'])) {
        $config['subtitle'] = $_POST['subtitle'];
    }
    if (isset($_POST['intro_text'])) {
        $config['intro_text'] = $_POST['intro_text'];
    }
	if (isset($_POST['end_text'])) {
        $config['end_text'] = $_POST['end_text'];
    }
    if (isset($_POST['footer_text'])) {
        $config['footer_text'] = $_POST['footer_text'];
    }
	if (isset($_POST['bg_position'])) {
        $config['bg_position'] = $_POST['bg_position'];
    }

    // Handle logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $logo_info = pathinfo($_FILES['logo']['name']);
        $logo_filename = 'logo.' . strtolower($logo_info['extension']);
        $logo_path = $upload_dir . $logo_filename;
        
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $logo_path)) {
            $config['logo'] = $upload_dir . $logo_filename;
        }
    }

    // Handle background image upload
    if (isset($_FILES['bg_image']) && $_FILES['bg_image']['error'] === UPLOAD_ERR_OK) {
        $bg_info = pathinfo($_FILES['bg_image']['name']);
        $bg_filename = 'bg.' . strtolower($bg_info['extension']);
        $bg_path = $upload_dir . $bg_filename;
        
        if (move_uploaded_file($_FILES['bg_image']['tmp_name'], $bg_path)) {
            $config['bg_image'] = $upload_dir . $bg_filename;
        }
    }

    // Save configuration to JSON file
    if (file_put_contents($config_file, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))) {
        $response['success'] = true;
        $response['message'] = 'Configuration sauvegardée avec succès !';
    } else {
        $response['success'] = false;
        $response['message'] = 'Erreur lors de la sauvegarde de la configuration.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Éditeur de Configuration - Enneagramme</title>
    <script src="assets/jquery/jquery-3.7.1.min.js"></script>
    <link href="assets/font-awesome-4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <link href="assets/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <script src="assets/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tinymce@7/tinymce.min.js"></script>
    <style>
        body {
            background: #f8f9fa;
            padding: 30px 0;
        }
        .editor-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
            max-width: 900px;
            margin: 0 auto;
        }
        .login-container {
            max-width: 400px;
        }
        .section-title {
            font-size: 18px;
            font-weight: 600;
            margin-top: 30px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #007bff;
            color: #333;
        }
        .section-title:first-of-type {
            margin-top: 0;
        }
        .form-group label {
            font-weight: 500;
            color: #333;
        }
        .alert {
            margin-bottom: 20px;
        }
        .btn-submit {
            margin-top: 20px;
            padding: 10px 30px;
            font-size: 16px;
        }
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
        }
        .file-input-wrapper input[type=file] {
            position: absolute;
            left: -9999px;
        }
        .current-file {
            font-size: 12px;
            color: #6c757d;
            margin-top: 5px;
        }
        h1 {
            color: #333;
            margin-bottom: 30px;
            font-weight: 700;
        }
        .navbar-top {
            background: #007bff;
            color: white;
            padding: 15px 0;
            margin-bottom: 30px;
            border-radius: 8px 8px 0 0;
        }
        .navbar-top .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
        }
        .navbar-top a {
            color: white;
            text-decoration: none;
            font-weight: 500;
        }
        .navbar-top a:hover {
            opacity: 0.8;
        }
    </style>
</head>
<body>
    <div class="editor-container">
        <?php if ($authenticated): ?>
            <!-- Header avec bouton déconnexion -->
            <div class="navbar-top p-3">
                <h1 style="margin: 0; font-size: 20px; color: white;"><i class="fa fa-cog"></i> Éditeur de Configuration - Test Enneagramme</h1>
                <a href="?logout=1"><i class="fa fa-sign-out"></i> Déconnexion</a>
            </div>

            <?php if ($response['success']): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong><i class="fa fa-check-circle"></i> Succès !</strong> <?php echo htmlspecialchars($response['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php elseif ($response['message']): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong><i class="fa fa-exclamation-circle"></i> Erreur !</strong> <?php echo htmlspecialchars($response['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <!-- Header Section -->
                <div class="section-title"><i class="fa fa-header"></i> En-tête (Header)</div>

                <div class="form-group mb-3">
                    <label for="logo">Logo <span class="text-muted">(fichier image)</span></label>
                    <input type="file" class="form-control" id="logo" name="logo" accept="image/*">
                    <?php if (isset($config['logo'])): ?>
                        <div class="current-file">
                            <i class="fa fa-file-image-o"></i> Fichier actuel: <code><?php echo htmlspecialchars($config['logo']); ?></code>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="form-group mb-3">
                    <label for="bg_image">Image de fond <span class="text-muted">(fichier image)</span></label>
                    <input type="file" class="form-control" id="bg_image" name="bg_image" accept="image/*">
                    <?php if (isset($config['bg_image'])): ?>
                        <div class="current-file">
                            <i class="fa fa-file-image-o"></i> Fichier actuel: <code><?php echo htmlspecialchars($config['bg_image']); ?></code>
                        </div>
                    <?php endif; ?>
                </div>

				<div class="form-group mb-3">
                    <label for="bg_position">Position CSS image de fond</label>
                    <input type="text" class="form-control" id="bg_position" name="bg_position" value="<?php echo htmlspecialchars($config['bg_position'] ?? ''); ?>" placeholder="Ex: center center">
					<div>Exemples: <span class="badge bg-primary">center center</span>,
						<span class="badge bg-primary">top left</span>,
						<span class="badge bg-primary">bottom right</span>,
						<span class="badge bg-primary">60% 40%</span>
					</div>
                </div>

                <div class="form-group mb-3">
                    <label for="title">Titre</label>
                    <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($config['title'] ?? ''); ?>" placeholder="Ex: Test Enneagramme">
                </div>

                <div class="form-group mb-3">
                    <label for="subtitle">Sous-titre</label>
                    <input type="text" class="form-control" id="subtitle" name="subtitle" value="<?php echo htmlspecialchars($config['subtitle'] ?? ''); ?>" placeholder="Ex: Découvrez votre type de personnalité">
                </div>

                <!-- Content Section -->
                <div class="section-title"><i class="fa fa-file-text-o"></i> Contenu</div>

                <div class="form-group mb-3">
                    <label for="intro_text">Texte d'introduction <span class="text-muted">(HTML riche)</span></label>
                    <textarea id="intro_text" name="intro_text" class="tinymce-editor"><?php echo isset($config['intro_text']) ? htmlspecialchars($config['intro_text']) : ''; ?></textarea>
                </div>

				<!-- End Section -->
                <div class="section-title"> Fin de formulaire</div>

                <div class="form-group mb-3">
                    <label for="end_text">Texte de fin de formulaire <span class="text-muted">(HTML riche)</span></label>
                    <textarea id="end_text" name="end_text" class="tinymce-editor"><?php echo isset($config['end_text']) ? htmlspecialchars($config['end_text']) : ''; ?></textarea>
                </div>

                <!-- Footer Section -->
                <div class="section-title"> Pied de page (Footer)</div>

                <div class="form-group mb-3">
                    <label for="footer_text">Texte de footer <span class="text-muted">(HTML riche)</span></label>
                    <textarea id="footer_text" name="footer_text" class="tinymce-editor"><?php echo isset($config['footer_text']) ? htmlspecialchars($config['footer_text']) : ''; ?></textarea>
                </div>

                <!-- Submit Button -->
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary btn-submit">
                        <i class="fa fa-save"></i> Enregistrer la configuration
                    </button>
                </div>
            </form>

        <?php else: ?>
            <!-- Login Form -->
            <h1><i class="fa fa-lock"></i> Authentification</h1>

            <?php if ($login_error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong><i class="fa fa-exclamation-circle"></i> Erreur !</strong> <?php echo htmlspecialchars($login_error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="login-container">
                <form method="POST">
                    <div class="form-group mb-3">
                        <label for="login_password">Mot de passe</label>
                        <input type="password" class="form-control" id="login_password" name="login_password" placeholder="Entrez votre mot de passe" required>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa fa-sign-in"></i> Se connecter
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($authenticated): ?>
    <script>
        tinymce.init({
            selector: '.tinymce-editor',
            language: 'fr_FR',
            menubar: "edit insert view format table tools help",
			toolbar: "jxtdbuttons bold italic underline strikethrough | alignleft aligncenter alignright alignjustify | lineheight | styles | blocks fontfamily fontsize | searchreplace | bullist numlist | outdent indent | undo redo | link unlink anchor image | code | forecolor backcolor | fullscreen | table | subscript superscript | charmap emoticons media hr ltr rtl | cut copy paste pastetext | visualchars visualblocks nonbreaking blockquote jtemplate | print preview codesample insertdatetime removeformat language",
			//"plugins": "autolink,lists,importcss,quickbars,jxtdbuttons,searchreplace,link,anchor,image,code,fullscreen,table,charmap,emoticons,media,directionality,visualchars,visualblocks,nonbreaking,jtemplate,preview,codesample,insertdatetime,wordcount,advlist,autosave,joomlaHighlighter,jdragndrop,autoresize",
			plugins: "autolink,lists,importcss,quickbars,searchreplace,link,anchor,image,code,fullscreen,table,charmap,emoticons,media,directionality,visualchars,visualblocks,nonbreaking,preview,codesample,insertdatetime,wordcount,advlist,autoresize",
			height: 300,
			resize: "both",
			width: "100%",
            branding: false,
            content_css: false,
            skin: 'oxide',
            promotion: false,
            license_key: 'gpl',
			font_size_formats: "8px 10px 12px 14px 18px 20px 22px 24px 26px 28px 30px 32px 34px 36px",
			external_plugins: null,
			contextmenu: null,
			toolbar_sticky: true,
			toolbar_mode: "sliding",
			
			
        });
    </script>
    <?php endif; ?>
</body>
</html>