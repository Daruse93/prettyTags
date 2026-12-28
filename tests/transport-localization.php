<?php
// Disposable CI site only. Install the old transport, seed one tag, upgrade to
// the new transport, then verify the exact installed lexicon and assets.
if (PHP_SAPI !== 'cli' || count($argv) !== 5) {
    throw new RuntimeException('Usage: php tests/transport-localization.php SITE OLD_ZIP NEW_ZIP prepare|verify');
}
[, $site, $oldZip, $newZip, $phase] = $argv;
if (!is_file($site . '/config.core.php') || !in_array($phase, ['prepare', 'verify'], true)) {
    throw new RuntimeException('Invalid disposable test site');
}
define('MODX_API_MODE', true);
$_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'] = '127.0.0.1';
require $site . '/config.core.php';
$isV3 = is_file(MODX_CORE_PATH . 'src/Revolution/modX.php');
if ($isV3) {
    require MODX_CORE_PATH . 'vendor/autoload.php';
    $modx = new MODX\Revolution\modX();
    $packageClass = MODX\Revolution\Transport\modTransportPackage::class;
    $settingClass = MODX\Revolution\modSystemSetting::class;
} else {
    require MODX_CORE_PATH . 'model/modx/modx.class.php';
    $modx = new modX();
    $packageClass = 'transport.modTransportPackage';
    $settingClass = 'modSystemSetting';
}
$modx->initialize('mgr');
if ($modx->query('SELECT DATABASE()')->fetchColumn() !== 'modx') {
    throw new RuntimeException('Not the isolated CI database');
}
$modx->setLogTarget('ECHO');
$modx->setLogLevel($modx::LOG_LEVEL_ERROR);
$install = static function (string $zip, int $patch) use ($modx, $packageClass): void {
    $signature = 'prettytags-1.0.' . $patch . '-pl';
    if (!is_file($zip) || !copy($zip, MODX_CORE_PATH . 'packages/' . $signature . '.transport.zip')) {
        throw new RuntimeException('Cannot stage ' . $signature);
    }
    $package = $modx->getObject($packageClass, ['signature' => $signature]);
    if (!$package) {
        $package = $modx->newObject($packageClass);
        $package->set('signature', $signature);
        $package->fromArray([
            'source' => $signature . '.transport.zip',
            'package_name' => 'prettytags',
            'version_major' => 1, 'version_minor' => 0, 'version_patch' => $patch,
            'release' => 'pl', 'release_index' => 0,
            'workspace' => 1, 'state' => 1, 'created' => date('Y-m-d H:i:s'),
        ]);
        if (!$package->save()) {
            throw new RuntimeException('Cannot register ' . $signature);
        }
    }
    if (!$package->install() || !$package->get('installed')) {
        throw new RuntimeException('Cannot install ' . $signature);
    }
    $modx->getCacheManager()->refresh();
    echo "Installed $signature\n";
};
$assert = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
if ($phase === 'prepare') {
    $install($oldZip, 5);
    $assert($modx->addPackage('prettytags', MODX_CORE_PATH . 'components/prettytags/model/'), 'Cannot load model');
    $tag = $modx->newObject('prettyTagsItem');
    $tag->fromArray(['name' => 'CI tag', 'alias' => 'ci-tag', 'active' => 1]);
    $assert($tag->save(), 'Cannot create CI tag');
    $setting = $modx->getObject($settingClass, ['key' => 'prettytags_resource_id']);
    $assert((bool) $setting, 'Missing archive setting');
    $setting->set('value', '123');
    $assert($setting->save(), 'Cannot set archive setting');
    file_put_contents($site . '/ci-tag-id.txt', (string) $tag->get('id'));
    $install($newZip, 6);
} else {
    $assert($modx->addPackage('prettytags', MODX_CORE_PATH . 'components/prettytags/model/'), 'Cannot load upgraded model');
    $id = (int) file_get_contents($site . '/ci-tag-id.txt');
    $tag = $modx->getObject('prettyTagsItem', $id);
    $assert($id > 0 && $tag && $tag->get('name') === 'CI tag' && $tag->get('alias') === 'ci-tag', 'Tag ID/content changed');
    $setting = $modx->getObject($settingClass, ['key' => 'prettytags_resource_id']);
    $assert($setting && (string) $setting->get('value') === '123', 'Archive setting was overwritten');
    $pkg = $modx->getObject($packageClass, ['signature' => 'prettytags-1.0.6-pl']);
    $assert($pkg && (bool) $pkg->get('installed'), 'Updated package not registered');
    foreach (['en' => ['Yes', 'No'], 'ru' => ['Да', 'Нет']] as $locale => [$yes, $no]) {
        $modx->lexicon->load($locale . ':prettytags:default');
        $assert($modx->lexicon->process('prettytags_field_yes', [], $locale) === $yes, 'Incorrect installed yes lexicon: ' . $locale);
        $assert($modx->lexicon->process('prettytags_field_no', [], $locale) === $no, 'Incorrect installed no lexicon: ' . $locale);
    }
    $source = dirname(__DIR__);
    foreach (['assets/components/prettytags/js/mgr/widgets/items.names.js', 'assets/components/prettytags/js/mgr/widgets/items.windows.js', 'core/components/prettytags/lexicon/en/default.inc.php', 'core/components/prettytags/lexicon/ru/default.inc.php', 'core/components/prettytags/lexicon/en/properties.inc.php'] as $path) {
        $assert(hash_file('sha256', $site . '/' . $path) === hash_file('sha256', $source . '/' . $path), 'Installed file differs: ' . $path);
    }
    echo "Verified upgraded transport, unchanged tag/setting, installed EN/RU lexicons and exact assets.\n";
}
