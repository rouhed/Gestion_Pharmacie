<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

if (!canAccessReimbursement('facture')) {
    setFlash('error', "Accès refusé. Permission 'Par Facture' requise.");
    redirect('dashboard.php');
}

$pageTitle = 'Remboursement';
$pageSubtitle = 'Nouvelle demande - Par Facture';
$currentPage = 'remboursements';

ob_start();
?>
<!-- SIDEBAR (Standard) -->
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
    <span class="font-medium">Magasin de Stock</span>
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
<a href="utilisateurs.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-users-cog w-5"></i>
    <span class="font-medium">Paramètre Utilisateurs</span>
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
                <a href="remboursements_facture.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg bg-blue-50 text-blue-700 font-bold shadow-sm border-l-4 border-blue-600 transition-all">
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

    <!-- MAIN CONTENT -->
    <div class="flex-1 space-y-6">

        <!-- SEARCH BOX INVOICE -->
        <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-blue-600">
            <h2 class="text-xl font-bold text-gray-800 mb-4">Rechercher une Facture</h2>
            <div class="relative">
                <input type="text" id="invoiceSearch" 
                    class="w-full text-lg p-4 rounded-xl border border-gray-300 shadow-sm focus:border-blue-500 focus:ring-4 focus:ring-blue-100 placeholder-gray-400"
                    placeholder="Tapez le numéro (ex: CHU-2025...)" autocomplete="off">
                <div id="invoiceSearchResults" class="hidden absolute top-full left-0 right-0 mt-2 bg-white rounded-xl shadow-xl border border-gray-100 z-50 max-h-80 overflow-y-auto"></div>
            </div>
        </div>

        <!-- LIST SELECTED INVOICES (Moved outside form for cleaner logic, but inputs must be IN form) -->
        <!-- Wait, we need inputs in form. So this container stays in form? 
             Actually, let's put the LIST in the form. -->

        <!-- MAIN FORM -->
        <form id="reimbursementForm" action="print_releve.php" method="POST" target="_blank" onsubmit="handleFormSubmit(event)" novalidate>
            <input type="hidden" name="mode" value="invoice">
            
            <div id="invoiceSelectionList" class="hidden bg-white rounded-xl shadow-md p-6">
                <h3 class="text-sm font-bold text-gray-500 uppercase mb-4">Factures Sélectionnées</h3>
                <div id="selectedInvoicesContainer" class="space-y-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Added items go here -->
                </div>
            </div>

            <!-- CLIENT INFO FORM -->
            <div id="clientInfoContainer" class="hidden bg-white rounded-xl shadow-md mt-6 overflow-hidden">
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
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-4 rounded-xl shadow-lg transition-transform hover:-translate-y-1 flex justify-center items-center text-lg">
                        <i class="fas fa-print mr-2"></i>
                        Générer le Relevé
                    </button>
                </div>
            </div>

        </form>
    </div>
</div>

<script>
    const invoiceSearch = document.getElementById('invoiceSearch');
    const invoiceResults = document.getElementById('invoiceSearchResults');
    let searchTimeout = null;

    invoiceSearch.addEventListener('input', (e) => {
        const term = e.target.value.trim();
        clearTimeout(searchTimeout);
        if (term.length < 2) { invoiceResults.classList.add('hidden'); return; }

        searchTimeout = setTimeout(() => {
            fetch(`ajax/reimbursement_api.php?action=search_invoices&term=${encodeURIComponent(term)}`)
                .then(r => r.json())
                .then(data => {
                    invoiceResults.innerHTML = '';
                    if (data.length === 0) {
                        invoiceResults.innerHTML = '<div class="p-4 text-gray-500 italic">Aucune facture trouvée.</div>';
                    } else {
                        data.forEach(inv => {
                            const div = document.createElement('div');
                            div.className = 'p-3 hover:bg-gray-50 cursor-pointer border-b border-gray-50 flex justify-between';
                            div.innerHTML = `
                                <div>
                                    <div class="font-bold text-gray-800">Facture #${inv.numero_facture}</div>
                                    <div class="text-xs text-gray-500">${inv.client_name} - ${new Date(inv.date_vente).toLocaleDateString()}</div>
                                </div>
                                <div class="font-bold text-blue-600">${parseInt(inv.total_facture).toLocaleString()} Ar</div>
                            `;
                            div.onclick = () => selectInvoice(inv);
                            invoiceResults.appendChild(div);
                        });
                    }
                    invoiceResults.classList.remove('hidden');
                });
        }, 300);
    });

    function selectInvoice(inv) {
        if (document.querySelector(`input[value="${inv.numero_facture}"]`)) {
             alert("Facture déjà ajoutée");
             invoiceSearch.value = ''; // Clean anyway
             invoiceSearch.focus();
             return;
        }

        // Build items list logic
        let itemsHtml = '';
        if (inv.items && inv.items.length > 0) {
             itemsHtml = '<div class="mt-2 text-xs text-gray-600 border-t border-blue-100 pt-2">';
             inv.items.forEach(item => {
                 itemsHtml += `
                    <div class="flex justify-between">
                        <span>${item.nom_produit} (x${item.quantite})</span>
                        <span>${parseInt(item.prix_total).toLocaleString()} Ar</span>
                    </div>
                 `;
             });
             itemsHtml += '</div>';
        }

        const div = document.createElement('div');
        div.className = "bg-blue-50 p-3 rounded-lg border border-blue-100 relative";
        div.innerHTML = `
            <div class="flex items-center justify-between mb-1">
                <div class="flex items-center">
                    <input type="hidden" name="invoices[]" value="${inv.numero_facture}">
                    <span class="font-bold text-gray-800">#${inv.numero_facture}</span>
                    <span class="text-xs text-stone-500 ml-2">(${parseInt(inv.total_facture).toLocaleString()} Ar)</span>
                </div>
                <button type="button" onclick="this.closest('div').remove()" class="text-red-500 hover:text-red-700 p-1"><i class="fas fa-times"></i></button>
            </div>
            ${itemsHtml}
        `;
        document.getElementById('selectedInvoicesContainer').appendChild(div);
        document.getElementById('invoiceSelectionList').classList.remove('hidden');
        document.getElementById('clientInfoContainer').classList.remove('hidden');
        
        invoiceResults.classList.add('hidden');
        invoiceSearch.value = '';
        invoiceSearch.focus();
    }

    function handleFormSubmit(e) {
        e.preventDefault(); 
        const form = document.getElementById('reimbursementForm');
        
        const name = document.getElementById('displayClientNameInput').value.trim();
        if (!name) {
            alert("Veuillez saisir le nom du client.");
            // Focus on it
            document.getElementById('displayClientNameInput').focus();
            return false;
        }

        // Check invoices
        const checked = document.querySelectorAll('input[name="invoices[]"]');
        if (checked.length === 0) {
            alert("Veuillez sélectionner au moins une facture.");
            document.getElementById('invoiceSearch').focus();
            return false;
        }
        
        form.submit();
    }
</script>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
?>
