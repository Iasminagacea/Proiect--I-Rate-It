<?php
// Check if entity ID is provided
$entity_id = $_GET['id'] ?? null;

if (!$entity_id || !is_numeric($entity_id)) {
    header('Location: index.html');
    exit;
}

// Redirect to HTML version with entity ID
header('Location: entity-detail.html?id=' . $entity_id);
exit;
?>
