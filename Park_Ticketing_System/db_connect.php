<?php

if (!defined('MYSQLI_ASSOC')) {
    define('MYSQLI_ASSOC', 1);
}
if (!defined('MYSQLI_NUM')) {
    define('MYSQLI_NUM', 2);
}
if (!defined('MYSQLI_BOTH')) {
    define('MYSQLI_BOTH', 3);
}

if (!class_exists('D1Result')) {
class D1Result {
    public $num_rows = 0;
    private $rows = array();
    private $position = 0;

    public function __construct($rows = array()) {
        $this->rows = is_array($rows) ? array_values($rows) : array();
        $this->num_rows = count($this->rows);
    }

    public function fetch_assoc() {
        if ($this->position >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->position++];
    }

    public function fetch_row() {
        $assoc = $this->fetch_assoc();
        return $assoc === null ? null : array_values($assoc);
    }

    public function fetch_array($mode = MYSQLI_BOTH) {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        if ($mode === MYSQLI_ASSOC) {
            return $assoc;
        }
        if ($mode === MYSQLI_NUM) {
            return array_values($assoc);
        }
        return array_merge(array_values($assoc), $assoc);
    }

    public function fetch_all($mode = MYSQLI_NUM) {
        $out = array();
        while (($row = $this->fetch_array($mode)) !== null) {
            $out[] = $row;
        }
        return $out;
    }

    public function data_seek($offset = 0) {
        $this->position = max(0, (int)$offset);
        return true;
    }

    public function free() {
        $this->rows = array();
        $this->num_rows = 0;
        $this->position = 0;
    }
}
}

if (!class_exists('D1Connection')) {
class D1Connection {
    private $accountId;
    private $databaseId;
    private $apiToken;

    public $insert_id = 0;
    public $affected_rows = 0;
    public $error = '';
    public $errno = 0;

    public function __construct($accountId, $databaseId, $apiToken) {
        $this->accountId = $accountId;
        $this->databaseId = $databaseId;
        $this->apiToken = $apiToken;
    }

    public function real_escape_string($str) {
        return str_replace("'", "''", (string)$str);
    }

    public function escape_string($str) {
        return $this->real_escape_string($str);
    }

    public function set_charset($charset) {
        return true;
    }

    public function close() {
        return true;
    }

    /**
     * Translate MySQL-specific syntax (INSERT ... SET ..., md5('...'), unix_timestamp(...))
     * into SQLite-compatible SQL before sending to Cloudflare D1.
     */
    private function normalizeSql($sql) {
        $sql = trim($sql);

        // Replace md5('literal') with actual MD5 hash
        $sql = preg_replace_callback("/md5\(\s*'((?:[^'\\\\]|\\\\.)*)'\s*\)/i", function ($m) {
            return "'" . md5(stripslashes($m[1])) . "'";
        }, $sql);

        // Replace unix_timestamp(col) with strftime('%s', col)
        $sql = preg_replace('/unix_timestamp\s*\(\s*([^)]+)\s*\)/i', "strftime('%s', $1)", $sql);

        // Convert MySQL "INSERT INTO tbl SET k1='v1', k2=2" to "INSERT INTO tbl (k1, k2) VALUES ('v1', 2)"
        if (preg_match('/^INSERT\s+INTO\s+([`"\w]+)\s+SET\s+(.+)$/is', $sql, $matches)) {
            $table = $matches[1];
            $assignments = $this->splitAssignments($matches[2]);
            $cols = array();
            $vals = array();
            foreach ($assignments as $pair) {
                $pos = strpos($pair, '=');
                if ($pos !== false) {
                    $col = trim(substr($pair, 0, $pos));
                    $val = trim(substr($pair, $pos + 1));
                    $cols[] = $col;
                    $vals[] = $val;
                }
            }
            if (!empty($cols)) {
                $sql = "INSERT INTO {$table} (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
            }
        }

        return $sql;
    }

    private function splitAssignments($str) {
        $parts = array();
        $current = '';
        $inQuote = false;
        $quoteChar = '';
        $len = strlen($str);

        for ($i = 0; $i < $len; $i++) {
            $ch = $str[$i];
            if ($inQuote) {
                $current .= $ch;
                if ($ch === '\\' && $i + 1 < $len) {
                    $current .= $str[++$i];
                } elseif ($ch === $quoteChar) {
                    if ($i + 1 < $len && $str[$i + 1] === $quoteChar) {
                        $current .= $str[++$i];
                    } else {
                        $inQuote = false;
                    }
                }
            } else {
                if ($ch === "'" || $ch === '"') {
                    $inQuote = true;
                    $quoteChar = $ch;
                    $current .= $ch;
                } elseif ($ch === ',') {
                    $parts[] = trim($current);
                    $current = '';
                } else {
                    $current .= $ch;
                }
            }
        }
        if (trim($current) !== '') {
            $parts[] = trim($current);
        }
        return $parts;
    }

    public function query($sql) {
        $this->error = '';
        $this->errno = 0;

        $normalizedSql = $this->normalizeSql($sql);
        $url = "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/d1/database/{$this->databaseId}/query";

        $payload = json_encode(array('sql' => $normalizedSql));

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json'
        ));

        $response = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            $this->error = 'D1 cURL error: ' . $curlErr;
            $this->errno = 1;
            return false;
        }

        $data = json_decode($response, true);
        if (!is_array($data) || empty($data['success'])) {
            $errMsg = 'D1 query failed';
            if (isset($data['errors'][0]['message'])) {
                $errMsg = $data['errors'][0]['message'];
            } elseif ($httpCode >= 400) {
                $errMsg = "D1 HTTP {$httpCode}: {$response}";
            }
            $this->error = $errMsg;
            $this->errno = isset($data['errors'][0]['code']) ? (int)$data['errors'][0]['code'] : 1;
            return false;
        }

        $first = isset($data['result'][0]) ? $data['result'][0] : array();
        if (isset($first['meta'])) {
            $this->insert_id = isset($first['meta']['last_row_id']) ? (int)$first['meta']['last_row_id'] : 0;
            $this->affected_rows = isset($first['meta']['changes']) ? (int)$first['meta']['changes'] : 0;
        }

        if (preg_match('/^\s*(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $normalizedSql)) {
            $rows = isset($first['results']) ? $first['results'] : array();
            return new D1Result($rows);
        }

        return true;
    }
}
}

if (!isset($conn) || !($conn instanceof D1Connection)) {
    $cfAccountId = getenv('CF_ACCOUNT_ID') ?: 'f8fcd50e9943a75283fb7cd69d0b7c30';
    $cfD1DatabaseId = getenv('CF_D1_DATABASE_ID') ?: 'c4b16a3b-f3a3-4f60-9ad9-620dfd30f7c2';
    $cfApiToken = getenv('CF_API_TOKEN') ?: '';

    if ($cfApiToken === '') {
        die('Missing CF_API_TOKEN environment variable for Cloudflare D1.');
    }

    $conn = new D1Connection($cfAccountId, $cfD1DatabaseId, $cfApiToken);
}
