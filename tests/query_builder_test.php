<?php
// QueryBuilder: joins, IN, OR groups, subqueries, conditional sums, COALESCE, aggregates, bulk update/delete, IDs, and safety.
require __DIR__ . '/../vendor/autoload.php';
spl_autoload_register(function ($c) { $f = __DIR__ . '/../' . str_replace('\\', '/', ltrim($c, '\\')) . '.php'; if (is_file($f)) require_once $f; });
use Sphp\Core\Models;
use Sphp\Core\QueryBuilder;

$db = new Sphp\Core\Database(['connection' => 'sqlite', 'database' => ':memory:']);
$make = fn (string $table) => new QueryBuilder($db, $table);
$db->query('CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, role TEXT)');
$db->query('CREATE TABLE posts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INT, score INT, status TEXT, opens_at TEXT, closes_at TEXT, created_at TEXT)');
$id1 = $make('users')->insert(['name' => 'Ana', 'role' => 'user']);
$id2 = $make('users')->insert(['name' => 'Bo', 'role' => 'teacher']);
$id3 = $make('users')->insert(['name' => 'Cy', 'role' => null]);
assert($id1 === 1 && $id2 === 2 && $id3 === 3, 'insert() returns new row ID');

// Models::create() returns new row ID
$model = new class($db) extends Models {
    protected $table = 'users';
    protected $fillables = ['name', 'role'];
};
$id4 = $model->performCreate(['name' => 'Di', 'role' => 'user']);
assert($id4 === 4, 'Models::create() returns new row ID');
$make('users')->where('id', $id4)->delete();

foreach ([
    [1, 5, 'graded', null, null, '2026-01-05 10:00:00'],
    [1, 7, 'submitted', '2026-01-02 09:00:00', '2026-01-10 09:00:00', '2026-01-01 09:00:00'],
    [2, 9, 'graded', '2026-01-03 09:00:00', '2030-01-01 09:00:00', '2026-01-03 09:00:00'],
] as [$u, $s, $st, $o, $c, $cr]) {
    $make('posts')->insert(['user_id' => $u, 'score' => $s, 'status' => $st, 'opens_at' => $o, 'closes_at' => $c, 'created_at' => $cr]);
}

$rows = $make('posts p')->select('p.score', 'u.name')->join('users u', 'u.id', '=', 'p.user_id')->where('u.role', 'user')->orderBy('p.score', 'desc')->get();
assert(array_column($rows, 'score') === [7, 5] && $rows[0]['name'] === 'Ana', 'join + where + order');
assert($make('posts')->whereIn('user_id', [2])->count() === 1 && $make('posts')->whereIn('user_id', [])->count() === 0, 'whereIn, empty IN matches nothing');
assert($make('posts')->count('user_id', true) === 2, 'count distinct');
assert($make('posts')->whereAny(fn ($w) => $w->whereNull('closes_at')->where('closes_at', '>=', '2029-01-01'))->count() === 2, 'OR group');
assert($make('posts')->sum('score') === 21.0 && $make('posts')->where('user_id', 1)->avg('score') === 6.0, 'sum/avg');
assert($make('posts')->where('user_id', 99)->avg('score') === null, 'avg of nothing is null');
$g = $make('posts')->select('user_id', 'COUNT(*) AS n')->groupBy('user_id')->orderBy('user_id')->get();
assert(array_column($g, 'n', 'user_id') === [1 => 2, 2 => 1], 'group by');
assert($make('users')->whereIn('id', [1, 2])->pluck('name', 'id') === [1 => 'Ana', 2 => 'Bo'] && $make('users')->where('id', 2)->value('name') === 'Bo', 'pluck/value');

// Correlated subquery in SELECT + parameter ordering (select params -> join params -> where params)
$withSub = $make('users u')
    ->select('u.id', 'u.name')
    ->selectSub($make('posts p')->select('COUNT(*)')->whereColumn('p.user_id', '=', 'u.id')->where('p.status', 'graded'), 'graded_n')
    ->selectSub($make('posts p')->selectCoalesce('SUM(p.score)', 0, 's')->whereColumn('p.user_id', '=', 'u.id'), 'total_score')
    ->whereIn('u.id', [1, 2, 3])
    ->orderBy('u.id')
    ->get();
assert(array_column($withSub, 'graded_n', 'id') === [1 => 1, 2 => 1, 3 => 0], 'selectSub with bound params');
assert(array_column($withSub, 'total_score', 'id') === [1 => 12, 2 => 9, 3 => 0], 'selectSub with selectCoalesce');

// whereExists / whereNotExists
$noPosts = $make('users u')->whereNotExists($make('posts p')->whereColumn('p.user_id', '=', 'u.id'))->pluck('u.name');
assert($noPosts === ['Cy'], 'whereNotExists finds users without posts');
$hasGraded = $make('users u')->whereExists($make('posts p')->whereColumn('p.user_id', '=', 'u.id')->where('p.status', 'graded'))->orderBy('u.id')->pluck('u.name');
assert($hasGraded === ['Ana', 'Bo'], 'whereExists with bound param');

// Conditional sums (selectSumWhere)
$sums = $make('posts p')
    ->selectSumWhere(fn ($w) => $w->where('p.status', 'graded'), 'graded')
    ->selectSumWhere(fn ($w) => $w->whereIn('p.status', ['graded', 'submitted']), 'all_counted')
    ->first();
assert((int) $sums['graded'] === 2 && (int) $sums['all_counted'] === 3, 'selectSumWhere');

// COALESCE in ORDER BY and SELECT + selectDate
$ordered = $make('posts')->orderByCoalesce(['opens_at', 'created_at'], 'ASC')->pluck('score');
assert($ordered === [7, 9, 5], 'orderByCoalesce');
$roles = $make('users')->selectCoalesce('role', 'user', 'role')->addSelect('COUNT(*) AS n')->groupBy('role')->get();
assert(count($roles) === 3 || array_sum(array_column($roles, 'n')) === 3, 'selectCoalesce + addSelect');
$byDay = $make('posts')->selectDate('created_at', 'd')->addSelect('COUNT(*) AS n')->groupBy('d')->orderBy('d')->get();
assert(array_column($byDay, 'n', 'd') === ['2026-01-01' => 1, '2026-01-03' => 1, '2026-01-05' => 1], 'selectDate');

// Multi-condition LEFT JOIN callback with bound param + outer WHERE
$lj = $make('users u')
    ->select('u.name', 'p.score')
    ->leftJoin('posts p', fn ($on) => $on->whereColumn('p.user_id', '=', 'u.id')->where('p.status', 'submitted'))
    ->where('u.id', '<=', 2)
    ->orderBy('u.id')
    ->get();
assert($lj[0]['score'] === 7 && $lj[1]['score'] === null, 'leftJoin callback with bound param');

// whereIn with subquery (SELECT and DELETE)
$teacherPosts = $make('posts')->whereIn('user_id', $make('users')->select('id')->where('role', 'teacher'))->count();
assert($teacherPosts === 1, 'whereIn subquery in SELECT');

$make('posts')->where('user_id', 2)->update(['score' => 1]);
assert($make('posts')->where('user_id', 2)->value('score') === 1, 'bulk update');
$make('posts')->whereIn('user_id', $make('users')->select('id')->where('role', 'teacher'))->delete();
assert($make('posts')->count() === 2, 'bulk delete with whereIn subquery');

// Injection attempts are refused, not executed.
foreach ([
    fn () => $make('users')->where('id = 1 OR 1', 1),
    fn () => $make('users')->orderBy('name; DROP TABLE users'),
    fn () => $make('users')->orderByCoalesce(['name; DROP TABLE users']),
    fn () => $make('users')->select('name FROM users --'),
    fn () => $make('users')->selectSub($make('posts'), 'bad alias'),
    fn () => $make('users')->selectSumWhere(fn ($w) => $w->where('id', 1), 'bad;alias'),
    fn () => $make('users')->where('id', 'OR', 1),
] as $bad) {
    try { $bad(); assert(false, 'should throw'); } catch (InvalidArgumentException) {}
}
try { $make('users')->delete(); assert(false); } catch (InvalidArgumentException) {}
assert($make('users')->where('name', "x' OR '1'='1")->count() === 0, 'values are bound, never spliced');
echo "OK: query builder checks passed.\n";
