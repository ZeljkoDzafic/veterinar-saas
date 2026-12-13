<?php

declare(strict_types=1);

namespace App\Domain\Pets;

use RuntimeException;

/** TB-13: a photo was refused; the message is a stable reason code (`lost_pets.photo.<code>` in lang). */
final class LostPetPhotoException extends RuntimeException {}
