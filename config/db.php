<?php
// Connect to the database.

class Database
{
    private $connection;

    // Environment settings allow production credentials to stay outside source control.
    public function __construct(bool $throwOnFailure = false)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $env = static function (string $key, string $fallback): string {
            $value = getenv($key);
            return $value === false ? $fallback : $value;
        };

        try {
            $this->connection = new mysqli(
                $env("IBHIMS_DB_HOST", "sql211.infinityfree.com"),
                $env("IBHIMS_DB_USER", "if0_43045532"),
                $env("IBHIMS_DB_PASSWORD", "5vorT9Q101"),
                $env("IBHIMS_DB_NAME", "if0_43045532_ibhims"),
                (int) $env("IBHIMS_DB_PORT", "3306"),
            );
            $this->connection->set_charset("utf8mb4");
        } catch (mysqli_sql_exception $error) {
            error_log("Database connection failed: " . $error->getMessage());
            if ($throwOnFailure) {
                throw new RuntimeException("Database connection failed.", 0, $error);
            }
            http_response_code(500);
            exit("The database is temporarily unavailable.");
        }
    }

    // get connection
    public function getConnection()
    {
        return $this->connection;
    }
}
