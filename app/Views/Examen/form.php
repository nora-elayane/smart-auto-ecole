<?php
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/sidebar.php';
/* =========================================================
   Vue : Programmer / Reprogrammer un examen (UC11)
   Variables fournies par ExamenController::create() / edit() :
     $isEdit, $old, et :
       create → $candidats, $situations, $categories
       edit   → $examen
   ========================================================= */
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<link rel="stylesheet" href="/smart-auto-ecole/public/css/Examens.css">

    <main class="page-content ex-scope">
        <div class="card-header">
            <div>
                <h1 style="font-size: 22px;"><?= $isEdit ? "Reprogrammer l'examen #" . (int)$examen['id'] : 'Programmer un examen' ?></h1>
                <p class="card-description"><?= $isEdit
                    ? "Choisissez la nouvelle date de l'examen."
                    : "Choisissez le type d'examen, la date et le candidat." ?></p>
            </div>
            <a href="<?= BASE_URL . ExamenController::LISTE ?>" class="btn btn-secondary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                Retour aux examens
            </a>
        </div>

        <form action="<?= BASE_URL . ExamenController::ROUTE ?>/<?= $isEdit ? 'update' : 'store' ?>" method="POST" id="exForm">
            <?php if ($isEdit): ?><input type="hidden" name="id_examen" value="<?= (int)$examen['id'] ?>"><?php endif; ?>

            <div class="ex-form-grid <?= $isEdit ? 'single' : '' ?>">

            <?php if ($isEdit): ?>
                <section class="card ex-form-card">
                    <h2 class="card-title" style="margin-bottom:18px;">Examen</h2>
                    <div class="ex-info">
                        <div><small>Candidat</small><b><?= $h($examen['candidat']) ?></b></div>
                        <div><small>Permis</small><b><?= $h($examen['categorie']) ?> · <?= $h($examen['num']) ?></b></div>
                        <div><small>Type</small><b><?= $h($examen['type']) ?></b></div>
                        <div><small>Tentative</small><b>n°<?= (int)$examen['tentative'] ?></b></div>
                    </div>
                    <div class="form-group" style="margin-top:18px;">
                        <label class="form-label" for="fDate">Date de l'examen</label>
                        <input type="date" name="date" id="fDate" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= $h($old['date']) ?>" required>
                    </div>
                </section>

            <?php else: ?>
                <!-- ===== Informations de l'examen ===== -->
                <section class="card ex-form-card">
                    <h2 class="card-title" style="margin-bottom:18px;">Informations de l'examen</h2>

                    <div class="form-group">
                        <label class="form-label">Type d'examen</label>
                        <div class="ex-type">
                            <input type="radio" name="type" id="ty-code" value="Code" <?= $old['type'] !== 'Conduite' ? 'checked' : '' ?>>
                            <label for="ty-code" class="l-code">📘 Code</label>
                            <input type="radio" name="type" id="ty-conduite" value="Conduite" <?= $old['type'] === 'Conduite' ? 'checked' : '' ?>>
                            <label for="ty-conduite" class="l-conduite">🚗 Conduite</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="fDate">Date de l'examen</label>
                        <input type="date" name="date" id="fDate" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= $h($old['date']) ?>" required>
                    </div>

                    <div class="ex-note" id="exSummary">Sélectionnez un candidat pour voir sa tentative.</div>
                </section>

                <!-- ===== Candidat ===== -->
                <section class="card ex-form-card">
                    <h2 class="card-title" style="margin-bottom:4px;">Candidat</h2>
                    <p class="card-description" style="margin-bottom:14px;">Contrats en cours, avec la catégorie de permis. Les candidats qui ne peuvent pas passer cet examen (contrat non soldé, code non réussi…) sont grisés avec la raison.</p>

                    <div class="ex-row2">
                        <select id="catFilter" class="form-control" aria-label="Catégorie de permis">
                            <option value="">Toutes les catégories de permis</option>
                            <?php foreach ($categories as $c): ?><option value="<?= $h($c) ?>"><?= $h($c) ?></option><?php endforeach; ?>
                        </select>
                        <input type="text" id="pickSearch" class="form-control" placeholder="Rechercher (nom, n° d'enregistrement)…">
                    </div>

                    <div class="ex-pick" id="pickList">
                        <?php if (empty($candidats)): ?><div class="ex-pick-empty">Aucun candidat avec un contrat en cours.</div><?php endif; ?>
                        <?php foreach ($candidats as $c): ?>
                            <label data-id="<?= (int)$c['id_contrat'] ?>" data-cat="<?= $h($c['categorie']) ?>"
                                   data-search="<?= $h(mb_strtolower($c['nom'] . ' ' . $c['prenom'] . ' ' . $c['num_enregistrement'])) ?>">
                                <input type="radio" name="id_contrat" value="<?= (int)$c['id_contrat'] ?>" <?= (int)$old['id_contrat'] === (int)$c['id_contrat'] ? 'checked' : '' ?>>
                                <span class="ex-pick-main">
                                    <span><?= $h($c['nom'] . ' ' . $c['prenom']) ?></span>
                                    <em class="ex-why"></em>
                                </span>
                                <span class="ex-cat"><?= $h($c['categorie']) ?></span>
                                <small><?= $h($c['num_enregistrement']) ?></small>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            </div>

            <div class="ex-error" id="exError"></div>

            <div class="ex-form-actions">
                <a href="<?= BASE_URL . ExamenController::LISTE ?>" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer la nouvelle date' : "Programmer l'examen" ?></button>
            </div>
        </form>
    </main>

    <script>window.EXAMEN_FORM = <?= json_encode([
        'flash'      => $flash,
        'isEdit'     => $isEdit,
        'codeFirst'  => ExamenController::CODE_AVANT_CONDUITE,
        'situations' => $isEdit ? new stdClass : $situations,
        'restes'     => $isEdit ? new stdClass : $restes,
    ], $jsonFlags) ?>;</script>
    <script src="<?= BASE_URL ?>/js/examensForm.js"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>