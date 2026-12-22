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
use App\Attribute\IsAdmin;
use App\Model\ImportAddress;
use App\Service\SwissPostUpdater;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Controller to import Switzerland address.
 */
#[IsAdmin]
#[Route(path: '/admin', name: 'admin_')]
class ImportAddressController extends AbstractController
{
    /** The URL to download data. */
    private const string DATA_URL = 'https://www.post.ch/fr/espace-clients/services-en-ligne/zopa/adress-und-geodaten/info';

    #[GetPostRoute(path: '/import', name: 'import')]
    public function invoke(
        Request $request,
        SwissPostUpdater $updater,
        #[MapRequestPayload]
        ImportAddress $importAddress = new ImportAddress()
    ): Response {
        /** @phpstan-ignore argument.type */
        $form = $this->createForm(ImportAddress::class, $importAddress);
        if ($this->handleRequestForm($request, $form)) {
            $result = $updater->import($importAddress);

            return $this->render('admin/import_result.html.twig', [
                'result' => $result,
            ]);
        }

        return $this->render('admin/import_query.html.twig', [
            'last_import' => $this->getApplicationParameters()->getDates()->getLastImport(),
            'data_url' => self::DATA_URL,
            'form' => $form,
        ]);
    }
}
