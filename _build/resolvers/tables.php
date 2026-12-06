<?php
/** @var xPDOTransport $transport */
/** @var array $options */

if (!$transport->xpdo || !in_array($options[xPDOTransport::PACKAGE_ACTION] ?? null, [
    xPDOTransport::ACTION_INSTALL,
    xPDOTransport::ACTION_UPGRADE,
], true)) {
    return true;
}

$modx = $transport->xpdo;
if (!$modx->addPackage('prettytags', MODX_CORE_PATH . 'components/prettytags/model/')) {
    return false;
}

$table = trim($modx->getTableName('prettyTagsItem'), chr(96));
$statement = $modx->query('SHOW TABLES');
if (!$statement) {
    return false;
}

if (in_array($table, $statement->fetchAll(PDO::FETCH_COLUMN), true)) {
    return true;
}

return $modx->getManager()->createObjectContainer('prettyTagsItem');
