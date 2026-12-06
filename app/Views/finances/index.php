<?php
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/sidebar.php';
/* =========================================================
   Vue : Paiements & Finances
   Fournie par FinanceController::index()
     commun    : $isCandidat, $canManage, $canDelete, $tab, $types, $modes, $paiements
     candidat  : $contrats, $totaux
     gestion   : $depenses, $impayes, $stats, $parType, $serie, $periode, $periodeLabel, $contratsOptions
   (aucune logique métier ici : affichage uniquement)
   ========================================================= */
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$mad = fn($v) => $this->mad((float)$v);
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
$base = BASE_URL . FinanceController::ROUTE;

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$recuId = $_SESSION['recu_id'] ?? null;
unset($_SESSION['recu_id']);

$modeIcon = ['Espèces' => '💵', 'Carte bancaire' => '💳', 'Virement' => '🏦', 'Chèque' => '🧾'];
$svgEmpty = '';
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/finances.css">

    <main class="page-content fi-scope">

<?php if ($isCandidat): ?>
        <!-- =================== VUE CANDIDAT =================== -->
        <div class="card-header">
            <div>
                <h1 style="font-size: 22px;">Mes paiements</h1>
                <p class="card-description">Le suivi de vos règlements et de ce qu'il vous reste à payer.</p>
            </div>
        </div>

        <div class="dashboard-grid fi-stat-gap fi-3">
            <div class="dashboard-card"><div class="dashboard-card-label">Prix total des formations</div><div class="dashboard-card-value fi-nowrap"><?= $mad($totaux['prix']) ?></div></div>
            <div class="dashboard-card"><div class="dashboard-card-label">Déjà payé</div><div class="dashboard-card-value fi-nowrap fi-pos"><?= $mad($totaux['paye']) ?></div></div>
            <div class="dashboard-card"><div class="dashboard-card-label">Reste à payer</div><div class="dashboard-card-value fi-nowrap <?= $totaux['reste'] > 0 ? 'fi-neg' : 'fi-pos' ?>"><?= $mad($totaux['reste']) ?></div></div>
        </div>

        <?php foreach ($contrats as $c): ?>
            <section class="card fi-contrat">
                <div class="fi-contrat-head">
                    <div><strong>Contrat <?= $h($c['num']) ?></strong> <span class="fi-cat"><?= $h($c['categorie']) ?></span></div>
                    <span class="fi-badge <?= $c['reste'] > 0 ? 'st-warn' : 'st-ok' ?>"><?= $c['reste'] > 0 ? 'Reste ' . $mad($c['reste']) : '✓ Soldé' ?></span>
                </div>
                <div class="fi-bar" role="img" aria-label="<?= (int)$c['pct'] ?> % payé"><i style="width: <?= (int)$c['pct'] ?>%"></i></div>
                <div class="fi-bar-legend"><span>Payé : <b><?= $mad($c['paye']) ?></b></span><span>Prix : <b><?= $mad($c['prix']) ?></b></span></div>
            </section>
        <?php endforeach; ?>

        <h2 class="card-title fi-h2">Historique de mes paiements</h2>
        <div class="table-wrapper">
            <table class="table">
                <thead><tr><th>Date</th><th>Contrat</th><th>Montant</th><th>Mode</th><th>Référence</th><th>Reçu</th></tr></thead>
                <tbody>
                <?php foreach ($paiements as $p): ?>
                    <tr>
                        <td><?= $h($p['dateFr']) ?></td>
                        <td><?= $h($p['contrat']) ?> <span class="fi-cat"><?= $h($p['categorie']) ?></span></td>
                        <td class="fi-amount"><?= $mad($p['montant']) ?></td>
                        <td><?= $modeIcon[$p['mode']] ?? '' ?> <?= $h($p['mode']) ?></td>
                        <td class="fi-sub"><?= $p['reference'] !== '' ? $h($p['reference']) : '—' ?></td>
                        <td><a class="btn btn-secondary fi-btn-sm" target="_blank" href="<?= $base ?>/recu?id=<?= (int)$p['id'] ?>">Reçu</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($paiements)): ?><tr><td colspan="6" class="fi-empty">Aucun paiement enregistré pour le moment.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

<?php else: ?>
        <!-- =================== VUE GESTION =================== -->
        <div class="card-header">
            <div>
                <h1 style="font-size: 22px;">Paiements & Finances</h1>
                <p class="card-description">Encaissements des candidats, dépenses de l'auto-école et résultat — <b><?= $h($periodeLabel) ?></b>.</p>
            </div>
            <div class="fi-head-actions">
                <form method="GET" action="<?= $base ?>" id="periodForm">
                    <input type="hidden" name="tab" value="<?= $h($tab) ?>">
                    <select name="periode" class="form-control" aria-label="Période" onchange="this.form.submit()">
                        <option value="mois"      <?= $periode === 'mois' ? 'selected' : '' ?>>Ce mois</option>
                        <option value="mois_prec" <?= $periode === 'mois_prec' ? 'selected' : '' ?>>Mois dernier</option>
                        <option value="annee"     <?= $periode === 'annee' ? 'selected' : '' ?>>Cette année</option>
                        <option value="tout"      <?= $periode === 'tout' ? 'selected' : '' ?>>Tout</option>
                    </select>
                </form>
                <button type="button" class="btn btn-secondary" id="btnDepense">− Ajouter une dépense</button>
                <button type="button" class="btn btn-primary" id="btnPaiement">+ Encaisser un paiement</button>
            </div>
        </div>

        <?php if ($recuId): ?>
            <div class="fi-banner">✓ Paiement enregistré. <a href="<?= $base ?>/recu?id=<?= (int)$recuId ?>" target="_blank">Imprimer le reçu →</a></div>
        <?php endif; ?>

        <!-- Statistiques -->
        <div class="dashboard-grid fi-stat-gap">
            <div class="dashboard-card"><div class="dashboard-card-label">Encaissé</div><div class="dashboard-card-value fi-nowrap fi-pos"><?= $mad($stats['encaisse']) ?></div><div class="fi-sub-line"><?= count($paiements) ?> paiement<?= count($paiements) > 1 ? 's' : '' ?></div></div>
            <div class="dashboard-card"><div class="dashboard-card-label">Dépenses</div><div class="dashboard-card-value fi-nowrap"><?= $mad($stats['depenses']) ?></div><div class="fi-sub-line"><?= count($depenses) ?> dépense<?= count($depenses) > 1 ? 's' : '' ?></div></div>
            <div class="dashboard-card"><div class="dashboard-card-label">Résultat net</div><div class="dashboard-card-value fi-nowrap <?= $stats['net'] < 0 ? 'fi-neg' : 'fi-pos' ?>"><?= ($stats['net'] > 0 ? '+ ' : ($stats['net'] < 0 ? '− ' : '')) . $mad(abs($stats['net'])) ?></div><div class="fi-sub-line">Encaissé − dépenses</div></div>
            <a class="dashboard-card fi-link-card" href="<?= $base ?>?tab=impayes&periode=<?= $h($periode) ?>"><div class="dashboard-card-label">Reste à encaisser</div><div class="dashboard-card-value fi-nowrap <?= $stats['reste'] > 0 ? 'fi-warn' : 'fi-pos' ?>"><?= $mad($stats['reste']) ?></div><div class="fi-sub-line"><?= (int)$stats['nbImpayes'] ?> contrat<?= $stats['nbImpayes'] > 1 ? 's' : '' ?> non soldé<?= $stats['nbImpayes'] > 1 ? 's' : '' ?> (global)</div></a>
        </div>

        <!-- Graphiques -->
        <div class="fi-charts">
            <section class="card fi-card">
                <div class="fi-card-head">
                    <div><h2 class="card-title">Encaissements et dépenses</h2><p class="card-description">6 derniers mois</p></div>
                    <div class="fi-legend"><span><i class="k-in"></i>Encaissé</span><span><i class="k-out"></i>Dépenses</span></div>
                </div>
                <div class="fi-chart" id="fiChart">
                    <div class="fi-axis"><span><?= $mad($serie['axe']) ?></span><span><?= $mad($serie['axe'] / 2) ?></span><span>0</span></div>
                    <div class="fi-plot">
                        <div class="fi-grid"><i></i><i></i><i></i></div>
                        <div class="fi-cols">
                        <?php foreach ($serie['mois'] as $m): ?>
                            <div class="fi-col <?= $m['courant'] ? 'cur' : '' ?>" tabindex="0"
                                 data-tip="<?= $h($m['label'] . ' — Encaissé : ' . $mad($m['paiements']) . ' · Dépenses : ' . $mad($m['depenses'])) ?>">
                                <div class="fi-pair">
                                    <div class="fi-b in"  style="height: <?= $m['hp'] ?>%"></div>
                                    <div class="fi-b out" style="height: <?= $m['hd'] ?>%"></div>
                                </div>
                                <span class="fi-x"><?= $h($m['label']) ?></span>
                            </div>
                        <?php endforeach; ?>
                        </div>
                        <div class="fi-tip" id="fiTip" role="status"></div>
                    </div>
                </div>
                <table class="sr-only">
                    <caption>Encaissements et dépenses par mois</caption>
                    <thead><tr><th>Mois</th><th>Encaissé</th><th>Dépenses</th></tr></thead>
                    <tbody><?php foreach ($serie['mois'] as $m): ?><tr><td><?= $h($m['label']) ?></td><td><?= $mad($m['paiements']) ?></td><td><?= $mad($m['depenses']) ?></td></tr><?php endforeach; ?></tbody>
                </table>
            </section>

            <section class="card fi-card">
                <div class="fi-card-head"><div><h2 class="card-title">Dépenses par type</h2><p class="card-description"><?= $h($periodeLabel) ?></p></div></div>
                <?php if (empty($parType)): ?>
                    <div class="fi-empty">Aucune dépense sur cette période.</div>
                <?php else: $maxT = (float)$parType[0]['total']; ?>
                    <ul class="fi-hbars">
                    <?php foreach ($parType as $t): ?>
                        <li>
                            <div class="fi-hb-top"><span><?= $types[$t['type']] ?? '•' ?> <?= $h($t['type']) ?></span><b><?= $mad($t['total']) ?></b></div>
                            <div class="fi-hb"><i style="width: <?= $maxT > 0 ? round($t['total'] / $maxT * 100) : 0 ?>%"></i></div>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <!-- Onglets -->
        <div class="fi-tabs" role="tablist">
            <button type="button" role="tab" data-tab="paiements" class="<?= $tab === 'paiements' ? 'on' : '' ?>">Paiements <span><?= count($paiements) ?></span></button>
            <button type="button" role="tab" data-tab="impayes"   class="<?= $tab === 'impayes' ? 'on' : '' ?>">Impayés <span><?= (int)$stats['nbImpayes'] ?></span></button>
            <button type="button" role="tab" data-tab="depenses"  class="<?= $tab === 'depenses' ? 'on' : '' ?>">Dépenses <span><?= count($depenses) ?></span></button>
        </div>

        <!-- ===== Paiements ===== -->
        <section class="fi-pane" data-pane="paiements" <?= $tab === 'paiements' ? '' : 'hidden' ?>>
            <div class="fi-tools">
                <input type="text" class="form-control fi-filter" data-for="tPay" placeholder="Rechercher (candidat, contrat, référence…)">
                <select class="form-control fi-filter-sel" data-for="tPay" data-attr="mode"><option value="">Tous les modes</option><?php foreach ($modes as $m): ?><option><?= $h($m) ?></option><?php endforeach; ?></select>
            </div>
            <div class="table-wrapper">
                <table class="table" id="tPay">
                    <thead><tr><th>Date</th><th>Candidat</th><th>Permis</th><th>Montant</th><th>Mode</th><th>Référence</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($paiements as $p): ?>
                        <tr data-mode="<?= $h($p['mode']) ?>" data-search="<?= $h(mb_strtolower($p['candidat'] . ' ' . $p['contrat'] . ' ' . $p['reference'] . ' ' . $p['dateFr'])) ?>">
                            <td><?= $h($p['dateFr']) ?></td>
                            <td><div class="fi-person"><?= $h($p['candidat']) ?></div><small class="fi-sub"><?= $h($p['contrat']) ?></small></td>
                            <td><span class="fi-cat"><?= $h($p['categorie']) ?></span></td>
                            <td class="fi-amount fi-pos">+ <?= $mad($p['montant']) ?></td>
                            <td><?= $modeIcon[$p['mode']] ?? '' ?> <?= $h($p['mode']) ?></td>
                            <td class="fi-sub"><?= $p['reference'] !== '' ? $h($p['reference']) : '—' ?></td>
                            <td><div class="fi-actions">
                                <a class="btn btn-secondary fi-btn-sm" target="_blank" href="<?= $base ?>/recu?id=<?= (int)$p['id'] ?>">Reçu</a>
                                <?php if ($canDelete): ?>
                                <form action="<?= $base ?>/paiement/delete" method="POST" data-confirm="Supprimer ce paiement de <?= $h($mad($p['montant'])) ?> (<?= $h($p['candidat']) ?>) ? Le reste à payer du contrat sera recalculé.">
                                    <input type="hidden" name="id_paiement" value="<?= (int)$p['id'] ?>">
                                    <button class="btn btn-danger fi-btn-sm" type="submit">Supprimer</button>
                                </form>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                        <tr class="fi-none" <?= empty($paiements) ? '' : 'hidden' ?>><td colspan="7" class="fi-empty">Aucun paiement sur cette période.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ===== Impayés ===== -->
        <section class="fi-pane" data-pane="impayes" <?= $tab === 'impayes' ? '' : 'hidden' ?>>
            <div class="fi-tools"><input type="text" class="form-control fi-filter" data-for="tImp" placeholder="Rechercher un candidat…"></div>
            <div class="table-wrapper">
                <table class="table" id="tImp">
                    <thead><tr><th>Candidat</th><th>Permis</th><th>Prix</th><th>Payé</th><th>Progression</th><th>Reste</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($impayes as $c): ?>
                        <tr data-search="<?= $h(mb_strtolower($c['candidat'] . ' ' . $c['num'])) ?>">
                            <td><div class="fi-person"><?= $h($c['candidat']) ?></div><small class="fi-sub"><?= $h($c['num']) ?></small></td>
                            <td><span class="fi-cat"><?= $h($c['categorie']) ?></span></td>
                            <td><?= $mad($c['prix']) ?></td>
                            <td><?= $mad($c['paye']) ?></td>
                            <td style="min-width:130px"><div class="fi-bar fi-bar-sm"><i style="width: <?= (int)$c['pct'] ?>%"></i></div><small class="fi-sub"><?= (int)$c['pct'] ?> %</small></td>
                            <td class="fi-amount fi-warn"><?= $mad($c['reste']) ?></td>
                            <td><button type="button" class="btn btn-primary fi-btn-sm js-encaisser" data-contrat="<?= (int)$c['id'] ?>">Encaisser</button></td>
                        </tr>
                    <?php endforeach; ?>
                        <tr class="fi-none" <?= empty($impayes) ? '' : 'hidden' ?>><td colspan="7" class="fi-empty">🎉 Tous les contrats sont entièrement payés.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ===== Dépenses ===== -->
        <section class="fi-pane" data-pane="depenses" <?= $tab === 'depenses' ? '' : 'hidden' ?>>
            <div class="fi-tools">
                <input type="text" class="form-control fi-filter" data-for="tDep" placeholder="Rechercher (description, référence…)">
                <select class="form-control fi-filter-sel" data-for="tDep" data-attr="type"><option value="">Tous les types</option><?php foreach ($types as $t => $ic): ?><option><?= $h($t) ?></option><?php endforeach; ?></select>
            </div>
            <div class="table-wrapper">
                <table class="table" id="tDep">
                    <thead><tr><th>Date</th><th>Type</th><th>Description</th><th>Montant</th><th>Mode</th><th>Saisi par</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($depenses as $d): ?>
                        <tr data-type="<?= $h($d['type']) ?>" data-search="<?= $h(mb_strtolower($d['description'] . ' ' . $d['reference'] . ' ' . $d['type'] . ' ' . $d['dateFr'])) ?>">
                            <td><?= $h($d['dateFr']) ?></td>
                            <td><span class="fi-badge st-type"><?= $d['icon'] ?> <?= $h($d['type']) ?></span></td>
                            <td><?= $d['description'] !== '' ? $h($d['description']) : '<span class="fi-sub">—</span>' ?><?= $d['reference'] !== '' ? '<br><small class="fi-sub">Réf. ' . $h($d['reference']) . '</small>' : '' ?></td>
                            <td class="fi-amount">− <?= $mad($d['montant']) ?></td>
                            <td><?= $modeIcon[$d['mode']] ?? '' ?> <?= $h($d['mode']) ?></td>
                            <td class="fi-sub"><?= $d['par'] !== '' ? $h($d['par']) : '—' ?></td>
                            <td><div class="fi-actions">
                                <button type="button" class="btn btn-secondary fi-btn-sm js-edit-depense"
                                    data-id="<?= (int)$d['id'] ?>" data-type="<?= $h($d['type']) ?>" data-description="<?= $h($d['description']) ?>"
                                    data-montant="<?= $h($d['montant']) ?>" data-date="<?= $h($d['date']) ?>" data-mode="<?= $h($d['mode']) ?>" data-reference="<?= $h($d['reference']) ?>">Modifier</button>
                                <?php if ($canDelete): ?>
                                <form action="<?= $base ?>/depense/delete" method="POST" data-confirm="Supprimer cette dépense de <?= $h($mad($d['montant'])) ?> ?">
                                    <input type="hidden" name="id_depense" value="<?= (int)$d['id'] ?>">
                                    <button class="btn btn-danger fi-btn-sm" type="submit">Supprimer</button>
                                </form>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                        <tr class="fi-none" <?= empty($depenses) ? '' : 'hidden' ?>><td colspan="7" class="fi-empty">Aucune dépense sur cette période.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- ================= Fenêtre : encaisser un paiement ================= -->
        <dialog id="dlgPaiement" class="fi-dialog">
            <form action="<?= $base ?>/paiement/store" method="POST" id="fPay">
                <div class="fi-dlg-head"><h2>Encaisser un paiement</h2><button type="button" class="fi-x-btn" data-close aria-label="Fermer">✕</button></div>
                <div class="fi-dlg-body">
                    <div class="form-group">
                        <label class="form-label" for="pContrat">Contrat (candidats avec un reste à payer)</label>
                        <select name="id_contrat" id="pContrat" class="form-control" required>
                            <option value="">— Choisir un candidat —</option>
                            <?php foreach ($contratsOptions as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" data-reste="<?= $h($c['reste']) ?>">
                                    <?= $h($c['candidat'] . ' — ' . $c['categorie'] . ' — ' . $c['num'] . ' (reste ' . $mad($c['reste']) . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="fi-help" id="pInfo">Seuls les contrats qui ne sont pas entièrement payés apparaissent.</div>
                    </div>
                    <div class="fi-row2">
                        <div class="form-group">
                            <label class="form-label" for="pMontant">Montant (MAD)</label>
                            <div class="fi-inline"><input type="text" inputmode="decimal" name="montant" id="pMontant" class="form-control" placeholder="0" required>
                                <button type="button" class="btn btn-secondary fi-btn-sm" id="pSolder">Solder</button></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="pDate">Date du paiement</label>
                            <input type="date" name="date_paiement" id="pDate" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="fi-row2">
                        <div class="form-group">
                            <label class="form-label" for="pMode">Mode de paiement</label>
                            <select name="mode_paiement" id="pMode" class="form-control"><?php foreach ($modes as $m): ?><option><?= $h($m) ?></option><?php endforeach; ?></select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="pRef">Référence <small>(optionnel)</small></label>
                            <input type="text" name="reference" id="pRef" class="form-control" maxlength="100" placeholder="N° de chèque, de virement…">
                        </div>
                    </div>
                    <div class="fi-error" id="pError"></div>
                </div>
                <div class="fi-dlg-foot"><button type="button" class="btn btn-secondary" data-close>Annuler</button><button type="submit" class="btn btn-primary">Enregistrer le paiement</button></div>
            </form>
        </dialog>

        <!-- ================= Fenêtre : dépense (ajout / modification) ================= -->
        <dialog id="dlgDepense" class="fi-dialog">
            <form action="<?= $base ?>/depense/store" method="POST" id="fDep" data-store="<?= $base ?>/depense/store" data-update="<?= $base ?>/depense/update">
                <input type="hidden" name="id_depense" id="dId" value="">
                <div class="fi-dlg-head"><h2 id="dTitle">Ajouter une dépense</h2><button type="button" class="fi-x-btn" data-close aria-label="Fermer">✕</button></div>
                <div class="fi-dlg-body">
                    <div class="fi-row2">
                        <div class="form-group">
                            <label class="form-label" for="dType">Type de dépense</label>
                            <select name="type" id="dType" class="form-control" required>
                                <?php foreach ($types as $t => $ic): ?><option value="<?= $h($t) ?>"><?= $ic ?> <?= $h($t) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="dMontant">Montant (MAD)</label>
                            <input type="text" inputmode="decimal" name="montant" id="dMontant" class="form-control" placeholder="0" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="dDesc">Description <small id="dDescHint">(optionnel)</small></label>
                        <input type="text" name="description" id="dDesc" class="form-control" maxlength="255" placeholder="Ex. Plein de la Dacia (véhicule 12), facture juin…">
                    </div>
                    <div class="fi-row3">
                        <div class="form-group">
                            <label class="form-label" for="dDate">Date</label>
                            <input type="date" name="date_depense" id="dDate" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="dMode">Mode</label>
                            <select name="mode_paiement" id="dMode" class="form-control"><?php foreach ($modes as $m): ?><option><?= $h($m) ?></option><?php endforeach; ?></select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="dRef">Référence</label>
                            <input type="text" name="reference" id="dRef" class="form-control" maxlength="100" placeholder="N° facture…">
                        </div>
                    </div>
                    <div class="fi-error" id="dError"></div>
                </div>
                <div class="fi-dlg-foot"><button type="button" class="btn btn-secondary" data-close>Annuler</button><button type="submit" class="btn btn-primary" id="dSubmit">Enregistrer la dépense</button></div>
            </form>
        </dialog>
<?php endif; ?>
    </main>

    <script>window.FINANCE = <?= json_encode(['flash' => $flash, 'tab' => $tab ?? 'paiements', 'isCandidat' => $isCandidat], $jsonFlags) ?>;</script>
    <script src="<?= BASE_URL ?>/js/finances.js"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>