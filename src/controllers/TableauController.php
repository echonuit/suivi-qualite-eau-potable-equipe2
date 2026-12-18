<?php

declare(strict_types=1);

namespace EauPotable\controllers;

use EauPotable\models\MesuresModel;
use EauPotable\views\TableauView;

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
        return $this->tableauVue->afficher([],0);
    }

}
