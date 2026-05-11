// script.js - Interactive functionality for Lab Price Manager

document.addEventListener('DOMContentLoaded', function() {
    
    // Display selected file name
    const fileInput = document.getElementById('file');
    const filenameSpan = document.getElementById('filename');
    
    if (fileInput && filenameSpan) {
        fileInput.addEventListener('change', function(e) {
            var fileName = e.target.files[0] ? e.target.files[0].name : 'No file selected';
            filenameSpan.textContent = fileName;
        });
    }
    
    // Open modal and load data from Edit button
    document.querySelectorAll('.btn-edit').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit_id').value = this.dataset.id;
            document.getElementById('edit_test').value = this.dataset.test;
            document.getElementById('edit_group').value = this.dataset.group;
            document.getElementById('edit_cost').value = this.dataset.cost;
            document.getElementById('editModal').style.display = 'flex';
        });
    });
    
    // Close modal with Cancel button
    const btnCancel = document.getElementById('btnCancel');
    if (btnCancel) {
        btnCancel.addEventListener('click', function() {
            document.getElementById('editModal').style.display = 'none';
        });
    }
    
    // Close modal when clicking outside content
    const modal = document.getElementById('editModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });
    }
    
});