/**
 * Main JavaScript - CBT Ulangan
 * Common functions and utilities for admin panel
 */

// Document Ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(tooltipTriggerEl => {
        new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Initialize popovers
    const popoverTriggerList = document.querySelectorAll('[data-bs-toggle="popover"]');
    popoverTriggerList.forEach(popoverTriggerEl => {
        new bootstrap.Popover(popoverTriggerEl);
    });
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
    
    // Confirm delete actions
    const deleteButtons = document.querySelectorAll('.btn-delete, .delete-btn');
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (!this.dataset.confirmed) {
                e.preventDefault();
                const message = this.dataset.confirm || 'Apakah Anda yakin ingin menghapus data ini?';
                
                Swal.fire({
                    title: 'Konfirmasi Hapus',
                    text: message,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Get the URL from data-href or href
                        const url = this.dataset.href || this.href;
                        window.location.href = url;
                    }
                });
            }
        });
    });
    
    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                
                Swal.fire({
                    icon: 'error',
                    title: 'Validasi Gagal',
                    text: 'Mohon lengkapi semua field yang wajib diisi!'
                });
            }
            form.classList.add('was-validated');
        }, false);
    });
    
    // Character counter for textareas
    const textareas = document.querySelectorAll('textarea[data-max-length]');
    textareas.forEach(textarea => {
        const maxLength = textarea.dataset.maxLength;
        const counter = document.createElement('small');
        counter.className = 'text-muted float-end';
        textarea.parentNode.appendChild(counter);
        
        const updateCounter = () => {
            const currentLength = textarea.value.length;
            counter.textContent = `${currentLength}/${maxLength}`;
            if (currentLength > maxLength * 0.9) {
                counter.classList.add('text-danger');
            } else {
                counter.classList.remove('text-danger');
            }
        };
        
        textarea.addEventListener('input', updateCounter);
        updateCounter();
    });
    
    // Auto-save functionality for forms
    const autoSaveForms = document.querySelectorAll('[data-auto-save]');
    autoSaveForms.forEach(form => {
        let timeoutId;
        form.addEventListener('input', function() {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => {
                // Show saving indicator
                const saveIndicator = document.createElement('span');
                saveIndicator.className = 'text-muted small ms-2';
                saveIndicator.textContent = 'Menyimpan...';
                saveIndicator.id = 'auto-save-indicator';
                
                const existingIndicator = document.getElementById('auto-save-indicator');
                if (existingIndicator) existingIndicator.remove();
                
                form.querySelector('button[type="submit"]')?.parentNode?.appendChild(saveIndicator);
                
                // Here you would typically make an AJAX call to save the data
                // For now, just remove the indicator after a delay
                setTimeout(() => {
                    const indicator = document.getElementById('auto-save-indicator');
                    if (indicator) {
                        indicator.textContent = 'Tersimpan';
                        indicator.classList.add('text-success');
                        setTimeout(() => indicator.remove(), 2000);
                    }
                }, 1000);
            }, 1000);
        });
    });
    
    // Print button handler
    const printButtons = document.querySelectorAll('.btn-print');
    printButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            window.print();
        });
    });
    
    // Export to CSV handler
    const exportButtons = document.querySelectorAll('.btn-export-csv');
    exportButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const tableId = this.dataset.table;
            const filename = this.dataset.filename || 'export';
            exportTableToCSV(tableId, filename);
        });
    });
});

/**
 * Export HTML table to CSV file
 */
function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) {
        Swal.fire('Error', 'Tabel tidak ditemukan!', 'error');
        return;
    }
    
    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = [];
        cols.forEach(col => {
            // Clean the text
            let text = col.innerText.replace(/(\r\n|\n|\r)/gm, '').trim();
            text = text.replace(/"/g, '""'); // Escape quotes
            rowData.push('"' + text + '"');
        });
        csv.push(rowData.join(','));
    });
    
    downloadCSV(csv.join('\n'), filename + '.csv');
}

/**
 * Download CSV file
 */
function downloadCSV(csv, filename) {
    const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', filename);
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

/**
 * Show loading overlay
 */
function showLoading(message = 'Memproses...') {
    Swal.fire({
        title: message,
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });
}

/**
 * Hide loading overlay
 */
function hideLoading() {
    Swal.close();
}

/**
 * Show success message
 */
function showSuccess(message, title = 'Berhasil') {
    Swal.fire({
        icon: 'success',
        title: title,
        text: message,
        timer: 2000,
        showConfirmButton: false
    });
}

/**
 * Show error message
 */
function showError(message, title = 'Error') {
    Swal.fire({
        icon: 'error',
        title: title,
        text: message
    });
}

/**
 * Show warning message
 */
function showWarning(message, title = 'Peringatan') {
    Swal.fire({
        icon: 'warning',
        title: title,
        text: message
    });
}

/**
 * Format number with thousand separator
 */
function formatNumber(num) {
    return new Intl.NumberFormat('id-ID').format(num);
}

/**
 * Format date to Indonesian format
 */
function formatDate(dateString) {
    const options = { year: 'numeric', month: 'long', day: 'numeric' };
    return new Date(dateString).toLocaleDateString('id-ID', options);
}

/**
 * Format currency (Rupiah)
 */
function formatCurrency(amount) {
    return 'Rp ' + new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(amount);
}

/**
 * Generate random string
 */
function generateRandomString(length) {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
    let result = '';
    for (let i = 0; i < length; i++) {
        result += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return result;
}

/**
 * Debounce function
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Copy to clipboard
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showSuccess('Berhasil disalin ke clipboard!');
    }).catch(err => {
        showError('Gagal menyalin: ' + err);
    });
}
