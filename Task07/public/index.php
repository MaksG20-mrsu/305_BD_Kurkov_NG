<?php

declare(strict_types=1);

require dirname(__DIR__) . '/database.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$mechanics = [];
$jobs = [];
$selectedId = null;
$error = null;
$ready = false;

try {
    $database = openDatabase();
    $mechanics = loadMechanics($database);
    $ready = true;
    $selectedId = validateMechanic($_GET['mechanic_id'] ?? '', $mechanics);
    $jobs = loadCompletedWorks($database, $selectedId);
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    $error = $exception->getMessage();
} catch (PDOException $exception) {
    http_response_code(500);
    error_log($exception->getMessage());
    $error = 'Не удалось прочитать данные из базы SQLite.';
} catch (RuntimeException $exception) {
    http_response_code(500);
    $error = $exception->getMessage();
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Выполненные работы СТО</title>
    <style>
        :root {
            color-scheme: light;
            font: 16px/1.55 system-ui, sans-serif;
            color: #1a2734;
            background: #f2f5f7;
        }
        body { margin: 0; }
        header { color: white; background: #17343b; border-bottom: 4px solid #509586; }
        .container { width: min(70rem, calc(100% - 2rem)); margin-inline: auto; }
        header .container { padding-block: 2rem; }
        h1 { margin: 0; font-size: clamp(1.7rem, 4vw, 2.6rem); line-height: 1.15; }
        main { padding-block: 1.5rem 3rem; }
        form { display: flex; flex-wrap: wrap; align-items: end; gap: .75rem; margin-bottom: 1.25rem; }
        label { display: grid; gap: .3rem; font-weight: 600; min-width: 0; }
        select, button { padding: .5rem .75rem; border: 1px solid #899ca2; border-radius: .3rem; font: inherit; }
        select { max-width: 100%; color: inherit; background: white; }
        button { background: #225b51; border-color: #225b51; color: white; cursor: pointer; }
        button:hover { background: #19473e; }
        :focus-visible { outline: 3px solid #235d9e; outline-offset: 3px; }
        .table-wrap { overflow-x: auto; border: 1px solid #cbd5d8; border-radius: .4rem; background: white; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: .65rem .85rem; text-align: left; }
        th { background: #e1eceb; color: #254742; }
        tbody tr + tr { border-top: 1px solid #e2e8eb; }
        tbody tr:nth-child(even) { background: #f8fafb; }
        .date, .amount { white-space: nowrap; font-variant-numeric: tabular-nums; }
        .amount { text-align: right; }
        .notice { margin: 0; padding: .9rem 1rem; border-radius: .3rem; background: white; }
        .error { color: #80291e; background: #fff4f0; border: 1px solid #e4b4a7; }
    </style>
</head>
<body>
    <header><div class="container"><h1>Выполненные работы СТО</h1></div></header>
    <main class="container">
        <?php if ($ready): ?>
            <form method="get">
                <label for="mechanic">
                    Мастер
                    <select id="mechanic" name="mechanic_id">
                        <option value="">Все мастера</option>
                        <?php foreach ($mechanics as $id => $name): ?>
                            <option value="<?= h((string) $id) ?>"<?php if ($id === $selectedId): ?> selected<?php endif; ?>><?= h($id . ' — ' . $name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit">Показать</button>
            </form>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <p class="notice error" role="alert"><?= h($error) ?></p>
        <?php elseif ($jobs === []): ?>
            <p class="notice">Выполненных работ для выбранного фильтра нет.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table aria-label="Список выполненных работ">
                    <thead>
                        <tr>
                            <th scope="col">№ мастера</th>
                            <th scope="col">ФИО</th>
                            <th scope="col">Дата работы</th>
                            <th scope="col">Услуга</th>
                            <th scope="col" class="amount">Стоимость</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($jobs as $job): ?>
                            <?php [$id, $name, $date, $service, $price] = workCells($job); ?>
                            <tr>
                                <td><?= h($id) ?></td>
                                <td><?= h($name) ?></td>
                                <td class="date"><time datetime="<?= h($date) ?>"><?= h($date) ?></time></td>
                                <td><?= h($service) ?></td>
                                <td class="amount"><?= h($price) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
