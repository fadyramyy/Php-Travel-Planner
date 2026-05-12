<?php
class DocumentController {
    public function handleActions(int $tripId): string {
        $msg = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_document_id'])) {
            $msg = $this->deleteDocument($tripId, (int)$_POST['delete_document_id']);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf'])) {
            $msg = $this->uploadDocument($tripId, $_POST, $_FILES['pdf']);
        }

        return $msg;
    }

    public function deleteDocument(int $tripId, int $docId): string {
        $check = db()->prepare('SELECT uploaded_by,title,filename FROM documents WHERE id=? AND trip_id=?');
        $check->execute([$docId, $tripId]);
        $doc = $check->fetch(PDO::FETCH_ASSOC);

        if ($doc && (canManageTrip($tripId) || (int)$doc['uploaded_by'] === (int)user()['id'])) {
            db()->prepare('DELETE FROM documents WHERE id=? AND trip_id=?')->execute([$docId, $tripId]);
            $path = '../uploads/' . $doc['filename'];
            if (is_file($path)) @unlink($path);
            audit('Delete Document', $doc['title']);
            return 'Document deleted.';
        }

        return 'You are not allowed to delete this document.';
    }

    public function uploadDocument(int $tripId, array $data, array $file): string {
        if ($file['error'] == 0 && strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) === 'pdf') {
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $file['name']);
            move_uploaded_file($file['tmp_name'], '../uploads/' . $filename);
            db()->prepare('INSERT INTO documents(trip_id,activity_id,uploaded_by,title,filename,type,is_sensitive) VALUES(?,?,?,?,?,?,?)')->execute([
                $tripId,
                $data['activity_id'] ?: null,
                user()['id'],
                $data['title'],
                $filename,
                $data['type'],
                isset($data['is_sensitive']) ? 1 : 0
            ]);
            audit('Upload Document', $data['title']);
            return 'PDF uploaded successfully.';
        }

        return 'Please upload a valid PDF only.';
    }

    public function listActivitiesForSelect(int $tripId): array {
        $stmt = db()->prepare('SELECT id,name FROM activities WHERE trip_id=? ORDER BY activity_date');
        $stmt->execute([$tripId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listDocuments(int $tripId): array {
        $stmt = db()->prepare('SELECT d.*,u.name uploader,a.name activity FROM documents d JOIN users u ON u.id=d.uploaded_by LEFT JOIN activities a ON a.id=d.activity_id WHERE d.trip_id=? ORDER BY d.id DESC');
        $stmt->execute([$tripId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function canViewDocument(array $document, int $tripId): bool {
        if ((int)$document['is_sensitive'] !== 1) return true;
        return canManageTrip($tripId) || (int)$document['uploaded_by'] === (int)user()['id'];
    }
}
?>
