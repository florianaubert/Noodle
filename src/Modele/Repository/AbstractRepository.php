<?php

namespace App\Noodle\Modele\Repository;

use App\Noodle\Modele\DataObject\AbstractDataObject;

abstract class AbstractRepository implements I_AbstractRepository
{
    public function __construct(protected ConnexionBaseDeDonnees $connexionBaseDeDonnees)
    {
    }

    /**
     * @param AbstractDataObject $objet
     * @return bool
     */
    public function ajouter(AbstractDataObject $objet): bool
    {
        $nomDeTable = $this->getNomTable();
        $tabColonnes = $this->getNomsColonnes();
        $nomColonnes = join(",", $tabColonnes);

        $valueColonnes = [];
        foreach ($tabColonnes as $col) {
            $valueColonnes[] = ':' . $col . 'Tag';
        }
        $valueColonnesStr = join(",", $valueColonnes);

        $sql = "INSERT INTO $nomDeTable ($nomColonnes) VALUES ($valueColonnesStr)";

        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);

        $retour = $pdoStatement->execute($this->formatTableauSQL($objet));

        // Gestion de l'auto-increment uniquement pour clé primaire simple
        if ($retour) {
            $id = $this->connexionBaseDeDonnees->getPdo()->lastInsertId();
            if (method_exists($objet, 'setAttributAutoIncrement')) {
                $objet->setAttributAutoIncrement($id);
            }
        }
        return $retour;
    }

    /**
     * @param AbstractDataObject $objet
     * @return void
     */
    public function mettreAJour(AbstractDataObject $objet): void
    {
        $nomsColonnes = $this->getNomsColonnes();
        $valuesColonnes = $nomsColonnes;
        for ($i = 0; $i < count($valuesColonnes); $i++) {
            $valuesColonnes[$i] = ":" . $valuesColonnes[$i] . "Tag";
        }
        $valeurSET = [];
        for ($j = 0; $j < count($nomsColonnes); $j++) {
            $valeurSET[$j] = $nomsColonnes[$j] . "= " . $valuesColonnes[$j];
        }
        $nomsClesPrimaires = $this->getNomClePrimaire();
        $valeurWHERE = [];
        for ($j = 0; $j < count($nomsClesPrimaires); $j++) {
            $valeurWHERE[$j] = $nomsClesPrimaires[$j] . "= :" . $nomsClesPrimaires[$j] . "Tag";
        }
        $finalValeurSET = join(",", $valeurSET);
        $finalValeurWHERE = join(" AND ", $valeurWHERE);
        $sql = "UPDATE {$this->getNomTable()} SET $finalValeurSET WHERE $finalValeurWHERE;";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $values = $this->formatTableauSQL($objet);
        $pdoStatement->execute($values);
    }

    /**
     * @param array $valeurClePrimaire
     * @return void
     */
    public function supprimer(array $valeurClePrimaire): bool
    {
        $nomsClesPrimaires = $this->getNomClePrimaire();
        $valeurWHERE = [];
        $valeurEXECUTE = [];

        for ($j = 0; $j < count($nomsClesPrimaires); $j++) {
            $paramKey = $nomsClesPrimaires[$j] . 'Tag';
            $valeurWHERE[] = $nomsClesPrimaires[$j] . "= :" . $paramKey;
            $valeurEXECUTE[$paramKey] = $valeurClePrimaire[$j];
        }
        $finalValeurWHERE = join(" AND ", $valeurWHERE);
        $sql = "DELETE FROM {$this->getNomTable()} WHERE $finalValeurWHERE;";
        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);

        $pdoStatement->execute($valeurEXECUTE);
        return $pdoStatement->rowCount() > 0;
    }

    /**
     * @param array $clePrimaire
     * @return AbstractDataObject|null
     */
    public function recupererParClePrimaire(array $clePrimaire): ?AbstractDataObject
    {
        $nomsClesPrimaires = $this->getNomClePrimaire();
        $nomDeTable = $this->getNomTable();

        $valeursWHERE = [];
        $valeursEXECUTE = [];
        for ($i = 0; $i < count($nomsClesPrimaires); $i++) {
            $paramKey = $nomsClesPrimaires[$i] . "Tag";
            $valeursWHERE[] = $nomsClesPrimaires[$i] . "= :" . $paramKey;
            $valeursEXECUTE[$paramKey] = $clePrimaire[$i];
        }
        $finalValeursWHERE = join(' AND ', $valeursWHERE);

        $sql = "SELECT * from $nomDeTable WHERE $finalValeursWHERE";

        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);
        $pdoStatement->execute($valeursEXECUTE);
        $objetFormatTableau = $pdoStatement->fetch();

        return $objetFormatTableau ? $this->construireDepuisTableauSQL($objetFormatTableau) : null;
    }

    /**
     * @param mixed|null $valeurClePrimaire
     * @return AbstractDataObject|AbstractDataObject[]|null
     */
    public function recuperer(mixed $valeurClePrimaire = null): AbstractDataObject|array |null
    {
        if ($valeurClePrimaire !== null) {
            return $this->recupererParClePrimaire([$valeurClePrimaire]);
        }

        $nomDeTable = $this->getNomTable();
        $sql = "SELECT * FROM $nomDeTable";

        $pdoStatement = $this->connexionBaseDeDonnees->getPdo()->prepare($sql);

        $pdoStatement->execute();

        $listeObjets = array();
        foreach ($pdoStatement as $objet) {
            $listeObjets[] = $this->construireDepuisTableauSQL($objet);
        }
        return $listeObjets;
    }

    /**
     * @return string
     */
    protected abstract function getNomTable(): string;

    /**
     * @return array
     */
    protected abstract function getNomClePrimaire(): array;

    /** @return string[] */
    protected abstract function getNomsColonnes(): array;

    /**
     * @param AbstractDataObject $objet
     * @return array
     */
    protected abstract function formatTableauSQL(AbstractDataObject $objet): array;

    /**
     * @param array $objetFormatTableau
     * @return AbstractDataObject
     */
    protected abstract function construireDepuisTableauSQL(array $objetFormatTableau): AbstractDataObject;
}