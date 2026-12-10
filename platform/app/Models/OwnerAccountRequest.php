<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;

/**
 * Zahtjev za brisanje ili izvoz naloga vlasnika. Globalna tabela (nije tenant): vidi migraciju
 * 0017_01_01_000030. Adresa je šifrovana i briše se (NULL) kad zahtjev dođe do kraja.
 *
 * @property int $id
 * @property string $kind
 * @property string $email_hash
 * @property string|null $email_encrypted
 * @property string|null $token_hash
 * @property string $status
 * @property string|null $blocked_reason
 * @property Carbon $requested_at
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $scheduled_for
 * @property Carbon|null $executed_at
 * @property Carbon|null $cancelled_at
 * @property array<string, mixed>|null $result
 */
class OwnerAccountRequest extends Model
{
    public const KIND_DELETE = 'delete';

    public const KIND_EXPORT = 'export';

    protected $table = 'owner_account_requests';

    protected $fillable = [
        'kind', 'email_hash', 'email_encrypted', 'token_hash', 'status', 'blocked_reason',
        'requested_at', 'confirmed_at', 'scheduled_for', 'executed_at', 'cancelled_at', 'result',
    ];

    protected $hidden = ['email_encrypted', 'token_hash'];

    protected $casts = [
        'requested_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'scheduled_for' => 'datetime',
        'executed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'result' => 'array',
    ];

    public function email(): ?string
    {
        return $this->email_encrypted === null ? null : Crypt::decryptString($this->email_encrypted);
    }
}
