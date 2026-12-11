<?php

declare(strict_types=1);

namespace App\Domain\Clinical\Ai;

use RuntimeException;

/** Poruka NIKAD ne nosi sadržaj zahtjeva ni odgovora (pravilo 7): samo kod/status. */
final class AiGatewayException extends RuntimeException {}
