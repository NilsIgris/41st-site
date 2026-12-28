<?php
// Sessions, connexion et mots de passe.
if (!defined('SITE41')) { http_response_code(404); exit; }

const DUREE_SESSION = 43200;          // 12 heures sans activité
const MDP_MIN = 10;
const FENETRE_TENTATIVES = 900;       // 15 minutes

/** Sessions en base : elles ne dépendent pas des réglages de l'hébergeur. */
class SessionsBase implements SessionHandlerInterface
{
    #[\ReturnTypeWillChange]
    public function open($chemin, $nom) { return true; }
    #[\ReturnTypeWillChange]
    public function close() { return true; }
    #[\ReturnTypeWillChange]
    public function read($id)
    {
        return (string) (valeur('SELECT donnees FROM {sessions} WHERE id = ? AND expire > ?', [hash('sha256', $id), time()]) ?? '');
    }
    #[\ReturnTypeWillChange]
    public function write($id, $donnees)
    {
        q('REPLACE INTO {sessions} (id, donnees, expire) VALUES (?, ?, ?)', [hash('sha256', $id), $donnees, time() + DUREE_SESSION]);
        return true;
    }
    #[\ReturnTypeWillChange]
    public function destroy($id)
    {
        q('DELETE FROM {sessions} WHERE id = ?', [hash('sha256', $id)]);
        return true;
    }
    #[\ReturnTypeWillChange]
    public function gc($duree)
    {
        q('DELETE FROM {sessions} WHERE expire < ?', [time()]);
        return 1;
    }
}

function https(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function demarrer_session(): void
{
    session_set_save_handler(new SessionsBase(), true);
    session_name('legion41');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/',
        'secure' => https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '0');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_probability', '1');
    ini_set('session.gc_divisor', '100');
    session_start();
    // Un identifiant de session inconnu de la base n'est jamais repris tel quel.
    if (empty($_SESSION['ouverte'])) {
        session_regenerate_id(true);
        $_SESSION['ouverte'] = 1;
    }
}

/** « 55-50 Rift », « 55-50 » et « 5550 » donnent 5550 ; « Luvo » donne LUVO. */
function normaliser_identifiant(string $s): string
{
    $s = trim($s);
    if (preg_match('/^\d[\d\s.\-]*/', $s, $m)) {
        return preg_replace('/\D/', '', $m[0]);
    }
    return mb_strtoupper(preg_replace('/[^\p{L}\p{N}]/u', '', $s), 'UTF-8');
}

function identifiant_membre(array $m): string
{
    return normaliser_identifiant($m['matricule'] ?: $m['nom']);
}

function mot_de_passe_provisoire(): string
{
    $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
    $s = '';
    for ($i = 0; $i < 12; $i++) {
        $s .= ($i && $i % 4 === 0 ? '-' : '') . $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $s;
}

function verifier_nouveau_mdp(string $mdp, string $confirmation, string $identifiant): void
{
    if (mb_strlen($mdp) < MDP_MIN) {
        throw new ErreurMetier('Le mot de passe doit contenir au moins ' . MDP_MIN . ' caractères.');
    }
    if (strlen($mdp) > 72) {
        throw new ErreurMetier('Le mot de passe est trop long (72 caractères au plus).');
    }
    if ($mdp !== $confirmation) {
        throw new ErreurMetier('Les deux mots de passe ne sont pas identiques.');
    }
    if (count(array_unique(preg_split('//u', $mdp, -1, PREG_SPLIT_NO_EMPTY))) < 5 || normaliser_identifiant($mdp) === $identifiant) {
        throw new ErreurMetier('Ce mot de passe est trop facile à deviner.');
    }
}

function cles_tentatives(string $identifiant): array
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return [
        [hash('sha256', 'duo|' . $ip . '|' . $identifiant), 5],
        [hash('sha256', 'ip|' . $ip), 30],
        [hash('sha256', 'compte|' . $identifiant), 50],
    ];
}

function connecter(string $saisie, string $mdp): void
{
    $identifiant = normaliser_identifiant($saisie);
    q('DELETE FROM {tentatives} WHERE le < ?', [time() - FENETRE_TENTATIVES]);
    $cles = cles_tentatives($identifiant);
    foreach ($cles as [$cle, $max]) {
        if ((int) valeur('SELECT COUNT(*) FROM {tentatives} WHERE cle = ?', [$cle]) >= $max) {
            throw new ErreurMetier('Trop d’essais. Réessaie dans 15 minutes.');
        }
    }
    $c = ligne('SELECT c.* FROM {comptes} c LEFT JOIN {membres} m ON m.id = c.membre_id
        WHERE c.identifiant = ? AND c.actif = 1 AND (c.membre_id IS NULL OR m.ancien = 0 OR c.staff = 1)', [$identifiant]);
    if ($c) {
        $ok = password_verify($mdp, $c['mot_de_passe']);
    } else {
        password_hash($mdp, PASSWORD_DEFAULT); // même durée de réponse qu'un compte existant
        $ok = false;
    }
    if (!$c || !$ok) {
        foreach ($cles as [$cle]) {
            inserer('tentatives', ['cle' => $cle, 'le' => time()]);
        }
        throw new ErreurMetier('Matricule ou mot de passe incorrect.');
    }
    q('DELETE FROM {tentatives} WHERE cle = ?', [$cles[0][0]]);
    if (password_needs_rehash($c['mot_de_passe'], PASSWORD_DEFAULT)) {
        modifier('comptes', (int) $c['id'], ['mot_de_passe' => password_hash($mdp, PASSWORD_DEFAULT)]);
    }
    session_regenerate_id(true);
    $_SESSION = ['ouverte' => 1, 'compte' => (int) $c['id'], 'version' => (int) $c['jeton_session']];
    modifier('comptes', (int) $c['id'], ['dernier_acces' => maintenant()]);
}

function deconnecter(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['ouverte'] = 1;
}

/** Utilisateur connecté, relu en base à chaque page : un changement de grade ou de poste agit tout de suite. */
function utilisateur(bool $recharger = false): ?array
{
    static $u = false;
    if ($u !== false && !$recharger) {
        return $u;
    }
    $u = null;
    if (!empty($_SESSION['compte'])) {
        $c = ligne('SELECT * FROM {comptes} WHERE id = ? AND actif = 1 AND jeton_session = ?', [$_SESSION['compte'], $_SESSION['version'] ?? 0]);
        if ($c) {
            $m = $c['membre_id'] ? membre((int) $c['membre_id']) : null;
            if ($m && $m['ancien'] && !$c['staff']) {
                return null;
            }
            $u = ['compte' => $c, 'membre' => $m && !$m['ancien'] ? $m : null];
            $u['postes'] = $u['membre'] ? postes_de((int) $m['id']) : [];
            $u['droits'] = $u['membre'] ? droits_des_sets(sets_des_membres()[(int) $m['id']] ?? []) : [];
            $u['role'] = role_de($u);
        }
    }
    return $u;
}

function nom_utilisateur(): string
{
    $u = utilisateur();
    if (!$u) {
        return 'Système';
    }
    return $u['membre'] ? designation($u['membre'], true) : ($u['compte']['nom'] ?: $u['compte']['identifiant']);
}
