<?php

declare(strict_types=1);

function openDatabase(): PDO
{
    if (!class_exists(PDO::class) || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('В PHP нужно включить расширение pdo_sqlite.');
    }

    $path = __DIR__ . '/sto.sqlite';
    if (!is_readable($path)) {
        throw new RuntimeException('Создайте базу sto.sqlite по инструкции в README.md.');
    }

    return new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
    ]);
}

function loadMechanics(PDO $database): array
{
    $statement = $database->prepare(
        'SELECT id, last_name, first_name, patronymic
         FROM mechanics
         ORDER BY last_name, first_name, id'
    );
    $statement->execute();

    $mechanics = [];
    foreach ($statement as $mechanic) {
        $mechanics[(int) $mechanic['id']] = fullName($mechanic);
    }

    return $mechanics;
}

function validateMechanic(mixed $input, array $mechanics): ?int
{
    if (!is_string($input)) {
        throw new InvalidArgumentException('Укажи один номер мастера из списка.');
    }

    $input = trim($input);
    if ($input === '') {
        return null;
    }

    $id = filter_var($input, FILTER_VALIDATE_INT);
    if ($id === false || !array_key_exists($id, $mechanics)) {
        throw new InvalidArgumentException('Укажи номер мастера из списка.');
    }

    return $id;
}

function loadCompletedWorks(PDO $database, ?int $mechanicId): array
{
    $sql = 'SELECT mechanic_id, last_name, first_name, patronymic,
                   completed_at, service_name, price_kopecks
            FROM completed_work_details';
    if ($mechanicId !== null) {
        $sql .= ' WHERE mechanic_id = :mechanic_id';
    }
    $sql .= ' ORDER BY last_name, completed_at, job_id';

    $statement = $database->prepare($sql);
    if ($mechanicId !== null) {
        $statement->bindValue(':mechanic_id', $mechanicId, PDO::PARAM_INT);
    }
    $statement->execute();

    return $statement->fetchAll();
}

function fullName(array $mechanic): string
{
    return trim($mechanic['last_name'] . ' ' . $mechanic['first_name'] . ' ' . ($mechanic['patronymic'] ?? ''));
}

function formatPrice(int $kopecks): string
{
    $rubles = number_format(intdiv($kopecks, 100), 0, ',', ' ');
    $cents = str_pad((string) ($kopecks % 100), 2, '0', STR_PAD_LEFT);

    return $rubles . ',' . $cents . ' ₽';
}

function workCells(array $work): array
{
    return [
        (string) $work['mechanic_id'],
        fullName($work),
        substr($work['completed_at'], 0, 10),
        $work['service_name'],
        formatPrice((int) $work['price_kopecks']),
    ];
}
