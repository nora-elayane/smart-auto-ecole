<?php
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/sidebar.php';
/* =========================================================
   Vue : Paramètres (Directeur)
   Fournie par SettingsController::index() :
     $tab, $form, $school, $logoUrl, $categories, $majLe
   (aucune logique métier ici : affichage uniquement)
   ========================================================= */
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
$base = BASE_URL . SettingsController::ROUTE;
$mad = fn($v) => number_format((float)$v, fmod((float)$v, 1) == 0 ? 0 : 2, ',', ' ') . ' MAD';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$initiales = mb_strtoupper(mb_substr($form['nom_ecole'] ?: 'AE', 0, 2));
$f = fn($k) => $h($form[$k] ?? '');
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/settings.css">

    <main class="page-content st-scope">
        <div class="card-header">
            <div>
                <h1 style="font-size: 22px;">Paramètres</h1>
            </div>
        </div>

        <div class="st-tabs" role="tablist">
            <button type="button" role="tab" data-tab="ecole" class="<?= $tab === 'ecole' ? 'on' : '' ?>">🏫 Auto-école</button>
            <button type="button" role="tab" data-tab="categories" class="<?= $tab === 'categories' ? 'on' : '' ?>">🪪 Catégories &amp; tarifs <span><?= count($categories) ?></span></button>
        </div>

        <!-- ================= Auto-école ================= -->
        <section class="st-pane" data-pane="ecole" <?= $tab === 'ecole' ? '' : 'hidden' ?>>
            <form action="<?= $base ?>/school" method="POST" enctype="multipart/form-data" id="schoolForm" novalidate>
                <div class="st-grid">
                    <aside class="card st-logo-card">
                        <div class="st-logo" id="stLogo">
                            <?php if ($logoUrl): ?><img src="<?= $h($logoUrl) ?>" alt="Logo"><?php else: ?><span><?= $h($initiales) ?></span><?php endif; ?>
                        </div>
                        <strong class="st-school-name"><?= $h($form['nom_ecole'] ?: "Nom de l'auto-école") ?></strong>
                        <label class="btn btn-secondary st-file">Changer le logo
                            <input type="file" name="logo" id="stLogoFile" accept="image/jpeg,image/png,image/webp">
                        </label>
                        <?php if ($logoUrl): ?><label class="st-check"><input type="checkbox" name="remove_logo" id="stRemoveLogo" value="1"> Supprimer le logo</label><?php endif; ?>
                        <div class="st-help">JPG, PNG ou WebP — 2 Mo maximum.<br>Le logo figure sur les reçus de paiement.</div>
                        <?php if ($majLe): ?><div class="st-help st-maj">Dernière mise à jour : <?= $h($majLe) ?></div><?php endif; ?>
                    </aside>

                    <div class="st-col">
                        <section class="card st-card">
                            <h2 class="card-title">Identité</h2>
                            <p class="card-description st-sub">Ces informations apparaissent sur les documents officiels.</p>
                            <div class="form-group">
                                <label class="form-label" for="sNom">Nom de l'auto-école <span class="st-req">*</span></label>
                                <input type="text" name="nom_ecole" id="sNom" class="form-control" maxlength="150" required value="<?= $f('nom_ecole') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="sRep">Représentant légal</label>
                                <input type="text" name="representant_legal" id="sRep" class="form-control" maxlength="150" value="<?= $f('representant_legal') ?>">
                            </div>
                            <div class="st-row2">
                                <div class="form-group"><label class="form-label" for="sAut">N° d'autorisation</label><input type="text" name="num_autorisation" id="sAut" class="form-control" maxlength="50" value="<?= $f('num_autorisation') ?>"></div>
                                <div class="form-group"><label class="form-label" for="sReg">N° registre national</label><input type="text" name="num_registre_national" id="sReg" class="form-control" maxlength="50" value="<?= $f('num_registre_national') ?>"></div>
                            </div>
                            <div class="st-row2">
                                <div class="form-group"><label class="form-label" for="sPat">N° de patente</label><input type="text" name="num_patente" id="sPat" class="form-control" maxlength="50" value="<?= $f('num_patente') ?>"></div>
                                <div class="form-group"><label class="form-label" for="sRc">N° RC</label><input type="text" name="num_rc" id="sRc" class="form-control" maxlength="50" value="<?= $f('num_rc') ?>"></div>
                            </div>
                        </section>

                        <section class="card st-card">
                            <h2 class="card-title">Coordonnées</h2>
                            <div class="form-group"><label class="form-label" for="sAdr">Adresse</label><input type="text" name="adresse" id="sAdr" class="form-control" maxlength="255" value="<?= $f('adresse') ?>"></div>
                            <div class="st-row2">
                                <div class="form-group"><label class="form-label" for="sVille">Ville</label><input type="text" name="ville" id="sVille" class="form-control" maxlength="100" value="<?= $f('ville') ?>"></div>
                                <div class="form-group"><label class="form-label" for="sMail">E-mail</label><input type="email" name="email" id="sMail" class="form-control" maxlength="100" value="<?= $f('email') ?>"></div>
                            </div>
                            <div class="st-row2">
                                <div class="form-group"><label class="form-label" for="sTel">Téléphone</label><input type="tel" name="telephone" id="sTel" class="form-control" maxlength="20" value="<?= $f('telephone') ?>"></div>
                                <div class="form-group"><label class="form-label" for="sFax">Fax</label><input type="tel" name="fax" id="sFax" class="form-control" maxlength="20" value="<?= $f('fax') ?>"></div>
                            </div>
                            <div class="st-error" id="schoolError"></div>
                            <div class="st-actions"><button type="submit" class="btn btn-primary">Enregistrer les informations</button></div>
                        </section>
                    </div>
                </div>
            </form>
        </section>

        <!-- ================= Catégories & tarifs ================= -->
        <section class="st-pane" data-pane="categories" <?= $tab === 'categories' ? '' : 'hidden' ?>>
            <div class="st-toolbar">
                <p class="card-description" style="margin:0;">Le <b>prix de base</b> est le tarif proposé lors de la création d'un contrat. Le modifier n'affecte pas les contrats existants.</p>
                <button type="button" class="btn btn-primary" id="btnCat">+ Nouvelle catégorie</button>
            </div>
            <div class="table-wrapper">
                <table class="table">
                    <thead><tr><th>Code</th><th>Description</th><th>Prix de base</th><th>Contrats</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><span class="st-code"><?= $h($c['code']) ?></span></td>
                            <td><?= $c['description'] ? $h($c['description']) : '<span class="st-sub">—</span>' ?></td>
                            <td class="st-amount"><?= $mad($c['prix_base']) ?></td>
                            <td><?= (int)$c['nb_contrats'] ?></td>
                            <td><div class="st-actions-row">
                                <button type="button" class="btn btn-secondary st-btn-sm js-edit-cat"
                                    data-id="<?= (int)$c['id_categorie'] ?>" data-code="<?= $h($c['code']) ?>" data-prix="<?= $h($c['prix_base']) ?>" data-description="<?= $h($c['description']) ?>">Modifier</button>
                                <form action="<?= $base ?>/categorie/delete" method="POST" data-confirm="Supprimer la catégorie <?= $h($c['code']) ?> ?">
                                    <input type="hidden" name="id_categorie" value="<?= (int)$c['id_categorie'] ?>">
                                    <button type="submit" class="btn btn-danger st-btn-sm" <?= (int)$c['nb_contrats'] > 0 ? 'disabled title="Utilisée par des contrats"' : '' ?>>Supprimer</button>
                                </form>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($categories)): ?><tr><td colspan="5" class="st-empty">Aucune catégorie. Ajoutez-en une pour pouvoir créer des contrats.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>

            <dialog id="dlgCat" class="st-dialog">
                <form action="<?= $base ?>/categorie/store" method="POST" id="catForm" data-store="<?= $base ?>/categorie/store" data-update="<?= $base ?>/categorie/update">
                    <input type="hidden" name="id_categorie" id="cId" value="">
                    <div class="st-dlg-head"><h2 id="cTitle">Nouvelle catégorie</h2><button type="button" class="st-x" data-close aria-label="Fermer">✕</button></div>
                    <div class="st-dlg-body">
                        <div class="st-row2">
                            <div class="form-group"><label class="form-label" for="cCode">Code</label><input type="text" name="code" id="cCode" class="form-control" maxlength="10" placeholder="B" required style="text-transform:uppercase"></div>
                            <div class="form-group"><label class="form-label" for="cPrix">Prix de base (MAD)</label><input type="text" inputmode="decimal" name="prix_base" id="cPrix" class="form-control" placeholder="0" required></div>
                        </div>
                        <div class="form-group"><label class="form-label" for="cDesc">Description</label><input type="text" name="description" id="cDesc" class="form-control" maxlength="255" placeholder="Ex. Véhicules légers (voiture)"></div>
                        <div class="st-error" id="catError"></div>
                    </div>
                    <div class="st-dlg-foot"><button type="button" class="btn btn-secondary" data-close>Annuler</button><button type="submit" class="btn btn-primary" id="cSubmit">Enregistrer</button></div>
                </form>
            </dialog>
        </section>
    </main>

    <script>window.SETTINGS = <?= json_encode(['flash' => $flash, 'tab' => $tab], $jsonFlags) ?>;</script>
    <script src="<?= BASE_URL ?>/js/settings.js"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>