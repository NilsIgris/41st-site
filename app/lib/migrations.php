<?php
/* Mise à jour de la base. Au premier affichage après une mise à jour des fichiers, le site ajoute
   ce qui manque à une base plus ancienne. Chaque étape peut être rejouée sans effet de bord. */
if (!defined('SITE41')) { http_response_code(404); exit; }

const VERSION_BASE = 3;

/** Alphabet radio de l'OTAN et de l'OACI : mot officiel, prononciation pour un francophone. */
const ALPHABET_OTAN = [
    'A' => ['Alfa', 'AL-fa'], 'B' => ['Bravo', 'BRA-vo'], 'C' => ['Charlie', 'TCHAR-li'], 'D' => ['Delta', 'DEL-ta'],
    'E' => ['Echo', 'ÉK-o'], 'F' => ['Foxtrot', 'FOX-trot'], 'G' => ['Golf', 'golf'], 'H' => ['Hotel', 'ho-TEL'],
    'I' => ['India', 'INE-di-a'], 'J' => ['Juliett', 'DJOU-li-ett'], 'K' => ['Kilo', 'KI-lo'], 'L' => ['Lima', 'LI-ma'],
    'M' => ['Mike', 'maïk'], 'N' => ['November', 'no-VEM-beur'], 'O' => ['Oscar', 'OSS-kar'], 'P' => ['Papa', 'pa-PA'],
    'Q' => ['Quebec', 'ké-BEK'], 'R' => ['Romeo', 'RO-mi-o'], 'S' => ['Sierra', 'si-É-ra'], 'T' => ['Tango', 'TANG-go'],
    'U' => ['Uniform', 'YOU-ni-form'], 'V' => ['Victor', 'VIK-tor'], 'W' => ['Whiskey', 'OUISS-ki'], 'X' => ['X-ray', 'EKS-ré'],
    'Y' => ['Yankee', 'YANG-ki'], 'Z' => ['Zulu', 'ZOU-lou'],
];

function version_base(): int
{
    try {
        return (int) (valeur("SELECT valeur FROM {reglages} WHERE cle = 'version_base'") ?? 1);
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02') { // la table des réglages n'existe pas encore
            return 1;
        }
        throw $e;
    }
}

function mettre_a_jour_base(): void
{
    if (version_base() >= VERSION_BASE) {
        return;
    }
    // Un seul visiteur fait la mise à jour ; les autres attendent qu'elle soit finie.
    $verrou = config()['db_prefixe'] . 'mise_a_jour';
    if ((int) valeur('SELECT GET_LOCK(?, 30)', [$verrou]) !== 1) {
        throw new RuntimeException('Mise à jour de la base déjà en cours.');
    }
    try {
        if (version_base() < 2) {
            base_v2();
        }
        if (version_base() < 3) {
            base_v3();
        }
    } finally {
        valeur('SELECT RELEASE_LOCK(?)', [$verrou]);
    }
}

function colonne_existe(string $table, string $colonne): bool
{
    return (bool) valeur('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?', [config()['db_prefixe'] . $table, $colonne]);
}

/** Version 2 : personnages RP, insignes des médailles, prononciation de l'alphabet. */
function base_v2(): void
{
    $schema = require RACINE . '/app/schema.php';
    foreach (['reglages', 'personnages', 'personnage_joueurs'] as $t) {
        db()->exec(sql('CREATE TABLE IF NOT EXISTS {' . $t . '} (' . $schema[$t] . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'));
    }
    if (!colonne_existe('postes', 'personnage_id')) {
        db()->exec(sql('ALTER TABLE {postes} ADD COLUMN personnage_id INT UNSIGNED NULL, ADD FOREIGN KEY (personnage_id) REFERENCES {personnages}(id) ON DELETE SET NULL'));
    }
    if (!colonne_existe('medailles', 'icone')) {
        db()->exec(sql("ALTER TABLE {medailles} ADD COLUMN icone VARCHAR(30) NOT NULL DEFAULT ''"));
    }
    if (!colonne_existe('codes_radio', 'prononciation')) {
        db()->exec(sql("ALTER TABLE {codes_radio} ADD COLUMN prononciation VARCHAR(60) NOT NULL DEFAULT '' AFTER signification"));
    }
    transaction(static function () {
        donnees_v2();
        q("REPLACE INTO {reglages} (cle, valeur) VALUES ('version_base', '2')");
        inserer('journal', ['le' => maintenant(), 'nom' => 'Système', 'action' => 'Mise à jour de la base', 'objet' => 'Version 2', 'detail' => 'Personnages RP, insignes, alphabet OTAN']);
    });
}

function donnees_v2(): void
{
    foreach (INSIGNES_D_ORIGINE as $nom => $icone) {
        q("UPDATE {medailles} SET icone = ? WHERE nom = ? AND icone = ''", [$icone, $nom]);
    }
    foreach (ALPHABET_OTAN as $lettre => [$mot, $son]) {
        q("UPDATE {codes_radio} SET signification = ?, prononciation = ? WHERE rubrique = 'Alphabet militaire' AND code = ?", [$mot, $son, $lettre]);
    }
    if (valeur('SELECT COUNT(*) FROM {personnages}')) {
        return;
    }
    $grade = static fn(string $code) => valeur('SELECT id FROM {grades} WHERE code = ?', [$code]);

    // Gree : de la fiche d'effectif vers un personnage RP, joué par Sixty.
    $gree = inserer('personnages', ['matricule' => '1004', 'nom' => 'Gree', 'grade_id' => $grade('CC'), 'ordre' => 10]);
    $fiche = ligne("SELECT * FROM {membres} WHERE matricule = '1004' AND nom = 'Gree' AND ancien = 0");
    if ($fiche) {
        q('UPDATE {postes} SET personnage_id = ?, membre_id = NULL WHERE membre_id = ?', [$gree, $fiche['id']]);
        // Un compte Gree déjà utilisé garde son accès, sans être relié à une fiche.
        q("UPDATE {comptes} SET membre_id = NULL, staff = 1, nom = '10-04 Gree' WHERE membre_id = ? AND dernier_acces IS NOT NULL", [$fiche['id']]);
        $historique = (int) valeur('SELECT COUNT(*) FROM {decorations} WHERE membre_id = ?', [$fiche['id']])
            + (int) valeur("SELECT COUNT(*) FROM {promotions} WHERE membre_id = ? AND type = 'promotion'", [$fiche['id']]);
        if ($historique) {
            q('DELETE FROM {comptes} WHERE membre_id = ?', [$fiche['id']]);
            modifier('membres', (int) $fiche['id'], ['ancien' => 1, 'maj_le' => maintenant()]);
        } else {
            supprimer('membres', (int) $fiche['id']);
        }
    } else {
        q("UPDATE {postes} SET personnage_id = ? WHERE fonction = 'cmd_legion' AND membre_id IS NULL AND personnage_id IS NULL LIMIT 1", [$gree]);
    }
    $sixty = valeur("SELECT id FROM {membres} WHERE matricule = '4060' AND ancien = 0");
    if ($sixty) {
        inserer('personnage_joueurs', ['personnage_id' => $gree, 'membre_id' => $sixty]);
    }

    // Générale Luminara Unduli, au poste de Général Jedi s'il est vacant.
    $gnl = $grade('GNL');
    $luminara = inserer('personnages', ['titre' => 'Générale', 'nom' => 'Luminara Unduli', 'grade_id' => $gnl, 'ordre' => 20]);
    q("UPDATE {postes} SET personnage_id = ? WHERE fonction = 'jedi' AND grade_id = ? AND membre_id IS NULL AND personnage_id IS NULL ORDER BY ordre, id LIMIT 1", [$luminara, $gnl]);
}

/** Version 3 : sets de permissions. */
function base_v3(): void
{
    $schema = require RACINE . '/app/schema.php';
    foreach (['sets', 'membre_sets'] as $t) {
        db()->exec(sql('CREATE TABLE IF NOT EXISTS {' . $t . '} (' . $schema[$t] . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'));
    }
    transaction(static function () {
        donnees_v3();
        q("REPLACE INTO {reglages} (cle, valeur) VALUES ('version_base', '3')");
        inserer('journal', ['le' => maintenant(), 'nom' => 'Système', 'action' => 'Mise à jour de la base', 'objet' => 'Version 3', 'detail' => 'Sets de permissions']);
    });
}

function donnees_v3(): void
{
    if (!valeur('SELECT id FROM {sets} WHERE systeme = 1')) {
        inserer('sets', ['nom' => 'Administrateur', 'description' => 'Accès complet au site, comme un officier supérieur ou un membre du staff.', 'droits' => 'admin', 'systeme' => 1]);
    }
}
