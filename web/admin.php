<?php
require __DIR__ . '/db.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$conn = db();
$message      = null;
$message_type = 'ok';

// --- Actions POST ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {

        case 'truncate':
            pg_query($conn, "BEGIN");
            pg_query($conn, "TRUNCATE TABLE measures RESTART IDENTITY");
            pg_query($conn, "COMMIT");
            $message = "Table measures vidée avec succès.";
            break;

        case 'delete_n_oldest':
            $n = intval($_POST['n'] ?? 0);
            if ($n > 0) {
                pg_query($conn, "BEGIN");
                $res = pg_query_params($conn,
                    "DELETE FROM measures WHERE id IN (SELECT id FROM measures ORDER BY created_at ASC LIMIT $1)",
                    [$n]
                );
                pg_query($conn, "COMMIT");
                $message = pg_affected_rows($res) . " ligne(s) supprimée(s).";
            } else {
                $message      = "Valeur N invalide.";
                $message_type = 'err';
            }
            break;

        case 'delete_before':
            $date = $_POST['date'] ?? '';
            if ($date) {
                pg_query($conn, "BEGIN");
                $res = pg_query_params($conn,
                    "DELETE FROM measures WHERE created_at < $1",
                    [$date]
                );
                pg_query($conn, "COMMIT");
                $message = pg_affected_rows($res) . " ligne(s) supprimée(s).";
            } else {
                $message      = "Date invalide.";
                $message_type = 'err';
            }
            break;

        case 'add_user':
            $uname = trim($_POST['new_username'] ?? '');
            $upass = $_POST['new_password'] ?? '';
            $urole = $_POST['new_role'] ?? 'admin';
            if ($uname && $upass) {
                $hash = password_hash($upass, PASSWORD_BCRYPT);
                $res  = pg_query_params($conn,
                    "INSERT INTO users (username, password_hash, role) VALUES ($1, $2, $3)",
                    [$uname, $hash, $urole]
                );
                $message      = $res ? "Utilisateur '$uname' créé." : "Erreur : " . pg_last_error($conn);
                $message_type = $res ? 'ok' : 'err';
            } else {
                $message      = "Veuillez remplir tous les champs.";
                $message_type = 'err';
            }
            break;

        case 'delete_user':
            $uid = intval($_POST['uid'] ?? 0);
            if ($uid && $uid !== intval($_SESSION['uid'])) {
                pg_query_params($conn, "DELETE FROM users WHERE id = $1", [$uid]);
                $message = "Utilisateur supprimé.";
            } else {
                $message      = "Impossible de supprimer votre propre compte.";
                $message_type = 'err';
            }
            break;

        case 'logout':
            session_destroy();
            header('Location: login.php');
            exit;
    }
}

// --- Données ---
$res_count = pg_query($conn, "SELECT COUNT(*) as c FROM measures");
$total     = intval(pg_fetch_assoc($res_count)['c']);

$res_stats = pg_query($conn,
    "SELECT MIN(temperature) as mn, MAX(temperature) as mx,
            AVG(temperature) as avg,
            MIN(created_at) as first,
            MAX(created_at) as last
     FROM measures"
);
$stats = pg_fetch_assoc($res_stats);

$res_size = pg_query($conn, "SELECT pg_size_pretty(pg_total_relation_size('measures')) as size");
$table_size = pg_fetch_assoc($res_size)['size'];

$res_last = pg_query($conn, "SELECT * FROM measures ORDER BY created_at DESC LIMIT 10");
$last_rows = [];
while ($r = pg_fetch_assoc($res_last)) $last_rows[] = $r;

$res_users = pg_query($conn, "SELECT id, username, role, created_at FROM users ORDER BY id ASC");
$users = [];
while ($r = pg_fetch_assoc($res_users)) $users[] = $r;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AirT — Admin</title>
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
      --green: #2d9e5f;
      --orange: #e07b39;
      --light: #f2f2ef;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      background: var(--bg);
      color: var(--text);
      font-family: 'IBM Plex Sans', sans-serif;
      font-weight: 300;
      min-height: 100vh;
    }
    .wrap { max-width: 1200px; margin: 0 auto; padding: 2.5rem 2rem; }

    header {
      display: flex; justify-content: space-between; align-items: flex-end;
      margin-bottom: 2.5rem; padding-bottom: 1.5rem;
      border-bottom: 1px solid var(--border-dark);
    }
    .logo-name { font-weight: 500; font-size: 1rem; letter-spacing: 0.08em; }
    .logo-sub  { font-size: 0.65rem; color: var(--muted); margin-top: 0.2rem; }
    .header-right { display: flex; gap: 0.5rem; align-items: center; }
    .user-badge { font-size: 0.7rem; color: var(--muted); font-family: 'IBM Plex Mono', monospace; }

    .btn {
      background: var(--text); border: none; color: #fff;
      font-family: 'IBM Plex Mono', monospace; font-size: 0.7rem;
      padding: 0.38rem 0.9rem; cursor: pointer; letter-spacing: 0.06em;
      transition: opacity .15s; border-radius: 2px; text-decoration: none;
      display: inline-block;
    }
    .btn:hover { opacity: 0.75; }
    .btn.danger  { background: var(--red); }
    .btn.outline { background: transparent; border: 1px solid var(--border-dark); color: var(--text); }
    .btn.outline:hover { background: var(--light); opacity: 1; }
    .btn.sm { font-size: 0.65rem; padding: 0.25rem 0.6rem; }

    .message {
      padding: 0.7rem 1rem; border-radius: 2px; font-size: 0.78rem;
      margin-bottom: 1.5rem; border: 1px solid;
    }
    .message.ok  { background: #f0faf4; border-color: #a8d5b8; color: var(--green); }
    .message.err { background: #fff5f5; border-color: #ffc0c0; color: var(--red); }

    .grid-3 { display: grid; grid-template-columns: repeat(3,1fr); gap: 1rem; margin-bottom: 1.5rem; }
    .grid-2 { display: grid; grid-template-columns: 1fr 1fr;      gap: 1.5rem; margin-bottom: 1.5rem; }

    .card { background: var(--surface); border: 1px solid var(--border); border-radius: 4px; overflow: hidden; }
    .card-header {
      padding: 0.8rem 1.2rem; border-bottom: 1px solid var(--border);
      font-size: 0.6rem; color: var(--muted); text-transform: uppercase;
      letter-spacing: 0.1em; background: var(--light);
      display: flex; justify-content: space-between; align-items: center;
    }
    .card-body { padding: 1.2rem; }

    .stat-grid { display: grid; grid-template-columns: repeat(2,1fr); gap: 0.8rem; }
    .stat-item .lbl { font-size: 0.58rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 0.3rem; }
    .stat-item .val { font-family: 'IBM Plex Mono', monospace; font-size: 1.3rem; font-weight: 500; }
    .stat-item .val.blue   { color: var(--blue); }
    .stat-item .val.orange { color: var(--orange); }
    .stat-item .val.green  { color: var(--green); }
    .stat-item .unit { font-size: 0.6rem; color: var(--muted); }

    .form-row { display: flex; gap: 0.5rem; align-items: flex-end; flex-wrap: wrap; margin-bottom: 0.8rem; }
    .form-group { display: flex; flex-direction: column; gap: 0.25rem; }
    .form-group label { font-size: 0.6rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.08em; }
    .form-group input,
    .form-group select {
      background: var(--light); border: 1px solid var(--border-dark);
      color: var(--text); font-family: 'IBM Plex Mono', monospace;
      font-size: 0.8rem; padding: 0.4rem 0.6rem; outline: none;
      transition: border-color .15s; border-radius: 2px;
    }
    .form-group input:focus,
    .form-group select:focus { border-color: var(--blue); background: #fff; }

    .divider { border: none; border-top: 1px solid var(--border); margin: 1rem 0; }

    table { width: 100%; border-collapse: collapse; }
    thead th {
      padding: 0.5rem 1rem; text-align: left; font-size: 0.58rem;
      text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted);
      font-weight: 400; border-bottom: 1px solid var(--border);
      background: var(--light); font-family: 'IBM Plex Mono', monospace;
    }
    tbody tr { border-bottom: 1px solid var(--border); transition: background .1s; }
    tbody tr:last-child { border-bottom: none; }
    tbody tr:hover { background: var(--light); }
    tbody td { padding: 0.55rem 1rem; font-size: 0.78rem; }
    .mono  { font-family: 'IBM Plex Mono', monospace; }
    .muted { color: var(--muted); }
    .role-badge {
      font-size: 0.6rem; padding: 0.15rem 0.5rem; border-radius: 2px;
      font-family: 'IBM Plex Mono', monospace;
      background: rgba(0,102,255,0.08); color: var(--blue);
      border: 1px solid rgba(0,102,255,0.2);
    }

    footer {
      margin-top: 2rem; padding-top: 1.2rem; border-top: 1px solid var(--border);
      font-size: 0.6rem; color: var(--muted);
      display: flex; justify-content: space-between;
      font-family: 'IBM Plex Mono', monospace;
    }

    @media(max-width:900px) { .grid-2, .grid-3 { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
<div class="wrap">

<header>
  <div>
    <div class="logo-name">AIR T. — Administration</div>
    <div class="logo-sub">Panneau de gestion — Station Roissy CDG</div>
  </div>
  <div class="header-right">
    <span class="user-badge">connecté : <?= htmlspecialchars($_SESSION['user']) ?></span>
    <a href="dashboard.php" class="btn outline">← Dashboard</a>
    <form method="POST" style="display:inline">
      <input type="hidden" name="action" value="logout">
      <button class="btn danger" type="submit">Déconnexion</button>
    </form>
  </div>
</header>

<?php if ($message): ?>
<div class="message <?= $message_type ?>"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<!-- STATS -->
<div class="grid-3">
  <div class="card">
    <div class="card-header">Base de données</div>
    <div class="card-body">
      <div class="stat-grid">
        <div class="stat-item">
          <div class="lbl">Total lignes</div>
          <div class="val blue"><?= number_format($total) ?></div>
        </div>
        <div class="stat-item">
          <div class="lbl">Taille table</div>
          <div class="val"><?= $table_size ?></div>
        </div>
        <div class="stat-item">
          <div class="lbl">Première mesure</div>
          <div class="val" style="font-size:.75rem"><?= $stats['first'] ? substr($stats['first'],0,16) : '—' ?></div>
        </div>
        <div class="stat-item">
          <div class="lbl">Dernière mesure</div>
          <div class="val" style="font-size:.75rem"><?= $stats['last'] ? substr($stats['last'],0,16) : '—' ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">Températures</div>
    <div class="card-body">
      <div class="stat-grid">
        <div class="stat-item">
          <div class="lbl">Moyenne</div>
          <div class="val blue"><?= $stats['avg'] ? number_format(floatval($stats['avg']),2) : '—' ?></div>
          <div class="unit">°C</div>
        </div>
        <div class="stat-item">
          <div class="lbl">Min</div>
          <div class="val"><?= $stats['mn'] ? number_format(floatval($stats['mn']),2) : '—' ?></div>
          <div class="unit">°C</div>
        </div>
        <div class="stat-item">
          <div class="lbl">Max</div>
          <div class="val orange"><?= $stats['mx'] ? number_format(floatval($stats['mx']),2) : '—' ?></div>
          <div class="unit">°C</div>
        </div>
        <div class="stat-item">
          <div class="lbl">Utilisateurs</div>
          <div class="val green"><?= count($users) ?></div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">Accès rapide</div>
    <div class="card-body" style="display:flex;flex-direction:column;gap:0.6rem">
      <a href="get_temperature.php?n=20" target="_blank" class="btn outline" style="text-align:center">
        GET /get_temperature.php
      </a>
      <a href="get_temperature.php?n=100" target="_blank" class="btn outline" style="text-align:center">
        GET ?n=100
      </a>
      <a href="dashboard.php" class="btn outline" style="text-align:center">
        Dashboard
      </a>
    </div>
  </div>
</div>

<!-- SUPPRESSION + UTILISATEURS -->
<div class="grid-2">

  <div class="card">
    <div class="card-header">Gestion des données — measures</div>
    <div class="card-body">

      <form method="POST" onsubmit="return confirm('Supprimer ces lignes ?')">
        <input type="hidden" name="action" value="delete_n_oldest">
        <div class="form-row">
          <div class="form-group">
            <label>Supprimer les N plus anciennes</label>
            <input type="number" name="n" value="100" min="1" style="width:110px">
          </div>
          <div class="form-group">
            <label>&nbsp;</label>
            <button class="btn danger sm" type="submit">Supprimer</button>
          </div>
        </div>
      </form>

      <hr class="divider">

      <form method="POST" onsubmit="return confirm('Supprimer toutes les mesures avant cette date ?')">
        <input type="hidden" name="action" value="delete_before">
        <div class="form-row">
          <div class="form-group">
            <label>Supprimer avant</label>
            <input type="datetime-local" name="date" required>
          </div>
          <div class="form-group">
            <label>&nbsp;</label>
            <button class="btn danger sm" type="submit">Supprimer</button>
          </div>
        </div>
      </form>

      <hr class="divider">

      <form method="POST" onsubmit="return confirm('ATTENTION : vider toute la table measures ? Action irréversible.')">
        <input type="hidden" name="action" value="truncate">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <span style="font-size:0.75rem;color:var(--muted)">Vider toute la table measures</span>
          <button class="btn danger sm" type="submit">Tout supprimer</button>
        </div>
      </form>

    </div>
  </div>

  <div class="card">
    <div class="card-header">Gestion des utilisateurs</div>
    <div class="card-body">
      <table style="margin-bottom:1rem">
        <thead>
          <tr><th>ID</th><th>Utilisateur</th><th>Rôle</th><th>Créé le</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td class="mono muted"><?= $u['id'] ?></td>
            <td class="mono"><?= htmlspecialchars($u['username']) ?></td>
            <td><span class="role-badge"><?= htmlspecialchars($u['role']) ?></span></td>
            <td class="muted" style="font-size:.7rem"><?= substr($u['created_at'],0,10) ?></td>
            <td>
              <?php if (intval($u['id']) !== intval($_SESSION['uid'])): ?>
              <form method="POST" onsubmit="return confirm('Supprimer cet utilisateur ?')" style="display:inline">
                <input type="hidden" name="action" value="delete_user">
                <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                <button class="btn danger sm" type="submit">Suppr.</button>
              </form>
              <?php else: ?>
              <span style="font-size:.65rem;color:var(--muted)">vous</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>

      <hr class="divider">

      <form method="POST">
        <input type="hidden" name="action" value="add_user">
        <div style="font-size:.6rem;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:.6rem">
          Ajouter un utilisateur
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Identifiant</label>
            <input type="text" name="new_username" required style="width:110px">
          </div>
          <div class="form-group">
            <label>Mot de passe</label>
            <input type="password" name="new_password" required style="width:110px">
          </div>
          <div class="form-group">
            <label>Rôle</label>
            <select name="new_role">
              <option value="admin">admin</option>
            </select>
          </div>
          <div class="form-group">
            <label>&nbsp;</label>
            <button class="btn sm" type="submit">Créer</button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- 10 DERNIÈRES MESURES -->
<div class="card" style="margin-bottom:1.5rem">
  <div class="card-header">
    <span>10 dernières mesures</span>
    <a href="dashboard.php" style="font-size:.65rem;color:var(--blue);text-decoration:none">Voir tout →</a>
  </div>
  <table>
    <thead>
      <tr><th>#</th><th>Horodatage</th><th>Température</th><th>RSSI</th></tr>
    </thead>
    <tbody>
    <?php foreach ($last_rows as $i => $row): ?>
      <tr>
        <td class="mono muted"><?= $i+1 ?></td>
        <td class="mono muted" style="font-size:.72rem"><?= htmlspecialchars($row['created_at']) ?></td>
        <td class="mono" style="color:var(--blue)"><?= number_format(floatval($row['temperature']),2) ?> °C</td>
        <td class="mono muted"><?= $row['rssi'] ?> dBm</td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<footer>
  <span>AIR T. — SAÉ 2.04 IOM — IUT Montbéliard</span>
  <span>Session : <?= htmlspecialchars($_SESSION['user']) ?> (<?= $_SESSION['role'] ?>)</span>
</footer>

</div>
</body>
</html>
<?php pg_close($conn); ?>
