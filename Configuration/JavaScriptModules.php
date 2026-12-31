<?php

return [
    'dependencies' => [
        'rte_ckeditor',
    ],
    // makes the module available in record editing forms
    'tags' => [
        'backend.form',
    ],
    'imports' => [
        '@b13/richtextinputfields/' => 'EXT:richtextinputfields/Resources/Public/JavaScript/',
    ],
];
