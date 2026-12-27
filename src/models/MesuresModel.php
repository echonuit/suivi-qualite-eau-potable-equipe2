<?php

declare(strict_types=1);

namespace EauPotable\models;

use PDO;

final class MesuresModel
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Connexion::ouvrir();
    }

    /**
     * Renvoie la date du dernier prelevement pour le code réseau donné
     * @param string $codeReseau
     * @return string|null
     */
    public function getDateDernierePrelevement(string $codeReseau): ?string
    {
        $sql = "SELECT MAX(p.date_prelevement)
                FROM schema.reseau_prelevement rp
                JOIN schema.prelevement p ON rp.reference = p.reference
                WHERE rp.code_reseau = :code_reseau";

        $requete = $this->pdo->prepare($sql);
        $requete->execute(['code_reseau' => $codeReseau]);

        $date = $requete->fetchColumn();

        if ($date === false || $date === null) {
            return null;
        }

        return (string) $date;
    }

    /**
     * Renvoie la tableau des mesures [index => [date,valeur,unite]] pour les paramètres donnés :
     * 
     * @param string $codeReseau le code du réseau de distribution
     * @param string $codeParam le code paramètre sandre
     * @param string $debut la date de début (AAAA-MM-JJ)
     * @param string $fin la date de fin (AAAA-MM-JJ)
     * @return array[]
     */
    public function getMesures(string $codeReseau, string $codeCommune, string $codeParam, string $debut, string $fin): array
    {
        $sql = "SELECT
                    TO_CHAR(p.date_prelevement, 'YYYY-MM-DD') AS date_prelevement,
                    r.res_brut AS valeur, r.unite AS unite, p.conclusion AS conclusion
                FROM schema.reseau_prelevement rp
                JOIN schema.prelevement p ON rp.reference = p.reference
                JOIN schema.resultat r ON r.reference = p.reference
                JOIN schema.commune_reseau cr ON cr.code_reseau = rp.code_reseau
                WHERE rp.code_reseau = :code_reseau
                  AND cr.insee = :code_commune
                  AND p.date_prelevement >= :debut
                  AND p.date_prelevement <= :fin
                  AND r.code_param_sandre = :code_param
                ORDER BY p.date_prelevement";

        $requete = $this->pdo->prepare($sql);
        $requete->execute([
            'code_reseau' => $codeReseau,
            'code_commune' => $codeCommune,
            'debut' => $debut,
            'fin' => $fin,
            'code_param' => $codeParam,
        ]);

        return array_map(
            static fn(array $ligne): array => [
                'date' => (string) $ligne['date_prelevement'],
                'valeur' => (float) $ligne['valeur'],
                'unite' => (string) $ligne['unite'],
                'conformite' => (string) $ligne['conclusion'],
            ],
            $requete->fetchAll(PDO::FETCH_ASSOC),
        );
    }

    /**
     * Renvoie la limite de conformité pour le code paramètre donné
     * 
     * @param string $codeParam code paramètre sandre
     * @return int valeur du seuil à ne pas dépasser dans les prélèvements
     */
    public function getLimite(string $codeParam)
    {
        $sql = "SELECT valeur
                FROM schema.limite
                WHERE code_param_sandre = :code_param";

        $requete = $this->pdo->prepare($sql);
        $requete->execute(['code_param' => $codeParam]);

        $limite = $requete->fetchColumn();

        return (int) $limite;
    }
}
