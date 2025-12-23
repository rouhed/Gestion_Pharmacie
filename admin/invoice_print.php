<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$saleId = $_GET['id'] ?? 0;
$source = $_GET['source'] ?? 'history'; // Default to 'history' (safe mode) if not specified

try {
    $pdo = getDB();
    
    // Fetch Sale Info
    $stmt = $pdo->prepare("
        SELECT v.*, 
               c.nom as nom_client, c.prenom as prenom_client, c.telephone,
               u.nom as nom_pharma, u.prenom as prenom_pharma
        FROM ventes v
        LEFT JOIN clients c ON v.client_id = c.id
        LEFT JOIN utilisateurs u ON v.pharmacien_id = u.id
        WHERE v.id = ?
    ");
    $stmt->execute([$saleId]);
    $sale = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sale) {
        die("Facture introuvable ou déjà annulée.");
    }

    // Fetch Details
    $stmtDetails = $pdo->prepare("SELECT * FROM details_vente WHERE vente_id = ?");
    $stmtDetails->execute([$saleId]);
    $items = $stmtDetails->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Admin Phone for Header
    $stmtAdmin = $pdo->prepare("SELECT telephone FROM utilisateurs WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
    $stmtAdmin->execute();
    $adminInfo = $stmtAdmin->fetch(PDO::FETCH_ASSOC);
    $hospitalPhone = $adminInfo['telephone'] ?? '+261 32 00 000 00';

} catch (PDOException $e) {
    die("Erreur: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ticket #<?= htmlspecialchars($sale['numero_facture']) ?></title>
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            background-color: #f3f4f6;
            margin: 0;
            padding: 20px;
        }
        
        .ticket {
            width: 80mm;
            background-color: white;
            margin: auto;
            padding: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        .header { text-align: center; margin-bottom: 10px; border-bottom: 1px dashed #000; padding-bottom: 5px; }
        .logo { font-weight: bold; font-size: 16px; display: block; }
        .info { font-size: 10px; color: #333; }
        
        .meta { margin-bottom: 10px; font-size: 11px; }
        .meta p { margin: 2px 0; }

        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 11px; }
        /* FIX: Explicitly right-align the last header column */
        .items-table th { text-align: left; border-bottom: 1px solid #000; }
        .items-table th:last-child { text-align: right; }
        
        .items-table td { padding: 4px 0; }
        .col-qty { width: 30px; text-align: center; }
        .col-price { text-align: right; }
        
        .totals { border-top: 1px dashed #000; padding-top: 5px; text-align: right; font-size: 12px; }
        .total-row { display: flex; justify-content: space-between; margin-bottom: 2px; }
        .grand-total { font-weight: bold; font-size: 14px; margin-top: 5px; }
        
        .footer { text-align: center; margin-top: 15px; font-size: 10px; border-top: 1px dashed #000; padding-top: 5px; }
        
        .actions { margin-top: 20px; text-align: center; display: flex; justify-content: center; gap: 5px; flex-wrap: wrap; }
        .btn { padding: 8px 15px; cursor: pointer; background: #333; color: white; border: none; border-radius: 4px; text-decoration: none; font-size: 12px; }
        .btn:hover { background: #000; }
        .btn-close { background: #666; }
        .btn-cancel { background: #ef4444; color: white; }
        .btn-cancel:hover { background: #dc2626; }

        @media print {
            body { background: none; padding: 0; }
            .ticket { width: 100%; box-shadow: none; margin: 0; padding: 0; }
            .actions { display: none; }
            @page { margin: 0 1mm; size: auto; }
        }
    </style>
</head>
<body>

    <div class="ticket">
        
        <div class="header">
            <span class="logo">CHU PZAGA ANDROVA</span>
            <div class="info">
                Service Pharmacie<br>
                Mahajanga<br>
                Tel: <?= htmlspecialchars($hospitalPhone) ?>
            </div>
        </div>

        <div class="meta">
            <p><strong>Date:</strong> <?= date('d/m/Y H:i', strtotime($sale['date_vente'])) ?></p>
            <p><strong>Ticket:</strong> <?= htmlspecialchars($sale['numero_facture']) ?></p>
            <?php if ($sale['nom_client']): ?>
                <p><strong>Client:</strong> <?= htmlspecialchars($sale['nom_client']) ?></p>
            <?php endif; ?>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Art.</th>
                    <th class="col-qty">Qté</th>
                    <th class="col-price">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['nom_produit']) ?></td>
                    <td class="col-qty">x<?= $item['quantite'] ?></td>
                    <td class="col-price"><?= number_format($item['prix_total'], 0, ',', ' ') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="totals">
            <div class="total-row">
                <span>Total</span>
                <span class="grand-total"><?= number_format($sale['montant_total'], 0, ',', ' ') ?> Ar</span>
            </div>
            <div class="total-row" style="font-size: 10px; margin-top: 5px;">
                <span>Paiement: <?= ucfirst($sale['mode_paiement']) ?></span>
            </div>
        </div>

        <div class="footer">
            <p>MERCI DE VOTRE VISITE</p>
            <p>Bon rétablissement !</p>
        </div>

        <div class="actions no-print">
            <?php if ($source !== 'new'): ?>
            <button onclick="window.close()" class="btn btn-close">Fermer</button>
            <?php endif; ?>
            <button onclick="window.print()" class="btn">Imprimer</button>
            <?php if ($source === 'new'): ?>
                <button onclick="cancelSale(<?= $saleId ?>)" class="btn btn-cancel">Annuler la vente</button>
            <?php endif; ?>
        </div>

    </div>

    <script>
        async function cancelSale(id) {
            if (!confirm("Voulez-vous vraiment ANNULER cette vente ?\n\nLe stock sera restauré et la facture supprimée.")) {
                return;
            }

            try {
                const response = await fetch('ajax/cancel_sale.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ sale_id: id })
                });

                const result = await response.json();

                if (result.success) {
                    alert('Vente annulée avec succès.');
                    
                    // Check if inside modal
                    if (window.parent && typeof window.parent.closeInvoiceModal === 'function') {
                        window.parent.closeInvoiceModal();
                    } else {
                        window.close();
                    }
                } else {
                    alert('Erreur: ' + result.message);
                }
            } catch (error) {
                console.error(error);
                alert('Erreur technique lors de l\'annulation.');
            }
        }
    </script>
</body>
</html>
