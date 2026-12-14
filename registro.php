
<?php
require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/auth.php';

if (isset($_SESSION['usuario'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        $nombre === '' ||
        $apellido === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username) ||
        strlen($password) < 8
    ) {
        $error = 'Revisá los datos. La contraseña debe tener al menos 8 caracteres y el usuario entre 3 y 50 caracteres.';
    } else {
        try {
            // Buscar automáticamente el rol Cliente.
            $stmt = $pdo->prepare(
                "SELECT id FROM roles WHERE nombre = 'Cliente' LIMIT 1"
            );
            $stmt->execute();
            $rolCliente = $stmt->fetchColumn();

            if (!$rolCliente) {
                throw new RuntimeException(
                    'No se encontró el rol Cliente en la base de datos.'
                );
            }

            // Encriptar la contraseña.
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Crear el usuario.
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios
                (nombre, apellido, email, username, password_hash, rol_id)
                VALUES (?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $nombre,
                $apellido,
                $email,
                $username,
                $hash,
                $rolCliente
            ]);

            // Iniciar sesión automáticamente.
            $id = (int) $pdo->lastInsertId();

            session_regenerate_id(true);

            $_SESSION['usuario'] = [
                'id' => $id,
                'nombre' => $nombre,
                'apellido' => $apellido,
                'username' => $username,
                'rol' => 'Cliente'
            ];

            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            $error = 'No se pudo crear la cuenta. El nombre de usuario o el correo podrían estar registrados.';
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta | SGH</title>
    <link rel="stylesheet" href="css/styles.css">
</head>

<body class="login-body">

    <main class="login-card">

        <h1>Crear cuenta</h1>
        <p>Registrate para ingresar al Sistema de Gestión Hotelera.</p>

        <?php if ($error): ?>
            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="registro.php">

            <label for="nombre">Nombre</label>
            <input
                id="nombre"
                name="nombre"
                required
                maxlength="100"
                value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>"
            >

            <label for="apellido">Apellido</label>
            <input
                id="apellido"
                name="apellido"
                required
                maxlength="100"
                value="<?= htmlspecialchars($_POST['apellido'] ?? '') ?>"
            >

            <label for="email">Correo electrónico</label>
            <input
                id="email"
                type="email"
                name="email"
                required
                maxlength="150"
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
            >

            <label for="username">Nombre de usuario</label>
            <input
                id="username"
                name="username"
                required
                minlength="3"
                maxlength="50"
                pattern="[a-zA-Z0-9_.-]+"
                autocomplete="username"
                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
            >

            <label for="password">Contraseña (mínimo 8 caracteres)</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                minlength="8"
                autocomplete="new-password"
            >

            <button type="submit">Crear cuenta</button>

        </form>

        <p>
            <a href="login.php">Ya tengo una cuenta</a>
        </p>

    </main>

</body>
</html>
