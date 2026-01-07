<?php
class DocumentNumberService {

    public static function generate($type) {
        $db = Database::connect();
        $year = date('Y');
        $prefix = strtoupper($type);

        $stmt = $db->prepare("
            SELECT COUNT(*) FROM documents 
            WHERE type = ? AND year = ?
        ");
        $stmt->execute([$type, $year]);

        $run = str_pad($stmt->fetchColumn() + 1, 5, '0', STR_PAD_LEFT);

        return "{$prefix}-{$year}-{$run}";
    }
}
