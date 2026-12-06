<?php
/* Reçu de paiement imprimable — fourni par FinanceController::recu() ($recu, $mad) */
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reçu <?= $h($recu['numero']) ?></title>
<style>
  :root { --ink:#0f172a; --mute:#64748b; --line:#e2e8f0; --brand:#2563eb; }
  * { box-sizing: border-box; }
  body { margin:0; padding:32px 16px; background:#f1f5f9; color:var(--ink); font:15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
  .sheet { max-width:640px; margin:0 auto; padding:36px 40px; background:#fff; border:1px solid var(--line); border-radius:14px; }
  .top { display:flex; justify-content:space-between; align-items:flex-start; gap:16px; padding-bottom:18px; border-bottom:2px solid var(--brand); }
  .brand { font-size:22px; font-weight:800; color:var(--brand); letter-spacing:-.4px; }
  .brand small { display:block; color:var(--mute); font-size:12px; font-weight:500; letter-spacing:0; }
  .num { text-align:right; } .num b { display:block; font-size:17px; } .num span { color:var(--mute); font-size:13px; }
  .brand-row { display:flex; align-items:center; gap:14px; } .logo { width:56px; height:56px; object-fit:contain; border-radius:8px; }
  h1 { margin:24px 0 18px; font-size:18px; text-transform:uppercase; letter-spacing:1.5px; color:var(--mute); }
  dl { display:grid; grid-template-columns:150px 1fr; gap:10px 16px; margin:0; }
  dt { color:var(--mute); } dd { margin:0; font-weight:600; }
  .amount { margin:26px 0; padding:18px 20px; background:#eff6ff; border-radius:12px; display:flex; justify-content:space-between; align-items:center; }
  .amount span { color:var(--mute); } .amount b { font-size:26px; color:var(--brand); font-variant-numeric:tabular-nums; }
  .recap { width:100%; border-collapse:collapse; margin-top:6px; }
  .recap td { padding:9px 0; border-bottom:1px solid var(--line); } .recap td:last-child { text-align:right; font-weight:600; font-variant-numeric:tabular-nums; }
  .recap tr:last-child td { border-bottom:0; font-size:16px; }
  .ok { color:#16a34a; } .warn { color:#d97706; }
  .sign { display:flex; justify-content:space-between; margin-top:44px; color:var(--mute); font-size:13px; } .sign div { width:44%; padding-top:46px; border-top:1px solid var(--line); }
  .actions { max-width:640px; margin:18px auto 0; display:flex; gap:10px; justify-content:center; }
  .actions button, .actions a { padding:10px 18px; border-radius:10px; border:1px solid var(--line); background:#fff; color:var(--ink); font:inherit; font-weight:600; cursor:pointer; text-decoration:none; }
  .actions .p { background:var(--brand); border-color:var(--brand); color:#fff; }
  @media print { body { background:#fff; padding:0; } .sheet { border:0; padding:0; } .actions { display:none; } }
</style>
</head>
<body>
<div class="sheet">
  <div class="top">
    <div class="brand-row">
      <?php if (!empty($logoUrl)): ?><img class="logo" src="<?= $h($logoUrl) ?>" alt=""><?php endif; ?>
      <div class="brand"><?= $h($ecole['nom_ecole'] ?? 'Smart Auto-École') ?>
        <small><?= $h(implode(' · ', array_filter([$ecole['adresse'] ?? '', $ecole['ville'] ?? '', $ecole['telephone'] ?? '']))) ?: 'Reçu de paiement' ?></small></div>
    </div>
    <div class="num"><b><?= $h($recu['numero']) ?></b><span><?= $h($recu['date']) ?></span></div>
  </div>

  <h1>Reçu de paiement</h1>
  <dl>
    <dt>Candidat</dt><dd><?= $h($recu['candidat']) ?></dd>
    <dt>Contrat</dt><dd><?= $h($recu['contrat']) ?> · Permis <?= $h($recu['permis']) ?></dd>
    <dt>Mode de paiement</dt><dd><?= $h($recu['mode']) ?></dd>
    <?php if (!empty($recu['reference'])): ?><dt>Référence</dt><dd><?= $h($recu['reference']) ?></dd><?php endif; ?>
  </dl>

  <div class="amount"><span>Montant reçu</span><b><?= $h($mad($recu['montant'])) ?></b></div>

  <table class="recap">
    <tr><td>Prix de la formation</td><td><?= $h($mad($recu['prix'])) ?></td></tr>
    <tr><td>Total payé (ce paiement inclus)</td><td><?= $h($mad($recu['cumul'])) ?></td></tr>
    <tr><td>Reste à payer</td><td class="<?= $recu['reste'] > 0 ? 'warn' : 'ok' ?>"><?= $recu['reste'] > 0 ? $h($mad($recu['reste'])) : '✓ Soldé' ?></td></tr>
  </table>

  <div class="sign"><div>Cachet et signature de l'auto-école</div><div>Signature du candidat</div></div>
</div>
<div class="actions"><button class="p" onclick="window.print()">Imprimer</button><button onclick="window.close()">Fermer</button></div>
</body>
</html>