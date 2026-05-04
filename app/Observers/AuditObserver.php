<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

class AuditObserver
{
    /** Fields we never want to record (noisy or sensitive). */
    private const IGNORE_FIELDS = ['updated_at', 'created_at', 'remember_token', 'password', 'two_factor_secret', 'two_factor_recovery_codes'];

    public function created(Model $model): void
    {
        $this->log($model, 'created', $this->cleanAttrs($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $changes = $this->diff($model);
        if (empty($changes)) return;
        $this->log($model, 'updated', $changes);
    }

    public function deleted(Model $model): void
    {
        $this->log($model, method_exists($model, 'isForceDeleting') && $model->isForceDeleting() ? 'force_deleted' : 'deleted', null);
    }

    public function restored(Model $model): void
    {
        $this->log($model, 'restored', null);
    }

    private function diff(Model $model): array
    {
        $changes = $model->getChanges();
        $original = collect($changes)->mapWithKeys(fn ($v, $k) => [$k => $model->getOriginal($k)])->all();

        $out = [];
        foreach ($changes as $k => $new) {
            if (in_array($k, self::IGNORE_FIELDS, true)) continue;
            $out[$k] = ['from' => $original[$k] ?? null, 'to' => $new];
        }
        return $out;
    }

    private function cleanAttrs(array $attrs): array
    {
        return collect($attrs)
            ->reject(fn ($_, $k) => in_array($k, self::IGNORE_FIELDS, true))
            ->all();
    }

    private function log(Model $model, string $action, ?array $changes): void
    {
        try {
            AuditLog::create([
                'user_id'      => Auth::id(),
                'action'       => $action,
                'module'       => Str::snake(class_basename($model)),
                'subject_type' => $model::class,
                'subject_id'   => $model->getKey(),
                'changes'      => $changes,
                'ip'           => $this->ip(),
                'user_agent'   => substr((string) Request::header('User-Agent'), 0, 500) ?: null,
            ]);
        } catch (\Throwable $e) {
            // Never let audit failures break the actual write.
        }
    }

    private function ip(): ?string
    {
        try {
            return Request::ip();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
