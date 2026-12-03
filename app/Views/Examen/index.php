<?php
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/sidebar.php';
/* =========================================================
   Vue : Examens (UC12)
   Variables fournies par ExamenController::index() :
     $examens, $stats, $parcours, $canManage, $isCandidat, $isMoniteur
   (aucune logique métier ici : affichage uniquement)
   ========================================================= */
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
$today = date('Y-m-d');

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$description = $canManage
    ? 'Programmation des examens de Code et de Conduite, et saisie des résultats.'
    : ($isCandidat ? 'Vos examens programmés et vos résultats.'
                   : 'Examens et résultats des candidats que vous encadrez.');

$statutLabel = ['venir' => 'Programmé', 'saisir' => 'Résultat à saisir', 'reussi' => 'Réussi', 'echec' => 'Échec'];
$statutIcon  = ['venir' => '🗓', 'saisir' => '⏳', 'reussi' => '✓', 'echec' => '✗'];
?>
<link rel="stylesheet" href="/smart-auto-ecole/public/css/Examens.css">

    <main class="page-content ex-scope">
        <div class="card-header">
            <div>
                <h1 style="font-size: 22px;">Gestion des Examens</h1>
                <p class="card-description"><?= $h($description) ?></p>
            </div>
            <?php if ($canManage): ?>
                <a href="<?= BASE_URL . ExamenController::ROUTE ?>/create" class="btn btn-primary">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    Programmer un examen
                </a>
            <?php endif; ?>
        </div>

        <!-- Statistiques -->
        <div class="dashboard-grid ex-stat-gap">
            <div class="dashboard-card">
                <div class="dashboard-card-header"><div class="dashboard-card-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div></div>
                <div class="dashboard-card-value"><?= (int)$stats['venir'] ?></div>
                <div class="dashboard-card-label">Examens à venir</div>
            </div>
            <div class="dashboard-card">
                <div class="dashboard-card-header"><div class="dashboard-card-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div></div>
                <div class="dashboard-card-value"><?= (int)$stats['saisir'] ?></div>
                <div class="dashboard-card-label">Résultats en attente</div>
            </div>
            <div class="dashboard-card">
                <div class="dashboard-card-header"><div class="dashboard-card-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div></div>
                <div class="dashboard-card-value"><?= (int)$stats['reussis'] ?></div>
                <div class="dashboard-card-label">Examens réussis</div>
            </div>
            <div class="dashboard-card">
                <div class="dashboard-card-header"><div class="dashboard-card-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>
                </div></div>
                <div class="dashboard-card-value"><?= $stats['taux'] === null ? '—' : (int)$stats['taux'] . ' %' ?></div>
                <div class="dashboard-card-label">Taux de réussite</div>
            </div>
        </div>

        <?php if ($isCandidat && !empty($parcours)): ?>
            <!-- Parcours du candidat -->
            <?php foreach ($parcours as $p): ?>
                <section class="card ex-parcours">
                    <div class="ex-parcours-head">
                        <strong>Mon parcours</strong>
                        <span class="ex-cat"><?= $h($p['categorie']) ?></span>
                        <small><?= $h($p['num']) ?></small>
                    </div>
                    <div class="ex-steps">
                        <?php foreach ($p['steps'] as $type => [$state, $label]): ?>
                            <div class="ex-step is-<?= $h($state) ?>">
                                <span class="ex-step-dot"><?= $state === 'ok' ? '✓' : ($state === 'ko' ? '✗' : ($state === 'todo' ? '🗓' : '•')) ?></span>
                                <div><b>Examen de <?= $h(mb_strtolower($type)) ?></b><small><?= $h($label) ?></small></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Filtres -->
        <div class="ex-tools">
            <select id="fType" class="form-control" aria-label="Type d'examen">
                <option value="">Tous les types</option>
                <option value="Code">Code</option>
                <option value="Conduite">Conduite</option>
            </select>
            <select id="fStatut" class="form-control" aria-label="Statut">
                <option value="">Tous les statuts</option>
                <?php foreach ($statutLabel as $k => $l): ?><option value="<?= $k ?>"><?= $h($l) ?></option><?php endforeach; ?>
            </select>
            <?php if (!$isCandidat): ?>
                <input type="text" id="fSearch" class="form-control" placeholder="Rechercher (candidat, n° d'enregistrement…)">
            <?php endif; ?>
        </div>

        <div class="table-wrapper">
            <table class="table" id="exTable">
                <thead>
                    <tr>
                        <th># ID</th>
                        <?php if (!$isCandidat): ?><th>Candidat</th><?php endif; ?>
                        <th>Permis</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Tentative</th>
                        <th>Résultat</th>
                        <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($examens as $e): ?>
                    <tr data-type="<?= $h($e['type']) ?>" data-statut="<?= $h($e['statut']) ?>"
                        data-search="<?= $h(mb_strtolower($e['candidat'] . ' ' . $e['num'] . ' ' . $e['categorie'] . ' ' . $e['dateFr'])) ?>">
                        <td>#<?= (int)$e['id'] ?></td>
                        <?php if (!$isCandidat): ?>
                            <td>
                                <div class="ex-person"><?= $h($e['candidat']) ?></div>
                                <small class="ex-sub"><?= $h($e['num']) ?></small>
                            </td>
                        <?php endif; ?>
                        <td><span class="ex-cat"><?= $h($e['categorie']) ?></span></td>
                        <td><span class="ex-badge <?= $e['type'] === 'Code' ? 'code' : 'conduite' ?>"><?= $e['type'] === 'Code' ? '📘' : '🚗' ?> <?= $h($e['type']) ?></span></td>
                        <td><?= $h($e['dateFr']) ?></td>
                        <td><span class="ex-try">n°<?= (int)$e['tentative'] ?></span></td>
                        <td><span class="ex-badge st-<?= $h($e['statut']) ?>"><?= $statutIcon[$e['statut']] ?> <?= $h($statutLabel[$e['statut']]) ?></span></td>
                        <?php if ($canManage): ?>
                            <td>
                                <div class="ex-actions">
                                    <?php if ($e['statut'] === 'saisir'): ?>
                                        <form action="<?= BASE_URL . ExamenController::ROUTE ?>/resultat" method="POST"
                                              data-confirm="Enregistrer « Réussi » pour <?= $h($e['candidat']) ?> ?">
                                            <input type="hidden" name="id_examen" value="<?= (int)$e['id'] ?>">
                                            <input type="hidden" name="resultat" value="Réussi">
                                            <button type="submit" class="btn btn-secondary ex-btn-sm ex-ok">✓ Réussi</button>
                                        </form>
                                        <form action="<?= BASE_URL . ExamenController::ROUTE ?>/resultat" method="POST"
                                              data-confirm="Enregistrer « Échec » pour <?= $h($e['candidat']) ?> ?">
                                            <input type="hidden" name="id_examen" value="<?= (int)$e['id'] ?>">
                                            <input type="hidden" name="resultat" value="Échec">
                                            <button type="submit" class="btn btn-secondary ex-btn-sm ex-ko">✗ Échec</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($e['statut'] === 'venir' || $e['statut'] === 'saisir'): ?>
                                        <a href="<?= BASE_URL . ExamenController::ROUTE ?>/edit?id=<?= (int)$e['id'] ?>" class="btn btn-secondary ex-btn-sm">Reprogrammer</a>
                                        <form action="<?= BASE_URL . ExamenController::ROUTE ?>/delete" method="POST"
                                              data-confirm="Supprimer cet examen ?">
                                            <input type="hidden" name="id_examen" value="<?= (int)$e['id'] ?>">
                                            <button type="submit" class="btn btn-danger ex-btn-sm">Supprimer</button>
                                        </form>
                                    <?php elseif ($e['statut'] === 'echec' || $e['statut'] === 'reussi'): ?>
                                        <form action="<?= BASE_URL . ExamenController::ROUTE ?>/resultat" method="POST"
                                              data-confirm="Corriger le résultat en « <?= $e['statut'] === 'reussi' ? 'Échec' : 'Réussi' ?> » ?">
                                            <input type="hidden" name="id_examen" value="<?= (int)$e['id'] ?>">
                                            <input type="hidden" name="resultat" value="<?= $e['statut'] === 'reussi' ? 'Échec' : 'Réussi' ?>">
                                            <button type="submit" class="btn btn-secondary ex-btn-sm">Corriger</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                    <tr id="exEmpty" style="<?= empty($examens) ? '' : 'display:none' ?>">
                        <td colspan="<?= $canManage ? 8 : ($isCandidat ? 6 : 7) ?>" class="ex-empty">
                            <?= empty($examens) ? 'Aucun examen programmé pour le moment.' : 'Aucun examen ne correspond à votre recherche.' ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </main>

    <script>window.EXAMENS = <?= json_encode(['flash' => $flash], $jsonFlags) ?>;</script>
    <script src="<?= BASE_URL ?>/js/examens.js"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>