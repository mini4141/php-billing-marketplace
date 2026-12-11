<?php

namespace app\components;

use yii\base\Component;

/** Minimal ClickHouse HTTP client (port 8123): JSONEachRow inserts and text queries. */
class ClickHouse extends Component
{
    public string $url = '';
    public string $user = '';
    public string $password = '';

    public function insert(string $table, array $row): void
    {
        $this->post('INSERT INTO ' . $table . ' FORMAT JSONEachRow', json_encode($row));
    }

    public function query(string $sql): string
    {
        return $this->post('', $sql);
    }

    private function post(string $query, string $body): string
    {
        $ch = curl_init($this->url . '/?' . http_build_query(array_filter(['query' => $query])));
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['X-ClickHouse-User: ' . $this->user, 'X-ClickHouse-Key: ' . $this->password],
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($res === false || $code !== 200) {
            throw new \RuntimeException("ClickHouse HTTP $code: " . trim((string) $res));
        }

        return $res;
    }
}
