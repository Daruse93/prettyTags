<?php

// Exercise both shipped dictionaries and the manager's localized UI references.
$root = dirname(__DIR__);
$core = $root . '/core/components/prettytags';
$mgrJs = $root . '/assets/components/prettytags/js/mgr/widgets';

function readLexicon(string $path): array
{
    $_lang = [];
    require $path;

    return $_lang;
}

$lexicons = [];
foreach (['default', 'setting', 'properties'] as $topic) {
    $en = readLexicon($core . '/lexicon/en/' . $topic . '.inc.php');
    $ru = readLexicon($core . '/lexicon/ru/' . $topic . '.inc.php');
    if (array_diff_key($en, $ru) || array_diff_key($ru, $en)) {
        throw new RuntimeException('Lexicon key mismatch: ' . $topic);
    }
    $lexicons[$topic] = ['en' => $en, 'ru' => $ru];
}

foreach (['en' => ['Yes', 'No'], 'ru' => ['Да', 'Нет']] as $locale => [$yes, $no]) {
    $dictionary = $lexicons['default'][$locale];
    if ($dictionary['prettytags_field_yes'] !== $yes
        || $dictionary['prettytags_field_no'] !== $no) {
        throw new RuntimeException('Incorrect status labels: ' . $locale);
    }
}

foreach (['home.panel.js', 'items.names.js', 'items.windows.js'] as $file) {
    $source = file_get_contents($mgrJs . '/' . $file);
    preg_match_all("/_\\(\\s*['\"](prettytags_[a-z_]+|prettytags)['\"]\\s*\\)/", $source, $matches);
    foreach ($matches[1] as $key) {
        foreach (['en', 'ru'] as $locale) {
            if (!isset($lexicons['default'][$locale][$key])) {
                throw new RuntimeException('Missing UI key: ' . $key . ' (' . $locale . ')');
            }
        }
    }
}

$grid = file_get_contents($mgrJs . '/items.names.js');
$windows = file_get_contents($mgrJs . '/items.windows.js');
if (strpos($grid, "_('prettytags_field_yes')") === false
    || strpos($grid, "_('prettytags_field_no')") === false
    || preg_match('/>Да<|>Нет</u', $grid)
    || substr_count($windows, "boxLabel: _('prettytags_field_yes')") !== 2
    || preg_match("/boxLabel:\\s*['\"]Да['\"]/u", $windows)) {
    throw new RuntimeException('Manager status or checkbox labels bypass the lexicon');
}

if ($lexicons['default']['ru']['prettytags_menu_desc'] !== 'Управление тегами'
    || $lexicons['default']['en']['prettytags_field_description'] !== 'Description'
    || strpos($lexicons['properties']['en']['prettytags_prop_sortdir'], 'ASC or DESC') === false) {
    throw new RuntimeException('Incorrect translated descriptions');
}

echo "Manager localization checks passed for EN and RU.\n";
