<?php

declare(strict_types=1);

use App\Core\Router;
use App\Http\Controller\Admin\CategoryController;
use App\Http\Controller\Admin\CommentController;
use App\Http\Controller\Admin\DashboardController;
use App\Http\Controller\Admin\PostController;
use App\Http\Controller\Admin\RoleController;
use App\Http\Controller\Admin\SettingController;
use App\Http\Controller\Admin\TagController;
use App\Http\Controller\Admin\UserController;
use App\Http\Controller\Public\AuthController;
use App\Http\Controller\Public\BlogController;
use App\Http\Controller\Public\HealthController;
use App\Http\Controller\Public\LocaleController;
use App\Http\Middleware\AuthMiddleware;
use App\Http\Middleware\CsrfMiddleware;
use App\Http\Middleware\LocaleMiddleware;
use App\Http\Middleware\PermissionMiddleware;

return static function (Router $router): void {
    $router->addGlobalMiddleware(LocaleMiddleware::class);
    $router->addGlobalMiddleware(CsrfMiddleware::class);

    $router->get('/health', [HealthController::class, 'index']);

    $router->get('/', [BlogController::class, 'index']);
    $router->get('/post/{slug}', [BlogController::class, 'show']);
    $router->post('/post/{slug}/comments', [BlogController::class, 'storeComment']);
    $router->get('/category/{slug}', [BlogController::class, 'category']);
    $router->get('/tag/{slug}', [BlogController::class, 'tag']);
    $router->get('/author/{id:\d+}', [BlogController::class, 'author']);

    $router->post('/locale', [LocaleController::class, 'switch']);
    $router->get('/locale/{code}', [LocaleController::class, 'switch']);

    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/logout', [AuthController::class, 'logout']);
    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);

    $router->group('/admin', [AuthMiddleware::class, new PermissionMiddleware('admin.access')], static function (Router $router): void {
        $router->get('/', [DashboardController::class, 'index']);

        $router->get('/posts', [PostController::class, 'index'], [
            new PermissionMiddleware('posts.create', 'posts.edit_own', 'posts.edit_any', 'posts.publish', 'posts.delete_own', 'posts.delete_any'),
        ]);
        $router->get('/posts/create', [PostController::class, 'create'], [
            new PermissionMiddleware('posts.create'),
        ]);
        $router->post('/posts/create', [PostController::class, 'store'], [
            new PermissionMiddleware('posts.create'),
        ]);
        $router->get('/posts/{id:\d+}/edit', [PostController::class, 'edit'], [
            new PermissionMiddleware('posts.edit_own', 'posts.edit_any'),
        ]);
        $router->post('/posts/{id:\d+}/edit', [PostController::class, 'update'], [
            new PermissionMiddleware('posts.edit_own', 'posts.edit_any'),
        ]);
        $router->post('/posts/{id:\d+}/delete', [PostController::class, 'delete'], [
            new PermissionMiddleware('posts.delete_own', 'posts.delete_any'),
        ]);

        $router->get('/categories', [CategoryController::class, 'index'], [
            new PermissionMiddleware('categories.manage'),
        ]);
        $router->post('/categories/store', [CategoryController::class, 'store'], [
            new PermissionMiddleware('categories.manage'),
        ]);
        $router->post('/categories/{id:\d+}/update', [CategoryController::class, 'update'], [
            new PermissionMiddleware('categories.manage'),
        ]);
        $router->post('/categories/{id:\d+}/delete', [CategoryController::class, 'delete'], [
            new PermissionMiddleware('categories.manage'),
        ]);

        $router->get('/tags', [TagController::class, 'index'], [
            new PermissionMiddleware('tags.manage'),
        ]);
        $router->post('/tags/store', [TagController::class, 'store'], [
            new PermissionMiddleware('tags.manage'),
        ]);
        $router->post('/tags/{id:\d+}/update', [TagController::class, 'update'], [
            new PermissionMiddleware('tags.manage'),
        ]);
        $router->post('/tags/{id:\d+}/delete', [TagController::class, 'delete'], [
            new PermissionMiddleware('tags.manage'),
        ]);

        $router->get('/comments', [CommentController::class, 'index'], [
            new PermissionMiddleware('comments.moderate'),
        ]);
        $router->post('/comments/{id:\d+}/status', [CommentController::class, 'updateStatus'], [
            new PermissionMiddleware('comments.moderate'),
        ]);
        $router->post('/comments/{id:\d+}/delete', [CommentController::class, 'delete'], [
            new PermissionMiddleware('comments.moderate'),
        ]);

        $router->get('/users', [UserController::class, 'index'], [
            new PermissionMiddleware('users.manage'),
        ]);
        $router->get('/users/create', [UserController::class, 'create'], [
            new PermissionMiddleware('users.manage'),
        ]);
        $router->post('/users/create', [UserController::class, 'store'], [
            new PermissionMiddleware('users.manage'),
        ]);
        $router->get('/users/{id:\d+}/edit', [UserController::class, 'edit'], [
            new PermissionMiddleware('users.manage'),
        ]);
        $router->post('/users/{id:\d+}/edit', [UserController::class, 'update'], [
            new PermissionMiddleware('users.manage'),
        ]);
        $router->post('/users/{id:\d+}/delete', [UserController::class, 'delete'], [
            new PermissionMiddleware('users.manage'),
        ]);

        $router->get('/roles', [RoleController::class, 'index'], [
            new PermissionMiddleware('roles.manage'),
        ]);
        $router->get('/roles/create', [RoleController::class, 'create'], [
            new PermissionMiddleware('roles.manage'),
        ]);
        $router->post('/roles/create', [RoleController::class, 'store'], [
            new PermissionMiddleware('roles.manage'),
        ]);
        $router->get('/roles/{id:\d+}/edit', [RoleController::class, 'edit'], [
            new PermissionMiddleware('roles.manage'),
        ]);
        $router->post('/roles/{id:\d+}/edit', [RoleController::class, 'update'], [
            new PermissionMiddleware('roles.manage'),
        ]);
        $router->post('/roles/{id:\d+}/delete', [RoleController::class, 'delete'], [
            new PermissionMiddleware('roles.manage'),
        ]);

        $router->get('/settings', [SettingController::class, 'index'], [
            new PermissionMiddleware('settings.manage'),
        ]);
        $router->post('/settings', [SettingController::class, 'update'], [
            new PermissionMiddleware('settings.manage'),
        ]);
    });
};
