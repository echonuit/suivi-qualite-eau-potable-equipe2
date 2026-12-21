<?php

declare(strict_types=1);

namespace EauPotable\views;

use DateTimeImmutable;

final class TableauView
{
    /**
     * Méthode principale de la vue : si le tableau de données est vide, affiche une message indiquant aucune mesure; sinon construit le tableau.
     * @param array $mesures
     * @param int $limite
     * @return string
     */
    public function afficher(array $mesures, int $limite): string
    {

        ob_start();
        ?>
        <section class="tableau-reseau">
            <?php if ($mesures === [] || array_sum(array_column($mesures, 'valeur')) === 0):?>
                <p>Aucune mesure.</p>
            <?php else: ?>
                <?= $this->construireTableau($mesures, $limite) ?>
            <?php endif; ?>
        </section>
        <?php

        return (string) ob_get_clean();
    }


    /**
     * Construit le tableau des données.
     * @param array $donnees
     * @param int $limite
     * @return string
     */
    private function construireTableau(array $donnees, int $limite): string
    {
        ob_start();
        ?>
        <table>
        <tr>
            <th>Date</th>
            <th>Valeur</th>
            <th>Conformité</th>
        </tr>
        <?php
        foreach($donnees as $index => $ligne){
            if ($ligne['valeur'] > 0) {
                ?><tr>
                    <td> <?php echo $this->nomMois($ligne['date']) ?></td>
                    <td> <?php echo $ligne['valeur'] . ' ' . $ligne['unite'] ?> </td>
                    <td> <?php if($ligne['valeur'] >= $limite) echo "Non conforme"; else echo "Conforme" ?> </td>
                </tr>
                <?php
            }
        }
        ?>
        </table>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Formate une date du format AAAA-MM-JJ au format JJ mois AAAA
     * 
     * @param string $mois
     * @return string
     */
    private function nomMois(string $mois): string
    {
        $date = new DateTimeImmutable($mois . '-01');
        $noms = [
            1 => 'Jan.', 2 => 'Fév.', 3 => 'Mars', 4 => 'Avr.',
            5 => 'Mai', 6 => 'Juin', 7 => 'Juil.', 8 => 'Août',
            9 => 'Sept.', 10 => 'Oct.', 11 => 'Nov.', 12 => 'Déc.',
        ];

        return $date->format('d') . ' ' . $noms[(int) $date->format('n')] . ' ' . $date->format('y');
    }

}