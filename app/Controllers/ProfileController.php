<?php
require_once __DIR__ . '/../Models/profil.php';

/**
 * Mon profil — consulter / modifier mes informations, ma photo et mon mot de passe
 * (tous les rôles ; chaque utilisateur ne voit et ne modifie que son propre compte)
 */
class ProfileController {

    const TOUS  = [1, 2, 3, 4];
    const ROLES = [1 => 'Directeur', 2 => 'Secrétaire', 3 => 'Moniteur', 4 => 'Candidat'];

    /** URL de la page profil telle qu'enregistrée dans ton routeur (sans BASE_URL) */
    const ROUTE = '/profile';

    const PHOTO_MAX    = 2 * 1024 * 1024;               // 2 Mo
    const PHOTO_TYPES  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    const PASSWORD_MIN = 8;

    /** true pendant le développement : affiche le détail technique des erreurs SQL */
    const DEBUG = true;

    /** Dossier physique des photos : public/uploads (le même que Candidats / Personnel) */
    private static function uploadDir(): string {
        return rtrim(defined('PROFILE_UPLOAD_DIR') ? PROFILE_UPLOAD_DIR : __DIR__ . '/../../public/uploads', '/') . '/';
    }

      // Afficher mon profil
    public function index() {
        authorize(self::TOUS);

        $db = (new Database())->getConnection();
        $model = new Profil($db);
        $user = $model->getById($this->userId());
        if (!$user) { session_destroy(); redirect('/login'); return; }

        $role     = (int)$user['id_role'];
        $roleName = self::ROLES[$role] ?? 'Utilisateur';
        $activite = $model->activite((int)$user['id_user'], $role);

        // Valeurs ressaisies après une erreur de validation
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
        $form = [
            'nom'            => $old['nom']            ?? $user['nom'],
            'prenom'         => $old['prenom']         ?? $user['prenom'],
            'email'          => $old['email']          ?? $user['email'],
            'telephone'      => $old['telephone']      ?? $user['telephone'],
            'adresse'        => $old['adresse']        ?? ($user['adresse'] ?? ''),
            'date_naissance' => $old['date_naissance'] ?? $user['date_naissance'],
        ];
        $photoUrl = $this->photoUrl($user['photo'] ?? null);

        header('Cache-Control: no-store, no-cache, must-revalidate');
        $pageTitle = "Mon profil";
        require_once __DIR__ . '/../Views/profile/index.php';
    }

     //  Enregistrer mes informations
    public function update() {
        authorize(self::TOUS);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::ROUTE); return; }

        $id = $this->userId();
        $db = (new Database())->getConnection();
        $model = new Profil($db);
        $user = $model->getById($id);
        if (!$user) return $this->back('Compte introuvable.');

        $in = [
            'nom'            => trim($_POST['nom'] ?? ''),
            'prenom'         => trim($_POST['prenom'] ?? ''),
            'email'          => mb_strtolower(trim($_POST['email'] ?? '')),
            'telephone'      => trim($_POST['telephone'] ?? ''),
            'adresse'        => trim($_POST['adresse'] ?? ''),
            'date_naissance' => $_POST['date_naissance'] ?? '',
        ];
        if ($err = $this->validate($in)) return $this->back($err, true);
        if ($model->emailExists($in['email'], $id)) return $this->back('Cette adresse e-mail est déjà utilisée par un autre compte.', true);

        // Photo : nouvelle image, suppression, ou inchangée
        $ancienne = $user['photo'] ?? null;
        $in['photo'] = $ancienne;
        $nouvelle = null;
        if (!empty($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$nouvelle, $err] = $this->saveUpload($_FILES['photo'], (string)$user['cin']);
            if ($err) return $this->back($err, true);
            $in['photo'] = $nouvelle;
        } elseif (!empty($_POST['remove_photo'])) {
            $in['photo'] = null;
        }

        try {
            $ok = $model->update($id, $in);
        } catch (Throwable $e) {
            if ($nouvelle) @unlink(self::uploadDir() . $nouvelle);
            error_log('Profil update: ' . $e->getMessage());
            return $this->back(self::DEBUG ? 'Erreur lors de l\'enregistrement : ' . $e->getMessage() : 'Erreur lors de l\'enregistrement.', true);
        }
        if (!$ok) {
            if ($nouvelle) @unlink(self::uploadDir() . $nouvelle);
            return $this->back("Les modifications n'ont pas pu être enregistrées.", true);
        }

        if ($ancienne && $ancienne !== $in['photo']) $this->deletePhotoFile($ancienne);

        $_SESSION['user_nom'] = $in['nom'] . ' ' . $in['prenom'];   
        $this->flash('success', 'Profil mis à jour.');
        redirect(self::ROUTE);
    }

       Changer mon mot de passe
    public function password() {
        authorize(self::TOUS);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::ROUTE); return; }

        $id = $this->userId();
        $actuel  = $_POST['current_password'] ?? '';
        $nouveau = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $db = (new Database())->getConnection();
        $model = new Profil($db);
        $hash = $model->getPasswordHash($id);
        if ($hash === null) return $this->back('Compte introuvable.');

        $valide = password_get_info($hash)['algo'] ? password_verify($actuel, $hash) : hash_equals($hash, $actuel);

        if (!$valide)                              return $this->back('Le mot de passe actuel est incorrect.');
        if (mb_strlen($nouveau) < self::PASSWORD_MIN) return $this->back('Le nouveau mot de passe doit contenir au moins ' . self::PASSWORD_MIN . ' caractères.');
        if ($nouveau !== $confirm)                 return $this->back('La confirmation ne correspond pas au nouveau mot de passe.');
        if ($nouveau === $actuel)                  return $this->back("Le nouveau mot de passe doit être différent de l'actuel.");

        try {
            $ok = $model->updatePassword($id, password_hash($nouveau, PASSWORD_DEFAULT));
        } catch (Throwable $e) {
            error_log('Profil password: ' . $e->getMessage());
            return $this->back(self::DEBUG ? 'Erreur : ' . $e->getMessage() : 'Erreur lors du changement de mot de passe.');
        }
        $ok ? $this->flash('success', 'Mot de passe modifié avec succès.')
            : $this->flash('danger', 'Le mot de passe n\'a pas pu être modifié.');
        redirect(self::ROUTE);
    }


    private function userId(): int {
        return (int)($_SESSION['user_id'] ?? 0);
    }

    private function flash(string $type, string $message): void {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    /** Retour à la page profil avec un message d'erreur (et, si besoin, les valeurs saisies) */
    private function back(string $message, bool $keepInput = false) {
        if ($keepInput) $_SESSION['old'] = $_POST;
        $this->flash('danger', $message);
        redirect(self::ROUTE);
        return;
    }

    private function validate(array $in): ?string {
        if ($in['nom'] === '' || $in['prenom'] === '')            return 'Le nom et le prénom sont obligatoires.';
        if (mb_strlen($in['nom']) > 50 || mb_strlen($in['prenom']) > 50) return 'Le nom et le prénom ne doivent pas dépasser 50 caractères.';
        if (!filter_var($in['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($in['email']) > 100) return 'Adresse e-mail invalide.';
        if (!preg_match('/^[0-9+() .-]{8,15}$/', $in['telephone'])) return 'Numéro de téléphone invalide (8 à 15 caractères : chiffres, +, espaces).';
        if (mb_strlen($in['adresse']) > 255)                      return "L'adresse est trop longue (255 caractères maximum).";
        $d = DateTime::createFromFormat('Y-m-d', $in['date_naissance']);
        if (!$d || $d->format('Y-m-d') !== $in['date_naissance'])  return 'Date de naissance invalide.';
        if ($in['date_naissance'] > date('Y-m-d'))                 return 'La date de naissance ne peut pas être dans le futur.';
        return null;
    }

    private function saveUpload(array $f, string $cin): array {
        if (($f['error'] ?? 0) !== UPLOAD_ERR_OK) {
            $msg = in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'La photo est trop volumineuse (2 Mo maximum).' : "Erreur lors de l'envoi de la photo.";
            return [null, $msg];
        }
        if ($f['size'] > self::PHOTO_MAX) return [null, 'La photo est trop volumineuse (2 Mo maximum).'];

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::PHOTO_TYPES[$mime]) || !@getimagesize($f['tmp_name'])) {
            return [null, 'Format de photo non accepté (JPG, PNG ou WebP).'];
        }

        $dir = self::uploadDir();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) return [null, "Le dossier d'envoi des photos est introuvable et n'a pas pu être créé."];

        $name = time() . '_' . (preg_replace('/[^A-Za-z0-9]/', '', $cin) ?: $this->userId()) . '.' . self::PHOTO_TYPES[$mime];
        if (!move_uploaded_file($f['tmp_name'], $dir . $name)) {
            return [null, "La photo n'a pas pu être enregistrée (droits d'écriture sur public/uploads ?)."];
        }
        return [$name, null];
    }

    private function deletePhotoFile(string $name): void {
        $file = self::uploadDir() . basename($name);   
        if (is_file($file)) @unlink($file);
    }

    private function photoUrl(?string $photo): ?string {
        if (!$photo || !is_file(self::uploadDir() . basename($photo))) return null;
        return BASE_URL . '/uploads/' . rawurlencode(basename($photo));
    }
}