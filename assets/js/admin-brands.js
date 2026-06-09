// Admin Brands Management JavaScript

function showAddBrandModal() {
    document.getElementById('modalTitle').textContent = 'Add New Brand';
    document.getElementById('modalAction').value = 'add_brand';
    document.getElementById('brandId').value = '';
    document.getElementById('name').value = '';
    document.getElementById('country').value = '';
    document.getElementById('description').value = '';
    document.getElementById('display_order').value = '0';
    document.getElementById('is_active').checked = true;
    document.getElementById('activeCheckboxGroup').style.display = 'none';
    
    document.getElementById('brandModal').style.display = 'block';
}

function editBrand(brand) {
    document.getElementById('modalTitle').textContent = 'Edit Brand';
    document.getElementById('modalAction').value = 'update_brand';
    document.getElementById('brandId').value = brand.id;
    document.getElementById('name').value = brand.name;
    document.getElementById('country').value = brand.country || '';
    document.getElementById('description').value = brand.description;
    document.getElementById('display_order').value = brand.display_order;
    document.getElementById('is_active').checked = brand.is_active == 1;
    document.getElementById('activeCheckboxGroup').style.display = 'block';
    
    document.getElementById('brandModal').style.display = 'block';
}

function closeBrandModal() {
    document.getElementById('brandModal').style.display = 'none';
}

function deleteBrand(id, name) {
    if (confirm('Are you sure you want to delete "' + name + '"? This will also delete all associated dresses.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete_brand';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'brand_id';
        idInput.value = id;
        
        form.appendChild(actionInput);
        form.appendChild(idInput);
        document.body.appendChild(form);
        form.submit();
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('brandModal');
    if (event.target == modal) {
        closeBrandModal();
    }
}
