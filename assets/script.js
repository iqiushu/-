// /mail-tracking/assets/script.js

// ======= 复制运单号 =======
function copyText(text) {
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(() => {
            showToast('✅ 运单号已复制到剪贴板');
        });
    } else {
        const textarea = document.createElement('textarea');
        textarea.value = text;
        document.body.appendChild(textarea);
        textarea.select();
        document.execCommand('copy');
        document.body.removeChild(textarea);
        showToast('✅ 运单号已复制到剪贴板');
    }
}

// ======= Toast 提示 =======
function showToast(message, duration = 2500) {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), duration);
}

// ======= 物流事件模态框 =======
function showAddEvent(packageId, trackingNo) {
    document.getElementById('modalPackageId').value = packageId;
    document.getElementById('modalTrackingNo').textContent = trackingNo;
    document.getElementById('eventModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('eventModal').classList.remove('active');
    document.body.style.overflow = '';
}

// ======= 删除确认模态框 =======
function confirmDelete(packageId, trackingNo) {
    document.getElementById('deletePackageId').value = packageId;
    document.getElementById('deleteTrackingNo').textContent = trackingNo;
    document.getElementById('deleteModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('active');
    document.body.style.overflow = '';
}

// ======= 点击遮罩关闭模态框 =======
document.addEventListener('DOMContentLoaded', () => {
    ['eventModal', 'deleteModal'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('click', (e) => {
                if (e.target === el) {
                    el.classList.remove('active');
                    document.body.style.overflow = '';
                }
            });
        }
    });

    // ======= 查询表单验证 =======
    const trackingForm = document.getElementById('trackingForm');
    if (trackingForm) {
        trackingForm.addEventListener('submit', (e) => {
            const input = document.getElementById('trackingInput');
            const val = input.value.trim();
            if (!val) {
                e.preventDefault();
                input.style.borderColor = '#dc2626';
                input.focus();
                setTimeout(() => input.style.borderColor = '', 2000);
            }
        });
    }

    // ======= 运单号输入框自动大写 =======
    const trackingInput = document.getElementById('trackingInput');
    if (trackingInput) {
        trackingInput.addEventListener('input', () => {
            const pos = trackingInput.selectionStart;
            trackingInput.value = trackingInput.value.toUpperCase();
            trackingInput.setSelectionRange(pos, pos);
        });
    }

    // ======= Alert 自动消失 =======
    const alert = document.querySelector('.alert');
    if (alert) {
        setTimeout(() => {
            alert.style.transition = 'all 0.5s ease';
            alert.style.opacity = '0';
            alert.style.maxHeight = '0';
            alert.style.margin = '0';
            alert.style.padding = '0';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    }

    // ======= 时间线动画 =======
    const timelineItems = document.querySelectorAll('.timeline-item');
    if (timelineItems.length > 0) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry, i) => {
                if (entry.isIntersecting) {
                    setTimeout(() => {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateX(0)';
                    }, i * 80);
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });

        timelineItems.forEach(item => {
            item.style.opacity = '0';
            item.style.transform = 'translateX(-20px)';
            item.style.transition = 'all 0.4s ease';
            observer.observe(item);
        });
    }
});

// ======= ESC 键关闭模态框 =======
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeModal();
        closeDeleteModal();
    }
});
