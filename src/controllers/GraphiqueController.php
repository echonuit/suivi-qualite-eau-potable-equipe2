<?php

declare(strict_types=1);

namespace EauPotable\controllers;

use DateTimeImmutable;
use EauPotable\models\GraphiqueModel;
use EauPotable\views\GraphiqueView;

final class GraphiqueController
{
    private GraphiqueModel $graphiqueModele;
    private GraphiqueView $graphiqueView;

    public function __construct(){
        $this->graphiqueView = new GraphiqueView();
        $this->graphiqueModele = new GraphiqueModel();
    }
    
    public function executer(array $requete, string $codeParam): string
    {
        /**
     * @param array<string, mixed> $requete
     * @return string
     */
        $codeReseau = $requete['reseau'] ?? '';
        $codeCommune = $requete['commune'] ?? '';

        
        $derniereDate = $this->graphiqueModele->getDateDernierePrelevement($codeReseau);

        if ($derniereDate === null) {
            return $this->graphiqueView->afficher([], 0);
        }

        $fin = new DateTimeImmutable($derniereDate);
        $debut = $fin->modify('-12 months');

        $mesures = $this->graphiqueModele->getMesures(
            $codeReseau,
            $codeParam,
            $debut->format('Y-m-d'),
            $fin->format('Y-m-d'),
        );

        return (new GraphiqueView())->afficher($mesures, $this->graphiqueModele->getLimite($codeParam));
    }

}
