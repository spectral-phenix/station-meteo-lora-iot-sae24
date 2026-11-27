<?php
require __DIR__ . '/db.php';
session_start();

if (isset($_SESSION['user']) && $_SESSION['role'] === 'admin') {
    header('Location: admin.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $conn = db();
        if ($conn) {
            $res = pg_query_params($conn,
                "SELECT id, username, password_hash, role FROM users WHERE username = $1",
                [$username]
            );
            $user = pg_fetch_assoc($res);

            if ($user && password_verify($password, $user['password_hash'])) {
                if ($user['role'] === 'admin') {
                    $_SESSION['user'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['uid']  = $user['id'];
                    pg_close($conn);
                    header('Location: admin.php');
                    exit;
                } else {
                    $error = "Accès refusé — rôle insuffisant.";
                }
            } else {
                $error = "Identifiants incorrects.";
            }
            pg_close($conn);
        } else {
            $error = "Erreur de connexion à la base de données.";
        }
    } else {
        $error = "Veuillez remplir tous les champs.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AirT — Connexion Admin</title>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #f9f9f7;
      --surface: #ffffff;
      --border: #e8e8e4;
      --border-dark: #d0d0ca;
      --text: #1a1a1a;
      --muted: #909090;
      --blue: #0066ff;
      --red: #e63946;
      --light: #f2f2ef;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      background: var(--bg);
      font-family: 'IBM Plex Sans', sans-serif;
      font-weight: 300;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      padding: 2.5rem 2rem;
      width: 100%;
      max-width: 380px;
      border-radius: 4px;
    }
    .logo {
      font-family: 'IBM Plex Sans', sans-serif;
      font-weight: 500;
      font-size: 1rem;
      letter-spacing: 0.08em;
      margin-bottom: 0.3rem;
    }
    .logo-sub {
      font-size: 0.65rem;
      color: var(--muted);
      letter-spacing: 0.06em;
      margin-bottom: 2rem;
    }
    .form-group {
      display: flex;
      flex-direction: column;
      gap: 0.3rem;
      margin-bottom: 1rem;
    }
    label {
      font-size: 0.65rem;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.08em;
    }
    input {
      background: var(--light);
      border: 1px solid var(--border-dark);
      color: var(--text);
      font-family: 'IBM Plex Mono', monospace;
      font-size: 0.85rem;
      padding: 0.5rem 0.7rem;
      outline: none;
      transition: border-color .15s;
      border-radius: 2px;
      width: 100%;
    }
    input:focus { border-color: var(--blue); background: #fff; }
    .btn {
      width: 100%;
      background: var(--text);
      border: none;
      color: #fff;
      font-family: 'IBM Plex Mono', monospace;
      font-size: 0.8rem;
      padding: 0.55rem;
      cursor: pointer;
      letter-spacing: 0.06em;
      margin-top: 0.5rem;
      border-radius: 2px;
      transition: opacity .15s;
    }
    .btn:hover { opacity: 0.75; }
    .error {
      background: #fff5f5;
      border: 1px solid #ffc0c0;
      color: var(--red);
      padding: 0.6rem 0.8rem;
      font-size: 0.75rem;
      margin-bottom: 1rem;
      border-radius: 2px;
    }
    .back {
      display: block;
      text-align: center;
      margin-top: 1.2rem;
      font-size: 0.7rem;
      color: var(--muted);
      text-decoration: none;
      font-family: 'IBM Plex Mono', monospace;
    }
    .back:hover { color: var(--blue); }
  </style>
</head>
<body>
<div class="card">
  <div class="logo">AIR T.</div>
  <div class="logo-sub">Panneau d'administration</div>

  <?php if ($error): ?>
  <div class="error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="form-group">
      <label for="username">Identifiant</label>
      <input type="text" id="username" name="username" autocomplete="username"
             value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
    </div>
    <div class="form-group">
      <label for="password">Mot de passe</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required>
    </div>
    <button class="btn" type="submit">Connexion</button>
  </form>
  <a class="back" href="dashboard.php">← Retour au dashboard</a>
</div>
</body>
</html>
