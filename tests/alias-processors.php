<?php

class TestModx
{
    public function lexicon($key)
    {
        return $key;
    }

    public function getCount($class, array $criteria)
    {
        $aliases = [12 => 'occupied', 21 => 'same-alias'];
        foreach ($aliases as $id => $alias) {
            if ($alias === $criteria['alias'] && $id !== (int) $criteria['id:!=']) {
                return 1;
            }
        }
        return 0;
    }
}

class TestTag
{
    public function get($field)
    {
        return ['id' => 21, 'name' => 'Long hair', 'alias' => 'Original Legacy Alias'][$field];
    }
}

class TestProcessor
{
    protected $modx;
    protected $object;
    public $properties;
    public $errors = [];

    public function __construct(array $properties)
    {
        $this->modx = new TestModx();
        $this->object = new TestTag();
        $this->properties = $properties;
    }

    public function getProperty($key, $default = null)
    {
        return $this->properties[$key] ?? $default;
    }

    public function setProperty($key, $value)
    {
        $this->properties[$key] = $value;
    }

    public function addFieldError($field, $message)
    {
        $this->errors[$field] = $message;
    }

    public function beforeSet()
    {
        return $this->errors === [];
    }
}

class modObjectCreateProcessor extends TestProcessor {}
class modObjectUpdateProcessor extends TestProcessor {}

$processors = dirname(__DIR__) . '/core/components/prettytags/processors/mgr/item/';
require $processors . 'create.class.php';
require $processors . 'update.class.php';

$create = prettyTagsItemCreateProcessor::class;
$update = prettyTagsItemUpdateProcessor::class;
$invalid = 'prettytags_err_alias_invalid';
$taken = 'prettytags_err_alias_taken';
$cases = [
    [$create, ['name' => 'Hair', 'alias' => ' Haircut  for LONG hair! '], 'haircut-for-long-hair', null],
    [$create, ['name' => 'стрижка на длинные волосы'], 'strijka-na-dlinnye-volosy', null],
    [$create, ['name' => 'Zero', 'alias' => '0'], '0', null],
    [$create, ['name' => 'Hair', 'alias' => '!!!'], '!!!', $invalid],
    [$create, ['name' => 'Hair', 'alias' => ['invalid']], ['invalid'], $invalid],
    [$create, ['name' => 'Hair', 'alias' => str_repeat('a', 256)], str_repeat('a', 256), $invalid],
    [$create, ['name' => 'Hair', 'alias' => 'Occupied'], 'Occupied', $taken],
    [$update, ['name' => 'Renamed'], null, null],
    [$update, ['name' => 'Renamed', 'alias' => 'Original Legacy Alias'], 'Original Legacy Alias', null],
    [$update, ['alias' => 'Next  Alias'], 'next-alias', null],
    [$update, ['alias' => ''], 'long-hair', null],
    [$update, ['alias' => 'Same Alias'], 'same-alias', null],
    [$update, ['alias' => 'Occupied'], 'Occupied', $taken],
];

foreach ($cases as $index => [$processorClass, $properties, $expectedAlias, $expectedError]) {
    $processor = new $processorClass($properties);
    if ($processor->beforeSet() !== ($expectedError === null)
        || $processor->getProperty('alias') !== $expectedAlias
        || ($processor->errors['alias'] ?? null) !== $expectedError) {
        throw new RuntimeException('Unexpected result in alias case ' . ($index + 1));
    }
}

echo count($cases) . " alias processor cases passed.\n";
