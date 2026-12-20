<?php

declare(strict_types=1);

namespace App\DTO;

use App\Domain\ValueObject\Comment;
use App\Domain\ValueObject\Email;
use App\Domain\ValueObject\Emails;
use App\Domain\ValueObject\Phones;

final readonly class Customer
{
    public function __construct(
        public Email $email,
        public Emails $emails,
        public Phones $phones,
        public ?Comment $comment = null,
    ) {
    }
}
