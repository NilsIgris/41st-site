<?php
// Accès à la base : requêtes préparées uniquement.
if (!defined('SITE41')) { http_response_code(404); exit; }

function db(?array $config = null): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = $config ?? config();
        $pdo = new PDO(
            'mysql:host=' . $c['db_hote'] . ';port=' . (int) $c['db_port'] . ';dbname=' . $c['db_nom'] . ';charset=utf8mb4',
            $c['db_utilisateur'],
            $c['db_mot_de_passe'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $pdo->exec("SET NAMES utf8mb4, sql_mode = 'STRICT_ALL_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
    }
    return $pdo;
}

/** Remplace {table} par le nom réel, préfixe compris. */
function sql(string $requete): string
{
    $prefixe = config()['db_prefixe'];
    return preg_replace_callback('/\{([a-z_]+)\}/', static function ($m) use ($prefixe) {
        return '`' . $prefixe . $m[1] . '`';
    }, $requete);
}

function q(string $requete, array $valeurs = []): PDOStatement
{
    $st = db()->prepare(sql($requete));
    $st->execute(array_values($valeurs));
    return $st;
}

function lignes(string $requete, array $valeurs = []): array
{
    return q($requete, $valeurs)->fetchAll();
}

function ligne(string $requete, array $valeurs = []): ?array
{
    $l = q($requete, $valeurs)->fetch();
    return $l === false ? null : $l;
}

function valeur(string $requete, array $valeurs = [])
{
    $v = q($requete, $valeurs)->fetchColumn();
    return $v === false ? null : $v;
}

function inserer(string $table, array $donnees): int
{
    $cols = array_keys($donnees);
    q('INSERT INTO {' . $table . '} (`' . implode('`, `', $cols) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')', $donnees);
    return (int) db()->lastInsertId();
}

function modifier(string $table, int $id, array $donnees): void
{
    $sets = implode(', ', array_map(static fn($c) => "`$c` = ?", array_keys($donnees)));
    q('UPDATE {' . $table . "} SET $sets WHERE id = ?", array_merge(array_values($donnees), [$id]));
}

function supprimer(string $table, int $id): void
{
    try {
        q('DELETE FROM {' . $table . '} WHERE id = ?', [$id]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            throw new ErreurMetier('Suppression impossible : cet élément est encore utilisé ailleurs sur le site.');
        }
        throw $e;
    }
}

/** Exécute une suite d'écritures en bloc : tout passe ou rien ne passe. */
function transaction(callable $f)
{
    if (db()->inTransaction()) {
        return $f();
    }
    db()->beginTransaction();
    try {
        $r = $f();
        db()->commit();
        return $r;
    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        throw $e;
    }
}
