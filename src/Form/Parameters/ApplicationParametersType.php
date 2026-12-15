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

namespace App\Form\Parameters;

use App\Parameter\ApplicationParameters;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * @extends AbstractParametersType<ApplicationParameters>
 */
class ApplicationParametersType extends AbstractParametersType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);
        $builder->add('customer', CustomerParameterType::class);
        $builder->add('default', DefaultParameterType::class);
        $builder->add('product', ProductParameterType::class);
        $builder->add('security', SecurityParameterType::class);
    }

    #[\Override]
    protected function getParametersClass(): string
    {
        return ApplicationParameters::class;
    }
}
