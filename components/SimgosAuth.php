<?php

namespace app\components;

use Yii;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Cek sesi login SIMGoS lewat webservice isAuthenticate.
 * Mengembalikan array data user bila sesi valid, null bila tidak.
 */
class SimgosAuth
{
    public static function user(): ?array
    {
        if(Yii::$app->params['localSession']){
            return [
                'ID' => 12,
                'NAME' => 'BINAR CIPTA ANGGARA',
                'LGN' => '199011272020121002'
            ];
        }
        $sid = $_COOKIE['PHPSESSID'] ?? '';
        if (!is_string($sid) || !preg_match('/^[A-Za-z0-9,-]{22,256}$/', $sid)) {
            return null;
        }

        try {
            $res = (new Client(['timeout' => 3]))->get(Yii::$app->params['simgosAuthUrl'], [
                'headers' => ['Cookie' => "PHPSESSID=$sid", 'Accept' => 'application/json'],
                'allow_redirects' => false,
            ]);
        } catch (GuzzleException $e) {
            return null; // gagal = dianggap belum login
        }

        if ($res->getStatusCode() !== 200) {
            return null;
        }

        $payload = json_decode((string) $res->getBody(), true);
        if (!is_array($payload) || empty($payload['success']) || empty($payload['data'])) {
            return null;
        }

        $user = $payload['data'];
        if (!is_array($user) || !isset($user['ID'], $user['NAME'], $user['LGN'])) {
            return null;
        }

        return [
            'ID' => (int) $user['ID'],
            'NAME' => (string) $user['NAME'],
            'LGN' => (string) $user['LGN'],
        ];
    }
}
