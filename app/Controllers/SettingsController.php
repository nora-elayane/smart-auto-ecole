<?php
require_once __DIR__ . '/../Models/parametres.php';

/**
 * Paramètres — réservé au Directeur
 *  - Informations de l'auto-école (nom, numéros officiels, coordonnées, logo)
 *  - Catégories de permis et tarifs de base
 */
class SettingsController {

    /** Seul le directeur accède à cette page */
    const ACCES = [1];

    /** URL de la page, telle qu'enregistrée dans ton routeur (sans BASE_URL) */
    const ROUTE = '/settings';

    const LOGO_MAX   = 2 * 1024 * 1024;
    const LOGO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** true pendant le développement : affiche le détail technique des erreurs SQL */
    const DEBUG = true;

    private static function uploadDir(): string {
        return rtrim(defined('SETTINGS_UPLOAD_DIR') ? SETTINGS_UPLOAD_DIR : __DIR__ . '/../../public/uploads', '/') . '/';
    }

    /* =====================================================
       Afficher les paramètres
       ===================================================== */
    public function index() {
        authorize(self::ACCES);

        $tab = $_GET['tab'] ?? 'ecole';
        if (!in_array($tab, ['ecole', 'categories'], true)) $tab = 'ecole';

        $db = (new Database())->getConnection();
        $model = new Parametres($db);

        $school = $model->getSchool();
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
        $fields = ['nom_ecole', 'num_autorisation', 'num_registre_national', 'num_patente', 'num_rc',
                   'adresse', 'ville', 'telephone', 'fax', 'email', 'representant_legal'];
        $form = [];
        foreach ($fields as $f) { $form[$f] = $old[$f] ?? ($school[$f] ?? ''); }

        $logoUrl    = $this->logoUrl($school['logo'] ?? null);
        $categories = $model->getCategories();
        $majLe      = !empty($school['updated_at']) ? date('d/m/Y à H:i', strtotime($school['updated_at'])) : null;

        header('Cache-Control: no-store, no-cache, must-revalidate');
        $pageTitle = "Paramètres";
        require_once __DIR__ . '/../Views/settings/index.php';
    }

    /* =====================================================
       Enregistrer les informations de l'auto-école
       ===================================================== */
    public function updateSchool() {
        authorize(self::ACCES);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::ROUTE); return; }

        $in = [];
        foreach (['nom_ecole', 'num_autorisation', 'num_registre_national', 'num_patente', 'num_rc',
                  'adresse', 'ville', 'telephone', 'fax', 'email', 'representant_legal'] as $f) {
            $in[$f] = trim($_POST[$f] ?? '');
        }
        $in['email'] = mb_strtolower($in['email']);
        if ($err = $this->validateSchool($in)) return $this->back($err, '?tab=ecole', true);

        $db = (new Database())->getConnection();
        $model = new Parametres($db);
        $ancien = $model->getSchool()['logo'] ?? null;
        $in['logo'] = $ancien;
        $nouveau = null;

        if (!empty($_FILES['logo']) && ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            [$nouveau, $err] = $this->saveLogo($_FILES['logo']);
            if ($err) return $this->back($err, '?tab=ecole', true);
            $in['logo'] = $nouveau;
        } elseif (!empty($_POST['remove_logo'])) {
            $in['logo'] = null;
        }

        try {
            $model->saveSchool($in);
        } catch (Throwable $e) {
            if ($nouveau) @unlink(self::uploadDir() . $nouveau);
            return $this->back($this->technical("Erreur lors de l'enregistrement", $e), '?tab=ecole', true);
        }
        if ($ancien && $ancien !== $in['logo']) $this->deleteFile($ancien);
        unset($_SESSION['school']);  

        $this->flash('success', "Informations de l'auto-école enregistrées.");
        redirect(self::ROUTE . '?tab=ecole');
    }

    /* =====================================================
       Catégories de permis
       ===================================================== */
    public function storeCategorie()  { $this->saveCategorie(false); }
    public function updateCategorie() { $this->saveCategorie(true); }

    private function saveCategorie(bool $edit) {
        authorize(self::ACCES);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::ROUTE . '?tab=categories'); return; }
        $to = '?tab=categories';

        $id   = (int)($_POST['id_categorie'] ?? 0);
        $code = mb_strtoupper(trim($_POST['code'] ?? ''));
        $desc = trim($_POST['description'] ?? '');
        $prix = $this->parsePrix($_POST['prix_base'] ?? '');

        if (!preg_match('/^[A-Z0-9+ ]{1,10}$/', $code)) return $this->back('Code invalide (1 à 10 caractères : lettres, chiffres, +).', $to);
        if ($prix === null)                              return $this->back('Prix de base invalide.', $to);
        if (mb_strlen($desc) > 255)                      return $this->back('La description est trop longue (255 caractères maximum).', $to);

        $db = (new Database())->getConnection();
        $model = new Parametres($db);
        if ($model->codeExists($code, $edit ? $id : 0)) return $this->back("La catégorie « $code » existe déjà.", $to);

        try {
            if ($edit) {
                if (!$model->getCategorie($id)) return $this->back('Catégorie introuvable.', $to);
                $model->updateCategorie($id, $code, $prix, $desc !== '' ? $desc : null);
                $this->flash('info', "Catégorie $code modifiée. Les contrats existants gardent leur prix.");
            } else {
                $model->createCategorie($code, $prix, $desc !== '' ? $desc : null);
                $this->flash('success', "Catégorie $code ajoutée.");
            }
        } catch (Throwable $e) {
            return $this->back($this->technical("Erreur lors de l'enregistrement de la catégorie", $e), $to);
        }
        redirect(self::ROUTE . $to);
    }

    public function deleteCategorie() {
        authorize(self::ACCES);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::ROUTE . '?tab=categories'); return; }
        $to = '?tab=categories';

        $db = (new Database())->getConnection();
        $model = new Parametres($db);
        $c = $model->getCategorie((int)($_POST['id_categorie'] ?? 0));
        if (!$c) return $this->back('Catégorie introuvable.', $to);
        if ((int)$c['nb_contrats'] > 0) {
            return $this->back("Suppression impossible : {$c['nb_contrats']} contrat(s) utilisent la catégorie {$c['code']}.", $to);
        }
        try {
            $model->deleteCategorie((int)$c['id_categorie']);
        } catch (Throwable $e) {
            return $this->back($this->technical('Suppression impossible', $e), $to);
        }
        $this->flash('danger', "Catégorie {$c['code']} supprimée.");
        redirect(self::ROUTE . $to);
    }

    /* =====================================================
       Méthodes privées
       ===================================================== */

    private function flash(string $type, string $message): void {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function back(string $message, string $query = '', bool $keepInput = false) {
        if ($keepInput) $_SESSION['old'] = $_POST;
        $this->flash('danger', $message);
        redirect(self::ROUTE . $query);
        return;
    }

    private function technical(string $base, Throwable $e): string {
        error_log('Settings: ' . $e->getMessage());
        return self::DEBUG ? "$base : " . $e->getMessage() : "$base.";
    }

    private function parsePrix($v): ?float {
        $v = str_replace([' ', "\u{00A0}", "\u{202F}"], '', trim((string)$v));
        $v = str_replace(',', '.', $v);
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $v)) return null;
        return round((float)$v, 2);
    }

    private function validateSchool(array $in): ?string {
        $max = ['nom_ecole' => 150, 'num_autorisation' => 50, 'num_registre_national' => 50, 'num_patente' => 50,
                'num_rc' => 50, 'adresse' => 255, 'ville' => 100, 'telephone' => 20, 'fax' => 20, 'email' => 100, 'representant_legal' => 150];
        if ($in['nom_ecole'] === '') return "Le nom de l'auto-école est obligatoire.";
        foreach ($max as $f => $n) {
            if (mb_strlen($in[$f]) > $n) return "Le champ « " . str_replace('_', ' ', $f) . " » est trop long ($n caractères maximum).";
        }
        if ($in['email'] !== '' && !filter_var($in['email'], FILTER_VALIDATE_EMAIL)) return 'Adresse e-mail invalide.';
        foreach (['telephone' => 'téléphone', 'fax' => 'fax'] as $f => $label) {
            if ($in[$f] !== '' && !preg_match('/^[0-9+() .-]{6,20}$/', $in[$f])) return "Numéro de $label invalide.";
        }
        return null;
    }

    /** Enregistre le logo envoyé : [nom du fichier, erreur] */
    private function saveLogo(array $f): array {
        if (($f['error'] ?? 0) !== UPLOAD_ERR_OK) {
            return [null, in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Le logo est trop volumineux (2 Mo maximum).' : "Erreur lors de l'envoi du logo."];
        }
        if ($f['size'] > self::LOGO_MAX) return [null, 'Le logo est trop volumineux (2 Mo maximum).'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::LOGO_TYPES[$mime]) || !@getimagesize($f['tmp_name'])) {
            return [null, 'Format de logo non accepté (JPG, PNG ou WebP).'];
        }
        $dir = self::uploadDir();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) return [null, "Le dossier public/uploads est introuvable."];
        $name = 'logo_' . time() . '.' . self::LOGO_TYPES[$mime];
        if (!move_uploaded_file($f['tmp_name'], $dir . $name)) {
            return [null, "Le logo n'a pas pu être enregistré (droits d'écriture sur public/uploads ?)."];
        }
        return [$name, null];
    }

    private function deleteFile(string $name): void {
        $file = self::uploadDir() . basename($name);
        if (is_file($file)) @unlink($file);
    }

    private function logoUrl(?string $logo): ?string {
        if (!$logo || !is_file(self::uploadDir() . basename($logo))) return null;
        return BASE_URL . '/uploads/' . rawurlencode(basename($logo));
    }
}