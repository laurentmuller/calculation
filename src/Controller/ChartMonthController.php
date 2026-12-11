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

namespace App\Controller;

use App\Attribute\GetPostRoute;
use App\Attribute\IndexRoute;
use App\Attribute\IsUser;
use App\Attribute\PdfRoute;
use App\Chart\MonthChart;
use App\Entity\Calculation;
use App\Enums\EntityPermission;
use App\Form\Type\MonthRangeType;
use App\Model\DateRange;
use App\Model\MonthRange;
use App\Model\TranslatableFlashMessage;
use App\Report\CalculationByMonthReport;
use App\Repository\CalculationRepository;
use App\Response\PdfResponse;
use App\Traits\RenderPdfDocumentTrait;
use App\Utils\DateUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * The controller for calculations by month chart.
 */
#[IsUser]
#[Route(path: '/chart/month', name: 'chart_month_')]
class ChartMonthController extends AbstractController
{
    use RenderPdfDocumentTrait;

    public function __construct(private readonly CalculationRepository $repository)
    {
    }

    #[IndexRoute]
    public function index(
        MonthChart $chart,
        #[MapQueryParameter(options: ['min_range' => 1, 'max_range' => 24])]
        ?int $months = null,
        #[MapQueryParameter(options: ['min_range' => 1])]
        ?int $year = null,
        #[MapQueryString]
        ?MonthRange $monthRange = null
    ): Response {
        $this->checkPermission(EntityPermission::LIST);
        $monthRange = $this->getRangeFromQuery($months, $year, $monthRange);
        $parameters = $chart->generate($monthRange);
        if (0 !== $parameters['data']->count()) {
            $this->saveMonthRange($monthRange);
        }
        $parameters['years'] = $this->repository->getDistinctYears();

        return $this->render('chart/chart_month.html.twig', $parameters);
    }

    #[PdfRoute]
    public function pdf(
        UrlGeneratorInterface $generator,
        #[MapQueryParameter(options: ['min_range' => 1, 'max_range' => 24])]
        ?int $months = null,
        #[MapQueryString]
        ?MonthRange $monthRange = null
    ): PdfResponse {
        $this->checkPermission(EntityPermission::EXPORT);
        if (\is_int($months)) {
            $monthRange = $this->getRangeFromMonths($months);
        }
        $monthRange ??= $this->getRangeFromDateRange($this->getMinMaxDates());
        $monthChartData = $this->repository->getMonthChartData($monthRange);
        $report = new CalculationByMonthReport($this, $monthChartData, $generator);
        if (0 !== $monthChartData->count()) {
            $this->saveMonthRange($monthRange);
        }

        return $this->renderPdfDocument($report);
    }

    #[GetPostRoute('/period', 'period')]
    public function period(
        Request $request,
        #[MapQueryString]
        ?MonthRange $monthRange = null
    ): Response {
        $this->checkPermission(EntityPermission::LIST);

        $dateRange = $this->getMinMaxDates();
        $monthRange ??= $this->getRangeFromDateRange($dateRange);
        $form = $this->createForm(MonthRangeType::class, $monthRange, [
            'min_date' => $dateRange->from,
            'max_date' => $dateRange->to,
        ]);
        if ($this->handleRequestForm($request, $form)) {
            $message = TranslatableFlashMessage::success('chart.period.success', [
                '%from%' => MonthRangeType::formatMonthYear($monthRange->from),
                '%to%' => MonthRangeType::formatMonthYear($monthRange->to),
            ]);
            $this->addFlash($message->getType(), $message);

            return $this->redirectToRoute('chart_month_index', [
                'from' => DateUtils::formatFormDate($monthRange->from),
                'to' => DateUtils::formatFormDate($monthRange->to),
            ]);
        }

        return $this->render('chart/chart_period.html.twig', [
            'form' => $form,
        ]);
    }

    private function checkPermission(EntityPermission $permission): void
    {
        $this->denyAccessUnlessGranted($permission, Calculation::class);
    }

    private function getMinMaxDates(): DateRange
    {
        return $this->repository->getMinMaxDates();
    }

    private function getRangeFromDateRange(DateRange $dateRange): MonthRange
    {
        $defaultFrom = DateUtils::sub($dateRange->to, 'P5M');
        $from = $this->getSessionDate('chart_months_from', $defaultFrom);
        $to = $this->getSessionDate('chart_months_to', $dateRange->to);

        return MonthRange::instance($from, $to);
    }

    private function getRangeFromMonths(int $months): MonthRange
    {
        $dateRange = $this->getMinMaxDates();
        $to = DateUtils::getEndOfMonth($dateRange->to);
        $from = DateUtils::getStartOfMonth($to);
        if ($months > 1) {
            $interval = \sprintf('P%dM', $months - 1);
            $from = DateUtils::sub($from, $interval);
        }

        return MonthRange::instance($from, $to);
    }

    private function getRangeFromQuery(?int $months = null, ?int $year = null, ?MonthRange $monthRange = null): MonthRange
    {
        if (\is_int($months)) {
            return $this->getRangeFromMonths($months);
        }
        if (\is_int($year)) {
            return $this->getRangeFromYear($year);
        }
        if ($monthRange instanceof MonthRange) {
            return $monthRange;
        }

        return $this->getRangeFromDateRange($this->getMinMaxDates());
    }

    private function getRangeFromYear(int $year): MonthRange
    {
        $year = DateUtils::completYear($year);
        $from = DateUtils::getStartOfMonth(DateUtils::createDate($year . '-01-01'));
        $to = DateUtils::getEndOfMonth(DateUtils::createDate($year . '-12-31'));

        return MonthRange::instance($from, $to);
    }

    private function saveMonthRange(MonthRange $monthRange): void
    {
        $this->setSessionValue('chart_months_from', $monthRange->from);
        $this->setSessionValue('chart_months_to', $monthRange->to);
    }
}
