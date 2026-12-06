<?php
require_once __DIR__ . '/../Models/finance.php';

/**
 * Paiements & Finances
 *  - Paiements des candidats : encaissement, impayés, reçu
 *  - Dépenses de l'auto-école : ajout / modification / suppression
 *  - Bilan : encaissé - dépenses
 * Candidat : consultation de ses propres paiements et reçus uniquement.
 */
class FinanceController {

    const ROLE_DIRECTEUR  = 1;
    const ROLE_SECRETAIRE = 2;
    const ROLE_CANDIDAT   = 4;

    /** Qui peut consulter la page (le moniteur n'y a pas accès) */
    const ACCES        = [1, 2, 4];
    /** Qui peut encaisser un paiement / saisir et modifier une dépense */
    const GESTION      = [1, 2];
    /** Qui peut supprimer un paiement ou une dépense */
    const SUPPRESSION  = [1];

    /** URL de la page, telle qu'enregistrée dans TON routeur (sans BASE_URL) */
    const ROUTE = '/finances';

    /** true pendant le développement : affiche le détail technique des erreurs SQL */
    const DEBUG = true;

    private const MOIS  = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    private const MOISL = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    /* =====================================================
       Page Paiements & Finances
       ===================================================== */
    public function index() {
        authorize(self::ACCES);

        $user = $this->currentUser();
        $isCandidat = ($user['role'] === self::ROLE_CANDIDAT);
        $canManage  = in_array($user['role'], self::GESTION, true);
        $canDelete  = in_array($user['role'], self::SUPPRESSION, true);

        $db = (new Database())->getConnection();
        $model = new Finance($db);

        $tab = $_GET['tab'] ?? 'paiements';
        if (!in_array($tab, ['paiements', 'impayes', 'depenses'], true)) $tab = 'paiements';

        header('Cache-Control: no-store, no-cache, must-revalidate');
        $types = Finance::TYPES_DEPENSE;
        $modes = Finance::MODES;

        /* ----- Vue candidat : mes paiements ----- */
        if ($isCandidat) {
            $contrats = array_map(fn($c) => $this->contratView($c), $model->getContratsSoldes(false, $user['id']));
            $paiements = array_map(fn($p) => $this->paiementView($p), $model->getPaiementsByUser($user['id']));
            $totaux = [
                'prix'  => array_sum(array_column($contrats, 'prix')),
                'paye'  => array_sum(array_column($contrats, 'paye')),
                'reste' => array_sum(array_column($contrats, 'reste')),
            ];
            $pageTitle = "Mes paiements";
            require_once __DIR__ . '/../Views/finances/index.php';
            return;
        }

        /* ----- Vue gestion ----- */
        $periode = $_GET['periode'] ?? 'mois';
        [$from, $to, $periodeLabel] = $this->periode($periode);
        if (!in_array($periode, ['mois', 'mois_prec', 'annee', 'tout'], true)) $periode = 'mois';

        $paiements = array_map(fn($p) => $this->paiementView($p), $model->getPaiements($from, $to));
        $depenses  = array_map(fn($d) => $this->depenseView($d), $model->getDepenses($from, $to));
        $impayes   = array_map(fn($c) => $this->contratView($c), $model->getContratsSoldes(true));

        $encaisse = $model->sumPaiements($from, $to);
        $sorties  = $model->sumDepenses($from, $to);
        $stats = [
            'encaisse' => $encaisse,
            'depenses' => $sorties,
            'net'      => $encaisse - $sorties,
            'reste'    => array_sum(array_column($impayes, 'reste')),
            'nbImpayes'=> count($impayes),
        ];

        $parType = $model->depensesParType($from, $to);
        $serie   = $this->serieView($model->serieMensuelle(6));

        // Contrats sélectionnables pour un encaissement = ceux qui ont un reste à payer
        $contratsOptions = $impayes;

        $pageTitle = "Paiements & Finances";
        require_once __DIR__ . '/../Views/finances/index.php';
    }

    /* =====================================================
       Encaisser un paiement
       ===================================================== */
    public function storePaiement() {
        authorize(self::GESTION);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::ROUTE); return; }

        $id_contrat = (int)($_POST['id_contrat'] ?? 0);
        $montant    = $this->parseMontant($_POST['montant'] ?? '');
        $date       = $_POST['date_paiement'] ?? '';
        $mode       = $_POST['mode_paiement'] ?? '';
        $ref        = trim($_POST['reference'] ?? '');
        $to         = '?tab=paiements';

        if (!$id_contrat)                          return $this->fail('Veuillez choisir un contrat.', $to);
        if ($montant === null || $montant <= 0)    return $this->fail('Montant invalide.', $to);
        if ($err = $this->checkDate($date))        return $this->fail($err, $to);
        if (!in_array($mode, Finance::MODES, true)) return $this->fail('Mode de paiement invalide.', $to);
        if (mb_strlen($ref) > 100)                 return $this->fail('La référence est trop longue (100 caractères maximum).', $to);

        $db = (new Database())->getConnection();
        $model = new Finance($db);

        $c = $model->contratSolde($id_contrat);
        if (!$c)                         return $this->fail('Contrat introuvable.', $to);
        if ($c['statut'] === 'Annulé')   return $this->fail('Ce contrat est annulé : aucun paiement ne peut être enregistré.', $to);
        $reste = round((float)$c['prix_final'] - (float)$c['paye'], 2);
        if ($reste <= 0)                 return $this->fail('Ce contrat est déjà entièrement payé.', $to);
        if ($montant - $reste > 0.001)   return $this->fail('Le montant dépasse le reste à payer (' . $this->mad($reste) . ').', $to);
        if ($ref !== '' && $model->referenceExists($ref)) return $this->fail('Cette référence existe déjà pour un autre paiement.', $to);

        try {
            $id = $model->createPaiement(['montant' => $montant, 'date' => $date, 'mode' => $mode, 'reference' => $ref, 'id_contrat' => $id_contrat]);
        } catch (Throwable $e) {
            return $this->fail($this->technical("Erreur lors de l'enregistrement du paiement", $e), $to);
        }

        $solde = round($reste - $montant, 2) <= 0;
        $this->flash('success', 'Paiement de ' . $this->mad($montant) . ' enregistré' . ($solde ? ' — contrat entièrement payé.' : '.'));
        $_SESSION['recu_id'] = $id;   // permet de proposer le reçu juste après
        redirect(self::ROUTE . $to);
    }

    public function deletePaiement() {
        authorize(self::SUPPRESSION);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::ROUTE); return; }

        $db = (new Database())->getConnection();
        try {
            $ok = (new Finance($db))->deletePaiement((int)($_POST['id_paiement'] ?? 0));
        } catch (Throwable $e) {
            return $this->fail($this->technical('Suppression impossible', $e), '?tab=paiements');
        }
        $ok ? $this->flash('danger', 'Paiement supprimé.') : $this->flash('warning', 'Paiement introuvable.');
        redirect(self::ROUTE . '?tab=paiements');
    }

    /* =====================================================
       Dépenses
       ===================================================== */
    public function storeDepense()  { $this->saveDepense(false); }
    public function updateDepense() { $this->saveDepense(true); }

    private function saveDepense(bool $edit) {
        authorize(self::GESTION);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::ROUTE . '?tab=depenses'); return; }
        $to = '?tab=depenses';

        $d = [
            'type'        => $_POST['type'] ?? '',
            'description' => trim($_POST['description'] ?? ''),
            'montant'     => $this->parseMontant($_POST['montant'] ?? ''),
            'date'        => $_POST['date_depense'] ?? '',
            'mode'        => $_POST['mode_paiement'] ?? '',
            'reference'   => trim($_POST['reference'] ?? ''),
        ];
        if (!array_key_exists($d['type'], Finance::TYPES_DEPENSE)) return $this->fail('Type de dépense invalide.', $to);
        if ($d['montant'] === null || $d['montant'] <= 0)           return $this->fail('Montant invalide.', $to);
        if ($err = $this->checkDate($d['date']))                    return $this->fail($err, $to);
        if (!in_array($d['mode'], Finance::MODES, true))            return $this->fail('Mode de paiement invalide.', $to);
        if (mb_strlen($d['description']) > 255)                     return $this->fail('La description est trop longue (255 caractères maximum).', $to);
        if (mb_strlen($d['reference']) > 100)                       return $this->fail('La référence est trop longue (100 caractères maximum).', $to);
        if ($d['type'] === 'Autre' && $d['description'] === '')     return $this->fail('Précisez la nature de la dépense dans la description.', $to);

        $db = (new Database())->getConnection();
        $model = new Finance($db);
        try {
            if ($edit) {
                $id = (int)($_POST['id_depense'] ?? 0);
                if (!$model->getDepense($id)) return $this->fail('Dépense introuvable.', $to);
                $model->updateDepense($id, $d);
                $this->flash('info', 'Dépense modifiée.');
            } else {
                $model->createDepense($d, $this->currentUser()['id']);
                $this->flash('success', 'Dépense de ' . $this->mad($d['montant']) . ' enregistrée.');
            }
        } catch (Throwable $e) {
            return $this->fail($this->technical("Erreur lors de l'enregistrement de la dépense", $e), $to);
        }
        redirect(self::ROUTE . $to);
    }

    public function deleteDepense() {
        authorize(self::SUPPRESSION);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect(self::ROUTE . '?tab=depenses'); return; }

        $db = (new Database())->getConnection();
        try {
            $ok = (new Finance($db))->deleteDepense((int)($_POST['id_depense'] ?? 0));
        } catch (Throwable $e) {
            return $this->fail($this->technical('Suppression impossible', $e), '?tab=depenses');
        }
        $ok ? $this->flash('danger', 'Dépense supprimée.') : $this->flash('warning', 'Dépense introuvable.');
        redirect(self::ROUTE . '?tab=depenses');
    }

    /* =====================================================
       Reçu imprimable
       ===================================================== */
    public function recu() {
        authorize(self::ACCES);
        $user = $this->currentUser();

        $db = (new Database())->getConnection();
        $model = new Finance($db);
        $p = $model->getPaiement((int)($_GET['id'] ?? 0));
        if (!$p) return $this->fail('Paiement introuvable.');
        // Un candidat ne peut voir que ses propres reçus
        if ($user['role'] === self::ROLE_CANDIDAT && (int)$p['id_user'] !== $user['id']) {
            http_response_code(403); exit('Accès refusé.');
        }

        $cumul = $model->cumulJusqua((int)$p['id_contrat'], (int)$p['id_paiement']);
        $recu = [
            'numero'   => 'REC-' . str_pad((string)$p['id_paiement'], 5, '0', STR_PAD_LEFT),
            'candidat' => trim($p['nom'] . ' ' . $p['prenom']),
            'contrat'  => $p['num_enregistrement'] ?: ('#' . $p['id_contrat']),
            'permis'   => $p['categorie'] ?? '—',
            'montant'  => (float)$p['montant'],
            'date'     => $this->dateLongue($p['date_paiement']),
            'mode'     => $p['mode_paiement'],
            'reference'=> $p['reference'],
            'prix'     => (float)$p['prix_final'],
            'cumul'    => $cumul,
            'reste'    => max(0, round((float)$p['prix_final'] - $cumul, 2)),
        ];
        $mad = fn($v) => $this->mad($v);

        // En-tête du reçu : informations saisies dans Paramètres (si renseignées)
        $ecole = [];
        try {
            $ecole = $db->query("SELECT nom_ecole, adresse, ville, telephone, email, logo FROM school_info WHERE id = 1")->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) { /* table absente : reçu sans en-tête personnalisé */ }
        $logoUrl = (!empty($ecole['logo']) && is_file(__DIR__ . '/../../public/uploads/' . basename($ecole['logo'])))
            ? BASE_URL . '/uploads/' . rawurlencode(basename($ecole['logo'])) : null;
        require __DIR__ . '/../Views/finances/recu.php';
    }

    /* =====================================================
       Méthodes privées
       ===================================================== */

    private function currentUser(): array {
        return ['id' => (int)($_SESSION['user_id'] ?? 0), 'role' => (int)($_SESSION['user_role'] ?? 0)];
    }

    private function flash(string $type, string $message): void {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function fail(string $message, string $query = '') {
        $this->flash('danger', $message);
        redirect(self::ROUTE . $query);
        return;
    }

    private function technical(string $base, Throwable $e): string {
        error_log('Finance: ' . $e->getMessage());
        return self::DEBUG ? "$base : " . $e->getMessage() : "$base.";
    }

    /** "1 250,50" / "1250.5" -> float, ou null si invalide */
    private function parseMontant($v): ?float {
        $v = str_replace([' ', "\u{00A0}", "\u{202F}"], '', trim((string)$v));
        $v = str_replace(',', '.', $v);
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $v)) return null;
        return round((float)$v, 2);
    }

    private function checkDate(string $date): ?string {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) return 'Date invalide.';
        if ($date > date('Y-m-d'))                 return 'La date ne peut pas être dans le futur.';
        return null;
    }

    public function mad(float $v): string {
        return number_format($v, fmod($v, 1) == 0 ? 0 : 2, ',', ' ') . ' MAD';
    }

    private function dateFr(string $ymd): string {
        $t = strtotime($ymd);
        return $t ? date('d', $t) . ' ' . self::MOIS[(int)date('n', $t)] . ' ' . date('Y', $t) : $ymd;
    }

    private function dateLongue(string $ymd): string {
        $t = strtotime($ymd);
        return $t ? date('j', $t) . ' ' . self::MOISL[(int)date('n', $t)] . ' ' . date('Y', $t) : $ymd;
    }

    /** [du, au, libellé] selon le filtre de période */
    private function periode(string $p): array {
        switch ($p) {
            case 'mois_prec':
                $t = strtotime('first day of last month');
                return [date('Y-m-01', $t), date('Y-m-t', $t), self::MOISL[(int)date('n', $t)] . ' ' . date('Y', $t)];
            case 'annee':
                return [date('Y-01-01'), date('Y-12-31'), 'Année ' . date('Y')];
            case 'tout':
                return [null, null, 'Toute la période'];
            default:
                return [date('Y-m-01'), date('Y-m-t'), self::MOISL[(int)date('n')] . ' ' . date('Y')];
        }
    }

    private function paiementView(array $p): array {
        return [
            'id' => (int)$p['id_paiement'], 'montant' => (float)$p['montant'],
            'date' => $p['date_paiement'], 'dateFr' => $this->dateFr($p['date_paiement']),
            'mode' => $p['mode_paiement'], 'reference' => $p['reference'] ?? '',
            'candidat' => trim($p['nom'] . ' ' . $p['prenom']),
            'contrat' => $p['num_enregistrement'] ?: ('#' . $p['id_contrat']),
            'categorie' => $p['categorie'] ?? '—',
        ];
    }

    private function depenseView(array $d): array {
        return [
            'id' => (int)$d['id_depense'], 'type' => $d['type'], 'icon' => Finance::TYPES_DEPENSE[$d['type']] ?? '•',
            'description' => $d['description'] ?? '', 'montant' => (float)$d['montant'],
            'date' => $d['date_depense'], 'dateFr' => $this->dateFr($d['date_depense']),
            'mode' => $d['mode_paiement'], 'reference' => $d['reference'] ?? '',
            'par' => trim(($d['saisi_nom'] ?? '') . ' ' . ($d['saisi_prenom'] ?? '')),
        ];
    }

    private function contratView(array $c): array {
        $prix = (float)$c['prix_final']; $paye = (float)$c['paye'];
        return [
            'id' => (int)$c['id_contrat'], 'num' => $c['num_enregistrement'] ?: ('#' . $c['id_contrat']),
            'candidat' => trim($c['nom'] . ' ' . $c['prenom']), 'categorie' => $c['categorie'] ?? '—',
            'statut' => $c['statut'], 'prix' => $prix, 'paye' => $paye,
            'reste' => max(0, round($prix - $paye, 2)),
            'pct' => $prix > 0 ? (int)min(100, round($paye / $prix * 100)) : 100,
        ];
    }

    /** Prépare le graphique : barres en % d'une échelle "ronde", libellés de mois */
    private function serieView(array $serie): array {
        $max = 0;
        foreach ($serie as $s) $max = max($max, $s['paiements'], $s['depenses']);
        $pas = 1;
        if ($max > 0) {
            $mag = pow(10, floor(log10($max)));
            foreach ([1, 2, 2.5, 5, 10] as $m) { if ($max <= $m * $mag) { $pas = $m * $mag; break; } }
            $axe = $pas;
        } else $axe = 1000;
        foreach ($serie as &$s) {
            $s['label'] = self::MOIS[(int)substr($s['key'], 5, 2)];
            $s['courant'] = ($s['key'] === date('Y-m'));
            $s['hp'] = round($s['paiements'] / $axe * 100, 1);
            $s['hd'] = round($s['depenses'] / $axe * 100, 1);
        }
        return ['mois' => $serie, 'axe' => $axe];
    }
}