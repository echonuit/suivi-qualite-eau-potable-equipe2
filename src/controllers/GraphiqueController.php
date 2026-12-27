<?php

declare(strict_types=1);

namespace EauPotable\controllers;

use DateTimeImmutable;
use EauPotable\models\MesuresModel;
use EauPotable\views\GraphiqueView;

final class GraphiqueController
{
    private MesuresModel $mesuresModel;
    private GraphiqueView $graphiqueView;

    public function __construct(){
        $this->graphiqueView = new GraphiqueView();
        $this->mesuresModel = new MesuresModel();
    }
    
    /**
     * Récupère les données pour le graphique et appele la vue pour l'afficher.
     * 
     * @param array<string, mixed> $requete tableau contenant des informations sur la recherche : insee commune, code réseau ...
     * @param string $codeParam le code paramètre sandre à rechercher
     * @return string
     */
    public function executer(array $requete, string $codeParam): string
    {
        
        $codeReseau = $requete['reseau'] ?? '';
        $codeCommune = $requete['commune'] ?? '';

        
        $derniereDate = $this->mesuresModel->getDateDernierePrelevement($codeReseau);

        if ($derniereDate === null) {
            return $this->graphiqueView->afficher([], 0);
        }

        $fin = new DateTimeImmutable($derniereDate);
        $debut = $fin->modify('-12 months');

        $mesures = $this->mesuresModel->getMesures(
            $codeReseau,
            $codeCommune,
            $codeParam,
            $debut->format('Y-m-d'),
            $fin->format('Y-m-d'),
        );

        return (new GraphiqueView())->afficher($mesures, $this->mesuresModel->getLimite($codeParam));
    }

}
