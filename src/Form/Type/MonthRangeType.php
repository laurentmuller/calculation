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
use App\Utils\DateUtils;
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
class MonthRangeType extends AbstractType
{
    private const string FROM_FORMAT = 'Y-m-01';
    private const string TO_FORMAT = 'Y-m-t';

    private ?array $choices = null;

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->get('from')->addModelTransformer($this->createModelTransformer(self::FROM_FORMAT, '00:00:00'));
        $builder->get('to')->addModelTransformer($this->createModelTransformer(self::TO_FORMAT, '23:59:59'));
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
            'compare_message' => 'month_range.from_date',
            'data_class' => MonthRange::class,
            'options' => [
                'expanded' => true,
                'choice_translation_domain' => false,
            ],
            'from_options' => [
                'property_path' => 'from',
                'label' => 'chart.period.fields.from',
            ],
            'to_options' => [
                'property_path' => 'to',
                'label' => 'chart.period.fields.to',
            ],
        ]);

        $resolver->setNormalizer(
            'from_options',
            fn (Options $options, array $value): array => $this->mergeChoices($options, $value, 0)
        );

        $resolver->setNormalizer(
            'to_options',
            fn (Options $options, array $value): array => $this->mergeChoices($options, $value, 1)
        );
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

    private function createModelTransformer(string $format, string $suffix): CallbackTransformer
    {
        return new CallbackTransformer(
            static fn (DatePoint $value): string => $value->format($format),
            static fn (string $value): DatePoint => new DatePoint($value . ' ' . $suffix)
        );
    }

    /**
     * @param Options<array> $options
     *
     * @return iterable<DatePoint>
     */
    private function getDates(Options $options): iterable
    {
        $minDate = $this->getFirstDayOfMonth($options['min_date']);
        $maxDate = $this->getFirstDayOfMonth($options['max_date']);
        while ($minDate <= $maxDate) {
            yield $minDate;
            $minDate = DateUtils::modify($minDate, '1 month');
        }
        // while ($maxDate >= $minDate) {
        //  yield $maxDate;
        //  $maxDate = DateUtils::modify($maxDate, '-1 month');
        //  }
    }

    private function getFirstDayOfMonth(DatePoint $date): DatePoint
    {
        return DateUtils::modify($date, 'first day of this month 00:00:00');
    }

    /**
     * @param Options<array> $options
     */
    private function mergeChoices(Options $options, array $value, int $index): array
    {
        if (null === $this->choices) {
            $minChoices = [];
            $maxChoices = [];
            foreach ($this->getDates($options) as $date) {
                $year = $date->format('Y');
                $label = FormatUtils::formatDate($date, pattern: 'MMM yyyy');
                $minChoices[$year][$label] = $date->format(self::FROM_FORMAT);
                $maxChoices[$year][$label] = $date->format(self::TO_FORMAT);
            }
            $this->choices = [$minChoices, $maxChoices];
        }

        return \array_merge(['choices' => $this->choices[$index]], $value);
    }
}
