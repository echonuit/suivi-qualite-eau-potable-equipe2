<?php

declare(strict_types=1);

namespace EauPotable\views;

use DateTimeImmutable;

final class TableauView
{
    public function afficher(array $mesures, int $limite): string
    {
        $donnees = $this->completerDate($mesures);

        ob_start();
        ?>
        <section class="tableau-reseau">
            <?php if ($donnees === [] || array_sum(array_column($donnees, 'valeur')) === 0):
                print_r($donnees)?>
                <p>Aucune mesure.</p>
            <?php else: ?>
                <?= $this->construireTableau($donnees, $limite) ?>
            <?php endif; ?>
        </section>
        <?php

        return (string) ob_get_clean();
    }

    // Si le jour n'a pas de prélèvement
    private function completerDate(array $mesures): array
    {
        if ($mesures === []) {
            return [];
        }

        $parJour = [];
        foreach ($mesures as $ligne) {
            $parJour[$ligne['date']] = [$ligne['valeur'],$ligne['unite']];
        }

        $premiereDate = new DateTimeImmutable(array_key_first($parJour));
        $derniereDate = new DateTimeImmutable(array_key_last($parJour));

        $donnees = [];

        while ($premiereDate <= $derniereDate) {
            $date = $premiereDate->format('Y-m-d');

            $donnees[] = [
                'date' => $date,
                'valeur' => $parJour[$date][0] ?? 0,
                'unite' => $parJour[$date][1] ?? "",
            ];

            $premiereDate = $premiereDate->modify('+1 day');
        }

        return $donnees;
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
                    <th> <?php echo $this->nomMois($ligne['date']) ?></th>
                    <th> <?php echo $ligne['valeur'] . ' ' . $ligne['unite'] ?> </th>
                    <th> <?php if($ligne['valeur'] >= $limite) echo "Non conforme"; else echo "Conforme" ?> </th>
                </tr>
                <?php
            }
        }
        ?>
        </table>
        <?php
        return (string) ob_get_clean();
    }

    // Transforme 2026-01 en Jan. 2026.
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