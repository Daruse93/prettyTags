<?php

require_once __DIR__ . '/alias-validation.php';

class prettyTagsItemCreateProcessor extends modObjectCreateProcessor
{
    use PrettyTagsAliasValidation;

    public $classKey = 'prettyTagsItem';

    public function beforeSet()
    {
        $this->validateAlias($this->getProperty('alias', ''), $this->getProperty('name', ''));
        return parent::beforeSet();
    }
}
return "prettyTagsItemCreateProcessor";
