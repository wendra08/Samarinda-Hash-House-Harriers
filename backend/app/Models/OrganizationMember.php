<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrganizationMember extends Model
{
    use HasFactory;

    protected $guarded = [];

    public const POSITIONS = [
        'Hash Master (Ketua Umum)' => [
            'name' => 'Hash Master (Ketua Umum)',
            'order' => 1,
            'level' => 1,
            'parent_position' => null,
            'category' => 'Pimpinan Utama',
        ],
        'Vice Master (Wakil Ketua I)' => [
            'name' => 'Vice Master (Wakil Ketua I)',
            'order' => 2,
            'level' => 2,
            'parent_position' => 'Hash Master (Ketua Umum)',
            'category' => 'Wakil Ketua',
        ],
        'Joint Master I (Wakil Ketua II)' => [
            'name' => 'Joint Master I (Wakil Ketua II)',
            'order' => 3,
            'level' => 2,
            'parent_position' => 'Hash Master (Ketua Umum)',
            'category' => 'Wakil Ketua',
        ],
        'Joint Master II (Wakil Ketua III)' => [
            'name' => 'Joint Master II (Wakil Ketua III)',
            'order' => 4,
            'level' => 2,
            'parent_position' => 'Hash Master (Ketua Umum)',
            'category' => 'Wakil Ketua',
        ],
        'Hash Secretary (Wakil Ketua IV / Sekretaris Umum)' => [
            'name' => 'Hash Secretary (Wakil Ketua IV / Sekretaris Umum)',
            'order' => 5,
            'level' => 2,
            'parent_position' => 'Hash Master (Ketua Umum)',
            'category' => 'Sekretaris',
        ],
        'Bendahara' => [
            'name' => 'Bendahara',
            'order' => 6,
            'level' => 2,
            'parent_position' => 'Hash Master (Ketua Umum)',
            'category' => 'Bendahara',
        ],
        'Penasihat' => [
            'name' => 'Penasihat',
            'order' => 7,
            'level' => 2,
            'parent_position' => null,
            'category' => 'Penasihat',
        ],
        // Koordinator & Ketua Seksi di bawah Vice Master
        'Ketua Seksi Hare' => [
            'name' => 'Ketua Seksi Hare',
            'order' => 10,
            'level' => 3,
            'parent_position' => 'Vice Master (Wakil Ketua I)',
            'category' => 'Ketua Seksi',
        ],
        'Ketua Seksi Operasional' => [
            'name' => 'Ketua Seksi Operasional',
            'order' => 11,
            'level' => 3,
            'parent_position' => 'Vice Master (Wakil Ketua I)',
            'category' => 'Ketua Seksi',
        ],
        // Ketua Seksi di bawah Joint Master I
        'Ketua Seksi Konsumsi' => [
            'name' => 'Ketua Seksi Konsumsi',
            'order' => 20,
            'level' => 3,
            'parent_position' => 'Joint Master I (Wakil Ketua II)',
            'category' => 'Ketua Seksi',
        ],
        'Ketua Seksi Acara' => [
            'name' => 'Ketua Seksi Acara',
            'order' => 21,
            'level' => 3,
            'parent_position' => 'Joint Master I (Wakil Ketua II)',
            'category' => 'Ketua Seksi',
        ],
        'Ketua Seksi P3K' => [
            'name' => 'Ketua Seksi P3K',
            'order' => 22,
            'level' => 3,
            'parent_position' => 'Joint Master I (Wakil Ketua II)',
            'category' => 'Ketua Seksi',
        ],
        'Ketua Seksi Kamtib' => [
            'name' => 'Ketua Seksi Kamtib',
            'order' => 23,
            'level' => 3,
            'parent_position' => 'Joint Master I (Wakil Ketua II)',
            'category' => 'Ketua Seksi',
        ],
        // Ketua Seksi di bawah Joint Master II
        'Ketua Seksi Sponsorship' => [
            'name' => 'Ketua Seksi Sponsorship',
            'order' => 30,
            'level' => 3,
            'parent_position' => 'Joint Master II (Wakil Ketua III)',
            'category' => 'Ketua Seksi',
        ],
        'Ketua Seksi Perlengkapan' => [
            'name' => 'Ketua Seksi Perlengkapan',
            'order' => 31,
            'level' => 3,
            'parent_position' => 'Joint Master II (Wakil Ketua III)',
            'category' => 'Ketua Seksi',
        ],
        'Ketua Seksi Marketing & Promosi' => [
            'name' => 'Ketua Seksi Marketing & Promosi',
            'order' => 32,
            'level' => 3,
            'parent_position' => 'Joint Master II (Wakil Ketua III)',
            'category' => 'Ketua Seksi',
        ],
        'Ketua Seksi Dokumentasi' => [
            'name' => 'Ketua Seksi Dokumentasi',
            'order' => 33,
            'level' => 3,
            'parent_position' => 'Joint Master II (Wakil Ketua III)',
            'category' => 'Ketua Seksi',
        ],
        'Ketua Seksi Merchandising' => [
            'name' => 'Ketua Seksi Merchandising',
            'order' => 34,
            'level' => 3,
            'parent_position' => 'Joint Master II (Wakil Ketua III)',
            'category' => 'Ketua Seksi',
        ],
        // Ketua Seksi di bawah Hash Secretary
        'Ketua Seksi Pendaftaran Anggota' => [
            'name' => 'Ketua Seksi Pendaftaran Anggota',
            'order' => 40,
            'level' => 3,
            'parent_position' => 'Hash Secretary (Wakil Ketua IV / Sekretaris Umum)',
            'category' => 'Ketua Seksi',
        ],
        'Ketua Seksi Legal' => [
            'name' => 'Ketua Seksi Legal',
            'order' => 41,
            'level' => 3,
            'parent_position' => 'Hash Secretary (Wakil Ketua IV / Sekretaris Umum)',
            'category' => 'Ketua Seksi',
        ],
        'Ketua Seksi Penghubung Lapangan' => [
            'name' => 'Ketua Seksi Penghubung Lapangan',
            'order' => 42,
            'level' => 3,
            'parent_position' => 'Hash Secretary (Wakil Ketua IV / Sekretaris Umum)',
            'category' => 'Ketua Seksi',
        ],
    ];

    public static function getPositionsList(): array
    {
        return array_keys(self::POSITIONS);
    }

    public static function getOrderForPosition(?string $position): int
    {
        if (! $position || ! isset(self::POSITIONS[$position])) {
            return 999;
        }

        return self::POSITIONS[$position]['order'];
    }

    public static function getLevelForPosition(?string $position): int
    {
        if (! $position || ! isset(self::POSITIONS[$position])) {
            return 3;
        }

        return self::POSITIONS[$position]['level'];
    }

    public static function getParentPosition(?string $position): ?string
    {
        if (! $position || ! isset(self::POSITIONS[$position])) {
            return null;
        }

        return self::POSITIONS[$position]['parent_position'];
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'period_start' => 'date',
            'period_end' => 'date',
            'sort_order' => 'integer',
            'level' => 'integer',
        ];
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }

    public function parent()
    {
        return $this->belongsTo(OrganizationMember::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(OrganizationMember::class, 'parent_id')->orderBy('sort_order');
    }
}
