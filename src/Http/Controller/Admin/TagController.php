<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Core\ViewRenderer;
use App\Service\SettingService;
use App\Service\TagService;

final class TagController
{
    public function __construct(
        private readonly TagService $tags,
        private readonly SettingService $settings,
        private readonly ViewRenderer $view,
        private readonly Translator $translator,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request): Response
    {
        $errors = $this->session->getFlash('tag_errors', []);
        $old = $this->session->getFlash('tag_old', []);
        $flashEditingId = $this->session->getFlash('tag_editing_id');

        $editingId = is_int($flashEditingId) ? $flashEditingId : null;
        if ($editingId === null) {
            $queryEditId = (int) $request->query('edit', 0);
            if ($queryEditId > 0) {
                $editingId = $queryEditId;
            }
        }

        $oldData = is_array($old) ? $old : [];
        if ($editingId !== null) {
            $editingTag = $this->tags->findById($editingId);
            if ($editingTag === null) {
                $editingId = null;
            } elseif ($oldData === []) {
                $oldData = [
                    'name' => $editingTag->name,
                    'slug' => $editingTag->slug,
                ];
            }
        }

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.tags.title');

        return Response::html($this->view->render('admin/tags/index', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'tags' => $this->tags->allWithTotalPostCount(),
            'errors' => is_array($errors) ? $errors : [],
            'old' => $oldData,
            'editingId' => $editingId,
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function store(Request $request): Response
    {
        $input = $request->post();
        $result = $this->tags->create($input);

        if ($result['errors'] !== []) {
            $this->session->setFlash('tag_errors', $this->translateErrors($result['errors']));
            $this->session->setFlash('tag_old', $input);

            return Response::redirect('/admin/tags');
        }

        $this->session->setFlash('success', $this->translator->translate('admin.tags.created_success'));

        return Response::redirect('/admin/tags');
    }

    public function update(Request $request): Response
    {
        $id = (int) $request->route('id', 0);
        $existing = $id > 0 ? $this->tags->findById($id) : null;
        if ($existing === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $input = $request->post();
        $result = $this->tags->update($existing, $input);

        if ($result['errors'] !== []) {
            $this->session->setFlash('tag_errors', $this->translateErrors($result['errors']));
            $this->session->setFlash('tag_old', $input);
            $this->session->setFlash('tag_editing_id', $existing->id);

            return Response::redirect('/admin/tags?edit=' . $existing->id);
        }

        $this->session->setFlash('success', $this->translator->translate('admin.tags.updated_success'));

        return Response::redirect('/admin/tags');
    }

    public function delete(Request $request): Response
    {
        $id = (int) $request->route('id', 0);
        $existing = $id > 0 ? $this->tags->findById($id) : null;
        if ($existing === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $this->tags->delete($existing->id);
        $this->session->setFlash('success', $this->translator->translate('admin.tags.deleted_success'));

        return Response::redirect('/admin/tags');
    }

    /**
     * @param array<string, string> $errorKeys
     * @return array<string, string>
     */
    private function translateErrors(array $errorKeys): array
    {
        $translated = [];
        foreach ($errorKeys as $field => $key) {
            $translated[$field] = $this->translator->translate($key);
        }

        return $translated;
    }

    /**
     * @return array<string, string>
     */
    private function collectFlashes(): array
    {
        $flashes = [];
        foreach (['success', 'error', 'warning', 'info'] as $type) {
            $value = $this->session->getFlash($type);
            if (is_string($value) && $value !== '') {
                $flashes[$type] = $value;
            }
        }

        return $flashes;
    }
}
