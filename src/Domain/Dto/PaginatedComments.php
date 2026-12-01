<?php

declare(strict_types=1);

namespace App\Domain\Dto;

use App\Domain\Entity\Comment;

final readonly class PaginatedComments
{
    /**
     * @param list<Comment> $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {
    }

    public function totalPages(): int
    {
        return $this->perPage > 0 ? max(1, (int) ceil($this->total / $this->perPage)) : 1;
    }

    public function hasMore(): bool
    {
        return ($this->page * $this->perPage) < $this->total;
    }
}
