<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>AirT — Station Roissy CDG</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg: #e3e3d3;
      --surface: #ffffff;
      --border: #e8e8e4;
      --border-dark: #d0d0ca;
      --accent: #1a1a1a;
      --blue: #0066ff;
      --red: #e63946;
      --green: #2d9e5f;
      --orange: #e07b39;
      --text: #1a1a1a;
      --muted: #909090;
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

    .wrap {
      max-width: 1200px;
      margin: 0 auto;
      padding: 3rem 2rem;
    }

    /* HEADER */
    header {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      margin-bottom: 3rem;
      padding-bottom: 1.5rem;
      border-bottom: 1px solid var(--border-dark);
    }

    .logo-name {
      font-family: 'IBM Plex Sans', sans-serif;
      font-weight: 500;
      font-size: 1.1rem;
      letter-spacing: 0.08em;
      color: var(--text);
    }

    .logo-sub {
      font-size: 0.72rem;
      color: var(--muted);
      letter-spacing: 0.04em;
      margin-top: 0.2rem;
    }

    .header-right {
      text-align: right;
      display: flex;
      flex-direction: column;
      gap: 0.3rem;
      align-items: flex-end;
    }

    .live-badge {
      display: flex;
      align-items: center;
      gap: 0.4rem;
      font-size: 0.65rem;
      letter-spacing: 0.12em;
      color: var(--green);
      text-transform: uppercase;
      font-family: 'IBM Plex Mono', monospace;
    }

    .live-dot {
      width: 6px; height: 6px;
      background: var(--green);
      border-radius: 50%;
      animation: pulse 2s infinite;
    }

    @keyframes pulse {
      0%,100% { opacity: 1; }
      50% { opacity: 0.3; }
    }

    .ts {
      font-size: 0.7rem;
      color: var(--muted);
      font-family: 'IBM Plex Mono', monospace;
    }

    /* CONTROLS */
    .controls {
      display: flex;
      gap: 0.5rem;
      align-items: center;
      margin-bottom: 2rem;
      flex-wrap: wrap;
    }

    .controls label {
      font-size: 0.7rem;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.08em;
    }

    .controls input[type=number] {
      background: var(--surface);
      border: 1px solid var(--border-dark);
      color: var(--text);
      font-family: 'IBM Plex Mono', monospace;
      font-size: 0.85rem;
      padding: 0.35rem 0.6rem;
      width: 75px;
      outline: none;
      transition: border-color .15s;
      border-radius: 2px;
    }

    .controls input[type=number]:focus { border-color: var(--blue); }

    .btn {
      background: var(--text);
      border: none;
      color: #fff;
      font-family: 'IBM Plex Mono', monospace;
      font-size: 0.7rem;
      padding: 0.38rem 0.9rem;
      cursor: pointer;
      letter-spacing: 0.06em;
      transition: opacity .15s;
      border-radius: 2px;
    }

    .btn:hover { opacity: 0.75; }

    .url-tag {
      font-size: 0.65rem;
      color: var(--muted);
      font-family: 'IBM Plex Mono', monospace;
      background: var(--light);
      padding: 0.35rem 0.6rem;
      border-radius: 2px;
    }

    /* STATS */
    .stats {
      display: grid;
      grid-template-columns: repeat(6, 1fr);
      gap: 1rem;
      margin-bottom: 2rem;
    }

    .stat {
      background: var(--surface);
      border: 1px solid var(--border);
      padding: 1.2rem 1rem;
      border-radius: 4px;
    }

    .stat .lbl {
      font-size: 0.6rem;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.1em;
      margin-bottom: 0.6rem;
    }

    .stat .val {
      font-family: 'IBM Plex Mono', monospace;
      font-size: 1.7rem;
      font-weight: 500;
      line-height: 1;
      color: var(--text);
    }

    .stat .val.blue   { color: var(--blue); }
    .stat .val.orange { color: var(--orange); }
    .stat .val.green  { color: var(--green); }

    .stat .unit {
      font-size: 0.62rem;
      color: var(--muted);
      margin-top: 0.3rem;
      font-family: 'IBM Plex Mono', monospace;
    }

    /* CHART */
    .chart-wrap {
      background: var(--surface);
      border: 1px solid var(--border);
      padding: 1.5rem;
      margin-bottom: 2rem;
      border-radius: 4px;
    }

    .section-label {
      font-size: 0.6rem;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.1em;
      margin-bottom: 1.2rem;
    }

    canvas { width: 100% !important; height: 140px !important; }

    /* TABLE */
    .table-wrap {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 4px;
      overflow: hidden;
    }

    .table-header {
      padding: 0.9rem 1.5rem;
      border-bottom: 1px solid var(--border);
      font-size: 0.6rem;
      color: var(--muted);
      text-transform: uppercase;
      letter-spacing: 0.1em;
      display: flex;
      justify-content: space-between;
      background: var(--light);
    }

    table { width: 100%; border-collapse: collapse; }

    thead th {
      padding: 0.55rem 1.5rem;
      text-align: left;
      font-size: 0.6rem;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--muted);
      font-weight: 400;
      border-bottom: 1px solid var(--border);
      background: var(--light);
      font-family: 'IBM Plex Mono', monospace;
    }

    tbody tr {
      border-bottom: 1px solid var(--border);
      transition: background .1s;
    }

    tbody tr:last-child { border-bottom: none; }
    tbody tr:hover { background: var(--light); }

    tbody td {
      padding: 0.65rem 1.5rem;
      font-size: 0.8rem;
    }

    .idx {
      color: var(--muted);
      font-size: 0.65rem;
      font-family: 'IBM Plex Mono', monospace;
    }

    .temp-val {
      font-family: 'IBM Plex Mono', monospace;
      font-weight: 500;
      font-size: 0.85rem;
      color: var(--blue);
    }

    .rssi-cell {
      display: flex;
      align-items: center;
      gap: 0.7rem;
    }

    .rssi-num {
      font-family: 'IBM Plex Mono', monospace;
      font-size: 0.75rem;
      color: var(--text);
      min-width: 55px;
    }

    .rssi-track {
      width: 60px;
      height: 2px;
      background: var(--border-dark);
    }

    .rssi-fill { height: 100%; background: var(--green); }
    .rssi-fill.medium { background: var(--orange); }
    .rssi-fill.low    { background: var(--red); }

    .time-cell {
      color: var(--muted);
      font-size: 0.7rem;
      font-family: 'IBM Plex Mono', monospace;
    }

    .error-box {
      background: #fff5f5;
      border: 1px solid #ffc0c0;
      color: var(--red);
      padding: 0.9rem 1.2rem;
      font-size: 0.8rem;
      margin-bottom: 1.5rem;
      border-radius: 4px;
    }

    .empty {
      text-align: center;
      padding: 3rem;
      color: var(--muted);
      font-size: 0.8rem;
    }

    footer {
      margin-top: 2rem;
      padding-top: 1.2rem;
      border-top: 1px solid var(--border);
      font-size: 0.62rem;
      color: var(--muted);
      display: flex;
      justify-content: space-between;
      font-family: 'IBM Plex Mono', monospace;
    }

    @media (max-width: 900px) { .stats { grid-template-columns: repeat(3,1fr); } }
    @media (max-width: 600px) { .stats { grid-template-columns: repeat(2,1fr); } .wrap { padding: 1.5rem 1rem; } }
  </style>
</head>
<body>
<div class="wrap">

<?php
require __DIR__ . '/db.php';
$api = rtrim(conf('API_BASE', 'http://192.168.1.103'), '/');
$rpi_ip = parse_url($api, PHP_URL_HOST);
$n = isset($_GET['n']) ? max(1, min(500, intval($_GET['n']))) : 20;
$url = "$api/get_temperature.php?n=$n";

$data = []; $error = null;
$raw = @file_get_contents($url);
if ($raw === false) {
  $error = "Impossible de joindre $rpi_ip — vérifiez la connexion réseau.";
} else {
  $data = json_decode($raw, true) ?? [];
}

$temps = array_map(fn($r) => floatval($r['temperature']), $data);
$rssis = array_map(fn($r) => intval($r['rssi']), $data);
$avg_t = count($temps) ? round(array_sum($temps)/count($temps), 2) : null;
$min_t = count($temps) ? min($temps) : null;
$max_t = count($temps) ? max($temps) : null;
$avg_r = count($rssis) ? round(array_sum($rssis)/count($rssis)) : null;
$last  = $data[0]['created_at'] ?? null;
$count = count($data);
?>

<header>
  <div>
    <div class="logo-name">AIR T.</div>
    <div class="logo-sub">Station météo — Roissy Charles de Gaulle</div>
  </div>
  <div class="header-right">
    <div class="live-badge"><span class="live-dot"></span> En ligne</div>
    <div class="ts"><?= date('d/m/Y — H:i:s') ?></div>
    <div class="ts"><?= htmlspecialchars($url) ?></div>
      <a href="login.php" style="font-size:.65rem;color:var(--muted);text-decoration:none;font-family:'IBM Plex Mono',monospace">Admin →</a>
  </div>
</header>

<?php if ($error): ?>
<div class="error-box"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="controls">
  <label>Afficher</label>
  <input type="number" id="n-input" value="<?= $n ?>" min="1" max="500">
  <label>mesures</label>
  <button class="btn" onclick="reload()">Charger</button>
  <div class="url-tag">GET /get_temperature.php?n=<span id="n-preview"><?= $n ?></span></div>
</div>

<div class="stats">
  <div class="stat">
    <div class="lbl">Température moy.</div>
    <div class="val blue"><?= $avg_t !== null ? number_format($avg_t,2) : '—' ?></div>
    <div class="unit">°C</div>
  </div>
  <div class="stat">
    <div class="lbl">Minimum</div>
    <div class="val"><?= $min_t !== null ? number_format($min_t,2) : '—' ?></div>
    <div class="unit">°C</div>
  </div>
  <div class="stat">
    <div class="lbl">Maximum</div>
    <div class="val orange"><?= $max_t !== null ? number_format($max_t,2) : '—' ?></div>
    <div class="unit">°C</div>
  </div>
  <div class="stat">
    <div class="lbl">RSSI moyen</div>
    <div class="val green"><?= $avg_r ?? '—' ?></div>
    <div class="unit">dBm</div>
  </div>
  <div class="stat">
    <div class="lbl">Mesures affichées</div>
    <div class="val"><?= $count ?></div>
    <div class="unit">entrées</div>
  </div>
  <div class="stat">
    <div class="lbl">Dernière mesure</div>
    <div class="val" style="font-size:.9rem"><?= $last ? substr($last,11,8) : '—' ?></div>
    <div class="unit"><?= $last ? substr($last,0,10) : '' ?></div>
  </div>
</div>

<?php if ($count > 1): ?>
<div class="chart-wrap">
  <div class="section-label">Température — <?= $count ?> dernières mesures</div>
  <canvas id="chart"></canvas>
</div>
<?php endif; ?>

<div class="table-wrap">
  <div class="table-header">
    <span>Mesures détaillées</span>
    <span><?= $count ?> résultats</span>
  </div>
  <?php if ($count === 0): ?>
  <div class="empty">Aucune donnée disponible.</div>
  <?php else: ?>
  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Horodatage</th>
        <th>Température</th>
        <th>RSSI</th>
        <th>Signal</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($data as $i => $row):
      $t   = floatval($row['temperature']);
      $r   = intval($row['rssi']);
      $pct = max(0, min(100, ($r + 120) / 90 * 100));
      $cls = $pct > 60 ? '' : ($pct > 30 ? 'medium' : 'low');
    ?>
      <tr>
        <td class="idx"><?= $i+1 ?></td>
        <td class="time-cell"><?= htmlspecialchars($row['created_at']) ?></td>
        <td><span class="temp-val"><?= number_format($t,2) ?> °C</span></td>
        <td>
          <div class="rssi-cell">
            <span class="rssi-num"><?= $r ?> dBm</span>
            <div class="rssi-track">
              <div class="rssi-fill <?= $cls ?>" style="width:<?= round($pct) ?>%"></div>
            </div>
          </div>
        </td>
        <td style="font-size:.65rem;color:var(--muted)"><?= $pct > 60 ? 'bon' : ($pct > 30 ? 'moyen' : 'faible') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>

<footer>
  <span>AIR T. — SAÉ 2.04 IOM — IUT Montbéliard</span>
  <span><?= htmlspecialchars($url) ?></span>
</footer>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
function reload() {
  window.location.href = '?n=' + parseInt(document.getElementById('n-input').value);
}
document.getElementById('n-input').addEventListener('keydown', e => { if(e.key==='Enter') reload(); });
document.getElementById('n-input').addEventListener('input', function() {
  document.getElementById('n-preview').textContent = this.value;
});

<?php if ($count > 1): ?>
const labels = <?= json_encode(array_map(fn($r) => substr($r['created_at'],11,8), array_reverse($data))) ?>;
const temps  = <?= json_encode(array_map(fn($r) => floatval($r['temperature']), array_reverse($data))) ?>;
const ctx = document.getElementById('chart').getContext('2d');
new Chart(ctx, {
  type: 'line',
  data: {
    labels,
    datasets: [{
      data: temps,
      borderColor: '#0066ff',
      borderWidth: 1.5,
      pointRadius: temps.length > 50 ? 0 : 3,
      pointBackgroundColor: '#0066ff',
      fill: true,
      backgroundColor: ctx => {
        const g = ctx.chart.ctx.createLinearGradient(0,0,0,140);
        g.addColorStop(0,'rgba(0,102,255,0.08)');
        g.addColorStop(1,'rgba(0,102,255,0)');
        return g;
      },
      tension: 0.3,
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    plugins: { legend: { display: false }, tooltip: {
      backgroundColor: '#fff',
      borderColor: '#e8e8e4',
      borderWidth: 1,
      titleColor: '#909090',
      bodyColor: '#0066ff',
      titleFont: { family:'IBM Plex Mono', size:10 },
      bodyFont:  { family:'IBM Plex Mono', size:12 },
      callbacks: { label: ctx => ctx.parsed.y.toFixed(2) + ' °C' }
    }},
    scales: {
      x: {
        ticks: { color:'#b0b0b0', font:{family:'IBM Plex Mono',size:9}, maxTicksLimit:8 },
        grid:  { color:'#f0f0ec' },
        border:{ color:'#e8e8e4' }
      },
      y: {
        ticks: { color:'#b0b0b0', font:{family:'IBM Plex Mono',size:9}, callback: v => v+'°C' },
        grid:  { color:'#f0f0ec' },
        border:{ color:'#e8e8e4' }
      }
    }
  }
});
<?php endif; ?>
</script>
</body>
</html>
