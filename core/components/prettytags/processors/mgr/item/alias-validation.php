<?php

trait PrettyTagsAliasValidation
{
    protected function validateAlias($alias, $name, $tagId = 0)
    {
        if (!is_string($alias) || !is_string($name)) {
            $this->addFieldError('alias', $this->modx->lexicon('prettytags_err_alias_invalid'));
            return;
        }

        $alias = trim($alias) === '' ? $name : $alias;
        $alias = $this->normalizeAlias($alias);
        if ($alias === '' || strlen($alias) > 255) {
            $this->addFieldError('alias', $this->modx->lexicon('prettytags_err_alias_invalid'));
            return;
        }

        $criteria = ['alias' => $alias, 'id:!=' => $tagId];
        if ($this->modx->getCount($this->classKey, $criteria)) {
            $this->addFieldError('alias', $this->modx->lexicon('prettytags_err_alias_taken'));
            return;
        }

        $this->setProperty('alias', $alias);
    }

    private function normalizeAlias($value)
    {
        $value = strip_tags($value);
        $value = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
        $value = strtr($value, [
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd',
            'е' => 'e', 'ё' => 'e', 'ж' => 'j', 'з' => 'z', 'и' => 'i',
            'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n',
            'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't',
            'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c', 'ч' => 'ch',
            'ш' => 'sh', 'щ' => 'shch', 'ы' => 'y', 'э' => 'e', 'ю' => 'yu',
            'я' => 'ya', 'ъ' => '', 'ь' => '',
        ]);
        $value = preg_replace('/[^a-z0-9_]+/', '-', $value);

        return trim($value, '-_');
    }
}
