<?php

namespace app\components;

use Yii;
use yii\base\Component;

/**
 * Identitas pengguna SIMGoS yang sedang login.
 *
 * Sumber utama: SimgosAuth::user() (webservice isAuthenticate).
 * Nama/ID diambil dari beberapa kemungkinan bentuk kunci agar tidak gagal
 * hanya karena perbedaan penamaan field pada respons.
 */
class SimgosUser extends Component
{
    private ?array $cached = null;
    private bool $resolved = false;

    /**
     * Data user SIMGoS, atau null bila sesi tidak valid.
     *
     * @return array{ID:int, NAME:string, LGN:string, INITIALS:string}|null
     */
    public function getData(): ?array
    {
        if ($this->resolved) {
            return $this->cached;
        }
        $this->resolved = true;

        $raw = SimgosAuth::user();
        if (!is_array($raw) || $raw === []) {
            return $this->cached = null;
        }

        $name = self::pick($raw, ['NAME', 'name', 'NAMA', 'nama', 'Nama']);
        $login = self::pick($raw, ['LGN', 'lgn', 'LOGIN', 'login', 'USERNAME', 'username']);
        $id = self::pick($raw, ['ID', 'id', 'USER_ID', 'user_id']);

        if ($name === null && $login === null && $id === null) {
            return $this->cached = null;
        }

        $name = $name ?? ($login ?? 'Pengguna');

        return $this->cached = [
            'ID' => (int) ($id ?? 0),
            'NAME' => $name,
            'LGN' => $login ?? '',
            'INITIALS' => self::initials($name),
        ];
    }

    public function getDisplayName(): ?string
    {
        return $this->getData()['NAME'] ?? null;
    }

    public function getInitials(): string
    {
        return $this->getData()['INITIALS'] ?? '?';
    }

    /**
     * Ambil nilai pertama yang tidak kosong dari daftar kunci.
     *
     * @param array<string, mixed> $data
     * @param string[] $keys
     */
    private static function pick(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            if (is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return null;
    }

    /**
     * Inisial maksimal dua huruf, mis. "BINAR CIPTA ANGGARA" -> "BC".
     */
    private static function initials(string $name): string
    {
        $words = preg_split('/\s+/u', trim($name)) ?: [];
        $words = array_values(array_filter($words, static fn (string $w): bool => $w !== ''));

        if ($words === []) {
            return '?';
        }

        $letters = mb_substr($words[0], 0, 1);
        if (count($words) > 1) {
            $letters .= mb_substr($words[count($words) - 1], 0, 1);
        }

        return mb_strtoupper($letters);
    }
}
