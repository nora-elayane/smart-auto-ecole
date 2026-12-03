<?php require_once __DIR__ . '/layouts/header.php'; ?>
<?php require_once __DIR__ . '/layouts/sidebar.php'; ?>
<?php
/* =========================================================
   Vue : Tableau de bord (par rôle)
   Variables fournies par HomeController::index() :
     $role, $userNom, $isGestion, $isMoniteur, $isCandidat, $today, $data
   ========================================================= */
$h   = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$mad = fn($v) => number_format((float)$v, 0, ',', ' ') . ' MAD';
$hm  = fn($t) => substr((string)$t, 0, 5);
$fr  = fn($d) => date('d/m/Y', strtotime($d));

$jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$mois  = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$moisCourts = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$dateLongue = $jours[date('w')] . ' ' . date('j') . ' ' . $mois[date('n') - 1] . ' ' . date('Y');
$heure = (int)date('G');
$salut = $heure < 18 ? 'Bonjour' : 'Bonsoir';
$prenom = trim(explode(' ', (string)$userNom)[0] ?? '');

$badgeType = fn($t) => $t === 'Code'
    ? '<span class="db-badge db-code">Code</span>'
    : '<span class="db-badge db-conduite">Conduite</span>';
$badgeStatut = fn($s) => ($s ?? 'Planifiée') === 'Réalisée'
    ? '<span class="db-badge db-done">✓ Réalisée</span>'
    : '<span class="db-badge db-planned">Planifiée</span>';

$icon = [
    'users'   => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'file'    => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
    'cal'     => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
    'cash'    => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>',
    'check'   => '<polyline points="20 6 9 17 4 12"/>',
    'alert'   => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    'car'     => '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
    'plus'    => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
    'clock'   => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
    'book'    => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
    'wheel'   => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3"/><line x1="12" y1="2" x2="12" y2="9"/><line x1="4.9" y1="16.5" x2="9.9" y2="13.5"/><line x1="19.1" y1="16.5" x2="14.1" y2="13.5"/>',
];
$svg = fn($k, $s = 21) => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icon[$k] . '</svg>';

/* KPI : carte réutilisable */
$kpi = function($label, $value, $sub, $iconKey, $tone = '') use ($svg) {
    $tones = ['' => '', 'ok' => 'db-ic-ok', 'warn' => 'db-ic-warn', 'bad' => 'db-ic-bad'];
    return '<div class="dashboard-card db-kpi">'
        . '<div class="dashboard-card-header"><div><div class="dashboard-card-label">' . $label . '</div>'
        . '<div class="dashboard-card-value">' . $value . '</div></div>'
        . '<div class="dashboard-card-icon ' . $tones[$tone] . '">' . $svg($iconKey) . '</div></div>'
        . '<div class="db-sub">' . $sub . '</div></div>';
};
?>
<link rel="stylesheet" href="/smart-auto-ecole/public/css/Dashboard.css">

<!-- Toast Notification UI -->
<?php if (isset($_SESSION['flash'])): ?>
    <div id="toastNotification" class="custom-toast toast-<?php echo $_SESSION['flash']['type']; ?>">
        <div class="toast-indicator"></div>
        <div class="toast-content">
            <?php echo $_SESSION['flash']['message']; ?>
        </div>
    </div>
    <?php unset($_SESSION['flash']); ?>

    <script>
        setTimeout(function() {
            const toast = document.getElementById('toastNotification');
            if (toast) {
                toast.classList.add('toast-hide');
                setTimeout(() => toast.remove(), 400);
            }
        }, 3000);
    </script>
<?php endif; ?>

<main class="page-content db-scope">

        <!-- ===== En-tête ===== -->
        <div class="card-header db-head">
            <div>
                <h1 class="db-title"><?= $salut ?><?= $prenom !== '' ? ', ' . $h($prenom) : '' ?></h1>
                <p class="card-description"><?= $h(ucfirst($dateLongue)) ?></p>
            </div>
            <?php if ($isGestion): ?>
                <div class="db-actions">
                    <a class="btn btn-secondary" href="<?= BASE_URL ?>/candidates/create"><?= $svg('plus', 16) ?> Candidat</a>
                    <a class="btn btn-secondary" href="<?= BASE_URL ?>/contrats/create"><?= $svg('plus', 16) ?> Contrat</a>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/planning/create"><?= $svg('plus', 16) ?> Séance</a>
                </div>
            <?php endif; ?>
        </div>

<?php /* ===================================================== */ ?>
<?php /* =================== DIRECTEUR / SECRÉTAIRE ========== */ ?>
<?php /* ===================================================== */ ?>
<?php if ($isGestion):
    $d = $data;
    $tendance = null;
    if ($d['encaissePrec'] > 0) $tendance = round(($d['encaisseMois'] - $d['encaissePrec']) / $d['encaissePrec'] * 100);
    $nbAlertes = count($d['vehicules']['alertes']);
?>
        <div class="dashboard-grid db-kpis">
            <?= $kpi('Candidats actifs', (int)$d['candidats']['actifs'],
                     (int)$d['candidats']['total'] . ' inscrits au total', 'users') ?>
            <?= $kpi('Contrats en cours', (int)$d['contrats'], 'Formations en cours', 'file') ?>
            <?= $kpi("Séances aujourd'hui", count($d['seancesJour']),
                     (int)$d['seancesSemaine'] . ' sur les 7 prochains jours', 'cal') ?>
            <?= $kpi('Encaissé ce mois', $mad($d['encaisseMois']),
                     $tendance === null ? 'Pas de comparaison disponible'
                       : '<span class="' . ($tendance >= 0 ? 'db-up' : 'db-down') . '">' . ($tendance >= 0 ? '▲ +' : '▼ ') . $tendance . ' %</span> vs mois précédent',
                     'cash', 'ok') ?>
        </div>

        <div class="db-grid-main">
            <!-- Séances du jour -->
            <section class="card db-card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Planning d'aujourd'hui</h2>
                        <p class="card-description"><?= count($d['seancesJour']) ?> séance<?= count($d['seancesJour']) > 1 ? 's' : '' ?> programmée<?= count($d['seancesJour']) > 1 ? 's' : '' ?></p>
                    </div>
                    <a class="db-link" href="<?= BASE_URL ?>/planning">Voir le planning →</a>
                </div>
                <?php if (empty($d['seancesJour'])): ?>
                    <div class="db-empty">Aucune séance aujourd'hui.<br><a class="db-link" href="<?= BASE_URL ?>/planning/create">Programmer une séance</a></div>
                <?php else: ?>
                    <div class="table-wrapper db-table">
                        <table class="table">
                            <thead><tr><th>Horaire</th><th>Type</th><th>Moniteur</th><th>Véhicule</th><th>Candidats</th><th>Statut</th></tr></thead>
                            <tbody>
                            <?php foreach ($d['seancesJour'] as $s): ?>
                                <tr onclick="location.href='<?= BASE_URL ?>/planning?week=<?= $h($s['date']) ?>&open=<?= (int)$s['id_seance'] ?>'">
                                    <td class="db-mono"><?= $h($hm($s['heure_debut'])) ?> – <?= $h($hm($s['heure_fin'])) ?></td>
                                    <td><?= $badgeType($s['type']) ?></td>
                                    <td><?= $h(trim($s['moniteur_nom'] . ' ' . $s['moniteur_prenom'])) ?></td>
                                    <td><?= $s['marque'] ? $h($s['marque']) : '<span class="db-dash">—</span>' ?></td>
                                    <td><?= (int)$s['nb'] ?></td>
                                    <td><?= $badgeStatut($s['statut'] ?? null) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <!-- À surveiller -->
            <section class="card db-card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">À surveiller</h2>
                        <p class="card-description">Ce qui demande une action</p>
                    </div>
                </div>
                <ul class="db-alerts">
                    <?php if ($d['aValider'] > 0): ?>
                        <li class="db-alert warning"><span class="db-ai"><?= $svg('clock', 18) ?></span>
                            <div><strong><?= (int)$d['aValider'] ?> séance<?= $d['aValider'] > 1 ? 's' : '' ?> non validée<?= $d['aValider'] > 1 ? 's' : '' ?></strong>
                            <small>Date passée, en attente de validation par le moniteur</small></div></li>
                    <?php endif; ?>
                    <?php if ($d['impayes']['nb'] > 0): ?>
                        <li class="db-alert warning"><span class="db-ai"><?= $svg('cash', 18) ?></span>
                            <div><strong><?= $mad($d['impayes']['montant']) ?> à encaisser</strong>
                            <small>Sur <?= (int)$d['impayes']['nb'] ?> contrat<?= $d['impayes']['nb'] > 1 ? 's' : '' ?> en cours</small></div></li>
                    <?php endif; ?>
                    <?php foreach (array_slice($d['vehicules']['alertes'], 0, 4) as $a): ?>
                        <li class="db-alert <?= $a['niveau'] ?>"><span class="db-ai"><?= $svg($a['niveau'] === 'danger' ? 'alert' : 'car', 18) ?></span>
                            <div><strong><?= $a['niveau'] === 'danger' ? 'Urgent' : 'À prévoir' ?></strong><small><?= $h($a['texte']) ?></small></div></li>
                    <?php endforeach; ?>
                    <?php if ($nbAlertes > 4): ?>
                        <li class="db-more">+ <?= $nbAlertes - 4 ?> autre<?= $nbAlertes - 4 > 1 ? 's' : '' ?> alerte<?= $nbAlertes - 4 > 1 ? 's' : '' ?> véhicule<?= $nbAlertes - 4 > 1 ? 's' : '' ?> · <a class="db-link" href="<?= BASE_URL ?>/vehicules">Voir les véhicules</a></li>
                    <?php endif; ?>
                    <?php if ($d['aValider'] == 0 && $d['impayes']['nb'] == 0 && $nbAlertes == 0): ?>
                        <li class="db-alert ok"><span class="db-ai"><?= $svg('check', 18) ?></span>
                            <div><strong>Tout est à jour</strong><small>Aucune alerte pour le moment</small></div></li>
                    <?php endif; ?>
                </ul>
                <div class="db-fleet">
                    <div><strong><?= (int)$d['vehicules']['disponibles'] ?></strong> / <?= (int)$d['vehicules']['total'] ?> véhicules disponibles</div>
                    <div class="db-meter" role="img" aria-label="<?= (int)$d['vehicules']['disponibles'] ?> véhicules disponibles sur <?= (int)$d['vehicules']['total'] ?>">
                        <i style="width: <?= $d['vehicules']['total'] ? round($d['vehicules']['disponibles'] / $d['vehicules']['total'] * 100) : 0 ?>%"></i>
                    </div>
                </div>
            </section>
        </div>

<?php
    /* ---- Encaissements mensuels : échelle propre ---- */
    $totaux = array_column($d['mensuel'], 'total');
    $maxVal = max($totaux ?: [0]);
    $step = 1; $nice = 1000;
    if ($maxVal > 0) {
        $pow = pow(10, floor(log10($maxVal)));
        foreach ([1, 2, 2.5, 5, 10] as $m) { if ($m * $pow >= $maxVal) { $nice = $m * $pow; break; } }
    }
    $compact = fn($v) => $v >= 1000 ? rtrim(rtrim(number_format($v / 1000, 1, ',', ''), '0'), ',') . ' k' : (string)(int)$v;
    $total6 = array_sum($totaux);
    $maxIdx = array_search($maxVal, $totaux);
    $totalCats = array_sum(array_column($d['categories'], 'n'));
    $nbRes = $d['resultats']['Réussi'] + $d['resultats']['Échec'];
    $taux = $nbRes ? round($d['resultats']['Réussi'] / $nbRes * 100) : null;
?>
        <div class="db-grid-3">
            <!-- Encaissements -->
            <section class="card db-card db-span2">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Encaissements</h2>
                        <p class="card-description">6 derniers mois · total <?= $mad($total6) ?></p>
                    </div>
                </div>
                <div class="db-chart" role="img" aria-label="Encaissements par mois sur 6 mois, total <?= $h($mad($total6)) ?>">
                    <div class="db-yaxis">
                        <span><?= $compact($nice) ?></span><span><?= $compact($nice / 2) ?></span><span>0</span>
                    </div>
                    <div class="db-plot">
                        <div class="db-grid-lines"><i></i><i></i><i></i></div>
                        <div class="db-bars">
                            <?php foreach ($d['mensuel'] as $i => $m):
                                $pct = $nice > 0 ? round($m['total'] / $nice * 100, 1) : 0; ?>
                                <div class="db-bar-col" tabindex="0" aria-label="<?= $h($m['label'] . ' : ' . $mad($m['total'])) ?>">
                                    <?php if ($m['courant'] || $i === $maxIdx): ?>
                                        <span class="db-bar-val"><?= $m['total'] > 0 ? $compact($m['total']) : '' ?></span>
                                    <?php endif; ?>
                                    <div class="db-bar <?= $m['courant'] ? 'current' : '' ?>" style="height: <?= $pct ?>%"></div>
                                    <span class="db-tip"><?= $h($m['label']) ?> · <?= $mad($m['total']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="db-xaxis">
                        <?php foreach ($d['mensuel'] as $m): ?><span class="<?= $m['courant'] ? 'current' : '' ?>"><?= $h($m['label']) ?></span><?php endforeach; ?>
                    </div>
                </div>
                <table class="db-sr"><caption>Encaissements par mois</caption>
                    <?php foreach ($d['mensuel'] as $m): ?><tr><th><?= $h($m['label']) ?></th><td><?= $h($mad($m['total'])) ?></td></tr><?php endforeach; ?>
                </table>
            </section>

            <!-- Catégories -->
            <section class="card db-card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Contrats par permis</h2>
                        <p class="card-description"><?= (int)$totalCats ?> contrat<?= $totalCats > 1 ? 's' : '' ?> en cours</p>
                    </div>
                </div>
                <?php if (empty($d['categories'])): ?>
                    <div class="db-empty">Aucun contrat en cours.</div>
                <?php else: $maxCat = max(array_column($d['categories'], 'n')); ?>
                    <ul class="db-hbars">
                        <?php foreach ($d['categories'] as $c): ?>
                            <li>
                                <span class="db-hb-label">Permis <?= $h($c['code'] ?? '—') ?></span>
                                <span class="db-hb-track"><i style="width: <?= round($c['n'] / $maxCat * 100) ?>%"></i></span>
                                <span class="db-hb-val"><?= (int)$c['n'] ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <div class="db-grid-3">
            <!-- Examens -->
            <section class="card db-card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Examens à venir</h2>
                        <p class="card-description">Prochaines convocations</p>
                    </div>
                </div>
                <?php if (empty($d['examens'])): ?>
                    <div class="db-empty">Aucun examen programmé.</div>
                <?php else: ?>
                    <ul class="db-list">
                        <?php foreach ($d['examens'] as $e): ?>
                            <li><div class="db-date"><b><?= date('d', strtotime($e['date'])) ?></b><small><?= $moisCourts[date('n', strtotime($e['date'])) - 1] ?></small></div>
                                <div class="db-li-main"><strong><?= $h($e['nom'] . ' ' . $e['prenom']) ?></strong><small>Examen de <?= $h(mb_strtolower($e['type'])) ?></small></div></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <div class="db-rate">
                    <?php if ($taux === null): ?>
                        <small>Aucun résultat d'examen enregistré.</small>
                    <?php else: ?>
                        <div class="db-rate-top"><span>Taux de réussite</span><strong><?= (int)$taux ?> %</strong></div>
                        <div class="db-meter" role="img" aria-label="Taux de réussite <?= (int)$taux ?> pour cent"><i style="width: <?= (int)$taux ?>%"></i></div>
                        <small><?= (int)$d['resultats']['Réussi'] ?> réussi<?= $d['resultats']['Réussi'] > 1 ? 's' : '' ?> · <?= (int)$d['resultats']['Échec'] ?> échec<?= $d['resultats']['Échec'] > 1 ? 's' : '' ?></small>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Prochaines séances -->
            <section class="card db-card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Prochaines séances</h2>
                        <p class="card-description">Après aujourd'hui</p>
                    </div>
                </div>
                <?php if (empty($d['prochaines'])): ?>
                    <div class="db-empty">Rien de prévu pour la suite.</div>
                <?php else: ?>
                    <ul class="db-list">
                        <?php foreach ($d['prochaines'] as $s): ?>
                            <li class="db-li-link" onclick="location.href='<?= BASE_URL ?>/planning?week=<?= $h($s['date']) ?>&open=<?= (int)$s['id_seance'] ?>'">
                                <div class="db-date"><b><?= date('d', strtotime($s['date'])) ?></b><small><?= mb_substr($jours[date('w', strtotime($s['date']))], 0, 3) ?>.</small></div>
                                <div class="db-li-main"><strong><?= $h($s['type']) ?> · <?= $h($hm($s['heure_debut'])) ?></strong>
                                    <small><?= $h(trim($s['moniteur_nom'] . ' ' . $s['moniteur_prenom'])) ?> · <?= (int)$s['nb'] ?> candidat<?= $s['nb'] > 1 ? 's' : '' ?></small></div></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <!-- Derniers paiements -->
            <section class="card db-card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">Derniers paiements</h2>
                        <p class="card-description">Les plus récents</p>
                    </div>
                </div>
                <?php if (empty($d['derniersPaiements'])): ?>
                    <div class="db-empty">Aucun paiement enregistré.</div>
                <?php else: ?>
                    <ul class="db-list">
                        <?php foreach ($d['derniersPaiements'] as $p): ?>
                            <li><div class="db-ic-circle"><?= $svg('cash', 16) ?></div>
                                <div class="db-li-main"><strong><?= $h($p['nom'] . ' ' . $p['prenom']) ?></strong>
                                    <small><?= $h($fr($p['date_paiement'])) ?> · <?= $h($p['mode_paiement']) ?></small></div>
                                <span class="db-amount">+ <?= $mad($p['montant']) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

<?php /* ===================================================== */ ?>
<?php /* ======================= MONITEUR ==================== */ ?>
<?php /* ===================================================== */ ?>
<?php elseif ($isMoniteur): $d = $data; ?>
        <?php if ($d['aValider'] > 0): ?>
            <div class="db-banner warning">
                <?= $svg('clock', 20) ?>
                <div><strong><?= (int)$d['aValider'] ?> séance<?= $d['aValider'] > 1 ? 's' : '' ?> à valider</strong>
                    Confirmez qu'elle<?= $d['aValider'] > 1 ? 's ont' : ' a' ?> bien eu lieu et notez la présence des candidats.</div>
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/planning">Ouvrir le planning</a>
            </div>
        <?php endif; ?>

        <div class="dashboard-grid db-kpis">
            <?= $kpi("Séances aujourd'hui", count($d['seancesJour']), 'Votre journée', 'cal') ?>
            <?= $kpi('Cette semaine', (int)$d['seancesSemaine'], '7 prochains jours', 'wheel') ?>
            <?= $kpi('À valider', (int)$d['aValider'], $d['aValider'] ? 'Séances passées en attente' : 'Tout est validé', 'check', $d['aValider'] ? 'warn' : 'ok') ?>
            <?= $kpi('À venir', count($d['prochaines']), 'Après aujourd\'hui', 'clock') ?>
        </div>

        <div class="db-grid-main">
            <section class="card db-card">
                <div class="card-header">
                    <div><h2 class="card-title">Mes séances d'aujourd'hui</h2><p class="card-description"><?= $h(ucfirst($dateLongue)) ?></p></div>
                    <a class="db-link" href="<?= BASE_URL ?>/planning">Planning complet →</a>
                </div>
                <?php if (empty($d['seancesJour'])): ?>
                    <div class="db-empty">Pas de séance aujourd'hui. Bonne journée ☕</div>
                <?php else: ?>
                    <div class="table-wrapper db-table">
                        <table class="table">
                            <thead><tr><th>Horaire</th><th>Type</th><th>Véhicule</th><th>Candidats</th><th>Statut</th></tr></thead>
                            <tbody>
                            <?php foreach ($d['seancesJour'] as $s): ?>
                                <tr onclick="location.href='<?= BASE_URL ?>/planning?week=<?= $h($s['date']) ?>&open=<?= (int)$s['id_seance'] ?>'">
                                    <td class="db-mono"><?= $h($hm($s['heure_debut'])) ?> – <?= $h($hm($s['heure_fin'])) ?></td>
                                    <td><?= $badgeType($s['type']) ?></td>
                                    <td><?= $s['marque'] ? $h($s['marque']) : '<span class="db-dash">—</span>' ?></td>
                                    <td><?= (int)$s['nb'] ?></td>
                                    <td><?= $badgeStatut($s['statut'] ?? null) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <section class="card db-card">
                <div class="card-header"><div><h2 class="card-title">Prochaines séances</h2><p class="card-description">Vos prochains créneaux</p></div></div>
                <?php if (empty($d['prochaines'])): ?>
                    <div class="db-empty">Aucune séance à venir.</div>
                <?php else: ?>
                    <ul class="db-list">
                        <?php foreach ($d['prochaines'] as $s): ?>
                            <li class="db-li-link" onclick="location.href='<?= BASE_URL ?>/planning?week=<?= $h($s['date']) ?>&open=<?= (int)$s['id_seance'] ?>'">
                                <div class="db-date"><b><?= date('d', strtotime($s['date'])) ?></b><small><?= mb_substr($jours[date('w', strtotime($s['date']))], 0, 3) ?>.</small></div>
                                <div class="db-li-main"><strong><?= $h($s['type']) ?> · <?= $h($hm($s['heure_debut'])) ?>–<?= $h($hm($s['heure_fin'])) ?></strong>
                                    <small><?= (int)$s['nb'] ?> candidat<?= $s['nb'] > 1 ? 's' : '' ?><?= $s['marque'] ? ' · ' . $h($s['marque']) : '' ?></small></div></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

<?php /* ===================================================== */ ?>
<?php /* ======================= CANDIDAT ==================== */ ?>
<?php /* ===================================================== */ ?>
<?php elseif ($isCandidat): $d = $data;
    $totalDu = 0; $totalPaye = 0;
    foreach ($d['contrats'] as $c) { if ($c['statut'] === 'En cours') { $totalDu += (float)$c['prix_final']; $totalPaye += (float)$c['paye']; } }
    $reste = max(0, $totalDu - $totalPaye);
?>
        <div class="dashboard-grid db-kpis">
            <?= $kpi('Conduite réalisée', (int)$d['progression']['conduite'], 'Séances de conduite', 'wheel') ?>
            <?= $kpi('Code réalisé', (int)$d['progression']['code'], 'Séances de code', 'book') ?>
            <?= $kpi('Absences', (int)$d['progression']['absences'], $d['progression']['absences'] ? 'Pensez à prévenir l\'école' : 'Assiduité parfaite', 'alert', $d['progression']['absences'] ? 'warn' : 'ok') ?>
            <?= $kpi('Reste à payer', $mad($reste), $reste > 0 ? 'Sur vos contrats en cours' : 'Vous êtes à jour', 'cash', $reste > 0 ? 'warn' : 'ok') ?>
        </div>

        <div class="db-grid-main">
            <section class="card db-card">
                <div class="card-header">
                    <div><h2 class="card-title">Mes prochaines séances</h2><p class="card-description">À partir d'aujourd'hui</p></div>
                    <a class="db-link" href="<?= BASE_URL ?>/planning">Tout le planning →</a>
                </div>
                <?php if (empty($d['prochaines'])): ?>
                    <div class="db-empty">Aucune séance programmée pour le moment.</div>
                <?php else: ?>
                    <ul class="db-list">
                        <?php foreach ($d['prochaines'] as $s): ?>
                            <li><div class="db-date"><b><?= date('d', strtotime($s['date'])) ?></b><small><?= mb_substr($jours[date('w', strtotime($s['date']))], 0, 3) ?>.</small></div>
                                <div class="db-li-main"><strong><?= $h($s['type']) ?> · <?= $h($hm($s['heure_debut'])) ?>–<?= $h($hm($s['heure_fin'])) ?></strong>
                                    <small><?= $h(trim($s['moniteur_nom'] . ' ' . $s['moniteur_prenom'])) ?><?= $s['marque'] ? ' · ' . $h($s['marque']) : '' ?></small></div>
                                <?= $badgeStatut($s['statut'] ?? null) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <section class="card db-card">
                <div class="card-header"><div><h2 class="card-title">Mes contrats</h2><p class="card-description">Paiements</p></div></div>
                <?php if (empty($d['contrats'])): ?>
                    <div class="db-empty">Aucun contrat.</div>
                <?php else: ?>
                    <ul class="db-contracts">
                        <?php foreach ($d['contrats'] as $c):
                            $pc = $c['prix_final'] > 0 ? min(100, round($c['paye'] / $c['prix_final'] * 100)) : 0; ?>
                            <li>
                                <div class="db-rate-top"><span>Permis <?= $h($c['categorie'] ?? '—') ?> <small><?= $h($c['statut']) ?></small></span><strong><?= $pc ?> %</strong></div>
                                <div class="db-meter" role="img" aria-label="<?= $pc ?> pour cent payé"><i style="width: <?= $pc ?>%"></i></div>
                                <small><?= $mad($c['paye']) ?> payés sur <?= $mad($c['prix_final']) ?></small>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if (!empty($d['examens'])): ?>
                    <h3 class="db-sub-title">Examens</h3>
                    <ul class="db-list">
                        <?php foreach ($d['examens'] as $e): ?>
                            <li><div class="db-date"><b><?= date('d', strtotime($e['date'])) ?></b><small><?= $moisCourts[date('n', strtotime($e['date'])) - 1] ?></small></div>
                                <div class="db-li-main"><strong>Examen de <?= $h(mb_strtolower($e['type'])) ?></strong><small>Tentative n°<?= (int)$e['numero_tentative'] ?></small></div>
                                <?php if ($e['resultat']): ?><span class="db-badge <?= $e['resultat'] === 'Réussi' ? 'db-done' : 'db-bad' ?>"><?= $h($e['resultat']) ?></span><?php endif; ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
<?php endif; ?>

</main>

<?php require_once __DIR__ . '/layouts/footer.php'; ?>