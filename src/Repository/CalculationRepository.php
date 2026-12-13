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

namespace App\Repository;

use App\Entity\Calculation;
use App\Entity\CalculationState;
use App\Model\CalculationDto;
use App\Model\CalendarValue;
use App\Model\DateRange;
use App\Model\MonthChartData;
use App\Model\MonthChartDataItem;
use App\Model\MonthRange;
use App\Traits\MarginBelowFilterTrait;
use App\Utils\DateUtils;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\DatePointType;
use Symfony\Bridge\Doctrine\Types\DayPointType;
use Symfony\Component\Clock\DatePoint;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Repository for calculation entity.
 *
 * @extends AbstractRepository<Calculation>
 *
 * @phpstan-type CalculationItemEntry = array{
 *        description: string,
 *        quantity: float,
 *        price: float,
 *        count: int}
 * @phpstan-type CalculationItemType = array{
 *        id: int,
 *        date: DatePoint,
 *        stateCode: string,
 *        customer: string,
 *        description: string,
 *        items: CalculationItemEntry[]}
 * @phpstan-type PivotType = array{
 *        calculation_id: int,
 *        calculation_date: DatePoint,
 *        calculation_overall_margin: float,
 *        calculation_overall_total: float,
 *        state_code: string,
 *        group_code: string,
 *        category_code: string,
 *        item_description: string,
 *        item_price: float,
 *        item_quantity: float,
 *        item_total: float,
 *        item_overall: float}
 */
class CalculationRepository extends AbstractRepository
{
    use MarginBelowFilterTrait;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Calculation::class);
    }

    /**
     * Gets the number of calculations below the given margin.
     *
     * @param float $minMargin the minimum margin
     *
     * @return int<0, max>
     */
    public function countItemsBelow(float $minMargin): int
    {
        /** @phpstan-var int<0, max> */
        return (int) $this->enableMarginBelowFilter($minMargin)
            ->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count the number of calculations with duplicate items.
     *
     * Items are duplicate if the descriptions are equal.
     *
     * @return int<0, max>
     */
    public function countItemsDuplicate(): int
    {
        return $this->getItemsCount(
            static fn (QueryBuilder $builder): QueryBuilder => $builder
                ->groupBy('e.id', 'i.description')
                ->having('COUNT(i.id) > 1')
        );
    }

    /**
     * Count the number of calculations with empty items.
     *
     * Items are empty if the price or the quantity is equal to 0.
     *
     * @return int<0, max>
     */
    public function countItemsEmpty(): int
    {
        return $this->getItemsCount(
            static fn (QueryBuilder $builder): QueryBuilder => $builder
                ->where('i.price = 0')
                ->orWhere('i.quantity = 0')
        );
    }

    /**
     * Count the number of calculations for the given state.
     *
     * @param CalculationState $state the state to search for
     *
     * @return int the number of calculations
     */
    public function countStateReferences(CalculationState $state): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.state= :state')
            ->setParameter('state', $state->id, Types::INTEGER)
            ->getQuery()
            ->getSingleScalarResult();
    }

    #[\Override]
    public function createDefaultQueryBuilder(string $alias = self::DEFAULT_ALIAS): QueryBuilder
    {
        return parent::createDefaultQueryBuilder($alias)
            ->innerJoin($alias . '.state', self::STATE_ALIAS)
            ->addSelect(self::STATE_ALIAS);
    }

    /**
     * Gets calculations DTO for the given date range.
     *
     * @param DatePoint $from the start date (exclusive)
     * @param DatePoint $to   the end date (inclusive)
     *
     * @return CalculationDto[]
     */
    public function getByInterval(DatePoint $from, DatePoint $to): array
    {
        return $this->createCalculationDtoQueryBuilder()
            ->orderBy('c.date', \SortDirection::Descending)
            ->addOrderBy('c.id', \SortDirection::Descending)
            ->where('c.date > :from')
            ->andWhere('c.date <= :to')
            ->setParameter('from', $from, DatePointType::NAME)
            ->setParameter('to', $to, DatePointType::NAME)
            ->getQuery()
            ->getResult();
    }

    /**
     * Gets the distinct years of calculations.
     *
     * @return int[] the distinct years
     */
    public function getDistinctYears(): array
    {
        $year = 'year(e.date)';
        $builder = $this->createQueryBuilder('e')
            ->select($year)
            ->distinct()
            ->orderBy($year, \SortDirection::Ascending);

        return $builder->getQuery()->getSingleColumnResult();
    }

    /**
     * Gets the distinct years and months of calculations.
     *
     * @return CalendarValue[] the distinct years and months
     */
    public function getDistinctYearsAndMonths(): array
    {
        return $this->createQueryBuilder('c')
            ->select(\sprintf(
                'NEW %s(
                    year(c.date),
                    month(c.date)
                )',
                CalendarValue::class
            ))
            ->distinct()
            ->orderBy('c.date')
            ->getQuery()
            ->getResult();
    }

    /**
     * Gets the distinct years and week of calculations.
     *
     * @return CalendarValue[] the distinct years and weeks
     */
    public function getDistinctYearsAndWeeks(): array
    {
        return $this->createQueryBuilder('c')
            ->select(\sprintf(
                'NEW %s(
                    year(c.date),
                    week(c.date, 3)
                )',
                CalendarValue::class
            ))
            ->distinct()
            ->orderBy('c.date', \SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Gets iterable calculations DTO for export.
     *
     * @param bool $forExcel true for Excel, false for PDF
     *
     * @return iterable<CalculationDto> the iterable calculations
     */
    public function getExportEntities(bool $forExcel): iterable
    {
        return $this->createIterableQueryBuilder($forExcel)
            ->getQuery()
            ->toIterable();
    }

    /**
     * Gets calculations DTO for the given year and month.
     *
     * @param int $year  the year
     * @param int $month the month number (1 = January, 2 = February, ...)
     *
     * @return list<CalculationDto> the matching items
     */
    public function getForMonth(int $year, int $month): array
    {
        return $this->createCalendarQueryBuilder($year)
            ->andWhere('MONTH(c.date) = :month')
            ->setParameter('month', $month, Types::INTEGER)
            ->getQuery()
            ->getResult();
    }

    /**
     * Gets calculations DTO for the given year and week.
     *
     * @param int $year the year
     * @param int $week the week number (1 to 53)
     *
     * @return list<CalculationDto> the matching items
     */
    public function getForWeek(int $year, int $week): array
    {
        return $this->createCalendarQueryBuilder($year)
            ->andWhere('WEEK(c.date, 3) = :week')
            ->setParameter('week', $week, Types::INTEGER)
            ->getQuery()
            ->getResult();
    }

    /**
     * Gets calculations DTO for the given year.
     *
     * @param int $year the year
     *
     * @return list<CalculationDto> the matching items
     */
    public function getForYear(int $year): array
    {
        return $this->createCalendarQueryBuilder($year)
            ->getQuery()
            ->getResult();
    }

    /**
     * Gets iterable calculations DTO with the overall margin below the given value.
     *
     * @param float $minMargin the minimum margin in percent
     *
     * @return iterable<CalculationDto> the iterable below calculations
     */
    public function getItemsBelow(float $minMargin): iterable
    {
        return $this->enableMarginBelowFilter($minMargin)
            ->createIterableQueryBuilder(true)
            ->getQuery()
            ->toIterable();
    }

    /**
     * Find duplicate items in the calculations. Items are duplicate if the descriptions are equal.
     *
     * @param string         $orderColumn    the order column
     * @param \SortDirection $orderDirection the order direction
     *
     * @phpstan-return CalculationItemType[]
     */
    public function getItemsDuplicate(
        string $orderColumn = 'id',
        \SortDirection $orderDirection = \SortDirection::Descending
    ): array {
        $items = $this->createItemsQueryBuilder($orderColumn, $orderDirection)
            ->addSelect('count(i.id) as item_count')
            ->having('item_count > 1')
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach ($items as $item) {
            $this->updateResult($result, $item, [
                'description' => $item['item_description'],
                'count' => $item['item_count'],
            ]);
        }

        return $result;
    }

    /**
     * Find empty items in the calculations. Items are empty if the price or the quantity is equal to 0.
     *
     * @param string         $orderColumn    the order column
     * @param \SortDirection $orderDirection the order direction
     *
     * @phpstan-return CalculationItemType[]
     */
    public function getItemsEmpty(
        string $orderColumn = 'id',
        \SortDirection $orderDirection = \SortDirection::Descending
    ): array {
        $items = $this->createItemsQueryBuilder($orderColumn, $orderDirection)
            ->addSelect('i.price    as item_price')
            ->addSelect('i.quantity as item_quantity')
            ->where('i.price = 0')
            ->orWhere('i.quantity = 0')
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach ($items as $item) {
            $this->updateResult($result, $item, [
                'description' => $item['item_description'],
                'quantity' => $item['item_quantity'],
                'price' => $item['item_price'],
            ]);
        }

        return $result;
    }

    /**
     * Gets the last calculations.
     *
     * @param int            $maxResults the maximum number of calculations to retrieve (the "limit")
     * @param ?UserInterface $user       if not null, returns the user's last calculations
     */
    public function getLastCalculations(int $maxResults, ?UserInterface $user = null): array
    {
        $builder = $this->getTableQueryBuilder();
        $builder->addOrderBy('e.updatedAt', \SortDirection::Descending)
            ->addOrderBy('e.date', \SortDirection::Descending)
            ->addOrderBy('e.id', \SortDirection::Descending)
            ->setMaxResults($maxResults);
        if ($user instanceof UserInterface) {
            $identifier = $user->getUserIdentifier();
            $builder->where('e.createdBy = :identifier')
                ->orWhere('e.updatedBy = :identifier')
                ->setParameter('identifier', $identifier, Types::STRING);
        }

        return $builder->getQuery()->getArrayResult();
    }

    /**
     * Gets the minimum and maximum dates of calculations.
     */
    public function getMinMaxDates(?DatePoint $default = null): DateRange
    {
        $values = $this->createQueryBuilder('c')
            ->select('MIN(c.date) as MIN_DATE')
            ->addSelect('MAX(c.date) as MAX_DATE')
            ->getQuery()
            ->getSingleResult();

        return DateRange::instance(
            $values['MIN_DATE'] ?? $default ?? DateUtils::createDate(),
            $values['MAX_DATE'] ?? $default ?? DateUtils::createDate()
        );
    }

    /**
     * Gets the calculations grouped by years and months sorted by date in descending order.
     *
     * @param MonthRange|int $predicate a month range or a number of months to retrieve
     */
    public function getMonthChartData(MonthRange|int $predicate = 6): MonthChartData
    {
        $builder = $this->createQueryBuilder('c')
            ->select(\sprintf(
                'NEW %s(
                    COUNT(c.id),
                    ROUND(SUM(c.itemsTotal), 2),
                    ROUND(SUM(c.overallTotal), 2),
                    YEAR(c.date),
                    MONTH(c.date)
                ),
                YEAR(c.date)  AS HIDDEN year,
                MONTH(c.date) AS HIDDEN month',
                MonthChartDataItem::class
            ))
            ->groupBy('year', 'month')
            ->orderBy('year', \SortDirection::Descending)
            ->addOrderBy('month', \SortDirection::Descending);

        if (\is_int($predicate)) {
            $builder->setMaxResults($predicate);
        } else {
            $builder->where('c.date >= :from')
                ->andWhere('c.date <= :to')
                ->setParameter('from', $predicate->from, DayPointType::NAME)
                ->setParameter('to', $predicate->to, DayPointType::NAME);
        }

        $array = $builder->getQuery()->getResult();
        $items = \array_reverse($array);

        return new MonthChartData($items);
    }

    /**
     * Gets data for the pivot table.
     *
     * @param DatePoint $startDate the start date (inclusive)
     * @param DatePoint $endDate   the end date (exclusive)
     *
     * @phpstan-return PivotType[]
     */
    public function getPivot(DatePoint $startDate, DatePoint $endDate): array
    {
        $builder = $this->createQueryBuilder('e')
            // calculation
            ->select('e.id                                   AS calculation_id')
            ->addSelect('e.date                              AS calculation_date')
            ->addSelect('(e.overallTotal / e.itemsTotal) - 1 AS calculation_overall_margin')
            ->addSelect('e.overallTotal                      AS calculation_overall_total')
            // state
            ->addSelect('s.code                              AS state_code')
            // groupes
            ->addSelect('g.code                              AS group_code')
            // category
            ->addSelect('c.code                              AS category_code')
            // items
            ->addSelect('i.description                       AS item_description')
            ->addSelect('i.price                             AS item_price')
            ->addSelect('i.quantity                          AS item_quantity')
            ->addSelect('i.price * i.quantity                AS item_total')
            ->addSelect('i.price * i.quantity * g.margin     AS item_overall')
            // tables
            ->innerJoin('e.state', 's')
            ->innerJoin('e.groups', 'g')
            ->innerJoin('g.categories', 'c')
            ->innerJoin('c.items', 'i')
            // not empty
            ->where('i.quantity != 0')
            ->andWhere('i.price != 0')
            // dates
            ->andWhere('e.date >= :startDate')
            ->andWhere('e.date < :endDate')
            ->setParameter('startDate', $startDate, DayPointType::NAME)
            ->setParameter('endDate', $endDate, DayPointType::NAME);

        return $builder->getQuery()
            ->getArrayResult();
    }

    #[\Override]
    public function getSearchFields(string $field, string $alias = self::DEFAULT_ALIAS): array|string
    {
        return match ($field) {
            'date' => \sprintf("DATE_FORMAT(%s.%s, '%%d.%%m.%%Y')", $alias, $field),
            'overallMargin' => $this->getOverallMargin($alias),
            'stateId',
            'state.id' => parent::getSearchFields('id', self::STATE_ALIAS),
            'stateCode',
            'state.code' => parent::getSearchFields('code', self::STATE_ALIAS),
            'stateColor',
            'state.color' => parent::getSearchFields('color', self::STATE_ALIAS),
            'stateEditable',
            'state.editable' => parent::getSearchFields('editable', self::STATE_ALIAS),
            default => parent::getSearchFields($field, $alias),
        };
    }

    #[\Override]
    public function getSortField(string $field, string $alias = self::DEFAULT_ALIAS): string
    {
        return match ($field) {
            'overallMargin' => $this->getOverallMargin($alias),
            'stateId',
            'state_id',
            'state.id',
            'code',
            'stateCode',
            'state_code',
            'state.code' => parent::getSortField('code', self::STATE_ALIAS),
            'color',
            'stateColor',
            'state_color',
            'state.color' => parent::getSortField('color', self::STATE_ALIAS),
            'editable',
            'stateEditable',
            'state_editable',
            'state.editable' => parent::getSortField('editable', self::STATE_ALIAS),
            default => parent::getSortField($field, $alias),
        };
    }

    /**
     * Gets the query builder for the table.
     *
     * @param string $alias the entity alias
     */
    public function getTableQueryBuilder(string $alias = self::DEFAULT_ALIAS): QueryBuilder
    {
        return $this->createQueryBuilder($alias)
            ->select($alias . '.id')
            ->addSelect($alias . '.date')
            ->addSelect($alias . '.customer')
            ->addSelect($alias . '.description')
            ->addSelect($alias . '.overallTotal')
            ->addSelect($this->getOverallMargin($alias, 100) . ' as overallMargin')
            ->addSelect(self::STATE_ALIAS . '.id as stateId')
            ->addSelect(self::STATE_ALIAS . '.code as stateCode')
            ->addSelect(self::STATE_ALIAS . '.color as stateColor')
            ->addSelect(self::STATE_ALIAS . '.editable as stateEditable')
            ->innerJoin($alias . '.state', self::STATE_ALIAS);
    }

    private function createCalculationDtoQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('c')
            ->select(\sprintf(
                'NEW %s(
                    c.id,
                    c.date,
                    c.customer,
                    c.description,
                    c.itemsTotal,
                    c.overallTotal,
                    s.id,
                    s.code,
                    s.editable)',
                CalculationDto::class
            ))
            ->innerJoin('c.state', 's');
    }

    /**
     * Gets the basic query builder to search calculations for a given year.
     *
     * @param int $year the year to select
     *
     * @return QueryBuilder the query builder
     */
    private function createCalendarQueryBuilder(int $year): QueryBuilder
    {
        return $this->createCalculationDtoQueryBuilder()
            ->orderBy('c.date', \SortDirection::Ascending)
            ->addOrderBy('c.id', \SortDirection::Descending)
            ->where('YEAR(c.date) = :year')
            ->setParameter('year', $year, Types::INTEGER);
    }

    private function createItemsQueryBuilder(
        string $orderColumn = 'id',
        \SortDirection $orderDirection = \SortDirection::Descending
    ): QueryBuilder {
        $builder = $this->createQueryBuilder('e')
            // calculation
            ->select('e.id')
            ->addSelect('e.date')
            ->addSelect('e.customer')
            ->addSelect('e.description')
            // state
            ->addSelect('s.id           as stateId')
            ->addSelect('s.code         as stateCode')
            ->addSelect('s.color        as stateColor')
            ->addSelect('s.editable     as stateEditable')
            // item
            ->addSelect('i.description  as item_description')
            // join
            ->innerJoin('e.state', 's')
            ->innerJoin('e.groups', 'g')
            ->innerJoin('g.categories', 'c')
            ->innerJoin('c.items', 'i')
            // group
            ->groupBy('e.id', 's.code', 'i.description');

        // update order
        $this->updateOrder($builder, $orderColumn, $orderDirection);
        if ('id' !== $orderColumn) {
            $this->updateOrder($builder, 'id', \SortDirection::Descending);
        }

        return $builder;
    }

    /**
     * Gets the query builder for iterable calculations.
     *
     * @param bool $forExcel true for Excel, false for PDF
     */
    private function createIterableQueryBuilder(bool $forExcel): QueryBuilder
    {
        if ($forExcel) {
            return $this->createCalculationDtoQueryBuilder()
                ->orderBy('c.id', \SortDirection::Descending);
        }

        return $this->createCalculationDtoQueryBuilder()
            ->orderBy('s.editable', \SortDirection::Descending)
            ->addOrderBy('s.code', \SortDirection::Ascending)
            ->addOrderBy('c.id', \SortDirection::Descending);
    }

    /**
     * @param callable(QueryBuilder): QueryBuilder $callback
     *
     * @return int<0, max>
     */
    private function getItemsCount(callable $callback): int
    {
        $builder = $this->createQueryBuilder('e')
            ->select('e.id')
            ->innerJoin('e.groups', 'g')
            ->innerJoin('g.categories', 'c')
            ->innerJoin('c.items', 'i');
        $dql = $callback($builder)
            ->getDQL();

        $where = \sprintf('r.id in(%s)', $dql);

        /** @phpstan-var int<0, max> */
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where($where)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Gets the full order column name.
     *
     * @param string $column the order column to validate
     *
     * @return string the full order column name
     */
    private function getOrder(string $column): string
    {
        return match ($column) {
            'id',
            'date',
            'customer',
            'description' => 'e.' . $column,
            'stateCode' => 's.code',
            default => 'e.id',
        };
    }

    private function getOverallMargin(string $alias, float $divide = 1.0): string
    {
        return \sprintf(
            'IFELSE(%1$s.itemsTotal != 0, ROUND((100 * %1$s.overallTotal / %1$s.itemsTotal) - 0.5, 0) / %2$s, 0)',
            $alias,
            $divide
        );
    }

    /**
     * Update the order for the given query builder.
     *
     * @param QueryBuilder   $builder        the query builder to update
     * @param string         $orderColumn    the order column
     * @param \SortDirection $orderDirection the order direction
     */
    private function updateOrder(QueryBuilder $builder, string $orderColumn, \SortDirection $orderDirection): void
    {
        $orderColumn = $this->getOrder($orderColumn);
        $builder->addOrderBy($orderColumn, $orderDirection);
    }

    /**
     * Update the given result.
     *
     * @param array $result the result to update
     * @param array $item   the item to get values for creating a new entry result
     * @param array $values the values to add as an item entry
     */
    private function updateResult(array &$result, array $item, array $values): void
    {
        $id = $item['id'];
        $result[$id] ??= $item;
        $result[$id]['items'][] = $values;
    }
}
