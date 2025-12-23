<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

if (!canAccessReimbursement('manuel')) {
    setFlash('error', "Accès refusé. Permission 'Manuel' requise.");
    redirect('dashboard.php');
}

$pageTitle = 'Remboursement';
$pageSubtitle = 'Nouvelle demande - Manuel';
$currentPage = 'remboursements';

ob_start();
?>
<!-- SIDEBAR (Pharmacien) -->
<a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-home w-5"></i>
    <span class="font-medium">Tableau de bord</span>
</a>
<a href="fournisseurs.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-truck w-5"></i>
    <span class="font-medium">Mes Fournisseurs</span>
</a>
<a href="stock.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-boxes w-5"></i>
    <span class="font-medium">Stock Médicaux</span>
</a>
<a href="ventes.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-shopping-cart w-5"></i>
    <span class="font-medium">Mon Vente</span>
</a>
<a href="historique_ventes.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-history w-5"></i>
    <span class="font-medium">Historique des Ventes</span>
</a>
<a href="remboursements.php" class="sidebar-active flex items-center space-x-3 px-4 py-3 rounded-lg mb-2">
    <i class="fas fa-file-invoice-dollar w-5"></i>
    <span class="font-medium">Remboursement</span>
</a>
<a href="profil.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-user-circle w-5"></i>
    <span class="font-medium">Mon Profil</span>
</a>
<?php
$sidebarMenu = ob_get_clean();

ob_start();
?>

<div class="max-w-7xl mx-auto flex space-x-6">
    
    <!-- SUB-SIDEBAR -->
    <div class="w-64 flex-shrink-0">
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="p-4 bg-gray-50 border-b border-gray-100 font-bold text-gray-700">
                MENU REMBOURSEMENT
            </div>
            <nav class="space-y-1 p-2">
                <a href="remboursements.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-all">
                    <i class="fas fa-user w-5"></i>
                    <span>Par Client</span>
                </a>
                <a href="remboursements_facture.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-all">
                    <i class="fas fa-file-invoice w-5"></i>
                    <span>Par Facture</span>
                </a>
                <a href="remboursements_manuel.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg bg-purple-50 text-purple-700 font-bold shadow-sm border-l-4 border-purple-600 transition-all">
                    <i class="fas fa-pen-fancy w-5"></i>
                    <span>Manuel</span>
                </a>
            </nav>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="flex-1 space-y-6">

        <!-- MAIN FORM -->
        <form id="reimbursementForm" action="../admin/print_releve.php" method="POST" target="_blank" onsubmit="handleFormSubmit(event)" novalidate>
            <input type="hidden" name="mode" value="manual">
            
            <!-- MANUAL ENTRY TABLE -->
            <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-purple-600">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Saisie Manuelle</h2>
                <div class="overflow-visible min-h-[300px]"> 
                    <table class="w-full text-sm text-left relative"> 
                        <thead class="bg-gray-50 uppercase text-gray-600">
                            <tr>
                                <th class="p-3">Désignation</th>
                                <th class="p-3 w-24">Qté</th>
                                <th class="p-3 w-32">P.U (Ar)</th>
                                <th class="p-3 w-32">Total</th>
                                <th class="p-3 w-10"></th>
                            </tr>
                        </thead>
                        <tbody id="manualItemsBody">
                            <!-- Rows -->
                        </tbody>
                    </table>
                    <button type="button" onclick="addManualRow()" class="mt-4 px-4 py-2 bg-purple-100 text-purple-700 rounded-lg hover:bg-purple-200 font-bold text-sm">
                        <i class="fas fa-plus mr-1"></i> Ajouter une ligne
                    </button>
                </div>
            </div>

            <!-- CLIENT INFO FORM -->
            <div id="clientInfoContainer" class="bg-white rounded-xl shadow-md mt-6 overflow-hidden">
                <div class="p-4 bg-gray-800 text-white font-bold flex items-center">
                    <i class="fas fa-user-tag mr-2"></i> Informations du Client (A remplir)
                </div>
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="col-span-1 md:col-span-2 lg:col-span-1">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nom Complet *</label>
                        <input type="text" name="client_name" id="displayClientNameInput" required 
                               class="w-full rounded-lg border-gray-300 p-2 text-sm font-bold bg-gray-50 focus:bg-white" placeholder="Nom du client">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Date de Naissance</label>
                        <input type="date" name="client_date_naissance" class="w-full rounded-lg border-gray-300 p-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">N° CIN</label>
                        <input type="text" name="client_cin" placeholder="ex: 123 456..." class="w-full rounded-lg border-gray-300 p-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Adresse</label>
                        <input type="text" name="client_adresse" placeholder="Adresse" class="w-full rounded-lg border-gray-300 p-2 text-sm">
                    </div>
                </div>
                
                <div class="p-6 bg-gray-50 border-t border-gray-200">
                    <button type="submit" class="w-full bg-purple-600 hover:bg-purple-700 text-white font-bold py-4 rounded-xl shadow-lg transition-transform hover:-translate-y-1 flex justify-center items-center text-lg">
                        <i class="fas fa-print mr-2"></i>
                        Générer le Relevé
                    </button>
                </div>
            </div>

        </form>
    </div>
</div>

<script>
    // Close dropdowns when clicking outside
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.suggestion-box') && !e.target.closest('input[name*="designation"]')) {
            document.querySelectorAll('.suggestion-box').forEach(el => el.classList.add('hidden'));
        }
    });

    function addManualRow() {
        const tbody = document.getElementById('manualItemsBody');
        const idx = new Date().getTime(); 
        const row = document.createElement('tr');
        row.className = "relative group"; 
        
        row.innerHTML = `
            <td class="p-1 relative">
                <input type="text" name="manual_items[${idx}][designation]" autocomplete="off" required 
                       class="w-full border-gray-300 rounded text-sm relative z-20" placeholder="Tapez pour chercher..."
                       oninput="handleSearch(this)" onfocus="handleSearch(this)">
                <!-- Dropdown ABSOLUTE with higher z-index -->
                <div class="suggestion-box hidden absolute top-10 left-0 w-full bg-white border border-gray-200 shadow-2xl rounded-lg z-50 max-h-60 overflow-y-auto"></div>
            </td>
            <td class="p-1"><input type="number" name="manual_items[${idx}][quantite]" required min="1" value="1" class="w-full border-gray-300 rounded text-sm text-center" oninput="updateTotals()"></td>
            <td class="p-1"><input type="number" name="manual_items[${idx}][prix]" required min="0" step="1" class="w-full border-gray-300 rounded text-sm text-right calc-row" oninput="updateTotals()"></td>
            <td class="p-1 text-right font-bold text-gray-700 calc-total px-2">0</td>
            <td class="p-1 text-center"><button type="button" onclick="this.closest('tr').remove(); updateTotals();" class="text-red-500 hover:text-red-700"><i class="fas fa-times"></i></button></td>
        `;
        tbody.appendChild(row);
        row.querySelector('input').focus();
    }
    
    let debounceTimer = null;

    function handleSearch(input) {
        const box = input.nextElementSibling;
        const term = input.value.trim();

        // If empty or short, hide
        if (term.length < 1) {
            box.classList.add('hidden');
            return;
        }
        
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            box.innerHTML = '<div class="p-2 text-gray-400 text-xs italic">Recherche...</div>';
            box.classList.remove('hidden');

            fetch(`../admin/ajax/reimbursement_api.php?action=search_products&term=${encodeURIComponent(term)}`)
                .then(r => r.text()) // Get text first to debug
                .then(raw => {
                    let data;
                    try {
                        data = JSON.parse(raw);
                    } catch (e) {
                         console.error("JSON Parse Error", raw);
                         throw new Error("Réponse serveur invalide (Non-JSON)");
                    }

                    if (data.error) {
                        throw new Error(data.error);
                    }
                    if (!Array.isArray(data)) {
                        throw new Error("Format de données incorrect");
                    }

                    box.innerHTML = '';
                    if (data.length === 0) {
                        box.innerHTML = '<div class="p-2 text-gray-400 text-xs italic">Aucun résultat (Saisie libre)</div>';
                    } else {
                        data.forEach(prod => {
                            const div = document.createElement('div');
                            div.className = "p-2 hover:bg-purple-50 cursor-pointer text-sm border-b border-gray-50 flex justify-between items-center transition-colors";
                            div.innerHTML = `
                                <span class="font-medium text-gray-800">${prod.nom_produit}</span> 
                                <span class="text-purple-600 font-bold text-xs">${parseInt(prod.prix_vente)} Ar</span>
                            `;
                            div.onmousedown = (e) => {
                                e.preventDefault();
                                selectProduct(input, prod);
                            };
                            box.appendChild(div);
                        });
                    }
                })
                .catch(err => {
                    console.error(err);
                    box.innerHTML = `<div class="p-2 text-red-500 text-xs text-center font-bold">Erreur: ${err.message}</div>`;
                });
        }, 300);
    }

    function selectProduct(input, prod) {
        const row = input.closest('tr');
        input.value = prod.nom_produit; 
        row.querySelector('input[name*="[prix]"]').value = prod.prix_vente; 
        
        // Hide Dropdown
        input.nextElementSibling.classList.add('hidden');
        
        updateTotals();
    }

    function updateTotals() {
        document.querySelectorAll('#manualItemsBody tr').forEach(row => {
            const qty = parseFloat(row.querySelector('[name*="[quantite]"]').value) || 0;
            const price = parseFloat(row.querySelector('[name*="[prix]"]').value) || 0;
            row.querySelector('.calc-total').innerText = (qty * price).toLocaleString();
        });
    }

    // Initialize with one row
    addManualRow();

    function handleFormSubmit(e) {
        e.preventDefault(); 
        const form = document.getElementById('reimbursementForm');
        
        const name = document.getElementById('displayClientNameInput').value.trim();
        if (!name) {
            alert("Veuillez saisir le nom du client.");
            document.getElementById('displayClientNameInput').focus();
            return false;
        }

        const rows = document.querySelectorAll('#manualItemsBody tr');
        if (rows.length === 0) {
            alert("Veuillez ajouter au moins une ligne d'article.");
             addManualRow();
            return false;
        }
        
        let manualValid = true;
        rows.forEach((row) => {
             const des = row.querySelector('input[name*="[designation]"]').value;
             const qty = row.querySelector('input[name*="[quantite]"]').value;
             const prix = row.querySelector('input[name*="[prix]"]').value;
             if(!des || !qty || !prix) manualValid = false;
        });
        if(!manualValid) {
             alert("Veuillez remplir toutes les informations des articles.");
             return false;
        }
        
        form.submit();
    }
</script>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
?>
