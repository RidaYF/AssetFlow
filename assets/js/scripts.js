document.addEventListener('DOMContentLoaded', function() {
    const filterForm = document.getElementById('filterForm');
    const searchInput = document.getElementById('searchInventory');
    const assetsTable = document.getElementById('assetsTable');
    const forms = document.querySelectorAll('.needs-validation');

    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    function applyFilter() {
        if (!assetsTable || !searchInput) return;

        const searchTerm = searchInput.value.toLowerCase();
        const rows = assetsTable.querySelectorAll('tbody tr');
        
        rows.forEach(row => {
            const rowText = row.textContent.toLowerCase();
            
            if (rowText.includes(searchTerm)) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    if (filterForm && searchInput) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault(); 
            
            const currentValue = searchInput.value;
            
            applyFilter();
            
            searchInput.value = currentValue;
            searchInput.focus(); 
        });
    }

    if (searchInput) {
        searchInput.addEventListener('keyup', applyFilter);
    }
    
    const confirmLinks = document.querySelectorAll('.confirm-delete');
    confirmLinks.forEach(link => {
        link.addEventListener('click', function(event) {
            const assetName = this.getAttribute('data-asset-name') || 'cet élément';
            if (!confirm(`Êtes-vous sûr de vouloir supprimer ${assetName} ? Cette action est irréversible et aura un impact sur l'historique.`)) {
                event.preventDefault();
            }
        });
    });
});