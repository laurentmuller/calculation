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

use App\Attribute\IsUser;
use App\Enums\Importance;
use App\Interfaces\TranslatorProviderInterface;
use App\Mime\NotificationEmail;
use App\Service\ApplicationService;
use App\Utils\StringUtils;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\String\UnicodeString;

/**
 * Controller to log and send an e-mail for CSP and permission violations.
 */
#[IsUser]
class CspReportController extends AbstractController implements TranslatorProviderInterface
{
    /** The route name. */
    public const string ROUTE_NAME = 'log_csp';

    #[Route(path: '/csp', name: self::ROUTE_NAME)]
    public function invoke(Request $request, LoggerInterface $logger, MailerInterface $mailer): Response
    {
        $content = StringUtils::trim($request->getContent());
        if (null === $content) {
            $logger->error($this->trans('notification.csp_error'));

            return new Response(status: Response::HTTP_NO_CONTENT);
        }

        try {
            $entries = StringUtils::decodeJson($content);
            if ([] !== $entries) {
                $entries = $this->mapKeysRecursive($entries);
                $logger->error($this->trans('notification.csp_title'), $entries);
                $notification = $this->createNotification($entries);
                $mailer->send($notification);
            } else {
                $logger->error($this->trans('notification.csp_error'));
            }
        } catch (\InvalidArgumentException|TransportExceptionInterface $e) {
            $logger->error($this->trans('notification.csp_error'), $this->getExceptionContext($e));
        } finally {
            return new Response(status: Response::HTTP_NO_CONTENT);
        }
    }

    public function mapKeysRecursive(array $array): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            $newKey = \is_string($key) ? $this->updateKey($key) : $key;
            if (\is_array($value)) {
                $value = $this->mapKeysRecursive($value);
            }
            $result[$newKey] = $value;
        }

        return $result;
    }

    private function createNotification(array $entries): NotificationEmail
    {
        $address = ApplicationService::getOwnerAddress();

        return NotificationEmail::instance(
            $this,
            'notification/csp_violations.html.twig',
            'notification/csp_violations.txt.twig'
        )->importance(Importance::HIGH)
            ->from($address)
            ->to($address)
            ->translatedSubject('notification.csp_title')
            ->context(['entries' => $entries])
            ->action($this->trans('index.title'), $this->getActionUrl());
    }

    private function getActionUrl(): string
    {
        return $this->generateUrl(route: self::HOME_PAGE, referenceType: UrlGeneratorInterface::ABSOLUTE_URL);
    }

    private function updateKey(string $key): string
    {
        return new UnicodeString($key)->pascal()->toString();
    }
}
