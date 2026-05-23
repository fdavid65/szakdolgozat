<?php
$request = service('request');
$currentLocale = $request->getLocale();

$queryParams = $request->getGet();
unset($queryParams['lang']);
$baseCurrentUrl = current_url();
$enQuery = http_build_query(array_merge($queryParams, ['lang' => 'en']));
$huQuery = http_build_query(array_merge($queryParams, ['lang' => 'hu']));
$enUrl = $baseCurrentUrl . ($enQuery !== '' ? '?' . $enQuery : '');
$huUrl = $baseCurrentUrl . ($huQuery !== '' ? '?' . $huQuery : '');
?>
<!doctype html>
<html lang="<?= esc($currentLocale) ?>">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
	<title><?= esc(lang('App.login_page_title')) ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta20/dist/css/tabler.min.css">
	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/tabler-icons.min.css">
	<link rel="stylesheet" href="<?= minified_css('assets/css/custom.css') ?>">
</head>
<body data-bs-theme="dark" class="auth-login-page d-flex flex-column">
<div class="page page-center">
	<div class="container container-tight py-4">
		<div class="brand-title">Exkluziv3D Admin</div>

		<?php if (session()->getFlashdata('error')): ?>
			<div class="alert alert-danger mb-3" role="alert">
				<div class="d-flex">
					<div>
						<i class="ti ti-alert-circle me-2"></i>
					</div>
					<div>
						<strong><?= esc(lang('App.login_error_title')) ?></strong>
						<div><?= esc((string) session()->getFlashdata('error')) ?></div>
					</div>
				</div>
			</div>
		<?php endif; ?>

		<form class="card card-md login-card" action="<?= base_url('login') ?>" method="post" autocomplete="off" novalidate>
			<?= csrf_field() ?>
			<div class="card-body">
				<h2 class="card-title text-center mb-4"><?= lang('App.login_heading') ?></h2>

				<div class="mb-3">
					<label class="form-label" for="email"><?= lang('App.login_email_label') ?></label>
					<div class="input-icon">
						<span class="input-icon-addon">
							<i class="ti ti-mail"></i>
						</span>
						<input
							id="email"
							type="email"
							name="email"
							value="<?= esc(old('email')) ?>"
							class="form-control"
							placeholder="<?= esc(lang('App.login_email_placeholder')) ?>"
							autocomplete="email"
							required
						>
					</div>
				</div>

				<div class="mb-3">
					<label class="form-label" for="password"><?= lang('App.login_password_label') ?></label>
					<div class="input-group input-group-flat">
						<input
							id="password"
							type="password"
							name="password"
							class="form-control"
							placeholder="<?= esc(lang('App.login_password_placeholder')) ?>"
							autocomplete="current-password"
							required
						>
						<span class="input-group-text">
							<a
								href="#"
								id="toggle-password"
								class="link-secondary"
								title="<?= esc(lang('App.login_show_password')) ?>"
								data-bs-toggle="tooltip"
								data-bs-placement="left"
								aria-label="<?= esc(lang('App.login_show_password')) ?>"
							>
								<i class="ti ti-eye" id="toggle-password-icon"></i>
							</a>
						</span>
					</div>
				</div>

				<div class="mb-3">
					<label class="form-check">
						<input type="checkbox" class="form-check-input" name="remember" value="1" <?= old('remember') ? 'checked' : '' ?>>
						<span class="form-check-label"><?= lang('App.login_remember_me') ?></span>
					</label>
				</div>

				<div class="form-footer">
					<button type="submit" class="btn btn-primary w-100 btn-login"><?= lang('App.login_submit') ?></button>
				</div>
			</div>
		</form>

		<div class="language-toggle mt-3">
			<a href="<?= esc($huUrl) ?>" class="<?= $currentLocale === 'hu' ? 'active' : '' ?>">HU</a>
			<span class="mx-1">|</span>
			<a href="<?= esc($enUrl) ?>" class="<?= $currentLocale === 'en' ? 'active' : '' ?>">EN</a>
		</div>
	</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta20/dist/js/tabler.min.js" defer></script>
<script>
window.addEventListener('load', function () {
	if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
		document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
			new bootstrap.Tooltip(el);
		});
	}

	var toggle = document.getElementById('toggle-password');
	var passwordInput = document.getElementById('password');
	var icon = document.getElementById('toggle-password-icon');

	if (!toggle || !passwordInput || !icon) {
		return;
	}

	toggle.addEventListener('click', function (event) {
		event.preventDefault();
		var isPassword = passwordInput.getAttribute('type') === 'password';
		passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
		icon.classList.toggle('ti-eye', !isPassword);
		icon.classList.toggle('ti-eye-off', isPassword);
		toggle.setAttribute('title', isPassword
			? '<?= esc(lang('App.login_hide_password'), 'js') ?>'
			: '<?= esc(lang('App.login_show_password'), 'js') ?>');
	});
});
</script>
</body>
</html>