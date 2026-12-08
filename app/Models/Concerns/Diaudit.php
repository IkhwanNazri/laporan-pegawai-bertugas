<?php

namespace App\Models\Concerns;

use App\Models\LogAudit;
use Illuminate\Database\Eloquent\Model;

/**
 * Rekod cipta / kemas kini / padam model ke log_audits secara automatik.
 *
 * Model boleh tetapkan:
 *   protected string $modulAudit = 'jadual';
 *   protected array $abaikanAudit = ['kolum', ...];   // kolum yang tidak direkod
 *   public function labelAudit(): string              // nama mesra untuk keterangan
 *
 * Nota: query pukal (cth. Model::whereIn(...)->delete()) tidak mencetuskan event; rekod secara manual.
 */
trait Diaudit
{
    private const SENTIASA_ABAI = ['password', 'remember_token', 'created_at', 'updated_at'];

    protected static bool $auditDimatikan = false;

    public static function bootDiaudit(): void
    {
        static::created(function (Model $model) {
            if (static::$auditDimatikan) {
                return;
            }
            LogAudit::rekod('cipta', $model->modulAudit(), $model->keteranganAudit('dicipta'), $model,
                nilaiBaru: $model->tapisAudit($model->getAttributes()));
        });

        static::updated(function (Model $model) {
            if (static::$auditDimatikan) {
                return;
            }
            $baru = $model->tapisAudit($model->getChanges());
            if (! $baru) {
                return;
            }

            $lama = array_intersect_key($model->getOriginal(), $baru);
            LogAudit::rekod('kemas_kini', $model->modulAudit(), $model->keteranganAudit('dikemas kini'), $model,
                nilaiLama: $model->tapisAudit($lama), nilaiBaru: $baru);
        });

        static::deleted(function (Model $model) {
            if (static::$auditDimatikan) {
                return;
            }
            LogAudit::rekod('padam', $model->modulAudit(), $model->keteranganAudit('dipadam'), $model,
                nilaiLama: $model->tapisAudit($model->getAttributes()));
        });
    }

    public function modulAudit(): string
    {
        return property_exists($this, 'modulAudit') ? $this->modulAudit : strtolower(class_basename($this));
    }

    public function keteranganAudit(string $kata): string
    {
        $label = method_exists($this, 'labelAudit') ? $this->labelAudit() : (string) $this->getKey();

        return ucfirst(LogAudit::LABEL_MODUL[$this->modulAudit()] ?? $this->modulAudit()) . " {$label} {$kata}.";
    }

    public function tapisAudit(array $nilai): array
    {
        $abai = array_merge(self::SENTIASA_ABAI, property_exists($this, 'abaikanAudit') ? $this->abaikanAudit : []);

        return collect($nilai)
            ->except($abai)
            ->map(function ($v, $kolum) {
                if ($v instanceof \DateTimeInterface) {
                    return $v->format('Y-m-d H:i:s');
                }
                // Kolum JSON (cth. senarai_semak) disimpan sebagai struktur, bukan teks JSON berganda
                if (is_string($v) && $this->hasCast($kolum, ['array', 'json', 'object', 'collection'])) {
                    return json_decode($v, true) ?? $v;
                }

                return $v;
            })
            ->all();
    }

    /** Jalankan tanpa log automatik (bila tindakan sudah direkod secara manual dengan keterangan lebih jelas). */
    public static function tanpaAudit(callable $fn): mixed
    {
        $asal = static::$auditDimatikan;
        static::$auditDimatikan = true;

        try {
            return $fn();
        } finally {
            static::$auditDimatikan = $asal;
        }
    }
}
