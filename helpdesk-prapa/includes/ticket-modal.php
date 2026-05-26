<?php
/**
 * Ticket Creation Modal
 */
$departments = getDepartments();
$categories = getCategories();
?>

<div id="ticketModal" class="modal-wrapper" style="display: none;">
    <div class="modal-backdrop" onclick="closeTicketModal()"></div>
    <div class="modal-container">
        <div class="modal-header">
            <h3 class="modal-title">แบบฟอร์มแจ้งซ่อม/บริการ</h3>
            <button type="button" class="modal-close" onclick="closeTicketModal()">&times;</button>
        </div>
        
        <div class="modal-body">
            <div id="modalAlert" class="alert" style="display: none; margin-bottom: 1rem;"></div>
            
            <form id="ticketForm" enctype="multipart/form-data">
                <div class="form-row">
                    <div class="form-group flex-1">
                        <label class="form-label">ชื่อ-นามสกุล <span class="required">*</span></label>
                        <input type="text" name="requester_name" class="form-control" placeholder="กรอกชื่อ-นามสกุล" required>
                    </div>
                    <div class="form-group flex-1">
                        <label class="form-label">เบอร์โทรศัพท์</label>
                        <input type="tel" name="requester_phone" class="form-control" placeholder="0XX-XXX-XXXX">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">แผนก <span class="required">*</span></label>
                    <select name="department_id" class="form-control" required onchange="loadSubDepartments(this.value)">
                        <option value="">เลือกแผนก</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">งาน <span class="required">*</span></label>
                    <select name="sub_department_id" id="modal_sub_department_id" class="form-control" required>
                        <option value="">เลือกงาน</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">หมวด <span class="required">*</span></label>
                    <select name="category_id" class="form-control" required>
                        <option value="">เลือกหมวด</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">ความเร่งด่วน <span class="required">*</span></label>
                    <div class="priority-selection">
                        <label class="priority-box medium">
                            <input type="radio" name="priority" value="medium" checked>
                            <div class="priority-content">
                                <div class="priority-dot"></div>
                                <span>ปกติ</span>
                            </div>
                        </label>
                        <label class="priority-box high">
                            <input type="radio" name="priority" value="high">
                            <div class="priority-content">
                                <div class="priority-dot"></div>
                                <span>เร่งด่วน</span>
                            </div>
                        </label>
                        <label class="priority-box urgent">
                            <input type="radio" name="priority" value="urgent">
                            <div class="priority-content">
                                <div class="priority-dot"></div>
                                <span>ด่วนมาก</span>
                            </div>
                        </label>
                    </div>
                </div>


                <div class="form-group">
                    <label class="form-label">รายละเอียดเพิ่มเติม</label>
                    <input type="hidden" name="title" id="hidden_title"> <!-- We'll map first line of description to title in JS -->
                    <textarea name="description" class="form-control" rows="3" placeholder="อธิบายปัญหาหรือรายอย่างละเอียด..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">แนบรูปภาพหลักฐาน</label>
                    <div class="upload-zone" onclick="document.getElementById('modal-file-input').click()">
                        <div class="upload-icon">
                            <i class="fas fa-upload"></i>
                        </div>
                        <div class="upload-text">คลิกเพื่อเลือกรูปภาพ</div>
                        <div class="upload-hint">(ขนาดไม่เกิน 5MB)</div>
                        <input type="file" id="modal-file-input" name="attachment[]" multiple accept="image/*" style="display: none;" onchange="previewFiles(this)">
                    </div>
                    <div id="modalFilePreview" class="file-preview"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeTicketModal()">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitTicket">บันทึก</button>
                </div>
            </form>

            <div id="successState" style="display: none; text-align: center; padding: 2rem;">
                <div class="success-icon" style="font-size: 4rem; color: var(--success); margin-bottom: 1rem;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3 style="margin-bottom: 1rem;">แจ้งซ่อมสำเร็จ!</h3>
                <p>หมายเลขใบงานของคุณคือ</p>
                <div id="newTicketNumber" style="font-size: 1.5rem; font-weight: bold; color: var(--primary); margin: 1rem 0; padding: 1rem; background: var(--gray-50); border-radius: 0.5rem;"></div>
                <p style="color: var(--gray-500); font-size: 0.9rem; margin-bottom: 2rem;">กรุณาจดจำหมายเลขนี้เพื่อติดตามสถานะ</p>
                <button type="button" class="btn btn-primary" onclick="window.location.reload()">ตกลง</button>
            </div>
        </div>
    </div>
</div>
