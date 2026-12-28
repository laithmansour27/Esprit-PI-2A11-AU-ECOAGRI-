<?php
declare(strict_types=1);

class DatabaseController extends GeneralController
{
    private const PAGE_SIZE = 50;

    private const MASKED_COLUMNS = [
        'mot_de_passe',
        'password',
        'password_hash',
        'token',
        'secret',
        'access_token',
        'refresh_token',
    ];

    public function index(): void
    {
        $user = GeneralController::requireRole(['administrateur']);
        $modules = GeneralController::availableModules($user);
        $tables = [];
        $columns = [];
        $rows = [];
        $selectedTable = isset($_GET['table']) && is_string($_GET['table'])
            ? $_GET['table']
            : '';
        $page = 1;
        $totalPages = 1;
        $totalRows = 0;
        $error = null;

        try {
            $pdo = GeneralController::connection();
            $tables = $pdo->query(
                "SELECT TABLE_NAME
                 FROM information_schema.TABLES
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_TYPE = 'BASE TABLE'
                 ORDER BY TABLE_NAME"
            )->fetchAll(PDO::FETCH_COLUMN);

            if ($selectedTable !== '' && !in_array($selectedTable, $tables, true)) {
                $error = 'La table sélectionnée n’existe pas.';
                $selectedTable = '';
            }

            if ($selectedTable !== '') {
                $columnQuery = $pdo->prepare(
                    'SELECT COLUMN_NAME, COLUMN_TYPE, COLUMN_KEY
                     FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
                     ORDER BY ORDINAL_POSITION'
                );
                $columnQuery->execute([$selectedTable]);
                $columns = $columnQuery->fetchAll();

                $quotedTable = $this->quoteIdentifier($selectedTable);
                $totalRows = (int) $pdo
                    ->query('SELECT COUNT(*) FROM ' . $quotedTable)
                    ->fetchColumn();
                $totalPages = max(1, (int) ceil($totalRows / self::PAGE_SIZE));

                $requestedPage = filter_var(
                    $_GET['page'] ?? 1,
                    FILTER_VALIDATE_INT
                );
                $page = $requestedPage !== false && $requestedPage !== null
                    ? max(1, min((int) $requestedPage, $totalPages))
                    : 1;

                $primaryKeys = array_column(
                    array_filter(
                        $columns,
                        static fn(array $column): bool => $column['COLUMN_KEY'] === 'PRI'
                    ),
                    'COLUMN_NAME'
                );
                $orderBy = $primaryKeys === []
                    ? ''
                    : ' ORDER BY ' . implode(
                        ', ',
                        array_map([$this, 'quoteIdentifier'], $primaryKeys)
                    );
                $offset = ($page - 1) * self::PAGE_SIZE;

                $rows = $pdo->query(
                    'SELECT * FROM ' . $quotedTable . $orderBy
                    . ' LIMIT ' . self::PAGE_SIZE . ' OFFSET ' . $offset
                )->fetchAll();

                foreach ($rows as &$row) {
                    foreach ($row as $columnName => &$value) {
                        if (in_array(strtolower((string) $columnName), self::MASKED_COLUMNS, true)) {
                            $value = '[masqué]';
                        } elseif (is_string($value) && strlen($value) > 300) {
                            $value = substr($value, 0, 300) . '…';
                        }
                    }
                    unset($value);
                }
                unset($row);
            }
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $error = 'Impossible de consulter les tables de la base.';
        }

        $this->render(
            'database/index',
            compact(
                'user',
                'modules',
                'tables',
                'columns',
                'rows',
                'selectedTable',
                'page',
                'totalPages',
                'totalRows',
                'error'
            ) + [
                'title' => 'Explorateur de la base',
                'currentPage' => 'database',
            ],
            'private'
        );
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
