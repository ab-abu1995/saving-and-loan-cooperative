// Simple version - just modal open/close
function openDepositModal() {
    console.log('Opening deposit modal'); // Debug log
    document.getElementById('depositModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function openWithdrawModal() {
    console.log('Opening withdraw modal'); // Debug log
    document.getElementById('withdrawModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function openTransferModal() {
    console.log('Opening transfer modal'); // Debug log
    document.getElementById('transferModal').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function closeDepositModal() {
    document.getElementById('depositModal').style.display = 'none';
    document.body.style.overflow = '';
}

function closeWithdrawModal() {
    document.getElementById('withdrawModal').style.display = 'none';
    document.body.style.overflow = '';
}

function closeTransferModal() {
    document.getElementById('transferModal').style.display = 'none';
    document.body.style.overflow = '';
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded - setting up modals'); // Debug log
    
    const modals = document.querySelectorAll('.modal-overlay');
    
    modals.forEach(modal => {
        modal.addEventListener('click', function(event) {
            if (event.target === this) {
                console.log('Clicked outside modal, closing'); // Debug log
                this.style.display = 'none';
                document.body.style.overflow = '';
            }
        });
    });
    
    // Optional: Close with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            modals.forEach(modal => {
                if (modal.style.display === 'flex') {
                    modal.style.display = 'none';
                    document.body.style.overflow = '';
                }
            });
        }
    });
    
    // Prevent form submission for now
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            console.log('Form would submit:', this.id);
            // Close modal after "submitting"
            const modal = this.closest('.modal-overlay');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            }
        });
    });
    
    // Setup transfer type toggle
    const transferTypeRadios = document.querySelectorAll('input[name="transferType"]');
    if (transferTypeRadios.length > 0) {
        transferTypeRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                const internalOption = document.getElementById('internalOption');
                const memberOption = document.getElementById('memberOption');
                
                if (this.value === 'internal') {
                    internalOption.style.display = 'block';
                    memberOption.style.display = 'none';
                } else {
                    internalOption.style.display = 'none';
                    memberOption.style.display = 'block';
                }
            });
        });
    }
});