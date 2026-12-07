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
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<MonthRange>
 */
class MonthRangeType extends AbstractType
{
    private const string FROM_FORMAT = 'Y-m-01';
    private const string TO_FORMAT = 'Y-m-t';

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('from', HiddenType::class)
            ->add('to', HiddenType::class);
        $builder->get('from')->addModelTransformer(
            $this->createModelTransformer(self::FROM_FORMAT, '00:00:00')
        );
        $builder->get('to')->addModelTransformer(
            $this->createModelTransformer(self::TO_FORMAT, '23:59:59')
        );
    }

    #[\Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $dates = $this->buildDates($options);
        $years = \array_reverse(\array_keys($dates));
        $view->vars['dates'] = $dates;
        $view->vars['years'] = $years;
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired(['min_date', 'max_date'])
            ->setAllowedTypes('min_date', DatePoint::class)
            ->setAllowedTypes('max_date', DatePoint::class)
            ->setDefaults([
                'data_class' => MonthRange::class,
            ]);
    }

    public static function formatMonthYear(DatePoint $date): string
    {
        return FormatUtils::formatDate($date, pattern: 'MMMM yyyy');
    }

    private function buildDates(array $options): array
    {
        $values = [];
        foreach ($this->getDates($options) as $date) {
            $year = DateUtils::getYear($date);
            $values[$year][] = [
                'label' => $this->formatMonth($date),
                'title' => self::formatMonthYear($date),
                'year' => $year,
                'month' => DateUtils::getMonth($date),
                'min' => $date->format(self::FROM_FORMAT),
                'max' => $date->format(self::TO_FORMAT),
            ];
        }

        return $values;
    }

    private function createModelTransformer(string $format, string $suffix): CallbackTransformer
    {
        return new CallbackTransformer(
            static fn (DatePoint $value): string => $value->format($format),
            static fn (string $value): DatePoint => new DatePoint($value . ' ' . $suffix)
        );
    }

    private function formatMonth(DatePoint $date): string
    {
        return FormatUtils::formatDate($date, pattern: 'MMMM');
    }

    /**
     * @return iterable<DatePoint>
     */
    private function getDates(array $options): iterable
    {
        $minDate = $this->getFirstDayOfMonth($options['min_date']);
        $maxDate = $this->getFirstDayOfMonth($options['max_date']);
        while ($minDate <= $maxDate) {
            yield $minDate;
            $minDate = DateUtils::modify($minDate, '1 month');
        }
    }

    private function getFirstDayOfMonth(DatePoint $date): DatePoint
    {
        return DateUtils::modify($date, 'first day of this month 00:00:00');
    }
}
