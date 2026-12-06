<?php

define('MODX_CORE_PATH', dirname(__DIR__) . '/core/');
require MODX_CORE_PATH . 'components/prettytags/model/prettytags.class.php';

class TestRow
{
    private $fields;

    public function __construct(array $fields)
    {
        $this->fields = $fields;
    }

    public function get($key)
    {
        return $this->fields[$key] ?? null;
    }

    public function toArray()
    {
        return $this->fields;
    }
}

class TestQuery
{
    public $rowLimit = 0;
    public $sortDirection;

    public function leftJoin(...$args) {}
    public function where(...$args) {}
    public function limit($count) { $this->rowLimit = (int) $count; }
    public function sortby($field, $direction) { $this->sortDirection = $direction; }
}

class TestPrettyTags extends prettyTags
{
    public function __construct($modx)
    {
        $this->modx = $modx;
    }
}

class modX
{
    public $query;
    public $archive = 'section/tag';

    public function getService(...$args) { return new TestPrettyTags($this); }
    public function getOption($key, $options = null, $default = null)
    {
        $config = ['prettytags_resource_id' => '14', 'base_url' => '/blog/'];
        return $options[$key] ?? $config[$key] ?? $default;
    }
    public function getObject(...$args) { return $this->archive ? new TestRow(['uri' => $this->archive]) : null; }
    public function newQuery(...$args) { return $this->query = new TestQuery(); }

    public function getCollection($class, $criteria)
    {
        if ($class === 'modTemplateVarResource') {
            $rows = array_map(static function ($value) {
                return new TestRow(['value' => $value]);
            }, ['1,2', '1', '3', '3', '3']);

            return $criteria->rowLimit ? array_slice($rows, 0, $criteria->rowLimit) : $rows;
        }
        return array_filter($this->tags(), static function (TestRow $tag) use ($criteria) {
            return in_array($tag->get('id'), $criteria['id:IN'], true)
                && $tag->get('active') === ($criteria['active'] ?? $tag->get('active'));
        });
    }

    public function getIterator(...$args) { return [$this->tags()[0]]; }
    public function getChunk($tpl, $props) { return json_encode(array_intersect_key($props, array_flip(['id', 'count', 'url']))); }

    private function tags()
    {
        return [
            new TestRow(['id' => 1, 'name' => 'One', 'alias' => 'long hair', 'active' => 1]),
            new TestRow(['id' => 2, 'name' => 'Two', 'alias' => 'inactive', 'active' => 0]),
            new TestRow(['id' => 3, 'name' => 'Three', 'alias' => 'popular', 'active' => 1]),
        ];
    }
}

function runSnippet($name, modX $modx, array $scriptProperties)
{
    return require MODX_CORE_PATH . 'components/prettytags/elements/snippets/' . $name . '.php';
}

function expectSame($expected, $actual, $label)
{
    if ($expected !== $actual) {
        throw new RuntimeException($label . ': ' . var_export($actual, true));
    }
}

$modx = new modX();
$settings = ['tvId' => 6, 'sortby' => 'count', 'sortdir' => 'DESC', 'limit' => 1];
$first = runSnippet('prettyTagsCloud', $modx, $settings);
expectSame(['id' => 3, 'count' => 3, 'url' => '/blog/section/tag/popular'], json_decode($first, true),
    'The cloud counts all resources before applying the limit');

$all = runSnippet('prettyTagsCloud', $modx, ['limit' => 0] + $settings);
expectSame([
    ['id' => 3, 'count' => 3, 'url' => '/blog/section/tag/popular'],
    ['id' => 1, 'count' => 2, 'url' => '/blog/section/tag/long%20hair'],
], array_map(static function ($row) { return json_decode($row, true); }, explode("\n", $all)),
    'A second cloud call works and excludes inactive tags');

$resource = runSnippet('prettyTagsResource', $modx, ['input' => '1', 'sortdir' => 'DESC']);
expectSame('DESC', $modx->query->sortDirection, 'The resource snippet honors sortdir');
expectSame(['id' => 1, 'url' => '/blog/section/tag/long%20hair'], json_decode($resource, true),
    'The resource snippet uses the same archive URL');

$modx->archive = null;
$resource = runSnippet('prettyTagsResource', $modx, ['input' => '1', 'sortbir' => 'DESC']);
expectSame('DESC', $modx->query->sortDirection, 'The previous sortbir parameter still works');
expectSame(['id' => 1], json_decode($resource, true), 'A missing archive leaves the tag without a link');

echo "6 snippet cases passed.\n";
