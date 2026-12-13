<?php
declare(strict_types=1);
require_once __DIR__ . '/entity-keys.php';

/**
 * Numeric route/session IDs remain stable. Physical keys are canonical prefixed
 * strings. Only explicitly selected prefixed databases use this adapter. No user SQL is accepted.
 */
final class EntityStore extends PDO
{
    private array $projection = [];
    private array $fields = [];
    private ?int $insertNumber = null;

    public function __construct(string $dsn, string $username, string $password, array $options)
    {
        parent::__construct($dsn, $username, $password, $options);
        $aliases = [
            'shipping_address_id' => 'addresses',
            'actor_user_id' => 'users',
            'created_by_admin_id' => 'users',
            'moderated_by_admin_id' => 'users',
            'last_status_updated_by_admin_id' => 'users'
        ];
        foreach (ENTITY_KEYS as $table => [$key])
            $aliases[$key] = $table;
        $columns = [];
        foreach (parent::query('SELECT TABLE_NAME,COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,ORDINAL_POSITION') as $row) {
            $t = $row['TABLE_NAME'];
            $c = $row['COLUMN_NAME'];
            if (!preg_match('/^[a-z0-9_]+$/D', $t . $c))
                continue;
            $name = $c;
            if (isset($aliases[$c])) {
                $target = $aliases[$c];
                $name = $target === $t ? 'id' : $c;
                $this->fields[$t][$name] = $target;
                $start = strlen(ENTITY_KEYS[$target][1]) + 1;
                $columns[$t][] = "CAST(SUBSTRING($c,$start) AS UNSIGNED) AS $name";
            } else
                $columns[$t][] = $c;
        }
        foreach (ENTITY_KEYS as $t => [$key]) {
            if (($this->fields[$t]['id'] ?? null) !== $t)
                throw new RuntimeException("Missing migrated key for $t");
        }
        foreach ($this->fields as $table => $fields)
            $this->projection[$table] = implode(',', $columns[$table]);
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return $this->insertNumber === null ? parent::lastInsertId($name) : (string) $this->insertNumber;
    }

    private function encode(string $table, string $column, mixed $value): mixed
    {
        $entity = $this->fields[$table][$column] ?? null;
        if (!$entity || $value === null)
            return $value;
        if (!is_int($value) && !(is_string($value) && ctype_digit($value)))
            throw new InvalidArgumentException('Invalid relation ID.');
        return entity_key($entity, (int) $value);
    }

    private function readSql(string $sql, array &$params): string
    {
        // Project IDs at the relation boundary so correlated subqueries, aggregates,
        // numeric sorting and joins see identical identifiers. Lock inside derived reads.
        $lock = preg_match('/\bFOR UPDATE\s*$/i', $sql) ? ' FOR UPDATE' : '';
        if ($lock && preg_match('/^SELECT (.+?) FROM (.+ JOIN .+?) WHERE (.+)$/is', $sql, $match)) {
            // For cart, inventory and order locks keep joins on indexed physical keys.
            [, $select, $joins, $where] = $match;
            preg_match_all('/(?:^|JOIN )(\w+) (\w+)\b/i', $joins, $relations, PREG_SET_ORDER);
            $tables = [];
            foreach ($relations as [, $table, $alias])
                $tables[$alias] = $table;
            $physical = static fn($m) => $m[1] . '.' . ENTITY_KEYS[$tables[$m[1]]][0];
            $joins = preg_replace_callback('/\b(\w+)\.id\b/', $physical, $joins);
            if (!preg_match('/^(\w+)\./', $where, $first))
                throw new LogicException('Unknown locking predicate.');
            $where = $this->mutationSql($tables[$first[1]], $where, $params);
            $select = preg_replace_callback('/\b(\w+)\.(\*|\w+)(?:(?: AS)? (\w+))?/i', function ($m) use ($tables) {
                [, $alias, $name] = $m;
                $table = $tables[$alias];
                if ($name === '*')
                    return preg_replace('/(?<=^|,)([a-z_]\w*)(?=,|$)|(?<=SUBSTRING\()([a-z_]\w*)/', $alias . '.$0', $this->projection[$table]);
                $entity = $this->fields[$table][$name] ?? null;
                if (!$entity)
                    return $m[0];
                $column = $name === 'id' ? ENTITY_KEYS[$table][0] : $name;
                $start = strlen(ENTITY_KEYS[$entity][1]) + 1;
                return "CAST(SUBSTRING($alias.$column,$start) AS UNSIGNED) AS " . ($m[3] ?? $name);
            }, $select);
            return "SELECT $select FROM $joins WHERE $where";
        }
        // Keep indexed single-table locking predicates on the physical keys.
        if (
            $lock && preg_match('/^SELECT ([^()]+?) FROM (\w+) (WHERE .+?) FOR UPDATE$/is', $sql, $parts)
            && isset($this->projection[$parts[2]]) && !preg_match('/\b(?:JOIN|SELECT)\b/i', $parts[3])
        ) {
            [, $select, $table, $where] = $parts;
            $where = $this->mutationSql($table, $where, $params);
            return "SELECT $select FROM (SELECT " . $this->projection[$table] . " FROM $table $where FOR UPDATE) $table FOR UPDATE";
        }
        return preg_replace_callback(
            '/\b(FROM|JOIN)\s+([a-z_]+)\b(?!\.)(?:\s+(?:AS\s+)?(?!ON\b|WHERE\b|SET\b|JOIN\b|INNER\b|LEFT\b|RIGHT\b|CROSS\b|LIMIT\b|ORDER\b|GROUP\b|FOR\b|UNION\b|HAVING\b)([a-z_][a-z_0-9]*))?/i',
            function ($m) use ($lock) {
                $table = $m[2];
                if (!isset($this->projection[$table]))
                    return $m[0];
                $alias = $m[3] ?? $table;
                return $m[1] . " (SELECT " . $this->projection[$table] . " FROM $table$lock) $alias";
            },
            $sql
        );
    }

    private function insertSql(string $table, string $sql, array &$params): string
    {
        if (!preg_match('/^(INSERT(?: IGNORE)? INTO \w+)\s*\(([^)]+)\)\s*VALUES\s*(.+)$/is', $sql, $m))
            throw new LogicException("Unsupported insert for $table");
        $cols = array_map('trim', explode(',', $m[2]));
        $parts = preg_split('/\s+ON DUPLICATE KEY UPDATE\s+/i', $m[3], 2);
        $groups = preg_split('/\)\s*,\s*\(/', substr(trim($parts[0]), 1, -1));
        $args = [];
        $offset = 0;
        $rows = [];
        foreach ($groups as $group) {
            $values = array_map('trim', explode(',', $group));
            if (count($values) !== count($cols))
                throw new LogicException("Unexpected insert shape for $table");
            if (isset(ENTITY_KEYS[$table])) {
                $key = allocate_entity_key($this, $table);
                $this->insertNumber ??= entity_number($table, $key);
                $args[] = $key;
            }
            foreach ($values as $i => $value) {
                if ($value === '?')
                    $args[] = $this->encode($table, $cols[$i], $params[$offset++]);
                elseif (isset($this->fields[$table][$cols[$i]]) && strtoupper($value) !== 'NULL')
                    throw new LogicException('Bind key values explicitly.');
            }
            $rows[] = '(' . (isset(ENTITY_KEYS[$table]) ? '?,' : '') . $group . ')';
        }
        if ($offset !== count($params))
            throw new LogicException('Unexpected parameter count.');
        if (isset(ENTITY_KEYS[$table]))
            array_unshift($cols, ENTITY_KEYS[$table][0]);
        $params = $args;
        return $m[1] . ' (' . implode(',', $cols) . ') VALUES ' . implode(',', $rows) . (isset($parts[1]) ? ' ON DUPLICATE KEY UPDATE ' . $parts[1] : '');
    }

    private function mutationSql(string $table, string $sql, array &$params): string
    {
        // All application mutations use single-table predicates and positional binds.
        $offset = 0;
        preg_match_all('/\b(\w+)\s*(?:=\s*CASE WHEN \?=1 THEN \?|(?:=|<>)\s*\?|(?:NOT\s+)?IN\s*\([\s,?]+\))|\?/i', $sql, $tokens, PREG_SET_ORDER);
        foreach ($tokens as $token) {
            $count = substr_count($token[0], '?');
            $start = str_contains($token[0], 'CASE WHEN') ? 1 : 0;
            for ($i = $start; $i < $count; $i++) {
                $params[$offset + $i] = $this->encode($table, $token[1] ?? '', $params[$offset + $i]);
            }
            $offset += $count;
        }
        if ($offset !== count($params))
            throw new LogicException('Unexpected mutation parameters.');
        return isset(ENTITY_KEYS[$table]) ? preg_replace('/\bid\b/', ENTITY_KEYS[$table][0], $sql) : $sql;
    }

    public function run(string $sql, array $params = []): PDOStatement
    {
        $sql = trim($sql);
        $own = false;
        try {
            if (preg_match('/^SELECT\b/i', $sql))
                $sql = $this->readSql($sql, $params);
            elseif (preg_match('/^(INSERT(?: IGNORE)? INTO|UPDATE|DELETE FROM)\s+(\w+)/i', $sql, $m)) {
                $table = $m[2];
                if (str_starts_with(strtoupper($m[1]), 'INSERT')) {
                    $this->insertNumber = null;
                    if (isset(ENTITY_KEYS[$table]) && !$this->inTransaction()) {
                        $this->beginTransaction();
                        $own = true;
                    }
                    if (isset($this->fields[$table]))
                        $sql = $this->insertSql($table, $sql, $params);
                } elseif (isset($this->fields[$table]))
                    $sql = $this->mutationSql($table, $sql, $params);
            } else
                throw new LogicException('Unsupported application query.');
            $stmt = parent::prepare($sql);
            $stmt->execute($params);
            if ($own)
                $this->commit();
            return $stmt;
        } catch (Throwable $e) {
            if ($own && $this->inTransaction())
                $this->rollBack();
            throw $e;
        }
    }
}
