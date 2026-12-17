<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model pengaturan global acara HIMASI-Cup (tabel `settings`).
 * Menyimpan pasangan key-value seperti tanggal acara, batas pendaftaran, kontak, dan grup WA.
 */
class Setting extends Model
{
    protected $table = 'settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Ambil satu nilai pengaturan berdasarkan kuncinya.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value !== null ? (string) $value : $default;
    }

    /**
     * Simpan atau perbarui satu nilai pengaturan.
     */
    public static function setValue(string $key, ?string $value): void
    {
        static::query()->updateOrInsert(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * Ambil beberapa nilai pengaturan sekaligus dalam bentuk array [key => value].
     *
     * @param  list<string>  $keys
     * @return array<string, ?string>
     */
    public static function getMany(array $keys): array
    {
        $stored = static::query()
            ->whereIn('key', $keys)
            ->pluck('value', 'key')
            ->all();

        $result = [];
        foreach ($keys as $key) {
            $result[$key] = isset($stored[$key]) ? (string) $stored[$key] : null;
        }

        return $result;
    }
}
