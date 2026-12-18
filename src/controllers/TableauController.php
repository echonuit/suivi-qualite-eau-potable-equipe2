<?php

declare(strict_types=1);

namespace EauPotable\controllers;

use EauPotable\models\MesuresModel;
use EauPotable\views\TableauView;

use DateTimeImmutable;

final class TableauController
{
    private MesuresModel $mesuresModel;
    private TableauView $tableauVue;

    public function __construct(){
        $this->tableauVue = new TableauView();
        $this->mesuresModel = new MesuresModel();
    }
    
    public function executer(array $requete, string $codeParam): string
    {
        $codeReseau = $requete['reseau'] ?? '';

        
        $derniereDate = $this->mesuresModel->getDateDernierePrelevement($codeReseau);

        if ($derniereDate === null) {
            return $this->tableauVue->afficher([], 0);
        }

        $fin = new DateTimeImmutable($derniereDate);
        $debut = $fin->modify('-12 months');

        $mesures = $this->mesuresModel->getMesures(
            $codeReseau,
            $codeParam,
            $debut->format('Y-m-d'),
            $fin->format('Y-m-d'),
        );
        

        return $this->tableauVue->afficher($mesures,$this->mesuresModel->getLimite($codeParam));
    }

}
