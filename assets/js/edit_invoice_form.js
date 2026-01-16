// Add new item row
function addItem() {
    const container = document.getElementById('itemsContainer');
    const newRow = document.createElement('div');
    newRow.className = 'item-row';
    newRow.innerHTML = `
        <div class="form-group item-description">
            <label>Description *</label>
            <input type="text" name="item_description[]" required>
        </div>
        <div class="form-group item-amount">
            <label>Amount *</label>
            <input type="number" name="item_amount[]" step="0.01" min="0" class="item-amount-input" required>
        </div>
        <button type="button" class="btn-remove-item" onclick="removeItem(this)">Remove</button>
    `;
    container.appendChild(newRow);
    
    // Add event listeners to new inputs
    const amountInput = newRow.querySelector('.item-amount-input');
    amountInput.addEventListener('input', calculateTotals);
    
    // Focus on description input
    newRow.querySelector('input[type="text"]').focus();
}

// Remove item row
function removeItem(button) {
    const container = document.getElementById('itemsContainer');
    if (container.children.length > 1) {
        button.parentElement.remove();
        calculateTotals();
    } else {
        alert('At least one item is required');
    }
}

// Calculate totals with tax
function calculateTotals() {
    const amountInputs = document.querySelectorAll('.item-amount-input');
    const taxPercentageInput = document.getElementById('taxPercentage');
    
    let subtotal = 0;
    
    amountInputs.forEach(input => {
        const value = parseFloat(input.value) || 0;
        subtotal += value;
    });
    
    const taxPercentage = parseFloat(taxPercentageInput.value) || 0;
    const taxAmount = (subtotal * taxPercentage) / 100;
    const total = subtotal + taxAmount;
    
    // Update display
    document.getElementById('subtotal').textContent = 'Rs. ' + subtotal.toFixed(2);
    document.getElementById('taxAmount').textContent = 'Rs. ' + taxAmount.toFixed(2);
    document.getElementById('total').textContent = 'Rs. ' + total.toFixed(2);
    document.getElementById('taxPercentDisplay').textContent = taxPercentage.toFixed(2);
}

// Initialize event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Calculate totals on page load
    calculateTotals();
    
    // Add event listeners to existing amount inputs
    document.querySelectorAll('.item-amount-input').forEach(input => {
        input.addEventListener('input', calculateTotals);
    });
    
    // Add event listener to tax percentage input
    const taxPercentageInput = document.getElementById('taxPercentage');
    if (taxPercentageInput) {
        taxPercentageInput.addEventListener('input', calculateTotals);
    }
});