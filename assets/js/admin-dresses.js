function showAddDressModal() {
    document.getElementById('modalTitle').textContent = 'Add New Dress';
    document.getElementById('formAction').value = 'add_dress';
    document.getElementById('dressId').value = '';
    document.getElementById('dressForm').reset();
    document.getElementById('is_available').checked = true;
    document.getElementById('featured').checked = false;
    document.getElementById('dressModal').style.display = 'block';
}

function editDress(dress) {
    document.getElementById('modalTitle').textContent = 'Edit Dress';
    document.getElementById('formAction').value = 'update_dress';
    document.getElementById('dressId').value = dress.id;
    document.getElementById('brand_id').value = dress.brand_id;
    document.getElementById('name').value = dress.name;
    document.getElementById('description').value = dress.description;
    document.getElementById('price_min').value = dress.price_min;
    document.getElementById('price_max').value = dress.price_max;
    document.getElementById('size_range').value = dress.size_range;
    document.getElementById('color').value = dress.color;
    document.getElementById('style').value = dress.style;
    document.getElementById('is_available').checked = dress.is_available == 1;
    document.getElementById('featured').checked = dress.featured == 1;
    document.getElementById('dressModal').style.display = 'block';
}

function deleteDress(dressId, dressName) {
    if (confirm(`Are you sure you want to delete "${dressName}"?`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_dress">
            <input type="hidden" name="dress_id" value="${dressId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function closeModal() {
    document.getElementById('dressModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('dressModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
