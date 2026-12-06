<?php
/** @var modX $modx */
/** @var array $scriptProperties */
/** @var prettyTags $prettyTags */
$prettyTags = $modx->getService('prettyTags', 'prettyTags', MODX_CORE_PATH . 'components/prettytags/model/', $scriptProperties);
if (!$prettyTags) {
    return 'Could not load prettyTags class!';
}

$pageTagsUrl = $prettyTags->getTagArchiveUrl();

// scriptProperties
$tpl = $modx->getOption('tpl', $scriptProperties, 'Item');
$sortby = $modx->getOption('sortby', $scriptProperties, 'name');
$sortdir = $modx->getOption('sortdir', $scriptProperties, 'ASC');
$limit = $modx->getOption('limit', $scriptProperties, 10);
$outputSeparator = $modx->getOption('outputSeparator', $scriptProperties, "\n");
$toPlaceholder = $modx->getOption('toPlaceholder', $scriptProperties, false);
$tvId = $modx->getOption('tvId', $scriptProperties, '');

if(!$tvId) {
    return 'ERROR: set property `tvId` in call snippet `prettyTagsCloud`';
}

/* get TV values */
$c = $modx->newQuery('modTemplateVarResource');
// add resources to query
$c->leftJoin('modResource', 'modResource', array(
    '`modResource`.`id` = `modTemplateVarResource`.`contentId`'
));


$c->where(['tmplvarid' => $tvId]);

// show with deleted resources
if (!$modx->getOption('includeDeleted',$scriptProperties,false)) {
    $c->where(array('modResource`.`deleted' => 0));
}
// show with unpublished resources
if (!$modx->getOption('includeUnpublished',$scriptProperties,false)) {
    $c->where(array('modResource`.`published' => 1));
}

$resourceTags = $modx->getCollection('modTemplateVarResource',$c);

/* parse TV values */
$tagIdList = [];
$tvDelimiter = ',';
foreach ($resourceTags as $tag) {
    $v = $tag->get('value');
    $vs = explode($tvDelimiter,$v);
    foreach ($vs as $key) {
        $key = trim($key);
        if (empty($key)) continue;

        /* increment tag count */
        if (empty($tagIdList[$key])) {
            $tagIdList[$key] = 1;
        } else {
            $tagIdList[$key]++;
        }
    }
}

/* add props */
$tagList = [];

$tags = $tagIdList ? $modx->getCollection('prettyTagsItem', [
    'id:IN' => array_keys($tagIdList),
    'active' => 1,
]) : [];

foreach($tags as $tag){
    $url = '';
    $id = $tag->get('id');
    $alias = (string) $tag->get('alias');

    if ($pageTagsUrl !== '' && $alias !== '') {
        $url = $pageTagsUrl . rawurlencode($alias);
    }

    $tagArray = array(
        'id' => $id,
        'count' => $tagIdList[$id],
        'name' => $tag->get('name'),
        'alias' => $alias,
        'description' => $tag->get('description'),
        'active' => $tag->get('active'),
        'url' => $url,
    );

    $tagList[] = $tagArray;
}

$sortFields = ['id', 'count', 'name', 'alias', 'description', 'active'];
$sortdir = strtoupper($sortdir);
if (in_array($sortby, $sortFields, true) && in_array($sortdir, ['ASC', 'DESC'], true)) {
    $direction = $sortdir === 'DESC' ? -1 : 1;
    usort($tagList, static function (array $left, array $right) use ($sortby, $direction) {
        return $direction * ($left[$sortby] <=> $right[$sortby]);
    });
}

if ((int) $limit > 0) {
    $tagList = array_slice($tagList, 0, (int) $limit);
}

// to chunk
$list = array();
foreach ($tagList as $item) {
    $list[] = $modx->getChunk($tpl, $item);
}


// Output
$output = implode($outputSeparator, $list);
if (!empty($toPlaceholder)) {
    // If using a placeholder, output nothing and set output to specified placeholder
    $modx->setPlaceholder($toPlaceholder, $output);

    return '';
}

return $output;