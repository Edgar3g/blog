<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Container;
use App\Repository\Contract\CategoryRepositoryInterface;
use App\Repository\Contract\CommentRepositoryInterface;
use App\Repository\Contract\PermissionRepositoryInterface;
use App\Repository\Contract\PostRepositoryInterface;
use App\Repository\Contract\RoleRepositoryInterface;
use App\Repository\Contract\SettingRepositoryInterface;
use App\Repository\Contract\TagRepositoryInterface;
use App\Repository\Contract\UserRepositoryInterface;
use App\Repository\Pdo\PdoCategoryRepository;
use App\Repository\Pdo\PdoCommentRepository;
use App\Repository\Pdo\PdoPermissionRepository;
use App\Repository\Pdo\PdoPostRepository;
use App\Repository\Pdo\PdoRoleRepository;
use App\Repository\Pdo\PdoSettingRepository;
use App\Repository\Pdo\PdoTagRepository;
use App\Repository\Pdo\PdoUserRepository;
use App\Service\AuthService;
use App\Service\AuthorizationService;
use App\Service\CategoryService;
use App\Service\CommentService;
use App\Service\MediaUploadService;
use App\Service\PostService;
use App\Service\RoleService;
use App\Service\SettingService;
use App\Service\TagService;
use App\Service\UserService;

return static function (Container $container): void {
    $container->singleton(PostRepositoryInterface::class, PdoPostRepository::class);
    $container->singleton(CategoryRepositoryInterface::class, PdoCategoryRepository::class);
    $container->singleton(TagRepositoryInterface::class, PdoTagRepository::class);
    $container->singleton(CommentRepositoryInterface::class, PdoCommentRepository::class);
    $container->singleton(SettingRepositoryInterface::class, PdoSettingRepository::class);
    $container->singleton(PermissionRepositoryInterface::class, PdoPermissionRepository::class);
    $container->singleton(RoleRepositoryInterface::class, PdoRoleRepository::class);
    $container->singleton(UserRepositoryInterface::class, PdoUserRepository::class);

    $container->singleton(SettingService::class, SettingService::class);
    $container->singleton(CategoryService::class, CategoryService::class);
    $container->singleton(TagService::class, TagService::class);
    $container->singleton(PostService::class, PostService::class);
    $container->singleton(CommentService::class, CommentService::class);
    $container->singleton(AuthorizationService::class, AuthorizationService::class);
    $container->singleton(AuthService::class, AuthService::class);
    $container->singleton(UserService::class, UserService::class);
    $container->singleton(RoleService::class, RoleService::class);

    $container->singleton(
        MediaUploadService::class,
        static fn (Container $c): MediaUploadService => new MediaUploadService(
            (string) $c->make(Config::class)->get('app.paths.uploads', dirname(__DIR__) . '/public/uploads')
        )
    );
};
