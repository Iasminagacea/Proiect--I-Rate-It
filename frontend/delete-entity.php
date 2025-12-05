<?php
// Acest script se ocupă de ștergerea entităților
// Poate fi accesat doar de administratori

require_once '../backend/config/config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION['user_id']) || !$_SESSION['is_admin']) {
    header('Location: index.php');
    exit;
}

// Verifică dacă există ID-ul entității
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['error_message'] = "ID-ul entității lipsește.";
    header('Location: index.php');
    exit;
}

$entity_id = intval($_GET['id']);

try {
    // Începe o tranzacție pentru a asigura integritatea datelor
    $conn->beginTransaction();
    
    // Verifică dacă entitatea există
    $stmt = $conn->prepare("SELECT name FROM entities WHERE id = ?");
    $stmt->execute([$entity_id]);
    $entity = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$entity) {
        $conn->rollBack();
        $_SESSION['error_message'] = "Entitatea cu ID-ul specificat nu există.";
        header('Location: index.php');
        exit;
    }
    
    $stmt = $conn->prepare("DELETE FROM reviews WHERE entity_id = ?");
    $stmt->execute([$entity_id]);
    
    $stmt = $conn->prepare("DELETE FROM entities WHERE id = ?");
    $stmt->execute([$entity_id]);
    
    // Confirmă tranzacția
    $conn->commit();
    
    // Setează mesajul de succes
    $_SESSION['success_message'] = "Entitatea '{$entity['name']}' a fost ștearsă cu succes.";
    
    // Redirecționează la pagina principală
    header('Location: index.php');
    exit;
    
} catch(PDOException $e) {
    // Dacă apare o eroare, anulează tranzacția
    $conn->rollBack();
    $_SESSION['error_message'] = "Eroare la ștergerea entității: " . $e->getMessage();
    header('Location: entity-detail.php?id=' . $entity_id);
    exit;
}
?>
