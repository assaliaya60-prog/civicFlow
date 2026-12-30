<?php
require_once __DIR__ . '/../../shared/auth.php';
require_once __DIR__ . '/../../shared/csrf.php';

requireAgent();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/CivicFlow/membre4_agent/dashboard-agent.php');
}

verifyCsrf();

$action = $_POST['action'] ?? 'update_status';
$id = filter_input(INPUT_POST, 'signalement_id', FILTER_VALIDATE_INT);
if (!$id || !is_string($action)) {
    setFlash('danger', 'Données invalides.');
    redirect('/CivicFlow/membre4_agent/dashboard-agent.php');
}

if ($action === 'assign_service') {
    $serviceId = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);

    if (!$serviceId) {
        setFlash('danger', 'Veuillez choisir un service valide.');
        redirect('/CivicFlow/membre4_agent/dashboard-agent.php');
    }

    try {
        $pdo->beginTransaction();

        $reportStmt = $pdo->prepare("
            SELECT id, utilisateur_id, statut, agent_id
            FROM signalements
            WHERE id = :id
            FOR UPDATE
        ");
        $reportStmt->execute([':id' => $id]);
        $report = $reportStmt->fetch();

        if (!$report) {
            throw new RuntimeException('Signalement introuvable.');
        }

        if (
            $report['agent_id'] !== null &&
            (int) $report['agent_id'] !== (int) currentUser()['id']
        ) {
            throw new RuntimeException('Ce signalement est déjà affecté à un autre agent.');
        }

        if (in_array($report['statut'], ['resolu', 'rejete'], true)) {
            throw new RuntimeException('Ce signalement est déjà clôturé.');
        }

        $serviceStmt = $pdo->prepare("
            SELECT nom
            FROM services
            WHERE id = :id AND actif = 1
        ");
        $serviceStmt->execute([':id' => $serviceId]);
        $service = $serviceStmt->fetch();

        if (!$service) {
            throw new RuntimeException('Le service choisi est indisponible.');
        }

        $assign = $pdo->prepare("
            UPDATE signalements
            SET service_id = :service_id,
                agent_id = :agent_id,
                date_modification = NOW()
            WHERE id = :id
        ");
        $assign->execute([
            ':service_id' => $serviceId,
            ':agent_id' => currentUser()['id'],
            ':id' => $id
        ]);

        $notification = $pdo->prepare("
            INSERT INTO notifications
            (utilisateur_id, signalement_id, titre, message, lu, date_creation)
            VALUES (:user_id, :report_id, :title, :message, 0, NOW())
        ");
        $notification->execute([
            ':user_id' => $report['utilisateur_id'],
            ':report_id' => $id,
            ':title' => 'Service affecté à votre signalement',
            ':message' => 'Votre signalement a été affecté au service : ' . $service['nom']
        ]);

        $pdo->commit();
        setFlash('success', 'Le service a été affecté au signalement.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if (!($e instanceof RuntimeException)) {
            error_log($e->getMessage());
        }

        setFlash('danger', $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Erreur pendant l’affectation du service.');
    }

    redirect('/CivicFlow/membre4_agent/dashboard-agent.php');
}

if ($action !== 'update_status') {
    setFlash('danger', 'Action invalide.');
    redirect('/CivicFlow/membre4_agent/dashboard-agent.php');
}

$statut = $_POST['statut'] ?? '';
$motif = trim($_POST['motif_rejet'] ?? '');
$commentaire = trim($_POST['commentaire'] ?? '');
$allowed = ['valide', 'en_cours', 'resolu', 'rejete'];

if (!is_string($statut) || !in_array($statut, $allowed, true)) {
    setFlash('danger', 'Données invalides.');
    redirect('/CivicFlow/membre4_agent/dashboard-agent.php');
}

if ($statut === 'rejete' && $motif === '') {
    setFlash('danger', 'Le motif du rejet est obligatoire.');
    redirect('/CivicFlow/membre4_agent/dashboard-agent.php');
}

$photoResolution = null;

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT id, utilisateur_id, statut, agent_id
        FROM signalements
        WHERE id = :id
        FOR UPDATE
    ");
    $stmt->execute([':id' => $id]);
    $report = $stmt->fetch();

    if (!$report) {
        throw new RuntimeException('Signalement introuvable.');
    }

    if (
        $report['agent_id'] !== null &&
        (int) $report['agent_id'] !== (int) currentUser()['id']
    ) {
        throw new RuntimeException('Ce signalement est affecté à un autre agent.');
    }

    if (!in_array($report['statut'], ['recu', 'valide', 'en_cours', 'resolu', 'rejete'], true)) {
        throw new RuntimeException('Statut actuel invalide.');
    }

    if (in_array($report['statut'], ['resolu', 'rejete'], true)) {
        throw new RuntimeException('Ce signalement est déjà clôturé.');
    }

    if (!empty($_FILES['photo_resolution']['name'])) {
        if ($_FILES['photo_resolution']['error'] !== UPLOAD_ERR_OK ||
            $_FILES['photo_resolution']['size'] > 3 * 1024 * 1024) {
            throw new RuntimeException('Photo invalide ou trop volumineuse.');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['photo_resolution']['tmp_name']);
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowedMimes[$mime])) {
            throw new RuntimeException('Format de photo non autorisé.');
        }

        $folder = __DIR__ . '/../../uploads/resolutions/';
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime];

        if (!move_uploaded_file($_FILES['photo_resolution']['tmp_name'], $folder . $filename)) {
            throw new RuntimeException('Impossible de sauvegarder la photo.');
        }

        $photoResolution = 'uploads/resolutions/' . $filename;
    }

    $update = $pdo->prepare("
        UPDATE signalements
        SET statut = :statut,
            motif_rejet = :motif,
            agent_id = :agent_id,
            photo_resolution = COALESCE(:photo, photo_resolution),
            date_modification = NOW()
        WHERE id = :id
    ");
    $update->execute([
        ':statut' => $statut,
        ':motif' => $statut === 'rejete' ? $motif : null,
        ':agent_id' => currentUser()['id'],
        ':photo' => $photoResolution,
        ':id' => $id
    ]);

    $history = $pdo->prepare("
        INSERT INTO historique_statuts
        (signalement_id, ancien_statut, nouveau_statut, utilisateur_id, date_creation)
        VALUES (:id, :old_status, :new_status, :user_id, NOW())
    ");
    $history->execute([
        ':id' => $id,
        ':old_status' => $report['statut'],
        ':new_status' => $statut,
        ':user_id' => currentUser()['id']
    ]);

    if ($commentaire !== '') {
        $comment = $pdo->prepare("
            INSERT INTO commentaires
            (signalement_id, utilisateur_id, contenu, date_creation)
            VALUES (:report_id, :user_id, :content, NOW())
        ");
        $comment->execute([
            ':report_id' => $id,
            ':user_id' => currentUser()['id'],
            ':content' => $commentaire
        ]);
    }

    $message = 'Le statut de votre signalement est maintenant : ' . $statut;
    if ($statut === 'rejete') {
        $message .= '. Motif : ' . $motif;
    }

    $notification = $pdo->prepare("
        INSERT INTO notifications
        (utilisateur_id, signalement_id, titre, message, lu, date_creation)
        VALUES (:user_id, :report_id, :title, :message, 0, NOW())
    ");
    $notification->execute([
        ':user_id' => $report['utilisateur_id'],
        ':report_id' => $id,
        ':title' => 'Mise à jour de votre signalement',
        ':message' => $message
    ]);

    $pdo->commit();

    setFlash('success', 'Le signalement a été mis à jour.');
    redirect('/CivicFlow/membre4_agent/dashboard-agent.php');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($photoResolution !== null) {
        $savedFile = __DIR__ . '/../../' . $photoResolution;
        if (is_file($savedFile)) {
            unlink($savedFile);
        }
    }

    if (!($e instanceof RuntimeException)) {
        error_log($e->getMessage());
    }

    setFlash('danger', $e instanceof RuntimeException
        ? $e->getMessage()
        : 'Erreur pendant la mise à jour du signalement.');
    redirect('/CivicFlow/membre4_agent/dashboard-agent.php');
}