<?php
// Manage password reset.
require_once __DIR__ . '/../config/schema-bootstrap.php';
require_once __DIR__ . '/password-policy.php';

class PasswordReset
{
    private $connection;

    // Set up the database connection.
    public function __construct($connection)
    {
        $this->connection = $connection;
        ensureMergedFeatureTables($this->connection);
    }

    // Check if password reset is available.
    public function isReady()
    {
        return $this->hasColumn("users", "username") &&
            $this->hasColumn("users", "password_hash") &&
            $this->tableExists("security_questions");
    }

    // Check if a database column exists.
    private function hasColumn($table, $column)
    {
        $stmt = $this->connection->prepare(
            "SELECT COUNT(*) AS total
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
             AND table_name = ?
             AND column_name = ?",
        );

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("ss", $table, $column);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        return (int) $row["total"] > 0;
    }

    // Table exists.
    private function tableExists($table)
    {
        $stmt = $this->connection->prepare(
            "SELECT COUNT(*) AS total
             FROM information_schema.tables
             WHERE table_schema = DATABASE()
             AND table_name = ?",
        );

        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("s", $table);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        return (int) $row["total"] > 0;
    }

    // Find user.
    public function findUser($username)
    {
        if (!$this->isReady()) {
            return null;
        }

        $query = "SELECT user_id, username, password_hash
                  FROM users
                  WHERE username = ?
                  LIMIT 1";

        $stmt = $this->connection->prepare($query);

        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            return null;
        }

        return $result->fetch_assoc();
    }

    // Get security questions.
    public function getSecurityQuestions($user_id)
    {
        if (!$this->isReady()) {
            return [];
        }

        $query = "SELECT security_question_id, question_type, question, answer_hash
                  FROM security_questions
                  WHERE user_id = ?
                  ORDER BY security_question_id ASC";

        $stmt = $this->connection->prepare($query);

        if (!$stmt) {
            return [];
        }

        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $questions = [];

        while ($row = $result->fetch_assoc()) {
            $questions[] = $row;
        }

        return $questions;
    }

    // Verify answers.
    public function verifyAnswers($user_id, $answers)
    {
        $questions = $this->getSecurityQuestions($user_id);

        if (count($questions) !== 4) {
            return false;
        }

        foreach ($questions as $question) {
            $question_type = $question["question_type"];
            $answer = strtolower(trim($answers[$question_type] ?? ""));

            if ($answer === "" || !password_verify($answer, $question["answer_hash"])) {
                return false;
            }
        }

        return true;
    }

    // Update password.
    public function updatePassword($user_id, $password)
    {
        if (!$this->isReady()) {
            return false;
        }

        if ($error = passwordValidationError($password)) throw new InvalidArgumentException($error);
        // Lock the account so a simultaneous reset cannot bypass the old-password check.
        $this->connection->begin_transaction();
        try {
            $stmt = $this->connection->prepare('SELECT password_hash FROM users WHERE user_id = ? FOR UPDATE');
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$user) {
                $this->connection->rollback();
                return false;
            }
            if (password_verify($password, $user['password_hash'])) {
                throw new InvalidArgumentException('Your new password must be different from your current password.');
            }
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->connection->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
            $stmt->bind_param('si', $hash, $user_id);
            $stmt->execute();
            $updated = $stmt->affected_rows === 1;
            $stmt->close();
            $this->connection->commit();
            return $updated;
        } catch (Throwable $error) {
            $this->connection->rollback();
            throw $error;
        }
    }
}
