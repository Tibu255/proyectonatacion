<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

if (current_user() !== null) {
    redirect('index.php');
}

$pageTitle = 'Iniciar sesión';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $errors[] = 'Sesión de seguridad inválida. Vuelve a intentarlo.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Introduce un correo electrónico válido.';
        }
        if ($password === '') {
            $errors[] = 'Introduce la contraseña.';
        }

        if ($errors === []) {
            try {
                $stmt = db()->prepare(
                    'SELECT id_usuario, email, password_hash, nombre_visible, rol, activo
                     FROM usuario WHERE email = ? LIMIT 1'
                );
                $stmt->execute([$email]);
                $row = $stmt->fetch();

                if ($row === false || !(bool) $row['activo']) {
                    $errors[] = 'Usuario o contraseña incorrectos.';
                } elseif (!password_verify($password, $row['password_hash'])) {
                    $errors[] = 'Usuario o contraseña incorrectos.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $row['id_usuario'];
                    $_SESSION['user_email'] = $row['email'];
                    $_SESSION['user_nombre'] = $row['nombre_visible'];
                    $_SESSION['user_rol'] = $row['rol'];
                    set_flash('success', 'Has iniciado sesión correctamente.');
                    redirect('index.php');
                }
            } catch (Throwable $ex) {
                $errors[] = $ex instanceof RuntimeException
                    ? $ex->getMessage()
                    : 'Error al comprobar el usuario. Revisa la base de datos (puerto MySQL, nombre de la base).';
            }
        }
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>

        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h1 class="h4 mb-3">Iniciar sesión</h1>
                        <p class="text-muted small">Si aún no tienes cuenta, <a href="<?= e(url('auth/register.php')) ?>">regístrate aquí</a>.</p>

                        <?php foreach ($errors as $msg): ?>
                            <div class="alert alert-danger py-2"><?= e($msg) ?></div>
                        <?php endforeach; ?>

                        <form method="post" action="<?= e(url('auth/login.php')) ?>" novalidate>
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                            <div class="mb-3">
                                <label for="email" class="form-label">Correo electrónico</label>
                                <input type="email" class="form-control" id="email" name="email" required
                                       autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Contraseña</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" required
                                           autocomplete="current-password">
                                    <button type="button" class="btn btn-outline-secondary" data-password-toggle="#password"
                                            aria-label="Mostrar u ocultar contraseña">Mostrar</button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Entrar</button>
                        </form>

                        <details class="mt-4 small text-muted border-top pt-3">
                            <summary class="text-secondary" style="cursor: pointer;">Datos de demostración</summary>
                            <p class="mb-1 mt-2">Si la base no tiene usuarios, usa <strong>Registro</strong> o importa el SQL completo <code>database/swimranks_natacion.sql</code> en phpMyAdmin. Contraseña habitual en demos: <kbd class="bg-light border px-1 rounded">password</kbd>. Ejemplo: <code>sergio.moreno@swimranks.net</code> (si tu base aún tiene <code>.test</code>, ejecuta <code>database/migration_email_sergio_net.sql</code>).</p>
                        </details>
                    </div>
                </div>
            </div>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
