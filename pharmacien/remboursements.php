<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

if (!canAccessReimbursement('client')) {
    setFlash('error', "Accès refusé. Permission 'Par Client' requise.");
    redirect('dashboard.php');
}

$pageTitle = 'Remboursement';
$pageSubtitle = 'Nouvelle demande - Par Client';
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
    
    <!-- SUB-SIDEBAR (Navigation for Reimbursement) -->
    <div class="w-64 flex-shrink-0">
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            <div class="p-4 bg-gray-50 border-b border-gray-100 font-bold text-gray-700">
                MENU REMBOURSEMENT
            </div>
            <nav class="space-y-1 p-2">
                <a href="remboursements.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg bg-pharmacy-50 text-pharmacy-700 font-bold shadow-sm border-l-4 border-pharmacy-600 transition-all">
                    <i class="fas fa-user w-5"></i>
                    <span>Par Client</span>
                </a>
                <a href="remboursements_facture.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-all">
                    <i class="fas fa-file-invoice w-5"></i>
                    <span>Par Facture</span>
                </a>
                <a href="remboursements_manuel.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-all">
                    <i class="fas fa-pen-fancy w-5"></i>
                    <span>Manuel</span>
                </a>
            </nav>
        </div>
    </div>

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 space-y-6">

        <!-- SEARCH BOX (Outside form to prevent submit on enter) -->
        <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-pharmacy-600">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Rechercher un Client</h2>
            <div class="relative">
                <input type="text" id="clientSearch" 
                       class="w-full text-lg p-4 rounded-xl border border-gray-300 shadow-sm focus:border-pharmacy-500 focus:ring-4 focus:ring-pharmacy-100 placeholder-gray-400"
                       placeholder="Tapez le nom du client..." autocomplete="off">
                <div id="clientSearchResults" class="hidden absolute top-full left-0 right-0 mt-2 bg-white rounded-xl shadow-xl border border-gray-100 z-50 max-h-80 overflow-y-auto"></div>
            </div>
        </div>
        
        <!-- MAIN FORM -->
        <form id="reimbursementForm" action="../admin/print_releve.php" method="POST" target="_blank" onsubmit="handleFormSubmit(event)" novalidate>
            <input type="hidden" name="mode" value="client">
            <input type="hidden" name="client_id" id="selectedClientId">

            <!-- PURCHASE HISTORY -->
            <div id="clientHistoryContainer" class="hidden bg-white rounded-xl shadow-md overflow-hidden">
                 <div class="p-6 border-b border-gray-100 bg-gray-50 flex justify-between items-center">
                    <div>
                         <h3 class="text-lg font-bold text-gray-800">Historique des Achats</h3>
                         <p class="text-gray-500 text-sm">Sélectionnez les factures à inclure.</p>
                    </div>
                    <div class="flex space-x-2">
                        <button type="button" onclick="selectAll(true)" class="text-sm px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50 transition">Tout Cocher</button>
                        <button type="button" onclick="selectAll(false)" class="text-sm px-3 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50 transition">Tout Décocher</button>
                    </div>
                </div>
                <div id="invoicesList" class="divide-y divide-gray-100 max-h-[500px] overflow-y-auto"></div>
            </div>

            <!-- CLIENT INFO FORM -->
            <div id="clientInfoContainer" class="hidden bg-white rounded-xl shadow-md mt-6 overflow-hidden">
                <div class="p-4 bg-gray-800 text-white font-bold flex items-center">
                    <i class="fas fa-user-tag mr-2"></i> Informations du Client (A imprimer)
                </div>
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="col-span-1 md:col-span-2 lg:col-span-1">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Nom Complet *</label>
                        <input type="text" name="client_name" id="displayClientNameInput" required 
                               class="w-full rounded-lg border-gray-300 p-2 text-sm font-bold bg-gray-50 focus:bg-white focus:ring-2 focus:ring-pharmacy-200" placeholder="Nom du client">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Date de Naissance</label>
                        <input type="date" name="client_date_naissance" id="clientDateNaissance" class="w-full rounded-lg border-gray-300 p-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">N° CIN</label>
                        <input type="text" name="client_cin" id="clientCin" placeholder="ex: 123 456..." class="w-full rounded-lg border-gray-300 p-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-1">Adresse</label>
                        <input type="text" name="client_adresse" id="clientAdresse" placeholder="Adresse" class="w-full rounded-lg border-gray-300 p-2 text-sm">
                    </div>
                </div>
                
                <div class="p-6 bg-gray-50 border-t border-gray-200">
                    <button type="submit" class="w-full bg-pharmacy-600 hover:bg-pharmacy-700 text-white font-bold py-4 rounded-xl shadow-lg transition-transform hover:-translate-y-1 flex justify-center items-center text-lg">
                        <i class="fas fa-print mr-2"></i>
                        Générer le Relevé
                    </button>
                </div>
            </div>

        </form>
    </div>
</div>

<script>
    // --- CLIENT SEARCH ---
    const clientSearch = document.getElementById('clientSearch');
    const clientResults = document.getElementById('clientSearchResults');
    let searchTimeout = null;

    clientSearch.addEventListener('input', (e) => {
        const term = e.target.value.trim();
        clearTimeout(searchTimeout);
        if (term.length < 2) { clientResults.classList.add('hidden'); return; }

        searchTimeout = setTimeout(() => {
            fetch(`../admin/ajax/reimbursement_api.php?action=search_clients&term=${encodeURIComponent(term)}`)
                .then(r => r.json())
                .then(data => {
                    clientResults.innerHTML = '';
                    if (data.length === 0) {
                        clientResults.innerHTML = '<div class="p-4 text-gray-500 italic">Aucun client trouvé.</div>';
                    } else {
                        data.forEach(c => {
                            const div = document.createElement('div');
                            div.className = 'p-3 hover:bg-gray-50 cursor-pointer border-b border-gray-50';
                            const achatText = c.nombre_achats > 0 
                                ? `<span class="text-green-600 font-bold ml-2">(${c.nombre_achats} achats)</span>` 
                                : `<span class="text-gray-400 ml-2">(0 achat)</span>`;
                            
                            div.innerHTML = `<div class="font-bold text-gray-800">${c.nom} ${c.prenom||''} ${achatText}</div>`;
                            div.onclick = () => selectClient(c);
                            clientResults.appendChild(div);
                        });
                    }
                    clientResults.classList.remove('hidden');
                });
        }, 300);
    });

    function selectClient(c) {
        document.getElementById('selectedClientId').value = c.id;
        document.getElementById('displayClientNameInput').value = `${c.nom} ${c.prenom||''}`;
        document.getElementById('clientDateNaissance').value = c.date_naissance || '';
        document.getElementById('clientCin').value = c.cin || '';
        document.getElementById('clientAdresse').value = c.adresse || '';
        
        clientSearch.value = `${c.nom} ${c.prenom||''}`;
        clientResults.classList.add('hidden');
        
        // SHOW CONTAINERS
        document.getElementById('clientInfoContainer').classList.remove('hidden');
        
        loadClientInvoices(c.id);
    }

    function loadClientInvoices(id) {
        const container = document.getElementById('invoicesList');
        // Clear previous
        container.innerHTML = '<div class="p-4 text-center">Chargement...</div>';
        
        // Ensure container is visible
        document.getElementById('clientHistoryContainer').classList.remove('hidden');

        fetch(`../admin/ajax/reimbursement_api.php?action=get_client_purchases&client_id=${id}`)
            .then(r => r.json())
            .then(data => {
                container.innerHTML = '';
                if (!data.invoices || data.invoices.length === 0) {
                    container.innerHTML = '<div class="p-4 italic text-gray-500">Aucun achat.</div>';
                    return;
                }
                data.invoices.forEach(inv => {
                    const div = document.createElement('div');
                    div.className = 'p-4 hover:bg-gray-50 border-b border-gray-100 group';
                    
                    let itemsHtml = '';
                    if (inv.items && inv.items.length > 0) {
                         itemsHtml = '<div class="mt-2 ml-8 space-y-1">';
                         inv.items.forEach(item => {
                             itemsHtml += `
                                <div class="flex justify-between text-xs text-gray-600 border-l-2 border-gray-200 pl-2">
                                    <span>${item.nom_produit} (x${item.quantite})</span>
                                    <span>${parseInt(item.prix_total).toLocaleString()} Ar</span>
                                </div>
                             `;
                         });
                         itemsHtml += '</div>';
                    }

                    div.innerHTML = `
                        <div class="flex items-center">
                            <input type="checkbox" name="invoices[]" value="${inv.numero_facture}" checked class="invoice-check w-5 h-5 mr-3 cursor-pointer">
                            <div class="flex-1 cursor-pointer" onclick="this.previousElementSibling.click()">
                                <div class="flex justify-between items-center">
                                    <span class="font-bold text-gray-800">Facture #${inv.numero_facture}</span>
                                    <span class="font-bold text-pharmacy-700 bg-pharmacy-50 px-2 py-0.5 rounded text-sm">${parseInt(inv.total_facture).toLocaleString()} Ar</span>
                                </div>
                                <div class="text-xs text-gray-500">du ${new Date(inv.date_vente).toLocaleDateString()}</div>
                            </div>
                        </div>
                        ${itemsHtml}
                    `;
                    container.appendChild(div);
                });
            });
    }

    function handleFormSubmit(e) {
        e.preventDefault(); 
        const form = document.getElementById('reimbursementForm');
        
        const name = document.getElementById('displayClientNameInput').value.trim();
        if (!name) {
            alert("Veuillez saisir le nom du client.");
            document.getElementById('displayClientNameInput').focus();
            return false;
        }

        const checked = document.querySelectorAll('input[name="invoices[]"]:checked');
        if (checked.length === 0) {
            alert("Veuillez sélectionner au moins une facture.");
            return false;
        }
        
        form.submit();
    }

    function selectAll(checked) {
        document.querySelectorAll('.invoice-check').forEach(cb => cb.checked = checked);
    }
</script>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
?>
