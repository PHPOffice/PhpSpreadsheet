<?php

declare(strict_types=1);

if (!defined('K_PATH_FONTS')) {
    $path1 = __DIR__ . '/..'
        . '/vendor/tecnickcom/tc-lib-pdf-font';
    $realpath1 = realpath($path1);
    if ($realpath1 !== false) {
        $expectedDirectory = __DIR__ . '/' . 'tclibpdffonts';
        if (!file_exists($expectedDirectory)) {
            $expectedZip = $expectedDirectory . '.zip';
            $z = new ZipArchive();
            if ($z->open($expectedZip) === true) {
                $z->extractTo($expectedDirectory);
                $z->close();
            }
        }
        $path = realpath("$expectedDirectory/fonts");
        if ($path !== false) {
            define(
                'K_PATH_FONTS',
                $path
            );
        }
    }
}
