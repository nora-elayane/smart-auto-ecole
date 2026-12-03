<?php
require_once __DIR__ . '/../Models/Dashboard.php';

class HomeController {

    // Rôles : 1 Directeur, 2 Secrétaire, 3 Moniteur, 4 Candidat
    public function index() {
        authorize([1, 2, 3, 4]);   // adapte si ton authorize() attend autre chose

        $userId = (int)($_SESSION['user_id'] ?? 0);
        $role   = (int)($_SESSION['user_role'] ?? 0);
        $userNom = $_SESSION['user_nom'] ?? '';

        $db = (new Database())->getConnection();
        $dash = new Dashboard($db);

        $today    = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $weekEnd  = date('Y-m-d', strtotime('+6 day'));

        $isGestion  = in_array($role, [1, 2], true);
        $isMoniteur = ($role === 3);
        $isCandidat = ($role === 4);

        $data = [];

        if ($isGestion) {
            $candidats = $dash->countCandidats();
            $vehicules = $this->analyseVehicules($dash->vehicules(), $today);
            $impayes   = $dash->impayes();
            $monthStart = date('Y-m-01');

            $data = [
                'candidats'     => $candidats,
                'contrats'      => $dash->countContratsEnCours(),
                'seancesJour'   => $dash->seancesDuJour($today),
                'seancesSemaine'=> $dash->countSeancesBetween($today, $weekEnd),
                'aValider'      => $dash->countSeancesAValider($today),
                'vehicules'     => $vehicules,
                'encaisseMois'  => $dash->sumPaiements($monthStart, $tomorrow),
                'encaissePrec'  => $dash->sumPaiements(date('Y-m-01', strtotime('-1 month')), $monthStart),
                'mensuel'       => $this->encaissementsMensuels($dash, 6),
                'impayes'       => $impayes,
                'categories'    => $dash->contratsParCategorie(),
                'derniersPaiements' => $dash->derniersPaiements(5),
                'examens'       => $dash->examensAVenir($today, 5),
                'resultats'     => $dash->resultatsExamens(),
                'prochaines'    => $dash->prochainesSeances($today, 4),
            ];
        } elseif ($isMoniteur) {
            $data = [
                'seancesJour'   => $dash->seancesDuJour($today, $userId),
                'seancesSemaine'=> $this->countMoniteurSemaine($dash, $userId, $today, $weekEnd),
                'aValider'      => $dash->countSeancesAValider($today, $userId),
                'prochaines'    => $dash->prochainesSeances($today, 6, $userId),
            ];
        } elseif ($isCandidat) {
            $contrats = $dash->contratsCandidat($userId);
            $data = [
                'contrats'    => $contrats,
                'prochaines'  => $dash->seancesCandidat($userId, $today, 5),
                'progression' => $dash->progressionCandidat($userId),
                'examens'     => $dash->examensCandidat($userId, $today),
            ];
        }

        $pageTitle = "Tableau de Bord";
        require_once __DIR__ . '/../Views/dashboard.php';
    }

    /* ---------------- helpers ---------------- */

    private function countMoniteurSemaine(Dashboard $dash, int $id, string $from, string $to): int {
        $n = 0;
        for ($d = strtotime($from); $d <= strtotime($to); $d = strtotime('+1 day', $d)) {
            $n += count($dash->seancesDuJour(date('Y-m-d', $d), $id));
        }
        return $n;
    }

    /** Encaissements des N derniers mois (mois en cours inclus) */
    private function encaissementsMensuels(Dashboard $dash, int $n): array {
        $moisCourts = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        $months = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $t = strtotime(date('Y-m-01') . " -$i month");
            $months[date('Y-m', $t)] = ['label' => $moisCourts[date('n', $t) - 1], 'total' => 0.0, 'courant' => $i === 0];
        }
        foreach ($dash->paiementsDepuis(array_key_first($months) . '-01') as $p) {
            $k = substr((string)$p['date_paiement'], 0, 7);
            if (isset($months[$k])) $months[$k]['total'] += (float)$p['montant'];
        }
        return array_values($months);
    }

    /** Véhicules : disponibles / indisponibles + alertes documents (assurance, visite technique) */
    private function analyseVehicules(array $rows, string $today): array {
        $out = ['total' => count($rows), 'disponibles' => 0, 'indisponibles' => 0, 'alertes' => []];
        $limit = date('Y-m-d', strtotime('+30 day'));
        foreach ($rows as $v) {
            $nom = trim($v['marque'] . ' ' . $v['modele']) . ' (' . $v['immatriculation'] . ')';
            if (($v['etat'] ?? '') === 'Disponible') $out['disponibles']++; else {
                $out['indisponibles']++;
                $out['alertes'][] = ['niveau' => 'danger', 'texte' => $nom . ' : ' . mb_strtolower($v['etat'])];
            }
            foreach (['date_assurance' => 'Assurance', 'date_visite_technique' => 'Visite technique'] as $col => $label) {
                $date = $v[$col] ?? '';
                if (!$date) continue;
                if ($date < $today) {
                    $out['alertes'][] = ['niveau' => 'danger', 'texte' => "$label expirée : $nom (" . date('d/m/Y', strtotime($date)) . ")"];
                } elseif ($date <= $limit) {
                    $out['alertes'][] = ['niveau' => 'warning', 'texte' => "$label à renouveler avant le " . date('d/m/Y', strtotime($date)) . " : $nom"];
                }
            }
        }
        return $out;
    }
}