<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\AbstractDataObject;

interface I_AbstractRepository
{
    /**
     * @param AbstractDataObject $objet
     * @return bool
     */
    public function ajouter(AbstractDataObject $objet): bool;

    /**
     * @param AbstractDataObject $objet
     * @return void
     */
    public function mettreAJour(AbstractDataObject $objet): void;

    /**
     * @param array $valeurClePrimaire
     * @return void
     */
    public function supprimer(array $valeurClePrimaire): bool;

    /**
     * @param array $clePrimaire
     * @return AbstractDataObject|null
     */
    public function recupererParClePrimaire(array $clePrimaire): ?AbstractDataObject;

    /**
     * @param mixed|null $valeurClePrimaire
     * @return AbstractDataObject|AbstractDataObject[]|null
     */
    public function recuperer(mixed $valeurClePrimaire = null): AbstractDataObject|array|null;
}