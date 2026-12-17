<?php

declare(strict_types=1);

namespace EauPotable\controllers;

use EauPotable\views\AccueilView;

final class AccueilController
{
    private AccueilView $accueilVue;

    public function __construct(){
        $this->accueilVue = new AccueilView();
    }

    public function executer(): string
    {
        return $this->accueilVue->executer();
    }
}
