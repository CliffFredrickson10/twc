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
        document.getElementById('modalTitle').textContent = 'Add New Social Post';
        document.getElementById('formAction').value = 'add_post';
        document.getElementById('postForm').reset();
        document.getElementById('postId').value = '';
        document.getElementById('existingImage').value = '';
        document.getElementById('currentImage').innerHTML = '';
        document.getElementById('is_active').checked = true;
        document.getElementById('imageRequired').style.display = 'inline';
        document.getElementById('image').required = true;
        document.getElementById('postModal').style.display = 'block';
    };

    window.openEditModal = function(post) {
        document.getElementById('modalTitle').textContent = 'Edit Social Post';
        document.getElementById('formAction').value = 'update_post';
        document.getElementById('postId').value = post.id;
        document.getElementById('title').value = post.title;
        document.getElementById('description').value = post.description || '';
        document.getElementById('platform').value = post.platform;
        document.getElementById('post_date').value = post.post_date || '';
        document.getElementById('post_url').value = post.post_url || '';
        document.getElementById('is_active').checked = post.is_active == 1;
        document.getElementById('existingImage').value = post.image_path || '';
        document.getElementById('imageRequired').style.display = 'none';
        document.getElementById('image').required = false;
        
        // Show current image if exists
        if (post.image_path) {
            const siteUrl = document.querySelector('link[rel="stylesheet"]').href.split('/assets')[0];
            document.getElementById('currentImage').innerHTML = `
                <div style="margin-top: 10px;">
                    <p style="font-size: 0.9rem; color: #666;">Current image:</p>
                    <img src="${siteUrl}/${post.image_path}" alt="Current" style="max-width: 200px; height: auto; border-radius: 5px; margin-top: 5px; border: 2px solid #e5e5e5;">
                </div>
            `;
        } else {
            document.getElementById('currentImage').innerHTML = '';
        }
        
        document.getElementById('postModal').style.display = 'block';
    };

    window.closeModal = function() {
        document.getElementById('postModal').style.display = 'none';
    };

    window.deletePost = function(id) {
        document.getElementById('deletePostId').value = id;
        document.getElementById('deleteModal').style.display = 'block';
    };

    window.closeDeleteModal = function() {
        document.getElementById('deleteModal').style.display = 'none';
    };

    // Close modal when clicking outside of it
    window.onclick = function(event) {
        const postModal = document.getElementById('postModal');
        const deleteModal = document.getElementById('deleteModal');
        
        if (event.target === postModal) {
            window.closeModal();
        }
        
        if (event.target === deleteModal) {
            window.closeDeleteModal();
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        var form = document.getElementById('postForm');
        var imageInput = document.getElementById('image');

        if (form && imageInput) {
            form.addEventListener('submit', function(event) {
                var result = validateImageFile(imageInput);
                if (!result.valid) {
                    event.preventDefault();
                    alert(result.message);
                    return;
                }

                if (document.getElementById('formAction').value === 'add_post' && imageInput.files.length === 0) {
                    event.preventDefault();
                    alert('Image is required when creating a social post.');
                }
            });
        }
    });
})();
