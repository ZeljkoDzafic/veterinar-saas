<?php

namespace App\Domain\Groups;

use RuntimeException;

/** Povreda pravila grupacije (tip, roditelj, limit). Poruka je lokalizovan tekst za korisnika. */
class GroupRuleViolation extends RuntimeException {}
