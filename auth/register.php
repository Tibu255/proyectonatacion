<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/init.php';

if (current_user() !== null) {
    redirect('index.php');
}

$pageTitle = 'Registro';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf'] ?? null)) {
        $errors[] = 'Sesión de seguridad inválida. Vuelve a intentarlo.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $nombre = trim((string) ($_POST['nombre_visible'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password_confirm'] ?? '');
        $rolRegistro = (string) ($_POST['rol'] ?? 'nadador');
        if (!in_array($rolRegistro, ['nadador', 'entrenador'], true)) {
            $rolRegistro = 'nadador';
        }

        if ($nombre === '' || mb_strlen($nombre) < 2) {
            $errors[] = 'El nombre debe tener al menos 2 caracteres.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Introduce un correo electrónico válido.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'La contraseña debe tener al menos 8 caracteres.';
        }
        if ($password !== $password2) {
            $errors[] = 'Las contraseñas no coinciden.';
        }

        if ($errors === []) {
            try {
                $check = db()->prepare('SELECT 1 FROM usuario WHERE email = ? LIMIT 1');
                $check->execute([$email]);
                if ($check->fetch()) {
                    $errors[] = 'Ya existe una cuenta con ese correo. Prueba a iniciar sesión.';
                }
            } catch (Throwable $ex) {
                $errors[] = $ex instanceof RuntimeException
                    ? $ex->getMessage()
                    : 'Error al comprobar el correo.';
            }
        }

        if ($errors === []) {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = db()->prepare(
                    'INSERT INTO usuario (email, password_hash, nombre_visible, rol, activo)
                     VALUES (?, ?, ?, ?, 1)'
                );
                $stmt->execute([$email, $hash, $nombre, $rolRegistro]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) db()->lastInsertId();
                $_SESSION['user_email'] = $email;
                $_SESSION['user_nombre'] = $nombre;
                $_SESSION['user_rol'] = $rolRegistro;
                set_flash('success', 'Cuenta creada. Ya has iniciado sesión.');
                redirect('index.php');
            } catch (PDOException $e) {
                $errors[] = 'No se pudo completar el registro. Inténtalo más tarde.';
            } catch (Throwable $ex) {
                $errors[] = $ex instanceof RuntimeException
                    ? $ex->getMessage()
                    : 'Error al crear la cuenta.';
            }
        }
    }
}

require dirname(__DIR__) . '/includes/header.php';
?>

        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h1 class="h4 mb-3">Crear cuenta</h1>
                        <p class="text-muted small">
                            Elige si te registras como <strong>nadador</strong> o <strong>entrenador</strong>.
                            Los roles de club, federación o administrador los asigna la federación.
                            ¿Ya tienes cuenta? <a href="<?= e(url('auth/login.php')) ?>">Entra aquí</a>.
                        </p>

                        <?php foreach ($errors as $msg): ?>
                            <div class="alert alert-danger py-2"><?= e($msg) ?></div>
                        <?php endforeach; ?>

                        <form method="post" action="<?= e(url('auth/register.php')) ?>" novalidate>
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                            <div class="mb-3">
                                <label for="nombre_visible" class="form-label">Nombre y apellidos</label>
                                <input type="text" class="form-control" id="nombre_visible" name="nombre_visible" required
                                       minlength="2" maxlength="120" value="<?= e($_POST['nombre_visible'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Correo electrónico</label>
                                <input type="email" class="form-control" id="email" name="email" required
                                       autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label for="rol" class="form-label">Rol en la plataforma</label>
                                <select class="form-select" id="rol" name="rol" required>
                                    <?php
                                    $rolSel = (string) ($_POST['rol'] ?? 'nadador');
                                    if (!in_array($rolSel, ['nadador', 'entrenador'], true)) {
                                        $rolSel = 'nadador';
                                    }
                                    ?>
                                    <option value="nadador"<?= $rolSel === 'nadador' ? ' selected' : '' ?>>Nadador</option>
                                    <option value="entrenador"<?= $rolSel === 'entrenador' ? ' selected' : '' ?>>Entrenador</option>
                                </select>
                                <p class="form-text mb-0 small">Una cuenta tiene un único rol; el club puede vincular después tu ficha de nadador o entrenador.</p>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Contraseña (mín. 8 caracteres)</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password" name="password" required
                                           minlength="8" autocomplete="new-password">
                                    <button type="button" class="btn btn-outline-secondary" data-password-toggle="#password"
                                            aria-label="Mostrar u ocultar contraseña">Mostrar</button>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="password_confirm" class="form-label">Repetir contraseña</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="password_confirm" name="password_confirm" required
                                           minlength="8" autocomplete="new-password">
                                    <button type="button" class="btn btn-outline-secondary" data-password-toggle="#password_confirm"
                                            aria-label="Mostrar u ocultar repetición">Mostrar</button>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-success w-100">Registrarme</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
