<?php
require_once __DIR__ . '/../Models/examen.php';

/**
 * UC11 - Planifier un examen     (Directeur, Secrétaire)
 * UC12 - Consulter les examens   (Directeur, Secrétaire, Moniteur, Candidat)
 */
class ExamenController {

    const ROLE_DIRECTEUR  = 1;
    const ROLE_SECRETAIRE = 2;
    const ROLE_MONITEUR   = 3;
    const ROLE_CANDIDAT   = 4;

    const GESTION = [1, 2];
    const TOUS    = [1, 2, 3, 4];
    const TYPES   = ['Code', 'Conduite'];

    /** URLs telles qu'enregistrées dans TON routeur (sans BASE_URL) : ROUTE = create/store/edit/update/delete/resultat, LISTE = liste */
    const ROUTE = '/examens';
    const LISTE = '/exams';

    /** Statut du contrat quand le candidat a réussi le code ET la conduite */
    const CONTRAT_TERMINE = 'Terminé';

    /** Règle métier : il faut avoir réussi le code avant de passer la conduite */
    const CODE_AVANT_CONDUITE = true;

    /** true pendant le développement : affiche le détail technique des erreurs SQL */
    const DEBUG = true;

    private const MOIS = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    /* =====================================================
       UC12 - Consulter les examens (selon le rôle)
       ===================================================== */
    public function index() {
        authorize(self::TOUS);

        $user = $this->currentUser();
        $role = $user['role'];
        $canManage  = in_array($role, self::GESTION, true);
        $isCandidat = ($role === self::ROLE_CANDIDAT);
        $isMoniteur = ($role === self::ROLE_MONITEUR);

        $db = (new Database())->getConnection();
        $model = new Examen($db);

        if ($canManage)      $rows = $model->getAll();
        elseif ($isMoniteur) $rows = $model->getByMoniteur($user['id']);
        else                 $rows = $model->getByUser($user['id']);

        $examens = array_map(fn($r) => $this->normalize($r), $rows);

        // À venir d'abord (le plus proche en premier), puis l'historique (le plus récent en premier)
        usort($examens, function ($a, $b) {
            $ga = $a['statut'] === 'venir' ? 0 : 1;
            $gb = $b['statut'] === 'venir' ? 0 : 1;
            if ($ga !== $gb) return $ga <=> $gb;
            return $ga === 0 ? strcmp($a['date'], $b['date']) : strcmp($b['date'], $a['date']);
        });

        $nb = fn($s) => count(array_filter($examens, fn($e) => $e['statut'] === $s));
        $reussis = $nb('reussi'); $echecs = $nb('echec');
        $stats = [
            'venir'   => $nb('venir'),
            'saisir'  => $nb('saisir'),
            'reussis' => $reussis,
            'echecs'  => $echecs,
            'taux'    => ($reussis + $echecs) > 0 ? (int)round($reussis / ($reussis + $echecs) * 100) : null,
        ];

        // Parcours du candidat : où il en est (code / conduite)
        $parcours = $isCandidat ? $this->parcours($db, $user['id']) : [];

        header('Cache-Control: no-store, no-cache, must-revalidate');
        $pageTitle = "Gestion des Examens";
        require_once __DIR__ . '/../Views/Examen/index.php';
    }

    /* =====================================================
       UC11 - Formulaire "Programmer un examen"
       ===================================================== */
    public function create() {
        authorize(self::GESTION);

        $db = (new Database())->getConnection();
        $model = new Examen($db);
        $isEdit = false;
        $candidats  = $model->getContratsEnCours();
        $restes = [];
        foreach ($candidats as $c) { $restes[(int)$c['id_contrat']] = max(0, round((float)$c['prix_final'] - (float)$c['total_paye'], 2)); }
        $situations = $model->situations();
        $categories = array_values(array_unique(array_filter(array_column($candidats, 'categorie'))));
        sort($categories);

        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
        $old = [
            'type'       => $old['type'] ?? 'Code',
            'date'       => $old['date'] ?? ($_GET['date'] ?? ''),
            'id_contrat' => (int)($old['id_contrat'] ?? ($_GET['contrat'] ?? 0)),
        ];

        $pageTitle = "Programmer un examen";
        require_once __DIR__ . '/../Views/Examen/form.php';
    }

    /* =====================================================
       UC11 - Reprogrammer (tant qu'aucun résultat n'est saisi)
       ===================================================== */
    public function edit() {
        authorize(self::GESTION);

        $db = (new Database())->getConnection();
        $examen = (new Examen($db))->getById((int)($_GET['id'] ?? 0));
        if (!$examen) return $this->fail('Examen introuvable.');
        if ($examen['resultat']) {
            return $this->fail('Un examen dont le résultat est saisi ne peut plus être modifié.', 'warning');
        }

        $isEdit = true;
        $examen = $this->normalize($examen);
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
        $old = ['date' => $old['date'] ?? $examen['date']];

        $pageTitle = "Reprogrammer l'examen #" . $examen['id'];
        require_once __DIR__ . '/../Views/examens/form.php';
    }

    public function update() {
        authorize(self::GESTION);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::LISTE); return; }

        $id   = (int)($_POST['id_examen'] ?? 0);
        $date = $_POST['date'] ?? '';

        $db = (new Database())->getConnection();
        $model = new Examen($db);
        $examen = $model->getById($id);
        if (!$examen) return $this->fail('Examen introuvable.');
        if ($examen['resultat']) return $this->fail('Un examen dont le résultat est saisi ne peut plus être modifié.', 'warning');

        if ($err = $this->checkDate($date)) return $this->failForm($err, self::ROUTE . '/edit?id=' . $id);

        try {
            $ok = $model->updateDate($id, $date);
        } catch (Throwable $e) {
            return $this->failForm($this->technical('Erreur lors de la modification', $e), self::ROUTE . '/edit?id=' . $id);
        }
        // rowCount = 0 si la date est inchangée : ce n'est pas une erreur
        $this->flash('info', 'Examen reprogrammé.');
        redirect(self::LISTE);
    }

    /* =====================================================
       UC11 - Enregistrer l'examen
       ===================================================== */
    public function store() {
        authorize(self::GESTION);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::ROUTE . '/create'); return; }

        $type       = $_POST['type'] ?? '';
        $date       = $_POST['date'] ?? '';
        $id_contrat = (int)($_POST['id_contrat'] ?? 0);

        if (!in_array($type, self::TYPES, true))   return $this->failForm("Type d'examen invalide.", self::ROUTE . '/create');
        if ($err = $this->checkDate($date))        return $this->failForm($err, self::ROUTE . '/create');
        if (!$id_contrat)                          return $this->failForm('Veuillez choisir un candidat.', self::ROUTE . '/create');

        $db = (new Database())->getConnection();
        $model = new Examen($db);

        $valides = array_map('intval', array_column($model->getContratsEnCours(), 'id_contrat'));
        if (!in_array($id_contrat, $valides, true)) {
            return $this->failForm('Ce contrat est introuvable ou n\'est plus en cours.', self::ROUTE . '/create');
        }
        if ($err = $this->checkEligibilite($model, $id_contrat, $type)) {
            return $this->failForm($err, self::ROUTE . '/create');
        }

        $sit = $model->situation($id_contrat, $type);
        try {
            $id = $model->create([
                'type' => $type, 'date' => $date, 'id_contrat' => $id_contrat,
                'numero_tentative' => $sit['nb'] + 1,
            ]);
            if (!$id) throw new Exception("L'examen n'a pas pu être enregistré.");
        } catch (Throwable $e) {
            return $this->failForm($this->technical('Erreur lors de la programmation', $e), self::ROUTE . '/create');
        }

        $this->flash('success', 'Examen programmé (tentative n°' . ($sit['nb'] + 1) . ').');
        redirect(self::LISTE);
    }

    public function delete() {
        authorize(self::GESTION);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::LISTE); return; }

        $id = (int)($_POST['id_examen'] ?? 0);
        $db = (new Database())->getConnection();
        $ok = $id ? (new Examen($db))->delete($id) : false;
        $ok ? $this->flash('danger', 'Examen supprimé.')
            : $this->flash('warning', 'Suppression impossible : examen introuvable ou résultat déjà saisi.');
        redirect(self::LISTE);
    }

    /* =====================================================
       Saisie du résultat (Directeur, Secrétaire)
       ===================================================== */
    public function resultat() {
        authorize(self::GESTION);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::LISTE); return; }

        $id  = (int)($_POST['id_examen'] ?? 0);
        $res = $_POST['resultat'] ?? '';
        if (!in_array($res, ['Réussi', 'Échec'], true)) return $this->fail('Résultat invalide.');

        $db = (new Database())->getConnection();
        $model = new Examen($db);
        $examen = $model->getById($id);
        if (!$examen) return $this->fail('Examen introuvable.');
        if ($examen['date'] > date('Y-m-d')) {
            return $this->fail("Cet examen n'a pas encore eu lieu : le résultat ne peut pas être saisi.", 'warning');
        }

        try {
            $contrat = $model->setResultat($id, $res, (int)$examen['id_contrat']);
        } catch (Throwable $e) {
            return $this->fail($this->technical("Erreur lors de l'enregistrement du résultat", $e));
        }
        $msg = "Résultat enregistré : $res.";
        if ($contrat === 'Terminé')      $msg .= ' Code et conduite réussis : le contrat est maintenant terminé.';
        elseif ($contrat === 'En cours') $msg .= ' Le contrat repasse « En cours ».';
        $this->flash($res === 'Réussi' ? 'success' : 'info', $msg);
        redirect(self::LISTE);
    }

    /* =====================================================
       Méthodes privées
       ===================================================== */

    private function currentUser(): array {
        return [
            'id'   => (int)($_SESSION['user_id'] ?? 0),
            'role' => (int)($_SESSION['user_role'] ?? 0),
        ];
    }

    private function flash(string $type, string $message): void {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function fail(string $message, string $type = 'danger') {
        $this->flash($type, $message);
        redirect(self::LISTE);
        return;
    }

    /** Erreur de saisie : retour au formulaire en gardant ce qui a été saisi */
    private function failForm(string $message, string $path) {
        $_SESSION['old'] = $_POST;
        $this->flash('danger', $message);
        redirect($path);
        return;
    }

    private function technical(string $base, Throwable $e): string {
        error_log('Examen: ' . $e->getMessage());
        return self::DEBUG ? "$base : " . $e->getMessage() : "$base.";
    }

    private function checkDate(string $date): ?string {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) return 'Date invalide.';
        if ($date < date('Y-m-d'))                 return "La date de l'examen ne peut pas être dans le passé.";
        return null;
    }

    /** Règles métier de programmation : retourne un message d'erreur ou null */
    private function checkEligibilite(Examen $model, int $id_contrat, string $type): ?string {
        $sit = $model->situation($id_contrat, $type);
        if ($sit['reussi']) {
            return "Ce candidat a déjà réussi l'examen de " . mb_strtolower($type) . '.';
        }
        if ($sit['pending']) {
            return "Un examen de " . mb_strtolower($type) . " est déjà programmé le " . $this->dateFr($sit['pending']) . " pour ce candidat.";
        }
        if ($type === 'Conduite' && self::CODE_AVANT_CONDUITE) {
            $code = $model->situation($id_contrat, 'Code');
            if (!$code['reussi']) return "Le candidat doit d'abord réussir l'examen de code.";
        }
        $reste = $model->resteAPayer($id_contrat);
        if ($reste > 0) {
            return "Le contrat n'est pas entièrement payé : il reste " . number_format($reste, 2, ',', ' ') . " MAD à régler avant de programmer un examen.";
        }
        return null;
    }

    /** Statut d'affichage : venir | saisir | reussi | echec */
    private function normalize(array $r): array {
        $today = date('Y-m-d');
        if ($r['resultat'] === 'Réussi')      $statut = 'reussi';
        elseif ($r['resultat'] === 'Échec')   $statut = 'echec';
        elseif ($r['date'] > $today)          $statut = 'venir';
        else                                  $statut = 'saisir';

        return [
            'id'          => (int)$r['id_examen'],
            'type'        => $r['type'],
            'date'        => $r['date'],
            'dateFr'      => $this->dateFr($r['date']),
            'resultat'    => $r['resultat'],
            'statut'      => $statut,
            'tentative'   => (int)$r['numero_tentative'],
            'id_contrat'  => (int)$r['id_contrat'],
            'candidat'    => trim(($r['nom'] ?? '') . ' ' . ($r['prenom'] ?? '')),
            'telephone'   => $r['telephone'] ?? '',
            'num'         => $r['num_enregistrement'] ?? '',
            'categorie'   => $r['categorie'] ?? '—',
        ];
    }

    private function dateFr(string $ymd): string {
        $t = strtotime($ymd);
        return $t ? date('d', $t) . ' ' . self::MOIS[(int)date('n', $t)] . ' ' . date('Y', $t) : $ymd;
    }

    /** Pour un candidat : par contrat en cours, état du code et de la conduite */
    private function parcours($db, int $id_user): array {
        $model = new Examen($db);
        $stmt = $db->prepare("SELECT c.id_contrat, c.num_enregistrement, cat.code AS categorie
                              FROM contrat c LEFT JOIN categorie cat ON cat.id_categorie = c.id_categorie
                              WHERE c.id_user = :u AND c.statut = 'En cours'");
        $stmt->execute([':u' => $id_user]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
            $steps = [];
            foreach (self::TYPES as $t) {
                $s = $model->situation((int)$c['id_contrat'], $t);
                $steps[$t] = $s['reussi'] ? ['ok', 'Réussi']
                           : ($s['pending'] ? ['todo', 'Programmé le ' . $this->dateFr($s['pending'])]
                           : ($s['nb'] > 0 ? ['ko', $s['nb'] . ' échec' . ($s['nb'] > 1 ? 's' : '')] : ['none', 'À programmer']));
            }
            $out[] = ['categorie' => $c['categorie'] ?? '—', 'num' => $c['num_enregistrement'], 'steps' => $steps];
        }
        return $out;
    }
}