<?php

define('MODX_CORE_PATH', dirname(__DIR__) . '/core/');
require MODX_CORE_PATH . 'components/prettytags/controllers/router.class.php';

class xPDO
{
    const OPT_CACHE_PATH = 'cache_path';
}

class TestTagQuery
{
    public $stmt;
    private $criteria;

    public function where(array $criteria)
    {
        $this->criteria = $criteria;
    }

    public function limit($count) {}

    public function prepare()
    {
        $this->stmt = $this;
    }

    public function execute() {}

    public function fetchAll($mode)
    {
        return $this->criteria === ['active' => 1, 'alias' => 'long-hair'] ? [['id' => 1]] : [];
    }
}

class modX
{
    public $event;
    public $resource;
    public $forward;
    public $placeholders = [];
    public $options;

    public function __construct($cachePath)
    {
        $this->options = [
            'cache_path' => $cachePath,
            'prettytags_only_isset_tag' => true,
            'prettytags_resource_id' => '14',
            'error_page' => '40',
        ];
        $this->event = (object) ['name' => 'OnPageNotFound', 'params' => []];
    }

    public function getOption($key, $options = null, $default = null)
    {
        return $options[$key] ?? $this->options[$key] ?? $default;
    }

    public function getObject($class, $criteria)
    {
        if ($class === 'modResource' && $criteria === '14') {
            return new class($this->options['test_archive_uri'] ?? 'tag') {
                private $uri;

                public function __construct($uri)
                {
                    $this->uri = $uri;
                }

                public function get($field)
                {
                    return ['alias' => 'tag', 'uri' => $this->uri][$field];
                }
            };
        }
        if ($class === 'prettyTagsItem' && $criteria === ['alias' => 'long-hair']) {
            return (object) ['id' => 1, 'name' => 'Long hair', 'description' => 'Haircuts and styles'];
        }
        throw new RuntimeException('Unexpected getObject call for ' . $class);
    }

    public function getService($name, $class, $path)
    {
        return $name === 'prettyTags';
    }

    public function newQuery($class)
    {
        return new TestTagQuery();
    }

    public function sendForward($id, array $options = [])
    {
        $this->forward = [$id, $options];
    }

    public function addPackage($name, $path) {}

    public function setPlaceholder($key, $value)
    {
        $this->placeholders[$key] = $value;
    }
}

function runPlugin(modX $modx)
{
    require MODX_CORE_PATH . 'components/prettytags/elements/plugins/prettytags.php';
}

function expectSame($expected, $actual, $label)
{
    if ($actual !== $expected) {
        throw new RuntimeException($label . ': expected ' . var_export($expected, true)
            . ', got ' . var_export($actual, true));
    }
}

$cachePath = sys_get_temp_dir() . '/prettytags-router-test-' . bin2hex(random_bytes(8)) . '/';
if (!mkdir($cachePath, 0700)) {
    throw new RuntimeException('Could not create the test cache directory.');
}

try {
    $cases = [
        ['GET', 'tag/long-hair', true, false, '14', 'long-hair'],
        ['GET', '/tag/long-hair/', true, false, '14', 'long-hair'],
        ['HEAD', 'tag/long-hair', true, false, '14', 'long-hair'],
        ['GET', 'tag/unknown', true, false, '40', null],
        ['GET', 'tag/inactive', true, false, '40', null],
        ['GET', 'tag/unknown', false, false, '14', 'unknown'],
        ['POST', 'tag/long-hair', true, false, null, null],
        ['GET', 'old-article', true, false, null, null],
        ['GET', 'tag/long-hair', true, true, null, null],
    ];

    foreach ($cases as [$method, $path, $checkTag, $stop, $resourceId, $tag]) {
        $label = $method . ' ' . $path . ' (check=' . (int) $checkTag . ', stop=' . (int) $stop . ')';
        $modx = new modX($cachePath);
        $modx->options['prettytags_only_isset_tag'] = $checkTag;
        if ($stop) {
            $modx->event->params['stop'] = true;
        }
        $_SERVER['REQUEST_METHOD'] = $method;
        $_REQUEST = ['q' => $path];
        runPlugin($modx);
        expectSame($resourceId, $modx->forward[0] ?? null, $label . ' target resource');
        expectSame($tag, $_REQUEST['PrettyTagsRouter']['tag'] ?? null, $label . ' captured alias');
        if ($resourceId === '40') {
            expectSame('HTTP/1.1 404 Not Found', $modx->forward[1]['response_code'], $label . ' status');
        }
    }

    $modx = new modX($cachePath);
    $router = new PrettyTagsRouter($modx);
    expectSame([FastRoute\Dispatcher::NOT_FOUND], $router->getDispatcher()->dispatch('GET', '/news/long-hair'),
        'Paths outside the configured tag archive do not match its route');
    $router->clearCache();

    $modx->options['test_archive_uri'] = 'archive/tag';
    $router = new PrettyTagsRouter($modx);
    expectSame(FastRoute\Dispatcher::FOUND, $router->getDispatcher()->dispatch('GET', '/archive/tag/long-hair')[0],
        'The full URI of a nested archive is routable');
    expectSame(FastRoute\Dispatcher::FOUND, $router->getDispatcher()->dispatch('GET', '/tag/long-hair')[0],
        'The existing alias-only route stays available');
    $router->clearCache();

    $modx = new modX($cachePath);
    $modx->options['request_alias'] = 'route';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_REQUEST = ['route' => 'tag/long-hair'];
    runPlugin($modx);
    expectSame('14', $modx->forward[0] ?? null, 'The configured request alias is used');

    $modx->event->name = 'OnLoadWebDocument';
    $modx->resource = (object) ['id' => 14];
    runPlugin($modx);
    expectSame([
        'pretty_tags_id' => 1,
        'pretty_tags_name' => 'Long hair',
        'pretty_tags_description' => 'Haircuts and styles',
        'pretty_tags_alias' => 'long-hair',
    ], $modx->placeholders, 'The tag archive receives its placeholders');

    echo (count($cases) + 5) . " router cases passed.\n";
} finally {
    $cacheFile = $cachePath . PrettyTagsRouter::PRETTY_TAGS_ROUTER . '.cache.php';
    if (is_file($cacheFile)) {
        unlink($cacheFile);
    }
    rmdir($cachePath);
}
