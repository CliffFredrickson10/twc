// Wrap in IIFE to avoid extension conflicts
(function() {
    'use strict';

    function validateImageFile(fileInput) {
        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
            return { valid: true };
        }

        var file = fileInput.files[0];
        var maxSize = 2 * 1024 * 1024;
        var allowedTypes = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'image/heic',
            'image/heif'
        ];

        if (file.size > maxSize) {
            return { valid: false, message: 'Image is too large. Maximum size is 2MB.' };
        }

        if (file.type && allowedTypes.indexOf(file.type) === -1) {
            return { valid: false, message: 'Invalid image type. Use JPG, PNG, GIF, WebP, or HEIC.' };
        }

        return { valid: true };
    }
    
    // Modal functions
    window.openAddModal = function() {
        document.getElementById('modalTitle').textContent = 'Add New Testimonial';
        document.getElementById('formAction').value = 'add_testimonial';
        document.getElementById('testimonialForm').reset();
        document.getElementById('testimonialId').value = '';
        document.getElementById('existingImage').value = '';
        document.getElementById('currentImage').innerHTML = '';
        document.getElementById('is_active').checked = true;
        document.getElementById('testimonialModal').style.display = 'block';
    };

    window.openEditModal = function(testimonial) {
        document.getElementById('modalTitle').textContent = 'Edit Testimonial';
        document.getElementById('formAction').value = 'update_testimonial';
        document.getElementById('testimonialId').value = testimonial.id;
        document.getElementById('customer_name').value = testimonial.customer_name;
        document.getElementById('wedding_date').value = testimonial.wedding_date;
        document.getElementById('rating').value = testimonial.rating;
        document.getElementById('testimonial_text').value = testimonial.testimonial_text;
        document.getElementById('is_active').checked = testimonial.is_active == 1;
        document.getElementById('existingImage').value = testimonial.image_path || '';
        
        // Show current image if exists
        if (testimonial.image_path) {
            const siteUrl = document.querySelector('link[rel="stylesheet"]').href.split('/assets')[0];
            document.getElementById('currentImage').innerHTML = `
                <div style="margin-top: 10px;">
                    <p style="font-size: 0.9rem; color: #666;">Current image:</p>
                    <img src="${siteUrl}/${testimonial.image_path}" alt="Current" style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%; margin-top: 5px;">
                </div>
            `;
        } else {
            document.getElementById('currentImage').innerHTML = '';
        }
        
        document.getElementById('testimonialModal').style.display = 'block';
    };

    window.closeModal = function() {
        document.getElementById('testimonialModal').style.display = 'none';
    };

    window.deleteTestimonial = function(id) {
        document.getElementById('deleteTestimonialId').value = id;
        document.getElementById('deleteModal').style.display = 'block';
    };

    window.closeDeleteModal = function() {
        document.getElementById('deleteModal').style.display = 'none';
    };

    // Close modal when clicking outside of it
    window.onclick = function(event) {
        const testimonialModal = document.getElementById('testimonialModal');
        const deleteModal = document.getElementById('deleteModal');
        
        if (event.target === testimonialModal) {
            window.closeModal();
        }
        
        if (event.target === deleteModal) {
            window.closeDeleteModal();
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        var form = document.getElementById('testimonialForm');
        var imageInput = document.getElementById('image');

        if (form && imageInput) {
            form.addEventListener('submit', function(event) {
                var result = validateImageFile(imageInput);
                if (!result.valid) {
                    event.preventDefault();
                    alert(result.message);
                }
            });
        }
    });
})();
