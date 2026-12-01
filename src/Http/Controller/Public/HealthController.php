<?php

declare(strict_types=1);

namespace App\Http\Controller\Public;

use App\Core\Database;
use App\Core\Migrator;
use App\Core\Request;
use App\Core\Response;
use App\Core\Translator;
use App\Core\ViewRenderer;
use DateTimeImmutable;
use Throwable;

final class HealthController
{
    public function __construct(
        private readonly Database $database,
        private readonly Migrator $migrator,
        private readonly Translator $translator,
        private readonly ViewRenderer $view,
    ) {
    }

    public function index(Request $request): Response
    {
        $dbConnected = $this->database->ping();
        $versions = [];

        if ($dbConnected) {
            try {
                $versions = $this->migrator->appliedVersions();
            } catch (Throwable) {
                $versions = [];
            }
        }

        $hasSchema = in_array('001_initial_schema.sql', $versions, true);
        $hasSeed = in_array('seed:001_initial_seed.sql', $versions, true);
        $healthy = $dbConnected && $hasSchema && $hasSeed;

        return Response::json([
            'status' => $healthy ? 'ok' : 'error',
            'database' => $dbConnected ? 'connected' : 'disconnected',
            'migrations' => $versions,
            'php_version' => PHP_VERSION,
        ], $healthy ? 200 : 503);
    }

    public function home(Request $request): Response
    {
        $dbConnected = $this->database->ping();
        $versions = [];

        if ($dbConnected) {
            try {
                $versions = $this->migrator->appliedVersions();
            } catch (Throwable) {
                $versions = [];
            }
        }

        $hasSchema = in_array('001_initial_schema.sql', $versions, true);
        $hasSeed = in_array('seed:001_initial_seed.sql', $versions, true);

        $html = $this->view->render('public/smoke', [
            'pageTitle' => $this->translator->translate('app.name') . ' — ' . $this->translator->translate('blog.hero_title'),
            'dbConnected' => $dbConnected,
            'isHealthy' => $dbConnected && $hasSchema && $hasSeed,
            'migrations' => $versions,
            'sampleDate' => $this->translator->formatDate(new DateTimeImmutable('2026-12-01')),
        ]);

        return Response::html($html, $dbConnected ? 200 : 503);
    }
}
