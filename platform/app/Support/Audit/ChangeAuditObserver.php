<?php

namespace App\Support\Audit;

use Illuminate\Database\Eloquent\Model;

/**
 * Change events for sensitive models. Records WHICH fields changed, never their values:
 * clinical text must not be duplicated into the audit trail (AGENTS rule 7). `status` is the one
 * value kept, because workflow state (draft -> signed, ...) is itself the audit-relevant fact.
 */
class ChangeAuditObserver
{
    private const IGNORED_FIELDS = ['updated_at', 'created_at', 'remember_token'];

    public function __construct(private readonly AuditLogger $audit) {}

    public function created(Model $model): void
    {
        $this->audit->record($model->getTable().'.created', $model, $this->context($model, array_keys($model->getAttributes())));
    }

    public function updated(Model $model): void
    {
        $fields = array_values(array_diff(array_keys($model->getChanges()), self::IGNORED_FIELDS));
        if ($fields === []) {
            return;
        }

        $this->audit->record($model->getTable().'.updated', $model, $this->context($model, $fields));
    }

    public function deleted(Model $model): void
    {
        $this->audit->record($model->getTable().'.deleted', $model, $this->context($model, []));
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function context(Model $model, array $fields): array
    {
        $context = ['changed_fields' => array_values(array_diff($fields, self::IGNORED_FIELDS))];
        if (in_array('status', $fields, true) || $model->wasRecentlyCreated) {
            $status = $model->getAttribute('status');
            if (is_string($status)) {
                $context['status'] = $status;
            }
        }

        return $context;
    }
}
