<?php

require_once __DIR__ . '/alias-validation.php';

class prettyTagsItemUpdateProcessor extends modObjectUpdateProcessor
{
    use PrettyTagsAliasValidation;

    public $classKey = 'prettyTagsItem';
    public $objectType = 'prettyTagsItem';

    public function beforeSet()
    {
        $currentAlias = $this->object->get('alias');
        $alias = $this->getProperty('alias', $currentAlias);
        if ($alias !== $currentAlias) {
            $name = $this->getProperty('name', $this->object->get('name'));
            $this->validateAlias($alias, $name, $this->object->get('id'));
        }

        return parent::beforeSet();
    }
}
return "prettyTagsItemUpdateProcessor";
