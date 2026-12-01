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

namespace App\Form\Type;

use App\Model\MonthRange;
use App\Utils\FormatUtils;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\BoundsType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<MonthRange>
 */
class MonthsBoundsType extends AbstractType
{
    private const string FROM_FORMAT = 'Y-m-01';
    private const string TO_FORMAT = 'Y-m-t';

    private ?array $choices = null;

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->get('from')->addModelTransformer(new CallbackTransformer(
            fn (DatePoint $value): string => $this->toString($value, self::FROM_FORMAT),
            fn (string $value): DatePoint => $this->toDatePoint($value, '00:00:00')
        ));

        $builder->get('to')->addModelTransformer(new CallbackTransformer(
            fn (DatePoint $value): string => $this->toString($value, self::TO_FORMAT),
            fn (string $value): DatePoint => $this->toDatePoint($value, '23:59:59')
        ));
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired(['min_date', 'max_date'])
            ->setAllowedTypes('min_date', DatePoint::class)
            ->setAllowedTypes('max_date', DatePoint::class);

        $resolver->setDefaults([
            'type' => ChoiceType::class,
            'compare' => true,
            'compare_message' => 'month_range.start_date',
            'data_class' => MonthRange::class,
            'from_options' => ['property_path' => 'from'],
            'to_options' => ['property_path' => 'to'],
        ]);

        $resolver->setNormalizer('from_options', function (Options $options, array $value): array {
            [$fromChoices] = $this->getChoices($options['min_date'], $options['max_date']);

            return \array_merge(['choices' => $fromChoices], $value);
        });
        $resolver->setNormalizer('to_options', function (Options $options, array $value): array {
            [, $toChoices] = $this->getChoices($options['min_date'], $options['max_date']);

            return \array_merge(['choices' => $toChoices], $value);
        });
    }

    public static function formatMonthYear(DatePoint $date): string
    {
        return FormatUtils::formatDate($date, pattern: 'MMMM yyyy');
    }

    #[\Override]
    public function getParent(): string
    {
        return BoundsType::class;
    }

    private function getChoices(DatePoint $minDate, DatePoint $maxDate): array
    {
        if (null === $this->choices) {
            $minChoices = [];
            $maxChoices = [];
            $minDate = $minDate->modify('first day of this month 00:00:00');
            $maxDate = $maxDate->modify('first day of this month 00:00:00');
            while ($maxDate >= $minDate) {
                $year = $maxDate->format('Y');
                $label = self::formatMonthYear($maxDate);
                $minChoices[$year][$label] = $maxDate->format(self::FROM_FORMAT);
                $maxChoices[$year][$label] = $maxDate->format(self::TO_FORMAT);
                $maxDate = $maxDate->modify('-1 month');
            }
            $this->choices = [$minChoices, $maxChoices];
        }

        return $this->choices;
    }

    private function toDatePoint(string $value, string $suffix): DatePoint
    {
        return new DatePoint($value . ' ' . $suffix);
    }

    private function toString(DatePoint $value, string $format): string
    {
        return $value->format($format);
    }
}
