<?php

namespace App\Services;

/**
 * Pembuat file ZIP sederhana (metode stored, tanpa kompresi) yang tidak
 * membutuhkan ekstensi zip PHP.
 */
class ZipBuilder
{
    /**
     * @param array<int, array{name: string, content: string}> $files
     */
    public function make(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'wagir-zip-');
        $handle = fopen($path, 'wb');
        $central = '';
        $offset = 0;
        $usedNames = [];
        $time = time();

        foreach ($files as $file) {
            $name = $this->uniqueName($file['name'], $usedNames);
            $content = $file['content'];
            $size = strlen($content);
            $crc = crc32($content);

            $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $this->dosTime($time), $this->dosDate($time), $crc, $size, $size, strlen($name), 0)
                .$name.$content;

            fwrite($handle, $local);

            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $this->dosTime($time), $this->dosDate($time), $crc, $size, $size, strlen($name), 0, 0, 0, 0, 0, $offset)
                .$name;

            $offset += strlen($local);
        }

        $centralSize = strlen($central);
        fwrite($handle, $central);
        fwrite($handle, pack('VvvvvVVv', 0x06054b50, 0, 0, count($files), count($files), $centralSize, $offset, 0));
        fclose($handle);

        return $path;
    }

    private function uniqueName(string $name, array &$used): string
    {
        $name = preg_replace('/[^A-Za-z0-9._\- ]+/', '_', $name) ?: 'dokumen';
        $name = trim($name) ?: 'dokumen';

        if (in_array($name, $used, true)) {
            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $base = pathinfo($name, PATHINFO_FILENAME);
            $counter = 2;
            do {
                $candidate = $base.'-'.$counter.($extension !== '' ? '.'.$extension : '');
                $counter++;
            } while (in_array($candidate, $used, true));
            $name = $candidate;
        }

        $used[] = $name;

        return $name;
    }

    private function dosTime(int $timestamp): int
    {
        $date = getdate($timestamp);

        return ($date['hours'] << 11) | ($date['minutes'] << 5) | intdiv($date['seconds'], 2);
    }

    private function dosDate(int $timestamp): int
    {
        $date = getdate($timestamp);

        return (($date['year'] - 1980) << 9) | ($date['mon'] << 5) | $date['mday'];
    }
}
