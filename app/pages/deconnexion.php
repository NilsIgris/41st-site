<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

if (!est_post()) {
    rediriger(url('accueil'));
}
deconnecter();
message('ok', 'Tu es déconnecté.');
rediriger(url('connexion'));
