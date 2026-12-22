<?php

/*
 * This file is part of the Calculation package.
 *
 * (c) bibi.nu <bibi@bibi.nu>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace App\Model;

use Symfony\Component\Form\Attribute\AsFormType;
use Symfony\Component\Form\Attribute\FormField;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * application/zip,
 * application/x-zip,
 * application/x-zip-compressed.
 */
#[AsFormType]
class ImportAddress
{
    #[FormField(
        type: FileType::class,
        options: [
            'label' => 'swisspost.fields.file',
            'help' => 'swisspost.helps.file',
            'attr' => [
                'accept' => 'application/zip,application/x-zip,application/x-zip-compressed',
            ],
        ]
    )]
    #[Assert\File(extensions: ['zip'])]
    public UploadedFile|string|null $file = null;

    #[FormField(
        type: CheckboxType::class,
        options: [
            'required' => false,
            'label' => 'swisspost.fields.overwrite',
            'help' => 'swisspost.helps.overwrite',
            'label_attr' => [
                'class' => 'checkbox-switch',
            ],
        ]
    )]
    public bool $overwrite = false;
}
