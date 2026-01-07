<?php
class Document {

    public static function create($data) {
        $db = Database::connect();

        $stmt = $db->prepare("
            INSERT INTO documents
            (type, number, tenant_id, room_id, issue_date, year, month,
             subtotal, vat, wht, total, locked_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW())
        ");

        $stmt->execute([
            $data['type'],
            $data['number'],
            $data['tenant_id'],
            $data['room_id'],
            date('Y-m-d'),
            date('Y'),
            date('m'),
            $data['subtotal'],
            $data['vat'],
            $data['wht'],
            $data['total']
        ]);

        return $db->lastInsertId();
    }
}
