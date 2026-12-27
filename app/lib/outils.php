<?php
if (!defined('SITE41')) { http_response_code(404); exit; }

/** Erreur à montrer telle quelle à l'utilisateur. */
class ErreurMetier extends RuntimeException {}
/** Accès refusé. */
class AccesRefuse extends RuntimeException {}
/** Élément introuvable. */
class Introuvable extends RuntimeException {}

function h($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page, array $params = []): string
{
    return 'index.php?' . http_build_query(['p' => $page] + $params);
}

function rediriger(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

function est_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Texte reçu en POST, nettoyé et limité. */
function champ(string $nom, int $max = 255): string
{
    $v = $_POST[$nom] ?? '';
    if (!is_string($v) || !mb_check_encoding($v, 'UTF-8')) {
        return '';
    }
    $v = str_replace(["\r\n", "\r"], "\n", $v);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v);
    return trim(mb_substr($v, 0, $max));
}

function champ_id(string $nom): ?int
{
    $v = $_POST[$nom] ?? '';
    return is_string($v) && ctype_digit($v) && (int) $v > 0 ? (int) $v : null;
}

function champ_case(string $nom): int
{
    return empty($_POST[$nom]) ? 0 : 1;
}

function champ_date(string $nom): ?string
{
    $v = champ($nom, 10);
    if ($v === '') {
        return null;
    }
    $d = DateTime::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) {
        throw new ErreurMetier('La date saisie n’est pas valide.');
    }
    return $v;
}

function param(string $nom): string
{
    $v = $_GET[$nom] ?? '';
    return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim(mb_substr($v, 0, 100)) : '';
}

function param_id(string $nom = 'id'): int
{
    $v = param($nom);
    return ctype_digit($v) ? (int) $v : 0;
}

function maintenant(): string
{
    return date('Y-m-d H:i:s');
}

function date_fr(?string $d): string
{
    return $d ? date('d/m/Y', strtotime($d)) : '';
}

function date_heure_fr(?string $d): string
{
    return $d ? date('d/m/Y à H\hi', strtotime($d)) : '';
}

function jours_depuis(?string $d): ?int
{
    return $d ? (int) (new DateTime($d))->diff(new DateTime('today'))->format('%r%a') : null;
}

function pluriel(int $n, string $un, string $plusieurs): string
{
    return $n . ' ' . ($n > 1 ? $plusieurs : $un);
}

/* ---------- Messages d'une page à l'autre ---------- */

function message(string $type, string $texte): void
{
    $_SESSION['messages'][] = [$type, $texte];
}

function prendre_messages(): array
{
    $m = $_SESSION['messages'] ?? [];
    unset($_SESSION['messages']);
    return $m;
}

/* ---------- Protection des formulaires ---------- */

function jeton(): string
{
    if (empty($_SESSION['jeton'])) {
        $_SESSION['jeton'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['jeton'];
}

function champ_jeton(): string
{
    return '<input type="hidden" name="jeton" value="' . h(jeton()) . '">';
}

function verifier_jeton(): bool
{
    $j = $_POST['jeton'] ?? '';
    return is_string($j) && !empty($_SESSION['jeton']) && hash_equals($_SESSION['jeton'], $j);
}

/* ---------- Journal ---------- */

function journal(string $action, string $objet = '', string $detail = ''): void
{
    inserer('journal', [
        'le' => maintenant(),
        'nom' => mb_substr(nom_utilisateur(), 0, 100),
        'action' => mb_substr($action, 0, 60),
        'objet' => mb_substr($objet, 0, 200),
        'detail' => $detail,
    ]);
}

/* ---------- Mise en forme des textes ----------
   ## titre, ### sous-titre, - liste, > encadré, **gras**, *italique*,
   [texte](https://...), [image:12|légende] */

function texte_ligne(string $s): string
{
    $s = h($s);
    $s = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/us', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<!\*)\*(?=[^\s*])([^*]+?)(?<=[^\s*])\*(?!\*)/u', '<em>$1</em>', $s);
    return preg_replace_callback('/\[([^\]\[]+)\]\((https?:\/\/[^\s()]+)\)/u', static function ($m) {
        return '<a href="' . $m[2] . '" rel="noopener noreferrer" target="_blank">' . $m[1] . '</a>';
    }, $s);
}

/** @param array $fichiers images du document ; $places reçoit les identifiants des images placées dans le texte. */
function mettre_en_forme(string $texte, array $fichiers = [], ?array &$places = null): string
{
    $places = [];
    $html = '';
    $para = [];
    $liste = [];
    $cite = [];
    $vider = static function () use (&$html, &$para, &$liste, &$cite) {
        if ($para) {
            $html .= '<p>' . implode('<br>', array_map('texte_ligne', $para)) . "</p>\n";
        }
        if ($liste) {
            $html .= '<ul>' . implode('', array_map(static fn($l) => '<li>' . texte_ligne($l) . '</li>', $liste)) . "</ul>\n";
        }
        if ($cite) {
            $html .= '<div class="encadre"><p>' . implode('<br>', array_map('texte_ligne', $cite)) . "</p></div>\n";
        }
        $para = $liste = $cite = [];
    };
    // Une image écrite au milieu d'une ligne est placée sur sa propre ligne.
    $texte = preg_replace('/[ \t]*(\[image:[^\]\n]+\])[ \t]*/u', "\n$1\n", str_replace("\r\n", "\n", $texte));
    foreach (explode("\n", $texte) as $l) {
        $l = trim($l);
        if ($l === '') {
            $vider();
        } elseif (preg_match('/^(#{2,3})\s+(.+)$/u', $l, $m)) {
            $vider();
            $n = strlen($m[1]) + 1;
            $html .= "<h$n>" . texte_ligne($m[2]) . "</h$n>\n";
        } elseif (preg_match('/^\[image:([^|\]]+)(?:\|([^\]]*))?\]$/u', $l, $m)) {
            $vider();
            foreach ($fichiers as $f) {
                if (strpos($f['mime'], 'image/') === 0 && ((string) $f['id'] === trim($m[1]) || $f['nom'] === trim($m[1]))) {
                    $places[] = (int) $f['id'];
                    $leg = trim($m[2] ?? '');
                    $html .= '<figure><img src="fichier.php?id=' . (int) $f['id'] . '" alt="' . h($leg !== '' ? $leg : $f['nom']) . '" loading="lazy">'
                        . ($leg !== '' ? '<figcaption>' . h($leg) . '</figcaption>' : '') . "</figure>\n";
                    break;
                }
            }
        } elseif (preg_match('/^[-•]\s+(.+)$/u', $l, $m)) {
            if ($para || $cite) {
                $vider();
            }
            $liste[] = $m[1];
        } elseif (preg_match('/^>\s*(.+)$/u', $l, $m)) {
            if ($para || $liste) {
                $vider();
            }
            $cite[] = $m[1];
        } else {
            if ($liste || $cite) {
                $vider();
            }
            $para[] = $l;
        }
    }
    $vider();
    return $html;
}
