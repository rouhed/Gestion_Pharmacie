<?php
require_once '../../config/config.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Non autorisé']);
    exit;
}

$action = $_GET['action'] ?? '';
$pdo = getDB();

try {
    // -------------------------------------------------------------
    // ACTION: SEARCH CUSTOMERS
    // -------------------------------------------------------------
    if ($action === 'search_clients') {
        $term = trim($_GET['term'] ?? '');
        
        if (strlen($term) < 2) {
            echo json_encode([]);
            exit;
        }

        // Logic: Search by Nom, Prenom (handling NULLs), or Entreprise
        // Logic: Search by Nom, Prenom (handling NULLs), or Entreprise
        // NOTE: We use distinct parameter names (:t1, :t2...) because some PDO configs do not allow reusing the same named param.
        $sql = "SELECT c.id, c.nom, c.prenom, c.entreprise, c.date_naissance, c.cin, c.adresse,
                       (SELECT COUNT(*) FROM ventes v WHERE v.client_id = c.id) as nombre_achats
                FROM clients c
                WHERE c.nom LIKE :t1 
                   OR IFNULL(c.prenom, '') LIKE :t2 
                   OR CONCAT(c.nom, ' ', IFNULL(c.prenom, '')) LIKE :t3
                   OR CONCAT(IFNULL(c.prenom, ''), ' ', c.nom) LIKE :t4
                   OR c.entreprise LIKE :t5
                ORDER BY nombre_achats DESC, c.nom ASC 
                LIMIT 20";
        
        $stmt = $pdo->prepare($sql);
        $termLike = "%$term%";
        $stmt->execute([
            ':t1' => $termLike,
            ':t2' => $termLike,
            ':t3' => $termLike,
            ':t4' => $termLike,
            ':t5' => $termLike
        ]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }



    // -------------------------------------------------------------
    // ACTION: SEARCH INVOICES (Method 2)
    // -------------------------------------------------------------
    elseif ($action === 'search_invoices') {
        $term = trim($_GET['term'] ?? '');
        
        if (strlen($term) < 2) {
            echo json_encode([]);
            exit;
        }

        // Search by Invoice Number
        // Alias montant_total -> total_facture for frontend consistency
        $sql = "SELECT id, numero_facture, date_vente, client_id, montant_total as total_facture
                FROM ventes 
                WHERE numero_facture LIKE :term 
                ORDER BY date_vente DESC 
                LIMIT 10";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':term' => "%$term%"]);
        $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch client name AND ITEMS for each invoice
        foreach ($invoices as &$inv) {
            // 1. Client Info
            if ($inv['client_id']) {
                $stmtC = $pdo->prepare("SELECT nom, prenom FROM clients WHERE id = ?");
                $stmtC->execute([$inv['client_id']]);
                $c = $stmtC->fetch(PDO::FETCH_ASSOC);
                $inv['client_name'] = $c ? ($c['nom'] . ' ' . ($c['prenom']??'')) : 'Client Inconnu';
            } else {
                $inv['client_name'] = 'Client Anonyme';
            }

            // 2. Items
            $stmtItems = $pdo->prepare("SELECT nom_produit, quantite, prix_total FROM details_vente WHERE vente_id = ?");
            $stmtItems->execute([$inv['id']]);
            $inv['items'] = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
        }

        echo json_encode($invoices);
    }

    // -------------------------------------------------------------
    // ACTION: GET INVOICE DATA (Method 2 Selection)
    // -------------------------------------------------------------
    elseif ($action === 'get_invoice_data') {
        $invoice_num = $_GET['numero_facture'] ?? '';

        if (!$invoice_num) {
            throw new Exception("Numéro de facture manquant");
        }

        $sql = "SELECT v.id as vente_id, v.numero_facture, v.date_vente, 
                       dv.id as detail_id, dv.nom_produit, dv.quantite, dv.prix_unitaire, dv.prix_total
                FROM ventes v
                JOIN details_vente dv ON v.id = dv.vente_id
                WHERE v.numero_facture = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$invoice_num]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['items' => $items]);
    }

    // -------------------------------------------------------------
    // ACTION: GET CLIENT PURCHASES (Grouped by Invoice)
    // -------------------------------------------------------------
    elseif ($action === 'get_client_purchases') {
        $client_id = $_GET['client_id'] ?? 0;

        if (!$client_id) {
            throw new Exception("ID Client manquant");
        }

        // Fetch all items for this client, ordered by Invoice then Date
        $sql = "SELECT v.id as vente_id, v.numero_facture, v.date_vente, 
                       dv.id as detail_id, dv.nom_produit, dv.quantite, dv.prix_unitaire, dv.prix_total
                FROM ventes v
                JOIN details_vente dv ON v.id = dv.vente_id
                WHERE v.client_id = ?
                ORDER BY v.date_vente DESC, v.numero_facture DESC"; // Date desc usually better for history
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$client_id]);
        $rawItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Group by Invoice
        $invoices = [];
        foreach ($rawItems as $item) {
            $invNum = $item['numero_facture'];
            if (!isset($invoices[$invNum])) {
                $invoices[$invNum] = [
                    'numero_facture' => $invNum,
                    'date_vente' => $item['date_vente'],
                    'vente_id' => $item['vente_id'],
                    'items' => [],
                    'total_facture' => 0
                ];
            }
            $invoices[$invNum]['items'][] = $item;
            $invoices[$invNum]['total_facture'] += $item['prix_total'];
        }

        // Re-index to array for JSON
        echo json_encode(['invoices' => array_values($invoices)]);
    }

    // -------------------------------------------------------------
    // ACTION: SEARCH PRODUCTS (For Manual Entry)
    // -------------------------------------------------------------
    elseif ($action === 'search_products') {
        $term = trim($_GET['term'] ?? '');
        if (strlen($term) < 2) {
             echo json_encode([]);
             exit;
        }
        
        // Helper to search products
        $searchQuery = function($table) use ($pdo, $term) {
            $sql = "SELECT id, nom_produit, prix_vente, code_produit 
                    FROM $table 
                    WHERE nom_produit LIKE :t1 OR code_produit LIKE :t2
                    ORDER BY nom_produit ASC 
                    LIMIT 20";
            $stmt = $pdo->prepare($sql);
            $like = "%$term%";
            $stmt->execute([':t1' => $like, ':t2' => $like]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        };

        try {
            // Try View first
            echo json_encode($searchQuery('vue_produits_detailles'));
        } catch (Exception $e) {
            try {
                // Fallback to Table
                echo json_encode($searchQuery('produits'));
            } catch (Exception $e2) {
                // Both failed, return error
                echo json_encode(['error' => 'DB Error: ' . $e2->getMessage()]);
            }
        }
    }

    // Debug logging
    // file_put_contents('debug_api_log.txt', print_r($_GET, true), FILE_APPEND);

    else {
        throw new Exception("Action inconnue: " . htmlspecialchars($action));
    }

} catch (Exception $e) {
    // Return 200 but with error field to avoid fetch() throwing immediately on HTTP 400
    // http_response_code(400); 
    echo json_encode(['error' => $e->getMessage()]);
}
