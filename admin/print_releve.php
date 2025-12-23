<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    die("Accès refusé");
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Méthode invalide. Veuillez passer par le générateur.");
}

$mode = $_POST['mode'] ?? 'client';

// Common Client Data (From Form)
$display_client_name = $_POST['client_name'] ?? 'Client Inconnu';
$client_dn = $_POST['client_date_naissance'] ?? null;
$client_cin = $_POST['client_cin'] ?? null;
$client_addr = $_POST['client_adresse'] ?? null;

$items = [];
$totalGeneral = 0;
$date_debut = date('Y-m-d');
$date_fin = date('Y-m-d');

// DATE FORMAT HELPER


// ------------------------------------------------------------------
// LOGIC: MANUAL MODE
// ------------------------------------------------------------------
if ($mode === 'manual') {
    $manual_items = $_POST['manual_items'] ?? [];
    if (empty($manual_items)) die("Aucun article saisi.");

    foreach ($manual_items as $mItem) {
        // Build item structure matching DB
        $qty = floatval($mItem['quantite']);
        $price = floatval($mItem['prix']);
        $total = $qty * $price;
        
        $items[] = [
            'date_vente' => date('Y-m-d'),
            'numero_facture' => 'MANUEL',
            'nom_produit' => $mItem['designation'],
            'quantite' => $qty,
            'prix_unitaire' => $price,
            'prix_total' => $total
        ];
        $totalGeneral += $total;
    }

// ------------------------------------------------------------------
// LOGIC: CLIENT OR INVOICE MODE
// ------------------------------------------------------------------
} else {
    $client_id = $_POST['client_id'] ?? null;
    $selected_invoices = $_POST['invoices'] ?? [];

    if (empty($selected_invoices)) {
        die("Aucune facture sélectionnée.");
    }

    $pdo = getDB();

    // 1. Update Client Info (ONLY if we have a valid client_id)
    if ($client_id && is_numeric($client_id)) {
        // Only update if not empty
        $maj_dn = !empty($client_dn) ? $client_dn : null;
        $maj_cin = !empty($client_cin) ? $client_cin : null;
        $maj_addr = !empty($client_addr) ? $client_addr : null;

        $sqlUpd = "UPDATE clients SET 
                   date_naissance = COALESCE(?, date_naissance),
                   cin = COALESCE(?, cin),
                   adresse = COALESCE(?, adresse)
                   WHERE id = ?";
        $stmtUpd = $pdo->prepare($sqlUpd);
        $stmtUpd->execute([$maj_dn, $maj_cin, $maj_addr, $client_id]);
    }

    // 2. Fetch Items
    $placeholders = implode(',', array_fill(0, count($selected_invoices), '?'));
    $sql = "SELECT v.numero_facture, v.date_vente, 
                   dv.nom_produit, dv.quantite, dv.prix_unitaire, dv.prix_total
            FROM ventes v
            JOIN details_vente dv ON v.id = dv.vente_id
            WHERE v.numero_facture IN ($placeholders)
            ORDER BY v.date_vente ASC, v.numero_facture ASC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($selected_invoices);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate details
    if (!empty($items)) {
        $date_debut = $items[0]['date_vente'];
        $date_fin = $items[count($items)-1]['date_vente'];
        foreach($items as $item) {
            $totalGeneral += $item['prix_total'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Relevé - <?php echo htmlspecialchars($display_client_name); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            @page { margin: 5mm; size: A4 portrait; } /* Enforce Portrait */
            body { 
                -webkit-print-color-adjust: exact; 
                margin: 0; 
                width: 100%;
            }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-gray-100 print:bg-white text-sm font-sans text-gray-900">

    <!-- Actions -->
    <div class="max-w-[21cm] mx-auto mt-4 mb-4 no-print flex justify-between">
        <button onclick="window.print()" class="bg-blue-600 text-white px-6 py-2 rounded shadow font-bold hover:bg-blue-700">Imprimer</button>
        <button onclick="window.close()" class="bg-gray-500 text-white px-6 py-2 rounded shadow font-bold hover:bg-gray-600">Fermer</button>
    </div>

    <div class="max-w-[21cm] mx-auto bg-white p-6 shadow-lg print:shadow-none print:p-0">
        <!-- HEADER -->
        <div class="flex justify-between items-start mb-2 pb-2 border-b-2 border-gray-800">
            <div class="w-1/4 flex justify-center"><img src="../assets/images/repoblique.png" alt="Repoblique" class="h-20 w-auto object-contain"></div>
            <div class="flex-1 text-center">
                <h1 class="uppercase text-[10px] font-bold mb-1">Repoblikan'i Madagasikara</h1>
                <p class="text-[9px] italic mb-2">Fitiavana - Tanindrazana - Fandrosoana</p>
                <div class="w-12 h-px bg-gray-400 mx-auto my-1"></div>
                <h2 class="uppercase text-xs font-bold">Ministère de la Santé Publique</h2>
                <h3 class="uppercase text-[10px] font-bold mt-1 leading-tight">HOPITAL CHU PZAGA ANDROVA<br>MAHAJANGA</h3>
                <div class="flex justify-center mt-2">
                    <img src="../assets/images/chu.PNG" alt="CHU Logo" class="h-16 w-auto object-contain">
                </div>
            </div>
            <div class="w-1/4 flex justify-center"><img src="../assets/images/ministere_sante.jpg" alt="Ministère" class="h-20 w-auto object-contain"></div>
        </div>

        <!-- TITLE -->
        <h2 class="text-xl font-bold text-center uppercase underline decoration-2 underline-offset-4 mb-4">Relevé des Achats</h2>

        <!-- CLIENT INFO -->
        <div class="flex justify-between mb-4 p-2 bg-gray-50 border border-gray-200 rounded-lg print:border-none print:p-0">
            <div>
                <span class="block text-[10px] uppercase text-gray-500 tracking-wider mb-1">Client / Patient</span>
                <span class="block text-lg font-bold mb-1 leading-none"><?php echo htmlspecialchars($display_client_name); ?></span>
                
                <?php if($client_dn): ?>
                    <span class="block text-xs text-gray-700">Né(e) le : <?php echo formatDate($client_dn); ?></span>
                <?php endif; ?>
                
                <?php if($client_cin): ?>
                    <span class="block text-xs text-gray-700">CIN N° : <?php echo htmlspecialchars($client_cin); ?></span>
                <?php endif; ?>
                
                <?php if($client_addr): ?>
                    <span class="block text-xs text-gray-700">Adresse : <?php echo htmlspecialchars($client_addr); ?></span>
                <?php endif; ?>
            </div>
            <div class="text-right">
                <span class="block text-[10px] uppercase text-gray-500 tracking-wider mb-1">Période Concernée</span>
                <span class="block font-medium text-xs">Du <?php echo formatDate($date_debut); ?> au <?php echo formatDate($date_fin); ?></span>
            </div>
        </div>

        <!-- TABLE -->
        <table class="w-full border-collapse mb-4">
            <thead>
                <tr class="bg-gray-100 border-y-2 border-gray-800 text-[10px] uppercase">
                    <th class="p-1 text-left w-20">Date</th>
                    <th class="p-1 text-left">Désignation</th>
                    <th class="p-1 text-center w-12">Qté</th>
                    <th class="p-1 text-right w-20">P.U (Ar)</th>
                    <th class="p-1 text-right w-24">Total (Ar)</th>
                </tr>
            </thead>
            <tbody class="text-[10px]">
                <?php
                $currentInvoice = null;
                foreach($items as $item):
                    // Grouping Header
                    if($item['numero_facture'] !== $currentInvoice):
                        $currentInvoice = $item['numero_facture'];
                        // Don't show header grouping for Manual if it's just one fake invoice
                        if($mode === 'manual' && $currentInvoice === 'MANUEL') {
                            // Skip header row for manual mode to save space/clean look? 
                            // Or keep it for consistency. Let's keep it but make it generic.
                        } else {
                ?>
                    <tr class="bg-gray-50 border-t border-gray-300 print:bg-transparent">
                        <td colspan="5" class="p-1 pl-2 font-bold uppercase text-gray-700 bg-gray-100 print:bg-transparent">
                           <span class="inline-block">Facture N° : <?php echo $currentInvoice; ?></span>
                           <span class="font-normal italic text-gray-500 ml-2">- du <?php echo formatDate($item['date_vente']); ?></span>
                        </td>
                    </tr>
                <?php   } 
                    endif; 
                ?>

                <tr class="border-b border-gray-100">
                    <td class="p-1 text-gray-500 pl-3"><?php echo formatDate($item['date_vente']); ?></td>
                    <td class="p-1 font-medium"><?php echo htmlspecialchars($item['nom_produit']); ?></td>
                    <td class="p-1 text-center"><?php echo $item['quantite']; ?></td>
                    <td class="p-1 text-right text-gray-600"><?php echo number_format($item['prix_unitaire'], 0, ',', ' '); ?></td>
                    <td class="p-1 text-right font-bold"><?php echo number_format($item['prix_total'], 0, ',', ' '); ?></td>
                </tr>

                <?php endforeach; ?>
            
                <!-- TOTAL FOOTER -->
                 <tr class="bg-gray-50 font-bold border-t-2 border-gray-800 text-xs">
                    <td colspan="4" class="p-2 text-right uppercase">Total Général</td>
                    <td class="p-2 text-right"><?php echo number_format($totalGeneral, 0, ',', ' '); ?> Ar</td>
                </tr>
            </tbody>
        </table>

        <!-- TOTAL TEXT -->
         <div class="mb-8 text-xs">
            <p class="italic">Arrêté le présent relevé à la somme de : <span class="font-bold underline ml-1">
                <?php echo number_format($totalGeneral, 0, ',', ' '); ?> Ariary
            </span></p>
        </div>

        <!-- SIGNATURES -->
        <div class="flex justify-between items-start mt-8">
            <div class="text-center w-1/3">
                <p class="font-bold text-[10px] uppercase mb-12">Le Client</p>
                <div class="border-t border-gray-400 w-1/2 mx-auto"></div>
            </div>
            <div class="text-center w-1/3">
                <p class="font-bold text-[10px] uppercase mb-2">Le Pharmacien Responsable</p>
                <p class="text-[9px] italic text-gray-500 mb-12">(Signature et Cachet)</p>
                <div class="border-t border-gray-400 w-1/2 mx-auto"></div>
            </div>
        </div>
    </div>
</body>
</html>
