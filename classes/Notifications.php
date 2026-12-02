<?php

require_once __DIR__ . '/../config/schema-bootstrap.php';

/** Record an activity inside the transaction that changes the record. */
function recordActivityNotification(
    mysqli $db,
    string $entityType,
    int $entityId,
    string $entityName,
    string $action,
): void {
    ensureMergedFeatureTables($db);
    $actorId = (int) ($_SESSION['user_id'] ?? 0);
    $statement = $db->prepare('SELECT first_name, last_name, username FROM users WHERE user_id = ?');
    $statement->bind_param('i', $actorId);
    $statement->execute();
    $actor = $statement->get_result()->fetch_assoc();
    $statement->close();
    if (!$actor) {
        throw new RuntimeException('The user performing this action was not found.');
    }
    $actorName = trim($actor['first_name'] . ' ' . $actor['last_name']) ?: $actor['username'];
    $statement = $db->prepare(
        'INSERT INTO activity_notifications
            (actor_user_id, actor_name, entity_type, entity_id, entity_name, action, created_at)
         VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
    );
    $statement->bind_param('ississ', $actorId, $actorName, $entityType, $entityId, $entityName, $action);
    $statement->execute();
    $statement->close();
}

function recentActivityNotifications(mysqli $db): array
{
    ensureMergedFeatureTables($db);
    $result = $db->query(
        "SELECT a.*, cp.patient_id AS consultation_patient_id, m.medicine_id AS available_medicine_id,
                (p.patient_id IS NOT NULL OR (c.is_archived = 0 AND cp.patient_id IS NOT NULL)) AS record_available
         FROM activity_notifications a
         LEFT JOIN medicines m ON a.entity_type = 'medicine' AND m.medicine_id = a.entity_id
         LEFT JOIN patients p ON a.entity_type = 'patient' AND p.patient_id = a.entity_id AND p.is_archived = 0
         LEFT JOIN consultations c ON a.entity_type = 'consultation' AND c.consultation_id = a.entity_id
         LEFT JOIN patients cp ON cp.patient_id = c.patient_id AND cp.is_archived = 0
         ORDER BY a.created_at DESC, a.notification_id DESC LIMIT 50",
    );
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $medicine = $row['entity_type'] === 'medicine';
        $consultation = $row['entity_type'] === 'consultation';
        $label = $medicine ? 'Medicine' : ($consultation ? 'Consultation' : 'Patient information');
        $href = $medicine ? '/iBHIMS/pages/inventory.php' : '/iBHIMS/pages/patients.php';
        if ($medicine && $row['available_medicine_id'] && $row['action'] !== 'deleted') {
            $href .= '?medicine_id=' . (int) $row['available_medicine_id'];
        } elseif ($consultation && $row['action'] === 'archived') {
            $href .= '?view=masterlist';
            if ($row['consultation_patient_id']) {
                $href .= '&patient_id=' . (int) $row['consultation_patient_id'];
            }
        } elseif (!$medicine && $row['record_available'] && !in_array($row['action'], ['deleted', 'archived'], true)) {
            $href .= $consultation ? '?consultation_id=' : '?patient_id=';
            $href .= (int) $row['entity_id'];
        }
        $notifications[] = [
            'id' => 'activity-' . $row['notification_id'],
            'medicine_id' => $medicine ? (int) $row['entity_id'] : null,
            'type' => $medicine ? 'inventory-activity' : 'patient-activity',
            'action' => $row['action'],
            'title' => $label . ' ' . $row['action'],
            'message' => $row['actor_name'] . ' ' . $row['action'] . ' ' .
                ($consultation ? 'a consultation for ' : '') . $row['entity_name'] . '.',
            'created_at' => str_replace(' ', 'T', $row['created_at']) . 'Z',
            'href' => $href,
        ];
    }
    return $notifications;
}

/** Only the latest active consultation of each type can still need a return visit. */
function followUpNotifications(mysqli $db): array
{
    $today = (new DateTimeImmutable('today', new DateTimeZone('Asia/Manila')))->format('Y-m-d');
    $statement = $db->prepare(
        "SELECT c.consultation_id, c.consultation_date,
                CONCAT_WS(' ', p.first_name, NULLIF(NULLIF(p.middle_name, ''), 'Not Stated'), p.last_name) AS patient_name,
                ct.type_name, iv.next_visit_date, DATEDIFF(iv.next_visit_date, ?) AS days_until
         FROM consultations c
         JOIN patients p ON p.patient_id = c.patient_id
         JOIN consultation_types ct ON ct.consultation_type_id = c.consultation_type_id
         JOIN consultation_statuses cs ON cs.status_id = c.status_id
         LEFT JOIN immunization_visits iv ON iv.consultation_id = c.consultation_id
         WHERE c.is_archived = 0 AND p.is_archived = 0
           AND (
               (iv.next_visit_date IS NOT NULL AND iv.next_visit_date <= DATE_ADD(?, INTERVAL 7 DAY))
               OR (iv.next_visit_date IS NULL
                   AND LOWER(REPLACE(REPLACE(cs.status_name, '-', ''), ' ', '')) = 'forfollowup')
           )
           AND NOT EXISTS (
               SELECT 1 FROM consultations newer
               WHERE newer.patient_id = c.patient_id
                 AND newer.consultation_type_id = c.consultation_type_id
                 AND newer.is_archived = 0
                 AND (newer.consultation_date > c.consultation_date
                      OR (newer.consultation_date = c.consultation_date
                          AND newer.consultation_id > c.consultation_id))
           )
         ORDER BY iv.next_visit_date IS NULL, iv.next_visit_date, c.consultation_date, c.consultation_id",
    );
    $statement->bind_param('ss', $today, $today);
    $statement->execute();
    $result = $statement->get_result();
    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        $due = $row['next_visit_date'];
        $days = (int) $row['days_until'];
        if ($due) {
            $date = (new DateTimeImmutable($due))->format('M j, Y');
            $message = $days < 0 ? 'Follow-up was due on ' . $date . '.'
                : ($days === 0 ? 'Follow-up is due today.' : 'Follow-up is due on ' . $date . '.');
        } else {
            $date = (new DateTimeImmutable($row['consultation_date']))->format('M j, Y');
            $message = 'Follow-up needed after the consultation on ' . $date . '; no return date recorded.';
        }
        $notifications[] = [
            'id' => 'follow-up-' . $row['consultation_id'],
            'type' => $due && $days < 0 ? 'follow-up-overdue' : 'follow-up',
            'title' => 'Follow-up: ' . $row['patient_name'],
            'message' => $row['type_name'] . ' — ' . $message,
            'href' => '/iBHIMS/pages/patients.php?consultation_id=' . (int) $row['consultation_id'],
        ];
    }
    $statement->close();
    return $notifications;
}
