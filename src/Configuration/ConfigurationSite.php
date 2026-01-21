<?php

namespace App\Noodle\Configuration;

class ConfigurationSite {
    static public function getDureeExpirationSession() : int {
        return 86400;
    }
}