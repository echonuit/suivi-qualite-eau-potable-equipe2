<?php

declare(strict_types=1);

namespace EauPotable\controllers;

use EauPotable\models\ParametresModel;
use EauPotable\models\ReseauModel;
use EauPotable\views\ParametresView;

final class ParametresController
{
    private ParametresModel $parametresModel;
    private ReseauModel $reseauModel;
    private ParametresView $parametresVue;
    private GraphiqueController $graphiqueController;
    private TableauController $tableauController;

    public function __construct(){
        $this->parametresModel = new ParametresModel();
        $this->reseauModel = new ReseauModel();
        $this->parametresVue = new ParametresView();
        $this->graphiqueController = new GraphiqueController();
        $this->tableauController = new TableauController();
    }


    /**
    * @param array<string, mixed> $requete
    * @return string
    */
    public function executer(array $requete): string
    {
        // on récupère le parametre recherché et le réseau et commune sélectionnés par l'utilisateur dans l'url
        $codeCommuneSelection = trim((string) ($requete['commune'] ?? ''));
        $codeReseauSelection = trim((string) ($requete['reseau'] ?? ''));

        $derniereMesure = $this->parametresModel->getDerniereMesureLieeAuReseau($codeReseauSelection);
        $nombreMesures = $this->parametresModel->getNombreDesMesuresLieesAuReseau($codeReseauSelection);

        // Si aucun réseau / commune sélectionné.e : Erreur 400
        if ($codeReseauSelection === '' || $codeCommuneSelection === '') {
            http_response_code(400);
            return 'Aucun réseau ou commune sélectionné.';
        }

        // Si le code est incorect (n'est lié à aucune commune dans la BD) : Erreur 404 not found
        $communeSelectionnee = $this->reseauModel->getCommuneParCodeInsee($codeCommuneSelection);

        if ($communeSelectionnee === null) {
            http_response_code(404);
            return 'Commune non trouvée.';
        }

        // On récupère la liste des réseaux liés à la commune
        $reseaux = $this->reseauModel->getReseauxLieesAuCommune($codeCommuneSelection);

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
        $parametresDisponibles = $this->parametresModel->getParametresLiesAuReseau($codeReseauSelection);

        // Si aucun paramètre n'est disponible, càd aucun prélèvement suivant les critères donnés, on l'indique à l'utilisateur
        if (empty($parametresDisponibles)) { 
            return $this->parametresVue->afficherAucunParametre($reseauSelectionne);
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


        // On construit pour chaque paramètre le graphique et le tableau à afficher
        $graphiques = [];
        $tableaux = []; 
        foreach ($parametresSelectionnes as $parametreSelectionne){
            $graphiques[$parametreSelectionne['code_param_sandre']] = $this->graphiqueController->executer($requete,(string) $parametreSelectionne['code_param_sandre']);
            $tableaux[$parametreSelectionne['code_param_sandre']] = $this->tableauController->executer($requete,(string) $parametreSelectionne['code_param_sandre']);
        }

        return $this->parametresVue-> afficher($communeSelectionnee, $reseauSelectionne, $parametresDisponibles, $parametresSelectionnes, $nombreMesures, $derniereMesure, $graphiques, $tableaux);
    }
}
