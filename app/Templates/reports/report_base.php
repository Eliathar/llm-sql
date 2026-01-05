<?php
/**
 * Plantilla base genérica para informes tabulares.
 *
 * Variables esperadas:
 * - $meta array{
 *      company?: string,
 *      logo_path?: string,
 *      title: string,
 *      subtitle?: string,
 *      date_range?: string
 *   }
 * - $columns string[]
 * - $rows array[]
 *
 * Opcionalmente:
 * - $summary string|null  Resumen corto de la consulta
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($meta['title'] ?? 'Informe', ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #000;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header-logo img {
            max-height: 50px;
        }
        .header-company {
            font-size: 16px;
            font-weight: bold;
            margin-top: 5px;
        }
        .header-title {
            font-size: 15px;
            font-weight: bold;
            margin-top: 10px;
        }
        .header-subtitle {
            font-size: 12px;
            margin-top: 2px;
        }
        .header-dates {
            font-size: 11px;
            margin-top: 8px;
        }
        .summary {
            margin-top: 10px;
            font-size: 11px;
            text-align: left;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 15px;
        }
        th, td {
            border: 1px solid #999;
            padding: 3px 5px;
            text-align: left; /* TODO a la izquierda por defecto */
            white-space: nowrap;
        }
        th {
            background-color: #f0f0f0;
            font-weight: bold;
        }

        .notes-list {
            padding-left: 15px;
            margin: 0;
        }

        .footer {
            margin-top: 40px;
            font-size: 10px;
            text-align: center;
            color: #555;
        }
    </style>
</head>
<body>

<div class="header">
    <?php if (!empty($meta['logo_path'])): ?>
        <div class="header-logo">
            <img src="<?= htmlspecialchars($meta['logo_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Logo">
        </div>
    <?php endif; ?>

    <?php if (!empty($meta['company'])): ?>
        <div class="header-company">
            <?= htmlspecialchars($meta['company'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="header-title">
        <?= htmlspecialchars($meta['title'] ?? 'Informe', ENT_QUOTES, 'UTF-8') ?>
    </div>

    <?php if (!empty($meta['subtitle'])): ?>
        <div class="header-subtitle">
            <?= htmlspecialchars($meta['subtitle'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($meta['date_range'])): ?>
        <div class="header-dates">
            <?= htmlspecialchars($meta['date_range'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
</div>

<?php if (!empty($summary)): ?>
    <div class="summary">
        <strong>Resumen:</strong>
        <?= htmlspecialchars($summary, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<?php if (!empty($columns) && !empty($rows)): ?>
    <table>
        <thead>
        <tr>
            <?php foreach ($columns as $col): ?>
                <th><?= htmlspecialchars($col, ENT_QUOTES, 'UTF-8') ?></th>
            <?php endforeach; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <?php foreach ($columns as $col): ?>
                    <?php
                    $value = $row[$col] ?? '';
                    $isNote = (strtolower($col) === 'note'); // tratamiento especial
                    ?>
                    <td>
                    <?php
                        if ($isNote && !empty($value)) {
                            // Delimitadores especificos que queremos soportar
                            $delimiters = [' ? // ? ', '//', ';'];

                            $pattern = '/' . implode('|', array_map(
                                static fn($d) => preg_quote($d, '/'),
                                $delimiters
                            )) . '/';

                            $items = preg_split($pattern, (string)$value);
                            $items = array_map('trim', $items);

                            // quitar vacios
                            $items = array_filter($items, static function (string $v): bool {
                                return $v !== '';
                            });

                            // quitar "?" sueltas
                            $items = array_filter($items, static function (string $v): bool {
                                return !preg_match('/^\?+$/', $v);
                            });

                            if (!empty($items)) {
                                echo "<ul class='notes-list'>";
                                foreach ($items as $item) {
                                    echo "<li>" . htmlspecialchars($item, ENT_QUOTES, 'UTF-8') . "</li>";
                                }
                                echo "</ul>";
                            } else {
                                echo '';
                            }
                        } else {
                            echo htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
                        }
                    ?>
                    </td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p>No se han encontrado datos para mostrar en la tabla.</p>
<?php endif; ?>

<div class="footer">
    Informe generado automáticamente por el asistente IA · <?= date('d-m-Y H:i') ?>
</div>

</body>
</html>
