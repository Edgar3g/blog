<?php

declare(strict_types=1);

namespace App\Http\Controller\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Translator;
use App\Core\ViewRenderer;
use App\Service\CategoryService;
use App\Service\SettingService;

final class CategoryController
{
    public function __construct(
        private readonly CategoryService $categories,
        private readonly SettingService $settings,
        private readonly ViewRenderer $view,
        private readonly Translator $translator,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request): Response
    {
        $errors = $this->session->getFlash('category_errors', []);
        $old = $this->session->getFlash('category_old', []);
        $flashEditingId = $this->session->getFlash('category_editing_id');

        $editingId = is_int($flashEditingId) ? $flashEditingId : null;
        if ($editingId === null) {
            $queryEditId = (int) $request->query('edit', 0);
            if ($queryEditId > 0) {
                $editingId = $queryEditId;
            }
        }

        $oldData = is_array($old) ? $old : [];
        if ($editingId !== null) {
            $editingCategory = $this->categories->findById($editingId);
            if ($editingCategory === null) {
                $editingId = null;
            } elseif ($oldData === []) {
                $oldData = [
                    'name' => $editingCategory->name,
                    'slug' => $editingCategory->slug,
                    'description' => $editingCategory->description,
                ];
            }
        }

        $siteData = $this->settings->publicViewData();
        $siteName = (string) ($siteData['siteName'] ?? $this->translator->translate('app.name'));
        $title = $this->translator->translate('admin.categories.title');

        return Response::html($this->view->render('admin/categories/index', [
            'pageTitle' => $title . ' — ' . $siteName,
            'topbarTitle' => $title,
            'categories' => $this->categories->allWithTotalPostCount(),
            'errors' => is_array($errors) ? $errors : [],
            'old' => $oldData,
            'editingId' => $editingId,
            'flashes' => $this->collectFlashes(),
        ], 'layouts/admin'));
    }

    public function store(Request $request): Response
    {
        $input = $request->post();
        $result = $this->categories->create($input);

        if ($result['errors'] !== []) {
            $this->session->setFlash('category_errors', $this->translateErrors($result['errors']));
            $this->session->setFlash('category_old', $input);

            return Response::redirect('/admin/categories');
        }

        $this->session->setFlash('success', $this->translator->translate('admin.categories.created_success'));

        return Response::redirect('/admin/categories');
    }

    public function update(Request $request): Response
    {
        $id = (int) $request->route('id', 0);
        $existing = $id > 0 ? $this->categories->findById($id) : null;
        if ($existing === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $input = $request->post();
        $result = $this->categories->update($existing, $input);

        if ($result['errors'] !== []) {
            $this->session->setFlash('category_errors', $this->translateErrors($result['errors']));
            $this->session->setFlash('category_old', $input);
            $this->session->setFlash('category_editing_id', $existing->id);

            return Response::redirect('/admin/categories?edit=' . $existing->id);
        }

        $this->session->setFlash('success', $this->translator->translate('admin.categories.updated_success'));

        return Response::redirect('/admin/categories');
    }

    public function delete(Request $request): Response
    {
        $id = (int) $request->route('id', 0);
        $existing = $id > 0 ? $this->categories->findById($id) : null;
        if ($existing === null) {
            throw HttpException::notFound($this->translator->translate('error.not_found_message'));
        }

        $result = $this->categories->delete($existing->id);
        if ($result['errorKey'] !== null) {
            $this->session->setFlash('error', $this->translator->translate($result['errorKey']));

            return Response::redirect('/admin/categories');
        }

        $this->session->setFlash('success', $this->translator->translate('admin.categories.deleted_success'));

        return Response::redirect('/admin/categories');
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
