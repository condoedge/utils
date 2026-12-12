<?php

namespace Condoedge\Utils\Kompo\Elements;

use Kompo\File;

/** Kompo's File that refuses a file over a size in the browser, before sending it: said under the field, never attached. */
class MaxSizeFile extends File
{
    public $vueComponent = 'MaxSizeFile'; // Resolves to VlMaxSizeFile

    protected function initialize($label)
    {
        parent::initialize($label);

        // Its wrapper is named vlMaxSizeFile: File's rules, that hide the browser's own picker, need vlFile
        $this->class('vlFile');
    }

    /** In MB of 1024 × 1024 bytes, as PHP and Laravel count them. */
    public function maxSize($mb, $message)
    {
        return $this->config([
            'maxSizeMb' => $mb,
            'maxSizeMessage' => $message,
        ]);
    }
}
