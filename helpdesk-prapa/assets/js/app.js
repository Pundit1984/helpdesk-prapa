/**
 * IT Helpdesk System - JavaScript
 * กองการประปา เทศบาลนครภูเก็ต
 */

document.addEventListener('DOMContentLoaded', function () {
    // Initialize all components
    initFileUpload();
    initColorPicker();
    initFormValidation();
    initSearchFilter();
});

/**
 * File Upload Handler
 */
function initFileUpload() {
    const fileUpload = document.querySelector('.file-upload');
    const fileInput = document.querySelector('#file-input');
    const filePreview = document.querySelector('.file-preview');

    if (!fileUpload || !fileInput) return;

    // Click to upload
    fileUpload.addEventListener('click', () => {
        fileInput.click();
    });

    // Drag and drop
    fileUpload.addEventListener('dragover', (e) => {
        e.preventDefault();
        fileUpload.classList.add('dragover');
    });

    fileUpload.addEventListener('dragleave', () => {
        fileUpload.classList.remove('dragover');
    });

    fileUpload.addEventListener('drop', (e) => {
        e.preventDefault();
        fileUpload.classList.remove('dragover');
        const files = e.dataTransfer.files;
        handleFiles(files);
    });

    // File input change
    fileInput.addEventListener('change', (e) => {
        handleFiles(e.target.files);
    });

    function handleFiles(files) {
        if (!filePreview) return;

        filePreview.innerHTML = '';

        Array.from(files).forEach((file, index) => {
            const item = document.createElement('div');
            item.className = 'file-preview-item';
            item.innerHTML = `
                <i class="fas fa-file"></i>
                <span>${file.name}</span>
                <span class="remove" data-index="${index}"><i class="fas fa-times"></i></span>
            `;
            filePreview.appendChild(item);
        });
    }
}

/**
 * Color Picker for Theme
 */
function initColorPicker() {
    const colorOptions = document.querySelectorAll('.color-option');
    const colorInput = document.querySelector('input[name="theme_color"]');

    if (!colorOptions.length) return;

    colorOptions.forEach(option => {
        option.addEventListener('click', () => {
            // Remove selected from all
            colorOptions.forEach(opt => opt.classList.remove('selected'));
            // Add selected to clicked
            option.classList.add('selected');
            // Update hidden input
            if (colorInput) {
                colorInput.value = option.dataset.color;
            }
        });
    });
}

/**
 * Form Validation
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');

    forms.forEach(form => {
        form.addEventListener('submit', function (e) {
            let isValid = true;
            const requiredFields = form.querySelectorAll('[required]');

            requiredFields.forEach(field => {
                // Remove previous error
                field.classList.remove('error');
                const errorMsg = field.parentElement.querySelector('.error-message');
                if (errorMsg) errorMsg.remove();

                // Check if empty
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('error');
                    const msg = document.createElement('span');
                    msg.className = 'error-message';
                    msg.textContent = 'กรุณากรอกข้อมูลนี้';
                    field.parentElement.appendChild(msg);
                }
            });

            if (!isValid) {
                e.preventDefault();
                // Scroll to first error
                const firstError = form.querySelector('.error');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });
    });
}

/**
 * Search and Filter
 */
function initSearchFilter() {
    const searchInput = document.querySelector('.search-input input');
    const filterSelects = document.querySelectorAll('.filter-select');

    if (!searchInput && !filterSelects.length) return;

    // Auto-submit on filter change
    filterSelects.forEach(select => {
        select.addEventListener('change', () => {
            const form = select.closest('form');
            if (form) form.submit();
        });
    });

    // Debounced search
    let searchTimeout;
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const form = searchInput.closest('form');
                if (form) form.submit();
            }, 500);
        });
    }
}

/**
 * Show Alert
 */
function showAlert(message, type = 'info') {
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} fade-in`;
    alert.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-circle' : 'info-circle'}"></i>
        <span>${message}</span>
    `;

    const container = document.querySelector('.card-body') || document.body;
    container.insertBefore(alert, container.firstChild);

    setTimeout(() => {
        alert.remove();
    }, 5000);
}

/**
 * Confirm Delete
 */
function confirmDelete(message = 'คุณต้องการลบรายการนี้หรือไม่?') {
    return confirm(message);
}

/**
 * Format Date Thai
 */
function formatDateThai(dateStr) {
    const date = new Date(dateStr);
    const thaiMonths = [
        'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
        'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'
    ];

    const day = date.getDate();
    const month = thaiMonths[date.getMonth()];
    const year = date.getFullYear() + 543;

    return `${day} ${month} ${year}`;
}

/**
 * Copy to Clipboard
 */
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(() => {
        showAlert('คัดลอกสำเร็จ', 'success');
    }).catch(() => {
        showAlert('ไม่สามารถคัดลอกได้', 'danger');
    });
}

/**
 * Ticket Modal Logic
 */
function openTicketModal() {
    const modal = document.getElementById('ticketModal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden'; // Prevent scrolling

        // Reset form
        const form = document.getElementById('ticketForm');
        if (form) {
            form.reset();
            form.style.display = 'block';
            document.getElementById('successState').style.display = 'none';
            document.getElementById('modalFilePreview').innerHTML = '';
            document.getElementById('modalAlert').style.display = 'none';
        }
    }
}

function closeTicketModal() {
    const modal = document.getElementById('ticketModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }
}

// Close on Escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeTicketModal();
});

// Load sub-departments for modal
function loadSubDepartments(deptId) {
    const subDeptSelect = document.getElementById('modal_sub_department_id');
    if (!subDeptSelect) return;

    if (!deptId) {
        subDeptSelect.innerHTML = '<option value="">เลือกงาน</option>';
        return;
    }

    subDeptSelect.innerHTML = '<option value="">กำลังโหลด...</option>';

    fetch('api/get-sub-departments.php?dept_id=' + deptId)
        .then(response => response.json())
        .then(data => {
            subDeptSelect.innerHTML = '<option value="">เลือกงาน</option>';
            if (data.length > 0) {
                data.forEach(sub => {
                    subDeptSelect.innerHTML += `<option value="${sub.id}">${sub.name}</option>`;
                });
                subDeptSelect.required = true;
            } else {
                subDeptSelect.required = false;
            }
        })
        .catch(err => {
            console.error('Error loading sub-departments:', err);
            subDeptSelect.innerHTML = '<option value="">เกิดข้อผิดพลาด</option>';
        });
}

// Preview files for modal
function previewFiles(input) {
    const preview = document.getElementById('modalFilePreview');
    if (!preview) return;

    preview.innerHTML = '';

    if (input.files) {
        Array.from(input.files).forEach(file => {
            const item = document.createElement('div');
            item.className = 'file-preview-item';
            item.innerHTML = `
                <i class="fas fa-image"></i>
                <span style="font-size: 0.8rem;">${file.name}</span>
            `;
            preview.appendChild(item);
        });
    }
}

// Handle Form Submission via AJAX
document.addEventListener('DOMContentLoaded', () => {
    const ticketForm = document.getElementById('ticketForm');
    if (ticketForm) {
        ticketForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const btnSubmit = document.getElementById('btnSubmitTicket');
            const alert = document.getElementById('modalAlert');

            // Set title from first line of description
            const desc = ticketForm.querySelector('textarea[name="description"]').value;
            const titleInput = document.getElementById('hidden_title');
            if (titleInput) {
                titleInput.value = desc.split('\n')[0].substring(0, 100) || 'แจ้งซ่อม';
            }

            // Show loading
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังส่ง...';

            const formData = new FormData(ticketForm);

            fetch('api/create-ticket-ajax.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Show success state
                        ticketForm.style.display = 'none';
                        const successState = document.getElementById('successState');
                        document.getElementById('newTicketNumber').textContent = data.ticket_number;
                        successState.style.display = 'block';
                    } else {
                        // Show error
                        alert.className = 'alert alert-danger';
                        alert.innerHTML = `<i class="fas fa-exclamation-circle"></i> <span>${data.message}</span>`;
                        alert.style.display = 'flex';
                        btnSubmit.disabled = false;
                        btnSubmit.innerHTML = 'บันทึก';
                    }
                })
                .catch(err => {
                    console.error('Error submitting ticket:', err);
                    alert.className = 'alert alert-danger';
                    alert.innerHTML = '<i class="fas fa-exclamation-circle"></i> <span>เกิดข้อผิดพลาดในการเชื่อมต่อ</span>';
                    alert.style.display = 'flex';
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = 'บันทึก';
                });
        });
    }
});
