<?php
/* Insignes des médailles, dessinés en SVG. Chaque médaille a sa forme, son ruban et son motif ;
   le métal suit la classe. Sans insigne choisi, les initiales de la médaille servent de motif. */
if (!defined('SITE41')) { http_response_code(404); exit; }

/** Métal de chaque classe : clair, foncé, encre du motif. */
const METAUX = [
    '1' => ['#e0b93c', '#94700f', '#4a3705'],
    '2' => ['#d3dade', '#7d8a92', '#343f45'],
    '3' => ['#d39a66', '#8a5427', '#46270d'],
    'jedi' => ['#a9cdea', '#3d7199', '#153a57'],
    'ruban' => ['#d9e2cf', '#5f7a4c', '#26391b'],
];

/** clé => [nom, forme, couleurs du ruban, motif centré sur 0,0 dans un carré de 22] */
function insignes(): array
{
    static $i = null;
    if ($i !== null) {
        return $i;
    }
    $rot = static function (string $forme, int $n, float $depart = 0): string {
        $s = '';
        for ($k = 0; $k < $n; $k++) {
            $s .= '<g transform="rotate(' . round($depart + 360 * $k / $n, 1) . ')">' . $forme . '</g>';
        }
        return $s;
    };
    $etoile = static function (float $r, float $x = 0, float $y = 0): string {
        $p = [];
        for ($k = 0; $k < 10; $k++) {
            $a = M_PI * ($k / 5 - .5);
            $d = $k % 2 ? $r * .42 : $r;
            $p[] = round($x + $d * cos($a), 2) . ',' . round($y + $d * sin($a), 2);
        }
        return '<polygon points="' . implode(' ', $p) . '"/>';
    };
    $feuilles = '';
    foreach ([-7, -3.5, 0, 3.5] as $k => $y) {
        $l = 4.5 + $k * 1.3;
        $feuilles .= '<path d="M0 ' . ($y + 2) . 'Q' . (-$l) . ' ' . ($y + 1) . ' ' . (-$l) . ' ' . ($y - 3) . 'Q' . (-$l / 3) . ' ' . ($y - 2) . ' 0 ' . ($y + 2) . 'ZM0 ' . ($y + 2) . 'Q' . $l . ' ' . ($y + 1) . ' ' . $l . ' ' . ($y - 3) . 'Q' . ($l / 3) . ' ' . ($y - 2) . ' 0 ' . ($y + 2) . 'Z"/>';
    }
    $laurier = '';
    foreach ([-60, -25, 10, 45] as $a) {
        $laurier .= '<ellipse cx="-9" cy="0" rx="1.7" ry="3.4" transform="rotate(' . $a . ')"/><ellipse cx="9" cy="0" rx="1.7" ry="3.4" transform="rotate(' . -$a . ')"/>';
    }
    return $i = [
        'commandement' => ['Étoile et chevrons', 'disque', ['#8c1f1f', '#e0b93c'], $etoile(5.5, 0, -5) . '<path class="t" d="M-8 5L0 1L8 5M-8 9.5L0 5.5L8 9.5"/>'],
        'reconnaissance' => ['Œil', 'disque', ['#2f5d26', '#f1f1e8'], '<path class="t" d="M-11 0Q0 -10.5 11 0Q0 10.5 -11 0Z"/><circle r="3.6"/>'],
        'garde-verte' => ['Épée', 'ecu', ['#1f6b3a', '#e0b93c'], '<path d="M0 -12L1.8 -9V3H-1.8V-9Z"/><path d="M-6.5 3H6.5V5.4H-6.5Z"/><path d="M-1.2 5.4H1.2V9.5H-1.2Z"/><circle cy="10.6" r="1.7"/>'],
        'citation' => ['Lauriers', 'etoile', ['#1f2f5c', '#e0b93c'], $laurier . $etoile(4.6)],
        'service' => ['Sablier', 'disque', ['#6a4526', '#ead9b5'], '<path d="M-7 -10.5H7V-8.3H-7ZM-7 8.3H7V10.5H-7Z"/><path class="t" d="M-5 -8.3Q-5 -3 0 0Q5 -3 5 -8.3M-5 8.3Q-5 3 0 0Q5 3 5 8.3"/><path d="M-3.2 8.3Q-2.4 4.6 0 3.6Q2.4 4.6 3.2 8.3Z"/>'],
        'kashyyyk' => ['Grand arbre', 'croix', ['#5a3a1c', '#6f9a3f'], '<path d="M-1.6 11V1H1.6V11L4 11.8H-4Z"/><circle cy="-6.4" r="4.6"/><circle cx="-4.8" cy="-2.4" r="4"/><circle cx="4.8" cy="-2.4" r="4"/>'],
        'fougere' => ['Fougère', 'disque', ['#7fae4b', '#2f5d26'], '<path class="t f" d="M0 11V-10"/>' . $feuilles],
        'honneur' => ['Feuille', 'disque', ['#24507a', '#c9d8e6'], '<path d="M0 -11.5Q9.5 -3.5 6 4.5Q4 8 0 8.6Q-4 8 -6 4.5Q-9.5 -3.5 0 -11.5Z"/><path class="v" d="M0 -7V11.5M0 -1.5L3.8 -4.4M0 -1.5L-3.8 -4.4M0 3.4L4 .6M0 3.4L-4 .6"/>'],
        'soutien' => ['Étoile portée', 'croix', ['#a03030', '#c9d8e6'], $etoile(5.4, 0, -4.4) . '<path class="t" d="M-9.5 2.5Q-8 9.5 0 9.5Q8 9.5 9.5 2.5"/><path class="t f" d="M-6 1.8Q-4.8 5.6 0 5.6Q4.8 5.6 6 1.8"/>'],
        'medecin' => ['Cœur et pouls', 'disque', ['#f1f1e8', '#3f8a78'], '<path d="M0 10.5C-15 1 -10.5 -9.5 -4.8 -9.5Q-1.5 -9.5 0 -6Q1.5 -9.5 4.8 -9.5C10.5 -9.5 15 1 0 10.5Z"/><path class="v" d="M-9 -.5H-4L-2 -4.5L1 4L3 -.5H9"/>'],
        'interprete' => ['Bulles de parole', 'croix', ['#5b3f86', '#ead9b5'], '<path d="M-10.5 -9H3V.5H-4.5L-8 4V.5H-10.5Z"/><path class="t" d="M5.5 -3H10.5V6H8.5V9.5L5 6H-2V3"/>'],
        'cohesion' => ['Anneaux liés', 'disque', ['#c26a1f', '#2b2b2b'], '<circle class="t" cy="-4" r="5.2"/><circle class="t" cx="-4.6" cy="3.8" r="5.2"/><circle class="t" cx="4.6" cy="3.8" r="5.2"/>'],
        'scout' => ['Lunette de visée', 'barrette', ['#2f5d26', '#d9c98a'], '<circle class="t" r="7"/><path class="t f" d="M0 -11V-3.4M0 11V3.4M-11 0H-3.4M11 0H3.4"/><circle r="1.4"/>'],
        'hussard' => ['Sabres croisés', 'barrette', ['#8c1f1f', '#2f5d26'], '<path class="t" d="M-8.5 8Q3 2 8 -10M8.5 8Q-3 2 -8 -10"/><path class="t f" d="M-9.5 3.6L-4.6 8.6M9.5 3.6L4.6 8.6"/>'],
        'conducteur' => ['Volant', 'disque', ['#2b2b2b', '#d6b02f'], '<circle class="t" r="9"/><circle r="2.8"/>' . $rot('<path class="t" d="M0 -2V-9"/>', 3, 180)],
        'eclaireur' => ['Boussole', 'disque', ['#2c7a8c', '#f1f1e8'], '<circle class="t f" r="10"/><path d="M4.8 -7.2L1.9 1.9L-1.9 -1.9Z"/><path class="t f" d="M-4.8 7.2L-1.9 -1.9L1.9 1.9Z"/>'],
        'hostile' => ['Montagnes', 'ecu', ['#7a7a72', '#c2502a'], '<path d="M-11 8L-3.5 -7.5L1 1.2L4 -3.4L11 8Z"/><path class="v" d="M-5.6 -3L-3.6 -1.2L-1.4 -3.2"/>'],
        // En réserve pour de futures médailles
        'eclair' => ['Éclair', 'disque', ['#d6b02f', '#1f2f5c'], '<path d="M3 -11.5L-6.5 2H-.8L-3 11.5L6.5 -2.5H.8Z"/>'],
        'aile' => ['Ailes', 'ecu', ['#4a86b8', '#f1f1e8'], '<path d="M0 -4Q-4 -9 -12 -8Q-11 -4 -8 -3Q-8 0 -5 1Q-4 4 0 5Q4 4 5 1Q8 0 8 -3Q11 -4 12 -8Q4 -9 0 -4Z"/>'],
        'flamme' => ['Flamme', 'disque', ['#c2502a', '#e0b93c'], '<path d="M1 -12Q9 -4 7 4Q5.5 10.5 0 10.5Q-5.5 10.5 -7 4Q-7.6 0 -4 -3.5Q-3.6 0 -1.4 .4Q-2.6 -6 1 -12Z"/>'],
        'phare' => ['Balise', 'etoile', ['#8c1f1f', '#c9d8e6'], '<path d="M-3 10L-1.6 -3H1.6L3 10Z"/><circle cy="-5.5" r="2.4"/><path class="t f" d="M-5 -9.5Q-8 -5.5 -5 -1.5M5 -9.5Q8 -5.5 5 -1.5"/>'],
    ];
}

/** Insigne par défaut des médailles d'origine. */
const INSIGNES_D_ORIGINE = [
    'Médaille du Commandement polyvalent' => 'commandement', 'Médaille de la Reconnaissance avancée' => 'reconnaissance',
    'Ordre de la Garde Verte' => 'garde-verte', 'Citation du Haut Commandement de la 41st' => 'citation',
    'Ruban du Service Prolongé' => 'service', 'Croix de Kashyyyk' => 'kashyyyk', 'Insigne de la Fougère' => 'fougere',
    'Feuille d\'honneur du Conseil Jedi' => 'honneur', 'Croix du Soutien Républicain' => 'soutien',
    'Insigne du Médecin de terrain' => 'medecin', 'Croix de l\'Interprète' => 'interprete', 'Insigne de la Cohésion Clonique' => 'cohesion',
    'Ruban du Scout' => 'scout', 'Ruban du Hussard' => 'hussard',
    'Insigne du Conducteur d\'élite' => 'conducteur', 'Médaille de l\'éclaireur' => 'eclaireur', 'Médaille du terrain hostile' => 'hostile',
];

/** @param array $m médaille : nom, classe, icone */
function insigne(array $m, int $taille = 64, bool $sans_ruban = false): string
{
    [$clair, $fonce, $encre] = METAUX[$m['classe']] ?? METAUX['3'];
    $def = insignes()[$m['icone'] ?? ''] ?? null;
    if ($def) {
        [, $forme, $ruban, $motif] = $def;
    } else {
        $mots = array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', $m['nom']), static fn($x) => mb_strlen($x) > 3)) ?: [$m['nom']];
        $ini = mb_strtoupper(implode('', array_map(static fn($x) => mb_substr($x, 0, 1), array_slice($mots, -2))));
        $teintes = ['#8c1f1f', '#1f2f5c', '#2f5d26', '#5b3f86', '#2c7a8c', '#c26a1f', '#e0b93c', '#f1f1e8', '#2b2b2b', '#6a4526'];
        $n = crc32($m['nom']);
        $ruban = [$teintes[$n % 6], $teintes[6 + intdiv($n, 6) % 4]];
        $forme = $m['classe'] === 'ruban' ? 'barrette' : 'disque';
        $motif = '<text y="4.4" text-anchor="middle" font-size="12" font-weight="700">' . h($ini) . '</text>';
    }
    [$r1, $r2] = $ruban;
    $corps = [
        'disque' => '<circle cy="53" cx="32" r="20" fill="' . $fonce . '"/><circle cy="53" cx="32" r="16.6" fill="' . $clair . '"/>',
        'croix' => '<path d="M24 32H40L38 45L51 43V63L38 61L40 74H24L26 61L13 63V43L26 45Z" fill="' . $fonce . '"/><circle cy="53" cx="32" r="15.4" fill="' . $clair . '" stroke="' . $fonce . '" stroke-width="1.6"/>',
        'ecu' => '<path d="M13.5 34H50.5V53Q50.5 67 32 74Q13.5 67 13.5 53Z" fill="' . $fonce . '"/><path d="M17 37.4H47V53Q47 64.4 32 70.4Q17 64.4 17 53Z" fill="' . $clair . '"/>',
    ];
    if ($forme === 'etoile') {
        $p = [];
        for ($k = 0; $k < 32; $k++) {
            $d = $k % 2 ? 18 : 21.5;
            $p[] = round(32 + $d * cos(M_PI * $k / 16), 1) . ',' . round(53 + $d * sin(M_PI * $k / 16), 1);
        }
        $corps['etoile'] = '<polygon points="' . implode(' ', $p) . '" fill="' . $fonce . '"/><circle cy="53" cx="32" r="15.6" fill="' . $clair . '"/>';
    }
    if ($forme === 'barrette') {
        // Ruban de spécialité : une barrette et sa rosette
        $dessin = '<path d="M4 24H60V56H4Z" fill="' . $r1 . '"/><path d="M10 24H16V56H10ZM48 24H54V56H48Z" fill="' . $r2 . '"/><path d="M4 24H60V56H4Z" fill="none" stroke="' . $fonce . '" stroke-width="2"/>'
            . '<circle cx="32" cy="40" r="16.5" fill="' . $fonce . '"/><circle cx="32" cy="40" r="14" fill="' . $clair . '"/>';
        $y = 40;
    } else {
        $dessin = '<path d="M17 2H47V25L32 34L17 25Z" fill="' . $r1 . '"/><path d="M28 2H36V31.6L32 34L28 31.6Z" fill="' . $r2 . '"/><path d="M20 2H22.5V28.3L20 26.8ZM41.5 2H44V26.8L41.5 28.3Z" fill="' . $r2 . '"/>' . $corps[$forme];
        $y = $forme === 'ecu' ? 52 : 53;
    }
    $cadre = $forme === 'barrette' ? '0 8 64 64' : ($sans_ruban ? '8 30 48 46' : '0 0 64 76');
    $large = $sans_ruban ? $taille : round($taille * 64 / 76);
    if ($forme === 'barrette' && !$sans_ruban) {
        $cadre = '0 2 64 76';
    }
    return '<svg class="insigne" viewBox="' . $cadre . '" width="' . $large . '" height="' . $taille . '" aria-hidden="true" focusable="false">' . $dessin
        . '<g transform="translate(32 ' . $y . ')' . ($forme === 'barrette' ? ' scale(.9)' : '') . '" fill="' . $encre . '">' . str_replace(['class="t f"', 'class="t"', 'class="v"'],
            ['fill="none" stroke="' . $encre . '" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"', 'fill="none" stroke="' . $encre . '" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"', 'fill="none" stroke="' . $clair . '" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"'], $motif) . '</g></svg>';
}
