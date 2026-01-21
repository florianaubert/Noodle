<?php

namespace App\Noodle\Controleur;

use App\Noodle\Lib\MessageFlash;
use JetBrains\PhpStorm\NoReturn;

abstract class ControleurGenerique {

    protected static function afficherVue(string $cheminVue, array $parametres = []): void
    {
        extract($parametres);
        $messagesFlash = MessageFlash::lireTousMessages();
        require __DIR__ . "/../vue/$cheminVue";
    }
    
    #[NoReturn]
    protected static function rediriger(string $controleur = "", string $action = "", array $query = []) : void
    {
        $tableauQueryString = [];
        if ($action != "") {
            $tableauQueryString[] = "action=$action";
        }
        if ($controleur != "") {
            $tableauQueryString[] = "controleur=$controleur";
        }
        foreach ($query as $name => $value) {
            $nameURL = rawurlencode($name);
            $valueURL = rawurlencode($value);
            $tableauQueryString[] = "$nameURL=$valueURL";
        }
        $queryString = !empty($tableauQueryString) ? ("?" . join("&", $tableauQueryString)) : "";
        $url = "Location: controleurFrontal.php".$queryString;
        header($url);
        exit();
    }

    public static function afficherErreur($messageErreur = ""): void
    {
        self::afficherVue('vueGenerale.php', [
            "pagetitle" => "Problème",
            "cheminVueBody" => "erreur.php",
            "messageErreur" => $messageErreur
        ]);
    }

    public static function issetAndNotNull(array $requestParams) : bool {
        foreach ($requestParams as $param) {
            if(!(isset($_REQUEST[$param]) && $_REQUEST[$param] != null)) {
                return false;
            }
        }
        return true;
    }
}