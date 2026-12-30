<?php
namespace app\helpers;

class MyHelper
{
    public static function formatRupiah($number)
    {
        return 'Rp ' . number_format($number, 0, ',', '.');
    }

    public static function hariIndonesia($date)
    {
        $hari = [
            'Sunday' => 'Minggu',
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];
        return $hari[date('l', strtotime($date))] ?? '';
    }

    public static function formatTanggal($date)
    {
        if($date == 0){
            return '-';
        }
        return date('d F Y', strtotime($date));
    }

    public static function formatTanggalIndonesia($date, $withDay = false, $withTime = false)
    {
        if (!$date || $date == '0000-00-00') {
            return '-';
        }

        $bulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $timestamp = strtotime($date);

        $tgl = date('d', $timestamp);
        $bln = (int) date('m', $timestamp);
        $thn = date('Y', $timestamp);

        $result = $tgl . ' ' . ($bulan[$bln] ?? '') . ' ' . $thn;

        if ($withDay) {
            $result = self::hariIndonesia($date) . ', ' . $result;
        }

        if ($withTime) {
            $result = $result.' '.date('H:i:s', $timestamp);
        }

        return $result;
    }

    public static function generateUuid()
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }
}