<?php

class prettyTags
{
    /** @var modX $modx */
    public $modx;


    /**
     * @param modX $modx
     * @param array $config
     */
    function __construct(modX &$modx, array $config = [])
    {
        $this->modx =& $modx;
        $corePath = MODX_CORE_PATH . 'components/prettytags/';
        $assetsUrl = MODX_ASSETS_URL . 'components/prettytags/';

        $this->config = array_merge([
            'corePath' => $corePath,
            'modelPath' => $corePath . 'model/',
            'processorsPath' => $corePath . 'processors/',

            'connectorUrl' => $assetsUrl . 'connector.php',
            'assetsUrl' => $assetsUrl,
            'cssUrl' => $assetsUrl . 'css/',
            'jsUrl' => $assetsUrl . 'js/',
        ], $config);

        $this->modx->addPackage('prettytags', $this->config['modelPath']);
        $this->modx->lexicon->load('prettytags:default');
    }

    public function getTagArchiveUrl()
    {
        $resourceId = $this->modx->getOption('prettytags_resource_id');
        $resource = $resourceId ? $this->modx->getObject('modResource', $resourceId) : null;
        if (!$resource) {
            return '';
        }

        $base = rtrim($this->modx->getOption('base_url', null, '/'), '/');
        $uri = trim((string) $resource->get('uri'), '/');

        return $uri !== '' ? $base . '/' . $uri . '/' : '';
    }

}