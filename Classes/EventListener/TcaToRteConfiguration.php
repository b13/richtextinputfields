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
    private const WORD_COUNT_MODULE = '@ckeditor/ckeditor5-word-count';

    public function __invoke(AfterPrepareConfigurationForEditorEvent $event): void
    {
        $rteConfiguration = $event->getConfiguration();
        $fieldConfiguration = $event->getData()['parameterArray']['fieldConf']['config'] ?? [];
        $rteConfiguration = $this->setMax($rteConfiguration, $fieldConfiguration);
        $rteConfiguration = $this->addPlugin($rteConfiguration);
        $rteConfiguration = $this->addCounter($rteConfiguration);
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
        if ($this->hasModule($rteConfiguration, self::PLUGIN_MODULE)) {
            return $rteConfiguration;
        }
        $rteConfiguration['importModules'][] = [
            'module' => self::PLUGIN_MODULE,
            'exports' => ['InputField'],
        ];

        return $rteConfiguration;
    }

    /**
     * Not every preset loads the counter, but a limited field should always show it.
     * TYPO3 removes "wordCount" from the configuration if a preset removes the plugin.
     */
    private function addCounter(array $rteConfiguration): array
    {
        if ((int)($rteConfiguration['wordcount']['maxCharCount'] ?? 0) <= 0
            || !($rteConfiguration['wordCount']['displayCharacters'] ?? false)
            || $this->hasModule($rteConfiguration, self::WORD_COUNT_MODULE)
        ) {
            return $rteConfiguration;
        }
        $rteConfiguration['importModules'][] = [
            'module' => self::WORD_COUNT_MODULE,
            'exports' => ['WordCount'],
        ];
        $rteConfiguration['wordCount']['displayWords'] = false;

        return $rteConfiguration;
    }

    private function hasModule(array $rteConfiguration, string $module): bool
    {
        foreach ($rteConfiguration['importModules'] ?? [] as $importModule) {
            if (($importModule['module'] ?? $importModule) === $module) {
                return true;
            }
        }

        return false;
    }
}
