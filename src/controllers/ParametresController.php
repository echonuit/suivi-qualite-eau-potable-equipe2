<?php

declare(strict_types=1);

namespace EauPotable\controllers;

use EauPotable\models\ParametresModel;
use EauPotable\models\ReseauModel;
use EauPotable\views\ParametresView;

final class ParametresController
{
    /**
    * @param array<string, mixed> $requete
    * @return string
    */
    public function executer(array $requete): string
    {

        $parametresModele = new ParametresModel();
        $reseauModele = new ReseauModel();
        $parametresVue = new ParametresView();
        $graphiqueController = new GraphiqueController();


        // on récupère le parametre recherché et le réseau et commune sélectionnés par l'utilisateur dans l'url
        $codeCommuneSelection = trim((string) ($requete['commune'] ?? ''));
        $codeReseauSelection = trim((string) ($requete['reseau'] ?? ''));

        $derniereMesure = $parametresModele->getDerniereMesureLieeAuReseau($codeReseauSelection);
        $nombreMesures = $parametresModele->getNombreDesMesuresLieesAuReseau($codeReseauSelection);

        // Si aucun réseau / commune sélectionné.e : Erreur 400
        if ($codeReseauSelection === '' || $codeCommuneSelection === '') {
            http_response_code(400);
            return 'Aucun réseau ou commune sélectionné.';
        }

        // Si le code est incorect (n'est lié à aucune commune dans la BD) : Erreur 404 not found
        $communeSelectionnee = $reseauModele->getCommuneParCodeInsee($codeCommuneSelection);

        if ($communeSelectionnee === null) {
            http_response_code(404);
            return 'Commune non trouvée.';
        }

        // On récupère la liste des réseaux liés à la commune
        $reseaux = $reseauModele->getReseauxLieesAuCommune($codeCommuneSelection);

        $reseauSelectionne = null;

        // On vérifie si le réseau selectionné par l'utilisateur existe pour la commune selecetionnée...
        foreach ($reseaux as $reseau) {
            if ($reseau['code_reseau'] === $codeReseauSelection) {
                $reseauSelectionne = $reseau;
                break;
            }
        }

        // Sinon on renvoie une Erreur 404 not found
        if ($reseauSelectionne === null) {
            http_response_code(404);
            return 'Réseau non trouvé pour la commune selectionnée.';
        }

        // On récupère la liste des paramètres disponibles sur le réseaux
        $parametresDisponibles = $parametresModele->getParametresLiesAuReseau($codeReseauSelection);

        // Si aucun paramètre n'est disponible, càd aucun prélèvement suivant les critères donnés, on l'indique à l'utilisateur
        if (empty($parametresDisponibles)) { 
            return $parametresVue->afficherAucunParametre($reseauSelectionne);
        }


        // On récupère les codes passés en paramètres par l'utilisateur, qui se retrouve donc dans l'URL
        $codesParametresSelectionnes = $requete['parametres'] ?? [];

        // On convertis les codes en array si ils ne le sont pas déjà
        if (is_string($codesParametresSelectionnes)) { // format d'url parametres=1340,1302...
            $codesParametresSelectionnes = $codesParametresSelectionnes === '' ? [] : explode(',', $codesParametresSelectionnes);
        }


        // Si le paramètre n'est pas disponible pour le réseau, on l'enlève
        $codesParametresSelectionnes = array_values(
            array_intersect($codesParametresSelectionnes, array_column($parametresDisponibles, 'code_param_sandre'))
        );

        // On crée la liste paramètresSelectionnes qui contient la liste des paramètres (pas que les codes, mais le couple libellé/code)
        $parametresSelectionnes = [];
        foreach ($parametresDisponibles as $parametre) {
            if(in_array($parametre['code_param_sandre'],$codesParametresSelectionnes)){
                array_push($parametresSelectionnes,$parametre);
            }
        }


        // On construit pour chaque paramètre le graphique à afficher
        $graphiques = [];
        foreach ($parametresSelectionnes as $parametreSelectionne){
            $graphiques[$parametreSelectionne['code_param_sandre']] = $graphiqueController->executer($requete,(string) $parametreSelectionne['code_param_sandre']);
        }

        return $parametresVue-> afficher($communeSelectionnee, $reseauSelectionne, $parametresDisponibles, $parametresSelectionnes, $nombreMesures, $derniereMesure, $graphiques);
    }
}
