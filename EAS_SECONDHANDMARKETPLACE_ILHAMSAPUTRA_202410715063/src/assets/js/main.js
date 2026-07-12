// Lokasi: src/assets/js/main.js
// JavaScript global

document.addEventListener('DOMContentLoaded', function() {
    
    // ============================================
    // AUTO DISMISS FLASH MESSAGE
    // ============================================
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(el) {
            el.style.transition = 'opacity 0.5s';
            el.style.opacity = '0';
            setTimeout(function() {
                el.remove();
            }, 500);
        });
    }, 5000);

    // ============================================
    // SEARCH FUNCTIONALITY
    // ============================================
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') {
                const query = this.value.trim();
                if (query) {
                    window.location.href = 'index.php?page=buyer/products&search=' + encodeURIComponent(query);
                }
            }
        });
    }

    // ============================================
    // DROPDOWN TOGGLE (Mobile & Desktop)
    // ============================================
    const dropdownTriggers = document.querySelectorAll('.dropdown-trigger');
    dropdownTriggers.forEach(function(trigger) {
        trigger.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const parent = this.closest('.navbar-dropdown');
            const menu = parent.querySelector('.dropdown-menu');
            if (menu) {
                const isOpen = menu.style.display === 'block';
                // Close all dropdowns
                document.querySelectorAll('.dropdown-menu').forEach(function(m) {
                    m.style.display = 'none';
                });
                menu.style.display = isOpen ? 'none' : 'block';
            }
        });
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.navbar-dropdown')) {
            document.querySelectorAll('.dropdown-menu').forEach(function(menu) {
                menu.style.display = 'none';
            });
        }
    });

    // ============================================
    // RESPONSIVE: Close dropdown on resize
    // ============================================
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function() {
            document.querySelectorAll('.dropdown-menu').forEach(function(menu) {
                menu.style.display = 'none';
            });
        }, 250);
    });

    console.log('🚀 SecondHand Marketplace v' + '<?php echo APP_VERSION; ?>');
    console.log('💡 Selamat berjualan dan berbelanja!');
});

// ============================================
// EXPORT TABLE TO CSV
// ============================================
function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) {
        console.error('Table not found: ' + tableId);
        return;
    }
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    for (const row of rows) {
        const rowData = [];
        const cols = row.querySelectorAll('th, td');
        for (const col of cols) {
            let text = col.innerText.trim();
            // Jika ada koma, bungkus dengan tanda kutip
            if (text.includes(',') || text.includes('"') || text.includes('\n')) {
                text = '"' + text.replace(/"/g, '""') + '"';
            }
            rowData.push(text);
        }
        csv.push(rowData.join(','));
    }
    
    // Buat Blob CSV dengan BOM untuk UTF-8
    const csvContent = csv.join('\n');
    const blob = new Blob(["\uFEFF" + csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', filename);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
}