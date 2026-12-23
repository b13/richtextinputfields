<?php

declare(strict_types=1);

namespace B13\Richtextinputfields\EventListener;

use TYPO3\CMS\RteCKEditor\Form\Element\Event\AfterPrepareConfigurationForEditorEvent;

/**
 * Add some TCA features for input fields into RTE.
 *
 * RTE can limit input based on a count, just like TCA 'max' property.
 */
class TcaToRteConfiguration
{
    private const PLUGIN_MODULE = '@b13/richtextinputfields/input-field.js';

    public function __invoke(AfterPrepareConfigurationForEditorEvent $event): void
    {
        $rteConfiguration = $event->getConfiguration();
        $fieldConfiguration = $event->getData()['parameterArray']['fieldConf']['config'] ?? [];
        $rteConfiguration = $this->setMax($rteConfiguration, $fieldConfiguration);
        $rteConfiguration = $this->addPlugin($rteConfiguration);
        $event->setConfiguration($rteConfiguration);
    }

    private function setMax(array $rteConfiguration, array $fieldConfiguration): array
    {
        $max = $fieldConfiguration['max'] ?? 0;

        if ($max > 0) {
            $rteConfiguration['wordcount']['maxCharCount'] = (int)$max;
        }

        return $rteConfiguration;
    }

    /**
     * CKEditor 5 knows neither a character limit nor "paste as plain text",
     * a small plugin takes care of both.
     */
    private function addPlugin(array $rteConfiguration): array
    {
        $needsPlugin = (bool)($rteConfiguration['forcePasteAsPlainText'] ?? false)
            || (int)($rteConfiguration['wordcount']['maxCharCount'] ?? 0) > 0;
        if (!$needsPlugin) {
            return $rteConfiguration;
        }
        foreach ($rteConfiguration['importModules'] ?? [] as $importModule) {
            if (($importModule['module'] ?? $importModule) === self::PLUGIN_MODULE) {
                return $rteConfiguration;
            }
        }
        $rteConfiguration['importModules'][] = [
            'module' => self::PLUGIN_MODULE,
            'exports' => ['InputField'],
        ];

        return $rteConfiguration;
    }
}
