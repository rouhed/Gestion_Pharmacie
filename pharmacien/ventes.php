<?php
require_once '../config/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isPharmacien()) {
    redirect('../auth/login.php');
}

$pageTitle = 'Nouvelle Vente';
$pageSubtitle = 'Point de Vente (POS)';
$currentPage = 'ventes';

// Menu Definition
ob_start();
?>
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
<a href="ventes.php" class="sidebar-active flex items-center space-x-3 px-4 py-3 rounded-lg mb-2">
    <i class="fas fa-shopping-cart w-5"></i>
    <span class="font-medium">Mon Vente</span>
</a>
<a href="historique_ventes.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-history w-5"></i>
    <span class="font-medium">Historique des Ventes</span>
</a>
<?php if (canAccessReimbursement()): ?>
<a href="<?php echo getReimbursementLink(); ?>" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-file-invoice-dollar w-5"></i>
    <span class="font-medium">Remboursement</span>
</a>
<?php endif; ?>
<a href="profil.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg mb-2 hover:bg-pharmacy-600 transition-all">
    <i class="fas fa-user-circle w-5"></i>
    <span class="font-medium">Mon Profil</span>
</a>
<?php
$sidebarMenu = ob_get_clean();

ob_start();
?>

<!-- POS Container -->
<div class="flex flex-col lg:flex-row h-[calc(100vh-140px)] -m-6 gap-0 bg-gray-100 overflow-hidden">
    
    <!-- LEFT PANEL: Search -->
    <div class="w-full lg:w-7/12 flex flex-col border-r border-gray-200 bg-white shadow-xl z-10">
        <div class="p-6 border-b border-gray-100 bg-white">
            <h2 class="text-xl font-bold text-gray-800 flex items-center mb-4">
                <div class="bg-pharmacy-100 p-2 rounded-lg mr-3">
                     <i class="fas fa-search text-pharmacy-600"></i>
                </div>
                Rechercher un produit
            </h2>
            <div class="relative">
                <input type="text" id="productSearch" 
                       class="w-full pl-12 pr-4 py-4 rounded-xl border border-gray-200 bg-gray-50 focus:bg-white focus:border-pharmacy-500 focus:ring-4 focus:ring-pharmacy-100 transition-all text-lg shadow-sm"
                       placeholder="Scanner un code-barres ou taper le nom..."
                       autofocus
                       autocomplete="off">
                <i class="fas fa-barcode absolute left-4 top-5 text-gray-400 text-lg"></i>
                
                <div id="searchResults" class="hidden absolute top-full left-0 right-0 mt-2 bg-white rounded-xl shadow-2xl border border-gray-100 max-h-96 overflow-y-auto z-50 divide-y divide-gray-50"></div>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto p-6 bg-gray-50/50">
            <div id="emptySearchState" class="h-full flex flex-col items-center justify-center text-center">
                <div class="w-24 h-24 bg-gray-100 rounded-full flex items-center justify-center mb-6">
                    <i class="fas fa-box-open text-4xl text-gray-300"></i>
                </div>
                <h3 class="text-xl font-medium text-gray-600 mb-2">Prêt à vendre</h3>
                <p class="text-gray-400 max-w-xs">Utilisez la barre de recherche ci-dessus pour ajouter des produits au panier.</p>
            </div>
        </div>
    </div>

    <!-- RIGHT PANEL: Cart -->
    <div class="w-full lg:w-5/12 flex flex-col bg-white lg:bg-gray-100 h-full">


        <div class="flex-1 overflow-y-auto px-4 py-4 space-y-3" id="cartContainer">
            <div id="emptyCartState" class="h-full flex flex-col items-center justify-center text-gray-400 opacity-60">
                <i class="fas fa-shopping-basket text-6xl mb-4 text-gray-300"></i>
                <p class="font-medium">Le panier est vide</p>
            </div>
        </div>

        <div class="bg-white p-6 shadow-[0_-4px_20px_rgba(0,0,0,0.05)] border-t border-gray-100 relative z-30">
            <div class="mb-4">
                 <label class="block text-xs font-bold text-gray-500 uppercase mb-1 ml-1">Client (Pour Remboursement)</label>
                 <div class="flex items-center space-x-2 bg-gray-50 p-1 rounded-lg border border-gray-200 focus-within:ring-2 focus-within:ring-pharmacy-500 focus-within:border-transparent transition-all">
                    <div class="pl-3 text-gray-400">
                        <i class="fas fa-user"></i>
                    </div>
                    <input type="text" id="clientName" 
                           class="w-full bg-transparent border-none focus:ring-0 text-gray-700 font-bold placeholder-gray-400"
                           placeholder="Nom client ou laisser vide pour Anonyme">
                </div>
            </div>

            <div class="space-y-3 mb-6">
                <div class="flex justify-between items-end">
                    <span class="text-gray-600 font-bold">Total à payer</span>
                    <span class="text-3xl font-extrabold text-pharmacy-700 tracking-tight" id="totalDisplay">0 Ar</span>
                </div>
            </div>

            <div class="grid grid-cols-4 gap-3">
                <button onclick="clearCart()" class="col-span-1 px-4 py-4 border-2 border-red-50 text-red-500 rounded-xl hover:bg-red-50 hover:border-red-100 transition-colors flex items-center justify-center" title="Vider le panier">
                    <i class="fas fa-trash-alt"></i>
                </button>
                <button onclick="processSale()" id="btnValidate" class="col-span-3 bg-pharmacy-600 text-white font-bold py-4 rounded-xl shadow-lg shadow-pharmacy-200 hover:bg-pharmacy-700 hover:shadow-pharmacy-300 transition-all flex items-center justify-center space-x-2">
                    <span>Valider la Vente</span>
                    <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- TEMPLATES -->
<template id="cartItemTemplate">
    <div class="cart-item bg-white p-4 rounded-xl shadow-sm border border-gray-100 flex items-center relative group overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1 bg-pharmacy-500"></div>
        
        <div class="flex-1 min-w-0 pr-4">
            <h4 class="font-bold text-gray-800 truncate item-name text-sm mb-1">Nom Produit</h4>
            <div class="flex items-center text-xs text-gray-500 space-x-2">
                <span class="bg-gray-100 px-2 py-0.5 rounded text-gray-600 item-code">CODE</span>
                <span class="item-price-unit">0 Ar/u</span>
            </div>
        </div>
        
        <div class="flex flex-col items-end space-y-2">
            <div class="font-bold text-gray-900 item-total-price">0 Ar</div>
            
            <div class="flex items-center bg-gray-100 rounded-lg p-0.5">
                <button class="w-7 h-7 bg-white rounded shadow-sm text-gray-600 hover:text-pharmacy-600 flex items-center justify-center btn-minus transition-colors">
                    <i class="fas fa-minus text-xs"></i>
                </button>
                <input type="number" class="w-10 text-center bg-transparent border-none p-0 text-sm font-bold text-gray-700 item-qty" value="1" min="1">
                <button class="w-7 h-7 bg-white rounded shadow-sm text-gray-600 hover:text-pharmacy-600 flex items-center justify-center btn-plus transition-colors">
                    <i class="fas fa-plus text-xs"></i>
                </button>
            </div>
        </div>

        <!-- Remove Button: Made visible by default -->
        <button class="absolute top-1 right-1 text-red-400 hover:text-red-600 p-1 transition-colors btn-remove" title="Retirer">
            <i class="fas fa-times"></i>
        </button>
    </div>
</template>

<script>
    // State
    const cart = [];
    let searchTimeout = null;

    // DOM Elements
    const searchInput = document.getElementById('productSearch');
    const resultsContainer = document.getElementById('searchResults');
    const emptySearchState = document.getElementById('emptySearchState');
    const cartContainer = document.getElementById('cartContainer');
    const emptyCartState = document.getElementById('emptyCartState');
    const totalDisplay = document.getElementById('totalDisplay');
    const btnValidate = document.getElementById('btnValidate');

    // Utility
    const formatMoney = (amount) => {
        return new Intl.NumberFormat('fr-MG', { style: 'decimal', minimumFractionDigits: 0 }).format(amount) + ' Ar';
    };

    // Event: Search Input
    searchInput.addEventListener('input', (e) => {
        const query = e.target.value.trim();
        clearTimeout(searchTimeout);

        if (query.length < 2) {
            resultsContainer.classList.add('hidden');
            emptySearchState.classList.remove('hidden');
            return;
        }

        searchTimeout = setTimeout(() => {
            fetchProducts(query);
        }, 300);
    });

    // Close search on click outside
    document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !resultsContainer.contains(e.target)) {
            resultsContainer.classList.add('hidden');
        }
    });

    async function fetchProducts(query) {
        try {
            const url = `../admin/ajax/search_products.php?q=${encodeURIComponent(query)}`;
            const response = await fetch(url);
            
            if (!response.ok) {
                const text = await response.text();
                console.error('Server Error:', text);
                alert(`Erreur serveur (${response.status})`);
                return;
            }

            const products = await response.json();
            
            if (products.error) {
                console.error(products.error);
                alert('Erreur Base de données : ' + products.error);
                return;
            }
            
            renderSearchResults(products);
        } catch (error) {
            console.error('Error searching:', error);
            alert('Erreur: ' + error.message);
        }
    }

    function renderSearchResults(products) {
        resultsContainer.innerHTML = '';
        
        if (!Array.isArray(products) || products.length === 0) {
            resultsContainer.innerHTML = '<div class="p-6 text-center text-gray-400 italic">Aucun produit trouvé</div>';
        } else {
            products.forEach(product => {
                const el = document.createElement('div');
                el.className = 'p-4 hover:bg-pharmacy-50 cursor-pointer flex justify-between items-center transition-colors group';
                el.innerHTML = `
                    <div class="flex items-center">
                        <div class="w-10 h-10 rounded-full bg-pharmacy-100 text-pharmacy-600 flex items-center justify-center font-bold mr-3 group-hover:bg-pharmacy-200 transition-colors">
                            <i class="fas fa-capsules"></i>
                        </div>
                        <div>
                            <div class="font-bold text-gray-800">${product.nom_produit}</div>
                            <div class="text-xs text-gray-500">
                                Stock: <span class="${product.quantite_stock < 5 ? 'text-red-500 font-bold' : 'font-medium'}">${product.quantite_stock}</span> • Ref: ${product.code_produit}
                            </div>
                        </div>
                    </div>
                    <div class="font-bold text-pharmacy-700 bg-pharmacy-50 px-3 py-1 rounded-lg">${formatMoney(product.prix_vente)}</div>
                `;
                el.addEventListener('click', () => addToCart(product));
                resultsContainer.appendChild(el);
            });
        }
        
        resultsContainer.classList.remove('hidden');
        emptySearchState.classList.add('hidden');
    }

    function addToCart(product) {
        resultsContainer.classList.add('hidden');
        searchInput.value = '';
        searchInput.focus();
        
        const existingItem = cart.find(item => item.id === product.id);
        
        if (existingItem) {
            if (existingItem.quantity < product.quantite_stock) {
                existingItem.quantity++;
            } else {
                alert("Stock insuffisant !");
                return;
            }
        } else {
             if (product.quantite_stock > 0) {
                cart.push({
                    id: product.id,
                    name: product.nom_produit,
                    price: parseFloat(product.prix_vente),
                    stock: parseInt(product.quantite_stock),
                    code: product.code_produit,
                    quantity: 1
                });
            } else {
                alert("Rupture de stock");
                return;
            }
        }
        
        renderCart();
    }

    function renderCart() {
        cartContainer.innerHTML = '';
        
        if (cart.length === 0) {
            emptyCartState.classList.remove('hidden');
            totalDisplay.textContent = formatMoney(0);
            return;
        }
        
        emptyCartState.classList.add('hidden');
        let total = 0;

        const template = document.getElementById('cartItemTemplate');

        cart.forEach((item, index) => {
            const subtotal = item.price * item.quantity;
            total += subtotal;

            const clone = template.content.cloneNode(true);
            
            clone.querySelector('.item-name').textContent = item.name;
            clone.querySelector('.item-code').textContent = item.code;
            clone.querySelector('.item-price-unit').textContent = formatMoney(item.price);
            clone.querySelector('.item-qty').value = item.quantity;
            clone.querySelector('.item-total-price').textContent = formatMoney(subtotal);
            
            clone.querySelector('.btn-plus').onclick = () => updateQuantity(index, 1);
            clone.querySelector('.btn-minus').onclick = () => updateQuantity(index, -1);
            clone.querySelector('.btn-remove').onclick = () => removeFromCart(index);
            
            // Input change handler
            const input = clone.querySelector('.item-qty');
            input.onchange = (e) => setQuantity(index, parseInt(e.target.value));

            cartContainer.appendChild(clone);
        });

        totalDisplay.textContent = formatMoney(total);
    }

    function updateQuantity(index, change) {
        const item = cart[index];
        const newQty = item.quantity + change;
        
        if (newQty > 0 && newQty <= item.stock) {
            item.quantity = newQty;
            renderCart();
        } else if (newQty > item.stock) {
            alert(`Stock max: ${item.stock}`);
        } else if (newQty === 0) {
            if(confirm("Retirer du panier ?")) removeFromCart(index);
        }
    }

    function setQuantity(index, qty) {
        const item = cart[index];
        if (qty > 0 && qty <= item.stock) {
            item.quantity = qty;
        } else {
            alert(`Quantité invalide (Max: ${item.stock})`);
            item.quantity = 1;
        }
        renderCart();
    }

    function removeFromCart(index) {
        cart.splice(index, 1);
        renderCart();
    }

    function clearCart() {
        if(cart.length > 0 && confirm('Vider le panier ?')) {
            cart.length = 0;
            renderCart();
            document.getElementById('clientName').value = '';
        }
    }

    async function processSale() {
        if (cart.length === 0) return;

        btnValidate.disabled = true;
        const originalText = btnValidate.innerHTML;
        btnValidate.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        const clientName = document.getElementById('clientName').value.trim();

        const payload = {
            client: {
                nom: clientName
            },
            items: cart
        };

        try {
            const response = await fetch('../admin/ajax/process_sale.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            
            const result = await response.json();

            if (result.success) {
                cart.length = 0;
                renderCart();
                document.getElementById('clientName').value = '';
                
                const width = 900;
                const height = 800;
                const left = (screen.width - width) / 2;
                const top = (screen.height - height) / 2;
                
                // POPUP OPTIMIZED -> NOW MODAL
                openInvoiceModal(`../admin/invoice_print.php?id=${result.sale_id}&source=new`);

            } else {
                alert('Erreur: ' + result.message);
            }

        } catch (error) {
            console.error(error);
            alert('Erreur de connexion.');
        } finally {
            btnValidate.disabled = false;
            btnValidate.innerHTML = originalText;
        }
    }
</script>

<!-- INVOICE MODAL -->
<div id="invoiceModal" class="fixed inset-0 bg-black/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl h-[90vh] flex flex-col overflow-hidden relative transform transition-all scale-100">
        
        <!-- Header -->
        <div class="bg-gray-100 px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-800 flex items-center">
                <i class="fas fa-file-invoice text-pharmacy-600 mr-2"></i>
                Facture Validée
            </h3>
            <!-- No Close Button here to enforce workflow -->
        </div>

        <!-- Content (Iframe) -->
        <div class="flex-1 bg-gray-50 p-4 overflow-hidden relative">
            <div id="loadingInvoice" class="absolute inset-0 flex flex-col items-center justify-center bg-white z-10">
                <i class="fas fa-circle-notch fa-spin text-4xl text-pharmacy-500 mb-4"></i>
                <p class="text-gray-500 font-medium">Chargement du ticket...</p>
            </div>
            <iframe id="invoiceFrame" class="w-full h-full rounded-lg border border-gray-200 shadow-sm bg-white" src=""></iframe>
        </div>

        <!-- Footer Actions -->
        <div class="bg-white px-6 py-4 border-t border-gray-200 flex justify-end items-center space-x-3">
             <div class="text-sm text-gray-500 mr-auto italic">
                <i class="fas fa-info-circle mr-1"></i>
                Veuillez imprimer le ticket avant de terminer.
            </div>
            
            <button onclick="closeInvoiceModal()" class="px-6 py-3 bg-pharmacy-600 hover:bg-pharmacy-700 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transition-all flex items-center">
                <span>Terminer & Nouvelle Vente</span>
                <i class="fas fa-check-circle ml-2"></i>
            </button>
        </div>
    </div>
</div>

<script>
    function openInvoiceModal(url) {
        const modal = document.getElementById('invoiceModal');
        const frame = document.getElementById('invoiceFrame');
        const loader = document.getElementById('loadingInvoice');
        
        frame.src = url;
        modal.classList.remove('hidden');
        loader.classList.remove('hidden');
        
        frame.onload = () => {
             loader.classList.add('hidden');
        };
    }

    function closeInvoiceModal() {
        const modal = document.getElementById('invoiceModal');
        const frame = document.getElementById('invoiceFrame');
        
        // Reset
        frame.src = 'about:blank';
        modal.classList.add('hidden');
        
        // Focus search for next sale
        document.getElementById('productSearch').focus();
    }
</script>

<?php
$content = ob_get_clean();
require_once '../includes/layout.php';
