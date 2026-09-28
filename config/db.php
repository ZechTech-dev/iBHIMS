<?php
// Connect to the database.

class Database
{

    private $host = 'localhost';
    private $user = 'root';
    private $password = '!bootsNcats1';
    private $db = 'iBHIMS';

    private $connection;

    // construct
    public function __construct()
    {

        $this->connection = new mysqli(
            $this->host,
            $this->user,
            $this->password,
            $this->db
        );

        if ($this->connection->connect_error) {

            die("Database Connection Failed:" . $this->connection->connect_error);
            return;
        }



    }

    // get connection
    public function getConnection()
    {

        return $this->connection;

    }

}
