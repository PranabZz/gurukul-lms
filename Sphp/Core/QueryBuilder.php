<?php

namespace Sphp\Core;

/**
 * Fluent, parameterised SQL builder. Every value is bound; identifiers are checked against
 * a strict pattern, so user input can never become SQL.
 *
 *   LmsQuiz::query('q')->select('q.*', 'c.title AS course_title')
 *       ->join('lms_courses c', 'c.id', '=', 'q.course_id')
 *       ->whereIn('q.course_id', $ids)->where('q.status', 'published')
 *       ->orderByCoalesce(['q.opens_at', 'q.created_at'])->limit(6)->get();
 */
class QueryBuilder
{
    private const OPS = ['=', '!=', '<>', '<', '<=', '>', '>=', 'LIKE', 'NOT LIKE'];

    private array $columns = ['*'];
    private bool $explicitSelect = false;
    private array $selectParams = [];
    private array $joins = [];
    private array $joinParams = [];
    private array $wheres = [];
    private array $params = [];
    private array $groups = [];
    private array $orders = [];
    private int $limit = 0;
    private int $offset = 0;

    public function __construct(private Database $db, private string $table)
    {
        $this->table = self::ident($table, true);
    }

    /** Build a query directly on a table without a Model class (e.g. password_resets). */
    public static function table(string $table, ?Database $db = null): static
    {
        return new static($db ?? app('db'), $table);
    }

    /** Column or "table.column", optional "AS alias", or a whitelisted aggregate like COUNT(*) AS n. */
    private static function ident(string $s, bool $allowAlias = false): string
    {
        $s = trim($s);
        $id = '[A-Za-z_][A-Za-z0-9_]*(?:\.(?:[A-Za-z_][A-Za-z0-9_]*|\*))?|\*';
        $agg = '(?:COUNT|SUM|AVG|MIN|MAX)\((?:DISTINCT\s+)?(?:' . $id . ')\)';
        $alias = $allowAlias ? '(?:\s+(?:AS\s+)?[A-Za-z_][A-Za-z0-9_]*)?' : '';
        if (!preg_match('/^(?:' . $agg . '|' . $id . ')' . $alias . '$/i', $s)) {
            throw new \InvalidArgumentException("Invalid SQL identifier [{$s}].");
        }
        return $s;
    }

    /** Strict single identifier for column aliases (no dots, spaces or parens). */
    private static function alias(string $s): string
    {
        $s = trim($s);
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $s)) {
            throw new \InvalidArgumentException("Invalid SQL alias [{$s}].");
        }
        return $s;
    }

    private function pushSelect(string $expr, array $params = []): static
    {
        if (!$this->explicitSelect) {
            $this->columns = [];
            $this->explicitSelect = true;
        }
        $this->columns[] = $expr;
        if ($params) {
            array_push($this->selectParams, ...$params);
        }
        return $this;
    }

    public function select(string ...$columns): static
    {
        $this->columns = array_map(fn ($c) => self::ident($c, true), $columns ?: ['*']);
        $this->selectParams = [];
        $this->explicitSelect = true;
        return $this;
    }

    public function addSelect(string ...$columns): static
    {
        foreach ($columns as $c) {
            $this->pushSelect(self::ident($c, true));
        }
        return $this;
    }

    /** Correlated or scalar subquery in SELECT: ->selectSub(LmsSubmission::query('s')->select('COUNT(*)')->whereColumn('s.assignment_id', '=', 'a.id'), 'submitted'). */
    public function selectSub(self $sub, string $alias): static
    {
        return $this->pushSelect('(' . $sub->toSql() . ') AS ' . self::alias($alias), $sub->getParams());
    }

    /** Conditional row count via ANSI SQL: ->selectSumWhere(fn ($w) => $w->where('s.status', 'graded'), 'graded'). */
    public function selectSumWhere(callable $cond, string $alias): static
    {
        $inner = new static($this->db, $this->table);
        $cond($inner);
        if (!$inner->wheres) {
            throw new \InvalidArgumentException('selectSumWhere() requires at least one condition.');
        }
        return $this->pushSelect(
            'COALESCE(SUM(CASE WHEN ' . implode(' AND ', $inner->wheres) . ' THEN 1 ELSE 0 END), 0) AS ' . self::alias($alias),
            $inner->params
        );
    }

    /** COALESCE(column_or_agg, fallback) AS alias, e.g. ->selectCoalesce('role', 'user', 'role') or ->selectCoalesce('SUM(marks)', 0, 'total'). */
    public function selectCoalesce(string $expr, string|int|float $fallback, string $alias): static
    {
        if (is_int($fallback) || is_float($fallback)) {
            return $this->pushSelect('COALESCE(' . self::ident($expr) . ', ' . $fallback . ') AS ' . self::alias($alias));
        }
        return $this->pushSelect('COALESCE(' . self::ident($expr) . ', ?) AS ' . self::alias($alias), [$fallback]);
    }

    /** Date prefix substr(col, 1, 10) AS alias for daily grouping across SQLite/MySQL/PostgreSQL. */
    public function selectDate(string $column, string $alias): static
    {
        return $this->pushSelect('substr(' . self::ident($column) . ', 1, 10) AS ' . self::alias($alias));
    }

    /**
     * Join another table:
     *   ->join('lms_courses c', 'c.id', '=', 'q.course_id')
     *   ->leftJoin('lms_submissions s', fn ($on) => $on->whereColumn('s.assignment_id', '=', 'a.id')->where('s.user_id', $uid))
     */
    public function join(string $table, string|callable $left, ?string $op = null, ?string $right = null, string $type = 'INNER'): static
    {
        $tbl = self::ident($table, true);
        if (is_callable($left)) {
            $on = new static($this->db, $table);
            $left($on);
            if (!$on->wheres) {
                throw new \InvalidArgumentException('Join callback must add at least one condition.');
            }
            $this->joins[] = "{$type} JOIN {$tbl} ON " . implode(' AND ', $on->wheres);
            array_push($this->joinParams, ...$on->params);
            return $this;
        }
        if (!in_array($op, ['=', '!=', '<', '<=', '>', '>='], true)) {
            throw new \InvalidArgumentException("Invalid join operator [{$op}].");
        }
        $this->joins[] = "{$type} JOIN {$tbl} ON " . self::ident($left) . " {$op} " . self::ident((string) $right);
        return $this;
    }

    public function leftJoin(string $table, string|callable $left, ?string $op = null, ?string $right = null): static
    {
        return $this->join($table, $left, $op, $right, 'LEFT');
    }

    /** where('col', value) or where('col', '>=', value). */
    public function where(string $column, mixed $op, mixed $value = null): static
    {
        if (func_num_args() === 2) {
            [$op, $value] = ['=', $op];
        }
        $op = strtoupper((string) $op);
        if (!in_array($op, self::OPS, true)) {
            throw new \InvalidArgumentException("Invalid WHERE operator [{$op}].");
        }
        $this->wheres[] = self::ident($column) . " {$op} ?";
        $this->params[] = $value;
        return $this;
    }

    /** Compare two columns: whereColumn('s.assignment_id', '=', 'a.id'). */
    public function whereColumn(string $left, string $op, string $right): static
    {
        if (!in_array($op, ['=', '!=', '<', '<=', '>', '>='], true)) {
            throw new \InvalidArgumentException("Invalid operator [{$op}].");
        }
        $this->wheres[] = self::ident($left) . " {$op} " . self::ident($right);
        return $this;
    }

    /** IN (...) with either a value array or a subquery QueryBuilder. */
    public function whereIn(string $column, array|self $values, bool $not = false): static
    {
        if ($values instanceof self) {
            $this->wheres[] = self::ident($column) . ($not ? ' NOT IN (' : ' IN (') . $values->toSql() . ')';
            array_push($this->params, ...$values->getParams());
            return $this;
        }
        if (!$values) {
            $this->wheres[] = $not ? '1 = 1' : '1 = 0';
            return $this;
        }
        $this->wheres[] = self::ident($column) . ($not ? ' NOT IN (' : ' IN (') . implode(', ', array_fill(0, count($values), '?')) . ')';
        array_push($this->params, ...array_values($values));
        return $this;
    }

    public function whereNotIn(string $column, array|self $values): static
    {
        return $this->whereIn($column, $values, true);
    }

    public function whereExists(self $sub, bool $not = false): static
    {
        $sql = 'SELECT 1 FROM ' . $sub->table
            . ($sub->joins ? ' ' . implode(' ', $sub->joins) : '')
            . $sub->tail();
        $this->wheres[] = ($not ? 'NOT EXISTS (' : 'EXISTS (') . $sql . ')';
        array_push($this->params, ...$sub->joinParams, ...$sub->params);
        return $this;
    }

    public function whereNotExists(self $sub): static
    {
        return $this->whereExists($sub, true);
    }

    public function whereNull(string $column): static
    {
        $this->wheres[] = self::ident($column) . ' IS NULL';
        return $this;
    }

    public function whereNotNull(string $column): static
    {
        $this->wheres[] = self::ident($column) . ' IS NOT NULL';
        return $this;
    }

    /** OR-group: ->whereAny(fn ($q) => $q->whereNull('closes_at')->where('closes_at', '>=', $now)). */
    public function whereAny(callable $group): static
    {
        $inner = new static($this->db, $this->table);
        $group($inner);
        if ($inner->wheres) {
            $this->wheres[] = '(' . implode(' OR ', $inner->wheres) . ')';
            array_push($this->params, ...$inner->params);
        }
        return $this;
    }

    public function groupBy(string ...$columns): static
    {
        $this->groups = array_map(fn ($c) => self::ident($c), $columns);
        return $this;
    }

    public function orderBy(string $column, string $dir = 'ASC'): static
    {
        $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
        $this->orders[] = self::ident($column) . " {$dir}";
        return $this;
    }

    /** ORDER BY COALESCE(col1, col2, ...) ASC|DESC. */
    public function orderByCoalesce(array $columns, string $dir = 'ASC'): static
    {
        if (!$columns) {
            throw new \InvalidArgumentException('orderByCoalesce() requires at least one column.');
        }
        $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
        $cols = array_map(fn ($c) => self::ident((string) $c), $columns);
        $this->orders[] = 'COALESCE(' . implode(', ', $cols) . ") {$dir}";
        return $this;
    }

    public function limit(int $n, int $offset = 0): static
    {
        [$this->limit, $this->offset] = [max(0, $n), max(0, $offset)];
        return $this;
    }

    private function tail(): string
    {
        return ($this->wheres ? ' WHERE ' . implode(' AND ', $this->wheres) : '')
            . ($this->groups ? ' GROUP BY ' . implode(', ', $this->groups) : '')
            . ($this->orders ? ' ORDER BY ' . implode(', ', $this->orders) : '')
            . ($this->limit ? ' LIMIT ' . $this->limit . ($this->offset ? ' OFFSET ' . $this->offset : '') : '');
    }

    public function toSql(): string
    {
        return 'SELECT ' . implode(', ', $this->columns) . " FROM {$this->table}"
            . ($this->joins ? ' ' . implode(' ', $this->joins) : '') . $this->tail();
    }

    public function getParams(): array
    {
        return [...$this->selectParams, ...$this->joinParams, ...$this->params];
    }

    public function get(): array
    {
        return $this->db->query($this->toSql(), $this->getParams());
    }

    public function first(): ?array
    {
        $q = clone $this;
        $q->limit = 1;
        return $q->get()[0] ?? null;
    }

    /** One column from the first row. */
    public function value(string $column): mixed
    {
        $row = (clone $this)->select($column)->first();
        return $row ? reset($row) : null;
    }

    /** One column from every row, optionally keyed by another column. */
    public function pluck(string $column, ?string $key = null): array
    {
        $col = preg_replace('/^.*\./', '', $column);
        $rows = (clone $this)->select(...array_filter([$column, $key]))->get();
        return $key ? array_column($rows, $col, preg_replace('/^.*\./', '', $key)) : array_column($rows, $col);
    }

    private function aggregate(string $fn, string $column, bool $distinct = false): float
    {
        $q = clone $this;
        [$q->orders, $q->limit, $q->offset] = [[], 0, 0];
        $expr = $distinct ? "{$fn}(DISTINCT {$column}) AS agg" : "{$fn}({$column}) AS agg";
        return (float) ($q->select($expr)->get()[0]['agg'] ?? 0);
    }

    public function count(string $column = '*', bool $distinct = false): int
    {
        return (int) $this->aggregate('COUNT', $column, $distinct);
    }

    public function sum(string $column): float
    {
        return $this->aggregate('SUM', $column);
    }

    public function avg(string $column): ?float
    {
        $q = clone $this;
        [$q->orders, $q->limit, $q->offset] = [[], 0, 0];
        $v = $q->select("AVG({$column}) AS agg")->get()[0]['agg'] ?? null;
        return $v === null ? null : (float) $v;
    }

    public function exists(): bool
    {
        return $this->first() !== null;
    }

    /** Bulk update rows matching the wheres. Returns nothing; joins are not allowed here. */
    public function update(array $data): void
    {
        if (!$data || $this->joins) {
            throw new \InvalidArgumentException('update() needs data and no joins.');
        }
        $set = implode(', ', array_map(fn ($c) => self::ident($c) . ' = ?', array_keys($data)));
        $this->db->query("UPDATE {$this->table} SET {$set}" . $this->tail(), [...array_values($data), ...$this->params]);
    }

    /** Bulk delete rows matching the wheres. Refuses to run without a where. */
    public function delete(): void
    {
        if (!$this->wheres || $this->joins) {
            throw new \InvalidArgumentException('delete() needs at least one where and no joins.');
        }
        $this->db->query("DELETE FROM {$this->table}" . $this->tail(), $this->params);
    }

    /** Insert a row and return its new auto-increment ID. */
    public function insert(array $data): int
    {
        $cols = implode(', ', array_map(fn ($c) => self::ident($c), array_keys($data)));
        $this->db->query("INSERT INTO {$this->table} ({$cols}) VALUES (" . implode(', ', array_fill(0, count($data), '?')) . ')', array_values($data));
        return (int) $this->db->connection->lastInsertId();
    }
}
