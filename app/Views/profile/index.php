<?php
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../layouts/sidebar.php';
/* =========================================================
   Vue : Mon profil
   Variables fournies par ProfileController::index() :
     $user, $form, $roleName, $role, $activite, $photoUrl
   (aucune logique métier ici : affichage uniquement)
   ========================================================= */
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$initiales = mb_strtoupper(mb_substr($user['prenom'], 0, 1) . mb_substr($user['nom'], 0, 1));
$mois = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
$naissance = $user['date_naissance'] ? (function ($d) use ($mois) { $t = strtotime($d); return date('j', $t) . ' ' . $mois[(int)date('n', $t) - 1] . ' ' . date('Y', $t); })($user['date_naissance']) : '—';
$actif = ($user['etat'] ?? 'Actif') === 'Actif';
$post = BASE_URL . ProfileController::ROUTE;
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/profile.css">

    <main class="page-content pf-scope">
        <div class="card-header">
            <div>
                <h1 style="font-size: 22px;">Mon profil</h1>
                <p class="card-description">Consultez et modifiez vos informations personnelles, votre photo et votre mot de passe.</p>
            </div>
        </div>

        <div class="pf-grid">

            <!-- ===== Carte identité ===== -->
            <aside class="card pf-id">
                <div class="pf-avatar" id="pfAvatar">
                    <?php if ($photoUrl): ?>
                        <img src="<?= $h($photoUrl) ?>" alt="Photo de <?= $h($user['prenom'] . ' ' . $user['nom']) ?>">
                    <?php else: ?>
                        <span><?= $h($initiales) ?></span>
                    <?php endif; ?>
                </div>
                <h2 class="pf-name"><?= $h($user['prenom'] . ' ' . $user['nom']) ?></h2>
                <div class="pf-badges">
                    <span class="pf-badge pf-role"><?= $h($roleName) ?></span>
                    <span class="pf-badge <?= $actif ? 'pf-on' : 'pf-off' ?>"><?= $actif ? '● Actif' : '● Inactif' ?></span>
                </div>

                <dl class="pf-list">
                    <div><dt>E-mail</dt><dd><?= $h($user['email']) ?></dd></div>
                    <div><dt>Téléphone</dt><dd><?= $h($user['telephone']) ?></dd></div>
                    <div><dt>CIN</dt><dd><?= $h($user['cin']) ?></dd></div>
                    <div><dt>Date de naissance</dt><dd><?= $h($naissance) ?></dd></div>
                    <div><dt>Adresse</dt><dd><?= $user['adresse'] ? $h($user['adresse']) : '<span class="pf-dash">—</span>' ?></dd></div>
                </dl>

                <?php if (!empty($activite)): ?>
                    <div class="pf-stats">
                        <?php foreach ($activite as $label => $val): ?>
                            <div><b><?= (int)$val ?></b><small><?= $h($label) ?></small></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </aside>

            <div class="pf-col">
                <!-- ===== Informations personnelles ===== -->
                <section class="card pf-card">
                    <h2 class="card-title">Informations personnelles</h2>
                    <form action="<?= $post ?>/update" method="POST" enctype="multipart/form-data" id="pfForm" novalidate>
                        <div class="pf-photo-row">
                            <div class="pf-avatar pf-avatar-sm" id="pfPreview">
                                <?php if ($photoUrl): ?><img src="<?= $h($photoUrl) ?>" alt=""><?php else: ?><span><?= $h($initiales) ?></span><?php endif; ?>
                            </div>
                            <div>
                                <label class="btn btn-secondary pf-file">
                                    Changer la photo
                                    <input type="file" name="photo" id="pfPhoto" accept="image/jpeg,image/png,image/webp">
                                </label>
                                <?php if ($photoUrl): ?>
                                    <label class="pf-check"><input type="checkbox" name="remove_photo" id="pfRemove" value="1"> Supprimer ma photo</label>
                                <?php endif; ?>
                                <div class="pf-help">JPG, PNG ou WebP — 2 Mo maximum.</div>
                            </div>
                        </div>

                        <div class="pf-row2">
                            <div class="form-group">
                                <label class="form-label" for="fNom">Nom</label>
                                <input type="text" name="nom" id="fNom" class="form-control" maxlength="50" required value="<?= $h($form['nom']) ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="fPrenom">Prénom</label>
                                <input type="text" name="prenom" id="fPrenom" class="form-control" maxlength="50" required value="<?= $h($form['prenom']) ?>">
                            </div>
                        </div>
                        <div class="pf-row2">
                            <div class="form-group">
                                <label class="form-label" for="fEmail">E-mail</label>
                                <input type="email" name="email" id="fEmail" class="form-control" maxlength="100" required value="<?= $h($form['email']) ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="fTel">Téléphone</label>
                                <input type="tel" name="telephone" id="fTel" class="form-control" maxlength="15" required value="<?= $h($form['telephone']) ?>">
                            </div>
                        </div>
                        <div class="pf-row2">
                            <div class="form-group">
                                <label class="form-label" for="fNaiss">Date de naissance</label>
                                <input type="date" name="date_naissance" id="fNaiss" class="form-control" max="<?= date('Y-m-d') ?>" required value="<?= $h($form['date_naissance']) ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="fCin">CIN</label>
                                <input type="text" id="fCin" class="form-control" value="<?= $h($user['cin']) ?>" disabled>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="fAdresse">Adresse</label>
                            <input type="text" name="adresse" id="fAdresse" class="form-control" maxlength="255" value="<?= $h($form['adresse']) ?>">
                        </div>

                        <div class="pf-error" id="pfError"></div>
                        <div class="pf-actions"><button type="submit" class="btn btn-primary">Enregistrer les modifications</button></div>
                    </form>
                </section>

                <!-- ===== Mot de passe ===== -->
                <section class="card pf-card">
                    <h2 class="card-title">Mot de passe</h2>
                    <p class="card-description pf-sub">Au moins 8 caractères. Choisissez un mot de passe que vous n'utilisez nulle part ailleurs.</p>

                    <form action="<?= $post ?>/password" method="POST" id="pwForm" novalidate>
                        <div class="form-group">
                            <label class="form-label" for="pwCur">Mot de passe actuel</label>
                            <div class="pf-pw"><input type="password" name="current_password" id="pwCur" class="form-control" autocomplete="current-password" required>
                                <button type="button" class="pf-eye" data-eye="pwCur" aria-label="Afficher le mot de passe">👁</button></div>
                        </div>
                        <div class="pf-row2">
                            <div class="form-group">
                                <label class="form-label" for="pwNew">Nouveau mot de passe</label>
                                <div class="pf-pw"><input type="password" name="new_password" id="pwNew" class="form-control" autocomplete="new-password" minlength="8" required>
                                    <button type="button" class="pf-eye" data-eye="pwNew" aria-label="Afficher le mot de passe">👁</button></div>
                                <div class="pf-meter" aria-hidden="true"><i id="pwBar"></i></div>
                                <div class="pf-help" id="pwHint">8 caractères minimum.</div>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="pwConf">Confirmer</label>
                                <div class="pf-pw"><input type="password" name="confirm_password" id="pwConf" class="form-control" autocomplete="new-password" required>
                                    <button type="button" class="pf-eye" data-eye="pwConf" aria-label="Afficher le mot de passe">👁</button></div>
                                <div class="pf-help" id="pwMatch"></div>
                            </div>
                        </div>
                        <div class="pf-error" id="pwError"></div>
                        <div class="pf-actions"><button type="submit" class="btn btn-primary">Changer le mot de passe</button></div>
                    </form>
                </section>
            </div>
        </div>
    </main>

    <script>window.PROFILE = <?= json_encode(['flash' => $flash], $jsonFlags) ?>;</script>
    <script src="<?= BASE_URL ?>/js/profile.js"></script>
<?php require_once __DIR__ . '/../layouts/footer.php'; ?>